<?php

namespace App\Http\Controllers\Api\V1\Reclutador;

use App\Http\Controllers\Controller;
use App\Models\OfertaLaboral;
use App\Services\ProfileMetricsService;
use App\Services\ReclutadorSelectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * @group Reclutador y Matching IA
 */
class CandidatoController extends Controller
{
    public function __construct(
        private readonly ReclutadorSelectionService $selectionService,
        private readonly ProfileMetricsService $metricsService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $rawOferta = $request->query('id_oferta_laboral') ?? $request->query('id_oferta');
        $ofertaId = filter_var($rawOferta, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($ofertaId === false) {
            return $this->error('El identificador no es válido.', 422);
        }

        $oferta = OfertaLaboral::query()->find((int) $ofertaId);
        if (!$oferta) {
            return $this->error('La oferta no está asignada a tu cuenta.', 403);
        }

        Gate::authorize('manageAsReclutador', $oferta);

        $rawId = $request->query('id');
        $postulanteId = null;
        if ($rawId !== null && $rawId !== '') {
            $parsed = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($parsed === false) {
                return $this->error('El identificador no es válido.', 422);
            }
            $postulanteId = (int) $parsed;
        }

        $soloPostulados = $request->query('ambito') === 'postulados';
        $rows = $this->selectionService->candidatosOferta((int) $ofertaId, $soloPostulados, $postulanteId);

        foreach ($rows as &$row) {
            $pid = (int) $row['id_postulante'];
            $row += ($this->metricsService->getProfileMetrics($pid) ?? []);

            if ($postulanteId !== null) {
                $row += $this->selectionService->seccionesPerfilPostulante($pid);
                $extras = DB::table('postulante')
                    ->where('id_postulante', $pid)
                    ->select(['salario_minimo', 'moneda_salario', 'puesto_deseado'])
                    ->first();
                if ($extras) {
                    $row += (array) $extras;
                }
                $row += $this->selectionService->detallesYTraza(
                    $row['id_evaluacion_ia'] === null ? null : (int) $row['id_evaluacion_ia']
                );
            } else {
                $row['postulante_competencia'] = DB::table('postulante_competencia as pc')
                    ->join('catalogo_item as i', 'i.id_catalogo_item', '=', 'pc.id_catalogo_item')
                    ->where('pc.id_postulante', $pid)
                    ->select(['i.nombre', 'pc.nivel'])
                    ->orderBy('i.nombre')
                    ->get()
                    ->map(static fn ($c) => (array) $c)
                    ->all();
            }
        }
        unset($row);

        if ($postulanteId !== null && $rows === []) {
            return $this->error('Perfil no disponible.', 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Operación completada.',
            'data' => $postulanteId !== null ? $rows[0] : $rows,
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
