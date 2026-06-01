<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ubicacion extends Model
{
    use HasFactory;

    protected $table = 'ubicaciones';

    protected $fillable = [
        'oficial_id', 'turno_id', 'capturado_at', 'recibido_at',
        'velocidad_kmh', 'altitud_m', 'precision_m', 'bateria_pct', 'modo',
    ];

    protected $casts = [
        'capturado_at' => 'datetime',
        'recibido_at' => 'datetime',
        'velocidad_kmh' => 'decimal:2',
        'altitud_m' => 'decimal:2',
        'precision_m' => 'decimal:2',
        'bateria_pct' => 'integer',
    ];

    public function oficial(): BelongsTo
    {
        return $this->belongsTo(Oficial::class);
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class);
    }
}
