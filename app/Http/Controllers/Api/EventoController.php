<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventoController extends Controller
{
    public function panico(Request $request)
    {
        $oficial = $request->attributes->get('oficial');

        $data = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'mensaje' => 'nullable|string|max:500',
        ]);

        $now = now()->format('Y-m-d H:i:s');

        // Guardar la ubicación que dispara el pánico
        DB::statement("
            INSERT INTO ubicaciones (oficial_id, capturado_at, recibido_at, modo, created_at, updated_at, coordenada)
            VALUES (?, ?, ?, 'foreground', ?, ?, geography::Point(?, ?, 4326))
        ", [$oficial->id, $now, $now, $now, $now, $data['lat'], $data['lng']]);

        $ubicacionId = DB::getPdo()->lastInsertId();

        DB::statement("
            INSERT INTO eventos (oficial_id, ubicacion_id, tipo, severidad, mensaje, created_at, updated_at, coordenada)
            VALUES (?, ?, 'panico', 'critico', ?, ?, ?, geography::Point(?, ?, 4326))
        ", [
            $oficial->id, $ubicacionId,
            $data['mensaje'] ?? 'Botón de pánico activado',
            $now, $now, $data['lat'], $data['lng'],
        ]);

        return response()->json([
            'ok' => true,
            'mensaje' => 'Alerta crítica notificada al centro de monitoreo',
        ], 201);
    }

    public function atender(Request $request, int $id)
    {
        $data = $request->validate([
            'resolucion' => 'nullable|string|max:2000',
            'usuario_id' => 'nullable|integer|exists:users,id',
        ]);

        $afectados = DB::update("
            UPDATE eventos
            SET atendido_at = ?, atendido_por = ?, resolucion = ?, updated_at = ?
            WHERE id = ? AND atendido_at IS NULL
        ", [now(), $data['usuario_id'] ?? 1, $data['resolucion'] ?? 'Atendido por operador', now(), $id]);

        if ($afectados === 0) {
            return response()->json(['error' => 'evento no encontrado o ya atendido'], 404);
        }

        return response()->json(['ok' => true]);
    }
}
