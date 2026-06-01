<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('dashboard'));
Route::get('/historico/{oficialId}', fn (int $oficialId) => view('historico', ['oficialId' => $oficialId]));
