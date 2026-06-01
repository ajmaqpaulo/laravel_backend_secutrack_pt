<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Oficial extends Model
{
    use HasFactory;

    protected $table = 'oficiales';

    protected $fillable = [
        'codigo', 'cui', 'nombres', 'apellidos', 'fecha_nacimiento',
        'telefono', 'foto_path', 'rol', 'licencia_digessp',
        'licencia_vence', 'fecha_alta', 'fecha_baja', 'estado',
        'app_token', 'ultima_actividad_at',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'licencia_vence' => 'date',
        'fecha_alta' => 'date',
        'fecha_baja' => 'date',
        'ultima_actividad_at' => 'datetime',
    ];

    protected $hidden = ['app_token'];

    public function getNombreCompletoAttribute(): string
    {
        return trim($this->nombres . ' ' . $this->apellidos);
    }

    public function turnos(): HasMany
    {
        return $this->hasMany(Turno::class);
    }

    public function ubicaciones(): HasMany
    {
        return $this->hasMany(Ubicacion::class);
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class);
    }

    public function rutasCustodia(): HasMany
    {
        return $this->hasMany(RutaCustodia::class);
    }

    public function ultimaUbicacion()
    {
        return $this->hasOne(Ubicacion::class)->latestOfMany('capturado_at');
    }
}
