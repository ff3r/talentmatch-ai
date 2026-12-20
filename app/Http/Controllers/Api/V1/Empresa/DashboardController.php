<?php

namespace App\Http\Controllers\Api\V1\Empresa;

use App\Http\Controllers\Controller;
use App\Models\OfertaLaboral;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @group Empresa
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $idEmpresa = (int) $request->user()->empresa->id_empresa;

        $estados = OfertaLaboral::query()
            ->where('id_empresa', $idEmpresa)
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado')
            ->map(static fn ($v) => (int) $v)
            ->all();

        $postulacionesRow = DB::table('postulacion as p')
            ->join('oferta_laboral as o', 'o.id_oferta_laboral', '=', 'p.id_oferta_laboral')
            ->where('o.id_empresa', $idEmpresa)
            ->selectRaw("
                COUNT(*) as total,
                COUNT(CASE WHEN p.estado = 'en_revision' THEN 1 END) as en_revision,
                COUNT(CASE WHEN p.estado = 'contratado' THEN 1 END) as contratados
            ")
            ->first();

        $recientes = OfertaLaboral::query()
            ->with('area:id_catalogo_item,nombre')
            ->withCount('postulaciones')
            ->where('id_empresa', $idEmpresa)
            ->where('estado', 'activa')
            ->orderByDesc('fecha_creacion')
            ->orderByDesc('id_oferta_laboral')
            ->limit(6)
            ->get()
            ->map(static fn (OfertaLaboral $o) => [
                'id_oferta_laboral' => (int) $o->id_oferta_laboral,
                'titulo_puesto' => $o->titulo_puesto,
                'estado' => $o->estado,
                'fecha_creacion' => $o->fecha_creacion?->format('Y-m-d H:i:s'),
                'modalidad' => $o->modalidad,
                'ubicacion' => $o->ubicacion,
                'area' => $o->area?->nombre,
                'postulaciones' => (int) $o->postulaciones_count,
            ])
            ->all();

        $reclutadores = (int) DB::table('reclutador as r')
            ->join('usuario as u', 'u.id_usuario', '=', 'r.id_usuario')
            ->where('r.id_empresa', $idEmpresa)
            ->where('u.estado', 'activo')
            ->count();

        $actividad = DB::table('postulacion as p')
            ->join('oferta_laboral as o', 'o.id_oferta_laboral', '=', 'p.id_oferta_laboral')
            ->join('postulante as c', 'c.id_postulante', '=', 'p.id_postulante')
            ->join('usuario as u', 'u.id_usuario', '=', 'c.id_usuario')
            ->where('o.id_empresa', $idEmpresa)
            ->select([
                'o.titulo_puesto',
                'p.estado',
                'p.fecha_postulacion as fecha',
                'u.nombre_completo',
            ])
            ->orderByDesc('p.fecha_postulacion')
            ->orderByDesc('p.id_postulacion')
            ->limit(5)
            ->get()
            ->all();

        $ultimas = OfertaLaboral::query()
            ->where('id_empresa', $idEmpresa)
            ->select(['id_oferta_laboral', 'titulo_puesto', 'estado', 'fecha_creacion'])
            ->orderByDesc('fecha_creacion')
            ->orderByDesc('id_oferta_laboral')
            ->limit(6)
            ->get()
            ->map(static fn (OfertaLaboral $o) => [
                'id_oferta_laboral' => (int) $o->id_oferta_laboral,
                'titulo_puesto' => $o->titulo_puesto,
                'estado' => $o->estado,
                'fecha_creacion' => $o->fecha_creacion?->format('Y-m-d H:i:s'),
            ])
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => [
                'estados' => $estados,
                'postulaciones' => [
                    'total' => (int) ($postulacionesRow->total ?? 0),
                    'en_revision' => (int) ($postulacionesRow->en_revision ?? 0),
                    'contratados' => (int) ($postulacionesRow->contratados ?? 0),
                ],
                'recientes' => $recientes,
                'reclutadores' => $reclutadores,
                'actividad' => $actividad,
                'ultimas' => $ultimas,
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
