<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Oficial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OficialAuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'codigo' => 'required|string|max:20',
            'cui' => 'required|string|size:13',
        ]);

        $oficial = Oficial::where('codigo', $data['codigo'])
            ->where('cui', $data['cui'])
            ->where('estado', 'activo')
            ->first();

        if (!$oficial) {
            return response()->json(['error' => 'credenciales inválidas o oficial no activo'], 401);
        }

        // Rotar token en cada login para que el viejo deje de funcionar
        $oficial->app_token = Str::random(60);
        $oficial->ultima_actividad_at = now();
        $oficial->save();

        DB::table('eventos')->insert([
            'oficial_id' => $oficial->id,
            'tipo' => 'login',
            'severidad' => 'info',
            'mensaje' => 'Inicio de sesión desde dispositivo móvil',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'oficial' => [
                'id' => $oficial->id,
                'codigo' => $oficial->codigo,
                'nombres' => $oficial->nombres,
                'apellidos' => $oficial->apellidos,
                'rol' => $oficial->rol,
            ],
            'token' => $oficial->app_token,
        ]);
    }

    public function logout(Request $request)
    {
        $oficial = $request->attributes->get('oficial');

        DB::table('eventos')->insert([
            'oficial_id' => $oficial->id,
            'tipo' => 'logout',
            'severidad' => 'info',
            'mensaje' => 'Cierre de sesión desde dispositivo móvil',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $oficial->app_token = null;
        $oficial->save();

        return response()->json(['ok' => true]);
    }

    public function me(Request $request)
    {
        $oficial = $request->attributes->get('oficial');

        $turno = DB::selectOne("
            SELECT TOP 1 t.id, t.tipo, t.inicio_programado, t.fin_programado,
                   ps.id AS punto_servicio_id, ps.nombre AS punto_nombre,
                   ps.ubicacion.Lat AS punto_lat, ps.ubicacion.Long AS punto_lng
            FROM turnos t
            INNER JOIN puntos_servicio ps ON ps.id = t.punto_servicio_id
            WHERE t.oficial_id = ? AND t.estado = 'en_curso'
            ORDER BY t.inicio_real DESC
        ", [$oficial->id]);

        return response()->json([
            'oficial' => $oficial->only(['id', 'codigo', 'nombres', 'apellidos', 'rol']),
            'turno_actual' => $turno,
        ]);
    }
}
