<?php

namespace App\Services\AI;

use App\Models\Curriculum;
use App\Models\OfertaLaboral;
use App\Models\ParametroSistema;
use App\Models\Postulante;
use App\Services\ProfileMetricsService;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

class MatchingContextBuilder
{
    public const DIMENSIONES = [
        'experiencia' => 'Experiencia',
        'tecnologias' => 'Tecnologías',
        'formacion' => 'Formación',
        'competencias' => 'Competencias',
        'idiomas' => 'Idiomas',
    ];

    public function __construct(
        private readonly ProfileMetricsService $metricsService
    ) {}

    public function loadParameters(array $overrides = []): array
    {
        $claves = [
            'umbral_matching',
            'peso_experiencia',
            'peso_tecnologias',
            'peso_formacion',
            'peso_competencias',
            'peso_idiomas',
            'analisis_semantico',
            'estrategia_matching_default',
        ];

        $dbParams = ParametroSistema::query()
            ->whereIn('clave', $claves)
            ->pluck('valor', 'clave')
            ->all();

        $defaults = [
            'umbral_matching' => 60,
            'peso_experiencia' => 25,
            'peso_tecnologias' => 25,
            'peso_formacion' => 20,
            'peso_competencias' => 20,
            'peso_idiomas' => 10,
            'analisis_semantico' => '1',
            'estrategia_matching_default' => 'hybrid_llm',
        ];

        $merged = array_merge($defaults, $dbParams, $overrides);

        foreach (['umbral_matching', 'peso_experiencia', 'peso_tecnologias', 'peso_formacion', 'peso_competencias', 'peso_idiomas'] as $clave) {
            if (!is_numeric($merged[$clave]) || $merged[$clave] < 0 || $merged[$clave] > 100) {
                throw new RuntimeException("Configuración de matching inválida en {$clave}.");
            }
            $merged[$clave] = (float) $merged[$clave];
        }

        return $merged;
    }

