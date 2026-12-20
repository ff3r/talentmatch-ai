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
  <title>Ofertas Disponibles | TalentMatch AI</title>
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
        <a href="{{ url('/postulante/ofertas-disponibles') }}" class="tm-sidebar__item tm-sidebar__item--active">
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
        <h1 class="tm-navbar__title">Ofertas Disponibles</h1>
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
        
        <!-- Header de Sección -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: var(--space-4); margin-bottom: var(--space-6);">
          <div>
            <h1 class="tm-text-h1" style="margin-bottom: var(--space-1);">Explora Oportunidades Laborales</h1>
            <p style="color: var(--color-neutral-600); font-size: var(--text-body);">Consulta las vacantes vigentes y guarda las que te interesan.</p>
          </div>
          <div style="display: flex; gap: var(--space-3); align-items: center;">
            <a href="{{ url('/postulante/perfil') }}" class="tm-btn tm-btn--secondary" style="font-size: var(--text-body-sm);">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              Optimizar Perfil para Mejor Match
            </a>
          </div>
        </div>

        <!-- Banner de Recomendación IA -->
        <div class="tm-ai-tip-banner">
          <div class="tm-ai-tip-banner__content">
            <div class="tm-ai-tip-banner__icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/>
              </svg>
            </div>
            <div>
              <strong>Afinidad con tu perfil</strong>
              <span>Puedes filtrar por afinidad cuando una oferta tiene una evaluación vigente.</span>
            </div>
          </div>
          <span class="tm-badge tm-badge--success" style="font-size: 11px; font-weight: 700; white-space: nowrap;">Evaluaciones vigentes</span>
        </div>

        <!-- Panel de Búsqueda y Filtros Dinámicos -->
        <div class="tm-filter-card">
          <div class="tm-filter-grid">
            <!-- Buscador de texto -->
            <div class="tm-search-wrapper">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input type="text" id="searchInput" class="tm-form__input" maxlength="150" placeholder="Buscar por cargo, empresa o tecnología...">
            </div>

            <!-- Filtro por Área -->
            <div>
              <select id="filterArea" class="tm-form__input"><option value="">Todas las Áreas</option></select>
            </div>

            <!-- Filtro por Modalidad -->
            <div>
              <select id="filterModalidad" class="tm-form__input">
                <option value="">Todas las Modalidades</option>
                <option value="Remoto">Remoto</option>
                <option value="Hibrido">Híbrido</option>
                <option value="Presencial">Presencial</option>
              </select>
            </div>

            <!-- Filtro por Nivel Afinidad -->
            <div>
              <select id="filterMatch" class="tm-form__input">
                <option value="">Cualquier Afinidad</option>
                <option value="88" hidden>Solo Match ≥ 88%</option>
                <option value="90">Solo Match ≥ 90%</option>
                <option value="85">Solo Match ≥ 85%</option>
                <option value="80">Solo Match ≥ 80%</option>
              </select>
            </div>

            <!-- Botón Limpiar Filtros -->
            <div>
              <button id="btnClearFilters" class="tm-btn tm-btn--secondary" title="Limpiar todos los filtros" style="white-space: nowrap; height: 100%;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                Limpiar
              </button>
            </div>
          </div>

          <!-- Filtros Rápidos (Pills) -->
          <div class="tm-quick-pills">
            <span class="tm-quick-pills__label">Atajos:</span>
            <button class="tm-pill-btn tm-pill-btn--active" data-pill="all">Todas</button>
            <button type="button" class="tm-pill-btn" data-pill="favoritas">Favoritas</button>
            <button class="tm-pill-btn" data-pill="match-high">
              <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block; vertical-align:-1px; margin-right:4px;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
              Alto Match (≥88%)
            </button>
            <button class="tm-pill-btn" data-pill="remoto">
              <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block; vertical-align:-1px; margin-right:4px;"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
              100% Remoto
            </button>
            <button class="tm-pill-btn" data-pill="stack-react">React / Next.js</button>
            <button class="tm-pill-btn" data-pill="stack-node">Node.js / Backend</button>
            <button class="tm-pill-btn" data-pill="hibrido">Híbrido</button>
          </div>
        </div>

        <!-- Encabezado de Resultados -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-5); flex-wrap: wrap; gap: var(--space-3);">
          <div>
            <span style="font-weight: var(--font-weight-bold); color: var(--color-neutral-900); font-size: 1.05rem;" id="resultsCount">0</span>
            <span style="color: var(--color-neutral-600); font-size: var(--text-body-sm);"> vacantes encontradas para tu perfil</span>
          </div>

          <div style="display: flex; align-items: center; gap: var(--space-2);">
            <label for="sortSelect" style="font-size: var(--text-body-sm); color: var(--color-neutral-600); white-space: nowrap;">Ordenar por:</label>
            <select id="sortSelect" class="tm-form__input" style="width: auto; padding: 6px 12px; font-size: var(--text-body-sm);">
              <option value="match">Mayor afinidad</option>
              <option value="fecha" selected>Más Recientes</option>
              <option value="salario">Mayor Salario</option>
            </select>
          </div>
        </div>

        <!-- Grid de Ofertas Laborales -->
        <div class="tm-jobs-grid" id="jobsGrid"></div>

        <!-- Estado Vacío (cuando los filtros no arrojan resultados) -->
        <div class="tm-empty-state" id="emptyState" style="display: none;">
          <div class="tm-empty-state__icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              <line x1="8" y1="11" x2="14" y2="11"></line>
            </svg>
          </div>
          <h3 class="tm-empty-state__title">No se encontraron ofertas con estos criterios</h3>
          <p class="tm-empty-state__desc">Intenta ajustar los filtros de búsqueda, remover tecnologías o seleccionar un umbral de compatibilidad más amplio.</p>
          <button class="tm-btn tm-btn--primary" onclick="resetAllFilters()">Restablecer Filtros</button>
        </div>

      </div>
    </main>
  </div>

  <!-- modal de postulacion rapida -->
  <div class="tm-modal-overlay" id="modalPostulacion" role="dialog" aria-modal="true" aria-hidden="true" onclick="if (event.target === this) cerrarModalPostulacion()">
    <div class="tm-modal" style="max-width: 580px;">
      <div class="tm-modal__header">
        <div>
          <h2 class="tm-modal__title" style="margin-bottom: 2px;">Postular a la Vacante</h2>
          <p style="font-size: var(--text-body-sm); color: var(--color-neutral-600);" id="modalOfertaSubtitle"></p>
        </div>
        <button class="tm-modal__close" onclick="cerrarModalPostulacion()" aria-label="Cerrar modal">&times;</button>
      </div>

      <div class="tm-modal__body">
        <form method="post" id="formPostulacionRapida" onsubmit="enviarPostulacion(event)">
          <p class="tm-text-body" data-modal-error role="status" hidden></p>
          <!-- Resumen de compatibilidad -->
          <div style="background: var(--color-neutral-50); border: 1px solid var(--color-neutral-200); border-radius: var(--radius-md); padding: var(--space-4); margin-bottom: var(--space-4); display: flex; align-items: center; justify-content: space-between;">
            <div>
              <p style="font-size: var(--text-caption); text-transform: uppercase; color: var(--color-neutral-500); font-weight: 700; margin: 0;">Puesto seleccionado</p>
              <p style="font-weight: 700; color: var(--color-neutral-900); margin: 2px 0 0;" id="modalOfertaTitle"></p>
            </div>
            <span class="tm-badge tm-badge--success" id="modalOfertaMatch" style="font-weight: 700;"></span>
          </div>

          <!-- Selección de CV -->
          <div class="tm-form__group">
            <label class="tm-form__label">Curriculum Vitae para esta postulación *</label>
            <div style="display: flex; align-items: center; gap: var(--space-3); border: 2px solid var(--color-primary-300); background: var(--color-primary-50); padding: var(--space-3) var(--space-4); border-radius: var(--radius-md);">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--color-primary-700);">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
              </svg>
              <div style="flex: 1;">
                <p style="margin: 0; font-weight: 600; font-size: var(--text-body-sm); color: var(--color-primary-900);" id="modalCvNombre"></p>
                <p style="margin: 0; font-size: var(--text-caption); color: var(--color-primary-700);" id="modalCvEstado"></p>
              </div>
              <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
          </div>

          <!-- Pretensión Salarial -->
          <div class="tm-form__group">
            <label class="tm-form__label" for="salarioPretension">Pretensión Salarial Mensual</label>
            <input type="number" id="salarioPretension" class="tm-form__input" min="0" step="0.01">
            <span style="font-size: var(--text-caption); color: var(--color-neutral-500); margin-top: 4px; display: block;" id="modalRangoSalarial"></span>
          </div>

                          <div class="tm-form__group"><label class="tm-form__label" for="moneda_pretension">Moneda de la pretensión</label><input id="moneda_pretension" name="moneda_pretension" type="text" class="tm-form__input" maxlength="3" placeholder="PEN"></div>
                <div class="tm-form__group"><label class="tm-form__label" for="disponibilidad">Disponibilidad</label><input id="disponibilidad" name="disponibilidad" type="text" class="tm-form__input" maxlength="100"></div>
          <!-- Mensaje / Carta breve -->
          <div class="tm-form__group">
            <label class="tm-form__label" for="mensajePostulacion">Nota o Mensaje para el Reclutador (Opcional)</label>
            <textarea id="mensajePostulacion" class="tm-form__input" rows="3" placeholder="Comenta brevemente por qué consideras que encajas perfectamente en este puesto..."></textarea>
          </div>

          <div class="tm-modal__footer" style="padding-left: 0; padding-right: 0; padding-bottom: 0;">
            <button type="button" class="tm-btn tm-btn--secondary" onclick="cerrarModalPostulacion()">Cancelar</button>
            <button type="submit" id="btnEnviarPostulacion" class="tm-btn tm-btn--primary">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
              Enviar Postulación
            </button>
          </div>
        </form>

        <!-- Estado de Éxito en Modal -->
        <div id="modalExitoState" style="display: none; text-align: center; padding: var(--space-6) var(--space-2);">
          <div style="width: 60px; height: 60px; background: #E8F5E9; color: #2E7D32; border-radius: var(--radius-full); display: flex; align-items: center; justify-content: center; margin: 0 auto var(--space-4);">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
          </div>
          <h3 style="font-family: var(--font-family-heading); font-size: 1.35rem; color: var(--color-neutral-900); margin-bottom: var(--space-2);">¡Postulación Enviada con Éxito!</h3>
          <p style="color: var(--color-neutral-600); font-size: var(--text-body); max-width: 420px; margin: 0 auto var(--space-6);">
            Tu postulación y el CV enviado están disponibles en Mis Aplicaciones.
          </p>
          <div style="display: flex; gap: var(--space-3); justify-content: center;">
            <button class="tm-btn tm-btn--secondary" onclick="cerrarModalPostulacion()">Seguir Explorando</button>
            <a href="{{ url('/postulante/aplicaciones') }}" class="tm-btn tm-btn--primary">Ver Mis Aplicaciones</a>
          </div>
        </div>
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

  <!-- SCRIPT DE LÓGICA DE FILTRADO Y ACCIONES -->

  <script src="{{ asset('js/services/postulante.js') }}" defer></script>
  <script src="{{ asset('js/services/postulante-vistas.js') }}" defer></script>
</body>
</html>
