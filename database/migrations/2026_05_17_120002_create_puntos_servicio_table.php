<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('puntos_servicio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->string('nombre', 200);
            $table->enum('tipo', ['sucursal', 'planta', 'oficina', 'casa_ejecutiva', 'bodega', 'punto_movil']);
            $table->string('direccion', 300);
            $table->string('zona', 30)->nullable()->comment('Zona de Ciudad de Guatemala (1-25)');
            $table->string('municipio', 100)->nullable();
            $table->string('referencias', 500)->nullable();
            $table->integer('cantidad_oficiales_asignados')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['cliente_id', 'activo']);
        });

        DB::statement("ALTER TABLE puntos_servicio ADD ubicacion GEOGRAPHY NOT NULL");
        DB::statement("CREATE SPATIAL INDEX IX_puntos_servicio_ubicacion ON puntos_servicio(ubicacion) USING GEOGRAPHY_AUTO_GRID");
    }

    public function down(): void
    {
        Schema::dropIfExists('puntos_servicio');
    }
};
