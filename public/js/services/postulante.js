const PostulanteUI = (() => {
  const $ = selector => document.querySelector(selector);
  const all = selector => [...document.querySelectorAll(selector)];
  const esc = escapeHtml;
  const query = new URLSearchParams(location.search);
  const estados = { enviada: 'Enviada', en_revision: 'En revisión', preseleccionado: 'Preselección',
    entrevista: 'Entrevista', contratado: 'Contratado', descartado: 'Descartada', retirada: 'Retirada' };
  const clases = { enviada:'info', en_revision:'warning', preseleccionado:'primary', entrevista:'success',
    contratado:'success', descartado:'neutral', retirada:'neutral' };
  const nombreEstado = estado => estados[estado] || estado;
  const initials = name => String(name || '').trim().split(/\s+/).slice(0, 2).map(part => part.charAt(0)).join('').toUpperCase();
  const fecha = value => value ? value.slice(0, 10) : '—';
  const hora = value => value ? value.slice(0, 16) + ' UTC' : '—';
  const score = item => item.puntaje_matching == null ? 'Sin evaluación' : Number(item.puntaje_matching) + '%';
  const ofertaUrl = item => ApiClient.appUrl('postulante/oferta-detalle?id=' + encodeURIComponent(item.id_oferta_laboral));
  const solicitudUrl = item => ApiClient.appUrl('postulante/aplicaciones?id=' + encodeURIComponent(item.id_postulacion));
  const salario = item => {
    const amounts = [item.salario_minimo, item.salario_maximo].filter(value => value != null);
    return amounts.length ? [item.moneda_salario, amounts.join(' – ')].filter(Boolean).join(' ') : 'Salario reservado';
  };

  async function data(request) {
    const result = await request;
    if (!result.success) throw new Error(result.message);
    return result.data;
  }

  function text(selector, value) {
    const el = $(selector);
    if (el) el.textContent = value ?? '';
  }

  function notice(message, target = $('#postulanteAviso')) {
    if (!target) return;
    target.textContent = message;
    target.hidden = !message;
    if (target.id === 'postulanteAviso') {
      const isError = /error|revisa|ingresa|selecciona|necesitas|inválid|no se pudo|venció|permiso/i.test(message || '');
      target.classList.toggle('is-error', isError && Boolean(message));
      target.classList.toggle('is-success', !isError && Boolean(message));
      if (message) {
        clearTimeout(notice._timer);
        notice._timer = setTimeout(() => { target.hidden = true; }, 5000);
      }
    }
  }

  async function action(task, button = null, target) {
    if (button?.disabled) return;
    if (button) button.disabled = true;
    notice('', target);
    try {
      return await task();
    } catch (error) {
      notice(error.message, target);
    } finally {
      if (button) button.disabled = false;
    }
  }

  function modal(id, open) {
    const element = $('#' + id);
    if (!element) return;
    if (element.classList.contains('tm-modal-overlay')) {
      element.style.removeProperty('display');
      element.classList.toggle('tm-modal-overlay--open', open);
    } else {
      element.style.display = open ? 'flex' : 'none';
    }
    element.setAttribute('aria-hidden', String(!open));
    if (open) element.querySelector('.tm-modal__close')?.focus();
  }

  function progress(item) {
    text('.tm-progress-bar__value', item.porcentaje_completitud + '%');
    $('.tm-progress-bar__fill').style.width = item.porcentaje_completitud + '%';
  }

  function select(node, options, placeholder = 'Selecciona una opción') {
    node.replaceChildren(new Option(placeholder, ''), ...options.map(([value, label]) => new Option(label, value)));
  }

  function safeLink(value) {
    try {
      const url = new URL(value);
      return ['http:', 'https:'].includes(url.protocol) ? url.href : null;
    } catch {
      return null;
    }
  }

  const profile = $('#profileDropdownBtn');
  const menu = $('#profileDropdownMenu');
  profile?.addEventListener('click', () => menu?.classList.toggle('is-active'));
  document.addEventListener('click', event => {
    if (!profile?.contains(event.target) && !menu?.contains(event.target)) menu?.classList.remove('is-active');
  });
  $('.tm-navbar__toggle')?.addEventListener('click', () => {
    const layout = $('.tm-dashboard-layout');
    layout?.classList.toggle('tm-sidebar-collapsed');
    document.body.classList.toggle('tm-sidebar-collapsed', layout?.classList.contains('tm-sidebar-collapsed'));
  });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    for (const overlay of all('.tm-modal-overlay--open, .tm-modal[aria-modal="true"][aria-hidden="false"]')) modal(overlay.id, false);
  });

  return { $, all, esc, query, estados, clases, nombreEstado, initials, fecha, hora, score, ofertaUrl, solicitudUrl, salario,
    data, text, notice, action, modal, progress, select, safeLink };
})();
