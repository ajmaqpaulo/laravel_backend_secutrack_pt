<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oficiales', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique()->comment('Código interno: PT-001, PT-002, etc.');
            $table->string('cui', 13)->unique()->comment('Código Único de Identificación de Guatemala');
            $table->string('nombres', 150);
            $table->string('apellidos', 150);
            $table->date('fecha_nacimiento')->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('foto_path', 300)->nullable();
            $table->enum('rol', [
                'guardia_estatico',
                'guardia_motorizado',
                'escolta_ejecutivo',
                'operador_monitoreo',
                'supervisor',
                'jefe_servicio',
            ]);
            $table->string('licencia_digessp', 30)->nullable()->comment('Licencia portación arma DIGESSP');
            $table->date('licencia_vence')->nullable();
            $table->date('fecha_alta');
            $table->date('fecha_baja')->nullable();
            $table->enum('estado', ['activo', 'vacaciones', 'suspendido', 'baja'])->default('activo');
            $table->string('app_token', 80)->nullable()->comment('Token para autenticación del móvil');
            $table->timestamp('ultima_actividad_at')->nullable();
            $table->timestamps();

            $table->index(['estado', 'rol']);
            $table->index('apellidos');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oficiales');
    }
};
