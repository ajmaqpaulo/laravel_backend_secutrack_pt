<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Geocerca extends Model
{
    use HasFactory;

    protected $table = 'geocercas';

    protected $fillable = [
        'punto_servicio_id', 'cliente_id', 'nombre', 'tipo', 'forma',
        'radio_metros', 'alerta_al_salir', 'alerta_al_entrar', 'activo',
    ];

    protected $casts = [
        'alerta_al_salir' => 'boolean',
        'alerta_al_entrar' => 'boolean',
        'activo' => 'boolean',
        'radio_metros' => 'integer',
    ];

    public function puntoServicio(): BelongsTo
    {
        return $this->belongsTo(PuntoServicio::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }
}
