<?php

namespace App\Services\Tracking;

use Illuminate\Support\Facades\DB;

/**
 * Persiste eventos de alerta en la tabla `eventos`. Vive como clase aparte
 * para que las dos services de deteccion (`DetectarSalidaGeocerca` y
 * `AlertaBateria`) compartan la misma puerta de salida, y para que un test
 * pueda mockearla y verificar las alertas que SE INTENTARON crear sin
 * tocar la DB.
 */
class AlertaPersister
{
    /**
     * @param array<string, mixed> $payload
     */
    public function persistir(array $payload): void
    {
        DB::table('eventos')->insert($payload);
    }
}
