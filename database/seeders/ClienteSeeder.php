<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClienteSeeder extends Seeder
{
    public function run(): void
    {
        $now = now()->format('Y-m-d H:i:s');
        $clientes = [
            ['Banco Industrial S.A.', 'corporativo', 'Juan Pérez', '+502 2420-3000', 'seguridad@bi.com.gt', '5267899-1', '7a Avenida 5-10, Zona 4, Centro Financiero', 14.6164, -90.5135],
            ['Cementos Progreso', 'industrial', 'María López', '+502 2419-1500', 'm.lopez@cempro.com', '3892145-7', 'Carretera al Atlántico Km 14, Sanarate', 14.7900, -90.1908],
            ['Grupo Pantaleón', 'industrial', 'Carlos Méndez', '+502 2419-7000', 'cmendez@pantaleon.com', '2156478-3', '11 Calle 17-23, Zona 9', 14.5944, -90.5158],
            ['Embajada de Estados Unidos', 'gobierno', 'Robert Hayes', '+502 2326-4000', 'security@usembassy.gov', null, 'Avenida Reforma 7-01, Zona 10', 14.6014, -90.5103],
            ['Condominio Vista Hermosa', 'residencial', 'Ana Marroquín', '+502 2369-1234', 'admin@vistahermosa.gt', '8745632-9', '3a Calle 25-30, Zona 15, Vista Hermosa II', 14.6048, -90.4854],
            ['Cervecería Centro Americana', 'industrial', 'Eduardo Castillo', '+502 2247-7400', 'seguridad@cca.com.gt', '1234567-8', '3a Avenida Norte 20-31, Zona 6', 14.6520, -90.4880],
        ];

        foreach ($clientes as $c) {
            DB::statement("
                INSERT INTO clientes (nombre, tipo, contacto_nombre, contacto_telefono, contacto_email, nit, direccion_fiscal, activo, created_at, updated_at, ubicacion_fiscal)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, geography::Point(?, ?, 4326))
            ", [$c[0], $c[1], $c[2], $c[3], $c[4], $c[5], $c[6], $now, $now, $c[7], $c[8]]);
        }
    }
}
