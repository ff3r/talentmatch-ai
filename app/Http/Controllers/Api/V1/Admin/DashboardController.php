<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @group Administrador
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $empStats = DB::selectOne("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN estado_verificacion = 'verificada' THEN 1 ELSE 0 END) AS verificadas,
                SUM(CASE WHEN estado_verificacion = 'pendiente' THEN 1 ELSE 0 END) AS pendientes,
                SUM(CASE WHEN suspendida = 1 THEN 1 ELSE 0 END) AS suspendidas
            FROM empresa
        ");

        $usrStats = DB::selectOne("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN u.estado = 'activo' THEN 1 ELSE 0 END) AS activos,
                SUM(CASE WHEN u.estado = 'inactivo' THEN 1 ELSE 0 END) AS suspendidos,
                SUM(CASE WHEN u.estado = 'pendiente' THEN 1 ELSE 0 END) AS pendientes
            FROM usuario AS u
            INNER JOIN rol AS r ON u.id_rol = r.id_rol
            WHERE LOWER(r.nombre) <> 'administrador'
        ");

        $rolesRows = DB::select("
            SELECT LOWER(r.nombre) AS rol, COUNT(*) AS cantidad
            FROM usuario AS u
            INNER JOIN rol AS r ON u.id_rol = r.id_rol
            WHERE LOWER(r.nombre) <> 'administrador'
            GROUP BY r.nombre
        ");

        $distribucion = [
            'postulante' => 0,
            'empresa' => 0,
            'reclutador' => 0,
        ];
        foreach ($rolesRows as $row) {
            $rol = (string) $row->rol;
            if (array_key_exists($rol, $distribucion)) {
                $distribucion[$rol] = (int) $row->cantidad;
            }
        }

        $ofStats = DB::selectOne("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN estado = 'activa' THEN 1 ELSE 0 END) AS activas,
                SUM(CASE WHEN estado = 'cerrada' THEN 1 ELSE 0 END) AS cerradas
            FROM oferta_laboral
        ");

        $postTotal = (int) DB::table('postulacion')->count();

        $matchRow = DB::selectOne("
            SELECT ROUND(AVG(v.puntaje_matching), 1) AS promedio
            FROM coincidencia AS c
            INNER JOIN evaluacion_ia AS v ON v.id_evaluacion_ia = c.id_evaluacion_vigente
        ");
        $matchAvg = $matchRow && $matchRow->promedio !== null ? (float) $matchRow->promedio : 0.0;

        $catPendientes = (int) DB::table('catalogo_item')
            ->where('estado', 'pendiente_revision')
            ->count();

        $loginFallidos = (int) DB::table('auditoria_evento')
            ->where('categoria', 'seguridad')
            ->where('resultado', 'DENEGADO')
            ->count();

        // indicadores reales de ejecucion ia a partir de ia_traza
        $iaStats = DB::selectOne("
            SELECT
                COUNT(*) AS total_trazas,
                ROUND(AVG(latencia_ms), 1) AS latencia_promedio_ms,
                SUM(CASE WHEN estado = 'fallback' THEN 1 ELSE 0 END) AS fallbacks,
                SUM(COALESCE(tokens_entrada, 0) + COALESCE(tokens_salida, 0)) AS tokens_totales,
                ROUND(SUM(COALESCE(costo_estimado_usd, 0)), 6) AS costo_total_usd
            FROM ia_traza
        ");

        $iaTotal = (int) ($iaStats->total_trazas ?? 0);
        $iaFallbacks = (int) ($iaStats->fallbacks ?? 0);
        $iaLatencia = $iaStats && $iaStats->latencia_promedio_ms !== null
            ? (float) $iaStats->latencia_promedio_ms
            : 0.0;
        $iaTasaFallback = $iaTotal > 0 ? round(($iaFallbacks / $iaTotal) * 100, 1) : 0.0;

        $iaPorEnfoque = collect(DB::select("
            SELECT
                enfoque,
                COUNT(*) AS total,
                ROUND(AVG(latencia_ms), 1) AS latencia_promedio_ms,
                SUM(CASE WHEN estado = 'fallback' THEN 1 ELSE 0 END) AS fallbacks
            FROM ia_traza
            GROUP BY enfoque
            ORDER BY total DESC
        "))->map(fn ($row) => [
            'enfoque' => $row->enfoque,
            'total' => (int) $row->total,
            'latencia_promedio_ms' => $row->latencia_promedio_ms !== null ? (float) $row->latencia_promedio_ms : 0.0,
            'fallbacks' => (int) $row->fallbacks,
        ])->all();

        $categoria = trim((string) $request->query('categoria', ''));
        $eventosQuery = DB::table('auditoria_evento')
            ->select([
                'id_evento',
                'categoria',
                'accion',
                'actor_nombre',
                'entidad_objetivo',
                'detalle',
                'ip_origen',
                'resultado',
                'created_at',
            ])
            ->orderByDesc('id_evento')
            ->limit(30);

        if ($categoria !== '' && $categoria !== 'all') {
            $eventosQuery->where('categoria', $categoria);
        }

        $eventos = $eventosQuery->get()->map(fn ($ev) => (array) $ev)->all();

        return response()->json([
            'success' => true,
            'message' => 'Resumen administrativo obtenido',
            'data' => [
                'kpis' => [
                    'empresas_total' => (int) ($empStats->total ?? 0),
                    'empresas_verificadas' => (int) ($empStats->verificadas ?? 0),
                    'empresas_pendientes' => (int) ($empStats->pendientes ?? 0),
                    'empresas_suspendidas' => (int) ($empStats->suspendidas ?? 0),
                    'usuarios_total' => (int) ($usrStats->total ?? 0),
                    'usuarios_activos' => (int) ($usrStats->activos ?? 0),
                    'usuarios_suspendidos' => (int) ($usrStats->suspendidos ?? 0),
                    'ofertas_total' => (int) ($ofStats->total ?? 0),
                    'ofertas_activas' => (int) ($ofStats->activas ?? 0),
                    'ofertas_cerradas' => (int) ($ofStats->cerradas ?? 0),
                    'postulaciones_total' => $postTotal,
                    'match_promedio' => $matchAvg,
                    'catalogos_pendientes' => $catPendientes,
                    'login_fallidos' => $loginFallidos,
                    'ia_evaluaciones_total' => $iaTotal,
                    'ia_latencia_promedio_ms' => $iaLatencia,
                    'ia_fallbacks_total' => $iaFallbacks,
                    'ia_tasa_fallback' => $iaTasaFallback,
                ],
                'ia_resumen' => [
                    'evaluaciones_ia' => $iaTotal,
                    'latencia_promedio_ms' => $iaLatencia,
                    'fallbacks' => $iaFallbacks,
                    'tasa_fallback' => $iaTasaFallback,
                    'tokens_totales' => (int) ($iaStats->tokens_totales ?? 0),
                    'costo_total_usd' => $iaStats && $iaStats->costo_total_usd !== null ? (float) $iaStats->costo_total_usd : 0.0,
                    'por_enfoque' => $iaPorEnfoque,
                ],
                'distribucion' => $distribucion,
                'eventos' => $eventos,
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
