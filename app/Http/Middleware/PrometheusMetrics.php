<?php

namespace App\Http\Middleware;

use App\Support\Metrics\Registry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PrometheusMetrics
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);
        $method = $request->getMethod();
        $route = $this->normalizeRoute($request);

        /** @var Response $response */
        $response = $next($request);

        $seconds = microtime(true) - $start;
        Registry::httpRequests()->inc([$method, $route, (string) $response->getStatusCode()]);
        Registry::httpDuration()->observe($seconds, [$method, $route]);

        return $response;
    }

    /**
     * Normaliza la ruta usando el pattern matcheado de Laravel para mantener
     * cardinalidad baja: `/api/oficiales/42/historico` -> `/api/oficiales/{id}/historico`.
     */
    private function normalizeRoute(Request $request): string
    {
        $route = $request->route();
        if ($route === null) {
            return $request->path();
        }
        return '/' . ltrim((string) $route->uri(), '/');
    }
}
