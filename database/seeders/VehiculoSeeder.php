<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VehiculoSeeder extends Seeder
{
    public function run(): void
    {
        $vehiculos = [
            ['placa' => 'P-001PT', 'tipo' => 'motocicleta', 'marca' => 'Honda', 'modelo' => 'XR150', 'anio' => 2024, 'color' => 'Negro', 'blindado' => false],
            ['placa' => 'P-002PT', 'tipo' => 'motocicleta', 'marca' => 'Honda', 'modelo' => 'XR150', 'anio' => 2024, 'color' => 'Negro', 'blindado' => false],
            ['placa' => 'P-003PT', 'tipo' => 'sedan_escolta', 'marca' => 'Toyota', 'modelo' => 'Hilux SR5', 'anio' => 2023, 'color' => 'Gris', 'blindado' => false],
            ['placa' => 'P-004PT', 'tipo' => 'camioneta_blindada', 'marca' => 'Toyota', 'modelo' => 'Land Cruiser', 'anio' => 2024, 'color' => 'Negro', 'blindado' => true],
            ['placa' => 'P-005PT', 'tipo' => 'camion_valores', 'marca' => 'International', 'modelo' => 'CV515', 'anio' => 2022, 'color' => 'Blanco', 'blindado' => true],
            ['placa' => 'P-006PT', 'tipo' => 'pickup', 'marca' => 'Ford', 'modelo' => 'Ranger XLT', 'anio' => 2023, 'color' => 'Blanco', 'blindado' => false],
        ];
        foreach ($vehiculos as $v) {
            $v['estado'] = 'operativo';
            $v['created_at'] = now();
            $v['updated_at'] = now();
            DB::table('vehiculos')->insert($v);
        }
    }
}
