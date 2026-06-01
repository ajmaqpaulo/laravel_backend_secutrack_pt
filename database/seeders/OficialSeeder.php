<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OficialSeeder extends Seeder
{
    public function run(): void
    {
        $oficiales = [
            ['nombres' => 'Carlos Roberto', 'apellidos' => 'Méndez García', 'rol' => 'guardia_estatico'],
            ['nombres' => 'José Luis', 'apellidos' => 'Pérez Hernández', 'rol' => 'guardia_estatico'],
            ['nombres' => 'Marvin Estuardo', 'apellidos' => 'López Quiñones', 'rol' => 'guardia_motorizado'],
            ['nombres' => 'Edgar Antonio', 'apellidos' => 'Ramírez Solís', 'rol' => 'guardia_motorizado'],
            ['nombres' => 'Byron Alexander', 'apellidos' => 'Castillo Morales', 'rol' => 'escolta_ejecutivo'],
            ['nombres' => 'Walter Estuardo', 'apellidos' => 'Gómez Reyes', 'rol' => 'escolta_ejecutivo'],
            ['nombres' => 'Mario Augusto', 'apellidos' => 'Sánchez Valdéz', 'rol' => 'supervisor'],
            ['nombres' => 'Luis Fernando', 'apellidos' => 'Torres Aguilar', 'rol' => 'jefe_servicio'],
            ['nombres' => 'Edgar Roberto', 'apellidos' => 'De León Marroquín', 'rol' => 'guardia_estatico'],
            ['nombres' => 'Pablo César', 'apellidos' => 'Cifuentes Bautista', 'rol' => 'guardia_estatico'],
            ['nombres' => 'Hugo Leonel', 'apellidos' => 'Vásquez Cabrera', 'rol' => 'guardia_motorizado'],
            ['nombres' => 'Allan Estuardo', 'apellidos' => 'Pineda Estrada', 'rol' => 'guardia_estatico'],
            ['nombres' => 'Roberto Carlos', 'apellidos' => 'Monterroso Lima', 'rol' => 'escolta_ejecutivo'],
            ['nombres' => 'Manuel de Jesús', 'apellidos' => 'Coronado Pérez', 'rol' => 'guardia_estatico'],
            ['nombres' => 'Erick Daniel', 'apellidos' => 'Aguilar Roldán', 'rol' => 'supervisor'],
            ['nombres' => 'Diana Beatriz', 'apellidos' => 'Morales Cifuentes', 'rol' => 'operador_monitoreo'],
            ['nombres' => 'Karla Patricia', 'apellidos' => 'Estrada Cabrera', 'rol' => 'operador_monitoreo'],
            ['nombres' => 'José Antonio', 'apellidos' => 'Pacheco Méndez', 'rol' => 'guardia_estatico'],
            ['nombres' => 'Selvin Joel', 'apellidos' => 'Chacón Rivas', 'rol' => 'guardia_motorizado'],
            ['nombres' => 'Otto Rolando', 'apellidos' => 'Velásquez Tobar', 'rol' => 'guardia_estatico'],
        ];

        foreach ($oficiales as $i => $o) {
            $num = $i + 1;
            $cui = sprintf('%04d %05d %04d', 1000 + $num * 7, 50000 + $num * 13, 0101); // CUI ficticio formato Guatemala
            $cui = str_replace(' ', '', $cui);
            $codigo = sprintf('PT-%03d', $num);
            DB::table('oficiales')->insert([
                'codigo' => $codigo,
                'cui' => $cui,
                'nombres' => $o['nombres'],
                'apellidos' => $o['apellidos'],
                'fecha_nacimiento' => fake('es_ES')->dateTimeBetween('-50 years', '-22 years')->format('Y-m-d'),
                'telefono' => '+502 ' . rand(3000, 5999) . '-' . rand(1000, 9999),
                'rol' => $o['rol'],
                'licencia_digessp' => in_array($o['rol'], ['guardia_estatico', 'guardia_motorizado', 'escolta_ejecutivo', 'supervisor', 'jefe_servicio'])
                    ? 'PA-' . rand(10000, 99999) : null,
                'licencia_vence' => now()->addMonths(rand(6, 36))->format('Y-m-d'),
                'fecha_alta' => now()->subDays(rand(60, 1200))->format('Y-m-d'),
                'estado' => 'activo',
                'app_token' => Str::random(60),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
