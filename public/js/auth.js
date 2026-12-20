(() => {
  const form = document.querySelector('form.tm-form');
  if (!form) return;
  const params = new URLSearchParams(location.search);
  const notice = document.getElementById('authMessage');
  const submit = form.querySelector('[type="submit"]');
  const value = id => document.getElementById(id).value;
  const selection = id => document.getElementById(id).selectedOptions[0].text;
  const activation = form.id === 'activarCuentaForm';
  const login = form.id === 'loginForm';
  const invitation = { email: params.get('email') || '', token: params.get('token') || '' };

  for (const toggle of form.querySelectorAll('.tm-form__toggle-password')) {
    toggle.setAttribute('aria-pressed', 'false');
    toggle.addEventListener('click', () => {
      const input = toggle.parentElement.querySelector('input');
      const visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      toggle.setAttribute('aria-pressed', String(visible));
      toggle.setAttribute('aria-label', visible ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });
  }

  if (login) {
    const notices = {
      activada: 'Cuenta activada. Inicia sesión con tu nueva contraseña.',
      registrada: 'Registro completado. Ya puedes iniciar sesión.',
      conexion: 'No se pudo verificar la sesión. Vuelve a intentarlo.'
    };
    const aviso = params.get('aviso');
    notice.textContent = Object.hasOwn(notices, aviso) ? notices[aviso] : '';
    if (aviso === 'activada' || aviso === 'registrada') notice.style.color = 'var(--color-neutral-700)';
  }

  async function loadInvitation() {
    submit.disabled = true;
    const company = document.querySelector('#subtituloEmpresa strong');
    company.textContent = params.get('empresa') || 'tu empresa';
    document.getElementById('email').value = invitation.email;
    if (!invitation.token || !invitation.email) {
      notice.textContent = 'El enlace de invitación está incompleto.';
      return;
    }
    try {
      const result = await ApiClient.activarCuenta({ ...invitation, consultar: true });
      if (!result.success) {
        notice.textContent = result.message;
        return;
      }
      document.getElementById('nombres').value = result.data.nombres;
      document.getElementById('apellidos').value = result.data.apellidos;
      company.textContent = result.data.empresa;
      submit.disabled = false;
    } catch {
      notice.textContent = 'No se pudo consultar la invitación. Recarga la página para reintentar.';
    }
  }

  if (activation) loadInvitation();

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (submit.disabled) return;
    notice.textContent = '';
    notice.style.removeProperty('color');
    const password = value('password');
    if (!form.reportValidity()) return;
    if (!login && ([...password].length < 8 || !/\p{L}/u.test(password) || !/[0-9]/.test(password)
        || new TextEncoder().encode(password).length > 72)) {
      notice.textContent = 'Usa al menos 8 caracteres con letras y números, hasta 72 bytes.';
      return;
    }
    if (activation && password !== value('confirmPassword')) {
      notice.textContent = 'Las contraseñas deben coincidir.';
      return;
    }
    const email = value('email').trim();
    submit.disabled = true;
    try {
      let result;
      if (login) {
        result = await ApiClient.login(email, password);
      } else if (activation) {
        result = await ApiClient.activarCuenta({
          ...invitation,
          nombres: value('nombres'),
          apellidos: value('apellidos'),
          numero_documento: value('documentNumber'),
          password
        });
      } else if (form.id === 'registerCompanyForm') {
        result = await ApiClient.registrarEmpresa({
          email,
          password,
          razon_social: value('companyName'),
          ruc: value('companyRuc'),
          sector_industrial: selection('companySector'),
          ubicacion_sede: value('ubicacion_sede')
        });
      } else {
        result = await ApiClient.registrarPostulante({
          email,
          password,
          nombres: value('nombres'),
          apellidos: value('apellidos'),
          numero_documento: value('numero_documento'),
          puesto_deseado: selection('interestArea')
        });
      }
      if (!result.success) {
        notice.textContent = result.message;
        return;
      }
      if (login) {
        location.replace(ApiClient.appUrl(AuthService.section(result.data.usuario.rol) + '/dashboard'));
      } else {
        location.replace(ApiClient.appUrl('auth/login?aviso=' + (activation ? 'activada' : 'registrada')));
      }
    } catch {
      notice.textContent = 'No se pudo conectar con el servidor. Vuelve a intentarlo.';
    } finally {
      submit.disabled = false;
    }
  });
})();