    public function analyzeDeterministic(OfertaLaboral $oferta, Postulante $postulante, array $parametros): array
    {
        $oferta->loadMissing(['area', 'nivelFormacion', 'requisitos.catalogoItem']);
        $postulante->loadMissing([
            'usuario',
            'experiencias',
            'formaciones.nivelFormacion',
            'competencias',
            'certificaciones',
        ]);

        $periodos = $postulante->experiencias
            ->map(static fn ($exp) => [
                'fecha_inicio' => $exp->fecha_inicio?->format('Y-m-d'),
                'fecha_fin' => $exp->fecha_fin?->format('Y-m-d'),
            ])
            ->all();

        $meses = $this->metricsService->calculateExperienceMonths(
            $periodos,
            new DateTimeImmutable('today', new DateTimeZone('UTC'))
        );

        $min = $oferta->anos_experiencia_minima;
        $max = $oferta->anos_experiencia_maxima;
        $puntajeExp = ($min !== null && $min > 0) ? round(min(100, 100 * $meses / (12 * $min)), 2) : null;
        $pedidoExp = $min === null
            ? null
            : "{$min} años mínimos" . ($max === null ? '' : ", máximo de referencia {$max}");

        $dimensiones = [
            'experiencia' => [$puntajeExp, $pedidoExp, "{$meses} meses registrados", []],
        ];

        $nivelesCandidato = $postulante->formaciones
            ->map(static fn ($f) => $f->nivelFormacion?->nombre)
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $requisitos = $oferta->requisitos->map(static fn ($req) => [
            'id_catalogo_item' => (int) $req->id_catalogo_item,
            'nombre' => (string) ($req->catalogoItem?->nombre ?? ''),
            'categoria' => (string) ($req->catalogoItem?->categoria ?? ''),
            'nivel_requerido' => $req->nivel_requerido,
            'obligatorio' => (bool) $req->obligatorio,
        ])->all();

        $formacion = $this->evaluateFormacionDimension($oferta->nivelFormacion?->nombre, $nivelesCandidato);
        $pedidosFormacion = $formacion[0] === null ? [] : [$oferta->nivelFormacion?->nombre];
        $puntosFormacion = $formacion[0] ?? 0;
        $pesosFormacion = count($pedidosFormacion);

        foreach ($requisitos as $req) {
            if ($req['categoria'] !== 'formacion') {
                continue;
            }
            $nivelesPedidos = array_filter([$req['nombre'], $req['nivel_requerido']]);
            $cumple = 100.0;
            foreach ($nivelesPedidos as $nivel) {
                $evalNivel = $this->evaluateFormacionDimension($nivel, $nivelesCandidato);
                $cumple = min($cumple, (float) ($evalNivel[0] ?? 0));
            }
            $nombre = implode(' ', $nivelesPedidos);
            $pedidosFormacion[] = $nombre . ($req['obligatorio'] ? ' (obligatorio)' : ' (deseable)');
            if ($cumple < 100 && $req['obligatorio']) {
                $formacion[3][] = $nombre;
            }
            $peso = $req['obligatorio'] ? 2 : 1;
            $puntosFormacion += $peso * $cumple;
            $pesosFormacion += $peso;
        }
        $formacion[0] = $pesosFormacion > 0 ? round($puntosFormacion / $pesosFormacion, 2) : null;
        $formacion[1] = implode('; ', $pedidosFormacion);
        $dimensiones['formacion'] = $formacion;

        $perfilCatalogo = [];
        foreach ($postulante->competencias as $item) {
            $perfilCatalogo[(int) $item->id_catalogo_item] = $item->pivot?->nivel;
        }
        foreach ($postulante->certificaciones as $cert) {
            if ($cert->id_catalogo_item !== null && !array_key_exists((int) $cert->id_catalogo_item, $perfilCatalogo)) {
                $perfilCatalogo[(int) $cert->id_catalogo_item] = null;
            }
        }

        $mapaCategorias = [
            'tecnologias' => ['tecnologia', 'certificacion'],
            'competencias' => ['habilidad'],
            'idiomas' => ['idioma'],
        ];

        foreach ($mapaCategorias as $key => $tipos) {
            $filtrados = array_values(array_filter(
                $requisitos,
                static fn ($r) => in_array($r['categoria'], $tipos, true)
            ));
            $dimensiones[$key] = $this->evaluateRequisitosDimension($filtrados, $perfilCatalogo);
        }

        $sumaPesos = 0.0;
        foreach ($dimensiones as $key => [$score]) {
            if ($score !== null) {
                $sumaPesos += (float) $parametros['peso_' . $key];
            }
        }

        $total = 0.0;
        $faltantes = [];
        $detalles = [];
        $explicacion = [];

        foreach (self::DIMENSIONES as $key => $criterio) {
            [$puntaje, $pedido, $registrado, $faltan] = $dimensiones[$key];
            $obs = 'No aplica';
            if ($puntaje !== null) {
                $peso = $sumaPesos > 0 ? 100 * ((float) $parametros['peso_' . $key]) / $sumaPesos : 0.0;
                $total += $puntaje * $peso / 100;
                $obs = 'Peso efectivo ' . round($peso, 2) . '%.';
                if (in_array($key, ['tecnologias', 'competencias', 'idiomas'], true)) {
                    $obs .= ' Cada requisito obligatorio pesa el doble que uno deseable; un nivel inferior aporta cobertura parcial.';
                }
                if ($faltan !== []) {
                    $obs = 'Obligatorios faltantes: ' . json_encode($faltan, JSON_UNESCAPED_UNICODE) . "\n" . $obs;
                    array_push($faltantes, ...$faltan);
                }
                $explicacion[] = "{$criterio}: {$puntaje}/100. Oferta: {$pedido}. Perfil: {$registrado}.";
            }

            $detalles[] = [
                'criterio' => $criterio,
                'valor_oferta' => $pedido,
                'valor_postulante' => $registrado,
                'puntaje' => $puntaje,
                'observacion' => $obs,
            ];
        }

        return [
            'puntaje_estructurado' => round($total, 2),
            'suma_pesos' => $sumaPesos,
            'obligatorios_faltantes' => array_values(array_unique($faltantes)),
            'detalles' => $detalles,
            'explicacion_lineas' => $explicacion,
            'meses_experiencia' => $meses,
            'requisitos' => $requisitos,
        ];
    }

