<?php

use App\Http\Controllers\Api\V1\Admin\CatalogoController as AdminCatalogoController;
use App\Http\Controllers\Api\V1\Admin\CuentaController as AdminCuentaController;
use App\Http\Controllers\Api\V1\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\EmpresaController as AdminEmpresaController;
use App\Http\Controllers\Api\V1\Admin\ExperimentoController as AdminExperimentoController;
use App\Http\Controllers\Api\V1\Admin\ParametroController as AdminParametroController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogoController;
use App\Http\Controllers\Api\V1\CurriculumDownloadController;
use App\Http\Controllers\Api\V1\Empresa\DashboardController as EmpresaDashboardController;
use App\Http\Controllers\Api\V1\Empresa\OfertaController as EmpresaOfertaController;
use App\Http\Controllers\Api\V1\Empresa\PerfilController as EmpresaPerfilController;
use App\Http\Controllers\Api\V1\Empresa\ReclutadorController as EmpresaReclutadorController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\Postulante\CurriculumController as PostulanteCurriculumController;
use App\Http\Controllers\Api\V1\Postulante\DashboardController as PostulanteDashboardController;
use App\Http\Controllers\Api\V1\Postulante\FavoritaController as PostulanteFavoritaController;
use App\Http\Controllers\Api\V1\Postulante\OfertaController as PostulanteOfertaController;
use App\Http\Controllers\Api\V1\Postulante\PerfilController as PostulantePerfilController;
use App\Http\Controllers\Api\V1\Postulante\PostulacionController as PostulantePostulacionController;
use App\Http\Controllers\Api\V1\PublicStatsController;
use App\Http\Controllers\Api\V1\Reclutador\CandidatoController as ReclutadorCandidatoController;
use App\Http\Controllers\Api\V1\Reclutador\DashboardController as ReclutadorDashboardController;
use App\Http\Controllers\Api\V1\Reclutador\EntrevistaController as ReclutadorEntrevistaController;
use App\Http\Controllers\Api\V1\Reclutador\MatchingController as ReclutadorMatchingController;
use App\Http\Controllers\Api\V1\Reclutador\MensajeController as ReclutadorMensajeController;
use App\Http\Controllers\Api\V1\Reclutador\OfertaController as ReclutadorOfertaController;
use App\Http\Controllers\Api\V1\Reclutador\PostulacionController as ReclutadorPostulacionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);
    Route::get('/catalogos/activos', [CatalogoController::class, 'activos']);
    Route::get('/public/stats', PublicStatsController::class);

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

    // modulo postulante con carga segura y extraccion real de pdf
    Route::prefix('postulante')
        ->middleware(['auth:sanctum', 'active.account', 'role:postulante'])
        ->group(function () {
            Route::get('/acceso', [AuthController::class, 'verificarAcceso']);
            Route::get('/dashboard', PostulanteDashboardController::class);

            Route::get('/perfil', [PostulantePerfilController::class, 'show']);
            Route::match(['put', 'post', 'delete'], '/perfil', [PostulantePerfilController::class, 'mutate']);

            Route::get('/cv', [PostulanteCurriculumController::class, 'index']);
            Route::post('/cv', [PostulanteCurriculumController::class, 'store']);

            Route::get('/ofertas', [PostulanteOfertaController::class, 'index']);
            Route::get('/ofertas/{id}', [PostulanteOfertaController::class, 'show'])->whereNumber('id');

            Route::get('/favoritas', [PostulanteFavoritaController::class, 'index']);
            Route::post('/favoritas', [PostulanteFavoritaController::class, 'store']);
            Route::delete('/favoritas', [PostulanteFavoritaController::class, 'destroy']);

            Route::get('/postulaciones', [PostulantePostulacionController::class, 'index']);
            Route::post('/postulaciones', [PostulantePostulacionController::class, 'store']);
            Route::patch('/postulaciones', [PostulantePostulacionController::class, 'retirar']);
            Route::get('/postulaciones/{id}', [PostulantePostulacionController::class, 'show'])->whereNumber('id');
            Route::patch('/postulaciones/{id}', [PostulantePostulacionController::class, 'retirar'])->whereNumber('id');
        });

    Route::get('/cv/{curriculum}/descargar', CurriculumDownloadController::class)
        ->middleware(['auth:sanctum', 'active.account', 'role:postulante|empresa|reclutador'])
        ->whereNumber('curriculum');

    // modulo reclutador con aislamiento estricto por oferta_reclutador
    Route::prefix('reclutador')
        ->middleware(['auth:sanctum', 'active.account', 'role:reclutador'])
        ->group(function () {
            Route::get('/acceso', [AuthController::class, 'verificarAcceso']);
            Route::get('/dashboard', ReclutadorDashboardController::class);

            Route::get('/ofertas', [ReclutadorOfertaController::class, 'index']);
            Route::get('/ofertas/{id}', [ReclutadorOfertaController::class, 'show'])->whereNumber('id');

            Route::get('/candidatos', [ReclutadorCandidatoController::class, 'index']);

            Route::get('/postulaciones', [ReclutadorPostulacionController::class, 'index']);
            Route::patch('/postulaciones', [ReclutadorPostulacionController::class, 'update']);

            Route::get('/entrevistas', [ReclutadorEntrevistaController::class, 'index']);
            Route::post('/entrevistas', [ReclutadorEntrevistaController::class, 'store']);
            Route::patch('/entrevistas', [ReclutadorEntrevistaController::class, 'update']);

            Route::get('/mensajes', [ReclutadorMensajeController::class, 'index']);
            Route::post('/mensajes', [ReclutadorMensajeController::class, 'store']);

            Route::get('/matching', [ReclutadorMatchingController::class, 'index']);
            Route::post('/matching', [ReclutadorMatchingController::class, 'evaluar']);
            Route::post('/matching/evaluar', [ReclutadorMatchingController::class, 'evaluar']);
        });

    // modulo administrador con gobierno de empresas, cuentas, catalogos y parametros ia
    Route::prefix('admin')
        ->middleware(['auth:sanctum', 'active.account', 'role:administrador'])
        ->group(function () {
            Route::get('/acceso', [AuthController::class, 'verificarAcceso']);
            Route::get('/dashboard', AdminDashboardController::class);

            Route::get('/empresas', [AdminEmpresaController::class, 'index']);
            Route::patch('/empresas', [AdminEmpresaController::class, 'update']);

            Route::get('/cuentas', [AdminCuentaController::class, 'index']);
            Route::patch('/cuentas', [AdminCuentaController::class, 'update']);

            Route::get('/catalogos', [AdminCatalogoController::class, 'index']);
            Route::post('/catalogos', [AdminCatalogoController::class, 'store']);
            Route::match(['patch', 'put'], '/catalogos', [AdminCatalogoController::class, 'update']);
            Route::delete('/catalogos', [AdminCatalogoController::class, 'destroy']);

            Route::get('/parametros', [AdminParametroController::class, 'index']);
            Route::match(['put', 'post'], '/parametros', [AdminParametroController::class, 'update']);

            Route::get('/experimentos', [AdminExperimentoController::class, 'index']);
            Route::get('/experimentos/{id}', [AdminExperimentoController::class, 'show'])->whereNumber('id');
            Route::post('/experimentos/{id}/ejecutar', [AdminExperimentoController::class, 'ejecutar'])->whereNumber('id');
            Route::get('/experimentos/{id}/exportar', [AdminExperimentoController::class, 'exportar'])->whereNumber('id');
        });
});
