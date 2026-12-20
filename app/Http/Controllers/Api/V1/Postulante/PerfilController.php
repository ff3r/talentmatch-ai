<?php

namespace App\Http\Controllers\Api\V1\Postulante;

use App\Http\Controllers\Controller;
use App\Models\CatalogoItem;
use App\Models\Coincidencia;
use App\Models\Postulante;
use App\Models\Usuario;
use App\Services\CvStorageService;
use App\Services\ProfileMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * @group Postulante
 */
class PerfilController extends Controller
{
    private const SECCIONES = [
        'formacion' => [
            'pk' => 'id_formacion',
            'textos' => ['institucion' => 150, 'grado_obtenido' => 150, 'descripcion' => 10000],
            'required' => ['institucion', 'grado_obtenido'],
            'anios' => ['anio_inicio', 'anio_egreso'],
            'fechas' => [],
            'fk' => 'id_nivel_formacion',
            'categorias' => ['formacion'],
        ],
        'experiencia' => [
            'pk' => 'id_experiencia',
            'textos' => ['empresa' => 150, 'cargo' => 150, 'modalidad_ubicacion' => 150, 'funciones_desempenadas' => 10000],
            'required' => ['empresa', 'cargo'],
            'anios' => [],
            'fechas' => ['fecha_inicio', 'fecha_fin'],
            'fk' => null,
            'categorias' => [],
        ],
        'postulante_competencia' => [
            'pk' => 'id_catalogo_item',
            'textos' => ['nivel' => 50],
            'required' => [],
            'anios' => [],
            'fechas' => [],
            'fk' => 'id_catalogo_item',
            'categorias' => ['habilidad', 'tecnologia', 'idioma'],
        ],
        'certificacion_postulante' => [
            'pk' => 'id_certificacion',
            'textos' => ['nombre' => 150, 'emisor' => 150],
            'required' => ['nombre'],
            'anios' => ['anio'],
            'fechas' => [],
            'fk' => 'id_catalogo_item',
            'categorias' => ['certificacion'],
        ],
        'curso_postulante' => [
            'pk' => 'id_curso',
            'textos' => ['nombre' => 150, 'institucion' => 150, 'descripcion' => 10000],
            'required' => ['nombre'],
            'anios' => [],
            'fechas' => ['fecha_inicio', 'fecha_fin'],
            'fk' => null,
            'categorias' => [],
        ],
        'proyecto_postulante' => [
            'pk' => 'id_proyecto',
            'textos' => ['nombre' => 150, 'descripcion' => 10000],
            'required' => ['nombre'],
            'anios' => [],
            'fechas' => ['fecha_inicio', 'fecha_fin'],
            'fk' => null,
            'categorias' => [],
        ],
    ];

    public function __construct(
        private readonly ProfileMetricsService $metricsService,
        private readonly CvStorageService $cvStorage
    ) {}

    public function show(Request $request): JsonResponse
    {
        $idPostulante = (int) $request->user()->postulante->id_postulante;

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => $this->buildPerfil($idPostulante),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function mutate(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $idPostulante = (int) $usuario->postulante->id_postulante;
        $idUsuario = (int) $usuario->id_usuario;
        $method = $request->method();
        $input = $request->all();
        $seccion = $input['seccion'] ?? 'general';

        try {
            $perfil = DB::transaction(function () use ($idPostulante, $idUsuario, $input, $seccion, $method) {
                Postulante::query()->where('id_postulante', $idPostulante)->lockForUpdate()->firstOrFail();

                if ($seccion === 'general' && $method !== 'DELETE') {
                    $this->actualizarGeneral($idPostulante, $idUsuario, $input);
                } elseif (is_string($seccion) && array_key_exists($seccion, self::SECCIONES)) {
                    $this->guardarSeccion($idPostulante, $seccion, self::SECCIONES[$seccion], $input, $method);
                } else {
                    throw new RuntimeException('Sección de perfil inválida.', 422);
                }

                // invalida evaluaciones previas del postulante al cambiar cualquier seccion
                Coincidencia::query()
                    ->where('id_postulante', $idPostulante)
                    ->update(['requiere_recalculo' => 1]);

                return $this->buildPerfil($idPostulante);
            });
        } catch (RuntimeException $e) {
            $status = in_array($e->getCode(), [404, 422], true) ? $e->getCode() : 422;
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], $status);
        }

