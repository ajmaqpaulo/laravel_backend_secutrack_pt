<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TurnoUbicacionEventoSeeder extends Seeder
{
    public function run(): void
    {
        $puntos = DB::select("SELECT id, cliente_id, nombre, ubicacion.Lat AS lat, ubicacion.Long AS lng FROM puntos_servicio");
        $oficiales = DB::table('oficiales')->where('estado', 'activo')
            ->whereIn('rol', ['guardia_estatico', 'guardia_motorizado', 'escolta_ejecutivo'])
            ->get();

        $i = 0;
        $now = now();

        foreach ($oficiales as $oficial) {
            $punto = $puntos[$i % count($puntos)];
            $i++;

            $inicio = $now->copy()->subHours(3);
            $fin = $inicio->copy()->addHours(8);
            $iniStr = $inicio->format('Y-m-d H:i:s');
            $finStr = $fin->format('Y-m-d H:i:s');
            $nowStr = $now->format('Y-m-d H:i:s');

            $turnoId = DB::table('turnos')->insertGetId([
                'oficial_id' => $oficial->id,
                'punto_servicio_id' => $punto->id,
                'inicio_programado' => $iniStr,
                'fin_programado' => $finStr,
                'inicio_real' => $iniStr,
                'tipo' => 'matutino',
                'estado' => 'en_curso',
                'created_at' => $nowStr,
                'updated_at' => $nowStr,
            ]);

            // Histórico de ubicaciones cada 5 min las últimas 3h
            for ($min = 180; $min >= 0; $min -= 5) {
                $jitter = 0.0005;
                $lat = $punto->lat + (mt_rand(-100, 100) / 100) * $jitter;
                $lng = $punto->lng + (mt_rand(-100, 100) / 100) * $jitter;
                $ts = $now->copy()->subMinutes($min);
                $tsStr = $ts->format('Y-m-d H:i:s');
                $rcv = $ts->copy()->addSeconds(rand(1, 5))->format('Y-m-d H:i:s');

                DB::statement("
                    INSERT INTO ubicaciones (oficial_id, turno_id, capturado_at, recibido_at, velocidad_kmh, altitud_m, precision_m, bateria_pct, modo, created_at, updated_at, coordenada)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'foreground', ?, ?, geography::Point(?, ?, 4326))
                ", [
                    $oficial->id, $turnoId, $tsStr, $rcv,
                    rand(0, 5), 1500 + rand(-20, 20), rand(3, 15),
                    max(20, 100 - intval($min / 6)),
                    $tsStr, $tsStr, $lat, $lng,
                ]);
            }

            DB::table('eventos')->insert([
                'oficial_id' => $oficial->id,
                'tipo' => 'inicio_turno',
                'severidad' => 'info',
                'mensaje' => 'Oficial inició turno en ' . $punto->nombre,
                'created_at' => $iniStr,
                'updated_at' => $iniStr,
            ]);
        }

        // 2 eventos de pánico sin atender
        foreach ($oficiales->random(min(2, $oficiales->count())) as $ofi) {
            $ts = $now->copy()->subMinutes(rand(5, 30))->format('Y-m-d H:i:s');
            DB::table('eventos')->insert([
                'oficial_id' => $ofi->id,
                'tipo' => 'panico',
                'severidad' => 'critico',
                'mensaje' => 'Botón de pánico activado por el oficial',
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);
        }

        // 3 eventos warning batería baja
        foreach ($oficiales->random(min(3, $oficiales->count())) as $ofi) {
            $ts = $now->copy()->subMinutes(rand(10, 120))->format('Y-m-d H:i:s');
            DB::table('eventos')->insert([
                'oficial_id' => $ofi->id,
                'tipo' => 'bateria_baja',
                'severidad' => 'warning',
                'mensaje' => 'Batería del dispositivo móvil bajo 20%',
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);
        }
    }
}
