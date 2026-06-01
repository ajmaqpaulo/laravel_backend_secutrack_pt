<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('geocercas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('punto_servicio_id')->nullable()->constrained('puntos_servicio')->nullOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->noActionOnDelete();
            $table->string('nombre', 200);
            $table->enum('tipo', [
                'perimetro_permitido',
                'zona_restringida',
                'ruta_aprobada',
                'burbuja_ejecutivo',
            ]);
            $table->enum('forma', ['poligono', 'circulo']);
            $table->integer('radio_metros')->nullable()->comment('Solo si forma=circulo');
            $table->boolean('alerta_al_salir')->default(true);
            $table->boolean('alerta_al_entrar')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['punto_servicio_id', 'activo']);
        });

        DB::statement("ALTER TABLE geocercas ADD area GEOGRAPHY NOT NULL");
        DB::statement("ALTER TABLE geocercas ADD centro GEOGRAPHY NULL");
        DB::statement("CREATE SPATIAL INDEX IX_geocercas_area ON geocercas(area) USING GEOGRAPHY_AUTO_GRID");
    }

    public function down(): void
    {
        Schema::dropIfExists('geocercas');
    }
};