        return response()->json([
            'success' => true,
            'message' => 'Perfil actualizado.',
            'data' => $perfil,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    private function buildPerfil(int $idPostulante): array
    {
        $row = DB::table('postulante as p')
            ->join('usuario as u', 'u.id_usuario', '=', 'p.id_usuario')
            ->where('p.id_postulante', $idPostulante)
            ->select([
                'u.nombres', 'u.apellidos', 'u.nombre_completo', 'u.email', 'u.telefono',
                'p.numero_documento', 'p.tipo_documento', 'p.titular_profesional', 'p.resumen_biografico',
                'p.ciudad', 'p.pais', 'p.url_portafolio', 'p.puesto_deseado', 'p.salario_minimo',
                'p.moneda_salario', 'p.modalidad_preferida', 'p.disponibilidad',
            ])
            ->first();

        $perfil = (array) $row;

        foreach (self::SECCIONES as $table => $cfg) {
            if ($table === 'postulante_competencia') {
                continue;
            }
            $fields = array_unique(array_filter([
                $cfg['pk'],
                ...array_keys($cfg['textos']),
                ...$cfg['anios'],
                ...$cfg['fechas'],
                $cfg['fk'],
                $table === 'experiencia' ? 'periodo_original' : null,
                $table === 'proyecto_postulante' ? 'enlace' : null,
            ]));

            $perfil[$table] = DB::table($table)
                ->where('id_postulante', $idPostulante)
                ->select($fields)
                ->orderByDesc($cfg['pk'])
                ->get()
                ->map(static fn ($item) => (array) $item)
                ->all();
        }

        $perfil['postulante_competencia'] = DB::table('postulante_competencia as pc')
            ->join('catalogo_item as c', 'c.id_catalogo_item', '=', 'pc.id_catalogo_item')
            ->where('pc.id_postulante', $idPostulante)
            ->select(['pc.id_catalogo_item', 'pc.nivel', 'c.nombre', 'c.categoria'])
            ->orderBy('c.nombre')
            ->get()
            ->map(static fn ($item) => (array) $item)
            ->all();

        $perfil['curriculos'] = $this->cvStorage->versionsForPostulante($idPostulante);
        $metrics = $this->metricsService->getProfileMetrics($idPostulante) ?? [];

        return $perfil + $metrics;
    }

    private function actualizarGeneral(int $idPostulante, int $idUsuario, array $input): void
    {
        $original = (array) DB::table('postulante as p')
            ->join('usuario as u', 'u.id_usuario', '=', 'p.id_usuario')
            ->where('p.id_postulante', $idPostulante)
            ->select([
                'u.nombres', 'u.apellidos', 'p.salario_minimo', 'p.moneda_salario',
            ])
            ->first();

        $merged = $input + $original;

        if (array_key_exists('nombres', $input) || array_key_exists('apellidos', $input)) {
            $nombres = $this->text($merged, 'nombres', 100, true);
            $apellidos = $this->text($merged, 'apellidos', 100, true);
            $completo = $nombres . ' ' . $apellidos;
            if (mb_strlen($completo) > 150) {
                throw new RuntimeException('El nombre completo debe tener como máximo 150 caracteres.', 422);
            }
            Usuario::query()->where('id_usuario', $idUsuario)->update([
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'nombre_completo' => $completo,
            ]);
        }

        if (array_key_exists('telefono', $input)) {
            $tel = $this->text($input, 'telefono', 30, false);
            Usuario::query()->where('id_usuario', $idUsuario)->update([
                'telefono' => $tel === '' ? null : $tel,
            ]);
        }

        $values = [];
        $limits = [
            'titular_profesional' => 150,
            'resumen_biografico' => 15000,
            'ciudad' => 100,
            'pais' => 100,
            'puesto_deseado' => 150,
            'modalidad_preferida' => 30,
            'disponibilidad' => 100,
        ];

        foreach ($limits as $key => $max) {
            if (array_key_exists($key, $input)) {
                $val = $this->text($input, $key, $max, false);
                $values[$key] = $val === '' ? null : $val;
            }
        }

        if (array_key_exists('url_portafolio', $input)) {
            $values['url_portafolio'] = $this->validUrl($input, 'url_portafolio');
        }

        if (array_key_exists('salario_minimo', $input) || array_key_exists('moneda_salario', $input)) {
            $monto = $this->validAmount($merged, 'salario_minimo');
            $values['salario_minimo'] = $monto;
            $values['moneda_salario'] = $this->validCurrency($merged, 'moneda_salario', $monto);
        }

        if ($values !== []) {
            Postulante::query()->where('id_postulante', $idPostulante)->update($values);
        }
    }

    private function guardarSeccion(int $idPostulante, string $table, array $cfg, array $input, string $method): void
    {
        $pk = $cfg['pk'];
        $rowId = isset($input['id']) && $input['id'] !== '' ? $this->validId($input['id']) : null;
        $fields = array_unique(array_filter([
            $pk,
            ...array_keys($cfg['textos']),
            ...$cfg['anios'],
            ...$cfg['fechas'],
            $cfg['fk'],
            $table === 'proyecto_postulante' ? 'enlace' : null,
        ]));

        $original = [];
        if ($rowId !== null) {
            $found = DB::table($table)
                ->where($pk, $rowId)
                ->where('id_postulante', $idPostulante)
                ->select($fields)
                ->first();
            if (!$found) {
                throw new RuntimeException('Registro del perfil no encontrado.', 404);
            }
            $original = (array) $found;
        }

        if ($method === 'DELETE') {
            if ($rowId === null) {
                throw new RuntimeException('Selecciona un registro del perfil.', 422);
            }
            DB::table($table)->where($pk, $rowId)->where('id_postulante', $idPostulante)->delete();
            return;
        }

        $entry = $input['datos'] ?? [];
        if (!is_array($entry)) {
            throw new RuntimeException('Revisa los datos del perfil.', 422);
        }
        $entry += $original;
        $values = [];

        foreach ($cfg['textos'] as $key => $limit) {
            $val = $this->text($entry, $key, $limit, in_array($key, $cfg['required'], true));
            $values[$key] = $val === '' ? null : $val;
        }

        foreach ($cfg['anios'] as $key) {
            $raw = $entry[$key] ?? '';
            if ($raw !== '' && $raw !== null) {
                $anio = filter_var($raw, FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1900, 'max_range' => (int) gmdate('Y') + 20],
                ]);
                if (is_bool($raw) || $anio === false) {
                    throw new RuntimeException('Ingresa un año válido.', 422);
                }
                $values[$key] = (int) $anio;
            } else {
                $values[$key] = null;
            }
        }

        foreach ($cfg['fechas'] as $key) {
            $values[$key] = $this->validDate($entry[$key] ?? null);
        }

        foreach ([['anio_inicio', 'anio_egreso'], ['fecha_inicio', 'fecha_fin']] as [$start, $end]) {
            if (isset($values[$start], $values[$end]) && $values[$start] > $values[$end]) {
                throw new RuntimeException('La fecha de fin debe ser posterior o igual al inicio.', 422);
            }
        }

        if ($table === 'proyecto_postulante') {
            $values['enlace'] = $this->validUrl($entry, 'enlace');
        }

        $fk = $cfg['fk'];
        if ($fk !== null) {
            $rawFk = $entry[$fk] ?? '';
            $values[$fk] = ($rawFk === '' || $rawFk === null) ? null : $this->validId($rawFk);
            if ($values[$fk] === null && $table === 'postulante_competencia') {
                throw new RuntimeException('Selecciona una competencia del catálogo.', 422);
            }
            if ($values[$fk] !== null && $values[$fk] !== ($original[$fk] ?? null)) {
                $categoria = CatalogoItem::query()
                    ->where('id_catalogo_item', $values[$fk])
                    ->where('estado', 'activo')
                    ->value('categoria');
                if (!in_array($categoria, $cfg['categorias'], true)) {
                    throw new RuntimeException('Selecciona un elemento válido del catálogo.', 422);
                }
            }
            if ($fk === $pk && $rowId !== null && $values[$fk] !== $rowId) {
                throw new RuntimeException('Selecciona otra competencia con el botón Añadir.', 422);
            }
        }

        if ($rowId !== null) {
            DB::table($table)
                ->where($pk, $rowId)
                ->where('id_postulante', $idPostulante)
                ->update($values);
            return;
        }

        $values['id_postulante'] = $idPostulante;
        if ($table === 'postulante_competencia') {
            DB::table($table)->updateOrInsert(
                [
                    'id_postulante' => $idPostulante,
                    'id_catalogo_item' => $values['id_catalogo_item'],
                ],
                ['nivel' => $values['nivel']]
            );
            return;
        }

        DB::table($table)->insert($values);
    }

