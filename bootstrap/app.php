<?php

use App\Exceptions\DomainException;
use App\Exceptions\ValidationFailedException;
use App\Http\Middleware\CorrelationId;
use App\Http\Middleware\PrometheusMetrics;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'oficial.token' => \App\Http\Middleware\OficialTokenAuth::class,
        ]);

        // El orden importa: correlation primero para que TODO el resto pueda
        // leerlo, metrics envuelve para medir incluso requests que fallan,
        // y CSRF queda excluido del API stateless.
        $middleware->api(prepend: [
            CorrelationId::class,
            PrometheusMetrics::class,
        ]);

        $middleware->validateCsrfTokens(except: ['api/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Convertir DomainException a JSON con `code` estable + requestId.
        $exceptions->render(function (DomainException $err, Request $request) {
            return response()->json(
                [
                    'code'      => $err->code,
                    'message'   => $err->getMessage(),
                    'requestId' => $request->attributes->get(CorrelationId::ATTRIBUTE),
                ] + ($err instanceof ValidationFailedException ? ['errors' => $err->errors] : []),
                $err->status,
            );
        });

        // Las ValidationException de Laravel (validate()) tambien deben
        // salir con el shape estable + requestId.
        $exceptions->render(function (ValidationException $err, Request $request) {
            return response()->json(
                [
                    'code'      => 'VALIDATION_FAILED',
                    'message'   => 'Una o mas reglas de validacion fallaron.',
                    'errors'    => $err->errors(),
                    'requestId' => $request->attributes->get(CorrelationId::ATTRIBUTE),
                ],
                422,
            );
        });
    })->create();
