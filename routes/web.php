<?php

use App\Http\Controllers\Web\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'landing'])->name('home');

// redirecciones de compatibilidad para rutas heredadas con extension html
Route::get('/index.html', [PageController::class, 'redirectLegacy']);

Route::get('/{section}/{page}.html', [PageController::class, 'redirectLegacy'])
    ->where([
        'section' => 'auth|empresa|postulante|reclutador|admin',
        'page' => '[a-z0-9-]+',
    ]);

// rutas limpias para las vistas blade de los cuatro roles y autenticacion
Route::get('/{section}/{page}', [PageController::class, 'show'])
    ->where([
        'section' => 'auth|empresa|postulante|reclutador|admin',
        'page' => '[a-z0-9-]+',
    ]);
