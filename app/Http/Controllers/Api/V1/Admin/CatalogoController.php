<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCatalogoItemRequest;
use App\Http\Requests\Admin\UpdateCatalogoItemRequest;
use App\Services\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @group Administrador
 */
class CatalogoController extends Controller
{
    private const CATEGORIAS_VALIDAS = ['area', 'habilidad', 'tecnologia', 'idioma', 'formacion', 'certificacion'];
    private const ESTADOS_VALIDOS = ['activo', 'inactivo', 'pendiente_revision'];

    private const USOS_CATALOGO_SQL = '(SELECT COUNT(*) FROM oferta_laboral WHERE id_area = c.id_catalogo_item)
        + (SELECT COUNT(*) FROM oferta_laboral WHERE id_nivel_formacion = c.id_catalogo_item)
        + (SELECT COUNT(*) FROM requisito_oferta WHERE id_catalogo_item = c.id_catalogo_item)
        + (SELECT COUNT(*) FROM postulante_competencia WHERE id_catalogo_item = c.id_catalogo_item)
        + (SELECT COUNT(*) FROM formacion WHERE id_nivel_formacion = c.id_catalogo_item)
        + (SELECT COUNT(*) FROM certificacion_postulante WHERE id_catalogo_item = c.id_catalogo_item)
        + (SELECT COUNT(*) FROM catalogo_item WHERE id_catalogo_destino = c.id_catalogo_item)';

