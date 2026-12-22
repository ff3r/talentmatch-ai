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
  <title>Evaluación Comparativa IA | TalentMatch AI</title>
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
    .tm-eval-toolbar {
      display: flex;
      flex-wrap: wrap;
      gap: var(--space-3);
      align-items: flex-end;
      justify-content: space-between;
      margin-bottom: var(--space-5);
    }

    .tm-eval-controls {
      display: flex;
      flex-wrap: wrap;
      gap: var(--space-3);
      align-items: flex-end;
    }

    .tm-eval-score {
      font-weight: 800;
      font-size: 0.95rem;
      color: var(--color-neutral-900);
    }

    .tm-eval-meta {
      font-size: 11px;
      color: var(--color-neutral-500);
      margin-top: 2px;
    }

    .tm-eval-trace-box {
      background: var(--color-neutral-50);
      border: 1px solid var(--color-neutral-200);
      border-radius: var(--radius-md);
      padding: var(--space-4);
      font-size: var(--text-body-sm);
      color: var(--color-neutral-800);
      white-space: pre-wrap;
      line-height: 1.5;
      max-height: 280px;
      overflow-y: auto;
    }

    .tm-eval-trace-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
      gap: var(--space-3);
      margin-bottom: var(--space-4);
    }

    .tm-eval-trace-stat {
      background: var(--color-neutral-50);
      border: 1px solid var(--color-neutral-200);
      border-radius: var(--radius-md);
      padding: var(--space-3);
    }

    .tm-eval-trace-stat span {
      display: block;
      font-size: 11px;
      font-weight: 700;
      color: var(--color-neutral-500);
      text-transform: uppercase;
    }

    .tm-eval-trace-stat strong {
      font-size: 0.95rem;
      color: var(--color-neutral-900);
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
        <a href="{{ url('/admin/parametros') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="3"/>
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
          </svg>
          <span class="tm-sidebar__label">Parámetros</span>
        </a>
        <a href="{{ url('/admin/evaluacion-ia') }}" class="tm-sidebar__item tm-sidebar__item--active">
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
        <h1 class="tm-navbar__title">Evaluación Comparativa IA</h1>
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
              <a href="{{ url('/admin/dashboard') }}" class="tm-dropdown__item">Panel Principal</a>
              <a href="{{ url('/admin/usuarios') }}" class="tm-dropdown__item">Empresas y Cuentas</a>
              <a href="{{ url('/admin/catalogos') }}" class="tm-dropdown__item">Catálogos del Sistema</a>
              <a href="{{ url('/admin/parametros') }}" class="tm-dropdown__item">Parámetros del Sistema</a>
            </div>
            <div style="padding: var(--space-2); border-top: 1px solid var(--color-neutral-200);">
              <button type="button" data-logout class="tm-dropdown__item tm-dropdown__item--danger">Cerrar Sesión</button>
            </div>
          </div>
        </div>
      </div>
    </header>

    <main class="tm-main tm-page-content">
      <div class="tm-admin-dashboard" style="max-width: 1300px; margin: 0 auto;">

        <div class="tm-admin-hero">
          <div>
            <h2 class="tm-admin-hero__title" id="expTitulo">Evaluación Comparativa de Matching IA</h2>
            <p class="tm-admin-hero__subtitle" id="expSubtitulo" style="max-width: 820px;">
              Comparación reproducible entre Línea Base (palabras clave), Embeddings Semánticos y Motor Híbrido + LLM (Gemini) sobre 24 CVs PDF estilo Harvard/ATS.
            </p>
          </div>
          <div style="display: flex; gap: var(--space-2); flex-wrap: wrap;">
            <a id="btnExportResumen" class="tm-btn tm-btn--secondary tm-btn--sm" href="#" download>CSV Métricas</a>
            <a id="btnExportDetalle" class="tm-btn tm-btn--secondary tm-btn--sm" href="#" download>CSV Detalle</a>
            <a id="btnExportJson" class="tm-btn tm-btn--secondary tm-btn--sm" href="#" download>Reporte JSON</a>
          </div>
        </div>

        <section class="tm-kpi-grid">
          <div class="tm-kpi-card">
            <div>
              <div class="tm-kpi-card__header">
                <div class="tm-kpi-card__icon tm-kpi-card__icon--primary">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                </div>
                <span class="tm-badge tm-badge--primary" id="kpiExpCodigo" style="font-weight: 700;">EVAL-IA-01</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiTotalCasos">—</p>
              <p class="tm-kpi-card__label">Casos PDF Evaluados</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span id="kpiEstadoExp">Cargando experimento...</span>
            </div>
          </div>

          <div class="tm-kpi-card">
            <div>
              <div class="tm-kpi-card__header">
                <div class="tm-kpi-card__icon tm-kpi-card__icon--success">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                </div>
                <span class="tm-badge tm-badge--success" style="font-weight: 700;">Ranking</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiMejorNdcg">—</p>
              <p class="tm-kpi-card__label">Mejor NDCG@5</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span id="kpiMejorNdcgEnfoque">—</span>
            </div>
          </div>

          <div class="tm-kpi-card">
            <div>
              <div class="tm-kpi-card__header">
                <div class="tm-kpi-card__icon tm-kpi-card__icon--info">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <span class="tm-badge tm-badge--info" style="font-weight: 700;">Clasificación</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiMejorF1">—</p>
              <p class="tm-kpi-card__label">Mejor F1-Score</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span id="kpiMejorF1Enfoque">—</span>
            </div>
          </div>

          <div class="tm-kpi-card">
            <div>
              <div class="tm-kpi-card__header">
                <div class="tm-kpi-card__icon tm-kpi-card__icon--warning">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <span class="tm-badge tm-badge--warning" style="font-weight: 700;">Confiabilidad</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiFallbackGlobal">—</p>
              <p class="tm-kpi-card__label">Tasa de Fallback IA</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span id="kpiTokensGlobales">Tokens totales: —</span>
            </div>
          </div>
        </section>

        <section class="tm-feed-card" style="margin-bottom: var(--space-6);">
          <div class="tm-eval-toolbar">
            <div>
              <h3 class="tm-chart-card__title">Tabla Comparativa de Estrategias</h3>
              <p class="tm-chart-card__subtitle" id="rubricaTexto">Corte de relevancia: relevancia_esperada ≥ 2 y umbral_matching vigente.</p>
            </div>

            <div class="tm-eval-controls">
              <div class="tm-form__group" style="margin: 0; min-width: 240px;">
                <label class="tm-form__label" for="filtroOfertaMetricas">Ámbito de métricas</label>
                <select id="filtroOfertaMetricas" class="tm-form__input" onchange="renderizarMetricas(); renderizarCasos();">
                  <option value="global">Global (todas las ofertas)</option>
                </select>
              </div>
              <div class="tm-form__group" style="margin: 0; min-width: 200px;">
                <label class="tm-form__label" for="demoEnfoqueSelect">Estrategia para demo</label>
                <select id="demoEnfoqueSelect" class="tm-form__input">
                  <option value="all">Las 3 estrategias</option>
                  <option value="baseline_keywords">Solo Línea Base</option>
                  <option value="semantic_embeddings">Solo Embeddings</option>
                  <option value="hybrid_llm">Solo Híbrido + LLM</option>
                </select>
              </div>
              <button type="button" id="btnEjecutarDemo" class="tm-btn tm-btn--primary" onclick="ejecutarDemostracion()">
                Ejecutar demo en vivo
              </button>
            </div>
          </div>

          <div style="overflow-x: auto;">
            <table class="tm-table">
              <thead>
                <tr>
                  <th>Estrategia</th>
                  <th>P@3</th>
                  <th>P@5</th>
                  <th>Recall@5</th>
                  <th>NDCG@5</th>
                  <th>MRR</th>
                  <th>Accuracy</th>
                  <th>F1-Score</th>
                  <th>Latencia Media</th>
                  <th>Latencia P95</th>
                  <th>Tokens</th>
                  <th>Costo USD</th>
                  <th>Fallback</th>
                </tr>
              </thead>
              <tbody id="metricasTableBody">
                <tr>
                  <td colspan="13" style="text-align: center; padding: 28px; color: var(--color-neutral-500);">Cargando métricas comparativas desde MySQL...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <section class="tm-feed-card">
          <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: var(--space-3); margin-bottom: var(--space-4);">
            <div>
              <h3 class="tm-chart-card__title">Desglose por Oferta y Caso PDF</h3>
              <p class="tm-chart-card__subtitle">Compara los puntajes obtenidos por cada enfoque e inspecciona la traza técnica IA de cada candidato.</p>
            </div>
            <select id="filtroEscenario" class="tm-form__input" style="min-width: 240px; width: auto;" onchange="renderizarCasos()">
              <option value="">Todos los escenarios</option>
              <option value="match_ideal">match_ideal</option>
              <option value="sinonimo_semantico">sinonimo_semantico</option>
              <option value="keyword_stuffing">keyword_stuffing</option>
              <option value="faltante_obligatorio">faltante_obligatorio</option>
              <option value="perfil_no_afin">perfil_no_afin</option>
            </select>
          </div>

          <div style="overflow-x: auto;">
            <table class="tm-table">
              <thead>
                <tr>
                  <th>Caso / Candidato</th>
                  <th>Oferta</th>
                  <th>Escenario</th>
                  <th>Rel.</th>
                  <th>Línea Base</th>
                  <th>Embeddings</th>
                  <th>Híbrido LLM</th>
                  <th style="text-align: right;">Trazas IA</th>
                </tr>
              </thead>
              <tbody id="casosTableBody">
                <tr>
                  <td colspan="8" style="text-align: center; padding: 28px; color: var(--color-neutral-500);">Cargando casos experimentales...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

      </div>
    </main>

  </div>

  <div class="tm-modal" id="modalTrazaCaso" role="dialog" aria-modal="true">
    <div class="tm-modal__overlay" onclick="cerrarModalTraza()"></div>
    <div class="tm-modal__dialog" style="max-width: 720px;">
      <div class="tm-modal__header">
        <div>
          <h3 class="tm-modal__title" id="modalTrazaTitulo">Trazas Técnicas IA</h3>
          <p style="font-size: var(--text-caption); color: var(--color-neutral-500); margin: 2px 0 0;" id="modalTrazaSub">—</p>
        </div>
        <button class="tm-modal__close" onclick="cerrarModalTraza()" aria-label="Cerrar modal">&times;</button>
      </div>
      <div class="tm-modal__body" id="modalTrazaBody"></div>
      <div class="tm-modal__footer">
        <button type="button" class="tm-btn tm-btn--primary" onclick="cerrarModalTraza()">Cerrar</button>
      </div>
    </div>
  </div>

  <div id="tmToast" style="position: fixed; bottom: 24px; right: 24px; background: var(--color-neutral-900); color: var(--color-white); padding: 12px 20px; border-radius: var(--radius-md); box-shadow: var(--shadow-lg); font-size: var(--text-body-sm); display: flex; align-items: center; gap: 10px; z-index: 1000; transform: translateY(100px); opacity: 0; transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
    <span id="toastMessage">Acción completada</span>
  </div>

  <script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const dashboardLayout = document.querySelector('.tm-dashboard-layout');
    if (sidebarToggle && dashboardLayout) {
      sidebarToggle.addEventListener('click', () => {
        dashboardLayout.classList.toggle('tm-sidebar-collapsed');
      });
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

    function showToast(message) {
      const toast = document.getElementById('tmToast');
      const toastMsg = document.getElementById('toastMessage');
      if (!toast || !toastMsg) return;
      toastMsg.textContent = message;
      toast.style.transform = 'translateY(0)';
      toast.style.opacity = '1';
      setTimeout(() => {
        toast.style.transform = 'translateY(100px)';
        toast.style.opacity = '0';
      }, 3600);
    }

    const etiquetasEnfoque = {
      baseline_keywords: 'Línea Base (Palabras Clave)',
      semantic_embeddings: 'Embeddings Semánticos (Gemini)',
      hybrid_llm: 'Híbrido + LLM (Gemini)'
    };

    let experimentoActual = null;
    let detalleActual = null;

    function fmtPct(v) {
      return `${(Number(v || 0) * 100).toFixed(1)}%`;
    }

    function badgeEscenario(esc) {
      if (esc === 'match_ideal') return 'tm-badge--success';
      if (esc === 'sinonimo_semantico') return 'tm-badge--primary';
      if (esc === 'keyword_stuffing') return 'tm-badge--warning';
      return 'tm-badge--error';
    }

    function renderScoreCell(run) {
      if (!run) {
        return '<span style="color: var(--color-neutral-400);">Sin corrida</span>';
      }
      const estadoCls = run.estado === 'fallback' ? 'color:#C62828;' : '';
      return `
        <div class="tm-eval-score">${Number(run.puntaje_obtenido).toFixed(1)}%</div>
        <div class="tm-eval-meta" style="${estadoCls}">${escapeHtml(run.clasificacion)} · ${run.latencia_ms}ms${run.estado === 'fallback' ? ' · fallback' : ''}</div>
      `;
    }

    async function cargarExperimento() {
      try {
        const listRes = await ApiClient.getAdminExperimentos();
        if (!listRes || !listRes.success || !Array.isArray(listRes.data) || listRes.data.length === 0) {
          document.getElementById('metricasTableBody').innerHTML = '<tr><td colspan="13" style="text-align:center; padding:28px;">No hay experimentos sembrados. Ejecuta ExperimentalDatasetSeeder.</td></tr>';
          document.getElementById('casosTableBody').innerHTML = '<tr><td colspan="8" style="text-align:center; padding:28px;">Sin casos registrados.</td></tr>';
          return;
        }

        experimentoActual = listRes.data.find(e => e.codigo === 'EVAL-IA-01') || listRes.data[0];
        const detRes = await ApiClient.getAdminExperimento(experimentoActual.id_experimento);
        if (!detRes || !detRes.success || !detRes.data) return;

        detalleActual = detRes.data;
        const exp = detalleActual.experimento;

        document.getElementById('expTitulo').textContent = exp.nombre;
        document.getElementById('expSubtitulo').textContent = exp.descripcion;
        document.getElementById('kpiExpCodigo').textContent = exp.codigo;
        document.getElementById('kpiTotalCasos').textContent = String(detalleActual.casos.length);
        document.getElementById('kpiEstadoExp').textContent = `Estado: ${exp.estado}` + (exp.fecha_fin ? ` (${exp.fecha_fin} UTC)` : '');
        document.getElementById('rubricaTexto').textContent = exp.criterios_etiquetado;

        document.getElementById('btnExportResumen').href = ApiClient.exportarAdminExperimentoUrl(exp.id_experimento, 'resumen_csv');
        document.getElementById('btnExportDetalle').href = ApiClient.exportarAdminExperimentoUrl(exp.id_experimento, 'detalle_csv');
        document.getElementById('btnExportJson').href = ApiClient.exportarAdminExperimentoUrl(exp.id_experimento, 'json');

        const sel = document.getElementById('filtroOfertaMetricas');
        const valorPrevio = sel.value || 'global';
        sel.innerHTML = '<option value="global">Global (todas las ofertas)</option>' + detalleActual.ofertas.map(o =>
          `<option value="${o.id_oferta_laboral}">${escapeHtml(o.titulo_puesto)} (${o.total_casos} casos)</option>`
        ).join('');
        if ([...sel.options].some(opt => opt.value === valorPrevio)) {
          sel.value = valorPrevio;
        }

        actualizarKpisGlobales(detalleActual.metricas_globales || []);
        renderizarMetricas();
        renderizarCasos();
      } catch (err) {
        console.warn('error cargando evaluacion ia:', err);
        showToast('No se pudieron cargar las métricas de evaluación IA');
      }
    }

    function actualizarKpisGlobales(globales) {
      if (!globales.length) {
        document.getElementById('kpiMejorNdcg').textContent = '—';
        document.getElementById('kpiMejorF1').textContent = '—';
        document.getElementById('kpiFallbackGlobal').textContent = '—';
        return;
      }

      const bestNdcg = [...globales].sort((a, b) => b.ndcg_at_5 - a.ndcg_at_5)[0];
      const bestF1 = [...globales].sort((a, b) => b.f1_score - a.f1_score)[0];
      const iaRows = globales.filter(g => g.enfoque !== 'baseline_keywords');
      const avgFallback = iaRows.length
        ? iaRows.reduce((acc, r) => acc + Number(r.tasa_fallback || 0), 0) / iaRows.length
        : 0;
      const totalTokens = globales.reduce((acc, r) => acc + Number(r.tokens_totales || 0), 0);

      document.getElementById('kpiMejorNdcg').textContent = Number(bestNdcg.ndcg_at_5).toFixed(4);
      document.getElementById('kpiMejorNdcgEnfoque').textContent = etiquetasEnfoque[bestNdcg.enfoque] || bestNdcg.enfoque;

      document.getElementById('kpiMejorF1').textContent = Number(bestF1.f1_score).toFixed(4);
      document.getElementById('kpiMejorF1Enfoque').textContent = etiquetasEnfoque[bestF1.enfoque] || bestF1.enfoque;

      document.getElementById('kpiFallbackGlobal').textContent = fmtPct(avgFallback);
      document.getElementById('kpiTokensGlobales').textContent = `Tokens acumulados: ${totalTokens.toLocaleString('es-PE')}`;
    }

    function renderizarMetricas() {
      if (!detalleActual) return;
      const ambito = document.getElementById('filtroOfertaMetricas').value;
      const filas = ambito === 'global'
        ? (detalleActual.metricas_globales || [])
        : ((detalleActual.metricas_por_oferta || {})[ambito] || []);

      const tbody = document.getElementById('metricasTableBody');
      if (!filas.length) {
        tbody.innerHTML = '<tr><td colspan="13" style="text-align:center; padding:28px; color:var(--color-neutral-500);">Sin métricas calculadas aún. Ejecuta una corrida de evaluación.</td></tr>';
        return;
      }

      tbody.innerHTML = filas.map(m => `
        <tr>
          <td>
            <strong>${escapeHtml(etiquetasEnfoque[m.enfoque] || m.enfoque)}</strong>
            <div class="tm-eval-meta">${m.total_casos} casos · ${m.total_relevantes} relevantes</div>
          </td>
          <td><strong>${Number(m.precision_at_3).toFixed(4)}</strong></td>
          <td>${Number(m.precision_at_5).toFixed(4)}</td>
          <td>${Number(m.recall_at_5).toFixed(4)}</td>
          <td><span class="tm-badge tm-badge--primary" style="font-weight:700;">${Number(m.ndcg_at_5).toFixed(4)}</span></td>
          <td>${Number(m.mrr).toFixed(4)}</td>
          <td>${fmtPct(m.accuracy_binaria)}</td>
          <td><strong>${Number(m.f1_score).toFixed(4)}</strong></td>
          <td>${Number(m.latencia_media_ms).toFixed(1)} ms</td>
          <td>${Number(m.latencia_p95_ms).toFixed(1)} ms</td>
          <td>${Number(m.tokens_totales).toLocaleString('es-PE')}</td>
          <td>$${Number(m.costo_total_usd).toFixed(6)}</td>
          <td><span class="tm-badge ${Number(m.tasa_fallback) > 0 ? 'tm-badge--warning' : 'tm-badge--success'}">${fmtPct(m.tasa_fallback)}</span></td>
        </tr>
      `).join('');
    }

    function renderizarCasos() {
      if (!detalleActual) return;
      const ambito = document.getElementById('filtroOfertaMetricas').value;
      const esc = document.getElementById('filtroEscenario').value;

      const filtrados = (detalleActual.casos || []).filter(c => {
        const matchOferta = ambito === 'global' || String(c.id_oferta_laboral) === String(ambito);
        const matchEsc = !esc || c.etiqueta_escenario === esc;
        return matchOferta && matchEsc;
      });

      const tbody = document.getElementById('casosTableBody');
      if (!filtrados.length) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:28px; color:var(--color-neutral-500);">No hay casos para el filtro seleccionado.</td></tr>';
        return;
      }

      tbody.innerHTML = filtrados.map(c => `
        <tr>
          <td>
            <strong style="color: var(--color-neutral-900);">${escapeHtml(c.codigo_caso)} · ${escapeHtml(c.candidato)}</strong>
            <div class="tm-eval-meta">${escapeHtml(c.archivo_pdf || 'sin PDF')} (${escapeHtml(c.estado_extraccion || '—')})</div>
          </td>
          <td style="font-size: 0.88rem;">${escapeHtml(c.oferta)}</td>
          <td><span class="tm-badge ${badgeEscenario(c.etiqueta_escenario)}" style="font-size:11px; font-weight:700;">${escapeHtml(c.etiqueta_escenario)}</span></td>
          <td><strong>${c.relevancia_esperada}/3</strong></td>
          <td>${renderScoreCell(c.ejecuciones?.baseline_keywords)}</td>
          <td>${renderScoreCell(c.ejecuciones?.semantic_embeddings)}</td>
          <td>${renderScoreCell(c.ejecuciones?.hybrid_llm)}</td>
          <td style="text-align: right;">
            <button type="button" class="tm-btn tm-btn--secondary tm-btn--sm" onclick="verTrazaCaso(${c.id_dataset_caso})">Ver traza IA</button>
          </td>
        </tr>
      `).join('');
    }

    function verTrazaCaso(idCaso) {
      if (!detalleActual) return;
      const caso = detalleActual.casos.find(c => Number(c.id_dataset_caso) === Number(idCaso));
      if (!caso) return;

      document.getElementById('modalTrazaTitulo').textContent = `${caso.codigo_caso} · ${caso.candidato}`;
      document.getElementById('modalTrazaSub').textContent = `${caso.oferta} | Escenario: ${caso.etiqueta_escenario} | Relevancia esperada: ${caso.relevancia_esperada}/3`;

      const orden = ['baseline_keywords', 'semantic_embeddings', 'hybrid_llm'];
      const bloques = orden.map(enf => {
        const run = caso.ejecuciones?.[enf];
        if (!run) {
          return `<div style="margin-bottom:var(--space-4);"><strong>${escapeHtml(etiquetasEnfoque[enf])}</strong>: sin ejecución registrada.</div>`;
        }
        const faltantes = (run.obligatorios_faltantes || []).length
          ? `<div style="margin-bottom:8px; color:#B45309; font-size:0.88rem;"><strong>Obligatorios faltantes:</strong> ${escapeHtml(run.obligatorios_faltantes.join(', '))}</div>`
          : '';
        return `
          <div style="margin-bottom: var(--space-5); padding-bottom: var(--space-4); border-bottom: 1px solid var(--color-neutral-200);">
            <h4 style="margin: 0 0 var(--space-3) 0; color: var(--color-primary-700);">${escapeHtml(etiquetasEnfoque[enf])}</h4>
            <div class="tm-eval-trace-grid">
              <div class="tm-eval-trace-stat"><span>Puntaje / Clase</span><strong>${Number(run.puntaje_obtenido).toFixed(2)}% (${escapeHtml(run.clasificacion)})</strong></div>
              <div class="tm-eval-trace-stat"><span>Modelo</span><strong>${escapeHtml(run.modelo)}</strong></div>
              <div class="tm-eval-trace-stat"><span>Latencia / Estado</span><strong>${run.latencia_ms} ms · ${escapeHtml(run.estado)}</strong></div>
              <div class="tm-eval-trace-stat"><span>Tokens / Costo</span><strong>${run.tokens_entrada}/${run.tokens_salida} · $${Number(run.costo_estimado_usd).toFixed(6)}</strong></div>
            </div>
            ${faltantes}
            <div class="tm-eval-trace-box">${escapeHtml(run.justificacion || 'Sin justificación')}</div>
          </div>
        `;
      }).join('');

      document.getElementById('modalTrazaBody').innerHTML = `
        <div style="background:#F8FAFC; border:1px solid var(--color-neutral-200); border-radius:var(--radius-md); padding:var(--space-3); margin-bottom:var(--space-4); font-size:0.9rem;">
          <strong>Rúbrica experta:</strong> ${escapeHtml(caso.justificacion_experta)}
        </div>
        ${bloques}
      `;
      document.getElementById('modalTrazaCaso').classList.add('tm-modal--open');
    }

    function cerrarModalTraza() {
      document.getElementById('modalTrazaCaso').classList.remove('tm-modal--open');
    }

    async function ejecutarDemostracion() {
      if (!experimentoActual || !detalleActual) return;
      const btn = document.getElementById('btnEjecutarDemo');
      const ambito = document.getElementById('filtroOfertaMetricas').value;
      const estrategia = document.getElementById('demoEnfoqueSelect').value;

      const ofertaId = ambito === 'global'
        ? (detalleActual.ofertas[0]?.id_oferta_laboral || null)
        : Number(ambito);

      const enfoques = estrategia === 'all'
        ? ['baseline_keywords', 'semantic_embeddings', 'hybrid_llm']
        : [estrategia];

      btn.disabled = true;
      const textoOriginal = btn.textContent;
      btn.textContent = 'Evaluando en vivo...';

      try {
        const res = await ApiClient.ejecutarAdminExperimento(experimentoActual.id_experimento, {
          id_oferta_laboral: ofertaId,
          enfoques,
          delay_ms: 4500,
          resume: false
        });
        if (res && res.success) {
          showToast(`Demo completada: ${res.data.ejecutadas} corridas (fallbacks: ${res.data.fallbacks})`);
          await cargarExperimento();
        } else {
          showToast(res?.message || 'No se pudo completar la evaluación');
        }
      } catch (err) {
        showToast('Error al ejecutar la demostración IA');
      } finally {
        btn.disabled = false;
        btn.textContent = textoOriginal;
      }
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') cerrarModalTraza();
    });

    document.addEventListener('DOMContentLoaded', () => {
      cargarExperimento();
    });
  </script>
</body>
</html>
