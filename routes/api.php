<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogoController;
use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);
    Route::get('/catalogos/activos', [CatalogoController::class, 'activos']);

    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/registro-empresa', [AuthController::class, 'registrarEmpresa']);
        Route::post('/registro-postulante', [AuthController::class, 'registrarPostulante']);
        Route::post('/activar-cuenta', [AuthController::class, 'activarCuenta']);

        Route::middleware(['auth:sanctum', 'active.account'])->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    // grupos rbac base para modulos protegidos por rol
    Route::prefix('empresa')
        ->middleware(['auth:sanctum', 'active.account', 'role:empresa'])
        ->group(function () {
            Route::get('/acceso', [AuthController::class, 'verificarAcceso']);
        });

    Route::prefix('postulante')
        ->middleware(['auth:sanctum', 'active.account', 'role:postulante'])
        ->group(function () {
            Route::get('/acceso', [AuthController::class, 'verificarAcceso']);
        });

    Route::prefix('reclutador')
        ->middleware(['auth:sanctum', 'active.account', 'role:reclutador'])
        ->group(function () {
            Route::get('/acceso', [AuthController::class, 'verificarAcceso']);
        });

    Route::prefix('admin')
        ->middleware(['auth:sanctum', 'active.account', 'role:administrador'])
        ->group(function () {
            Route::get('/acceso', [AuthController::class, 'verificarAcceso']);
        });
});
