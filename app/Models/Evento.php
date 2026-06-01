<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evento extends Model
{
    use HasFactory;

    protected $table = 'eventos';

    protected $fillable = [
        'oficial_id', 'geocerca_id', 'ubicacion_id', 'tipo', 'severidad',
        'mensaje', 'metadata', 'atendido_por', 'atendido_at', 'resolucion',
    ];

    protected $casts = [
        'metadata' => 'array',
        'atendido_at' => 'datetime',
    ];

    public function oficial(): BelongsTo
    {
        return $this->belongsTo(Oficial::class);
    }

    public function geocerca(): BelongsTo
    {
        return $this->belongsTo(Geocerca::class);
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class);
    }

    public function atendidoPor(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'atendido_por');
    }
}
