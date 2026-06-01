<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PuntoServicio extends Model
{
    use HasFactory;

    protected $table = 'puntos_servicio';

    protected $fillable = [
        'cliente_id', 'nombre', 'tipo', 'direccion', 'zona',
        'municipio', 'referencias', 'cantidad_oficiales_asignados', 'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function geocercas(): HasMany
    {
        return $this->hasMany(Geocerca::class);
    }

    public function turnos(): HasMany
    {
        return $this->hasMany(Turno::class);
    }
}
