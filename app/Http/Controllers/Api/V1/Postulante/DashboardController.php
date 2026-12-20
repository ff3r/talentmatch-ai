<?php

namespace App\Http\Controllers\Api\V1\Postulante;

use App\Http\Controllers\Controller;
use App\Services\PostulanteOfertaService;
use App\Services\ProfileMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @group Postulante
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly PostulanteOfertaService $ofertaService,
        private readonly ProfileMetricsService $metricsService
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $idPostulante = (int) $usuario->postulante->id_postulante;

        $counts = DB::selectOne("
            SELECT
                (SELECT COUNT(*) FROM postulacion WHERE id_postulante = ? AND estado IN ('enviada','en_revision','preseleccionado','entrevista')) AS activas,
                (SELECT COUNT(*) FROM postulacion WHERE id_postulante = ? AND estado = 'en_revision') AS en_revision,
                (SELECT COUNT(*) FROM entrevista AS i INNER JOIN postulacion AS p ON p.id_postulacion = i.id_postulacion
                    WHERE p.id_postulante = ? AND p.estado NOT IN ('retirada','descartado') AND i.estado = 'programada'
                    AND i.fecha_hora >= UTC_TIMESTAMP()) AS entrevistas,
                (SELECT COUNT(*) FROM oferta_guardada WHERE id_postulante = ?) AS favoritas
        ", [$idPostulante, $idPostulante, $idPostulante, $idPostulante]);

        $metrics = $this->metricsService->getProfileMetrics($idPostulante) ?? [];

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => [
                'activas' => (int) ($counts->activas ?? 0),
                'en_revision' => (int) ($counts->en_revision ?? 0),
                'entrevistas' => (int) ($counts->entrevistas ?? 0),
                'favoritas' => (int) ($counts->favoritas ?? 0),
                'nombre_completo' => $usuario->nombre_completo,
                'ofertas' => $this->ofertaService->listarOfertas($idPostulante, ['orden' => 'match'], null, false, 3),
                'postulaciones' => $this->ofertaService->listarPostulaciones($idPostulante, null, 5),
                ...$metrics,
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
