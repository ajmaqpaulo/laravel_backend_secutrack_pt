<?php

namespace App\Http\Middleware;

use App\Exceptions\InvalidTokenException;
use App\Exceptions\TokenRequiredException;
use App\Models\Oficial;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OficialTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?? $request->header('X-Oficial-Token');

        if (!$token) {
            // El handler global lo convierte a {code: TOKEN_REQUIRED, ...} con status 401.
            throw new TokenRequiredException();
        }

        $oficial = Oficial::where('app_token', $token)
            ->where('estado', 'activo')
            ->first();

        if (!$oficial) {
            throw new InvalidTokenException();
        }

        $request->attributes->set('oficial', $oficial);

        $oficial->ultima_actividad_at = now();
        $oficial->saveQuietly();

        return $next($request);
    }
}
