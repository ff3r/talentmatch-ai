<?php

namespace App\Http\Controllers\Api\V1\Reclutador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reclutador\StoreMensajeRequest;
use App\Models\MensajeSeleccion;
use App\Models\Postulacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @group Reclutador y Matching IA
 */
class MensajeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $rawId = $request->query('id_postulacion') ?? $request->query('id');
        $appId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($appId === false) {
            return $this->error('El identificador no es válido.', 422);
        }

        $postulacion = Postulacion::query()->with('postulante')->find((int) $appId);
        if (!$postulacion) {
            return $this->error('Postulación no disponible.', 403);
        }

        Gate::authorize('manageAsReclutador', $postulacion);

        $rows = MensajeSeleccion::query()
            ->where('id_postulacion', $postulacion->id_postulacion)
            ->where('id_destinatario', (int) $postulacion->postulante->id_usuario)
            ->select(['id_mensaje', 'asunto', 'contenido', 'estado', 'fecha_envio'])
            ->orderByDesc('fecha_creacion')
            ->orderByDesc('id_mensaje')
            ->get()
            ->map(static fn (MensajeSeleccion $m) => [
                'id_mensaje' => (int) $m->id_mensaje,
                'asunto' => $m->asunto,
                'contenido' => $m->contenido,
                'estado' => $m->estado,
                'fecha_envio' => $m->fecha_envio?->format('Y-m-d H:i:s'),
            ])
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Operación completada.',
            'data' => $rows,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function store(StoreMensajeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $postulacion = Postulacion::query()->with('postulante')->find((int) $data['id_postulacion']);
        if (!$postulacion) {
            return $this->error('Postulación no disponible.', 403);
        }

        Gate::authorize('manageAsReclutador', $postulacion);

        $mensaje = MensajeSeleccion::query()->create([
            'id_postulacion' => $postulacion->id_postulacion,
            'id_remitente' => (int) $request->user()->id_usuario,
            'id_destinatario' => (int) $postulacion->postulante->id_usuario,
            'asunto' => $data['asunto'],
            'contenido' => $data['contenido'],
            'estado' => 'enviado',
            'fecha_envio' => now('UTC')->format('Y-m-d H:i:s'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Operación completada.',
            'data' => [
                'id_mensaje' => (int) $mensaje->id_mensaje,
                'estado' => 'enviado',
            ],
            'timestamp' => now()->toIso8601String(),
        ], 201);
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
