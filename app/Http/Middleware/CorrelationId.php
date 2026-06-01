<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Acepta o emite X-Request-Id por request. Lo expone en la respuesta y lo
 * inyecta en el LogContext de Laravel para que cada linea de log llevable
 * el id (graceful tracing fin a fin con el cliente Android + dashboard).
 */
class CorrelationId
{
    public const HEADER = 'X-Request-Id';
    public const ATTRIBUTE = 'request_id';

    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->header(self::HEADER);
        if (!is_string($id) || $id === '') {
            $id = bin2hex(random_bytes(8));
        }

        $request->attributes->set(self::ATTRIBUTE, $id);
        Log::shareContext(['requestId' => $id]);

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set(self::HEADER, $id);

        return $response;
    }
}
