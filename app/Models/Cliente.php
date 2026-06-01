<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    use HasFactory;

    protected $table = 'clientes';

    protected $fillable = [
        'nombre', 'tipo', 'contacto_nombre', 'contacto_telefono',
        'contacto_email', 'nit', 'direccion_fiscal', 'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function puntosServicio(): HasMany
    {
        return $this->hasMany(PuntoServicio::class);
    }

    public function rutasCustodia(): HasMany
    {
        return $this->hasMany(RutaCustodia::class);
    }
}
