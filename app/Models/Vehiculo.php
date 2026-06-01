<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehiculo extends Model
{
    use HasFactory;

    protected $table = 'vehiculos';

    protected $fillable = [
        'placa', 'tipo', 'marca', 'modelo', 'anio',
        'color', 'blindado', 'estado',
    ];

    protected $casts = [
        'blindado' => 'boolean',
        'anio' => 'integer',
    ];

    public function rutasCustodia(): HasMany
    {
        return $this->hasMany(RutaCustodia::class);
    }
}
