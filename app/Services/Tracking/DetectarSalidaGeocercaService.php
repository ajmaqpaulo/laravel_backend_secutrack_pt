<?php

namespace App\Services\Tracking;

use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Aislada porque el query espacial con `STIntersects` es la pieza mas
 * SQL-Server-especifica del backend. Si en algun momento migramos a
 * PostGIS, este es el unico archivo que cambia (probablemente con
 * `ST_Within` o `ST_Contains`).
 */
class DetectarSalidaGeocercaService
{
    private const VENTANA_DEDUP_MINUTES = 10;

    public function __construct(
        private readonly AlertaPersister $persister,
    ) {}

    /**
     * Detecta si el ultimo punto cae FUERA del perimetro_permitido del
     * punto_servicio del turno. Si si, emite un evento `salida_geocerca`
     * dedupado: no se crean dos eventos para la misma geocerca dentro de
     * VENTANA_DEDUP_MINUTES.
     *
     * @return array{geocerca: string}|null Alerta generada o null si no aplica.
     */
    public function detectar(int $oficialId, int $puntoServicioId, float $lat, float $lng, string $now): ?array
    {
        $fuera = DB::selectOne("
            SELECT TOP 1 g.id, g.nombre
            FROM geocercas g
            WHERE g.punto_servicio_id = ?
              AND g.tipo = 'perimetro_permitido'
              AND g.activo = 1
              AND g.alerta_al_salir = 1
              AND g.area.STIntersects(geography::Point(?, ?, 4326)) = 0
        ", [$puntoServicioId, $lat, $lng]);

        if (!$fuera instanceof stdClass) {
            return null;
        }

        $reciente = DB::selectOne("
            SELECT TOP 1 id FROM eventos
            WHERE oficial_id = ? AND tipo = 'salida_geocerca'
              AND geocerca_id = ?
              AND created_at > DATEADD(MINUTE, ?, GETDATE())
        ", [$oficialId, $fuera->id, -self::VENTANA_DEDUP_MINUTES]);

        if ($reciente !== null) {
            return null;
        }

        $this->persister->persistir([
            'oficial_id'  => $oficialId,
            'geocerca_id' => $fuera->id,
            'tipo'        => 'salida_geocerca',
            'severidad'   => 'warning',
            'mensaje'     => "Oficial salio del perimetro: {$fuera->nombre}",
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        return ['tipo' => 'salida_geocerca', 'geocerca' => $fuera->nombre];
    }
}
