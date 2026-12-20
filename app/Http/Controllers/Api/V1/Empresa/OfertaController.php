<?php

namespace App\Http\Controllers\Api\V1\Empresa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empresa\SaveOfertaRequest;
use App\Http\Resources\Empresa\OfertaResource;
use App\Models\CatalogoItem;
use App\Models\Coincidencia;
use App\Models\Empresa;
use App\Models\OfertaLaboral;
use App\Models\ParametroSistema;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/**
 * @group Empresa
 */
class OfertaController extends Controller
{
    private const TRANSICIONES = [
        'borrador' => ['activa', 'en_revision', 'cerrada'],
        'en_revision' => ['activa', 'borrador', 'cerrada'],
        'activa' => ['pausada', 'cerrada'],
        'pausada' => ['activa', 'cerrada'],
        'cerrada' => [],
    ];

    public function index(Request $request): JsonResponse
    {
        $idEmpresa = (int) $request->user()->empresa->id_empresa;

        $ofertas = OfertaLaboral::query()
            ->with(['area:id_catalogo_item,nombre', 'nivelFormacion:id_catalogo_item,nombre'])
            ->withCount([
                'postulaciones',
                'postulaciones as en_revision_count' => fn ($q) => $q->where('estado', 'en_revision'),
                'postulaciones as preseleccionados_count' => fn ($q) => $q->where('estado', 'preseleccionado'),
            ])
            ->where('id_empresa', $idEmpresa)
            ->orderByDesc('fecha_creacion')
            ->orderByDesc('id_oferta_laboral')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => OfertaResource::collection($ofertas)->resolve(),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $oferta = $this->findDetailed($id);
        if (!$oferta) {
            return $this->error('Oferta no encontrada.', 404);
        }

        Gate::authorize('view', $oferta);

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => (new OfertaResource($oferta))->additional(['detailed' => true])->resolve(),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function store(SaveOfertaRequest $request): JsonResponse
    {
        Gate::authorize('create', OfertaLaboral::class);
        return $this->save($request, null);
    }

    public function update(SaveOfertaRequest $request, int $id): JsonResponse
    {
        $oferta = OfertaLaboral::query()->find($id);
        if (!$oferta) {
            return $this->error('Oferta no encontrada.', 404);
        }

        Gate::authorize('update', $oferta);

        return $this->save($request, $id);
    }

    private function save(SaveOfertaRequest $request, ?int $id): JsonResponse
    {
        $usuario = $request->user();
        $empresaId = (int) $usuario->empresa->id_empresa;
        $actorId = (int) $usuario->id_usuario;
        $crear = $id === null;
        $in = $request->all();

        try {
            $ofertaId = DB::transaction(function () use ($in, $empresaId, $actorId, $crear, $id) {
                // bloquea la fila de empresa para serializar el cupo de ofertas abiertas
                $empresa = Empresa::query()
                    ->where('id_empresa', $empresaId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($empresa->suspendida) {
                    throw new RuntimeException('La empresa está suspendida.', 403);
                }

                $anterior = $crear ? null : $this->findDetailed($id);
                if (!$crear && !$anterior) {
                    throw new RuntimeException('Oferta no encontrada.', 404);
                }

                $previo = $anterior?->estado;
                $estado = $in['estado'] ?? $previo ?? 'borrador';

                if (!is_string($estado) || !array_key_exists($estado, self::TRANSICIONES)
                    || ($crear && !in_array($estado, ['borrador', 'activa'], true))
                    || (!$crear && $estado !== $previo && !in_array($estado, self::TRANSICIONES[$previo], true))) {
                    throw new RuntimeException('Cambio de estado no permitido.', 409);
                }

                $params = ParametroSistema::query()
                    ->whereIn('clave', ['limite_ofertas_empresa', 'dias_expiracion_oferta'])
                    ->pluck('valor', 'clave');

                if ($crear) {
                    $abiertas = OfertaLaboral::query()
                        ->where('id_empresa', $empresaId)
                        ->where('estado', '<>', 'cerrada')
                        ->count();
                    $limite = max(0, (int) ($params['limite_ofertas_empresa'] ?? 10));
                    if ($abiertas >= $limite) {
                        throw new RuntimeException('La empresa alcanzó su límite de ofertas abiertas.', 409);
                    }
                }

                $publicar = $estado === 'activa' && $previo !== 'activa';
                if ($publicar && $empresa->estado_verificacion !== 'verificada') {
                    throw new RuntimeException('La empresa debe estar verificada para publicar.', 403);
                }

                $values = $this->resolveOfferFields($in, $anterior, $actorId, $crear, $publicar, $params->all(), $estado);

                $recalculo = false;
                if (!$crear) {
                    foreach (['id_area', 'id_nivel_formacion', 'anos_experiencia_minima', 'anos_experiencia_maxima'] as $campo) {
                        if ($anterior->{$campo} !== $values[$campo]) {
                            $recalculo = true;
                        }
                    }
                }

                if ($crear) {
                    $values['id_empresa'] = $empresaId;
                    $values['codigo_oferta'] = 'OFE-' . strtoupper(bin2hex(random_bytes(8)));
                    $oferta = OfertaLaboral::query()->create($values);
                    $targetId = (int) $oferta->id_oferta_laboral;
                } else {
                    OfertaLaboral::query()
                        ->where('id_oferta_laboral', $id)
                        ->where('id_empresa', $empresaId)
                        ->update($values);
                    $targetId = $id;
                }

                if (array_key_exists('requisitos', $in)) {
                    $cambioRequisitos = $this->syncRequisitos($targetId, $in['requisitos'], $anterior, $actorId);
                    $recalculo = $recalculo || $cambioRequisitos;
                }

                if (!$crear && isset($in['asignacion'])) {
                    if (array_key_exists('reclutadores', $in) || !is_array($in['asignacion']) || !is_bool($in['asignacion']['agregar'] ?? null)) {
                        throw new RuntimeException('Revisa la asignación del reclutador.', 422);
                    }
                    $recId = (int) ($in['asignacion']['id_reclutador'] ?? 0);
                    $actuales = $anterior->reclutadores->pluck('id_reclutador')->map(fn ($v) => (int) $v)->all();
                    $in['reclutadores'] = array_values(array_diff($actuales, [$recId]));
                    if ($in['asignacion']['agregar']) {
                        $in['reclutadores'][] = $recId;
                    }
                }

                if (array_key_exists('reclutadores', $in)) {
                    $this->syncReclutadores($targetId, $empresaId, $in['reclutadores'], $anterior);
                }

                if (!$crear && $recalculo) {
                    Coincidencia::query()
                        ->where('id_oferta_laboral', $targetId)
                        ->update(['requiere_recalculo' => 1]);
                }

                return $targetId;
            });
        } catch (RuntimeException $e) {
            $status = in_array($e->getCode(), [403, 404, 409, 422], true) ? $e->getCode() : 422;
            return $this->error($e->getMessage(), $status);
        }

        return response()->json([
            'success' => true,
            'message' => $crear ? 'Oferta creada.' : 'Oferta actualizada.',
            'data' => ['id_oferta_laboral' => $ofertaId],
            'timestamp' => now()->toIso8601String(),
        ], $crear ? 201 : 200);
    }

    private function resolveOfferFields(
        array $in,
        ?OfertaLaboral $anterior,
        int $actorId,
        bool $crear,
        bool $publicar,
        array $params,
        string $estado
    ): array {
        $textos = ['titulo_puesto', 'descripcion', 'funciones', 'ubicacion', 'beneficios', 'modalidad', 'moneda_salario', 'fecha_vencimiento'];
        $values = [];

        foreach ($textos as $key) {
            if (array_key_exists($key, $in)) {
                $val = is_string($in[$key]) ? trim($in[$key]) : $in[$key];
                $values[$key] = ($val === '' || $val === null) ? null : $val;
            } elseif ($anterior !== null) {
                $raw = $anterior->{$key};
                $values[$key] = $raw instanceof \DateTimeInterface ? $raw->format('Y-m-d H:i:s') : $raw;
            } else {
                $values[$key] = null;
            }
        }

        if ($crear && empty($values['titulo_puesto'])) {
            throw new RuntimeException('Ingresa el nombre del puesto.', 422);
        }

        foreach (['anos_experiencia_minima', 'anos_experiencia_maxima'] as $key) {
            $raw = array_key_exists($key, $in) ? $in[$key] : $anterior?->{$key};
            $values[$key] = ($raw === '' || $raw === null) ? null : (int) $raw;
        }

        foreach (['salario_minimo', 'salario_maximo'] as $key) {
            $raw = array_key_exists($key, $in) ? $in[$key] : $anterior?->{$key};
            $values[$key] = ($raw === '' || $raw === null) ? null : $raw;
        }

        foreach (['id_area' => 'area', 'id_nivel_formacion' => 'formacion'] as $key => $categoria) {
            $actual = $anterior?->{$key} === null ? null : (int) $anterior->{$key};
            $values[$key] = array_key_exists($key, $in)
                ? $this->resolveCatalogo($in[$key], [$categoria], $actorId, $actual)
                : $actual;
        }

        $values['salario_visible'] = array_key_exists('salario_visible', $in)
            ? ((int) filter_var($in['salario_visible'], FILTER_VALIDATE_BOOLEAN))
            : (int) ($anterior?->salario_visible ?? 0);

        if ($values['salario_minimo'] !== null && $values['salario_maximo'] !== null
            && (float) $values['salario_minimo'] > (float) $values['salario_maximo']) {
            throw new RuntimeException('El mínimo debe ser menor o igual al máximo.', 422);
        }

        if ($values['anos_experiencia_minima'] !== null && $values['anos_experiencia_maxima'] !== null
            && $values['anos_experiencia_minima'] > $values['anos_experiencia_maxima']) {
            throw new RuntimeException('El mínimo debe ser menor o igual al máximo.', 422);
        }

        $expiry = $values['fecha_vencimiento'];
        if ($expiry !== null && strlen($expiry) === 10) {
            $expiry .= ' 23:59:59';
        }
        if ($expiry !== null) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $expiry, new DateTimeZone('UTC'));
            if (!$date || $date->format('Y-m-d H:i:s') !== $expiry) {
                throw new RuntimeException('La fecha de vencimiento no es válida.', 422);
            }
        }
        if ($expiry === null && ($crear || $publicar)) {
            $dias = max(1, min(3650, (int) ($params['dias_expiracion_oferta'] ?? 30)));
            $expiry = now('UTC')->addDays($dias)->format('Y-m-d H:i:s');
        }

        if ($publicar && $anterior?->fecha_publicacion === null
            && (!$values['id_area'] || !$values['descripcion'] || !$values['modalidad'] || !$values['ubicacion'])) {
            throw new RuntimeException('Completa el área, la descripción, la modalidad y la ubicación para publicar.', 422);
        }

        if (($publicar || (array_key_exists('fecha_vencimiento', $in) && $estado === 'activa'))
            && ($expiry === null || $expiry <= now('UTC')->format('Y-m-d H:i:s'))) {
            throw new RuntimeException('Indica una fecha de vencimiento futura.', 422);
        }

        $values['fecha_vencimiento'] = $expiry;
        $values['fecha_publicacion'] = $anterior?->fecha_publicacion?->format('Y-m-d H:i:s')
            ?? ($publicar ? now('UTC')->format('Y-m-d H:i:s') : null);
        $values['estado'] = $estado;

        return $values;
    }

