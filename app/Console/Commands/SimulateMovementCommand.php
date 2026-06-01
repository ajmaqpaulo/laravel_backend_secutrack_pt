<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SimulateMovementCommand extends Command
{
    protected $signature = 'demo:simulate-movement
        {--interval=5 : Segundos entre cada lectura GPS}
        {--ciclos=0 : Cantidad de ciclos (0 = infinito)}';

    protected $description = 'Simula movimiento de oficiales para que el dashboard demo cobre vida sin la app móvil';

    public function handle(): int
    {
        $interval = (int) $this->option('interval');
        $maxCiclos = (int) $this->option('ciclos');
        $ciclo = 0;

        $this->info("Simulando movimiento cada {$interval}s. Ctrl+C para detener.");

        while ($maxCiclos === 0 || $ciclo < $maxCiclos) {
            $oficiales = DB::select("
                SELECT
                    o.id,
                    o.codigo,
                    ps.ubicacion.Lat AS base_lat,
                    ps.ubicacion.Long AS base_lng,
                    t.id AS turno_id
                FROM oficiales o
                INNER JOIN turnos t ON t.oficial_id = o.id AND t.estado = 'en_curso'
                INNER JOIN puntos_servicio ps ON ps.id = t.punto_servicio_id
                WHERE o.estado = 'activo'
            ");

            $now = now()->format('Y-m-d H:i:s');

            foreach ($oficiales as $o) {
                // 90% se queda cerca del punto, 10% se mueve más lejos
                $factorDistancia = (mt_rand(1, 100) <= 10) ? 4.0 : 1.0;
                $jitter = 0.0006 * $factorDistancia;
                $lat = $o->base_lat + (mt_rand(-100, 100) / 100) * $jitter;
                $lng = $o->base_lng + (mt_rand(-100, 100) / 100) * $jitter;

                DB::statement("
                    INSERT INTO ubicaciones
                        (oficial_id, turno_id, capturado_at, recibido_at, velocidad_kmh, altitud_m, precision_m, bateria_pct, modo, created_at, updated_at, coordenada)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'foreground', ?, ?, geography::Point(?, ?, 4326))
                ", [
                    $o->id, $o->turno_id, $now, $now,
                    $factorDistancia > 1 ? rand(15, 35) : rand(0, 4),
                    1500 + rand(-30, 30),
                    rand(3, 18),
                    max(15, 100 - $ciclo % 80),
                    $now, $now, $lat, $lng,
                ]);
            }

            $this->line(sprintf(
                '[%s] Ciclo %d — %d oficiales actualizados',
                now()->format('H:i:s'), ++$ciclo, count($oficiales)
            ));

            if ($maxCiclos === 0 || $ciclo < $maxCiclos) {
                sleep($interval);
            }
        }

        return self::SUCCESS;
    }
}
