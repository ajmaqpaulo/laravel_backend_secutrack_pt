<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin Demo',
            'email' => 'admin@protecciontotal.gt',
        ]);

        $this->call([
            ClienteSeeder::class,
            PuntoServicioSeeder::class,
            VehiculoSeeder::class,
            OficialSeeder::class,
            GeocercaSeeder::class,
            TurnoUbicacionEventoSeeder::class,
        ]);
    }
}
