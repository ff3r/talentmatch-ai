<?php

namespace App\Http\Controllers\Api\V1\Postulante;

use App\Http\Controllers\Controller;
use App\Http\Requests\Postulante\StorePostulacionRequest;
use App\Jobs\EvaluatePostulacionJob;
use App\Models\Curriculum;
use App\Models\HistorialPostulacion;
use App\Models\Postulacion;
use App\Models\Postulante;
use App\Services\CvStorageService;
use App\Services\PostulanteOfertaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * @group Postulante
 */
class PostulacionController extends Controller
{
    public function __construct(
        private readonly PostulanteOfertaService $ofertaService,
        private readonly CvStorageService $cvStorage
    ) {}

    public function index(Request $request): JsonResponse
    {
        $idPostulante = (int) $request->user()->postulante->id_postulante;

        if ($request->query('id') !== null) {
            return $this->show($request, $request->query('id'));
        }

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => $this->ofertaService->listarPostulaciones($idPostulante),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function show(Request $request, mixed $id): JsonResponse
    {
        $usuario = $request->user();
        $idPostulante = (int) $usuario->postulante->id_postulante;
        $appId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($appId === false) {
            return $this->error('El identificador no es válido.', 422);
        }

        $rows = $this->ofertaService->listarPostulaciones($idPostulante, (int) $appId);
        $row = $rows[0] ?? null;
        if (!$row) {
            return $this->error('Postulación no encontrada.', 404);
        }

        $row['historial'] = DB::table('historial_postulacion')
            ->where('id_postulacion', (int) $appId)
            ->where('visible_postulante', 1)
            ->select(['estado_anterior', 'estado_nuevo', 'nota', 'fecha_evento'])
            ->orderBy('fecha_evento')
            ->orderBy('id_historial')
            ->get()
            ->all();

        $row['entrevistas'] = DB::table('entrevista')
            ->where('id_postulacion', (int) $appId)
            ->select(['id_entrevista', 'fecha_hora', 'enlace', 'mensaje', 'estado'])
            ->orderBy('fecha_hora')
            ->get()
            ->all();

        $row['mensajes'] = DB::table('mensaje_seleccion')
            ->where('id_postulacion', (int) $appId)
            ->where('id_destinatario', (int) $usuario->id_usuario)
            ->where('estado', 'enviado')
            ->select(['id_mensaje', 'asunto', 'contenido', 'fecha_envio'])
            ->orderByDesc('fecha_envio')
            ->orderByDesc('id_mensaje')
            ->get()
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => $row,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function store(StorePostulacionRequest $request): JsonResponse
    {
        $usuario = $request->user();
        $idPostulante = (int) $usuario->postulante->id_postulante;
        $idUsuario = (int) $usuario->id_usuario;
        $data = $request->validated();
        $idOferta = (int) $data['id_oferta_laboral'];

        try {
            $result = DB::transaction(function () use ($idPostulante, $idUsuario, $idOferta, $data) {
                Postulante::query()->where('id_postulante', $idPostulante)->lockForUpdate()->firstOrFail();

                $duplicada = Postulacion::query()
                    ->where('id_oferta_laboral', $idOferta)
                    ->where('id_postulante', $idPostulante)
                    ->exists();

                if ($duplicada) {
                    throw new RuntimeException('Ya registraste una postulación a esta oferta.', 409);
                }

                $disponible = DB::selectOne(
                    'SELECT o.id_oferta_laboral FROM oferta_laboral o INNER JOIN empresa e ON e.id_empresa = o.id_empresa WHERE o.id_oferta_laboral = ? AND '
                    . PostulanteOfertaService::OFERTA_DISPONIBLE_SQL . ' FOR UPDATE',
                    [$idOferta]
                );

                if (!$disponible) {
                    throw new RuntimeException('La oferta no está disponible para postular.', 400);
                }

                // congela la version vigente del curriculum al momento de postular
                $cv = Curriculum::query()
                    ->where('id_postulante', $idPostulante)
                    ->where('es_actual', true)
                    ->first();

                if (!$cv || $this->cvStorage->resolvePath($cv->ruta_archivo) === null) {
                    throw new RuntimeException('Carga un CV en PDF desde tu perfil antes de postular.', 422);
                }

                if (isset($data['id_curriculum_esperado']) && (int) $data['id_curriculum_esperado'] !== (int) $cv->id_curriculum) {
                    throw new RuntimeException('Tu CV vigente cambió. Vuelve a abrir el formulario para revisar el archivo.', 409);
                }

                $postulacion = Postulacion::query()->create([
                    'id_oferta_laboral' => $idOferta,
                    'id_postulante' => $idPostulante,
                    'id_curriculum' => $cv->id_curriculum,
                    'codigo_postulacion' => 'POST-' . strtoupper(bin2hex(random_bytes(8))),
                    'estado' => 'enviada',
                    'pretension_salarial' => $data['pretension_salarial'] ?? null,
                    'moneda_pretension' => ($data['pretension_salarial'] ?? null) !== null ? ($data['moneda_pretension'] ?? null) : null,
                    'disponibilidad' => ($data['disponibilidad'] ?? '') !== '' ? trim((string) $data['disponibilidad']) : null,
                    'mensaje' => ($data['mensaje'] ?? '') !== '' ? trim((string) $data['mensaje']) : null,
                ]);

                HistorialPostulacion::query()->create([
                    'id_postulacion' => $postulacion->id_postulacion,
                    'id_usuario_actor' => $idUsuario,
                    'estado_anterior' => null,
                    'estado_nuevo' => 'enviada',
                    'visible_postulante' => true,
                ]);

                return [
                    'id_postulacion' => (int) $postulacion->id_postulacion,
                    'id_curriculum' => (int) $cv->id_curriculum,
                    'estado' => 'enviada',
                ];
            });
        } catch (RuntimeException $e) {
            $status = in_array($e->getCode(), [400, 404, 409, 422], true) ? $e->getCode() : 422;
            return $this->error($e->getMessage(), $status);
        }

        // encola la evaluacion asincrona solo despues de confirmar la postulacion en bd
        EvaluatePostulacionJob::dispatch($result['id_postulacion'])->afterCommit();

        return response()->json([
            'success' => true,
            'message' => 'Postulación enviada.',
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ], 201);
    }

    public function retirar(Request $request, ?int $id = null): JsonResponse
    {
        $usuario = $request->user();
        $idPostulante = (int) $usuario->postulante->id_postulante;
        $idUsuario = (int) $usuario->id_usuario;
        $rawId = $id ?? $request->input('id_postulacion') ?? $request->query('id');
        $appId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($appId === false) {
            return $this->error('El identificador no es válido.', 422);
        }

        try {
            $result = DB::transaction(function () use ($idPostulante, $idUsuario, $appId) {
                $postulacion = Postulacion::query()
                    ->where('id_postulacion', (int) $appId)
                    ->where('id_postulante', $idPostulante)
                    ->lockForUpdate()
                    ->first();

                if (!$postulacion) {
                    throw new RuntimeException('Postulación no encontrada.', 404);
                }

                $anterior = $postulacion->estado;
                if (in_array($anterior, ['contratado', 'descartado', 'retirada'], true)) {
                    throw new RuntimeException('La postulación ya está cerrada.', 409);
                }

                $postulacion->update(['estado' => 'retirada']);

                HistorialPostulacion::query()->create([
                    'id_postulacion' => $postulacion->id_postulacion,
                    'id_usuario_actor' => $idUsuario,
                    'estado_anterior' => $anterior,
                    'estado_nuevo' => 'retirada',
                    'visible_postulante' => true,
                ]);

                return [
                    'id_postulacion' => (int) $postulacion->id_postulacion,
                    'estado' => 'retirada',
                ];
            });
        } catch (RuntimeException $e) {
            $status = in_array($e->getCode(), [404, 409, 422], true) ? $e->getCode() : 422;
            return $this->error($e->getMessage(), $status);
        }

        return response()->json([
            'success' => true,
            'message' => 'Postulación retirada.',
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
