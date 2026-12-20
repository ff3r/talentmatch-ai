<?php

namespace App\Http\Controllers\Api\V1\Postulante;

use App\Http\Controllers\Controller;
use App\Services\PostulanteOfertaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * @group Postulante
 */
class OfertaController extends Controller
{
    public function __construct(
        private readonly PostulanteOfertaService $ofertaService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $idPostulante = (int) $request->user()->postulante->id_postulante;

        if ($request->query('id') !== null) {
            return $this->show($request, $request->query('id'));
        }

        try {
            $rows = $this->ofertaService->listarOfertas($idPostulante, $request->query());
        } catch (RuntimeException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => $rows,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function show(Request $request, mixed $id): JsonResponse
    {
        $idPostulante = (int) $request->user()->postulante->id_postulante;
        $ofertaId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($ofertaId === false) {
            return $this->error('El identificador no es válido.', 422);
        }

        $items = $this->ofertaService->listarOfertas($idPostulante, [], (int) $ofertaId);
        $item = $items[0] ?? null;
        if (!$item) {
            return $this->error('La oferta no está disponible.', 404);
        }

        $item['requisitos'] = DB::table('requisito_oferta as r')
            ->join('catalogo_item as c', 'c.id_catalogo_item', '=', 'r.id_catalogo_item')
            ->where('r.id_oferta_laboral', (int) $ofertaId)
            ->select(['c.nombre', 'c.categoria', 'r.nivel_requerido', 'r.obligatorio'])
            ->orderByDesc('r.obligatorio')
            ->orderBy('c.nombre')
            ->get()
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => $item,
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