    public function buildOfertaDocument(OfertaLaboral $oferta): string
    {
        $oferta->loadMissing(['area', 'nivelFormacion', 'requisitos.catalogoItem']);

        $obligatorios = [];
        $deseables = [];
        foreach ($oferta->requisitos as $req) {
            $nombre = trim(($req->catalogoItem?->nombre ?? '') . ' ' . ($req->nivel_requerido ?? ''));
            if ($nombre === '') {
                continue;
            }
            if ($req->obligatorio) {
                $obligatorios[] = $nombre;
            } else {
                $deseables[] = $nombre;
            }
        }

        $partes = array_filter([
            'Puesto: ' . $oferta->titulo_puesto,
            $oferta->area?->nombre ? 'Área: ' . $oferta->area->nombre : null,
            $oferta->modalidad ? 'Modalidad: ' . $oferta->modalidad : null,
            $oferta->ubicacion ? 'Ubicación: ' . $oferta->ubicacion : null,
            $oferta->anos_experiencia_minima !== null ? 'Experiencia mínima: ' . $oferta->anos_experiencia_minima . ' años' : null,
            $oferta->nivelFormacion?->nombre ? 'Formación requerida: ' . $oferta->nivelFormacion->nombre : null,
            $oferta->descripcion ? "Descripción:\n" . $oferta->descripcion : null,
            $oferta->funciones ? "Funciones:\n" . $oferta->funciones : null,
            $obligatorios !== [] ? 'Requisitos obligatorios: ' . implode(', ', $obligatorios) : null,
            $deseables !== [] ? 'Requisitos deseables: ' . implode(', ', $deseables) : null,
        ]);

        return implode("\n", $partes);
    }

    public function buildCandidatoDocument(Postulante $postulante, ?Curriculum $curriculum): string
    {
        $postulante->loadMissing([
            'usuario',
            'formaciones.nivelFormacion',
            'experiencias',
            'competencias',
            'certificaciones',
            'cursos',
            'proyectos',
        ]);

        $formaciones = $postulante->formaciones->map(static fn ($f) => trim(
            "{$f->grado_obtenido} en {$f->institucion} (" . ($f->nivelFormacion?->nombre ?? 'Sin nivel') . ')'
        ))->all();

        $experiencias = $postulante->experiencias->map(static fn ($e) => trim(
            "{$e->cargo} en {$e->empresa}: {$e->funciones_desempenadas}"
        ))->all();

        $competencias = $postulante->competencias->map(static fn ($c) => trim(
            $c->nombre . ($c->pivot?->nivel ? " ({$c->pivot->nivel})" : '')
        ))->all();

        $certificaciones = $postulante->certificaciones->map(static fn ($c) => trim(
            $c->nombre . ($c->emisor ? " - {$c->emisor}" : '')
        ))->all();

        $cursos = $postulante->cursos->map(static fn ($c) => trim(
            $c->nombre . ($c->institucion ? " - {$c->institucion}" : '')
        ))->all();

        $proyectos = $postulante->proyectos->map(static fn ($p) => trim(
            $p->nombre . ($p->descripcion ? ": {$p->descripcion}" : '')
        ))->all();

        $textoCv = trim((string) ($curriculum?->texto_extraido ?? ''));
        if (mb_strlen($textoCv) > 12000) {
            $textoCv = mb_substr($textoCv, 0, 12000);
        }

        $partes = array_filter([
            $postulante->titular_profesional ? 'Titular profesional: ' . $postulante->titular_profesional : null,
            $postulante->puesto_deseado ? 'Puesto deseado: ' . $postulante->puesto_deseado : null,
            $postulante->resumen_biografico ? "Resumen:\n" . $postulante->resumen_biografico : null,
            $formaciones !== [] ? "Formación:\n- " . implode("\n- ", $formaciones) : null,
            $experiencias !== [] ? "Experiencia:\n- " . implode("\n- ", $experiencias) : null,
            $competencias !== [] ? 'Competencias y tecnologías: ' . implode(', ', $competencias) : null,
            $certificaciones !== [] ? 'Certificaciones: ' . implode(', ', $certificaciones) : null,
            $cursos !== [] ? 'Cursos: ' . implode(', ', $cursos) : null,
            $proyectos !== [] ? "Proyectos:\n- " . implode("\n- ", $proyectos) : null,
            $textoCv !== '' ? "Texto extraído del CV PDF:\n" . $textoCv : 'Texto extraído del CV PDF: no disponible.',
        ]);

        return implode("\n", $partes);
    }

