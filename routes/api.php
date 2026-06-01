<?php

use App\Http\Controllers\Api\EventoController;
use App\Http\Controllers\Api\HistoricoController;
use App\Http\Controllers\Api\MonitoreoController;
use App\Http\Controllers\Api\OficialAuthController;
use App\Http\Controllers\Api\UbicacionController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\MetricsController;
use Illuminate\Support\Facades\Route;

// === Observabilidad — no van bajo /api en serio porque son scrape de infra ===
// (Laravel los expone bajo /api por convencion del withRouting api: ..., pero
// son endpoints planos /api/health/* y /api/metrics que K8s/Prometheus llaman.)
Route::get('/health/live', [HealthController::class, 'live']);
Route::get('/health/ready', [HealthController::class, 'ready']);
Route::get('/metrics', MetricsController::class);

// === Endpoints públicos del dashboard (operadores) ===
Route::get('/oficiales/activos', [MonitoreoController::class, 'oficialesActivos']);
Route::get('/eventos/pendientes', [MonitoreoController::class, 'eventosPendientes']);
Route::get('/puntos-servicio', [MonitoreoController::class, 'puntosServicio']);
Route::get('/geocercas', [MonitoreoController::class, 'geocercas']);
Route::get('/oficiales/{id}/historico', [HistoricoController::class, 'recorrido']);
Route::post('/eventos/{id}/atender', [EventoController::class, 'atender']);

// === Login del móvil (sin auth previa) ===
Route::post('/oficial/login', [OficialAuthController::class, 'login']);

// === Endpoints autenticados del móvil (requieren X-Oficial-Token) ===
Route::middleware('oficial.token')->group(function () {
    Route::post('/oficial/logout', [OficialAuthController::class, 'logout']);
    Route::get('/oficial/me', [OficialAuthController::class, 'me']);
    Route::post('/ubicaciones', [UbicacionController::class, 'store']);
    Route::post('/eventos/panico', [EventoController::class, 'panico']);
});
