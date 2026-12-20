<?php

namespace Database\Seeders;

use App\Services\CvPdfExtractorService;
use App\Services\Evaluation\HarvardResumePdfGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class ExperimentalDatasetSeeder extends Seeder
{
    public const CODIGO_EXPERIMENTO = 'EVAL-IA-01';

    public function run(): void
    {
        $pdfGenerator = app(HarvardResumePdfGenerator::class);
        $pdfExtractor = app(CvPdfExtractorService::class);

        $idAdmin = (int) DB::table('usuario')
            ->join('rol', 'rol.id_rol', '=', 'usuario.id_rol')
            ->whereRaw("LOWER(rol.nombre) = 'administrador'")
            ->value('usuario.id_usuario');

        $idRolPostulante = (int) DB::table('rol')
            ->whereRaw("LOWER(nombre) = 'postulante'")
            ->value('id_rol');

        $idEmpresa = (int) DB::table('empresa')->orderBy('id_empresa')->value('id_empresa');

        if ($idAdmin <= 0 || $idRolPostulante <= 0 || $idEmpresa <= 0) {
            throw new RuntimeException('Ejecuta primero los seeders base antes de sembrar la bateria experimental.');
        }

        $catalogos = $this->ensureCatalogos($idAdmin);
        $experimentoId = $this->upsertExperimento($idAdmin);
        $ofertasIds = $this->ensureOfertas($idEmpresa, $catalogos);
        $casos = $this->buildDatasetDefinitions();

        $datasetDir = storage_path('app/private/cv/dataset');
        if (!is_dir($datasetDir)) {
            mkdir($datasetDir, 0755, true);
        }

        $passwordHash = Hash::make('DatasetEval2026*');
        $procesados = 0;

        foreach ($casos as $caso) {
            $idOferta = $ofertasIds[$caso['oferta_key']];
            $idPostulante = $this->upsertPostulante($caso, $idRolPostulante, $passwordHash, $catalogos);

            $fileName = strtolower($caso['codigo_caso']) . '.pdf';
            $relativePath = 'storage/app/private/cv/dataset/' . $fileName;
            $absolutePath = $datasetDir . DIRECTORY_SEPARATOR . $fileName;

            $sizeBytes = $pdfGenerator->generateToFile($caso['resume'], $absolutePath);
            $extraccion = $pdfExtractor->extractFromFile($absolutePath);

            if (($extraccion['estado_extraccion'] ?? '') !== 'procesado' || trim((string) ($extraccion['texto_extraido'] ?? '')) === '') {
                throw new RuntimeException("Extraccion PDF fallida para {$caso['codigo_caso']}: " . ($extraccion['extraccion_error'] ?? 'sin texto'));
            }

            $idCurriculum = $this->upsertCurriculum($idPostulante, $fileName, $relativePath, $sizeBytes, $extraccion);

            DB::table('dataset_caso')->updateOrInsert(
                [
                    'id_experimento' => $experimentoId,
                    'codigo_caso' => $caso['codigo_caso'],
                ],
                [
                    'id_oferta_laboral' => $idOferta,
                    'id_postulante' => $idPostulante,
                    'id_curriculum' => $idCurriculum,
                    'relevancia_esperada' => $caso['relevancia_esperada'],
                    'etiqueta_escenario' => $caso['etiqueta_escenario'],
                    'justificacion_experta' => $caso['justificacion_experta'],
                ]
            );

            $procesados++;
        }

        if ($this->command) {
            $this->command->info("Dataset {$this->codigo()} sembrado: {$procesados} CVs PDF Harvard/ATS extraidos y listos.");
        }
    }

    private function codigo(): string
    {
        return self::CODIGO_EXPERIMENTO;
    }

    private function ensureCatalogos(int $idAdmin): array
    {
        $necesarios = [
            ['categoria' => 'tecnologia', 'codigo' => 'LAR', 'nombre' => 'Laravel', 'descripcion' => 'Framework backend PHP moderno'],
            ['categoria' => 'tecnologia', 'codigo' => 'PBI', 'nombre' => 'Power BI', 'descripcion' => 'Inteligencia de negocios y visualizacion de datos'],
            ['categoria' => 'habilidad', 'codigo' => 'UXUI', 'nombre' => 'Diseño UX/UI', 'descripcion' => 'Diseno de experiencia e interfaces de usuario'],
            ['categoria' => 'formacion', 'codigo' => 'TIT', 'nombre' => 'Titulado', 'descripcion' => 'Titulo profesional universitario'],
        ];

        foreach ($necesarios as $item) {
            $exists = DB::table('catalogo_item')
                ->where('categoria', $item['categoria'])
                ->whereRaw('LOWER(nombre) = LOWER(?)', [$item['nombre']])
                ->exists();

            if (!$exists) {
                DB::table('catalogo_item')->insert([
                    'categoria' => $item['categoria'],
                    'codigo' => $item['codigo'],
                    'nombre' => $item['nombre'],
                    'descripcion' => $item['descripcion'],
                    'origen' => 'sistema',
                    'estado' => 'activo',
                    'id_usuario_creador' => $idAdmin,
                ]);
            }
        }

        $mapa = [];
        foreach (DB::table('catalogo_item')->get(['id_catalogo_item', 'categoria', 'nombre']) as $row) {
            $key = $row->categoria . ':' . mb_strtolower($row->nombre, 'UTF-8');
            $mapa[$key] = (int) $row->id_catalogo_item;
        }

        return $mapa;
    }

    private function upsertExperimento(int $idAdmin): int
    {
        $rubrica = 'Escala 0-3: 3=Match ideal o equivalente senior completo sin brechas obligatorias; '
            . '2=Perfil aceptable con afinidad tecnica demostrada en proyectos o equivalencias; '
            . '1=Keyword stuffing o experiencia superficial insuficiente; '
            . '0=Falta requisito obligatorio o perfil de area no afin. Relevante si relevancia_esperada >= 2.';

        DB::table('experimento')->updateOrInsert(
            ['codigo' => self::CODIGO_EXPERIMENTO],
            [
                'nombre' => 'Evaluación Comparativa IA vs Línea Base (24 casos PDF Harvard/ATS)',
                'descripcion' => 'Batería compacta de 3 ofertas laborales x 8 CVs PDF sintéticos estilo Harvard/ATS cubriendo match ideal, sinónimos semánticos, keyword stuffing, faltante obligatorio y perfil no afín.',
                'origen_datos' => 'sintetico',
                'criterios_etiquetado' => $rubrica,
                'umbral_relevancia' => 2,
                'k_valores' => '3,5',
                'parametros_json' => json_encode([
                    'ofertas' => 3,
                    'casos_por_oferta' => 8,
                    'total_casos' => 24,
                    'formato_cv' => 'PDF Harvard/ATS',
                ], JSON_UNESCAPED_UNICODE),
                'id_usuario_creador' => $idAdmin,
                'estado' => 'borrador',
            ]
        );

        return (int) DB::table('experimento')->where('codigo', self::CODIGO_EXPERIMENTO)->value('id_experimento');
    }

    private function ensureOfertas(int $idEmpresa, array $cat): array
    {
        // ofertas experimentales se guardan en estado cerrada para no alterar ofertas activas de la landing
        $defs = [
            'fs' => [
                'codigo_oferta' => 'EVAL-OF-FS-01',
                'titulo_puesto' => 'Desarrollador Full Stack PHP / Laravel',
                'id_area' => $cat['area:tecnología'],
                'id_nivel_formacion' => $cat['formacion:bachiller'],
                'descripcion' => 'Buscamos un Desarrollador Full Stack con experiencia construyendo APIs REST seguras en PHP y Laravel, modelado relacional en MySQL, colas asíncronas e interfaces modernas con JavaScript y React.',
                'funciones' => 'Disenar arquitectura MVC y endpoints REST en Laravel; optimizar consultas SQL en MySQL; integrar componentes frontend en React; escribir pruebas automatizadas PHPUnit y desplegar en Docker.',
                'modalidad' => 'Hibrido',
                'ubicacion' => 'Lima, Perú',
                'anos_experiencia_minima' => 3,
                'anos_experiencia_maxima' => 6,
                'salario_minimo' => 5500,
                'salario_maximo' => 7800,
                'requisitos' => [
                    ['key' => 'tecnologia:php', 'nivel' => 'Avanzado', 'obligatorio' => 1],
                    ['key' => 'tecnologia:laravel', 'nivel' => 'Intermedio', 'obligatorio' => 1],
                    ['key' => 'tecnologia:mysql', 'nivel' => 'Intermedio', 'obligatorio' => 1],
                    ['key' => 'tecnologia:javascript', 'nivel' => 'Intermedio', 'obligatorio' => 0],
                    ['key' => 'tecnologia:react', 'nivel' => 'Intermedio', 'obligatorio' => 0],
                    ['key' => 'idioma:inglés', 'nivel' => 'B2', 'obligatorio' => 0],
                ],
            ],
            'da' => [
                'codigo_oferta' => 'EVAL-OF-DA-02',
                'titulo_puesto' => 'Analista de Datos Python / SQL',
                'id_area' => $cat['area:datos'],
                'id_nivel_formacion' => $cat['formacion:bachiller'],
                'descripcion' => 'Requerimos Analista de Datos especializado en Python y SQL para construir pipelines ETL, limpieza y modelado analítico de grandes volúmenes de datos y tableros ejecutivos de KPIs en Power BI.',
                'funciones' => 'Automatizar procesos de extracción y transformación en Python; diseñar consultas analíticas complejas en SQL; elaborar dashboards ejecutivos en Power BI y presentar hallazgos a gerencia.',
                'modalidad' => 'Remoto',
                'ubicacion' => 'Lima, Perú',
                'anos_experiencia_minima' => 2,
                'anos_experiencia_maxima' => 5,
                'salario_minimo' => 4800,
                'salario_maximo' => 6800,
                'requisitos' => [
                    ['key' => 'tecnologia:python', 'nivel' => 'Avanzado', 'obligatorio' => 1],
                    ['key' => 'tecnologia:mysql', 'nivel' => 'Avanzado', 'obligatorio' => 1],
                    ['key' => 'tecnologia:power bi', 'nivel' => 'Intermedio', 'obligatorio' => 0],
                    ['key' => 'idioma:inglés', 'nivel' => 'B2', 'obligatorio' => 0],
                    ['key' => 'habilidad:comunicación', 'nivel' => 'Intermedio', 'obligatorio' => 0],
                ],
            ],
            'ux' => [
                'codigo_oferta' => 'EVAL-OF-UX-03',
                'titulo_puesto' => 'Diseñador UX/UI Senior Figma',
                'id_area' => $cat['area:diseño'],
                'id_nivel_formacion' => $cat['formacion:bachiller'],
                'descripcion' => 'Buscamos Diseñador UX/UI Senior con dominio avanzado de Figma, sistemas de diseño, investigación con usuarios, arquitectura de información y prototipado interactivo para productos web B2B.',
                'funciones' => 'Liderar entrevistas y pruebas de usabilidad; mantener librería de componentes y design tokens en Figma; entregar prototipos accesibles y colaborar con equipos de desarrollo React.',
                'modalidad' => 'Hibrido',
                'ubicacion' => 'Lima, Perú',
                'anos_experiencia_minima' => 3,
                'anos_experiencia_maxima' => 6,
                'salario_minimo' => 5000,
                'salario_maximo' => 7200,
                'requisitos' => [
                    ['key' => 'tecnologia:figma', 'nivel' => 'Avanzado', 'obligatorio' => 1],
                    ['key' => 'habilidad:diseño ux/ui', 'nivel' => 'Intermedio', 'obligatorio' => 1],
                    ['key' => 'tecnologia:react', 'nivel' => 'Básico', 'obligatorio' => 0],
                    ['key' => 'idioma:inglés', 'nivel' => 'B2', 'obligatorio' => 0],
                    ['key' => 'habilidad:trabajo en equipo', 'nivel' => 'Intermedio', 'obligatorio' => 0],
                ],
            ],
        ];

        $ids = [];
        foreach ($defs as $key => $def) {
            $existingId = DB::table('oferta_laboral')
                ->where('codigo_oferta', $def['codigo_oferta'])
                ->value('id_oferta_laboral');

            $payload = [
                'id_empresa' => $idEmpresa,
                'titulo_puesto' => $def['titulo_puesto'],
                'codigo_oferta' => $def['codigo_oferta'],
                'id_area' => $def['id_area'],
                'id_nivel_formacion' => $def['id_nivel_formacion'],
                'descripcion' => $def['descripcion'],
                'funciones' => $def['funciones'],
                'modalidad' => $def['modalidad'],
                'ubicacion' => $def['ubicacion'],
                'anos_experiencia_minima' => $def['anos_experiencia_minima'],
                'anos_experiencia_maxima' => $def['anos_experiencia_maxima'],
                'salario_minimo' => $def['salario_minimo'],
                'salario_maximo' => $def['salario_maximo'],
                'moneda_salario' => 'PEN',
                'salario_visible' => 1,
                'beneficios' => 'Horario flexible, seguro EPS y presupuesto anual de capacitación.',
                'estado' => 'cerrada',
            ];

            if ($existingId) {
                DB::table('oferta_laboral')->where('id_oferta_laboral', $existingId)->update($payload);
                $idOferta = (int) $existingId;
            } else {
                $idOferta = (int) DB::table('oferta_laboral')->insertGetId($payload);
            }

            DB::table('requisito_oferta')->where('id_oferta_laboral', $idOferta)->delete();
            foreach ($def['requisitos'] as $req) {
                DB::table('requisito_oferta')->insert([
                    'id_oferta_laboral' => $idOferta,
                    'id_catalogo_item' => $cat[$req['key']],
                    'nivel_requerido' => $req['nivel'],
                    'obligatorio' => $req['obligatorio'],
                ]);
            }

            $ids[$key] = $idOferta;
        }

        return $ids;
    }

    private function upsertPostulante(array $caso, int $idRolPostulante, string $passwordHash, array $cat): int
    {
        $email = $caso['email'];
        $idUsuario = DB::table('usuario')->where('email', $email)->value('id_usuario');

        if ($idUsuario) {
            DB::table('usuario')->where('id_usuario', $idUsuario)->update([
                'nombre_completo' => $caso['resume']['nombre'],
                'telefono' => $caso['resume']['telefono'],
                'estado' => 'inactivo',
            ]);
            $idUsuario = (int) $idUsuario;
        } else {
            $idUsuario = (int) DB::table('usuario')->insertGetId([
                'id_rol' => $idRolPostulante,
                'email' => $email,
                'password_hash' => $passwordHash,
                'nombre_completo' => $caso['resume']['nombre'],
                'telefono' => $caso['resume']['telefono'],
                'estado' => 'inactivo',
            ]);
        }

        $idPostulante = DB::table('postulante')->where('id_usuario', $idUsuario)->value('id_postulante');
        $ubicacionPartes = array_map('trim', explode(',', (string) ($caso['resume']['ubicacion'] ?? 'Lima, Perú')));
        $perfilData = [
            'numero_documento' => $caso['dni'],
            'tipo_documento' => 'DNI',
            'titular_profesional' => $caso['resume']['titular'],
            'puesto_deseado' => $caso['puesto_deseado'],
            'ciudad' => $ubicacionPartes[0] ?? 'Lima',
            'pais' => $ubicacionPartes[1] ?? 'Perú',
            'modalidad_preferida' => $caso['modalidad'],
            'disponibilidad' => 'Inmediata',
            'resumen_biografico' => $caso['resume']['resumen'],
            'url_portafolio' => 'https://' . $caso['resume']['linkedin'],
        ];

        if ($idPostulante) {
            DB::table('postulante')->where('id_postulante', $idPostulante)->update($perfilData);
            $idPostulante = (int) $idPostulante;
        } else {
            $idPostulante = (int) DB::table('postulante')->insertGetId([
                'id_usuario' => $idUsuario,
                ...$perfilData,
            ]);
        }

        // reemplaza subentidades del candidato sintetico para mantener idempotencia exacta
        DB::table('experiencia')->where('id_postulante', $idPostulante)->delete();
        foreach ($caso['experiencias_bd'] as $exp) {
            DB::table('experiencia')->insert([
                'id_postulante' => $idPostulante,
                'empresa' => $exp['empresa'],
                'cargo' => $exp['cargo'],
                'fecha_inicio' => $exp['inicio'],
                'fecha_fin' => $exp['fin'],
                'funciones_desempenadas' => $exp['funciones'],
            ]);
        }

        DB::table('formacion')->where('id_postulante', $idPostulante)->delete();
        DB::table('formacion')->insert([
            'id_postulante' => $idPostulante,
            'institucion' => $caso['formacion_bd']['institucion'],
            'id_nivel_formacion' => $cat[$caso['formacion_bd']['nivel_key']],
            'grado_obtenido' => $caso['formacion_bd']['grado'],
            'anio_inicio' => (int) substr((string) $caso['formacion_bd']['inicio'], 0, 4),
            'anio_egreso' => (int) substr((string) $caso['formacion_bd']['fin'], 0, 4),
            'descripcion' => $caso['formacion_bd']['area'],
        ]);

        DB::table('postulante_competencia')->where('id_postulante', $idPostulante)->delete();
        foreach ($caso['competencias_bd'] as $comp) {
            DB::table('postulante_competencia')->insert([
                'id_postulante' => $idPostulante,
                'id_catalogo_item' => $cat[$comp['key']],
                'nivel' => $comp['nivel'],
            ]);
        }

        DB::table('proyecto_postulante')->where('id_postulante', $idPostulante)->delete();
        foreach ($caso['resume']['proyectos'] ?? [] as $proy) {
            DB::table('proyecto_postulante')->insert([
                'id_postulante' => $idPostulante,
                'nombre' => $proy['nombre'],
                'descripcion' => $proy['descripcion'],
            ]);
        }

        return $idPostulante;
    }

    private function upsertCurriculum(
        int $idPostulante,
        string $fileName,
        string $relativePath,
        int $sizeBytes,
        array $extraccion
    ): int {
        $existingId = DB::table('curriculum')
            ->where('id_postulante', $idPostulante)
            ->where('ruta_archivo', $relativePath)
            ->value('id_curriculum');

        $payload = [
            'nombre_archivo' => $fileName,
            'ruta_archivo' => $relativePath,
            'tipo_mime' => 'application/pdf',
            'tamano_bytes' => $sizeBytes,
            'es_actual' => 1,
            'texto_extraido' => $extraccion['texto_extraido'],
            'estado_extraccion' => $extraccion['estado_extraccion'],
            'extraccion_error' => $extraccion['extraccion_error'],
            'fecha_extraccion' => $extraccion['fecha_extraccion'],
        ];

        if ($existingId) {
            DB::table('curriculum')->where('id_curriculum', $existingId)->update($payload);

            return (int) $existingId;
        }

        return (int) DB::table('curriculum')->insertGetId([
            'id_postulante' => $idPostulante,
            ...$payload,
        ]);
    }

    private function buildDatasetDefinitions(): array
    {
        return array_merge(
            $this->casesFullStack(),
            $this->casesDataAnalyst(),
            $this->casesUxUi()
        );
    }

    private function casesFullStack(): array
    {
        return [
            [
                'codigo_caso' => 'EVAL-FS-01',
                'oferta_key' => 'fs',
                'relevancia_esperada' => 3,
                'etiqueta_escenario' => 'match_ideal',
                'justificacion_experta' => '5 años construyendo sistemas web en PHP, Laravel y MySQL con React y pruebas PHPUnit; cumple todos los obligatorios y deseables.',
                'email' => 'eval.fs01@dataset.talentmatch.local',
                'dni' => '90010001',
                'puesto_deseado' => 'Desarrollador Full Stack PHP / Laravel',
                'modalidad' => 'Hibrido',
                'formacion_bd' => ['institucion' => 'Universidad Nacional de Ingeniería', 'nivel_key' => 'formacion:titulado', 'grado' => 'Ingeniero de Software', 'area' => 'Ingeniería de Software', 'inicio' => '2015-03-01', 'fin' => '2020-12-15'],
                'experiencias_bd' => [
                    ['empresa' => 'FinTech Andina SAC', 'cargo' => 'Senior Full Stack PHP / Laravel', 'inicio' => '2022-04-01', 'fin' => null, 'funciones' => 'Arquitectura MVC en Laravel 10/11, APIs REST con Sanctum, optimización MySQL y frontend en React.'],
                    ['empresa' => 'Soluciones Web Lima', 'cargo' => 'Desarrollador Backend PHP', 'inicio' => '2020-02-01', 'fin' => '2022-03-31', 'funciones' => 'Desarrollo de módulos de facturación en PHP 8, Laravel, colas en Redis y pruebas PHPUnit.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:php', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:laravel', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:mysql', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:javascript', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:react', 'nivel' => 'Intermedio'],
                    ['key' => 'idioma:inglés', 'nivel' => 'B2'],
                ],
                'resume' => [
                    'nombre' => 'Diego Alejandro Paredes Ríos',
                    'titular' => 'Senior Full Stack Engineer | PHP, Laravel, MySQL, React',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.fs01@dataset.talentmatch.local',
                    'telefono' => '+51 980 100 001',
                    'linkedin' => 'linkedin.com/in/diego-paredes-fs',
                    'resumen' => 'Ingeniero de Software con más de 5 años de experiencia diseñando APIs REST escalables en PHP 8 y Laravel, bases de datos MySQL de alto tráfico e interfaces modernas en React y JavaScript.',
                    'experiencias' => [
                        [
                            'cargo' => 'Senior Full Stack PHP / Laravel',
                            'empresa' => 'FinTech Andina SAC',
                            'periodo' => 'Abr 2022 - Actualidad',
                            'logros' => [
                                'Lideró la migración de 18 endpoints críticos a Laravel 11 con Sanctum, reduciendo tiempos de respuesta en 38%.',
                                'Optimizó índices y consultas complejas en MySQL 8 para procesar más de 120,000 transacciones diarias.',
                                'Implementó componentes reutilizables en React y cobertura automatizada del 84% con PHPUnit y Docker.',
                            ],
                        ],
                        [
                            'cargo' => 'Desarrollador Backend PHP',
                            'empresa' => 'Soluciones Web Lima',
                            'periodo' => 'Feb 2020 - Mar 2022',
                            'logros' => [
                                'Desarrolló plataforma de facturación electrónica en PHP, Laravel, colas asíncronas y webhooks REST.',
                                'Redujo incidentes en producción en 45% mediante integración continua y revisión de código.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Ingeniero de Software (Titulado)', 'institucion' => 'Universidad Nacional de Ingeniería', 'periodo' => '2015 - 2020']],
                    'habilidades' => [
                        'Backend' => 'PHP 8.3, Laravel 11, Sanctum, Eloquent ORM, APIs REST, PHPUnit, Composer',
                        'Datos & DevOps' => 'MySQL 8, Redis, Docker, Nginx, Git',
                        'Frontend' => 'JavaScript ES6, React, HTML5, CSS3',
                    ],
                    'proyectos' => [['nombre' => 'Pasarela de Cobros Multi-Tenant', 'descripcion' => 'API REST en Laravel + MySQL + panel React con colas de conciliación bancaria.']],
                    'certificaciones' => ['Scrum Master Certified (SMC)'],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B2 - Intermedio Alto)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-FS-02',
                'oferta_key' => 'fs',
                'relevancia_esperada' => 3,
                'etiqueta_escenario' => 'match_ideal',
                'justificacion_experta' => '4 años desarrollando aplicaciones empresariales en PHP, Laravel, MySQL y JavaScript; cumple todos los requisitos obligatorios.',
                'email' => 'eval.fs02@dataset.talentmatch.local',
                'dni' => '90010002',
                'puesto_deseado' => 'Desarrollador Full Stack Laravel',
                'modalidad' => 'Remoto',
                'formacion_bd' => ['institucion' => 'Universidad Peruana de Ciencias Aplicadas', 'nivel_key' => 'formacion:bachiller', 'grado' => 'Bachiller en Ingeniería de Sistemas', 'area' => 'Sistemas', 'inicio' => '2016-03-01', 'fin' => '2021-07-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Comercio Digital Perú', 'cargo' => 'Desarrollador Full Stack PHP/Laravel', 'inicio' => '2021-08-01', 'fin' => null, 'funciones' => 'Desarrollo de APIs Laravel, gestión de inventario en MySQL y vistas dinámicas con JavaScript y React.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:php', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:laravel', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:mysql', 'nivel' => 'Intermedio'],
                    ['key' => 'tecnologia:javascript', 'nivel' => 'Intermedio'],
                    ['key' => 'tecnologia:react', 'nivel' => 'Intermedio'],
                    ['key' => 'idioma:inglés', 'nivel' => 'B2'],
                ],
                'resume' => [
                    'nombre' => 'Valeria Sofía Mendoza Castro',
                    'titular' => 'Full Stack Developer | PHP, Laravel, MySQL, JavaScript',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.fs02@dataset.talentmatch.local',
                    'telefono' => '+51 980 100 002',
                    'linkedin' => 'linkedin.com/in/valeria-mendoza-dev',
                    'resumen' => 'Desarrolladora Full Stack con 4 años de trayectoria creando soluciones SaaS de comercio electrónico en PHP, Laravel, MySQL y React con enfoque en mantenibilidad y rendimiento.',
                    'experiencias' => [
                        [
                            'cargo' => 'Desarrolladora Full Stack PHP / Laravel',
                            'empresa' => 'Comercio Digital Perú',
                            'periodo' => 'Ago 2021 - Actualidad',
                            'logros' => [
                                'Construyó sistema de pedidos y despacho en Laravel y MySQL atendiendo a 40 tiendas minoristas.',
                                'Integró pagos en línea mediante APIs REST y colas de trabajo asíncronas con monitoreo de fallos.',
                                'Desarrolló dashboard operativo en React y JavaScript reduciendo tiempos de registro en 30%.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Bachiller en Ingeniería de Sistemas', 'institucion' => 'Universidad Peruana de Ciencias Aplicadas', 'periodo' => '2016 - 2021']],
                    'habilidades' => [
                        'Tecnologías' => 'PHP 8, Laravel, MySQL, JavaScript, React, Docker, Git, PHPUnit',
                    ],
                    'proyectos' => [['nombre' => 'Portal B2B de Catálogo Mayorista', 'descripcion' => 'Aplicación Laravel MVC + MySQL + React con autenticación por roles.']],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B2)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-FS-03',
                'oferta_key' => 'fs',
                'relevancia_esperada' => 3,
                'etiqueta_escenario' => 'sinonimo_semantico',
                'justificacion_experta' => 'Arquitecto backend con 5 años en ecosistema PHP moderno (Symfony, Composer, Eloquent/Doctrine ORM, MariaDB/SQL relacional y SPA TypeScript/Vue). Equivalencia técnica directa aunque use sinónimos y no tenga todas las etiquetas del catálogo.',
                'email' => 'eval.fs03@dataset.talentmatch.local',
                'dni' => '90010003',
                'puesto_deseado' => 'Ingeniero Backend y Aplicaciones Web',
                'modalidad' => 'Hibrido',
                'formacion_bd' => ['institucion' => 'Pontificia Universidad Católica del Perú', 'nivel_key' => 'formacion:titulado', 'grado' => 'Ingeniero Informático', 'area' => 'Informática', 'inicio' => '2015-03-01', 'fin' => '2020-07-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Nube Empresarial Latam', 'cargo' => 'Ingeniero de Software Backend & Web', 'inicio' => '2020-09-01', 'fin' => null, 'funciones' => 'Diseño de microservicios HTTP en PHP orientado a objetos, frameworks MVC (Symfony y Lumen), motores SQL compatibles con InnoDB/MariaDB e interfaces SPA modernas.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:php', 'nivel' => 'Avanzado'],
                    ['key' => 'idioma:inglés', 'nivel' => 'B2'],
                ],
                'resume' => [
                    'nombre' => 'Rodrigo Sebastián Quispe Vargas',
                    'titular' => 'Ingeniero de Software Web | Ecosistema PHP Moderno, Bases de Datos Relacionales y SPAs',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.fs03@dataset.talentmatch.local',
                    'telefono' => '+51 980 100 003',
                    'linkedin' => 'linkedin.com/in/rodrigo-quispe-eng',
                    'resumen' => 'Ingeniero Informático con 5 años diseñando servicios web transaccionales de alta disponibilidad en PHP 8, arquitectura limpia MVC con Symfony/Lumen, ORM relacional sobre MariaDB/InnoDB y clientes SPA reactivos en TypeScript.',
                    'experiencias' => [
                        [
                            'cargo' => 'Ingeniero de Software Web Senior',
                            'empresa' => 'Nube Empresarial Latam',
                            'periodo' => 'Sep 2020 - Actualidad',
                            'logros' => [
                                'Diseñó plataforma ERP modular sobre PHP 8, Composer, Symfony y micro-servicios Lumen con autenticación basada en tokens y políticas de autorización por tenant.',
                                'Reestructuró esquemas relacionales en MariaDB/InnoDB con procedimientos transaccionales, bajando latencia P95 de 900ms a 140ms.',
                                'Implementó colas de procesamiento diferido, pruebas de integración automatizadas y frontends interactivos con componentes TypeScript/Vue.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Ingeniero Informático (Titulado)', 'institucion' => 'Pontificia Universidad Católica del Perú', 'periodo' => '2015 - 2020']],
                    'habilidades' => [
                        'Arquitectura Web' => 'PHP 8 POO, Symfony, Lumen, Composer, PSR-12, APIs JSON HTTP, OAuth2/JWT',
                        'Persistencia & Contenedores' => 'MariaDB, SQL relacional InnoDB, PostgreSQL, Redis, contenedores OCI',
                        'Interfaces' => 'TypeScript, Vue 3, arquitectura de componentes SPA',
                    ],
                    'proyectos' => [['nombre' => 'Motor de Facturación Distribuida', 'descripcion' => 'Servicios PHP MVC con migraciones automatizadas, workers en segundo plano y panel SPA.']],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B2)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-FS-04',
                'oferta_key' => 'fs',
                'relevancia_esperada' => 2,
                'etiqueta_escenario' => 'sinonimo_semantico',
                'justificacion_experta' => 'Desarrollador web con 3 años en PHP orientado a objetos, CodeIgniter/Slim y PostgreSQL/MariaDB más integración frontend; perfil aceptable con curva mínima hacia Laravel.',
                'email' => 'eval.fs04@dataset.talentmatch.local',
                'dni' => '90010004',
                'puesto_deseado' => 'Desarrollador Web PHP',
                'modalidad' => 'Remoto',
                'formacion_bd' => ['institucion' => 'Universidad Nacional Mayor de San Marcos', 'nivel_key' => 'formacion:bachiller', 'grado' => 'Bachiller en Ingeniería de Software', 'area' => 'Software', 'inicio' => '2017-03-01', 'fin' => '2022-07-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Agencia Digital Sur', 'cargo' => 'Desarrollador Web PHP & SQL', 'inicio' => '2022-08-01', 'fin' => null, 'funciones' => 'Mantenimiento y evolución de portales transaccionales en PHP 8, Slim/CodeIgniter 4, MariaDB y frontend modular.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:php', 'nivel' => 'Intermedio'],
                    ['key' => 'tecnologia:javascript', 'nivel' => 'Intermedio'],
                ],
                'resume' => [
                    'nombre' => 'Camila Fernanda Rojas León',
                    'titular' => 'Desarrolladora Web Full Stack | PHP, Arquitecturas MVC y Bases de Datos SQL',
                    'ubicacion' => 'Arequipa, Perú',
                    'email' => 'eval.fs04@dataset.talentmatch.local',
                    'telefono' => '+51 980 100 004',
                    'linkedin' => 'linkedin.com/in/camila-rojas-web',
                    'resumen' => 'Desarrolladora web con 3 años construyendo sistemas administrativos y portales de reservas en PHP 8, CodeIgniter 4, Slim Framework, consultas SQL en MariaDB y consumo asíncrono en JavaScript moderno.',
                    'experiencias' => [
                        [
                            'cargo' => 'Desarrolladora Web PHP',
                            'empresa' => 'Agencia Digital Sur',
                            'periodo' => 'Ago 2022 - Actualidad',
                            'logros' => [
                                'Implementó APIs JSON autenticadas por sesión y CSRF en CodeIgniter 4 y PHP 8 para 15 clientes corporativos.',
                                'Diseñó migraciones relacionales, vistas optimizadas en MariaDB y consumo fetch en frontend modular.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Bachiller en Ingeniería de Software', 'institucion' => 'Universidad Nacional Mayor de San Marcos', 'periodo' => '2017 - 2022']],
                    'habilidades' => [
                        'Desarrollo' => 'PHP 8, CodeIgniter 4, Slim, PDO, MariaDB, SQL, JavaScript ES6, Bootstrap, Git',
                    ],
                    'proyectos' => [['nombre' => 'Sistema de Reservas Clínicas', 'descripcion' => 'Backend MVC en PHP con agenda en tiempo real y reportes SQL.']],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B1)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-FS-05',
                'oferta_key' => 'fs',
                'relevancia_esperada' => 1,
                'etiqueta_escenario' => 'keyword_stuffing',
                'justificacion_experta' => 'Keyword stuffing evidente: repite PHP, Laravel, MySQL, React y Docker en un bloque de palabras clave y marca etiquetas, pero su experiencia real es de 7 meses en soporte helpdesk y ventas sin proyectos productivos.',
                'email' => 'eval.fs05@dataset.talentmatch.local',
                'dni' => '90010005',
                'puesto_deseado' => 'Desarrollador Full Stack PHP / Laravel',
                'modalidad' => 'Hibrido',
                'formacion_bd' => ['institucion' => 'Instituto Técnico Comercial', 'nivel_key' => 'formacion:técnico', 'grado' => 'Técnico en Computación', 'area' => 'Soporte', 'inicio' => '2022-03-01', 'fin' => '2024-12-01'],
                'experiencias_bd' => [
                    ['empresa' => 'CallCenter Express', 'cargo' => 'Asistente de Soporte Técnico', 'inicio' => '2025-05-01', 'fin' => '2025-12-01', 'funciones' => 'Atención telefónica de tickets de impresoras, reinicio de contraseñas y registro en hojas de cálculo.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:php', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:laravel', 'nivel' => 'Intermedio'],
                    ['key' => 'tecnologia:mysql', 'nivel' => 'Intermedio'],
                    ['key' => 'tecnologia:javascript', 'nivel' => 'Intermedio'],
                    ['key' => 'tecnologia:react', 'nivel' => 'Intermedio'],
                ],
                'resume' => [
                    'nombre' => 'Kevin Brayan Torres Chumpitaz',
                    'titular' => 'PHP Laravel MySQL React JavaScript Full Stack Developer REST APIs Docker PHPUnit',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.fs05@dataset.talentmatch.local',
                    'telefono' => '+51 980 100 005',
                    'linkedin' => 'linkedin.com/in/kevin-torres-tech',
                    'resumen' => 'Desarrollador Full Stack PHP Laravel MySQL JavaScript React APIs REST MVC Docker PHPUnit Sanctum colas asíncronas arquitectura MVC optimización SQL pruebas automatizadas PHP Laravel MySQL React.',
                    'experiencias' => [
                        [
                            'cargo' => 'Asistente de Mesa de Ayuda',
                            'empresa' => 'CallCenter Express',
                            'periodo' => 'May 2025 - Dic 2025',
                            'logros' => [
                                'Atendió llamadas de clientes para instalación de Office, configuración de correo y reinicio de módems.',
                                'Registró tickets diarios de soporte técnico nivel 1 en formulario interno.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Técnico en Computación e Informática', 'institucion' => 'Instituto Técnico Comercial', 'periodo' => '2022 - 2024']],
                    'habilidades' => [
                        'Palabras Clave' => 'PHP, Laravel, MySQL, JavaScript, React, APIs REST, MVC, Docker, PHPUnit, Sanctum, Redis, Git, HTML, CSS, PHP, Laravel, MySQL, Full Stack, Backend, Frontend',
                    ],
                    'idiomas' => ['Español (Nativo)', 'Inglés (Básico)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-FS-06',
                'oferta_key' => 'fs',
                'relevancia_esperada' => 0,
                'etiqueta_escenario' => 'faltante_obligatorio',
                'justificacion_experta' => 'Ingeniero con 4 años en Java Spring Boot y Oracle, pero carece por completo de los requisitos obligatorios PHP, Laravel y MySQL.',
                'email' => 'eval.fs06@dataset.talentmatch.local',
                'dni' => '90010006',
                'puesto_deseado' => 'Ingeniero Backend Java',
                'modalidad' => 'Hibrido',
                'formacion_bd' => ['institucion' => 'Universidad de Lima', 'nivel_key' => 'formacion:titulado', 'grado' => 'Ingeniero de Sistemas', 'area' => 'Sistemas', 'inicio' => '2016-03-01', 'fin' => '2021-07-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Banco Central Corporativo', 'cargo' => 'Desarrollador Backend Java Senior', 'inicio' => '2021-09-01', 'fin' => null, 'funciones' => 'Microservicios en Java 17, Spring Boot, Hibernate, Oracle Database y mensajería Kafka.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:javascript', 'nivel' => 'Intermedio'],
                    ['key' => 'idioma:inglés', 'nivel' => 'B2'],
                ],
                'resume' => [
                    'nombre' => 'Renzo Mauricio Delgado Silva',
                    'titular' => 'Senior Java Backend Engineer | Spring Boot & Oracle',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.fs06@dataset.talentmatch.local',
                    'telefono' => '+51 980 100 006',
                    'linkedin' => 'linkedin.com/in/renzo-delgado-java',
                    'resumen' => 'Ingeniero de Sistemas especializado exclusivamente en ecosistema JVM: Java 17, Spring Boot, Maven, Oracle PL/SQL y Apache Kafka para core bancario.',
                    'experiencias' => [
                        [
                            'cargo' => 'Desarrollador Backend Java Senior',
                            'empresa' => 'Banco Central Corporativo',
                            'periodo' => 'Sep 2021 - Actualidad',
                            'logros' => [
                                'Construyó 12 microservicios financieros en Java 17 con Spring Boot y Oracle Database.',
                                'Mantuvo pipelines CI/CD en Jenkins y mensajería asíncrona con Apache Kafka.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Ingeniero de Sistemas', 'institucion' => 'Universidad de Lima', 'periodo' => '2016 - 2021']],
                    'habilidades' => ['Stack' => 'Java 17, Spring Boot, Hibernate, Oracle PL/SQL, Kafka, Maven, Jenkins'],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B2)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-FS-07',
                'oferta_key' => 'fs',
                'relevancia_esperada' => 0,
                'etiqueta_escenario' => 'faltante_obligatorio',
                'justificacion_experta' => 'Practicante frontend junior con 6 meses maquetando HTML/CSS; faltan PHP, Laravel, MySQL y la experiencia mínima de 3 años.',
                'email' => 'eval.fs07@dataset.talentmatch.local',
                'dni' => '90010007',
                'puesto_deseado' => 'Practicante Frontend',
                'modalidad' => 'Remoto',
                'formacion_bd' => ['institucion' => 'Universidad Tecnológica del Perú', 'nivel_key' => 'formacion:técnico', 'grado' => 'Estudiante de Ingeniería', 'area' => 'Sistemas', 'inicio' => '2023-03-01', 'fin' => '2025-12-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Estudio Creativo Web', 'cargo' => 'Practicante Maquetador HTML', 'inicio' => '2025-06-01', 'fin' => '2025-12-01', 'funciones' => 'Maquetación estática de landing pages en HTML, CSS y pequeños scripts en JavaScript.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:javascript', 'nivel' => 'Básico'],
                ],
                'resume' => [
                    'nombre' => 'Lucía Gabriela Navarro Flores',
                    'titular' => 'Practicante Frontend | HTML, CSS y JavaScript Básico',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.fs07@dataset.talentmatch.local',
                    'telefono' => '+51 980 100 007',
                    'linkedin' => 'linkedin.com/in/lucia-navarro-jr',
                    'resumen' => 'Estudiante en búsqueda de primera experiencia formal en maquetación web estática. Sin experiencia previa en programación backend ni bases de datos.',
                    'experiencias' => [
                        [
                            'cargo' => 'Practicante Maquetadora Web',
                            'empresa' => 'Estudio Creativo Web',
                            'periodo' => 'Jun 2025 - Dic 2025',
                            'logros' => ['Actualizó estilos CSS y textos promocionales en 6 sitios informativos estáticos.'],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Técnico en Diseño Web', 'institucion' => 'Universidad Tecnológica del Perú', 'periodo' => '2023 - 2025']],
                    'habilidades' => ['Herramientas' => 'HTML5, CSS3, JavaScript básico, Canva'],
                    'idiomas' => ['Español (Nativo)', 'Inglés (A2)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-FS-08',
                'oferta_key' => 'fs',
                'relevancia_esperada' => 0,
                'etiqueta_escenario' => 'perfil_no_afin',
                'justificacion_experta' => 'Perfil completamente ajeno al puesto: Contador Público especializado en auditoría tributaria y declaraciones SUNAT.',
                'email' => 'eval.fs08@dataset.talentmatch.local',
                'dni' => '90010008',
                'puesto_deseado' => 'Contador Tributario Senior',
                'modalidad' => 'Presencial',
                'formacion_bd' => ['institucion' => 'Universidad de San Martín de Porres', 'nivel_key' => 'formacion:titulado', 'grado' => 'Contador Público Colegiado', 'area' => 'Contabilidad', 'inicio' => '2014-03-01', 'fin' => '2019-12-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Estudio Contable Pacífico', 'cargo' => 'Contador Tributario Senior', 'inicio' => '2020-01-01', 'fin' => null, 'funciones' => 'Declaraciones mensuales IGV/Renta, libros electrónicos PLE, auditoría tributaria SUNAT y estados financieros NIIF.'],
                ],
                'competencias_bd' => [
                    ['key' => 'habilidad:comunicación', 'nivel' => 'Avanzado'],
                ],
                'resume' => [
                    'nombre' => 'Jorge Luis Huamán Cárdenas',
                    'titular' => 'Contador Público Colegiado | Tributación y Auditoría Financiera',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.fs08@dataset.talentmatch.local',
                    'telefono' => '+51 980 100 008',
                    'linkedin' => 'linkedin.com/in/jorge-huaman-cpc',
                    'resumen' => 'Contador Público con 6 años en planeamiento tributario, elaboración de estados financieros bajo NIIF, conciliaciones bancarias y atención de fiscalizaciones SUNAT.',
                    'experiencias' => [
                        [
                            'cargo' => 'Contador Tributario Senior',
                            'empresa' => 'Estudio Contable Pacífico',
                            'periodo' => 'Ene 2020 - Actualidad',
                            'logros' => [
                                'Gestionó la contabilidad integral y declaraciones PDT de una cartera de 25 empresas industriales.',
                                'Cerró exitosamente 4 fiscalizaciones tributarias sin multas administrativas.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Contador Público Colegiado', 'institucion' => 'Universidad de San Martín de Porres', 'periodo' => '2014 - 2019']],
                    'habilidades' => ['Contabilidad' => 'CONCAR, SISCONT, NIIF, PDT SUNAT, Libros Electrónicos, Excel Contable'],
                    'idiomas' => ['Español (Nativo)'],
                ],
            ],
        ];
    }

    private function casesDataAnalyst(): array
    {
        return [
            [
                'codigo_caso' => 'EVAL-DA-01',
                'oferta_key' => 'da',
                'relevancia_esperada' => 3,
                'etiqueta_escenario' => 'match_ideal',
                'justificacion_experta' => '4 años como Analista de Datos con Python avanzado, SQL/MySQL avanzado, pipelines ETL y tableros ejecutivos en Power BI.',
                'email' => 'eval.da01@dataset.talentmatch.local',
                'dni' => '90020001',
                'puesto_deseado' => 'Analista de Datos Python / SQL',
                'modalidad' => 'Remoto',
                'formacion_bd' => ['institucion' => 'Universidad Nacional Agraria La Molina', 'nivel_key' => 'formacion:titulado', 'grado' => 'Ingeniero Estadístico e Informático', 'area' => 'Estadística', 'inicio' => '2016-03-01', 'fin' => '2021-07-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Retail Analytics Latam', 'cargo' => 'Senior Data Analyst', 'inicio' => '2022-01-01', 'fin' => null, 'funciones' => 'Pipelines ETL en Python (Pandas, SQLAlchemy), consultas analíticas complejas en MySQL y dashboards KPI en Power BI.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:python', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:mysql', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:power bi', 'nivel' => 'Avanzado'],
                    ['key' => 'idioma:inglés', 'nivel' => 'B2'],
                    ['key' => 'habilidad:comunicación', 'nivel' => 'Avanzado'],
                ],
                'resume' => [
                    'nombre' => 'Sofía Elena Salcedo Chávez',
                    'titular' => 'Senior Data Analyst | Python, SQL, MySQL, Power BI & ETL',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.da01@dataset.talentmatch.local',
                    'telefono' => '+51 980 200 001',
                    'linkedin' => 'linkedin.com/in/sofia-salcedo-data',
                    'resumen' => 'Ingeniera Estadística con 4 años construyendo pipelines ETL automatizados en Python, modelado dimensional en MySQL y tableros ejecutivos en Power BI para gerencia comercial.',
                    'experiencias' => [
                        [
                            'cargo' => 'Senior Data Analyst',
                            'empresa' => 'Retail Analytics Latam',
                            'periodo' => 'Ene 2022 - Actualidad',
                            'logros' => [
                                'Automatizó ingesta diaria de 2.5 millones de registros con Python (Pandas, NumPy) reduciendo 14 horas semanales de trabajo manual.',
                                'Optimizó consultas analíticas y vistas materializadas en MySQL reduciendo tiempos de carga en 62%.',
                                'Diseñó 9 dashboards ejecutivos en Power BI con medidas DAX para seguimiento de margen y rotación.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Ingeniera Estadística e Informática', 'institucion' => 'Universidad Nacional Agraria La Molina', 'periodo' => '2016 - 2021']],
                    'habilidades' => ['Analítica' => 'Python, Pandas, NumPy, SQL, MySQL, Power BI, DAX, ETL, Estadística Aplicada'],
                    'proyectos' => [['nombre' => 'Pronóstico de Demanda Comercial', 'descripcion' => 'Pipeline Python + MySQL + Power BI para reposición semanal de inventario.']],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B2)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-DA-02',
                'oferta_key' => 'da',
                'relevancia_esperada' => 3,
                'etiqueta_escenario' => 'match_ideal',
                'justificacion_experta' => '3 años en analítica de datos y BI usando Python, MySQL y Power BI con sólidas entregas de KPIs financieros.',
                'email' => 'eval.da02@dataset.talentmatch.local',
                'dni' => '90020002',
                'puesto_deseado' => 'Analista de Datos BI',
                'modalidad' => 'Remoto',
                'formacion_bd' => ['institucion' => 'Universidad del Pacífico', 'nivel_key' => 'formacion:bachiller', 'grado' => 'Bachiller en Ingeniería Empresarial', 'area' => 'Datos', 'inicio' => '2017-03-01', 'fin' => '2022-07-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Seguros Horizonte Perú', 'cargo' => 'Analista de Datos y BI', 'inicio' => '2022-09-01', 'fin' => null, 'funciones' => 'Limpieza de datos en Python, queries SQL/MySQL para siniestralidad y reportes ejecutivos en Power BI.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:python', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:mysql', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:power bi', 'nivel' => 'Intermedio'],
                    ['key' => 'idioma:inglés', 'nivel' => 'B2'],
                    ['key' => 'habilidad:comunicación', 'nivel' => 'Intermedio'],
                ],
                'resume' => [
                    'nombre' => 'Mateo Alonso Benítez Morales',
                    'titular' => 'Analista de Datos & Business Intelligence | Python, SQL, Power BI',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.da02@dataset.talentmatch.local',
                    'telefono' => '+51 980 200 002',
                    'linkedin' => 'linkedin.com/in/mateo-benitez-bi',
                    'resumen' => 'Analista de Datos con más de 3 años transformando bases transaccionales en indicadores de negocio con Python, SQL en MySQL y visualizaciones ejecutivas en Power BI.',
                    'experiencias' => [
                        [
                            'cargo' => 'Analista de Datos y BI',
                            'empresa' => 'Seguros Horizonte Perú',
                            'periodo' => 'Sep 2022 - Actualidad',
                            'logros' => [
                                'Construyó scripts Python de validación de calidad de datos que detectaron 98% de inconsistencias antes del cierre mensual.',
                                'Desarrolló consultas SQL con window functions en MySQL y tableros Power BI para dirección financiera.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Bachiller en Ingeniería Empresarial', 'institucion' => 'Universidad del Pacífico', 'periodo' => '2017 - 2022']],
                    'habilidades' => ['Stack' => 'Python, Pandas, MySQL, SQL Avanzado, Power BI, ETL, Storytelling con Datos'],
                    'proyectos' => [['nombre' => 'Tablero de Siniestralidad y Retención', 'descripcion' => 'Modelo estrella en MySQL alimentado por ETL en Python y publicado en Power BI.']],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B2)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-DA-03',
                'oferta_key' => 'da',
                'relevancia_esperada' => 3,
                'etiqueta_escenario' => 'sinonimo_semantico',
                'justificacion_experta' => 'Especialista en Analítica y Ciencia de Datos con 4 años usando Jupyter/Pandas/Polars, BigQuery/PostgreSQL (SQL analítico avanzado) y Looker Studio/Tableau; sinónimos técnicos de alto nivel.',
                'email' => 'eval.da03@dataset.talentmatch.local',
                'dni' => '90020003',
                'puesto_deseado' => 'Especialista de Analítica e Ingeniería de Datos',
                'modalidad' => 'Remoto',
                'formacion_bd' => ['institucion' => 'Universidad Nacional de Ingeniería', 'nivel_key' => 'formacion:titulado', 'grado' => 'Ingeniero Industrial', 'area' => 'Analítica', 'inicio' => '2015-03-01', 'fin' => '2020-12-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Logística Inteligente SAC', 'cargo' => 'Analytics Engineer', 'inicio' => '2021-03-01', 'fin' => null, 'funciones' => 'Transformación de datasets con Jupyter, Pandas y Polars, data warehousing en PostgreSQL/BigQuery y tableros en Looker Studio y Tableau.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:python', 'nivel' => 'Avanzado'],
                    ['key' => 'habilidad:comunicación', 'nivel' => 'Avanzado'],
                ],
                'resume' => [
                    'nombre' => 'Andrea Carolina Villalobos Peña',
                    'titular' => 'Analytics Engineer | Notebooks Científicos, Data Warehousing SQL y Visualización Ejecutiva',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.da03@dataset.talentmatch.local',
                    'telefono' => '+51 980 200 003',
                    'linkedin' => 'linkedin.com/in/andrea-villalobos-analytics',
                    'resumen' => 'Ingeniera analítica con 4 años diseñando modelos dimensionales en almacenes de datos relacionales (PostgreSQL y BigQuery), flujos automatizados con Pandas/Polars/dbt y reportes gerenciales en Tableau y Looker Studio.',
                    'experiencias' => [
                        [
                            'cargo' => 'Analytics Engineer',
                            'empresa' => 'Logística Inteligente SAC',
                            'periodo' => 'Mar 2021 - Actualidad',
                            'logros' => [
                                'Implementó flujos de limpieza, normalización y modelado estadístico en notebooks Jupyter usando Pandas, Polars y Scikit-learn.',
                                'Escribió consultas analíticas complejas (CTEs, particiones y agregaciones) en PostgreSQL y BigQuery para optimizar rutas de entrega.',
                                'Presentó métricas de productividad logística mediante tableros interactivos en Tableau y Looker Studio logrando 19% de ahorro en combustible.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Ingeniera Industrial (Titulada)', 'institucion' => 'Universidad Nacional de Ingeniería', 'periodo' => '2015 - 2020']],
                    'habilidades' => [
                        'Procesamiento' => 'Pandas, Polars, NumPy, Jupyter, Airflow, dbt, automatización de flujos de datos',
                        'Almacenamiento & BI' => 'PostgreSQL, BigQuery, modelado estrella, CTEs, Tableau, Looker Studio',
                    ],
                    'proyectos' => [['nombre' => 'Data Mart Operativo de Flota', 'descripcion' => 'Flujo automatizado con Pandas + dbt + PostgreSQL + paneles ejecutivos de SLA.']],
                    'idiomas' => ['Español (Nativo)', 'Inglés (C1)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-DA-04',
                'oferta_key' => 'da',
                'relevancia_esperada' => 2,
                'etiqueta_escenario' => 'sinonimo_semantico',
                'justificacion_experta' => 'Analista cuantitativo con 2.5 años en R/Python notebooks, consultas SQL en SQL Server y reportes Metabase; perfil aceptable con base analítica comprobada.',
                'email' => 'eval.da04@dataset.talentmatch.local',
                'dni' => '90020004',
                'puesto_deseado' => 'Analista Cuantitativo de Datos',
                'modalidad' => 'Hibrido',
                'formacion_bd' => ['institucion' => 'Universidad Nacional Mayor de San Marcos', 'nivel_key' => 'formacion:bachiller', 'grado' => 'Bachiller en Economía', 'area' => 'Econometría', 'inicio' => '2018-03-01', 'fin' => '2023-03-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Consultora Mercado Sur', 'cargo' => 'Analista Cuantitativo', 'inicio' => '2023-05-01', 'fin' => null, 'funciones' => 'Análisis econométrico con scripts en R y Pandas, extracción desde SQL Server y paneles en Metabase.'],
                ],
                'competencias_bd' => [
                    ['key' => 'habilidad:comunicación', 'nivel' => 'Intermedio'],
                ],
                'resume' => [
                    'nombre' => 'Gabriel Eduardo Luján Espinoza',
                    'titular' => 'Analista Cuantitativo | Modelado Estadístico, Consultas Relacionales y BI',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.da04@dataset.talentmatch.local',
                    'telefono' => '+51 980 200 004',
                    'linkedin' => 'linkedin.com/in/gabriel-lujan-quant',
                    'resumen' => 'Economista cuantitativo con 2.5 años depurando bases de clientes mediante scripts en R y notebooks Pandas, consultas T-SQL en SQL Server y tableros operativos en Metabase.',
                    'experiencias' => [
                        [
                            'cargo' => 'Analista Cuantitativo',
                            'empresa' => 'Consultora Mercado Sur',
                            'periodo' => 'May 2023 - Actualidad',
                            'logros' => [
                                'Construyó consultas T-SQL con joins múltiples y subconsultas sobre bases de 800,000 clientes.',
                                'Desarrolló scripts de depuración de datos y análisis de cohortes en Pandas y RStudio.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Bachiller en Economía', 'institucion' => 'Universidad Nacional Mayor de San Marcos', 'periodo' => '2018 - 2023']],
                    'habilidades' => ['Analítica' => 'T-SQL, SQL Server, Pandas, RStudio, Metabase, Estadística Inferencial'],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B2)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-DA-05',
                'oferta_key' => 'da',
                'relevancia_esperada' => 1,
                'etiqueta_escenario' => 'keyword_stuffing',
                'justificacion_experta' => 'Keyword stuffing: llena el CV de palabras clave Python, SQL, MySQL, ETL y Power BI, pero su único trabajo fue digitador de encuestas durante 6 meses sin programación real.',
                'email' => 'eval.da05@dataset.talentmatch.local',
                'dni' => '90020005',
                'puesto_deseado' => 'Analista de Datos Python / SQL',
                'modalidad' => 'Remoto',
                'formacion_bd' => ['institucion' => 'Instituto Comercial del Norte', 'nivel_key' => 'formacion:técnico', 'grado' => 'Técnico en Administración', 'area' => 'Administración', 'inicio' => '2022-03-01', 'fin' => '2024-12-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Encuestas Rápidas EIRL', 'cargo' => 'Digitador de Formularios', 'inicio' => '2025-05-01', 'fin' => '2025-11-01', 'funciones' => 'Transcripción manual de encuestas impresas a plantillas básicas de hoja de cálculo.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:python', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:mysql', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:power bi', 'nivel' => 'Intermedio'],
                ],
                'resume' => [
                    'nombre' => 'Bryan Josué Quispe Mamani',
                    'titular' => 'Analista de Datos Python SQL MySQL Power BI ETL KPIs Dashboards Big Data',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.da05@dataset.talentmatch.local',
                    'telefono' => '+51 980 200 005',
                    'linkedin' => 'linkedin.com/in/bryan-data-expert',
                    'resumen' => 'Analista de Datos Python SQL MySQL Power BI ETL pipelines dashboards ejecutivos KPIs limpieza modelado analítico Python SQL MySQL Power BI ETL.',
                    'experiencias' => [
                        [
                            'cargo' => 'Digitador de Formularios',
                            'empresa' => 'Encuestas Rápidas EIRL',
                            'periodo' => 'May 2025 - Nov 2025',
                            'logros' => [
                                'Digitó cuestionarios físicos de satisfacción de clientes en planillas diarias.',
                                'Archivó carpetas físicas y envió resúmenes por correo electrónico.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Técnico en Administración', 'institucion' => 'Instituto Comercial del Norte', 'periodo' => '2022 - 2024']],
                    'habilidades' => ['Keywords' => 'Python, SQL, MySQL, Power BI, ETL, KPIs, Dashboards, Analítica, Datos, Python, SQL, MySQL, Power BI, Big Data, Machine Learning'],
                    'idiomas' => ['Español (Nativo)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-DA-06',
                'oferta_key' => 'da',
                'relevancia_esperada' => 0,
                'etiqueta_escenario' => 'faltante_obligatorio',
                'justificacion_experta' => 'Asistente comercial con 3 años en Excel y tablas dinámicas; no domina Python ni SQL (ambos requisitos obligatorios).',
                'email' => 'eval.da06@dataset.talentmatch.local',
                'dni' => '90020006',
                'puesto_deseado' => 'Analista Comercial Excel',
                'modalidad' => 'Presencial',
                'formacion_bd' => ['institucion' => 'Universidad San Ignacio de Loyola', 'nivel_key' => 'formacion:bachiller', 'grado' => 'Bachiller en Administración', 'area' => 'Administración', 'inicio' => '2017-03-01', 'fin' => '2022-07-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Distribuidora Andina', 'cargo' => 'Asistente de Reportes Comerciales', 'inicio' => '2022-09-01', 'fin' => null, 'funciones' => 'Consolidación manual de ventas semanales en Excel, tablas dinámicas y presentaciones PowerPoint.'],
                ],
                'competencias_bd' => [
                    ['key' => 'habilidad:comunicación', 'nivel' => 'Avanzado'],
                ],
                'resume' => [
                    'nombre' => 'Fiorella Milagros Campos Vera',
                    'titular' => 'Asistente de Reportes Comerciales | Excel y Presentaciones',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.da06@dataset.talentmatch.local',
                    'telefono' => '+51 980 200 006',
                    'linkedin' => 'linkedin.com/in/fiorella-campos-comercial',
                    'resumen' => 'Profesional administrativa enfocada en seguimiento comercial usando hojas de cálculo Excel, macros básicas y presentaciones ejecutivas. Sin experiencia en programación ni bases de datos SQL.',
                    'experiencias' => [
                        [
                            'cargo' => 'Asistente de Reportes Comerciales',
                            'empresa' => 'Distribuidora Andina',
                            'periodo' => 'Sep 2022 - Actualidad',
                            'logros' => ['Consolidó reportes semanales de cuotas de vendedores mediante tablas dinámicas en Excel.'],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Bachiller en Administración', 'institucion' => 'Universidad San Ignacio de Loyola', 'periodo' => '2017 - 2022']],
                    'habilidades' => ['Ofimática' => 'Microsoft Excel, PowerPoint, Word, SAP módulo ventas'],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B1)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-DA-07',
                'oferta_key' => 'da',
                'relevancia_esperada' => 0,
                'etiqueta_escenario' => 'faltante_obligatorio',
                'justificacion_experta' => 'Desarrollador móvil Flutter sin experiencia en Python, SQL analítico ni BI; faltan los requisitos obligatorios del rol.',
                'email' => 'eval.da07@dataset.talentmatch.local',
                'dni' => '90020007',
                'puesto_deseado' => 'Desarrollador Móvil Flutter',
                'modalidad' => 'Remoto',
                'formacion_bd' => ['institucion' => 'Universidad Privada del Norte', 'nivel_key' => 'formacion:bachiller', 'grado' => 'Bachiller en Ingeniería de Sistemas', 'area' => 'Móvil', 'inicio' => '2018-03-01', 'fin' => '2023-07-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Apps Móviles Perú', 'cargo' => 'Desarrollador Flutter', 'inicio' => '2023-09-01', 'fin' => null, 'funciones' => 'Desarrollo de aplicaciones iOS y Android con Dart, Flutter y Firebase Firestore.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:javascript', 'nivel' => 'Intermedio'],
                ],
                'resume' => [
                    'nombre' => 'Sebastián Ignacio Romero Paz',
                    'titular' => 'Mobile Developer | Flutter, Dart & Firebase',
                    'ubicacion' => 'Trujillo, Perú',
                    'email' => 'eval.da07@dataset.talentmatch.local',
                    'telefono' => '+51 980 200 007',
                    'linkedin' => 'linkedin.com/in/sebastian-romero-flutter',
                    'resumen' => 'Desarrollador móvil especializado en Flutter, Dart, animaciones nativas y publicación en App Store y Play Store con Firebase.',
                    'experiencias' => [
                        [
                            'cargo' => 'Desarrollador Flutter',
                            'empresa' => 'Apps Móviles Perú',
                            'periodo' => 'Sep 2023 - Actualidad',
                            'logros' => ['Publicó 4 aplicaciones de delivery en Android e iOS usando Flutter y Firebase.'],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Bachiller en Ingeniería de Sistemas', 'institucion' => 'Universidad Privada del Norte', 'periodo' => '2018 - 2023']],
                    'habilidades' => ['Móvil' => 'Flutter, Dart, Firebase, Bloc, Swift básico'],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B1)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-DA-08',
                'oferta_key' => 'da',
                'relevancia_esperada' => 0,
                'etiqueta_escenario' => 'perfil_no_afin',
                'justificacion_experta' => 'Perfil completamente ajeno al puesto: Abogada Corporativa especializada en contratos civiles y derecho laboral.',
                'email' => 'eval.da08@dataset.talentmatch.local',
                'dni' => '90020008',
                'puesto_deseado' => 'Abogada Corporativa',
                'modalidad' => 'Presencial',
                'formacion_bd' => ['institucion' => 'Universidad de Piura', 'nivel_key' => 'formacion:titulado', 'grado' => 'Abogada Titulada', 'area' => 'Derecho', 'inicio' => '2015-03-01', 'fin' => '2020-12-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Estudio Jurídico Norte', 'cargo' => 'Abogada Corporativa', 'inicio' => '2021-02-01', 'fin' => null, 'funciones' => 'Redacción de contratos mercantiles, constitución de sociedades, registros públicos SUNARP y litigios laborales.'],
                ],
                'competencias_bd' => [
                    ['key' => 'habilidad:comunicación', 'nivel' => 'Avanzado'],
                ],
                'resume' => [
                    'nombre' => 'Mariana Beatriz Ortiz Salazar',
                    'titular' => 'Abogada Corporativa | Derecho Societario y Laboral',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.da08@dataset.talentmatch.local',
                    'telefono' => '+51 980 200 008',
                    'linkedin' => 'linkedin.com/in/mariana-ortiz-legal',
                    'resumen' => 'Abogada colegiada con 5 años asesorando directorios en contratación civil, cumplimiento laboral y trámites societarios ante SUNARP.',
                    'experiencias' => [
                        [
                            'cargo' => 'Abogada Corporativa',
                            'empresa' => 'Estudio Jurídico Norte',
                            'periodo' => 'Feb 2021 - Actualidad',
                            'logros' => ['Revisó más de 180 contratos comerciales y representó a clientes en conciliaciones laborales.'],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Abogada Titulada', 'institucion' => 'Universidad de Piura', 'periodo' => '2015 - 2020']],
                    'habilidades' => ['Legal' => 'Derecho Corporativo, Contratos, Legislación Laboral, SUNARP, Redacción Jurídica'],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B2)'],
                ],
            ],
        ];
    }

    private function casesUxUi(): array
    {
        return [
            [
                'codigo_caso' => 'EVAL-UX-01',
                'oferta_key' => 'ux',
                'relevancia_esperada' => 3,
                'etiqueta_escenario' => 'match_ideal',
                'justificacion_experta' => '5 años liderando diseño de producto B2B en Figma, sistemas de diseño, pruebas de usabilidad y handoff con React.',
                'email' => 'eval.ux01@dataset.talentmatch.local',
                'dni' => '90030001',
                'puesto_deseado' => 'Diseñador UX/UI Senior Figma',
                'modalidad' => 'Hibrido',
                'formacion_bd' => ['institucion' => 'Pontificia Universidad Católica del Perú', 'nivel_key' => 'formacion:titulado', 'grado' => 'Licenciada en Diseño Gráfico y Digital', 'area' => 'Diseño', 'inicio' => '2015-03-01', 'fin' => '2020-07-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Producto Digital SaaS', 'cargo' => 'Senior UX/UI Designer', 'inicio' => '2021-01-01', 'fin' => null, 'funciones' => 'Design Systems en Figma, investigación con usuarios, prototipado interactivo, accesibilidad WCAG y coordinación con React.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:figma', 'nivel' => 'Avanzado'],
                    ['key' => 'habilidad:diseño ux/ui', 'nivel' => 'Avanzado'],
                    ['key' => 'tecnologia:react', 'nivel' => 'Básico'],
                    ['key' => 'idioma:inglés', 'nivel' => 'B2'],
                    ['key' => 'habilidad:trabajo en equipo', 'nivel' => 'Avanzado'],
                ],
                'resume' => [
                    'nombre' => 'Paula Alejandra Castillo Herrera',
                    'titular' => 'Senior UX/UI Product Designer | Figma, Design Systems & User Research',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.ux01@dataset.talentmatch.local',
                    'telefono' => '+51 980 300 001',
                    'linkedin' => 'linkedin.com/in/paula-castillo-ux',
                    'resumen' => 'Diseñadora UX/UI Senior con 5 años creando plataformas web B2B en Figma, sistemas de diseño con design tokens, pruebas de usabilidad moderadas y handoff directo con equipos frontend React.',
                    'experiencias' => [
                        [
                            'cargo' => 'Senior UX/UI Designer',
                            'empresa' => 'Producto Digital SaaS',
                            'periodo' => 'Ene 2021 - Actualidad',
                            'logros' => [
                                'Construyó librería de 120 componentes con Auto Layout y variables en Figma adoptada por 4 squads de desarrollo.',
                                'Ejecutó más de 60 sesiones de testing de usabilidad elevando la tasa de finalización de flujos en 34%.',
                                'Colaboró con desarrolladores React documentando estados accesibles bajo estándar WCAG 2.1 AA.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Licenciada en Diseño Gráfico y Digital', 'institucion' => 'Pontificia Universidad Católica del Perú', 'periodo' => '2015 - 2020']],
                    'habilidades' => ['Diseño' => 'Figma Avanzado, Design Systems, Design Tokens, UX Research, Prototipado, Accesibilidad WCAG, React básico'],
                    'proyectos' => [['nombre' => 'Sistema de Diseño B2B Aurora', 'descripcion' => 'Tokens, componentes responsivos en Figma y documentación para frontend React.']],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B2)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-UX-02',
                'oferta_key' => 'ux',
                'relevancia_esperada' => 3,
                'etiqueta_escenario' => 'match_ideal',
                'justificacion_experta' => '4 años diseñando productos digitales en Figma con arquitectura de información, flujos interactivos y trabajo cercano con ingeniería.',
                'email' => 'eval.ux02@dataset.talentmatch.local',
                'dni' => '90030002',
                'puesto_deseado' => 'Product Designer UX/UI',
                'modalidad' => 'Remoto',
                'formacion_bd' => ['institucion' => 'Universidad Peruana de Ciencias Aplicadas', 'nivel_key' => 'formacion:bachiller', 'grado' => 'Bachiller en Diseño Profesional Gráfico', 'area' => 'Diseño', 'inicio' => '2016-03-01', 'fin' => '2021-07-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Banca Digital Innova', 'cargo' => 'UX/UI Designer Senior', 'inicio' => '2021-09-01', 'fin' => null, 'funciones' => 'Diseño de flujos web y móviles en Figma, pruebas con usuarios, arquitectura de información y componentes reutilizables.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:figma', 'nivel' => 'Avanzado'],
                    ['key' => 'habilidad:diseño ux/ui', 'nivel' => 'Avanzado'],
                    ['key' => 'idioma:inglés', 'nivel' => 'B2'],
                    ['key' => 'habilidad:trabajo en equipo', 'nivel' => 'Avanzado'],
                ],
                'resume' => [
                    'nombre' => 'Daniela Lucero Paredes Gómez',
                    'titular' => 'Senior UX/UI Designer | Figma, Prototipado Interactivo y Producto Digital',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.ux02@dataset.talentmatch.local',
                    'telefono' => '+51 980 300 002',
                    'linkedin' => 'linkedin.com/in/daniela-paredes-ux',
                    'resumen' => 'Diseñadora de producto digital con 4 años de experiencia liderando el rediseño de portales transaccionales en Figma, arquitectura de información y validación continua con usuarios reales.',
                    'experiencias' => [
                        [
                            'cargo' => 'UX/UI Designer Senior',
                            'empresa' => 'Banca Digital Innova',
                            'periodo' => 'Sep 2021 - Actualidad',
                            'logros' => [
                                'Rediseñó flujo de onboarding web en Figma reduciendo abandonos en 27%.',
                                'Estableció librería de componentes compartida y guías de interacción para equipos multidisciplinarios.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Bachiller en Diseño Profesional Gráfico', 'institucion' => 'Universidad Peruana de Ciencias Aplicadas', 'periodo' => '2016 - 2021']],
                    'habilidades' => ['Producto' => 'Figma, Wireframing, Prototipado Interactivo, Arquitectura de Información, Pruebas de Usabilidad'],
                    'proyectos' => [['nombre' => 'Portal Web de Autogestión Corporativa', 'descripcion' => 'Flujos completos y librería modular en Figma validados con 25 clientes B2B.']],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B2)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-UX-03',
                'oferta_key' => 'ux',
                'relevancia_esperada' => 3,
                'etiqueta_escenario' => 'sinonimo_semantico',
                'justificacion_experta' => 'Product Designer Senior con 5 años creando sistemas de componentes interactivos, wireframes, entrevistas de descubrimiento y tokens de diseño en Sketch/Adobe XD/Framer y Figma en colaboración con ingeniería frontend.',
                'email' => 'eval.ux03@dataset.talentmatch.local',
                'dni' => '90030003',
                'puesto_deseado' => 'Product Designer & Design Systems Lead',
                'modalidad' => 'Hibrido',
                'formacion_bd' => ['institucion' => 'Universidad de Lima', 'nivel_key' => 'formacion:titulado', 'grado' => 'Licenciado en Comunicación y Medios Digitales', 'area' => 'Producto Digital', 'inicio' => '2015-03-01', 'fin' => '2020-07-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Plataforma Cloud Andina', 'cargo' => 'Lead Product Designer', 'inicio' => '2020-10-01', 'fin' => null, 'funciones' => 'Investigación cualitativa de usuarios, arquitectura de interacción, sistemas de componentes modulares y prototipos de alta fidelidad.'],
                ],
                'competencias_bd' => [
                    ['key' => 'habilidad:trabajo en equipo', 'nivel' => 'Avanzado'],
                    ['key' => 'idioma:inglés', 'nivel' => 'B2'],
                ],
                'resume' => [
                    'nombre' => 'Martín Alonso Guerrero Vega',
                    'titular' => 'Lead Product Designer | Arquitectura de Interacción, Sistemas de Componentes y Usabilidad',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.ux03@dataset.talentmatch.local',
                    'telefono' => '+51 980 300 003',
                    'linkedin' => 'linkedin.com/in/martin-guerrero-product',
                    'resumen' => 'Diseñador de Producto Digital con 5 años encabezando descubrimiento con usuarios, mapas de experiencia, librerías de componentes con tokens semánticos y prototipos navegables en Sketch, Adobe XD, Framer y entornos colaborativos vectoriales.',
                    'experiencias' => [
                        [
                            'cargo' => 'Lead Product Designer',
                            'empresa' => 'Plataforma Cloud Andina',
                            'periodo' => 'Oct 2020 - Actualidad',
                            'logros' => [
                                'Definió arquitectura de información, journeys y wireframes de alta fidelidad para suite B2B con 18,000 usuarios activos.',
                                'Creó sistema de diseño escalable con tokens de color, espaciado y tipografía sincronizado con Storybook y componentes web modernos.',
                                'Condujo pruebas heurísticas, entrevistas en profundidad y auditorías WCAG aumentando el NPS de 41 a 68.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Licenciado en Comunicación y Medios Digitales', 'institucion' => 'Universidad de Lima', 'periodo' => '2015 - 2020']],
                    'habilidades' => [
                        'Diseño de Producto' => 'Product Design, Sistemas de Diseño, Design Tokens, Sketch, Adobe XD, Framer, Storybook, User Journeys, Testing Heurístico, WCAG 2.1',
                    ],
                    'proyectos' => [['nombre' => 'Design System Corporativo Modular', 'descripcion' => 'Librería vectorial de componentes accesibles y especificaciones interactivas para frontend.']],
                    'idiomas' => ['Español (Nativo)', 'Inglés (C1)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-UX-04',
                'oferta_key' => 'ux',
                'relevancia_esperada' => 2,
                'etiqueta_escenario' => 'sinonimo_semantico',
                'justificacion_experta' => 'Diseñador de interfaces web con 3 años prototipando en Adobe XD y Sketch, maquetando CSS/HTML y validando flujos con usuarios; perfil aceptable con transición inmediata a Figma.',
                'email' => 'eval.ux04@dataset.talentmatch.local',
                'dni' => '90030004',
                'puesto_deseado' => 'Diseñador de Interfaces Web',
                'modalidad' => 'Remoto',
                'formacion_bd' => ['institucion' => 'Universidad Peruana de Ciencias Aplicadas', 'nivel_key' => 'formacion:bachiller', 'grado' => 'Bachiller en Diseño Digital', 'area' => 'Diseño', 'inicio' => '2017-03-01', 'fin' => '2022-07-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Estudio Interactivo Lima', 'cargo' => 'UI & Interaction Designer', 'inicio' => '2022-09-01', 'fin' => null, 'funciones' => 'Diseño de interfaces responsivas en Sketch y Adobe XD, prototipos clicables y guías de estilo para aplicaciones web.'],
                ],
                'competencias_bd' => [
                    ['key' => 'habilidad:trabajo en equipo', 'nivel' => 'Intermedio'],
                ],
                'resume' => [
                    'nombre' => 'Esteban Rafael Córdova Núñez',
                    'titular' => 'UI & Interaction Designer | Interfaces Web Responsivas y Prototipado',
                    'ubicacion' => 'Cusco, Perú',
                    'email' => 'eval.ux04@dataset.talentmatch.local',
                    'telefono' => '+51 980 300 004',
                    'linkedin' => 'linkedin.com/in/esteban-cordova-ui',
                    'resumen' => 'Diseñador de interfaces digitales con 3 años diseñando aplicaciones web responsivas, prototipos clicables en Sketch y Adobe XD, sistemas de grillas y entregas limpias para equipos de desarrollo.',
                    'experiencias' => [
                        [
                            'cargo' => 'UI & Interaction Designer',
                            'empresa' => 'Estudio Interactivo Lima',
                            'periodo' => 'Sep 2022 - Actualidad',
                            'logros' => [
                                'Diseñó interfaces responsivas y flujos de checkout para 10 tiendas digitales usando Sketch y Adobe XD.',
                                'Realizó evaluaciones de usabilidad con clientes finales y documentó guías de estilo CSS.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Bachiller en Diseño Digital', 'institucion' => 'Universidad Peruana de Ciencias Aplicadas', 'periodo' => '2017 - 2022']],
                    'habilidades' => ['Interfaz' => 'Sketch, Adobe XD, Prototipado Clicable, Diseño Responsivo, HTML/CSS, Maze'],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B1)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-UX-05',
                'oferta_key' => 'ux',
                'relevancia_esperada' => 1,
                'etiqueta_escenario' => 'keyword_stuffing',
                'justificacion_experta' => 'Keyword stuffing: rellena el resumen y habilidades con Figma, UX/UI, Design Systems y React repetidamente, pero solo tiene 6 meses publicando flyers en redes sociales.',
                'email' => 'eval.ux05@dataset.talentmatch.local',
                'dni' => '90030005',
                'puesto_deseado' => 'Diseñador UX/UI Senior Figma',
                'modalidad' => 'Hibrido',
                'formacion_bd' => ['institucion' => 'Instituto Creativo Express', 'nivel_key' => 'formacion:técnico', 'grado' => 'Técnico en Publicidad', 'area' => 'Publicidad', 'inicio' => '2023-03-01', 'fin' => '2025-03-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Tienda Moda Urbana', 'cargo' => 'Asistente de Redes Sociales', 'inicio' => '2025-06-01', 'fin' => '2025-12-01', 'funciones' => 'Publicación de historias en Instagram y edición de afiches promocionales en Canva.'],
                ],
                'competencias_bd' => [
                    ['key' => 'tecnologia:figma', 'nivel' => 'Avanzado'],
                    ['key' => 'habilidad:diseño ux/ui', 'nivel' => 'Intermedio'],
                    ['key' => 'tecnologia:react', 'nivel' => 'Básico'],
                ],
                'resume' => [
                    'nombre' => 'Jhordan Alexis Soto Ramos',
                    'titular' => 'Figma UX/UI Senior Designer Design Systems Prototipado Usabilidad React B2B',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.ux05@dataset.talentmatch.local',
                    'telefono' => '+51 980 300 005',
                    'linkedin' => 'linkedin.com/in/jhordan-soto-ux',
                    'resumen' => 'Diseñador UX/UI Senior Figma sistemas de diseño investigación con usuarios prototipado interactivo arquitectura de información Figma UX/UI React B2B accesibilidad.',
                    'experiencias' => [
                        [
                            'cargo' => 'Asistente de Redes Sociales',
                            'empresa' => 'Tienda Moda Urbana',
                            'periodo' => 'Jun 2025 - Dic 2025',
                            'logros' => [
                                'Subió fotografías de prendas y promociones semanales a Instagram y TikTok usando plantillas de Canva.',
                                'Respondió mensajes de precios y envíos por WhatsApp.',
                            ],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Técnico en Publicidad', 'institucion' => 'Instituto Creativo Express', 'periodo' => '2023 - 2025']],
                    'habilidades' => ['Palabras Clave' => 'Figma, UX/UI, Design Systems, Prototipado, Usabilidad, React, Wireframes, Figma, UX, UI, B2B, Canva'],
                    'idiomas' => ['Español (Nativo)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-UX-06',
                'oferta_key' => 'ux',
                'relevancia_esperada' => 0,
                'etiqueta_escenario' => 'faltante_obligatorio',
                'justificacion_experta' => 'Diseñador gráfico de imprenta con 5 años en CorelDRAW e Illustrator para gigantografías y empaques; sin Figma ni experiencia en UX/UI.',
                'email' => 'eval.ux06@dataset.talentmatch.local',
                'dni' => '90030006',
                'puesto_deseado' => 'Diseñador Gráfico de Imprenta',
                'modalidad' => 'Presencial',
                'formacion_bd' => ['institucion' => 'Instituto Tolouse Diseño', 'nivel_key' => 'formacion:técnico', 'grado' => 'Técnico en Diseño Gráfico Publicitario', 'area' => 'Imprenta', 'inicio' => '2016-03-01', 'fin' => '2019-12-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Imprenta Gráfica Industrial', 'cargo' => 'Diseñador de Preprensa', 'inicio' => '2020-02-01', 'fin' => null, 'funciones' => 'Diagramación de catálogos impresos, troqueles de cajas, separación CMYK en CorelDRAW e InDesign.'],
                ],
                'competencias_bd' => [
                    ['key' => 'habilidad:trabajo en equipo', 'nivel' => 'Intermedio'],
                ],
                'resume' => [
                    'nombre' => 'César Augusto Medina Quispe',
                    'titular' => 'Diseñador Gráfico de Preprensa e Imprenta | CorelDRAW & InDesign',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.ux06@dataset.talentmatch.local',
                    'telefono' => '+51 980 300 006',
                    'linkedin' => 'linkedin.com/in/cesar-medina-print',
                    'resumen' => 'Especialista en artes finales para impresión offset, empaques rígidos y gigantografías en CMYK. Sin experiencia en diseño digital web, Figma ni investigación UX.',
                    'experiencias' => [
                        [
                            'cargo' => 'Diseñador de Preprensa',
                            'empresa' => 'Imprenta Gráfica Industrial',
                            'periodo' => 'Feb 2020 - Actualidad',
                            'logros' => ['Preparó artes finales de empaques y folletería impresa con CorelDRAW, Illustrator e InDesign.'],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Técnico en Diseño Gráfico Publicitario', 'institucion' => 'Instituto Tolouse Diseño', 'periodo' => '2016 - 2019']],
                    'habilidades' => ['Imprenta' => 'CorelDRAW, Adobe InDesign, Illustrator, Preprensa CMYK, Troquelado'],
                    'idiomas' => ['Español (Nativo)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-UX-07',
                'oferta_key' => 'ux',
                'relevancia_esperada' => 0,
                'etiqueta_escenario' => 'faltante_obligatorio',
                'justificacion_experta' => 'Editor de video audiovisual en Premiere y After Effects; faltan los requisitos obligatorios Figma y Diseño UX/UI.',
                'email' => 'eval.ux07@dataset.talentmatch.local',
                'dni' => '90030007',
                'puesto_deseado' => 'Editor Audiovisual',
                'modalidad' => 'Hibrido',
                'formacion_bd' => ['institucion' => 'Universidad Peruana de Ciencias Aplicadas', 'nivel_key' => 'formacion:bachiller', 'grado' => 'Bachiller en Comunicación Audiovisual', 'area' => 'Audiovisual', 'inicio' => '2017-03-01', 'fin' => '2022-07-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Productora Cine Sur', 'cargo' => 'Editor de Video y Motion', 'inicio' => '2022-09-01', 'fin' => null, 'funciones' => 'Edición de comerciales en Premiere Pro, corrección de color en DaVinci Resolve y subtítulos.'],
                ],
                'competencias_bd' => [
                    ['key' => 'habilidad:trabajo en equipo', 'nivel' => 'Avanzado'],
                ],
                'resume' => [
                    'nombre' => 'Nicolás Esteban Vargas Cruz',
                    'titular' => 'Editor de Video & Postproducción | Premiere Pro y DaVinci Resolve',
                    'ubicacion' => 'Lima, Perú',
                    'email' => 'eval.ux07@dataset.talentmatch.local',
                    'telefono' => '+51 980 300 007',
                    'linkedin' => 'linkedin.com/in/nicolas-vargas-video',
                    'resumen' => 'Comunicador audiovisual enfocado en montaje cinematográfico, mezcla de sonido y colorización para campañas publicitarias.',
                    'experiencias' => [
                        [
                            'cargo' => 'Editor de Video',
                            'empresa' => 'Productora Cine Sur',
                            'periodo' => 'Sep 2022 - Actualidad',
                            'logros' => ['Editó más de 90 piezas comerciales para televisión y YouTube en Premiere Pro y After Effects.'],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Bachiller en Comunicación Audiovisual', 'institucion' => 'Universidad Peruana de Ciencias Aplicadas', 'periodo' => '2017 - 2022']],
                    'habilidades' => ['Audiovisual' => 'Adobe Premiere Pro, After Effects, DaVinci Resolve, Audition'],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B1)'],
                ],
            ],
            [
                'codigo_caso' => 'EVAL-UX-08',
                'oferta_key' => 'ux',
                'relevancia_esperada' => 0,
                'etiqueta_escenario' => 'perfil_no_afin',
                'justificacion_experta' => 'Perfil completamente ajeno al puesto: Jefe de Operaciones Hoteleras y Gastronomía.',
                'email' => 'eval.ux08@dataset.talentmatch.local',
                'dni' => '90030008',
                'puesto_deseado' => 'Jefe de Operaciones Hoteleras',
                'modalidad' => 'Presencial',
                'formacion_bd' => ['institucion' => 'Universidad San Ignacio de Loyola', 'nivel_key' => 'formacion:titulado', 'grado' => 'Licenciado en Administración Hotelera', 'area' => 'Hotelería', 'inicio' => '2014-03-01', 'fin' => '2019-12-01'],
                'experiencias_bd' => [
                    ['empresa' => 'Hotel Mirador del Sol', 'cargo' => 'Jefe de Recepción y Alimentos', 'inicio' => '2020-01-01', 'fin' => null, 'funciones' => 'Supervisión de recepción, reservas hoteleras, control de proveedores de cocina y estándares de hospitalidad.'],
                ],
                'competencias_bd' => [
                    ['key' => 'habilidad:liderazgo', 'nivel' => 'Avanzado'],
                ],
                'resume' => [
                    'nombre' => 'Fernando Javier Alarcón Díaz',
                    'titular' => 'Administrador Hotelero | Gestión de Hospitalidad y Alimentos y Bebidas',
                    'ubicacion' => 'Cusco, Perú',
                    'email' => 'eval.ux08@dataset.talentmatch.local',
                    'telefono' => '+51 980 300 008',
                    'linkedin' => 'linkedin.com/in/fernando-alarcon-hotel',
                    'resumen' => 'Profesional de hospitalidad con 6 años dirigiendo operaciones de alojamiento, atención al huésped y control de costos en alimentos y bebidas.',
                    'experiencias' => [
                        [
                            'cargo' => 'Jefe de Recepción y Alimentos',
                            'empresa' => 'Hotel Mirador del Sol',
                            'periodo' => 'Ene 2020 - Actualidad',
                            'logros' => ['Supervisó un equipo de 22 colaboradores de recepción y restaurante con 94% de satisfacción en TripAdvisor.'],
                        ],
                    ],
                    'formaciones' => [['grado' => 'Licenciado en Administración Hotelera', 'institucion' => 'Universidad San Ignacio de Loyola', 'periodo' => '2014 - 2019']],
                    'habilidades' => ['Hotelería' => 'Opera PMS, Gestión de Reservas, Hospitalidad, Control de Inventario A&B'],
                    'idiomas' => ['Español (Nativo)', 'Inglés (B2)'],
                ],
            ],
        ];
    }
}
