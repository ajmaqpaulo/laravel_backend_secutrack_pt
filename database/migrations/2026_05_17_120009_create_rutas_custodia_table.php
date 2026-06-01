<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rutas_custodia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->noActionOnDelete();
            $table->foreignId('oficial_id')->constrained('oficiales')->cascadeOnDelete();
            $table->foreignId('vehiculo_id')->nullable()->constrained('vehiculos')->nullOnDelete();
            $table->string('nombre', 200);
            $table->enum('tipo', ['ejecutivo', 'valores', 'mercaderia', 'personal']);
            $table->dateTime('inicio_programado');
            $table->dateTime('fin_programado');
            $table->dateTime('inicio_real')->nullable();
            $table->dateTime('fin_real')->nullable();
            $table->enum('estado', ['planeada', 'en_curso', 'completada', 'abortada'])->default('planeada');
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index(['estado', 'inicio_programado']);
            $table->index('oficial_id');
        });

        DB::statement("ALTER TABLE rutas_custodia ADD origen GEOGRAPHY NOT NULL");
        DB::statement("ALTER TABLE rutas_custodia ADD destino GEOGRAPHY NOT NULL");
        DB::statement("ALTER TABLE rutas_custodia ADD ruta_planeada GEOGRAPHY NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('rutas_custodia');
    }
};