    public function classify(float $puntaje, float $umbral, array $obligatoriosFaltantes): string
    {
        if ($puntaje < $umbral) {
            return 'Bajo';
        }

        // los obligatorios faltantes impiden clasificacion alta para evitar ocultar brechas
        if ($puntaje >= 80.0 && $obligatoriosFaltantes === []) {
            return 'Alto';
        }

        return 'Medio';
    }

    public function normalizeText(?string $value): string
    {
        return strtr(mb_strtolower(trim((string) $value)), [
            'á' => 'a',
            'é' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ú' => 'u',
            'ü' => 'u',
            'ñ' => 'n',
        ]);
    }

    private function evaluateLevelCoverage(?string $pedido, ?string $registrado): float
    {
        $pedidoNorm = $this->normalizeText($pedido);
        $registradoNorm = $this->normalizeText($registrado);
        if ($pedidoNorm === '' || $pedidoNorm === $registradoNorm) {
            return 1.0;
        }

        $orden = [
            'a1' => 1, 'a2' => 2, 'basico' => 2,
            'b1' => 3, 'b2' => 4, 'intermedio' => 4,
            'c1' => 5, 'avanzado' => 5,
            'c2' => 6, 'nativo' => 6, 'experto' => 6,
        ];

        if (!isset($orden[$pedidoNorm], $orden[$registradoNorm])) {
            return 0.0;
        }

        return min(1.0, $orden[$registradoNorm] / $orden[$pedidoNorm]);
    }

    private function evaluateRequisitosDimension(array $requisitos, array $perfil): array
    {
        $ofertaTexto = [];
        $candidatoTexto = [];
        $faltantes = [];
        $total = 0.0;
        $cubierto = 0.0;

        foreach ($requisitos as $r) {
            $key = $r['id_catalogo_item'];
            $nombre = $r['nombre'];
            $pedido = trim($nombre . ' ' . ($r['nivel_requerido'] ?? ''));
            $ofertaTexto[] = $pedido . ($r['obligatorio'] ? ' (obligatorio)' : ' (deseable)');
            $tiene = array_key_exists($key, $perfil);
            $candidatoTexto[] = $nombre . ' — ' . ($tiene ? ($perfil[$key] ?: 'registrado') : 'sin registro');
            $fraccion = $tiene ? $this->evaluateLevelCoverage($r['nivel_requerido'], $perfil[$key]) : 0.0;
            if ($r['obligatorio'] && $fraccion < 1.0) {
                $faltantes[] = $pedido;
            }
            $peso = $r['obligatorio'] ? 2.0 : 1.0;
            $total += $peso;
            $cubierto += $peso * $fraccion;
        }

        return [
            $total > 0 ? round(100 * $cubierto / $total, 2) : null,
            implode('; ', $ofertaTexto),
            implode('; ', $candidatoTexto),
            $faltantes,
        ];
    }

    private function evaluateFormacionDimension(?string $requisito, array $niveles): array
    {
        $orden = [
            'secundaria' => 1,
            'tecnico' => 2,
            'bachiller' => 3,
            'titulado' => 4,
            'licenciatura' => 4,
            'maestria' => 5,
            'doctorado' => 6,
        ];
        $pedido = $this->normalizeText($requisito);
        $puntaje = null;

        if ($pedido !== '') {
            $puntaje = 0.0;
            foreach ($niveles as $nombre) {
                $nivel = $this->normalizeText($nombre);
                if ($nivel === $pedido || (isset($orden[$nivel], $orden[$pedido]) && $orden[$nivel] >= $orden[$pedido])) {
                    $puntaje = 100.0;
                    break;
                }
            }
        }

        return [
            $puntaje,
            $requisito,
            implode(', ', $niveles) ?: 'Sin nivel registrado',
            [],
        ];
    }
}
