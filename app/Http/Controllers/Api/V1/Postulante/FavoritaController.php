<?php

namespace App\Http\Controllers\Api\V1\Postulante;

use App\Http\Controllers\Controller;
use App\Http\Requests\Postulante\ToggleFavoritaRequest;
use App\Services\PostulanteOfertaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * @group Postulante
 */
class FavoritaController extends Controller
{
    public function __construct(
        private readonly PostulanteOfertaService $ofertaService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $idPostulante = (int) $request->user()->postulante->id_postulante;

        try {
            $rows = $this->ofertaService->listarOfertas($idPostulante, $request->query(), null, true);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => $rows,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function store(ToggleFavoritaRequest $request): JsonResponse
    {
        $idPostulante = (int) $request->user()->postulante->id_postulante;
        $idOferta = (int) $request->validated('id_oferta_laboral');

        if ($this->ofertaService->listarOfertas($idPostulante, [], $idOferta) === []) {
            return response()->json([
                'success' => false,
                'message' => 'La oferta no está disponible.',
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], 404);
        }

        DB::statement("
            INSERT INTO oferta_guardada (id_oferta_laboral, id_postulante)
            VALUES (?, ?) ON DUPLICATE KEY UPDATE fecha_guardado = fecha_guardado
        ", [$idOferta, $idPostulante]);

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => ['guardada' => true],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function destroy(ToggleFavoritaRequest $request): JsonResponse
    {
        $idPostulante = (int) $request->user()->postulante->id_postulante;
        $idOferta = (int) $request->validated('id_oferta_laboral');

        DB::table('oferta_guardada')
            ->where('id_oferta_laboral', $idOferta)
            ->where('id_postulante', $idPostulante)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => ['guardada' => false],
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
