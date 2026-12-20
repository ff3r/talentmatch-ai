<?php

use Knuckles\Scribe\Config\AuthIn;
use Knuckles\Scribe\Config\Defaults;
use Knuckles\Scribe\Extracting\Strategies;

use function Knuckles\Scribe\Config\configureStrategy;

return [
    'title' => config('app.name') . ' API v1',

    'description' => 'API REST de TalentMatch AI (Unidad III) sobre Laravel 11 MVC, Sanctum, extraccion real de CVs PDF y motor de matching con Gemini.',

    'intro_text' => <<<'INTRO'
            Documentacion tecnica de los endpoints `/api/v1/*` de TalentMatch AI.

            La API soporta autenticacion dual mediante **Laravel Sanctum**:
            - **Navegador (stateful):** cookie de sesion `HttpOnly` + cabecera `X-CSRF-TOKEN` (o `X-XSRF-TOKEN`) tras iniciar sesion en `POST /api/v1/auth/login`.
            - **Clientes REST / Postman:** cabecera `Authorization: Bearer {token}` emitida al enviar `"issue_token": true` en el login.

            <aside>Las respuestas siguen un formato JSON uniforme con las claves `success`, `message`, `data` y `timestamp`. Las evaluaciones de IA actuan como apoyo a la decision humana y nunca ocultan requisitos obligatorios faltantes.</aside>
        INTRO,

    'base_url' => config('app.url'),

    'routes' => [
        [
            'match' => [
                'prefixes' => ['api/v1/*'],
                'domains' => ['*'],
            ],
            'include' => [],
            'exclude' => [],
        ],
    ],

    // static genera public/docs/index.html, public/docs/openapi.yaml y public/docs/collection.json
    'type' => 'static',

    'theme' => 'default',

    'static' => [
        'output_path' => 'public/docs',
    ],

    'laravel' => [
        'add_routes' => true,
        'docs_url' => '/docs',
        'assets_directory' => null,
        'middleware' => [],
    ],

    'external' => [
        'html_attributes' => [],
    ],

    'try_it_out' => [
        'enabled' => false,
        'base_url' => null,
        'use_csrf' => true,
        'csrf_url' => '/sanctum/csrf-cookie',
    ],

    'auth' => [
        'enabled' => true,
        'default' => true,
        'in' => AuthIn::BEARER->value,
        'name' => 'Authorization',
        'use_value' => env('SCRIBE_AUTH_KEY'),
        'placeholder' => '{SANCTUM_BEARER_TOKEN}',
        'extra_info' => 'Puedes autenticarte con cookie de sesion Sanctum + CSRF desde navegador, o solicitando un token Bearer en `POST /api/v1/auth/login` enviando `"issue_token": true`.',
    ],

    'example_languages' => [
        'bash',
        'javascript',
    ],

    'postman' => [
        'enabled' => true,
        'overrides' => [
            'info.version' => '3.0.0',
        ],
    ],

    'openapi' => [
        'enabled' => true,
        'version' => '3.0.3',
        'overrides' => [
            'info.version' => '3.0.0',
        ],
        'generators' => [],
    ],

    'groups' => [
        'default' => 'General',
        'order' => [
            'Sistema y Catalogos Publicos',
            'Autenticacion',
            'Empresa',
            'Postulante',
            'Curriculums (CV)',
            'Reclutador y Matching IA',
            'Administrador',
            'Evaluacion Comparativa IA',
        ],
    ],

    'logo' => false,

    'last_updated' => 'Actualizado: {date:Y-m-d}',

    'examples' => [
        'faker_seed' => 1234,
        'models_source' => ['factoryCreate', 'factoryMake', 'databaseFirst'],
    ],

    'strategies' => [
        'metadata' => [
            ...Defaults::METADATA_STRATEGIES,
        ],
        'headers' => [
            ...Defaults::HEADERS_STRATEGIES,
            Strategies\StaticData::withSettings(data: [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]),
        ],
        'urlParameters' => [
            ...Defaults::URL_PARAMETERS_STRATEGIES,
        ],
        'queryParameters' => [
            ...Defaults::QUERY_PARAMETERS_STRATEGIES,
        ],
        'bodyParameters' => [
            ...Defaults::BODY_PARAMETERS_STRATEGIES,
        ],
        'responses' => configureStrategy(
            Defaults::RESPONSES_STRATEGIES,
            Strategies\Responses\ResponseCalls::withSettings(
                only: [
                    'GET api/v1/health',
                    'GET api/v1/catalogos/activos',
                    'GET api/v1/public/stats',
                ],
                config: [
                    'app.debug' => false,
                ]
            )
        ),
        'responseFields' => [
            ...Defaults::RESPONSE_FIELDS_STRATEGIES,
        ],
    ],

    'database_connections_to_transact' => [config('database.default')],

    'fractal' => [
        'serializer' => null,
    ],
];
