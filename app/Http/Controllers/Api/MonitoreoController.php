<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class MonitoreoController extends Controller
{
    public function oficialesActivos()
    {
        $oficiales = DB::select("
            WITH UltimaUbic AS (
                SELECT u.oficial_id, u.coordenada, u.capturado_at, u.bateria_pct, u.velocidad_kmh,
                       ROW_NUMBER() OVER (PARTITION BY u.oficial_id ORDER BY u.capturado_at DESC) AS rn
                FROM ubicaciones u
            )
            SELECT
                o.id, o.codigo, o.nombres, o.apellidos, o.rol,
                ul.coordenada.Lat AS lat,
                ul.coordenada.Long AS lng,
                ul.capturado_at,
                ul.bateria_pct,
                ul.velocidad_kmh,
                ps.id AS punto_servicio_id,
                ps.nombre AS punto_servicio_nombre,
                CASE WHEN g.id IS NULL THEN 0 ELSE 1 END AS dentro_perimetro
            FROM oficiales o
            INNER JOIN turnos t ON t.oficial_id = o.id AND t.estado = 'en_curso'
            INNER JOIN puntos_servicio ps ON ps.id = t.punto_servicio_id
            LEFT JOIN UltimaUbic ul ON ul.oficial_id = o.id AND ul.rn = 1
            OUTER APPLY (
                SELECT TOP 1 g.id
                FROM geocercas g
                WHERE g.punto_servicio_id = ps.id
                  AND g.tipo = 'perimetro_permitido'
                  AND g.activo = 1
                  AND g.area.STIntersects(ul.coordenada) = 1
            ) g
            WHERE o.estado = 'activo'
            ORDER BY o.codigo
        ");

        return response()->json([
            'count' => count($oficiales),
            'oficiales' => $oficiales,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function eventosPendientes()
    {
        $eventos = DB::select("
            SELECT TOP 50
                e.id, e.tipo, e.severidad, e.mensaje, e.created_at,
                e.oficial_id,
                o.codigo AS oficial_codigo,
                o.nombres + ' ' + o.apellidos AS oficial_nombre
            FROM eventos e
            INNER JOIN oficiales o ON o.id = e.oficial_id
            WHERE e.atendido_at IS NULL
              AND e.severidad IN ('critico', 'warning')
            ORDER BY
                CASE e.severidad WHEN 'critico' THEN 1 WHEN 'warning' THEN 2 ELSE 3 END,
                e.created_at DESC
        ");

        return response()->json(['eventos' => $eventos]);
    }

    public function puntosServicio()
    {
        $puntos = DB::select("
            SELECT
                ps.id, ps.nombre, ps.tipo, ps.direccion, ps.zona, ps.municipio,
                ps.cantidad_oficiales_asignados,
                ps.ubicacion.Lat AS lat,
                ps.ubicacion.Long AS lng,
                c.nombre AS cliente_nombre
            FROM puntos_servicio ps
            INNER JOIN clientes c ON c.id = ps.cliente_id
            WHERE ps.activo = 1
        ");
        return response()->json(['puntos' => $puntos]);
    }

    public function geocercas()
    {
        $geocercas = DB::select("
            SELECT
                g.id, g.nombre, g.tipo, g.forma, g.radio_metros,
                g.centro.Lat AS centro_lat,
                g.centro.Long AS centro_lng,
                g.area.ToString() AS area_wkt
            FROM geocercas g
            WHERE g.activo = 1
        ");

        $result = array_map(function ($g) {
            $vertices = [];
            if (preg_match('/POLYGON\s*\(\s*\((.*?)\)\s*\)/i', $g->area_wkt, $m)) {
                foreach (explode(',', $m[1]) as $pair) {
                    $pair = trim($pair);
                    [$lng, $lat] = preg_split('/\s+/', $pair);
                    $vertices[] = [(float)$lat, (float)$lng];
                }
            }
            return [
                'id' => $g->id,
                'nombre' => $g->nombre,
                'tipo' => $g->tipo,
                'forma' => $g->forma,
                'radio_metros' => $g->radio_metros,
                'centro' => [$g->centro_lat, $g->centro_lng],
                'vertices' => $vertices,
            ];
        }, $geocercas);

        return response()->json(['geocercas' => $result]);
    }
}
