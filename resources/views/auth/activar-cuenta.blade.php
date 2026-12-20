<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="api-base" content="{{ rtrim(url('/api/v1'), '/') }}">
  <meta name="app-base" content="{{ rtrim(url('/'), '/') }}">
  <meta name="referrer" content="no-referrer">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Activar Cuenta de Reclutador | TalentMatch AI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Nunito:wght@400;500;600;700&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
  <link rel="stylesheet" href="{{ asset('css/reset.css') }}">
  <link rel="stylesheet" href="{{ asset('css/animations.css') }}">
  <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
  <link rel="stylesheet" href="{{ asset('css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
  <link rel="stylesheet" href="{{ asset('css/pages/auth.css') }}?v=2">
  <style>
    /* Estilos específicos para campos de solo lectura y bloqueados */
    .tm-form__input--readonly {
      background-color: var(--color-neutral-100);
      color: var(--color-neutral-700);
      cursor: not-allowed;
      border-color: var(--color-neutral-300);
    }

    .tm-form__input--readonly:focus {
      border-color: var(--color-neutral-300);
      box-shadow: none;
    }

    
  </style>
</head>
<body class="tm-auth-page">
  <div class="tm-auth-layout">

    <!-- PANEL ILUSTRACIÓN LATERAL -->
    <aside class="tm-auth-illustration">
      <div class="tm-auth-illustration__content">
        <img src="{{ asset('assets/images/logo-white.png') }}" alt="TalentMatch AI" class="tm-auth-logo">
        <h2 class="tm-auth-illustration__title">Bienvenido al equipo de selecci&oacute;n</h2>
        <p class="tm-auth-illustration__text">
          Has sido invitado a colaborar en TalentMatch AI. Activa tu acceso para gestionar convocatorias laborales y evaluar candidatos con matching inteligente asistido por IA.
        </p>
      </div>
    </aside>

    <!-- FORMULARIO PRINCIPAL DE ACTIVACIÓN -->
    <main class="tm-auth-main">
      <div class="tm-auth-form-container">
        
        <a href="{{ url('/auth/login') }}" class="tm-auth-back">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="19" y1="12" x2="5" y2="12"></line>
            <polyline points="12 19 5 12 12 5"></polyline>
          </svg>
          Ir al inicio de sesi&oacute;n
        </a>

        <div class="tm-auth-header">

          <h1 class="tm-auth-header__title">Activar Cuenta</h1>
          <p class="tm-auth-header__subtitle" id="subtituloEmpresa">
            Completa tu registro para unirte a <strong>tu empresa</strong>
          </p>
        </div>

        <form id="activarCuentaForm" class="tm-form" method="post" novalidate>
          
          <div class="tm-form__group">
            <label for="nombres" class="tm-form__label">Nombres</label>
            <input type="text" id="nombres" name="nombres" class="tm-form__input" autocomplete="given-name" maxlength="100" required>
          </div>

          <div class="tm-form__group">
            <label for="apellidos" class="tm-form__label">Apellidos</label>
            <input type="text" id="apellidos" name="apellidos" class="tm-form__input" autocomplete="family-name" maxlength="100" required>
          </div>

          <!-- Correo Electrónico (Precargado / Bloqueado) -->
          <div class="tm-form__group">
            <label for="email" class="tm-form__label">Correo Electr&oacute;nico Corporativo</label>
            <input
              type="email"
              id="email"
              name="email"
              class="tm-form__input tm-form__input--readonly"

              readonly
            >
          </div>

          <!-- Documento de Identidad (Requerido por la BD) -->
          <div class="tm-form__group">
            <label for="documentNumber" class="tm-form__label">Documento Nacional de Identidad (DNI)</label>
            <input
              type="text"
              id="documentNumber"
              name="documentNumber"
              class="tm-form__input"
              placeholder="Ej. 45678912"
              maxlength="8" pattern="[0-9]{8}" inputmode="numeric"
              required
            >
            <span class="tm-form__error" id="documentNumberError"></span>
          </div>

          <!-- Contraseña -->
          <div class="tm-form__group">
            <label for="password" class="tm-form__label">Crear Contrase&ntilde;a</label>
            <div class="tm-form__input-wrapper">
              <input
                type="password"
                id="password"
                name="password"
                class="tm-form__input"
                placeholder="Mínimo 8 caracteres, con letras y números"
                required
              >
              <button type="button" class="tm-form__toggle-password" id="togglePasswordBtn" aria-label="Mostrar contrase&ntilde;a">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                </svg>
              </button>
            </div>
            <span class="tm-form__error" id="passwordError"></span>
          </div>

          <!-- Confirmar Contraseña -->
          <div class="tm-form__group">
            <label for="confirmPassword" class="tm-form__label">Confirmar Contrase&ntilde;a</label>
            <div class="tm-form__input-wrapper">
              <input
                type="password"
                id="confirmPassword"
                name="confirmPassword"
                class="tm-form__input"
                placeholder="Repite tu contrase&ntilde;a"
                required
              >
              <button type="button" class="tm-form__toggle-password" id="toggleConfirmPasswordBtn" aria-label="Mostrar contrase&ntilde;a">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                </svg>
              </button>
            </div>
            <span class="tm-form__error" id="confirmPasswordError"></span>
          </div>

          <!-- Botón de Acción -->
          <p class="tm-form__error" id="authMessage" aria-live="polite"></p>
          <div class="tm-form__actions" style="margin-top: var(--space-6);">
            <button type="submit" class="tm-btn tm-btn--primary tm-btn--block" id="btnActivar">
              Activar cuenta
            </button>
          </div>
        </form>

        <div class="tm-auth-footer">
          <p class="tm-auth-footer__text">&iquest;Ya ten&iacute;as una cuenta activada?</p>
          <div class="tm-auth-footer__links">
            <a href="{{ url('/auth/login') }}" class="tm-auth-footer__link">Iniciar Sesi&oacute;n</a>
          </div>
        </div>

      </div>
    </main>

  </div>

  
  <script src="{{ asset('js/services/api-client.js') }}"></script>
  <script src="{{ asset('js/auth.js') }}" defer></script>
</body>
</html>
