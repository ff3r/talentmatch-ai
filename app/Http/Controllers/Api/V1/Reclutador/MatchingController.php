<?php

namespace App\Http\Controllers\Api\V1\Reclutador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reclutador\EvaluarMatchingRequest;
use App\Models\Curriculum;
use App\Models\OfertaLaboral;
use App\Models\Postulante;
use App\Services\AI\MatchingOrchestratorService;
use App\Services\ReclutadorSelectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @group Reclutador y Matching IA
 */
class MatchingController extends Controller
{
    public function __construct(
        private readonly ReclutadorSelectionService $selectionService,
        private readonly MatchingOrchestratorService $orchestrator
    ) {}

    public function index(Request $request): JsonResponse
    {
        $rawOferta = $request->query('id_oferta') ?? $request->query('id_oferta_laboral');
        $ofertaId = filter_var($rawOferta, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($ofertaId === false) {
            return $this->error('El identificador de oferta no es válido.', 422);
        }

        $oferta = OfertaLaboral::query()->find((int) $ofertaId);
        if (!$oferta) {
            return $this->error('La oferta no está asignada a tu cuenta.', 403);
        }

        Gate::authorize('manageAsReclutador', $oferta);

        $rawPostulante = $request->query('id_postulante');
        $postulanteId = null;
        if ($rawPostulante !== null && $rawPostulante !== '') {
            $parsed = filter_var($rawPostulante, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($parsed === false) {
                return $this->error('El identificador de postulante no es válido.', 422);
            }
            $postulanteId = (int) $parsed;
        }

        $soloPostulados = $request->query('ambito') === 'postulados';
        $rows = $this->selectionService->candidatosOferta((int) $ofertaId, $soloPostulados, $postulanteId);

        if ($postulanteId !== null && $rows === []) {
            return $this->error('Candidato no disponible para esta oferta.', 404);
        }

        foreach ($rows as &$row) {
            $evalId = $row['id_evaluacion_ia'] === null ? null : (int) $row['id_evaluacion_ia'];
            $row += $this->selectionService->detallesYTraza($evalId);

            if ($postulanteId !== null) {
                $row['historial'] = $this->selectionService->historialEvaluaciones((int) $ofertaId, $postulanteId);
            }
        }
        unset($row);

        return response()->json([
            'success' => true,
            'message' => 'Operación completada.',
            'data' => $rows,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function evaluar(EvaluarMatchingRequest $request): JsonResponse
    {
        $data = $request->validated();
        $ofertaId = (int) $data['id_oferta_laboral'];
        $oferta = OfertaLaboral::query()->find($ofertaId);
        if (!$oferta) {
            return $this->error('La oferta no está asignada a tu cuenta.', 403);
        }

        Gate::authorize('manageAsReclutador', $oferta);

        $postulanteId = isset($data['id_postulante']) ? (int) $data['id_postulante'] : null;
        $soloPostulados = ($data['ambito'] ?? '') === 'postulados';
        $estrategia = $data['estrategia'] ?? null;

        $candidatos = $this->selectionService->candidatosOferta($ofertaId, $soloPostulados, $postulanteId);
        if ($postulanteId !== null && $candidatos === []) {
            return $this->error('Candidato no disponible para esta oferta.', 404);
        }

        $resultados = [];
        foreach ($candidatos as $row) {
            $postulante = Postulante::query()->find((int) $row['id_postulante']);
            if (!$postulante) {
                continue;
            }

            // respeta el cv congelado de la postulacion si existe o usa el curriculum vigente
            $curriculum = $row['id_curriculum'] !== null
                ? Curriculum::query()->find((int) $row['id_curriculum'])
                : null;

            $resultados[] = $this->orchestrator->evaluateAndPersist(
                $oferta,
                $postulante,
                $curriculum,
                $estrategia
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Evaluación completada.',
            'data' => $resultados,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => null,
            'timestamp' => now()->toIso8601String(),
        ], $status);
    }
}