    public function __construct(
        private readonly AuditService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        $categoria = trim((string) $request->query('categoria', ''));
        $estado = trim((string) $request->query('estado', ''));
        $soloActivos = (string) $request->query('solo_activos', '') === '1';

        $where = [];
        $bindings = [];

        if ($categoria !== '' && in_array($categoria, self::CATEGORIAS_VALIDAS, true)) {
            $where[] = 'c.categoria = ?';
            $bindings[] = $categoria;
        }

        if ($soloActivos) {
            $where[] = "c.estado = 'activo'";
        } elseif ($estado !== '' && in_array($estado, self::ESTADOS_VALIDOS, true)) {
            $where[] = 'c.estado = ?';
            $bindings[] = $estado;
        }

        $sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $rows = DB::select("
            SELECT
                c.id_catalogo_item,
                c.categoria,
                c.codigo,
                c.nombre,
                c.descripcion,
                c.origen,
                c.estado,
                c.id_usuario_creador,
                c.id_catalogo_destino,
                c.created_at,
                " . self::USOS_CATALOGO_SQL . " AS usos_referencia
            FROM catalogo_item AS c
            {$sqlWhere}
            ORDER BY FIELD(c.estado, 'pendiente_revision', 'activo', 'inactivo'), c.id_catalogo_item DESC
        ", $bindings);

        $items = array_map(static function ($row) {
            $item = (array) $row;
            $item['id_catalogo_item'] = (int) $item['id_catalogo_item'];
            $item['usos_referencia'] = (int) $item['usos_referencia'];
            $item['id_catalogo_destino'] = $item['id_catalogo_destino'] !== null ? (int) $item['id_catalogo_destino'] : null;

            return $item;
        }, $rows);

        $resumenRow = DB::selectOne("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN estado = 'activo' THEN 1 ELSE 0 END) AS activos,
                SUM(CASE WHEN estado = 'inactivo' THEN 1 ELSE 0 END) AS inactivos,
                SUM(CASE WHEN estado = 'pendiente_revision' THEN 1 ELSE 0 END) AS pendientes
            FROM catalogo_item
        ");

        $catRows = DB::select('SELECT categoria, COUNT(*) AS total FROM catalogo_item GROUP BY categoria');
        $porCategoria = array_fill_keys(self::CATEGORIAS_VALIDAS, 0);
        foreach ($catRows as $r) {
            if (array_key_exists($r->categoria, $porCategoria)) {
                $porCategoria[$r->categoria] = (int) $r->total;
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Catálogos obtenidos correctamente',
            'data' => [
                'items' => $items,
                'resumen' => [
                    'total' => (int) ($resumenRow->total ?? 0),
                    'activos' => (int) ($resumenRow->activos ?? 0),
                    'inactivos' => (int) ($resumenRow->inactivos ?? 0),
                    'pendientes' => (int) ($resumenRow->pendientes ?? 0),
                    'por_categoria' => $porCategoria,
                ],
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function store(StoreCatalogoItemRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $categoria = $validated['categoria'];
        $nombre = trim($validated['nombre']);
        $descripcion = trim((string) ($validated['descripcion'] ?? ''));
        $origen = $validated['origen'] ?? 'sistema';
        $estado = $validated['estado'] ?? ($origen === 'usuario' ? 'pendiente_revision' : 'activo');
        $codigo = strtoupper(trim((string) ($validated['codigo'] ?? '')));

        if ($nombre === '') {
            return $this->errorResponse('Categoría válida y nombre son obligatorios', 400);
        }

        if ($codigo === '') {
            $prefijo = strtoupper(substr($categoria, 0, 3));
            $base = strtoupper(substr((string) preg_replace('/[^a-zA-Z0-9]/', '', $nombre), 0, 4));
            $codigo = $prefijo . '-' . $base . strtoupper(bin2hex(random_bytes(3)));
        }

        $duplicado = DB::table('catalogo_item')
            ->where('categoria', $categoria)
            ->whereRaw('LOWER(nombre) = LOWER(?)', [$nombre])
            ->exists();

        if ($duplicado) {
            return $this->errorResponse('Ya existe una opción con ese nombre en esta categoría', 409);
        }

        $actor = $request->user();
        $actorNombre = $actor->nombre_completo ?: $actor->email;

        try {
            $nuevoId = DB::transaction(function () use ($categoria, $codigo, $nombre, $descripcion, $origen, $estado, $actor, $actorNombre) {
                $id = (int) DB::table('catalogo_item')->insertGetId([
                    'categoria' => $categoria,
                    'codigo' => $codigo,
                    'nombre' => $nombre,
                    'descripcion' => $descripcion !== '' ? $descripcion : null,
                    'origen' => $origen,
                    'estado' => $estado,
                    'id_usuario_creador' => $actor->id_usuario,
                ]);

                $this->audit->registrar(
                    'catalogo',
                    'Alta en Catálogo',
                    $actorNombre,
                    $nombre,
                    "Opción {$nombre} creada en categoría {$categoria}",
                    'OK',
                    (int) $actor->id_usuario
                );

                return $id;
            });
        } catch (QueryException $e) {
            if (in_array((int) ($e->errorInfo[1] ?? 0), [1062, 1451], true)) {
                return $this->errorResponse('El término está duplicado o sigue referenciado.', 409);
            }
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Opción guardada en el catálogo',
            'data' => [
                'id_catalogo_item' => $nuevoId,
                'codigo' => $codigo,
                'nombre' => $nombre,
            ],
            'timestamp' => now()->toIso8601String(),
        ], 201);
    }

    public function update(UpdateCatalogoItemRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $accion = $validated['accion'] ?? 'editar';
        $actor = $request->user();
        $actorNombre = $actor->nombre_completo ?: $actor->email;

        try {
            if ($accion === 'fusionar') {
                $idOrigen = (int) ($validated['id_origen'] ?? 0);
                $idDestino = (int) ($validated['id_destino'] ?? 0);

                if ($idOrigen <= 0 || $idDestino <= 0 || $idOrigen === $idDestino) {
                    return $this->errorResponse('Debe seleccionar dos opciones válidas y distintas para fusionar', 400);
                }

                $resultado = DB::transaction(function () use ($idOrigen, $idDestino, $actor, $actorNombre) {
                    $menor = $this->lockCatalogoItem(min($idOrigen, $idDestino));
                    $mayor = $this->lockCatalogoItem(max($idOrigen, $idDestino));
                    [$origen, $destino] = $idOrigen < $idDestino ? [$menor, $mayor] : [$mayor, $menor];

                    if (!$origen || !$destino || $origen['categoria'] !== $destino['categoria']) {
                        return ['error' => 'Los términos deben pertenecer a la misma categoría.', 'status' => 404];
                    }

                    if ($origen['id_catalogo_destino'] !== null || $destino['estado'] !== 'activo' || $destino['id_catalogo_destino'] !== null) {
                        return ['error' => 'El origen debe estar sin fusionar y el destino debe estar activo.', 'status' => 409];
                    }

                    $this->migrarReferenciasCatalogo($idOrigen, $idDestino);

                    $this->audit->registrar(
                        'catalogo',
                        'Fusión de Catálogo',
                        $actorNombre,
                        $destino['nombre'],
                        "Término {$origen['nombre']} unificado dentro de {$destino['nombre']}",
                        'OK',
                        (int) $actor->id_usuario
                    );

                    return ['data' => ['id_origen' => $idOrigen, 'id_destino' => $idDestino]];
                });

                if (isset($resultado['error'])) {
                    return $this->errorResponse($resultado['error'], $resultado['status']);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Fusión ejecutada correctamente',
                    'data' => $resultado['data'],
                    'timestamp' => now()->toIso8601String(),
                ]);
            }

            $id = (int) ($validated['id_catalogo_item'] ?? 0);
            if ($id <= 0) {
                return $this->errorResponse('Identificador de catálogo requerido', 400);
            }

            $resultado = DB::transaction(function () use ($id, $accion, $validated, $actor, $actorNombre) {
                $item = $this->lockCatalogoItem($id);
                if (!$item) {
                    return ['error' => 'Opción de catálogo no encontrada', 'status' => 404];
                }

                if ($item['id_catalogo_destino'] !== null) {
                    return ['error' => 'El término ya fue fusionado.', 'status' => 409];
                }

                if ($accion === 'aprobar') {
                    DB::table('catalogo_item')->where('id_catalogo_item', $id)->update(['estado' => 'activo']);
                    $this->audit->registrar(
                        'catalogo',
                        'Aprobación de Término',
                        $actorNombre,
                        $item['nombre'],
                        "Sugerencia {$item['nombre']} aprobada en categoría {$item['categoria']}",
                        'OK',
                        (int) $actor->id_usuario
                    );

                    return [
                        'message' => 'Término aprobado y visible en el catálogo',
                        'data' => ['id_catalogo_item' => $id, 'estado' => 'activo'],
                    ];
                }

                if ($accion === 'toggle') {
                    $nuevoEstado = $item['estado'] === 'activo' ? 'inactivo' : 'activo';
                    DB::table('catalogo_item')->where('id_catalogo_item', $id)->update(['estado' => $nuevoEstado]);
                    $this->audit->registrar(
                        'catalogo',
                        'Cambio de Visibilidad',
                        $actorNombre,
                        $item['nombre'],
                        "Opción {$item['nombre']} cambió a {$nuevoEstado}",
                        'OK',
                        (int) $actor->id_usuario
                    );

                    return [
                        'message' => 'Visibilidad actualizada',
                        'data' => ['id_catalogo_item' => $id, 'estado' => $nuevoEstado],
                    ];
                }

                $codigo = strtoupper(trim((string) ($validated['codigo'] ?? $item['codigo'])));
                $nombre = trim((string) ($validated['nombre'] ?? $item['nombre']));
                $descripcion = trim((string) ($validated['descripcion'] ?? ($item['descripcion'] ?? '')));
                $estado = $validated['estado'] ?? $item['estado'];

                if ($nombre === '' || !in_array($estado, self::ESTADOS_VALIDOS, true)) {
                    return ['error' => 'Datos inválidos para editar la opción', 'status' => 400];
                }

                DB::table('catalogo_item')
                    ->where('id_catalogo_item', $id)
                    ->update([
                        'codigo' => $codigo,
                        'nombre' => $nombre,
                        'descripcion' => $descripcion !== '' ? $descripcion : null,
                        'estado' => $estado,
                    ]);

                if ($nombre !== $item['nombre'] && $item['usos_referencia'] > 0) {
                    DB::table('coincidencia')->update(['requiere_recalculo' => 1]);
                }

                $this->audit->registrar(
                    'catalogo',
                    'Edición de Catálogo',
                    $actorNombre,
                    $nombre,
                    "Opción {$item['nombre']} actualizada a {$nombre}",
                    'OK',
                    (int) $actor->id_usuario
                );

                return [
                    'message' => 'Opción actualizada correctamente',
                    'data' => ['id_catalogo_item' => $id],
                ];
            });

            if (isset($resultado['error'])) {
                return $this->errorResponse($resultado['error'], $resultado['status']);
            }

            return response()->json([
                'success' => true,
                'message' => $resultado['message'],
                'data' => $resultado['data'],
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (QueryException $e) {
            if (in_array((int) ($e->errorInfo[1] ?? 0), [1062, 1451], true)) {
                return $this->errorResponse('El término está duplicado o sigue referenciado.', 409);
            }
            throw $e;
        }
    }

    public function destroy(Request $request): JsonResponse
    {
        $id = (int) ($request->input('id_catalogo_item') ?? $request->query('id_catalogo_item', 0));
        if ($id <= 0) {
            return $this->errorResponse('Identificador de catálogo requerido', 400);
        }

        $actor = $request->user();
        $actorNombre = $actor->nombre_completo ?: $actor->email;

        try {
            $resultado = DB::transaction(function () use ($id, $actor, $actorNombre) {
                $item = $this->lockCatalogoItem($id);
                if (!$item) {
                    return ['error' => 'Opción no encontrada', 'status' => 404];
                }

                if ($item['usos_referencia'] > 0 || $item['id_catalogo_destino'] !== null) {
                    return ['error' => 'No se puede eliminar una opción con usos activos. Utilice Fusionar u Ocultar', 'status' => 409];
                }

                DB::table('catalogo_item')->where('id_catalogo_item', $id)->delete();

                $this->audit->registrar(
                    'catalogo',
                    'Eliminación en Catálogo',
                    $actorNombre,
                    $item['nombre'],
                    "Opción {$item['nombre']} sin usos eliminada del catálogo",
                    'OK',
                    (int) $actor->id_usuario
                );

                return ['data' => ['id_catalogo_item' => $id]];
            });
        } catch (QueryException $e) {
            if (in_array((int) ($e->errorInfo[1] ?? 0), [1062, 1451], true)) {
                return $this->errorResponse('El término está duplicado o sigue referenciado.', 409);
            }
            throw $e;
        }

        if (isset($resultado['error'])) {
            return $this->errorResponse($resultado['error'], $resultado['status']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Opción eliminada correctamente',
            'data' => $resultado['data'],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    private function lockCatalogoItem(int $id): ?array
    {
        $row = DB::selectOne("
            SELECT
                c.id_catalogo_item,
                c.categoria,
                c.codigo,
                c.nombre,
                c.descripcion,
                c.estado,
                c.id_catalogo_destino,
                " . self::USOS_CATALOGO_SQL . " AS usos_referencia
            FROM catalogo_item AS c
            WHERE c.id_catalogo_item = ?
            FOR UPDATE
        ", [$id]);

        if (!$row) {
            return null;
        }

        $item = (array) $row;
        $item['id_catalogo_item'] = (int) $item['id_catalogo_item'];
        $item['usos_referencia'] = (int) $item['usos_referencia'];
        $item['id_catalogo_destino'] = $item['id_catalogo_destino'] !== null ? (int) $item['id_catalogo_destino'] : null;

        return $item;
    }

    private function migrarReferenciasCatalogo(int $origen, int $destino): void
    {
        // cuando origen y destino coexisten en la misma oferta o perfil, conserva obligatoriedad y nivel
        DB::update('
            UPDATE requisito_oferta AS d
            INNER JOIN requisito_oferta AS o ON d.id_oferta_laboral = o.id_oferta_laboral
            SET d.nivel_requerido = CASE
                    WHEN o.obligatorio > d.obligatorio THEN COALESCE(o.nivel_requerido, d.nivel_requerido)
                    ELSE COALESCE(d.nivel_requerido, o.nivel_requerido)
                END,
                d.obligatorio = GREATEST(d.obligatorio, o.obligatorio)
            WHERE o.id_catalogo_item = ? AND d.id_catalogo_item = ?
        ', [$origen, $destino]);

        DB::update('
            UPDATE postulante_competencia AS d
            INNER JOIN postulante_competencia AS o ON d.id_postulante = o.id_postulante
            SET d.nivel = COALESCE(d.nivel, o.nivel)
            WHERE o.id_catalogo_item = ? AND d.id_catalogo_item = ?
        ', [$origen, $destino]);

        foreach (['requisito_oferta' => 'id_oferta_laboral', 'postulante_competencia' => 'id_postulante'] as $tabla => $clave) {
            DB::delete("
                DELETE o FROM {$tabla} AS o
                INNER JOIN {$tabla} AS d ON d.{$clave} = o.{$clave}
                WHERE o.id_catalogo_item = ? AND d.id_catalogo_item = ?
            ", [$origen, $destino]);
        }

        $referencias = [
            ['oferta_laboral', 'id_area'],
            ['oferta_laboral', 'id_nivel_formacion'],
            ['formacion', 'id_nivel_formacion'],
            ['requisito_oferta', 'id_catalogo_item'],
            ['postulante_competencia', 'id_catalogo_item'],
            ['certificacion_postulante', 'id_catalogo_item'],
            ['catalogo_item', 'id_catalogo_destino'],
        ];

        foreach ($referencias as [$tabla, $columna]) {
            DB::table($tabla)->where($columna, $origen)->update([$columna => $destino]);
        }

        DB::table('catalogo_item')
            ->where('id_catalogo_item', $origen)
            ->update([
                'id_catalogo_destino' => $destino,
                'estado' => 'inactivo',
            ]);

        DB::table('coincidencia')->update(['requiere_recalculo' => 1]);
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
