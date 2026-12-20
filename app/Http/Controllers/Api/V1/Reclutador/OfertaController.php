<?php

namespace App\Http\Controllers\Api\V1\Reclutador;

use App\Http\Controllers\Controller;
use App\Models\OfertaLaboral;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * @group Reclutador y Matching IA
 */
class OfertaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if ($request->query('id') !== null) {
            return $this->show($request, $request->query('id'));
        }

        $reclutador = $request->user()->reclutador;
        $rows = $this->queryAssignedOffers((int) $reclutador->id_empresa, (int) $reclutador->id_reclutador);

        return response()->json([
            'success' => true,
            'message' => 'Operación completada.',
            'data' => $rows,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function show(Request $request, mixed $id): JsonResponse
    {
        $ofertaId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($ofertaId === false) {
            return $this->error('El identificador no es válido.', 422);
        }

        $oferta = OfertaLaboral::query()->find((int) $ofertaId);
        if (!$oferta) {
            return $this->error('La oferta no está asignada a tu cuenta.', 403);
        }

        Gate::authorize('manageAsReclutador', $oferta);

        $reclutador = $request->user()->reclutador;
        $rows = $this->queryAssignedOffers((int) $reclutador->id_empresa, (int) $reclutador->id_reclutador, (int) $ofertaId);

        return response()->json([
            'success' => true,
            'message' => 'Operación completada.',
            'data' => $rows[0] ?? null,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    private function queryAssignedOffers(int $idEmpresa, int $idReclutador, ?int $idOferta = null): array
    {
        $query = DB::table('oferta_laboral as o')
            ->join('oferta_reclutador as a', function ($join) {
                $join->on('a.id_oferta_laboral', '=', 'o.id_oferta_laboral')
                    ->on('a.id_empresa', '=', 'o.id_empresa');
            })
            ->join('empresa as e', 'e.id_empresa', '=', 'o.id_empresa')
            ->leftJoin('catalogo_item as i', 'i.id_catalogo_item', '=', 'o.id_area')
            ->where('a.id_empresa', $idEmpresa)
            ->where('a.id_reclutador', $idReclutador);

        if ($idOferta !== null) {
            $query->where('o.id_oferta_laboral', $idOferta);
        }

        $rows = $query
            ->select([
                'o.id_oferta_laboral',
                'o.codigo_oferta',
                'o.titulo_puesto',
                'o.descripcion',
                'o.estado',
                'o.id_area',
                'i.nombre as area',
                'o.modalidad',
                'o.ubicacion',
                'o.fecha_publicacion',
                'o.fecha_vencimiento',
                'e.razon_social',
                DB::raw('(SELECT COUNT(*) FROM postulacion p WHERE p.id_oferta_laboral = o.id_oferta_laboral) as postulaciones'),
                DB::raw('(SELECT COUNT(*) FROM coincidencia c INNER JOIN evaluacion_ia v ON v.id_evaluacion_ia = c.id_evaluacion_vigente WHERE c.id_oferta_laboral = o.id_oferta_laboral AND c.requiere_recalculo = 0) as evaluados'),
            ])
            ->orderByDesc('o.fecha_creacion')
            ->orderByDesc('o.id_oferta_laboral')
            ->get();

        return $rows->map(static function ($row) {
            $item = (array) $row;
            $item['requisitos'] = DB::table('requisito_oferta as r')
                ->join('catalogo_item as i', 'i.id_catalogo_item', '=', 'r.id_catalogo_item')
                ->where('r.id_oferta_laboral', $item['id_oferta_laboral'])
                ->select(['i.nombre', 'i.categoria', 'r.nivel_requerido', 'r.obligatorio'])
                ->orderBy('i.nombre')
                ->get()
                ->map(static fn ($req) => (array) $req)
                ->all();
            return $item;
        })->all();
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
