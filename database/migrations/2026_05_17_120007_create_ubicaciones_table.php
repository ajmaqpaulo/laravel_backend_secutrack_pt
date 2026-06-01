<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ubicaciones', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('oficial_id')->constrained('oficiales')->cascadeOnDelete();
            $table->foreignId('turno_id')->nullable();
            $table->foreign('turno_id')->references('id')->on('turnos'); // NO ACTION para evitar cascade paths
            $table->dateTime('capturado_at')->index();
            $table->dateTime('recibido_at')->useCurrent();
            $table->decimal('velocidad_kmh', 6, 2)->nullable();
            $table->decimal('altitud_m', 8, 2)->nullable();
            $table->decimal('precision_m', 8, 2)->nullable()->comment('Margen de error del GPS');
            $table->tinyInteger('bateria_pct')->nullable();
            $table->enum('modo', ['foreground', 'background', 'offline_sync'])->default('foreground');
            $table->timestamps();

            $table->index(['oficial_id', 'capturado_at']);
        });

        DB::statement("ALTER TABLE ubicaciones ADD coordenada GEOGRAPHY NOT NULL");
        DB::statement("CREATE SPATIAL INDEX IX_ubicaciones_coordenada ON ubicaciones(coordenada) USING GEOGRAPHY_AUTO_GRID");
    }

    public function down(): void
    {
        Schema::dropIfExists('ubicaciones');
    }
};
