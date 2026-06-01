<?php

namespace App\Support\Metrics;

use Prometheus\CollectorRegistry;
use Prometheus\Counter;
use Prometheus\Histogram;
use Prometheus\Storage\InMemory;

/**
 * Singleton del registry Prometheus. Mantenemos los counters/histogramas
 * preregistrados al primer uso para que /metrics devuelva siempre la
 * misma shape — el scrape no tiene que esperar a que pase trafico.
 *
 * En produccion con multiples workers (php-fpm), reemplazar `InMemory`
 * por `Redis` o `APC` para que las metricas se compartan entre procesos.
 */
class Registry
{
    private static ?CollectorRegistry $registry = null;
    private const NAMESPACE = 'secutrack';

    public static function registry(): CollectorRegistry
    {
        if (self::$registry === null) {
            self::$registry = new CollectorRegistry(new InMemory());
            self::prewarm(self::$registry);
        }
        return self::$registry;
    }

    public static function httpRequests(): Counter
    {
        return self::registry()->getOrRegisterCounter(
            self::NAMESPACE,
            'http_requests_total',
            'HTTP requests procesadas',
            ['method', 'route', 'status'],
        );
    }

    public static function httpDuration(): Histogram
    {
        return self::registry()->getOrRegisterHistogram(
            self::NAMESPACE,
            'http_request_seconds',
            'Duracion de requests HTTP',
            ['method', 'route'],
            [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2, 5],
        );
    }

    public static function ubicacionesRecibidas(): Counter
    {
        return self::registry()->getOrRegisterCounter(
            self::NAMESPACE,
            'ubicaciones_recibidas_total',
            'Puntos GPS recibidos del foreground service',
        );
    }

    public static function alertasGeneradas(): Counter
    {
        return self::registry()->getOrRegisterCounter(
            self::NAMESPACE,
            'alertas_generadas_total',
            'Alertas emitidas',
            ['tipo'],
        );
    }

    /** Toca cada metrica una vez con valor 0 para que /metrics devuelva shape estable. */
    private static function prewarm(CollectorRegistry $r): void
    {
        $r->getOrRegisterCounter(self::NAMESPACE, 'http_requests_total', 'HTTP requests procesadas', ['method', 'route', 'status']);
        $r->getOrRegisterHistogram(self::NAMESPACE, 'http_request_seconds', 'Duracion de requests HTTP', ['method', 'route'], [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2, 5]);
        $r->getOrRegisterCounter(self::NAMESPACE, 'ubicaciones_recibidas_total', 'Puntos GPS recibidos del foreground service');
        $r->getOrRegisterCounter(self::NAMESPACE, 'alertas_generadas_total', 'Alertas emitidas', ['tipo']);
    }
}
