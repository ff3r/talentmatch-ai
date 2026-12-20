<?php

namespace App\Http\Controllers\Api\V1\Reclutador;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @group Reclutador y Matching IA
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $reclutador = $request->user()->reclutador;
        $idEmpresa = (int) $reclutador->id_empresa;
        $idReclutador = (int) $reclutador->id_reclutador;

        $ofertasActivas = (int) DB::table('oferta_laboral as o')
            ->join('oferta_reclutador as a', function ($join) {
                $join->on('a.id_oferta_laboral', '=', 'o.id_oferta_laboral')
                    ->on('a.id_empresa', '=', 'o.id_empresa');
            })
            ->where('a.id_empresa', $idEmpresa)
            ->where('a.id_reclutador', $idReclutador)
            ->where('o.estado', 'activa')
            ->count();

        $postulacionesPorEtapa = DB::table('oferta_laboral as o')
            ->join('oferta_reclutador as a', function ($join) {
                $join->on('a.id_oferta_laboral', '=', 'o.id_oferta_laboral')
                    ->on('a.id_empresa', '=', 'o.id_empresa');
            })
            ->join('postulacion as p', 'p.id_oferta_laboral', '=', 'o.id_oferta_laboral')
            ->where('a.id_empresa', $idEmpresa)
            ->where('a.id_reclutador', $idReclutador)
            ->selectRaw('p.estado, COUNT(*) as cantidad')
            ->groupBy('p.estado')
            ->pluck('cantidad', 'estado')
            ->map(static fn ($v) => (int) $v)
            ->all();

        $entrevistasProximas = (int) DB::table('oferta_laboral as o')
            ->join('oferta_reclutador as a', function ($join) {
                $join->on('a.id_oferta_laboral', '=', 'o.id_oferta_laboral')
                    ->on('a.id_empresa', '=', 'o.id_empresa');
            })
            ->join('postulacion as p', 'p.id_oferta_laboral', '=', 'o.id_oferta_laboral')
            ->join('entrevista as i', 'i.id_postulacion', '=', 'p.id_postulacion')
            ->where('a.id_empresa', $idEmpresa)
            ->where('a.id_reclutador', $idReclutador)
            ->where('i.estado', 'programada')
            ->where('i.fecha_hora', '>=', now('UTC')->format('Y-m-d H:i:s'))
            ->count();

        $evaluacionesPendientes = (int) DB::table('oferta_laboral as o')
            ->join('oferta_reclutador as a', function ($join) {
                $join->on('a.id_oferta_laboral', '=', 'o.id_oferta_laboral')
                    ->on('a.id_empresa', '=', 'o.id_empresa');
            })
            ->join('coincidencia as c', 'c.id_oferta_laboral', '=', 'o.id_oferta_laboral')
            ->where('a.id_empresa', $idEmpresa)
            ->where('a.id_reclutador', $idReclutador)
            ->where(function ($q) {
                $q->where('c.requiere_recalculo', 1)
                    ->orWhereNull('c.id_evaluacion_vigente');
            })
            ->count();

        return response()->json([
            'success' => true,
            'message' => 'Operación completada.',
            'data' => [
                'ofertas_activas' => $ofertasActivas,
                'postulaciones_por_etapa' => $postulacionesPorEtapa,
                'entrevistas_proximas' => $entrevistasProximas,
                'evaluaciones_pendientes' => $evaluacionesPendientes,
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