    private function text(array $input, string $key, int $max, bool $required): string
    {
        $raw = $input[$key] ?? '';
        if ($raw === null) {
            $raw = '';
        }
        if (!is_string($raw) || mb_strlen(trim($raw)) > $max || ($required && trim($raw) === '')) {
            throw new RuntimeException('Revisa el campo ' . str_replace('_', ' ', $key) . '.', 422);
        }
        return trim($raw);
    }

    private function validId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if (is_bool($value) || $id === false) {
            throw new RuntimeException('El identificador no es válido.', 422);
        }
        return (int) $id;
    }

    private function validDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)
            || (int) $parts[1] < 1000 || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new RuntimeException('Ingresa una fecha válida.', 422);
        }
        return $value;
    }

    private function validUrl(array $input, string $key): ?string
    {
        $url = $this->text($input, $key, 255, false);
        if ($url === '') {
            return null;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException('Ingresa una URL HTTP o HTTPS válida.', 422);
        }
        return $url;
    }

    private function validAmount(array $input, string $key): ?string
    {
        $value = $input[$key] ?? '';
        if ($value === '' || $value === null) {
            return null;
        }
        if ((!is_string($value) && !is_int($value) && !is_float($value))
            || !preg_match('/^[0-9]{1,10}(\.[0-9]{1,2})?$/D', (string) $value)) {
            throw new RuntimeException('Ingresa un importe válido.', 422);
        }
        return (string) $value;
    }

    private function validCurrency(array $input, string $key, ?string $monto): ?string
    {
        $moneda = strtoupper($this->text($input, $key, 3, $monto !== null));
        if ($moneda !== '' && !preg_match('/^[A-Z]{3}$/D', $moneda)) {
            throw new RuntimeException('Ingresa un código de moneda de tres letras.', 422);
        }
        return $monto === null ? null : $moneda;
    }
}
