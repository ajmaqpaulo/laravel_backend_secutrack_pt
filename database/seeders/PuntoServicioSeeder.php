<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PuntoServicioSeeder extends Seeder
{
    public function run(): void
    {
        $now = now()->format('Y-m-d H:i:s');
        $puntos = [
            ['Banco Industrial S.A.', 'BI Zona 10', 'sucursal', 'Diagonal 6 10-50, Zona 10', '10', 'Guatemala', 3, 14.5985, -90.5060],
            ['Banco Industrial S.A.', 'BI Zona 1 Centro', 'sucursal', '7a Avenida 5-10, Zona 1', '1', 'Guatemala', 2, 14.6418, -90.5128],
            ['Banco Industrial S.A.', 'BI Pradera Concepción', 'sucursal', 'CC Pradera Concepción, Carr. a El Salvador', null, 'Fraijanes', 2, 14.5470, -90.4180],
            ['Cementos Progreso', 'Planta San Miguel', 'planta', 'Carretera al Atlántico Km 14', null, 'Sanarate', 5, 14.7900, -90.1908],
            ['Grupo Pantaleón', 'Pantaleón Corporativo', 'oficina', '11 Calle 17-23, Zona 9', '9', 'Guatemala', 4, 14.5944, -90.5158],
            ['Embajada de Estados Unidos', 'Embajada USA Reforma', 'oficina', 'Avenida Reforma 7-01, Zona 10', '10', 'Guatemala', 6, 14.6014, -90.5103],
            ['Condominio Vista Hermosa', 'Garita Principal VH II', 'sucursal', '3a Calle 25-30, Zona 15', '15', 'Guatemala', 4, 14.6048, -90.4854],
            ['Cervecería Centro Americana', 'Cervecería Planta Z6', 'planta', '3a Avenida Norte 20-31, Zona 6', '6', 'Guatemala', 5, 14.6520, -90.4880],
            ['Cervecería Centro Americana', 'Bodega CCA Mixco', 'bodega', 'Calzada Roosevelt Km 15', null, 'Mixco', 3, 14.6312, -90.6062],
        ];

        $clientesPorNombre = DB::table('clientes')->pluck('id', 'nombre');

        foreach ($puntos as $p) {
            $clienteId = $clientesPorNombre[$p[0]] ?? null;
            if (!$clienteId) continue;
            DB::statement("
                INSERT INTO puntos_servicio (cliente_id, nombre, tipo, direccion, zona, municipio, cantidad_oficiales_asignados, activo, created_at, updated_at, ubicacion)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, geography::Point(?, ?, 4326))
            ", [$clienteId, $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $now, $now, $p[7], $p[8]]);
        }
    }
}
