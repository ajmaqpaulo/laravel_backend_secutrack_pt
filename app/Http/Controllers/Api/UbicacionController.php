<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Tracking\RecibirUbicacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Recibe batches de puntos GPS del foreground service Android.
 * Validacion HTTP aqui. Toda la logica de negocio (geocerca + bateria +
 * inserts en batch) vive en `App\Services\Tracking\*`.
 */
class UbicacionController extends Controller
{
    public function __construct(
        private readonly RecibirUbicacionService $service,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $oficial = $request->attributes->get('oficial');

        $data = $request->validate([
            'puntos'                  => 'required|array|min:1|max:200',
            'puntos.*.lat'            => 'required|numeric|between:-90,90',
            'puntos.*.lng'            => 'required|numeric|between:-180,180',
            'puntos.*.capturado_at'   => 'required|date',
            'puntos.*.velocidad_kmh'  => 'nullable|numeric|min:0',
            'puntos.*.altitud_m'      => 'nullable|numeric',
            'puntos.*.precision_m'    => 'nullable|numeric|min:0',
            'puntos.*.bateria_pct'    => 'nullable|integer|between:0,100',
            'puntos.*.modo'           => 'nullable|string|in:foreground,background,offline_sync',
        ]);

        $resultado = $this->service->recibir(
            oficialId: (int) $oficial->id,
            puntos: $data['puntos'],
        );

        return response()->json($resultado, 201);
    }
}
