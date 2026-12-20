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
  <title>Crear Oferta | TalentMatch AI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Nunito:wght@400;500;600;700&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
  <link rel="stylesheet" href="{{ asset('css/reset.css') }}">
  <link rel="stylesheet" href="{{ asset('css/animations.css') }}">
  <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
  <link rel="stylesheet" href="{{ asset('css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
  <link rel="stylesheet" href="{{ asset('css/pages/empresa.css') }}">
</head>

<body class="tm-empresa-page">
  <div class="tm-dashboard-layout">
    <aside class="tm-sidebar">
      <div class="tm-sidebar__header">
        <img src="{{ asset('assets/images/logo-black.png') }}" alt="TalentMatch AI" class="tm-sidebar__logo">
      </div>
      <nav class="tm-sidebar__nav">
        <a href="{{ url('/empresa/dashboard') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="3" width="7" height="7" />
            <rect x="14" y="3" width="7" height="7" />
            <rect x="14" y="14" width="7" height="7" />
            <rect x="3" y="14" width="7" height="7" />
          </svg>
          <span class="tm-sidebar__label">Panel Principal</span>
        </a>
        <a href="{{ url('/empresa/ofertas') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="2" y="7" width="20" height="14" rx="2" ry="2" />
            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />
          </svg>
          <span class="tm-sidebar__label">Mis Ofertas</span>
        </a>
        <a href="{{ url('/empresa/oferta-formulario') }}" class="tm-sidebar__item tm-sidebar__item--active">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19" />
            <line x1="5" y1="12" x2="19" y2="12" />
          </svg>
          <span class="tm-sidebar__label">Crear Oferta</span>
        </a>
                <a href="{{ url('/empresa/reclutadores') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
          </svg>
          <span class="tm-sidebar__label">Reclutadores</span>
        </a>
        <a href="{{ url('/empresa/perfil') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
            <circle cx="12" cy="7" r="4" />
          </svg>
          <span class="tm-sidebar__label">Perfil de Empresa</span>
        </a>
      </nav>
    </aside>

    <header class="tm-navbar">
      <div class="tm-navbar__left">
        <button class="tm-navbar__toggle" aria-label="Toggle sidebar">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="3" y1="12" x2="21" y2="12" />
            <line x1="3" y1="6" x2="21" y2="6" />
            <line x1="3" y1="18" x2="21" y2="18" />
          </svg>
        </button>
        <h1 class="tm-navbar__title">Nueva Oferta</h1>
      </div>
      <div class="tm-navbar__right">
        <div class="tm-dropdown">
          <button class="tm-dropdown__toggle" id="profileDropdownBtn">
            <span class="tm-avatar tm-avatar--sm"></span>
            <span class="tm-navbar__username"></span>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--color-neutral-500)"><polyline points="6 9 12 15 18 9"></polyline></svg>
          </button>
          
          <div class="tm-dropdown__menu" id="profileDropdownMenu">
            <div style="padding: var(--space-4); border-bottom: 1px solid var(--color-neutral-200);">
              <p style="font-weight: var(--font-weight-bold); color: var(--color-neutral-900);"></p>
              <p style="font-size: var(--text-body-sm); color: var(--color-neutral-600);" data-session-email></p>
            </div>
            <div style="padding: var(--space-2);">
              <a href="{{ url('/empresa/perfil') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                Mi Perfil
              </a>
              <a href="{{ url('/empresa/configuracion') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                Configuración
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

    <main class="tm-main tm-page-content">
      <p id="empresaAviso" role="status" class="tm-text-body" hidden></p>
      <div class="tm-empresa-dashboard">
        
        <div class="tm-card" style="padding: var(--space-8); max-width: 900px; margin: 0 auto; width: 100%; border: 1px solid var(--color-neutral-300); box-shadow: 0 10px 30px rgba(0,0,0,0.08);">
          <form method="post" class="tm-modal__form" id="crearOfertaForm" style="padding: 0; overflow: visible;">
            
            <!-- Sección 1: Info General -->
            <div style="margin-bottom: var(--space-6);">
              <h3 class="tm-text-h4" style="color: var(--color-primary-700); margin-bottom: var(--space-4); border-bottom: 2px solid var(--color-neutral-200); padding-bottom: var(--space-2);">Información General</h3>
              <div class="tm-modal__grid">
                <div class="tm-form__group">
                  <label for="puesto" class="tm-form__label">Nombre del puesto</label>
                  <input type="text" id="puesto" name="puesto" class="tm-form__input" placeholder="Ej: Desarrollador Full Stack Senior">
                </div>
                <div class="tm-form__group">
                  <label for="area" class="tm-form__label">Área</label>
                  <select id="area" name="area" class="tm-form__input"><option value="">Seleccionar área</option></select>
                  <input type="text" id="otraAreaInput" class="tm-form__input" placeholder="Escribe el nombre de la nueva área..." style="display: none; margin-top: 8px;">
                </div>
                <div class="tm-form__group tm-form__group--full">
                  <label for="descripcion" class="tm-form__label">Descripción de la Oferta</label>
                  <textarea id="descripcion" name="descripcion" class="tm-form__input" rows="4" placeholder="Describe brevemente el puesto, la empresa y el objetivo del rol..."></textarea>
                </div>
                <div class="tm-form__group tm-form__group--full">
                  <label for="funciones" class="tm-form__label">Funciones Principales</label>
                  <textarea id="funciones" name="funciones" class="tm-form__input" rows="4" placeholder="Enumera las responsabilidades y tareas clave..."></textarea>
                </div>
              </div>
            </div>

            <!-- Sección 2: Requisitos -->
            <div style="margin-bottom: var(--space-6);">
              <h3 class="tm-text-h4" style="color: var(--color-primary-700); margin-bottom: var(--space-4); border-bottom: 2px solid var(--color-neutral-200); padding-bottom: var(--space-2);">Requisitos del Perfil</h3>
              <div class="tm-modal__grid">
                <div class="tm-form__group">
                  <label for="formacion" class="tm-form__label">Nivel de Formación</label>
                  <select id="formacion" name="formacion" class="tm-form__input"><option value="">Seleccionar formación</option></select>
                </div>
                <div class="tm-form__group">
                  <label for="experiencia" class="tm-form__label">Años de Experiencia</label>
                  <input type="number" class="tm-form__input" id="experiencia" min="0" placeholder="Mínimo de años">
                </div>
                <div class="tm-form__group tm-form__group--full">
                  <label for="conocimientos" class="tm-form__label">Conocimientos Técnicos</label>
                  <div id="conocimientos" data-requisitos="tecnologia"></div>
                </div>
                <div class="tm-form__group tm-form__group--full">
                  <label for="competencias" class="tm-form__label">Competencias Blandas (Soft Skills)</label>
                  <div id="competencias" data-requisitos="habilidad"></div>
                </div>
                <div class="tm-form__group">
                  <label for="idiomas" class="tm-form__label">Idiomas</label>
                  <div id="idiomas" data-requisitos="idioma"></div>
                </div>
                <div class="tm-form__group">
                  <label for="certificaciones" class="tm-form__label">Certificaciones</label>
                  <div id="certificaciones" data-requisitos="certificacion"></div>
                </div>
              </div>
            </div>

            <!-- Sección 3: Condiciones -->
            <div style="margin-bottom: var(--space-6);">
              <h3 class="tm-text-h4" style="color: var(--color-primary-700); margin-bottom: var(--space-4); border-bottom: 2px solid var(--color-neutral-200); padding-bottom: var(--space-2);">Condiciones Laborales</h3>
              <div class="tm-modal__grid">
                <div class="tm-form__group">
                  <label for="modalidad" class="tm-form__label">Modalidad</label>
                  <select id="modalidad" name="modalidad" class="tm-form__input">
                    <option value="">Seleccionar modalidad</option>
                    <option value="Presencial">Presencial</option>
                    <option value="Remoto">100% Remoto</option>
                    <option value="Hibrido">Híbrido</option>
                  </select>
                </div>
                <div class="tm-form__group">
                  <label for="ubicacion" class="tm-form__label">Ubicación</label>
                  <input type="text" id="ubicacion" name="ubicacion" class="tm-form__input" placeholder="Ej: Lima, Perú">
                </div>
                <div class="tm-form__group"><label class="tm-form__label" for="salario_minimo">Salario mínimo</label><input class="tm-form__input" id="salario_minimo" name="salario_minimo" type="number" min="0" step="0.01"></div>
                <div class="tm-form__group">
                  <label class="tm-form__label" for="salario_maximo">Salario máximo</label>
                  <input class="tm-form__input" id="salario_maximo" name="salario_maximo" type="number" min="0" step="0.01">
                </div>
                <div class="tm-form__group">
                  <label class="tm-form__label" for="moneda_salario">Moneda salarial</label>
                  <input class="tm-form__input" id="moneda_salario" name="moneda_salario" type="text" placeholder="PEN" maxlength="3" pattern="[A-Z]{3}">
                </div>
                <div class="tm-form__group">
                  <label class="tm-form__label" for="salario_visible">Mostrar salario</label>
                  <input class="tm-form__input" id="salario_visible" name="salario_visible" type="checkbox" >
                </div>
                <div class="tm-form__group">
                  <label class="tm-form__label" for="experiencia_max">Máximo de años de experiencia</label>
                  <input class="tm-form__input" id="experiencia_max" name="experiencia_max" type="number" min="0">
                </div>
                <div class="tm-form__group">
                  <label class="tm-form__label" for="fecha_vencimiento">Vencimiento</label>
                  <input class="tm-form__input" id="fecha_vencimiento" name="fecha_vencimiento" type="date" >
                </div>
                <div class="tm-form__group">
                  <label class="tm-form__label" for="beneficios">Beneficios</label>
                  <textarea class="tm-form__input" id="beneficios"></textarea>
                </div>
                <div class="tm-form__group">
                  <label class="tm-form__label" for="asignados">Reclutadores asignados</label>
                  <select id="asignados" class="tm-form__input" multiple size="4"></select>
                </div>

              </div>
            </div>

            <div class="tm-modal__actions" style="border: none; padding: 0; padding-top: var(--space-4);">
              <button type="button" class="tm-btn tm-btn--ghost" onclick="location.assign('{{ url('/empresa/ofertas') }}')">Cancelar</button>
              <button type="submit" id="borrador" formnovalidate class="tm-btn tm-btn--secondary">Guardar Borrador</button>
              <button type="submit" id="publicar" class="tm-btn tm-btn--primary">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 8px;">
                  <line x1="22" y1="2" x2="11" y2="13"></line>
                  <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                </svg>
                Publicar Oferta
              </button>
            </div>
            
          </form>
        </div>

      </div>
    </main>
  </div>

  <script src="{{ asset('js/services/empresa.js') }}" defer></script>

</body>

</html>
