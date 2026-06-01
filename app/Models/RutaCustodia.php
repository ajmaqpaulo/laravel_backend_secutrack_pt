<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RutaCustodia extends Model
{
    use HasFactory;

    protected $table = 'rutas_custodia';

    protected $fillable = [
        'cliente_id', 'oficial_id', 'vehiculo_id', 'nombre', 'tipo',
        'inicio_programado', 'fin_programado', 'inicio_real', 'fin_real',
        'estado', 'notas',
    ];

    protected $casts = [
        'inicio_programado' => 'datetime',
        'fin_programado' => 'datetime',
        'inicio_real' => 'datetime',
        'fin_real' => 'datetime',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function oficial(): BelongsTo
    {
        return $this->belongsTo(Oficial::class);
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }
}
