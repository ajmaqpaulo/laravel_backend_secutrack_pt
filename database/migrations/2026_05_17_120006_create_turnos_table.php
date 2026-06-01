<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('turnos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('oficial_id')->constrained('oficiales')->cascadeOnDelete();
            $table->foreignId('punto_servicio_id')->constrained('puntos_servicio')->noActionOnDelete();
            $table->dateTime('inicio_programado');
            $table->dateTime('fin_programado');
            $table->dateTime('inicio_real')->nullable();
            $table->dateTime('fin_real')->nullable();
            $table->enum('tipo', ['matutino', 'vespertino', 'nocturno', '12h', '24h']);
            $table->enum('estado', ['programado', 'en_curso', 'completado', 'ausente', 'cancelado'])->default('programado');
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index(['oficial_id', 'estado']);
            $table->index(['punto_servicio_id', 'inicio_programado']);
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('turnos');
    }
};
