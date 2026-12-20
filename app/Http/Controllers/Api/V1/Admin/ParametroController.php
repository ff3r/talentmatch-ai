<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateParametrosRequest;
use App\Services\AI\MatchingOrchestratorService;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * @group Administrador
 */
class ParametroController extends Controller
{
    private const PESOS = [
        'peso_experiencia',
        'peso_tecnologias',
        'peso_formacion',
        'peso_competencias',
        'peso_idiomas',
    ];

    private const BOOLEANOS = [
        'formato_pdf',
        'analisis_semantico',
        'ocr_parser_cv',
    ];

    private const RANGOS_ENTEROS = [
        'peso_experiencia' => [0, 100],
        'peso_tecnologias' => [0, 100],
        'peso_formacion' => [0, 100],
        'peso_competencias' => [0, 100],
        'peso_idiomas' => [0, 100],
        'umbral_matching' => [0, 100],
        'formato_pdf' => [0, 1],
        'analisis_semantico' => [0, 1],
        'ocr_parser_cv' => [0, 1],
        'max_file_size_mb' => [2, 50],
        'limite_ofertas_empresa' => [1, 100],
        'dias_expiracion_oferta' => [7, 120],
        'session_timeout_min' => [15, 480],
        'max_intentos_login' => [3, 10],
    ];

    public function __construct(
        private readonly AuditService $audit
    ) {}

    public function index(): JsonResponse
    {
        $rows = DB::table('parametro_sistema')
            ->select(['clave', 'valor', 'descripcion', 'updated_at', 'updated_by'])
            ->get();

        $params = [];
        $ultimaActualizacion = null;
        foreach ($rows as $row) {
            $params[$row->clave] = $row->valor;
            if ($row->updated_at !== null && ($ultimaActualizacion === null || $row->updated_at > $ultimaActualizacion)) {
                $ultimaActualizacion = $row->updated_at;
            }
        }

        $historial = DB::table('parametro_historial as h')
            ->join('usuario as u', 'u.id_usuario', '=', 'h.id_usuario_actor')
            ->select([
                'h.clave',
                'h.valor_anterior',
                'h.valor_nuevo',
                'h.motivo',
                'h.fecha_cambio',
                'h.id_usuario_actor',
                DB::raw('COALESCE(u.nombre_completo, u.email) AS actor_nombre'),
            ])
            ->orderByDesc('h.id_parametro_historial')
            ->limit(50)
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Parámetros del sistema obtenidos',
            'data' => [
                'parametros' => $params,
                'ultima_actualizacion' => $ultimaActualizacion,
                'historial' => $historial,
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function update(UpdateParametrosRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $parametros = $validated['parametros'];
        $motivo = trim($validated['motivo']);

        if ($motivo === '') {
            return $this->errorResponse('Indica un motivo para el cambio de parámetros.', 422);
        }

        $normalizados = [];
        foreach ($parametros as $clave => $valor) {
            if ($clave === 'estrategia_matching_default') {
                $estrategia = is_string($valor) ? trim($valor) : '';
                if (!in_array($estrategia, MatchingOrchestratorService::ENFOQUES, true)) {
                    return $this->errorResponse('Estrategia por defecto no válida.', 422);
                }
                $normalizados[$clave] = $estrategia;
                continue;
            }

            if (!isset(self::RANGOS_ENTEROS[$clave])) {
                return $this->errorResponse('Parámetro no disponible: ' . $clave . '.', 422);
            }

            if (in_array($clave, self::BOOLEANOS, true) && is_bool($valor)) {
                $valor = (int) $valor;
            }

            [$minimo, $maximo] = self::RANGOS_ENTEROS[$clave];
            if (
                (!is_int($valor) && !is_string($valor))
                || filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimo, 'max_range' => $maximo]]) === false
            ) {
                return $this->errorResponse('Valor fuera de rango para ' . $clave . '.', 422);
            }

            $normalizados[$clave] = (string) (int) $valor;
        }

        $actor = $request->user();
        $actorNombre = $actor->nombre_completo ?: $actor->email;

        $resultado = DB::transaction(function () use ($normalizados, $motivo, $actor, $actorNombre) {
            $actuales = DB::table('parametro_sistema')
                ->orderBy('clave')
                ->lockForUpdate()
                ->pluck('valor', 'clave')
                ->all();

            $pesosEnviados = array_intersect(array_keys($normalizados), self::PESOS);
            if ($pesosEnviados) {
                $combinados = array_intersect_key($normalizados + $actuales, array_flip(self::PESOS));
                $suma = array_sum(array_map('intval', $combinados));
                if ($suma !== 100) {
                    return ['error' => 'La suma de ponderaciones debe ser exactamente 100%.', 'status' => 422];
                }
            }

            $ahora = now('UTC')->format('Y-m-d H:i:s');
            $cambios = [];

            foreach ($normalizados as $clave => $valor) {
                $anterior = $actuales[$clave] ?? null;
                if ($anterior === $valor) {
                    continue;
                }

                DB::statement(
                    'INSERT INTO parametro_sistema (clave, valor, updated_at, updated_by)
                     VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                         valor = VALUES(valor),
                         updated_at = VALUES(updated_at),
                         updated_by = VALUES(updated_by)',
                    [$clave, $valor, $ahora, $actor->email]
                );

                DB::table('parametro_historial')->insert([
                    'clave' => $clave,
                    'valor_anterior' => $anterior,
                    'valor_nuevo' => $valor,
                    'motivo' => $motivo,
                    'id_usuario_actor' => $actor->id_usuario,
                    'fecha_cambio' => $ahora,
                ]);

                $cambios[] = $clave;
            }

            // invalida coincidencias cuando cambian pesos, umbral o configuracion base de matching
            $afectaMatching = [...self::PESOS, 'umbral_matching', 'analisis_semantico', 'estrategia_matching_default'];
            if (array_intersect($cambios, $afectaMatching)) {
                DB::table('coincidencia')->update(['requiere_recalculo' => 1]);
            }

            $resumenCambios = implode(', ', $cambios);
            if ($cambios) {
                $this->audit->registrar(
                    'parametro',
                    'Parámetros aplicados',
                    $actorNombre,
                    'parametro_sistema',
                    $motivo . ' | Campos: ' . $resumenCambios,
                    'OK',
                    (int) $actor->id_usuario
                );
            }

            return [
                'data' => [
                    'cambios_aplicados' => count($cambios),
                    'resumen' => $resumenCambios,
                ],
            ];
        });

        if (isset($resultado['error'])) {
            return $this->errorResponse($resultado['error'], $resultado['status']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Parámetros aplicados inmediatamente en el sistema',
            'data' => $resultado['data'],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    private function errorResponse(string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => null,
            'timestamp' => now()->toIso8601String(),
        ], $status);
    }
}
