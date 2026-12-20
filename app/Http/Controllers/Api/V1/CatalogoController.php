<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CatalogoItemResource;
use App\Models\CatalogoItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Sistema y Catalogos Publicos
 */
class CatalogoController extends Controller
{
    private const CATEGORIAS_VALIDAS = [
        'area',
        'habilidad',
        'tecnologia',
        'idioma',
        'formacion',
        'certificacion',
    ];

    /**
     * lista los elementos activos del catalogo
     * @unauthenticated
     * @queryParam categoria string opcional: area, habilidad, tecnologia, idioma, formacion o certificacion. Example: tecnologia
     */
    public function activos(Request $request): JsonResponse
    {
        $categoria = trim((string) $request->query('categoria', ''));

        if ($categoria !== '' && !in_array($categoria, self::CATEGORIAS_VALIDAS, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Categoría de catálogo inválida.',
                'errors' => [
                    'categoria' => ['La categoría debe ser una de: ' . implode(', ', self::CATEGORIAS_VALIDAS)],
                ],
                'timestamp' => now()->toIso8601String(),
            ], 400);
        }

        $query = CatalogoItem::query()
            ->select(['id_catalogo_item', 'categoria', 'codigo', 'nombre', 'descripcion'])
            ->where('estado', 'activo');

        if ($categoria !== '') {
            $query->where('categoria', $categoria);
        }

        $items = $query
            ->orderBy('categoria')
            ->orderBy('nombre')
            ->orderBy('id_catalogo_item')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => CatalogoItemResource::collection($items)->resolve(),
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
