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
  <title>Mi Panel | TalentMatch AI</title>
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
        <a href="{{ url('/postulante/dashboard') }}" class="tm-sidebar__item tm-sidebar__item--active">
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
        <a href="{{ url('/postulante/aplicaciones') }}" class="tm-sidebar__item">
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
        <h1 class="tm-navbar__title">Mi Panel</h1>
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
              <a href="{{ url('/postulante/aplicaciones') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                Mis Aplicaciones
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

        <!-- Bienvenida y Resumen Superior -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: var(--space-4); margin-bottom: var(--space-6);">
          <div>
            <h1 class="tm-text-h1" style="margin-bottom: var(--space-1);" id="dashboardSaludo"></h1>
            <p style="color: var(--color-neutral-600); font-size: var(--text-body);" id="dashboardExperiencia"></p>
          </div>
          <div style="display: flex; gap: var(--space-3); align-items: center;">
            <a href="{{ url('/postulante/ofertas-disponibles') }}" class="tm-btn tm-btn--primary">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
              Explorar Ofertas Disponibles
            </a>
          </div>
        </div>

        <!-- Banner de Completitud de Perfil -->
        <section class="tm-postulante-dashboard__profile-completeness" style="margin-bottom: var(--space-6);">
          <div class="tm-card" style="box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04); border-color: var(--color-neutral-200);">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: var(--space-3); margin-bottom: var(--space-4);">
              <div>
                <h2 class="tm-card__title" style="margin-bottom: 2px;">Nivel de Completitud del Perfil</h2>
                <p class="tm-card__subtitle">Completa tus datos para que tu perfil refleje tu experiencia.</p>
              </div>
              <a href="{{ url('/postulante/perfil') }}" class="tm-btn tm-btn--secondary tm-btn--sm">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                Editar Perfil Completo
              </a>
            </div>

            <div class="tm-progress-bar" style="margin-bottom: var(--space-4);">
              <div class="tm-progress-bar__header">
                <span class="tm-progress-bar__label">Progreso Actual</span>
                <span class="tm-progress-bar__value" style="font-weight: 800; color: var(--color-primary-700);">—</span>
              </div>
              <div class="tm-progress-bar__track" style="height: 10px; border-radius: var(--radius-full);">
                <div class="tm-progress-bar__fill" style="width: 0%; background: linear-gradient(90deg, var(--color-primary-700), #ff7961); border-radius: var(--radius-full);"></div>
              </div>
            </div>

            <div class="tm-postulante-dashboard__completeness-items" style="display: flex; gap: var(--space-4); flex-wrap: wrap;">
              <div class="tm-completeness-item tm-completeness-item--complete">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                <span>Datos personales</span>
              </div>
              <div class="tm-completeness-item tm-completeness-item--complete">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                <span>Formación académica</span>
              </div>
              <div class="tm-completeness-item tm-completeness-item--complete">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                <span>Experiencia laboral</span>
              </div>
              <div class="tm-completeness-item tm-completeness-item--complete">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                <span>CV en PDF</span>
              </div>
              <div class="tm-completeness-item" style="color: var(--color-neutral-500);">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <a href="{{ url('/postulante/perfil') }}#tabHabilidades" style="color: inherit; text-decoration: underline;">Certificaciones, cursos y proyectos</a>
              </div>
            </div>
          </div>
        </section>

        <!-- Métricas Rápidas -->
        <section class="tm-postulante-dashboard__section" style="margin-bottom: var(--space-6);">
          <div class="tm-postulante-dashboard__metrics">
            <a href="{{ url('/postulante/aplicaciones') }}" class="tm-metric-card" style="text-decoration: none; color: inherit;">
              <div class="tm-metric-card__icon" style="background-color: var(--color-primary-50); color: var(--color-primary-700);">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
              </div>
              <div class="tm-metric-card__content">
                <p class="tm-metric-card__value">—</p>
                <p class="tm-metric-card__label">Postulaciones Activas</p>
              </div>
            </a>

            <a href="{{ url('/postulante/aplicaciones') }}" class="tm-metric-card" style="text-decoration: none; color: inherit;">
              <div class="tm-metric-card__icon" style="background-color: #FFF3E0; color: #E65100;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              </div>
              <div class="tm-metric-card__content">
                <p class="tm-metric-card__value">—</p>
                <p class="tm-metric-card__label">En Revisión</p>
              </div>
            </a>

            <a href="{{ url('/postulante/aplicaciones') }}" class="tm-metric-card" style="text-decoration: none; color: inherit;">
              <div class="tm-metric-card__icon" style="background-color: #E8F5E9; color: #1B5E20;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
              </div>
              <div class="tm-metric-card__content">
                <p class="tm-metric-card__value">—</p>
                <p class="tm-metric-card__label">Entrevistas Próximas</p>
              </div>
            </a>

            <a href="{{ url('/postulante/ofertas-disponibles') }}?lista=favoritas" class="tm-metric-card" style="text-decoration: none; color: inherit;">
              <div class="tm-metric-card__icon" style="background-color: rgba(229, 9, 20, 0.08); color: var(--color-primary-700);">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
              </div>
              <div class="tm-metric-card__content">
                <p class="tm-metric-card__value">—</p>
                <p class="tm-metric-card__label">Ofertas Favoritas</p>
              </div>
            </a>
          </div>
        </section>

        <!-- Ofertas Sugeridas (Top 3 Matches) -->
        <section class="tm-postulante-dashboard__section" style="margin-bottom: var(--space-8);">
          <div class="tm-postulante-dashboard__section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-5);">
            <div>
              <h2 class="tm-text-h2" style="margin-bottom: 2px;">Ofertas Sugeridas para Ti</h2>
              <p style="font-size: var(--text-body-sm); color: var(--color-neutral-600); margin: 0;">Ordenadas por afinidad disponible y fecha de publicación.</p>
            </div>
            <a href="{{ url('/postulante/ofertas-disponibles') }}" class="tm-btn tm-btn--secondary tm-btn--sm" style="display: inline-flex; align-items: center; gap: 6px;">
              Ver Todas las Ofertas (12)
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
          </div>

          <div class="tm-jobs-grid" style="margin-bottom: 0;" id="jobsGrid"></div>
        </section>

        <!-- Sección: Mis Últimas Postulaciones -->
        <section class="tm-postulante-dashboard__section">
          <div class="tm-postulante-dashboard__section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-5);">
            <div>
              <h2 class="tm-text-h2" style="margin-bottom: 2px;">Mis Últimas Postulaciones</h2>
              <p style="font-size: var(--text-body-sm); color: var(--color-neutral-600); margin: 0;">Seguimiento directo del estado de avance en los procesos de contratación.</p>
            </div>
            <a href="{{ url('/postulante/aplicaciones') }}" class="tm-btn tm-btn--secondary tm-btn--sm" style="display: inline-flex; align-items: center; gap: 6px;">
              Ver Todas las Aplicaciones (7)
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
          </div>

          <div class="tm-app-table-card">
            <div class="tm-app-table-wrapper">
              <table class="tm-app-table">
                <thead>
                  <tr>
                    <th>Puesto y Empresa</th>
                    <th>Fecha</th>
                    <th>Afinidad</th>
                    <th>Estado del Proceso</th>
                    <th style="text-align: right;">Acción</th>
                  </tr>
                </thead>
                <tbody id="appsRows"></tbody>
              </table>
            </div>
          </div>
        </section>

      </div>
    </main>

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
