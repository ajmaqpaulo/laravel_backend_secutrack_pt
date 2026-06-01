<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GeocercaSeeder extends Seeder
{
    public function run(): void
    {
        $now = now()->format('Y-m-d H:i:s');
        $puntos = DB::select("SELECT id, cliente_id, nombre, tipo, ubicacion.Lat AS lat, ubicacion.Long AS lng FROM puntos_servicio");

        foreach ($puntos as $p) {
            $radio = $p->tipo === 'planta' ? 250 : ($p->tipo === 'bodega' ? 150 : 80);

            // Polígono circular CCW (SQL Server geography requiere counter-clockwise)
            $puntos16 = [];
            for ($i = 0; $i <= 16; $i++) {
                $ang = -(2 * M_PI * $i) / 16; // negativo = sentido anti-horario
                $dLat = ($radio / 111320) * cos($ang);
                $dLng = ($radio / (111320 * cos(deg2rad($p->lat)))) * sin($ang);
                $puntos16[] = ($p->lng + $dLng) . ' ' . ($p->lat + $dLat);
            }
            $polygon = 'POLYGON((' . implode(', ', $puntos16) . '))';

            DB::statement("
                INSERT INTO geocercas (punto_servicio_id, cliente_id, nombre, tipo, forma, radio_metros, alerta_al_salir, alerta_al_entrar, activo, created_at, updated_at, area, centro)
                VALUES (?, ?, ?, 'perimetro_permitido', 'circulo', ?, 1, 0, 1, ?, ?, geography::STGeomFromText(?, 4326), geography::Point(?, ?, 4326))
            ", [$p->id, $p->cliente_id, 'Perímetro ' . $p->nombre, $radio, $now, $now, $polygon, $p->lat, $p->lng]);
        }
    }
}
