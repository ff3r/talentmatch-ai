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
  <title>Mis Aplicaciones | TalentMatch AI</title>
  <!-- Fuentes Google -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Nunito:wght@400;500;600;700&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- Estilos Core -->
  <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
  <link rel="stylesheet" href="{{ asset('css/reset.css') }}">
  <link rel="stylesheet" href="{{ asset('css/animations.css') }}">
  <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
  <link rel="stylesheet" href="{{ asset('css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
  <link rel="stylesheet" href="{{ asset('css/pages/postulante.css') }}">
</head>
<body class="tm-postulante-page">
  <div class="tm-dashboard-layout">
    <!-- SIDEBAR -->
    <aside class="tm-sidebar" id="tmSidebar">
      <div class="tm-sidebar__header">
        <a href="{{ url('/postulante/dashboard') }}">
          <img src="{{ asset('assets/images/logo-black.png') }}" alt="TalentMatch AI" class="tm-sidebar__logo">
        </a>
      </div>
      <nav class="tm-sidebar__nav">
        <a href="{{ url('/postulante/dashboard') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="3" width="7" height="7"></rect>
            <rect x="14" y="3" width="7" height="7"></rect>
            <rect x="14" y="14" width="7" height="7"></rect>
            <rect x="3" y="14" width="7" height="7"></rect>
          </svg>
          <span class="tm-sidebar__label">Mi Panel</span>
        </a>
        <a href="{{ url('/postulante/perfil') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
          </svg>
          <span class="tm-sidebar__label">Mi Perfil</span>
        </a>
        <a href="{{ url('/postulante/ofertas-disponibles') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"></circle>
            <path d="m21 21-4.35-4.35"></path>
          </svg>
          <span class="tm-sidebar__label">Ofertas Disponibles</span>
        </a>
        <a href="{{ url('/postulante/aplicaciones') }}" class="tm-sidebar__item tm-sidebar__item--active">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
            <polyline points="10 9 9 9 8 9"></polyline>
          </svg>
          <span class="tm-sidebar__label">Mis Aplicaciones</span>
        </a>
      </nav>
    </aside>

    <!-- NAVBAR -->
    <header class="tm-navbar">
      <div class="tm-navbar__left">
        <button class="tm-navbar__toggle" id="sidebarToggle" aria-label="Toggle sidebar">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
          </svg>
        </button>
        <h1 class="tm-navbar__title">Mis Aplicaciones</h1>
      </div>

      <div class="tm-navbar__right">
        <div class="tm-dropdown">
          <button class="tm-dropdown__toggle" id="profileDropdownBtn">
            <span class="tm-avatar tm-avatar--sm"></span>
            <span class="tm-navbar__username"></span>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--color-neutral-500)">
              <polyline points="6 9 12 15 18 9"></polyline>
            </svg>
          </button>
          
          <div class="tm-dropdown__menu" id="profileDropdownMenu">
            <div style="padding: var(--space-4); border-bottom: 1px solid var(--color-neutral-200);">
              <p style="font-weight: var(--font-weight-bold); color: var(--color-neutral-900);"></p>
              <p style="font-size: var(--text-body-sm); color: var(--color-neutral-600);" data-session-email></p>
              <span class="tm-badge tm-badge--info" style="margin-top: var(--space-2); display: inline-block;">Postulante</span>
            </div>
            <div style="padding: var(--space-2);">
              <a href="{{ url('/postulante/perfil') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                Mi Perfil
              </a>
              <a href="{{ url('/postulante/ofertas-disponibles') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.35-4.35"></path></svg>
                Buscar Vacantes
              </a>
            </div>
            <div style="padding: var(--space-2); border-top: 1px solid var(--color-neutral-200);">
              <button type="button" data-logout class="tm-dropdown__item tm-dropdown__item--danger">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                Cerrar Sesión
              </button>
            </div>
          </div>
        </div>
      </div>
    </header>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="tm-main tm-page-content">
      <p id="postulanteAviso" class="tm-text-body" role="status" hidden></p>
      <div class="tm-postulante-dashboard" style="max-width: 1300px; margin: 0 auto;">

        <!-- Header de Sección -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: var(--space-4); margin-bottom: var(--space-6);">
          <div>
            <h1 class="tm-text-h1" style="margin-bottom: var(--space-1);">Seguimiento de Mis Aplicaciones</h1>
            <p style="color: var(--color-neutral-600); font-size: var(--text-body);">Consulta en tiempo real el avance de tus postulaciones en el embudo de contratación de cada empresa.</p>
          </div>
          <a href="{{ url('/postulante/ofertas-disponibles') }}" class="tm-btn tm-btn--primary">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            Explorar Nuevas Ofertas
          </a>
        </div>

        <!-- Tarjetas de Métricas de Postulación -->
        <section class="tm-postulante-dashboard__metrics" style="margin-bottom: var(--space-6);">
          <div class="tm-metric-card" onclick="filtrarPorMetrica('todas')" style="cursor: pointer;" title="Ver todas">
            <div class="tm-metric-card__icon" style="background-color: var(--color-primary-50); color: var(--color-primary-700);">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </div>
            <div class="tm-metric-card__content">
              <p class="tm-metric-card__value">—</p>
              <p class="tm-metric-card__label">Total Postulaciones</p>
            </div>
          </div>

          <div class="tm-metric-card" onclick="filtrarPorMetrica('revision')" style="cursor: pointer;" title="Filtrar en revisión">
            <div class="tm-metric-card__icon" style="background-color: #FFF3E0; color: #E65100;">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
            <div class="tm-metric-card__content">
              <p class="tm-metric-card__value">—</p>
              <p class="tm-metric-card__label">En Revisión Inicial</p>
            </div>
          </div>

          <div class="tm-metric-card" onclick="filtrarPorMetrica('preseleccionado')" style="cursor: pointer;" title="Filtrar preseleccionados">
            <div class="tm-metric-card__icon" style="background-color: #E3F2FD; color: #0D47A1;">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <div class="tm-metric-card__content">
              <p class="tm-metric-card__value">—</p>
              <p class="tm-metric-card__label">Preseleccionado</p>
            </div>
          </div>

          <div class="tm-metric-card" onclick="filtrarPorMetrica('entrevista')" style="cursor: pointer;" title="Filtrar con entrevista">
            <div class="tm-metric-card__icon" style="background-color: #E8F5E9; color: #1B5E20;">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </div>
            <div class="tm-metric-card__content">
              <p class="tm-metric-card__value">—</p>
              <p class="tm-metric-card__label">Entrevista Agendada</p>
            </div>
          </div>
        </section>

        <!-- Barra de Búsqueda y Filtro de Estado -->
        <div class="tm-filter-card" style="padding: var(--space-4) var(--space-5);">
          <div style="display: flex; gap: var(--space-4); align-items: center; justify-content: space-between; flex-wrap: wrap;">
            <div style="display: flex; gap: var(--space-3); flex: 1; min-width: 280px; align-items: center;">
              <div class="tm-search-wrapper" style="flex: 1;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" id="inputBuscarApp" class="tm-form__input" placeholder="Buscar por puesto o empresa...">
              </div>
              <select id="selectEstadoApp" class="tm-form__input" style="width: 200px;"><option value="">Todos los estados</option></select>
            </div>

            <div style="display: flex; align-items: center; gap: var(--space-2);">
              <span style="font-size: var(--text-body-sm); color: var(--color-neutral-600);" id="appCountText"></span>
            </div>
          </div>
        </div>

        <!-- Tabla de Aplicaciones -->
        <div class="tm-app-table-card">
          <div class="tm-app-table-wrapper">
            <table class="tm-app-table" id="tablaAplicaciones">
              <thead>
                <tr>
                  <th>Puesto y Empresa</th>
                  <th>Fecha</th>
                  <th>Afinidad</th>
                  <th>Salario Pretendido</th>
                  <th>Estado del Proceso</th>
                  <th style="text-align: right;">Acciones</th>
                </tr>
              </thead>
              <tbody id="appsRows"></tbody>
            </table>
          </div>
        </div>

      </div>
    </main>
  </div>

  <!-- modal de pipeline y detalle de postulacion -->
  <div class="tm-modal-overlay" id="modalPipeline" role="dialog" aria-modal="true" aria-hidden="true" onclick="if (event.target === this) cerrarPipelineModal()">
    <div class="tm-modal" style="max-width: 640px;">
      <div class="tm-modal__header">
        <div>
          <h2 class="tm-modal__title" id="pipelineJobTitle"></h2>
          <p style="font-size: var(--text-body-sm); color: var(--color-neutral-600);" id="pipelineCompany"></p>
        </div>
        <button class="tm-modal__close" onclick="cerrarPipelineModal()" aria-label="Cerrar modal">&times;</button>
      </div>

      <div class="tm-modal__body">
        <!-- Indicador de Afinidad -->
        <div style="display: flex; justify-content: space-between; align-items: center; background: var(--color-neutral-50); border: 1px solid var(--color-neutral-200); border-radius: var(--radius-md); padding: var(--space-4); margin-bottom: var(--space-6);">
          <div>
            <span style="font-size: var(--text-caption); text-transform: uppercase; color: var(--color-neutral-500); font-weight: 700;">Puntaje de Idoneidad</span>
            <p style="margin: 2px 0 0; font-size: var(--text-body-sm); color: var(--color-neutral-700);">Calculado con base en habilidades y trayectoria</p>
          </div>
          <span class="tm-badge tm-badge--success" id="pipelineMatchBadge" style="font-size: 0.9rem; font-weight: 800; padding: 6px 12px;"></span>
        </div>

        <!-- Stepper Visual del Pipeline -->
        <h3 style="font-size: var(--text-body-sm); font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-neutral-600); margin-bottom: var(--space-4);">
          Estado de la Selección:
        </h3>

        <div class="tm-pipeline-stepper" id="pipelineStepper">
          <div class="tm-pipeline-step" id="step1">
            <div class="tm-pipeline-step__circle">
              <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <span class="tm-pipeline-step__label">Postulado</span>
          </div>

          <div class="tm-pipeline-step" id="step2">
            <div class="tm-pipeline-step__circle">
              <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <span class="tm-pipeline-step__label">En revisión</span>
          </div>

          <div class="tm-pipeline-step" id="step3">
            <div class="tm-pipeline-step__circle">3</div>
            <span class="tm-pipeline-step__label">Preselección</span>
          </div>

          <div class="tm-pipeline-step" id="step4">
            <div class="tm-pipeline-step__circle">4</div>
            <span class="tm-pipeline-step__label">Entrevista</span>
          </div>

          <div class="tm-pipeline-step" id="step5">
            <div class="tm-pipeline-step__circle">5</div>
            <span class="tm-pipeline-step__label">Decisión</span>
          </div>
        </div>

        <!-- Tarjeta de Notas / Última Actualización -->
        <div style="background: #FAFAFC; border: 1px solid var(--color-neutral-200); border-radius: var(--radius-md); padding: var(--space-4); margin-bottom: var(--space-4);">
          <div style="display: flex; align-items: center; gap: var(--space-2); margin-bottom: var(--space-2);">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--color-primary-700);"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <strong style="font-size: var(--text-body-sm); color: var(--color-neutral-900);">Historial, entrevistas y mensajes</strong>
          </div>
          <div style="margin: 0; font-size: var(--text-body-sm); color: var(--color-neutral-700); line-height: 1.5;" id="pipelineNotes"></div>
        </div>

        <!-- Archivo CV adjunto -->
        <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--color-neutral-200); padding-top: var(--space-4); margin-top: var(--space-4);">
          <div style="display: flex; align-items: center; gap: var(--space-3);">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--color-neutral-500);"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            <span style="font-size: var(--text-body-sm); color: var(--color-neutral-700); font-weight: 500;" id="pipelineCvNombre"></span>
          </div>
          <a id="pipelineCvLink" class="tm-btn tm-btn--secondary tm-btn--sm" hidden>Ver CV Enviado</a>
        </div>
      </div>

      <div class="tm-modal__footer">
        <button class="tm-btn tm-btn--secondary" onclick="cerrarPipelineModal()">Cerrar</button>
        <button class="tm-btn tm-btn--danger" onclick="confirmarRetirarPostulacion()">Retirar Postulación</button>
      </div>
    </div>
  </div>

  <!-- TOAST NOTIFICACIONES -->
  <div id="tmToast" style="position: fixed; bottom: 24px; right: 24px; background: var(--color-neutral-900); color: var(--color-white); padding: 12px 20px; border-radius: var(--radius-md); box-shadow: var(--shadow-lg); font-size: var(--text-body-sm); display: flex; align-items: center; gap: 10px; z-index: 1000; transform: translateY(100px); opacity: 0; transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
    <span id="toastIcon">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
    </span>
    <span id="toastMessage">Acción completada</span>
  </div>

  <!-- SCRIPT DE INTERACCIÓN -->

  <script src="{{ asset('js/services/postulante.js') }}" defer></script>
  <script src="{{ asset('js/services/postulante-vistas.js') }}" defer></script>
</body>
</html>
