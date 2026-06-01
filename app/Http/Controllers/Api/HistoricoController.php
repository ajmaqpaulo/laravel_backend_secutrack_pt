<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Oficial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HistoricoController extends Controller
{
    public function recorrido(Request $request, int $oficialId)
    {
        $oficial = Oficial::findOrFail($oficialId);

        $desde = $request->query('desde')
            ? \Carbon\Carbon::parse($request->query('desde'))
            : now()->subHours(8);

        $hasta = $request->query('hasta')
            ? \Carbon\Carbon::parse($request->query('hasta'))
            : now();

        $puntos = DB::select("
            SELECT
                coordenada.Lat AS lat,
                coordenada.Long AS lng,
                capturado_at,
                velocidad_kmh,
                bateria_pct
            FROM ubicaciones
            WHERE oficial_id = ?
              AND capturado_at BETWEEN ? AND ?
            ORDER BY capturado_at ASC
        ", [$oficialId, $desde, $hasta]);

        $eventos = DB::select("
            SELECT
                tipo, severidad, mensaje, created_at
            FROM eventos
            WHERE oficial_id = ?
              AND created_at BETWEEN ? AND ?
            ORDER BY created_at ASC
        ", [$oficialId, $desde, $hasta]);

        // Cálculo simple de distancia total (Haversine)
        $distanciaKm = 0;
        for ($i = 1; $i < count($puntos); $i++) {
            $distanciaKm += $this->haversine(
                $puntos[$i - 1]->lat, $puntos[$i - 1]->lng,
                $puntos[$i]->lat, $puntos[$i]->lng
            );
        }

        return response()->json([
            'oficial' => [
                'id' => $oficial->id,
                'codigo' => $oficial->codigo,
                'nombre' => $oficial->nombre_completo,
                'rol' => $oficial->rol,
            ],
            'desde' => $desde->toIso8601String(),
            'hasta' => $hasta->toIso8601String(),
            'distancia_km' => round($distanciaKm, 3),
            'puntos' => $puntos,
            'eventos' => $eventos,
        ]);
    }

    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
