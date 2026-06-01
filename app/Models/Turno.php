<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Turno extends Model
{
    use HasFactory;

    protected $table = 'turnos';

    protected $fillable = [
        'oficial_id', 'punto_servicio_id', 'inicio_programado',
        'fin_programado', 'inicio_real', 'fin_real', 'tipo', 'estado', 'notas',
    ];

    protected $casts = [
        'inicio_programado' => 'datetime',
        'fin_programado' => 'datetime',
        'inicio_real' => 'datetime',
        'fin_real' => 'datetime',
    ];

    public function oficial(): BelongsTo
    {
        return $this->belongsTo(Oficial::class);
    }

    public function puntoServicio(): BelongsTo
    {
        return $this->belongsTo(PuntoServicio::class);
    }
}
