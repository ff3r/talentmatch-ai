<?php

namespace App\Http\Controllers\Api\V1\Reclutador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reclutador\UpdatePostulacionEtapaRequest;
use App\Models\OfertaLaboral;
use App\Models\Postulacion;
use App\Services\ReclutadorSelectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/**
 * @group Reclutador y Matching IA
 */
class PostulacionController extends Controller
{
    public function __construct(
        private readonly ReclutadorSelectionService $selectionService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $rawAppId = $request->query('id_postulacion') ?? $request->query('id');
        if ($rawAppId === null || $rawAppId === '') {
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

            return response()->json([
                'success' => true,
                'message' => 'Operación completada.',
                'data' => $this->selectionService->candidatosOferta((int) $ofertaId, true),
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        $appId = filter_var($rawAppId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($appId === false) {
            return $this->error('El identificador no es válido.', 422);
        }

        $postulacion = Postulacion::query()->with('postulante')->find((int) $appId);
        if (!$postulacion) {
            return $this->error('Postulación no disponible.', 403);
        }

        Gate::authorize('manageAsReclutador', $postulacion);

        $historial = DB::table('historial_postulacion as h')
            ->leftJoin('usuario as u', 'u.id_usuario', '=', 'h.id_usuario_actor')
            ->where('h.id_postulacion', $postulacion->id_postulacion)
            ->select([
                'h.estado_anterior',
                'h.estado_nuevo',
                'h.nota',
                'h.visible_postulante',
                'h.fecha_evento',
                'u.nombre_completo as actor',
            ])
            ->orderBy('h.fecha_evento')
            ->orderBy('h.id_historial')
            ->get()
            ->map(static fn ($h) => (array) $h)
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Operación completada.',
            'data' => [
                'id_postulacion' => (int) $postulacion->id_postulacion,
                'id_oferta_laboral' => (int) $postulacion->id_oferta_laboral,
                'id_postulante' => (int) $postulacion->id_postulante,
                'estado' => $postulacion->estado,
                'id_usuario' => (int) $postulacion->postulante->id_usuario,
                'historial' => $historial,
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function update(UpdatePostulacionEtapaRequest $request): JsonResponse
    {
        $data = $request->validated();
        $postulacion = Postulacion::query()->find((int) $data['id_postulacion']);
        if (!$postulacion) {
            return $this->error('Postulación no disponible.', 403);
        }

        Gate::authorize('manageAsReclutador', $postulacion);

        try {
            DB::transaction(function () use ($postulacion, $request, $data) {
                $locked = Postulacion::query()->where('id_postulacion', $postulacion->id_postulacion)->lockForUpdate()->firstOrFail();
                $this->selectionService->cambiarEtapa(
                    $locked,
                    (int) $request->user()->id_usuario,
                    $data['estado'],
                    trim((string) ($data['nota'] ?? '')),
                    (bool) ($data['visible_postulante'] ?? false)
                );
            });
        } catch (RuntimeException $e) {
            $status = in_array($e->getCode(), [403, 404, 409, 422], true) ? $e->getCode() : 422;
            return $this->error($e->getMessage(), $status);
        }

        return response()->json([
            'success' => true,
            'message' => 'Operación completada.',
            'data' => [
                'id_postulacion' => (int) $postulacion->id_postulacion,
                'estado' => $data['estado'],
            ],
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
