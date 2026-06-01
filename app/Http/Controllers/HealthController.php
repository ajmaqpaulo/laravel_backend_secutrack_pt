<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController
{
    /**
     * Liveness: 200 si el proceso responde. NO toca dependencias — un
     * pod "vivo pero no listo" debe seguir respondiendo aqui para que K8s
     * no lo reinicie mientras la DB se recupera.
     */
    public function live(): JsonResponse
    {
        return response()->json(['status' => 'ok']);
    }

    /**
     * Readiness: 200 si SQL Server responde, 503 si no. El balanceador
     * debe sacar el pod del rotation en 503.
     */
    public function ready(): JsonResponse
    {
        $checks = [];
        $degraded = false;

        try {
            DB::selectOne('SELECT 1 AS x');
            $checks['sqlserver'] = 'ok';
        } catch (Throwable $err) {
            $checks['sqlserver'] = 'down: ' . class_basename($err);
            $degraded = true;
        }

        return response()->json(
            [
                'status' => $degraded ? 'degraded' : 'ready',
                'checks' => $checks,
            ],
            $degraded ? 503 : 200,
        );
    }
}
