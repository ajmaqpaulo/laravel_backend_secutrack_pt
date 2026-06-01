<?php

namespace App\Services\Tracking;

use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Orquesta la recepcion de un batch de ubicaciones desde el movil:
 *   1. Inserta los puntos en bulk (multi-VALUES, chunks de 100).
 *   2. Resuelve turno activo del oficial.
 *   3. Llama a las detectoras (geocerca + bateria) con el ultimo punto.
 *
 * Antes vivia inline dentro de UbicacionController::store(). Sacarlo aqui
 * permite testear sin HTTP, y dejar el controller en su lugar (un solo
 * job: validar + delegar).
 */
class RecibirUbicacionService
{
    private const CHUNK_SIZE = 100;

    public function __construct(
        private readonly DetectarSalidaGeocercaService $deteccionGeocerca,
        private readonly AlertaBateriaService $alertaBateria,
    ) {}

    /**
     * @param array<int, array<string, mixed>> $puntos Validados por el controller.
     * @return array{recibidos: int, alertas_generadas: list<array<string, mixed>>}
     */
    public function recibir(int $oficialId, array $puntos): array
    {
        $now = now()->format('Y-m-d H:i:s');
        $turno = $this->turnoActivo($oficialId);
        $turnoId = $turno?->id;

        $insertados = $this->insertarPuntosEnBatch($oficialId, $turnoId, $puntos, $now);

        $alertas = [];
        if ($turno !== null) {
            $ultimo = end($puntos);
            $alertaGeo = $this->deteccionGeocerca->detectar(
                oficialId: $oficialId,
                puntoServicioId: (int) $turno->punto_servicio_id,
                lat: (float) $ultimo['lat'],
                lng: (float) $ultimo['lng'],
                now: $now,
            );
            if ($alertaGeo !== null) $alertas[] = $alertaGeo;

            $alertaBat = $this->alertaBateria->detectar(
                oficialId: $oficialId,
                bateriaPct: isset($ultimo['bateria_pct']) ? (int) $ultimo['bateria_pct'] : null,
                now: $now,
            );
            if ($alertaBat !== null) $alertas[] = $alertaBat;
        }

        return ['recibidos' => $insertados, 'alertas_generadas' => $alertas];
    }

    private function turnoActivo(int $oficialId): ?stdClass
    {
        return DB::selectOne("
            SELECT TOP 1 id, punto_servicio_id FROM turnos
            WHERE oficial_id = ? AND estado = 'en_curso'
            ORDER BY inicio_real DESC
        ", [$oficialId]);
    }

    /**
     * Bulk insert: un solo statement con multiples VALUES por chunk de 100.
     * Antes: foreach con un statement por punto -> 200 round trips.
     * Ahora: 2 round trips para 200 puntos. La validacion de cada punto ya
     * ocurrio en el controller.
     *
     * @param array<int, array<string, mixed>> $puntos
     */
    private function insertarPuntosEnBatch(int $oficialId, ?int $turnoId, array $puntos, string $now): int
    {
        $total = 0;
        foreach (array_chunk($puntos, self::CHUNK_SIZE) as $chunk) {
            $rows = [];
            $params = [];
            foreach ($chunk as $p) {
                $rows[] = '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, geography::Point(?, ?, 4326))';
                array_push($params,
                    $oficialId,
                    $turnoId,
                    $p['capturado_at'],
                    $now,
                    $p['velocidad_kmh'] ?? null,
                    $p['altitud_m'] ?? null,
                    $p['precision_m'] ?? null,
                    $p['bateria_pct'] ?? null,
                    $p['modo'] ?? 'foreground',
                    $now, $now,
                    $p['lat'], $p['lng'],
                );
            }

            $values = implode(', ', $rows);
            DB::statement("
                INSERT INTO ubicaciones
                    (oficial_id, turno_id, capturado_at, recibido_at,
                     velocidad_kmh, altitud_m, precision_m, bateria_pct,
                     modo, created_at, updated_at, coordenada)
                VALUES {$values}
            ", $params);

            $total += count($chunk);
        }
        return $total;
    }
}
