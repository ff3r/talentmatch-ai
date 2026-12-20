<?php

namespace App\Http\Controllers\Api\V1\Reclutador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reclutador\StoreEntrevistaRequest;
use App\Http\Requests\Reclutador\UpdateEntrevistaEstadoRequest;
use App\Models\Entrevista;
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
class EntrevistaController extends Controller
{
    public function __construct(
        private readonly ReclutadorSelectionService $selectionService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $rawId = $request->query('id_postulacion') ?? $request->query('id');
        $appId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($appId === false) {
            return $this->error('El identificador no es válido.', 422);
        }

        $postulacion = Postulacion::query()->find((int) $appId);
        if (!$postulacion) {
            return $this->error('Postulación no disponible.', 403);
        }

        Gate::authorize('manageAsReclutador', $postulacion);

        $rows = Entrevista::query()
            ->where('id_postulacion', $postulacion->id_postulacion)
            ->select(['id_entrevista', 'fecha_hora', 'enlace', 'mensaje', 'estado'])
            ->orderBy('fecha_hora')
            ->orderBy('id_entrevista')
            ->get()
            ->map(static fn (Entrevista $e) => [
                'id_entrevista' => (int) $e->id_entrevista,
                'fecha_hora' => $e->fecha_hora?->format('Y-m-d H:i:s'),
                'enlace' => $e->enlace,
                'mensaje' => $e->mensaje,
                'estado' => $e->estado,
            ])
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Operación completada.',
            'data' => $rows,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function store(StoreEntrevistaRequest $request): JsonResponse
    {
        $data = $request->validated();
        $postulacion = Postulacion::query()->find((int) $data['id_postulacion']);
        if (!$postulacion) {
            return $this->error('Postulación no disponible.', 403);
        }

        Gate::authorize('manageAsReclutador', $postulacion);

        try {
            $result = DB::transaction(function () use ($postulacion, $request, $data) {
                $locked = Postulacion::query()->where('id_postulacion', $postulacion->id_postulacion)->lockForUpdate()->firstOrFail();

                if (in_array($locked->estado, ReclutadorSelectionService::ETAPAS_CERRADAS, true)) {
                    throw new RuntimeException('La postulación ya está cerrada.', 409);
                }

                $entrevista = Entrevista::query()->create([
                    'id_postulacion' => $locked->id_postulacion,
                    'id_reclutador' => (int) $request->user()->reclutador->id_reclutador,
                    'fecha_hora' => $data['fecha_hora'],
                    'enlace' => ($data['enlace'] ?? '') !== '' ? $data['enlace'] : null,
                    'mensaje' => ($data['mensaje'] ?? '') !== '' ? $data['mensaje'] : null,
                    'estado' => 'programada',
                ]);

                if ($locked->estado !== 'entrevista') {
                    $this->selectionService->cambiarEtapa(
                        $locked,
                        (int) $request->user()->id_usuario,
                        'entrevista',
                        'Se programó una entrevista.',
                        true
                    );
                }

                return [
                    'id_entrevista' => (int) $entrevista->id_entrevista,
                    'estado' => 'programada',
                ];
            });
        } catch (RuntimeException $e) {
            $status = in_array($e->getCode(), [403, 404, 409, 422], true) ? $e->getCode() : 422;
            return $this->error($e->getMessage(), $status);
        }

        return response()->json([
            'success' => true,
            'message' => 'Operación completada.',
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ], 201);
    }

    public function update(UpdateEntrevistaEstadoRequest $request): JsonResponse
    {
        $data = $request->validated();
        $postulacion = Postulacion::query()->find((int) $data['id_postulacion']);
        if (!$postulacion) {
            return $this->error('Postulación no disponible.', 403);
        }

        Gate::authorize('manageAsReclutador', $postulacion);

        try {
            $result = DB::transaction(function () use ($postulacion, $request, $data) {
                $locked = Postulacion::query()->where('id_postulacion', $postulacion->id_postulacion)->lockForUpdate()->firstOrFail();

                $entrevista = Entrevista::query()
                    ->where('id_entrevista', (int) $data['id_entrevista'])
                    ->where('id_postulacion', $locked->id_postulacion)
                    ->lockForUpdate()
                    ->first();

                if (!$entrevista) {
                    throw new RuntimeException('Entrevista no encontrada.', 404);
                }

                if ($data['estado'] === 'programada' && in_array($locked->estado, ReclutadorSelectionService::ETAPAS_CERRADAS, true)) {
                    throw new RuntimeException('La postulación ya está cerrada.', 409);
                }

                $entrevista->update(['estado' => $data['estado']]);

                if ($data['estado'] === 'programada' && $locked->estado !== 'entrevista') {
                    $this->selectionService->cambiarEtapa(
                        $locked,
                        (int) $request->user()->id_usuario,
                        'entrevista',
                        'Se programó una entrevista.',
                        true
                    );
                }

                return [
                    'id_entrevista' => (int) $entrevista->id_entrevista,
                    'estado' => $data['estado'],
                ];
            });
        } catch (RuntimeException $e) {
            $status = in_array($e->getCode(), [403, 404, 409, 422], true) ? $e->getCode() : 422;
            return $this->error($e->getMessage(), $status);
        }

        return response()->json([
            'success' => true,
            'message' => 'Operación completada.',
            'data' => $result,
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
