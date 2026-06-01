<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 200);
            $table->enum('tipo', ['corporativo', 'industrial', 'comercial', 'residencial', 'gobierno'])->default('corporativo');
            $table->string('contacto_nombre', 150)->nullable();
            $table->string('contacto_telefono', 30)->nullable();
            $table->string('contacto_email', 150)->nullable();
            $table->string('nit', 30)->nullable()->comment('NIT de Guatemala');
            $table->string('direccion_fiscal', 300)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index('nombre');
            $table->index('activo');
        });

        DB::statement("ALTER TABLE clientes ADD ubicacion_fiscal GEOGRAPHY NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