    private function resolveCatalogo(mixed $value, array $categorias, int $actorId, ?int $actual = null): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value) && count($categorias) === 1) {
            $nombre = trim((string) ($value['nombre'] ?? ''));
            if ($nombre === '' || mb_strlen($nombre) > 150) {
                throw new RuntimeException('Revisa el campo nombre.', 422);
            }
            $categoria = $categorias[0];
            $codigo = 'USR-' . bin2hex(random_bytes(10));

            DB::statement("
                INSERT INTO catalogo_item (categoria, codigo, nombre, origen, estado, id_usuario_creador)
                VALUES (?, ?, ?, 'usuario', 'pendiente_revision', ?)
                ON DUPLICATE KEY UPDATE id_catalogo_item = LAST_INSERT_ID(id_catalogo_item)
            ", [$categoria, $codigo, $nombre, $actorId]);

            $value = (int) DB::getPdo()->lastInsertId();
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new RuntimeException('Selecciona un elemento válido del catálogo.', 422);
        }

        $item = CatalogoItem::query()->find($id);
        $esSugerenciaPropia = $item
            && $item->estado === 'pendiente_revision'
            && (int) $item->id_usuario_creador === $actorId;

        if (!$item || !in_array($item->categoria, $categorias, true)
            || ($item->estado !== 'activo' && $id !== $actual && !$esSugerenciaPropia)) {
            throw new RuntimeException('Selecciona un elemento válido del catálogo.', 422);
        }

        return (int) $id;
    }

    private function syncRequisitos(int $ofertaId, array $requisitos, ?OfertaLaboral $anterior, int $actorId): bool
    {
        $originales = [];
        if ($anterior) {
            foreach ($anterior->requisitos as $req) {
                $originales[(int) $req->id_catalogo_item] = [
                    'obligatorio' => (int) $req->obligatorio,
                    'nivel_requerido' => $req->nivel_requerido,
                ];
            }
        }

        $nuevos = [];
        $huboCambio = false;

        foreach ($requisitos as $req) {
            if (!is_array($req)) {
                throw new RuntimeException('Revisa los requisitos.', 422);
            }

            $itemInput = $req['id_catalogo_item'] ?? null;
            $categorias = ['habilidad', 'tecnologia', 'idioma', 'formacion', 'certificacion'];
            if (is_array($itemInput)) {
                $categoria = (string) ($itemInput['categoria'] ?? '');
                if (!in_array($categoria, $categorias, true)) {
                    throw new RuntimeException('Categoría de requisito inválida.', 422);
                }
                $categorias = [$categoria];
            }

            $existente = is_scalar($itemInput) && isset($originales[(int) $itemInput]) ? (int) $itemInput : null;
            $itemId = $this->resolveCatalogo($itemInput, $categorias, $actorId, $existente);
            $obligatorio = array_key_exists('obligatorio', $req)
                ? ((int) filter_var($req['obligatorio'], FILTER_VALIDATE_BOOLEAN))
                : 1;

            if (!$itemId || isset($nuevos[$itemId])) {
                throw new RuntimeException('Revisa requisitos repetidos u obligatorios.', 422);
            }

            $nivel = isset($req['nivel_requerido']) && is_string($req['nivel_requerido']) && trim($req['nivel_requerido']) !== ''
                ? trim($req['nivel_requerido'])
                : null;
            $nuevos[$itemId] = true;

            if (isset($originales[$itemId])
                && $originales[$itemId]['obligatorio'] === $obligatorio
                && $originales[$itemId]['nivel_requerido'] === $nivel) {
                continue;
            }

            DB::statement("
                INSERT INTO requisito_oferta (id_oferta_laboral, id_catalogo_item, obligatorio, nivel_requerido)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), nivel_requerido = VALUES(nivel_requerido)
            ", [$ofertaId, $itemId, $obligatorio, $nivel]);

            $huboCambio = true;
        }

        $eliminar = array_keys(array_diff_key($originales, $nuevos));
        if ($eliminar !== []) {
            DB::table('requisito_oferta')
                ->where('id_oferta_laboral', $ofertaId)
                ->whereIn('id_catalogo_item', $eliminar)
                ->delete();
            $huboCambio = true;
        }

        return $huboCambio;
    }

    private function syncReclutadores(int $ofertaId, int $empresaId, array $reclutadoresInput, ?OfertaLaboral $anterior): void
    {
        $actuales = $anterior
            ? $anterior->reclutadores->pluck('id_reclutador')->map(fn ($v) => (int) $v)->all()
            : [];

        $ids = [];
        foreach ($reclutadoresInput as $raw) {
            $idRec = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($idRec === false) {
                throw new RuntimeException('Revisa la lista de reclutadores.', 422);
            }
            $ids[(int) $idRec] = (int) $idRec;
        }
        $nuevosIds = array_values($ids);

        foreach (array_diff($nuevosIds, $actuales) as $idRec) {
            $inserted = DB::affectingStatement("
                INSERT INTO oferta_reclutador (id_oferta_laboral, id_reclutador, id_empresa)
                SELECT ?, r.id_reclutador, r.id_empresa
                FROM reclutador r
                INNER JOIN usuario u ON u.id_usuario = r.id_usuario
                WHERE r.id_reclutador = ? AND r.id_empresa = ? AND u.estado = 'activo'
            ", [$ofertaId, $idRec, $empresaId]);

            if ($inserted !== 1) {
                throw new RuntimeException('Selecciona reclutadores activos de tu empresa.', 422);
            }
        }

        $quitar = array_values(array_diff($actuales, $nuevosIds));
        if ($quitar !== []) {
            DB::table('oferta_reclutador')
                ->where('id_oferta_laboral', $ofertaId)
                ->where('id_empresa', $empresaId)
                ->whereIn('id_reclutador', $quitar)
                ->delete();
        }
    }

    private function findDetailed(int $id): ?OfertaLaboral
    {
        return OfertaLaboral::query()
            ->with([
                'area:id_catalogo_item,nombre',
                'nivelFormacion:id_catalogo_item,nombre',
                'requisitos.catalogoItem:id_catalogo_item,nombre,categoria',
                'reclutadores.usuario:id_usuario,nombre_completo,estado',
                'postulaciones' => fn ($q) => $q
                    ->with('postulante.usuario:id_usuario,nombre_completo')
                    ->orderByDesc('fecha_postulacion')
                    ->orderByDesc('id_postulacion'),
            ])
            ->withCount([
                'postulaciones',
                'postulaciones as en_revision_count' => fn ($q) => $q->where('estado', 'en_revision'),
                'postulaciones as preseleccionados_count' => fn ($q) => $q->where('estado', 'preseleccionado'),
            ])
            ->find($id);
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
