<!DOCTYPE html>
<html lang="es" hidden>
<head>
  <meta charset="UTF-8">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="api-base" content="{{ rtrim(url('/api/v1'), '/') }}">
  <meta name="app-base" content="{{ rtrim(url('/'), '/') }}">
  <script src="{{ asset('js/services/api-client.js') }}"></script>
  <script src="{{ asset('js/auth/auth-service.js') }}" defer></script>
  <script src="{{ asset('js/auth/auth-guard.js') }}" defer></script>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Parámetros del Sistema | TalentMatch AI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Nunito:wght@400;500;600;700;800&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
  <link rel="stylesheet" href="{{ asset('css/reset.css') }}">
  <link rel="stylesheet" href="{{ asset('css/animations.css') }}">
  <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
  <link rel="stylesheet" href="{{ asset('css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
  <link rel="stylesheet" href="{{ asset('css/pages/admin.css') }}">
  <style>
    /* estilos de alta legibilidad y jerarquia limpia para parametros */
    .tm-param-card {
      background: var(--color-white);
      border: 1px solid var(--color-neutral-200);
      border-radius: var(--radius-xl);
      padding: var(--space-8);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
      display: flex;
      flex-direction: column;
      gap: var(--space-6);
    }

    .tm-param-card__title {
      font-size: 1.35rem;
      font-weight: 800;
      color: var(--color-neutral-900);
      margin: 0;
      line-height: 1.2;
    }

    .tm-param-card__badge {
      font-size: 12px;
      font-weight: 700;
      padding: 4px 10px;
      border-radius: var(--radius-sm);
    }

    .tm-param-field {
      display: flex;
      flex-direction: column;
      gap: var(--space-2);
    }

    .tm-param-field__label {
      font-size: 1.05rem;
      font-weight: 700;
      color: var(--color-neutral-900);
      margin: 0;
    }

    .tm-param-field__desc {
      font-size: 0.92rem;
      color: var(--color-neutral-600);
      margin: 0;
      line-height: 1.4;
    }

    .tm-param-input-lg {
      height: 48px;
      font-size: 1.05rem;
      font-weight: 700;
      color: var(--color-neutral-900);
      padding: 0 var(--space-4);
      border-radius: var(--radius-md);
      border: 1.5px solid var(--color-neutral-300);
      background: var(--color-neutral-50);
      transition: all 0.2s ease;
    }

    .tm-param-input-lg:focus {
      background: var(--color-white);
      border-color: var(--color-primary-700);
      outline: none;
      box-shadow: 0 0 0 3px var(--color-primary-100);
    }

    .tm-param-row-switch {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: var(--space-4);
      padding: var(--space-4);
      background: var(--color-neutral-50);
      border: 1px solid var(--color-neutral-200);
      border-radius: var(--radius-lg);
    }

    .tm-param-checkbox-label {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 1rem;
      font-weight: 700;
      color: var(--color-neutral-900);
      cursor: pointer;
      padding: 10px 16px;
      background: var(--color-neutral-50);
      border: 1.5px solid var(--color-neutral-200);
      border-radius: var(--radius-md);
      transition: all 0.2s ease;
    }

    .tm-param-checkbox-label:hover {
      background: var(--color-primary-50);
      border-color: var(--color-primary-300);
    }

    .tm-param-checkbox-label input[type="checkbox"] {
      width: 18px;
      height: 18px;
      accent-color: var(--color-primary-700);
    }

    .tm-params-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: var(--space-6);
      align-items: stretch;
    }

    .tm-weights-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(135px, 1fr));
      gap: var(--space-3);
    }

    @media (max-width: 1024px) {
      .tm-params-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body class="tm-admin-page">
  <div class="tm-dashboard-layout">

    <aside class="tm-sidebar" id="tmSidebar">
      <div class="tm-sidebar__header">
        <a href="{{ url('/admin/dashboard') }}" style="display: flex; align-items: center; text-decoration: none;">
          <img src="{{ asset('assets/images/logo-black.png') }}" alt="TalentMatch AI" class="tm-sidebar__logo">
        </a>
      </div>
      <nav class="tm-sidebar__nav">
        <a href="{{ url('/admin/dashboard') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
          </svg>
          <span class="tm-sidebar__label">Panel Principal</span>
        </a>
        <a href="{{ url('/admin/usuarios') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
          </svg>
          <span class="tm-sidebar__label">Empresas y Cuentas</span>
        </a>
        <a href="{{ url('/admin/catalogos') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
          </svg>
          <span class="tm-sidebar__label">Catálogos</span>
        </a>
        <a href="{{ url('/admin/parametros') }}" class="tm-sidebar__item tm-sidebar__item--active">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="3"/>
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
          </svg>
          <span class="tm-sidebar__label">Parámetros</span>
        </a>
        <a href="{{ url('/admin/evaluacion-ia') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
          </svg>
          <span class="tm-sidebar__label">Evaluación IA</span>
        </a>
      </nav>
    </aside>

    <header class="tm-navbar">
      <div class="tm-navbar__left">
        <button class="tm-navbar__toggle" id="sidebarToggle" aria-label="Alternar barra lateral">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>
          </svg>
        </button>
        <h1 class="tm-navbar__title">Parámetros del Sistema</h1>
      </div>

      <div class="tm-navbar__right">
        <div class="tm-health-indicator" style="margin-right: var(--space-2); display: flex; align-items: center; gap: 6px;">
          <span class="tm-health-dot"></span>
          <span style="font-size: var(--text-caption); font-weight: 700; color: #2E7D32;">Sistema en línea</span>
        </div>

        <div class="tm-dropdown">
          <button class="tm-dropdown__toggle" id="profileDropdownBtn">
            <span class="tm-avatar tm-avatar--sm">AD</span>
            <span class="tm-navbar__username">Administrador</span>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--color-neutral-500)">
              <polyline points="6 9 12 15 18 9"></polyline>
            </svg>
          </button>

          <div class="tm-dropdown__menu" id="profileDropdownMenu">
            <div style="padding: var(--space-4); border-bottom: 1px solid var(--color-neutral-200);">
              <p style="font-weight: var(--font-weight-bold); color: var(--color-neutral-900); margin: 0 0 2px 0;">Administrador del Sistema</p>
              <p style="font-size: var(--text-body-sm); color: var(--color-neutral-600); margin: 0 0 var(--space-2) 0;">admin@talentmatch.com</p>
              <span class="tm-badge tm-badge--primary" style="font-size: 11px; font-weight: 700;">Administrador</span>
            </div>
            <div style="padding: var(--space-2);">
              <a href="{{ url('/admin/dashboard') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                Panel Principal
              </a>
              <a href="{{ url('/admin/usuarios') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Empresas y Cuentas
              </a>
              <a href="{{ url('/admin/catalogos') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                Catálogos del Sistema
              </a>
            </div>
            <div style="padding: var(--space-2); border-top: 1px solid var(--color-neutral-200);">
              <button type="button" data-logout class="tm-dropdown__item tm-dropdown__item--danger">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Cerrar Sesión
              </button>
            </div>
          </div>
        </div>
      </div>
    </header>

    <main class="tm-main tm-page-content">
      <div class="tm-admin-dashboard" style="max-width: 1300px; margin: 0 auto;">

        <div class="tm-admin-hero">
          <div>
            <h2 class="tm-admin-hero__title">Parámetros del Sistema</h2>
            <p class="tm-admin-hero__subtitle" style="max-width: 780px;">
              Ajusta las reglas del matching, límites de archivos y seguridad. Los cambios se aplican inmediatamente con registro en auditoría.
            </p>
          </div>
          <div style="display: flex; align-items: center; gap: 10px; background: var(--color-white); border: 1px solid var(--color-neutral-200); padding: 10px 18px; border-radius: var(--radius-lg);">
            <span class="tm-health-dot" style="width: 10px; height: 10px;"></span>
            <span style="font-size: 13px; font-weight: 700; color: var(--color-neutral-800);">
              Último cambio: <span id="headerUltimoGuardado" style="color: var(--color-primary-700);">Sin cambios recientes</span>
            </span>
          </div>
        </div>

        <form id="formParametrosSistema" onsubmit="event.preventDefault(); prevalidarYConfirmar();">

          <div class="tm-params-grid">

            <div class="tm-param-card">
              <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1.5px solid var(--color-neutral-100); padding-bottom: var(--space-4);">
                <h3 class="tm-param-card__title">Motor de Coincidencia</h3>
                <span class="tm-badge tm-badge--primary tm-param-card__badge">Matching</span>
              </div>

              <div class="tm-param-field">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                  <label class="tm-param-field__label" for="paramUmbralMatching">
                    Umbral Mínimo de Compatibilidad
                  </label>
                  <span id="umbralValorBadge" style="font-size: 1.25rem; font-weight: 800; color: var(--color-primary-700); background: var(--color-primary-50); padding: 4px 12px; border-radius: var(--radius-md); border: 1px solid var(--color-primary-200);">
                    60%
                  </span>
                </div>
                <p class="tm-param-field__desc">Puntaje mínimo requerido para clasificar una postulación como compatible.</p>
                <div style="margin-top: var(--space-2);">
                  <input type="range" id="paramUmbralMatching" min="0" max="100" step="1" value="60" style="width: 100%; height: 8px; accent-color: var(--color-primary-700); cursor: pointer;" oninput="actualizarSliderUmbral(this.value)">
                  <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; color: var(--color-neutral-500); margin-top: 6px;">
                    <span>0%</span>
                    <span>50%</span>
                    <span>100%</span>
                  </div>
                </div>
              </div>

              <div style="border-top: 1.5px solid var(--color-neutral-100); padding-top: var(--space-4);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-4);">
                  <span class="tm-param-field__label">Ponderación de Factores</span>
                  <span id="totalPonderacionBadge" style="font-size: 13px; font-weight: 800; padding: 4px 10px; border-radius: var(--radius-md); background: #E8F5E9; color: #2E7D32;">
                    Total: 100%
                  </span>
                </div>

                <div class="tm-weights-grid">
                  <div class="tm-param-field">
                    <label style="font-size: 0.85rem; font-weight: 700; color: var(--color-neutral-700);">Experiencia</label>
                    <div style="display: flex; align-items: center; gap: 4px;">
                      <input type="number" id="pesoExp" class="tm-param-input-lg" value="25" min="0" max="100" oninput="calcularTotalPonderaciones()" style="width: 100%; text-align: center; height: 42px;">
                      <span style="font-weight: 700; color: var(--color-neutral-600);">%</span>
                    </div>
                  </div>

                  <div class="tm-param-field">
                    <label style="font-size: 0.85rem; font-weight: 700; color: var(--color-neutral-700);">Tecnologías</label>
                    <div style="display: flex; align-items: center; gap: 4px;">
                      <input type="number" id="pesoTec" class="tm-param-input-lg" value="25" min="0" max="100" oninput="calcularTotalPonderaciones()" style="width: 100%; text-align: center; height: 42px;">
                      <span style="font-weight: 700; color: var(--color-neutral-600);">%</span>
                    </div>
                  </div>

                  <div class="tm-param-field">
                    <label style="font-size: 0.85rem; font-weight: 700; color: var(--color-neutral-700);">Formación</label>
                    <div style="display: flex; align-items: center; gap: 4px;">
                      <input type="number" id="pesoFor" class="tm-param-input-lg" value="20" min="0" max="100" oninput="calcularTotalPonderaciones()" style="width: 100%; text-align: center; height: 42px;">
                      <span style="font-weight: 700; color: var(--color-neutral-600);">%</span>
                    </div>
                  </div>

                  <div class="tm-param-field">
                    <label style="font-size: 0.85rem; font-weight: 700; color: var(--color-neutral-700);">Habilidades</label>
                    <div style="display: flex; align-items: center; gap: 4px;">
                      <input type="number" id="pesoCom" class="tm-param-input-lg" value="20" min="0" max="100" oninput="calcularTotalPonderaciones()" style="width: 100%; text-align: center; height: 42px;">
                      <span style="font-weight: 700; color: var(--color-neutral-600);">%</span>
                    </div>
                  </div>

                  <div class="tm-param-field">
                    <label style="font-size: 0.85rem; font-weight: 700; color: var(--color-neutral-700);">Idiomas</label>
                    <div style="display: flex; align-items: center; gap: 4px;">
                      <input type="number" id="pesoIdi" class="tm-param-input-lg" value="10" min="0" max="100" oninput="calcularTotalPonderaciones()" style="width: 100%; text-align: center; height: 42px;">
                      <span style="font-weight: 700; color: var(--color-neutral-600);">%</span>
                    </div>
                  </div>
                </div>
              </div>

              <div class="tm-param-field" style="border-top: 1.5px solid var(--color-neutral-100); padding-top: var(--space-4);">
                <label class="tm-param-field__label" for="paramEstrategiaDefault">Estrategia de Matching por Defecto</label>
                <p class="tm-param-field__desc">Define qué motor se ejecuta automáticamente al evaluar nuevas postulaciones.</p>
                <select id="paramEstrategiaDefault" class="tm-param-input-lg" style="margin-top: 4px;">
                  <option value="hybrid_llm">Híbrido + LLM (Gemini)</option>
                  <option value="semantic_embeddings">Embeddings Semánticos (Gemini)</option>
                  <option value="baseline_keywords">Línea Base (Palabras Clave)</option>
                </select>
              </div>

              <div class="tm-param-row-switch" style="margin-top: auto;">
                <div>
                  <strong style="font-size: 0.98rem; color: var(--color-neutral-900); display: block;">Análisis Semántico con IA</strong>
                  <p class="tm-param-field__desc">Si se desactiva, el motor opera temporalmente solo con la línea base determinística.</p>
                </div>
                <label class="tm-param-checkbox-label" style="margin: 0; white-space: nowrap;">
                  <input type="checkbox" id="paramAnalisisSemantico" checked>
                  Activo
                </label>
              </div>
            </div>

            <div class="tm-param-card">
              <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1.5px solid var(--color-neutral-100); padding-bottom: var(--space-4);">
                <h3 class="tm-param-card__title">Gestión de Currículums (CV)</h3>
                <span class="tm-badge tm-badge--info tm-param-card__badge">Archivos</span>
              </div>

              <div class="tm-param-field">
                <label class="tm-param-field__label">Formatos de Documento Admitidos</label>
                <p class="tm-param-field__desc">La carga admite PDF. Desmarcarlo pausa las nuevas cargas.</p>
                <div style="display: flex; gap: var(--space-3); flex-wrap: wrap; margin-top: var(--space-2);">
                  <label class="tm-param-checkbox-label">
                    <input type="checkbox" id="formatPdf" checked>
                    PDF (.pdf)
                  </label>
                </div>
              </div>

              <div class="tm-param-field" style="margin-top: var(--space-2);">
                <label class="tm-param-field__label" for="paramMaxFileSize">Límite de Tamaño por Archivo</label>
                <p class="tm-param-field__desc">Tamaño máximo para cada currículum subido al portal.</p>
                <div style="display: flex; align-items: center; gap: var(--space-3); max-width: 240px; margin-top: 4px;">
                  <input type="number" id="paramMaxFileSize" class="tm-param-input-lg" value="10" min="2" max="50" style="text-align: center; width: 120px;">
                  <span style="font-size: 1.1rem; font-weight: 800; color: var(--color-neutral-800);">Megabytes (MB)</span>
                </div>
              </div>

              <div class="tm-param-row-switch" style="margin-top: auto;">
                <div>
                  <strong style="font-size: 1rem; color: var(--color-neutral-900); display: block;">Escaneo Automático de CV (Parser PDF)</strong>
                  <p class="tm-param-field__desc">Extrae el texto seleccionable de cada CV PDF cargado para alimentar el motor de matching.</p>
                </div>
                <label class="tm-param-checkbox-label" style="margin: 0; white-space: nowrap;">
                  <input type="checkbox" id="paramOcrParserCv" checked>
                  Activo
                </label>
              </div>

            </div>

            <div class="tm-param-card">
              <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1.5px solid var(--color-neutral-100); padding-bottom: var(--space-4);">
                <h3 class="tm-param-card__title">Vigencia de Ofertas Laborales</h3>
                <span class="tm-badge tm-badge--warning tm-param-card__badge">Empresas</span>
              </div>

              <div class="tm-param-field">
                <label class="tm-param-field__label" for="paramLimiteOfertas">Límite de Ofertas Activas por Empresa</label>
                <p class="tm-param-field__desc">Vacantes simultáneas que puede mantener abiertas cada empresa contratante.</p>
                <div style="display: flex; align-items: center; gap: var(--space-3); max-width: 240px; margin-top: 4px;">
                  <input type="number" id="paramLimiteOfertas" class="tm-param-input-lg" value="10" min="1" max="100" style="text-align: center; width: 120px;">
                  <span style="font-size: 1.05rem; font-weight: 800; color: var(--color-neutral-800);">Vacantes</span>
                </div>
              </div>

              <div class="tm-param-field" style="margin-top: var(--space-2);">
                <label class="tm-param-field__label" for="paramDiasExpiracion">Vigencia Automática de la Oferta</label>
                <p class="tm-param-field__desc">Días tras los cuales una vacante pasa automáticamente a estado Cerrada.</p>
                <div style="display: flex; align-items: center; gap: var(--space-3); max-width: 240px; margin-top: 4px;">
                  <input type="number" id="paramDiasExpiracion" class="tm-param-input-lg" value="30" min="7" max="120" style="text-align: center; width: 120px;">
                  <span style="font-size: 1.05rem; font-weight: 800; color: var(--color-neutral-800);">Días corridos</span>
                </div>
              </div>

            </div>

            <div class="tm-param-card">
              <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1.5px solid var(--color-neutral-100); padding-bottom: var(--space-4);">
                <h3 class="tm-param-card__title">Seguridad y Sesiones</h3>
                <span class="tm-badge tm-badge--error tm-param-card__badge">Seguridad</span>
              </div>

              <div class="tm-param-field">
                <label class="tm-param-field__label" for="paramSessionTimeout">Cierre de Sesión por Inactividad</label>
                <p class="tm-param-field__desc">Minutos antes de desautenticar la sesión en caso de abandono de pantalla.</p>
                <div style="display: flex; align-items: center; gap: var(--space-3); max-width: 240px; margin-top: 4px;">
                  <input type="number" id="paramSessionTimeout" class="tm-param-input-lg" value="60" min="15" max="480" style="text-align: center; width: 120px;">
                  <span style="font-size: 1.05rem; font-weight: 800; color: var(--color-neutral-800);">Minutos</span>
                </div>
              </div>

              <div class="tm-param-field" style="margin-top: var(--space-2);">
                <label class="tm-param-field__label" for="paramMaxIntentos">Intentos Fallidos de Inicio de Sesión</label>
                <p class="tm-param-field__desc">Límite de contraseñas erróneas antes de suspender temporalmente el acceso.</p>
                <div style="display: flex; align-items: center; gap: var(--space-3); max-width: 240px; margin-top: 4px;">
                  <input type="number" id="paramMaxIntentos" class="tm-param-input-lg" value="5" min="3" max="10" style="text-align: center; width: 120px;">
                  <span style="font-size: 1.05rem; font-weight: 800; color: var(--color-neutral-800);">Intentos</span>
                </div>
              </div>

              <div class="tm-param-row-switch" style="margin-top: auto;">
                <div>
                  <strong style="font-size: 1rem; color: var(--color-neutral-900); display: block;">Registro de Alertas de Seguridad</strong>
                  <p class="tm-param-field__desc">La auditoría registra los accesos concedidos y los intentos fallidos.</p>
                </div>
                <span class="tm-badge tm-badge--info">Activo</span>
              </div>

            </div>

          </div>

          <div style="margin-top: var(--space-6); background: var(--color-white); border: 1px solid var(--color-neutral-200); border-radius: var(--radius-lg); padding: var(--space-5) var(--space-6); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: var(--space-4); box-shadow: var(--shadow-xs);">
            <div style="display: flex; align-items: center; gap: 10px;">
              <span class="tm-health-dot" style="width: 10px; height: 10px;"></span>
              <span style="font-size: 0.95rem; font-weight: 600; color: var(--color-neutral-700);">
                Los cambios se aplican de inmediato y quedan registrados en el historial.
              </span>
            </div>
            <div>
              <button id="guardarParametros" disabled type="submit" class="tm-btn tm-btn--primary" style="min-height: 44px; padding: 0 var(--space-6); font-size: 0.98rem; font-weight: 700;">
                Guardar y Aplicar Cambios
              </button>
            </div>
          </div>

          <div class="tm-feed-card" style="margin-top: var(--space-6);">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1.5px solid var(--color-neutral-100); padding-bottom: var(--space-4); margin-bottom: var(--space-4);">
              <div>
                <h3 class="tm-chart-card__title">Historial de Cambios de Parámetros</h3>
                <p class="tm-chart-card__subtitle" style="margin-top: 2px;">Registro de ajustes aplicados y su motivo técnico.</p>
              </div>
              <span class="tm-badge tm-badge--info tm-param-card__badge">Auditoría</span>
            </div>

            <div style="overflow-x: auto;">
              <table class="tm-table" style="font-size: 0.95rem;">
                <thead>
                  <tr>
                    <th style="padding: 14px 16px;">Fecha y Hora</th>
                    <th style="padding: 14px 16px;">Parámetro</th>
                    <th style="padding: 14px 16px;">Responsable</th>
                    <th style="padding: 14px 16px;">Anterior → Nuevo</th>
                    <th style="padding: 14px 16px;">Motivo</th>
                  </tr>
                </thead>
                <tbody id="historialCambiosBody">
                  <tr>
                    <td colspan="5" style="padding: 20px; text-align: center; color: var(--color-neutral-500);">Cargando historial desde MySQL...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

        </form>

      </div>
    </main>

  </div>

  <div class="tm-modal" id="modalConfirmarParametros" role="dialog" aria-modal="true">
    <div class="tm-modal__overlay" onclick="cerrarModalConfirmacion()"></div>
    <div class="tm-modal__dialog" style="max-width: 560px; padding: var(--space-6);">
      <div class="tm-modal__header" style="padding: 0 0 var(--space-4) 0;">
        <div>
          <h3 class="tm-modal__title" style="font-size: 1.3rem; font-weight: 800; color: var(--color-neutral-900);">Confirmar Aplicación de Parámetros</h3>
          <p style="font-size: 0.95rem; color: var(--color-neutral-500); margin: 2px 0 0;">Aplicación inmediata en el sistema</p>
        </div>
        <button class="tm-modal__close" onclick="cerrarModalConfirmacion()" aria-label="Cerrar modal">&times;</button>
      </div>

      <div class="tm-modal__body" style="padding: var(--space-4) 0 0 0;">
        <div class="tm-param-field">
          <label class="tm-param-field__label" for="motivoCambioInput" style="font-size: 1rem;">
            Motivo del Cambio (Obligatorio para Auditoría)
          </label>
          <textarea id="motivoCambioInput" maxlength="2000" class="tm-param-input-lg" style="height: 84px; padding: 10px 14px; font-weight: 500; font-size: 0.95rem; resize: none;" placeholder="Describe brevemente por qué realizas este ajuste..." required></textarea>
        </div>

        <div class="tm-modal__footer" style="padding: var(--space-5) 0 0 0; margin-top: var(--space-6); background: transparent; border-top: 1.5px solid var(--color-neutral-200);">
          <button type="button" class="tm-btn tm-btn--secondary" onclick="cerrarModalConfirmacion()" style="min-height: 44px; padding: 0 var(--space-6);">Cancelar</button>
          <button type="button" class="tm-btn tm-btn--primary" onclick="confirmarYAplicarCambios()" style="min-height: 44px; padding: 0 var(--space-6); font-weight: 800;">
            Aplicar Ahora
          </button>
        </div>
      </div>
    </div>
  </div>

  <div id="tmToast" style="position: fixed; bottom: 24px; right: 24px; z-index: 9999; transform: translateY(100px); opacity: 0; transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
    <div style="background: #1A1A2E; color: white; padding: 14px 24px; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.25); display: flex; align-items: center; gap: 12px; font-size: 15px; font-weight: 700; border-left: 4px solid var(--color-primary-700);">
      <span id="toastIcon" style="color: #4CAF50; display: flex; align-items: center;"></span>
      <span id="toastMessage">Parámetros aplicados correctamente</span>
    </div>
  </div>

  <script>
    let parametrosPendientes = null;

    function actualizarSliderUmbral(val) {
      document.getElementById('umbralValorBadge').textContent = val + '%';
    }

    function calcularTotalPonderaciones() {
      const pExp = parseInt(document.getElementById('pesoExp').value, 10) || 0;
      const pTec = parseInt(document.getElementById('pesoTec').value, 10) || 0;
      const pFor = parseInt(document.getElementById('pesoFor').value, 10) || 0;
      const pCom = parseInt(document.getElementById('pesoCom').value, 10) || 0;
      const pIdi = parseInt(document.getElementById('pesoIdi').value, 10) || 0;

      const suma = pExp + pTec + pFor + pCom + pIdi;
      const badge = document.getElementById('totalPonderacionBadge');

      badge.textContent = `Total: ${suma}%`;
      if (suma === 100) {
        badge.style.background = '#E8F5E9';
        badge.style.color = '#2E7D32';
      } else {
        badge.style.background = '#FFEBEE';
        badge.style.color = '#C62828';
      }
      return suma;
    }

    function renderHistorial(lista) {
      const tbody = document.getElementById('historialCambiosBody');
      if (!tbody) return;
      if (!lista || lista.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="padding: 20px; text-align: center; color: var(--color-neutral-500);">Sin registros de cambios todavía.</td></tr>';
        return;
      }

      tbody.innerHTML = lista.map(ev => `
        <tr>
          <td style="padding: 14px 16px; font-weight: 600; color: var(--color-neutral-600); white-space: nowrap;">${escapeHtml(ev.fecha_cambio) + " UTC"}</td>
          <td style="padding: 14px 16px;"><strong>${escapeHtml(ev.clave)}</strong></td>
          <td style="padding: 14px 16px;">${escapeHtml(ev.actor_nombre)}</td>
          <td style="padding: 14px 16px;"><span class="tm-badge tm-badge--success" style="font-weight: 700;">${escapeHtml(ev.valor_anterior ?? '—')} → ${escapeHtml(ev.valor_nuevo)}</span></td>
          <td style="padding: 14px 16px; color: var(--color-neutral-700);">${escapeHtml(ev.motivo)}</td>
        </tr>
      `).join('');
    }

    async function cargarParametros() {
      try {
        const res = await ApiClient.getAdminParametros();
        if (res && res.success && res.data) {
          const p = res.data.parametros || {};
          const umbral = parseInt(p.umbral_matching || '60', 10);
          document.getElementById('paramUmbralMatching').value = umbral;
          actualizarSliderUmbral(umbral);

          document.getElementById('pesoExp').value = p.peso_experiencia ?? 25;
          document.getElementById('pesoTec').value = p.peso_tecnologias ?? 25;
          document.getElementById('pesoFor').value = p.peso_formacion ?? 20;
          document.getElementById('pesoCom').value = p.peso_competencias ?? 20;
          document.getElementById('pesoIdi').value = p.peso_idiomas ?? 10;

          document.getElementById('paramEstrategiaDefault').value = p.estrategia_matching_default || 'hybrid_llm';
          document.getElementById('paramAnalisisSemantico').checked = p.analisis_semantico !== '0';

          document.getElementById('formatPdf').checked = p.formato_pdf !== '0';
          document.getElementById('paramMaxFileSize').value = p.max_file_size_mb ?? 10;
          document.getElementById('paramOcrParserCv').checked = p.ocr_parser_cv !== '0';

          document.getElementById('paramLimiteOfertas').value = p.limite_ofertas_empresa ?? 10;
          document.getElementById('paramDiasExpiracion').value = p.dias_expiracion_oferta ?? 30;

          document.getElementById('paramSessionTimeout').value = p.session_timeout_min ?? 60;
          document.getElementById('paramMaxIntentos').value = p.max_intentos_login ?? 5;

          if (res.data.ultima_actualizacion) {
            document.getElementById('headerUltimoGuardado').textContent = res.data.ultima_actualizacion;
          }
          renderHistorial(res.data.historial || []);
          document.getElementById('guardarParametros').disabled = false;
        }
      } catch (err) {
        console.warn('backend offline en parametros:', err);
      }
      calcularTotalPonderaciones();
    }

    function prevalidarYConfirmar() {
      const invalido = [...document.querySelectorAll('.tm-param-card input[type="number"]')]
        .find(input => !input.value || !input.checkValidity());
      if (invalido) {
        showToast('Revisa el rango de los valores ingresados.', 'info');
        invalido.focus();
        return;
      }
      const sumaPesos = calcularTotalPonderaciones();
      if (sumaPesos !== 100) {
        showToast(`La ponderación debe sumar exactamente 100% (actual: ${sumaPesos}%)`, 'info');
        return;
      }

      const fPdf = document.getElementById('formatPdf').checked;
      parametrosPendientes = {
        umbral_matching: parseInt(document.getElementById('paramUmbralMatching').value, 10),
        peso_experiencia: parseInt(document.getElementById('pesoExp').value, 10) || 0,
        peso_tecnologias: parseInt(document.getElementById('pesoTec').value, 10) || 0,
        peso_formacion: parseInt(document.getElementById('pesoFor').value, 10) || 0,
        peso_competencias: parseInt(document.getElementById('pesoCom').value, 10) || 0,
        peso_idiomas: parseInt(document.getElementById('pesoIdi').value, 10) || 0,
        estrategia_matching_default: document.getElementById('paramEstrategiaDefault').value,
        analisis_semantico: document.getElementById('paramAnalisisSemantico').checked,
        formato_pdf: fPdf,
        max_file_size_mb: parseInt(document.getElementById('paramMaxFileSize').value, 10),
        ocr_parser_cv: document.getElementById('paramOcrParserCv').checked,
        limite_ofertas_empresa: parseInt(document.getElementById('paramLimiteOfertas').value, 10),
        dias_expiracion_oferta: parseInt(document.getElementById('paramDiasExpiracion').value, 10),
        session_timeout_min: parseInt(document.getElementById('paramSessionTimeout').value, 10),
        max_intentos_login: parseInt(document.getElementById('paramMaxIntentos').value, 10),
      };

      document.getElementById('motivoCambioInput').value = '';
      document.getElementById('modalConfirmarParametros').classList.add('tm-modal--open');
    }

    function cerrarModalConfirmacion() {
      document.getElementById('modalConfirmarParametros').classList.remove('tm-modal--open');
      parametrosPendientes = null;
    }

    async function confirmarYAplicarCambios() {
      const motivo = document.getElementById('motivoCambioInput').value.trim();
      if (!motivo) {
        showToast('Ingresa un motivo obligatorio para el registro de auditoría', 'info');
        document.getElementById('motivoCambioInput').focus();
        return;
      }
      if (!parametrosPendientes) return;

      try {
        const res = await ApiClient.guardarAdminParametros(parametrosPendientes, motivo);
        if (res && res.success) {
          cerrarModalConfirmacion();
          showToast(res.message, 'success');
          await cargarParametros();
        } else {
          showToast(res.message || 'No se pudieron guardar los parámetros', 'info');
        }
      } catch (err) {
        showToast('Error al conectar con el servidor', 'info');
      }
    }

    const profileDropdownBtn = document.getElementById('profileDropdownBtn');
    const profileDropdownMenu = document.getElementById('profileDropdownMenu');
    if (profileDropdownBtn && profileDropdownMenu) {
      profileDropdownBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        profileDropdownMenu.classList.toggle('is-active');
        profileDropdownMenu.classList.toggle('tm-dropdown__menu--open');
      });
      document.addEventListener('click', (e) => {
        if (!profileDropdownBtn.contains(e.target)) {
          profileDropdownMenu.classList.remove('is-active');
          profileDropdownMenu.classList.remove('tm-dropdown__menu--open');
        }
      });
    }

    const sidebarToggle = document.getElementById('sidebarToggle');
    const dashboardLayout = document.querySelector('.tm-dashboard-layout');
    if (sidebarToggle && dashboardLayout) {
      sidebarToggle.addEventListener('click', () => {
        dashboardLayout.classList.toggle('tm-sidebar-collapsed');
      });
    }


    function showToast(message, type = 'success') {
      const toast = document.getElementById('tmToast');
      const toastMsg = document.getElementById('toastMessage');
      const toastIcon = document.getElementById('toastIcon');
      if (toast && toastMsg) {
        toastMsg.textContent = message;
        toastIcon.innerHTML = type === 'info'
          ? '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
          : '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
        toast.style.transform = 'translateY(0)';
        toast.style.opacity = '1';
        setTimeout(() => {
          toast.style.transform = 'translateY(100px)';
          toast.style.opacity = '0';
        }, 3600);
      }
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        cerrarModalConfirmacion();
      }
    });

    document.addEventListener('DOMContentLoaded', () => {
      cargarParametros();
    });
  </script>
</body>
</html>
