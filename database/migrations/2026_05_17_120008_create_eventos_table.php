<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('oficial_id')->constrained('oficiales')->cascadeOnDelete();
            $table->foreignId('geocerca_id')->nullable()->constrained('geocercas')->nullOnDelete();
            $table->foreignId('ubicacion_id')->nullable();
            $table->foreign('ubicacion_id')->references('id')->on('ubicaciones'); // NO ACTION para evitar cascade paths múltiples
            $table->enum('tipo', [
                'panico',
                'salida_geocerca',
                'entrada_geocerca',
                'login',
                'logout',
                'inicio_turno',
                'fin_turno',
                'bateria_baja',
                'sin_movimiento',
                'sin_senal',
                'supervisor_check',
                'incidente_reportado',
            ]);
            $table->enum('severidad', ['info', 'warning', 'critico'])->default('info');
            $table->string('mensaje', 500)->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('atendido_por')->nullable()->constrained('users')->nullOnDelete()->comment('Operador del centro que lo atendió');
            $table->dateTime('atendido_at')->nullable();
            $table->text('resolucion')->nullable();
            $table->timestamps();

            $table->index(['oficial_id', 'tipo']);
            $table->index(['severidad', 'atendido_at']);
            $table->index('created_at');
        });

        DB::statement("ALTER TABLE eventos ADD coordenada GEOGRAPHY NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos');
    }
};
