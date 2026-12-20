<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogoController;
use App\Http\Controllers\Api\V1\Empresa\DashboardController as EmpresaDashboardController;
use App\Http\Controllers\Api\V1\Empresa\OfertaController as EmpresaOfertaController;
use App\Http\Controllers\Api\V1\Empresa\PerfilController as EmpresaPerfilController;
use App\Http\Controllers\Api\V1\Empresa\ReclutadorController as EmpresaReclutadorController;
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

    // modulo empresa con aislamiento estricto por id_empresa
    Route::prefix('empresa')
        ->middleware(['auth:sanctum', 'active.account', 'role:empresa'])
        ->group(function () {
            Route::get('/acceso', [AuthController::class, 'verificarAcceso']);
            Route::get('/dashboard', EmpresaDashboardController::class);

            Route::get('/perfil', [EmpresaPerfilController::class, 'show']);
            Route::put('/perfil', [EmpresaPerfilController::class, 'update']);

            Route::get('/ofertas', [EmpresaOfertaController::class, 'index']);
            Route::post('/ofertas', [EmpresaOfertaController::class, 'store']);
            Route::get('/ofertas/{id}', [EmpresaOfertaController::class, 'show'])->whereNumber('id');
            Route::put('/ofertas/{id}', [EmpresaOfertaController::class, 'update'])->whereNumber('id');
            Route::patch('/ofertas/{id}', [EmpresaOfertaController::class, 'update'])->whereNumber('id');

            Route::get('/reclutadores', [EmpresaReclutadorController::class, 'index']);
            Route::post('/reclutadores', [EmpresaReclutadorController::class, 'store']);
            Route::patch('/reclutadores', [EmpresaReclutadorController::class, 'toggleEstado']);
            Route::get('/reclutadores/{id}', [EmpresaReclutadorController::class, 'show'])->whereNumber('id');
            Route::put('/reclutadores/{id}', [EmpresaReclutadorController::class, 'update'])->whereNumber('id');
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
