const apiMeta = document.querySelector('meta[name="api-base"]')?.content?.trim();
const appMeta = document.querySelector('meta[name="app-base"]')?.content?.trim();
const fallbackScriptUrl = document.currentScript?.src || window.location.href;
const apiBase = new URL((apiMeta ? apiMeta.replace(/\/+$/, '') : new URL('../../api/v1', fallbackScriptUrl).href.replace(/\/+$/, '')) + '/');
const appBase = new URL((appMeta ? appMeta.replace(/\/+$/, '') : new URL('../../', fallbackScriptUrl).href.replace(/\/+$/, '')) + '/');

let csrfToken = document.querySelector('meta[name="csrf-token"]')?.content?.trim() || '';

function readXsrfCookie() {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return match ? decodeURIComponent(match[1]) : '';
}

function syncCsrfToken(nextToken) {
  if (!nextToken) return;
  csrfToken = nextToken;
  const meta = document.querySelector('meta[name="csrf-token"]');
  if (meta) meta.setAttribute('content', nextToken);
}

window.escapeHtml = function (value) {
  const entities = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
  return String(value ?? '').replace(/[&<>"']/g, char => entities[char]);
};

const ApiClient = window.ApiClient = {
  appUrl(path = '') {
    return new URL(String(path).replace(/^\/+/, ''), appBase).href;
  },

  apiUrl(path = '') {
    return new URL(String(path).replace(/^\/+/, ''), apiBase).href;
  },

  async request(path, method = 'GET', data = null, authenticated = true) {
    const cleanPath = String(path).replace(/^\/+/, '');
    const headers = {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest'
    };

    if (data !== null && !(data instanceof FormData)) {
      headers['Content-Type'] = 'application/json';
    }

    if (method !== 'GET') {
      if (authenticated && !csrfToken) {
        const session = await this.me();
        if (!session.success) return session;
      }

      const token = csrfToken || document.querySelector('meta[name="csrf-token"]')?.content?.trim() || '';
      if (token) headers['X-CSRF-TOKEN'] = token;

      const xsrf = readXsrfCookie();
      if (xsrf) headers['X-XSRF-TOKEN'] = xsrf;
    }

    const response = await fetch(this.apiUrl(cleanPath), {
      method,
      headers,
      credentials: 'same-origin',
      cache: 'no-store',
      body: data === null || data instanceof FormData ? data : JSON.stringify(data)
    });

    const result = await response.json();
    if (result.data?.csrf_token) syncCsrfToken(result.data.csrf_token);
    if (response.status === 401 || (cleanPath === 'auth/logout' && result.success)) {
      csrfToken = '';
    }
    return { ...result, status: response.status };
  },

  postulanteGet(resource, filters = {}) {
    const params = new URLSearchParams(filters);
    return this.request('postulante/' + resource + (params.size ? '?' + params : ''));
  },
  postulanteSave(resource, method, data) {
    return this.request('postulante/' + resource, method, data);
  },
  subirCv(file) {
    const form = new FormData();
    form.append('cv', file);
    return this.postulanteSave('cv', 'POST', form);
  },
  cvUrl(id) {
    return this.apiUrl('cv/' + encodeURIComponent(id) + '/descargar');
  },

  checkHealth() { return this.request('health', 'GET', null, false); },
  me() { return this.request('auth/me'); },
  logout() { return this.request('auth/logout', 'POST'); },
  login(email, password) { return this.request('auth/login', 'POST', { email, password }, false); },
  registrarEmpresa(data) { return this.request('auth/registro-empresa', 'POST', data, false); },
  registrarPostulante(data) { return this.request('auth/registro-postulante', 'POST', data, false); },
  activarCuenta(data) { return this.request('auth/activar-cuenta', 'POST', data, false); },

  catalogosActivos(categoria = '') {
    const qs = categoria ? '?categoria=' + encodeURIComponent(categoria) : '';
    return this.request('catalogos/activos' + qs, 'GET', null, false);
  },
  empresaDashboard() { return this.request('empresa/dashboard'); },
  empresaPerfil() { return this.request('empresa/perfil'); },
  guardarEmpresaPerfil(data) { return this.request('empresa/perfil', 'PUT', data); },
  getReclutadores(id = null) {
    return this.request('empresa/reclutadores' + (id ? '/' + encodeURIComponent(id) : ''));
  },
  guardarReclutador(id, data) {
    return this.request('empresa/reclutadores/' + encodeURIComponent(id), 'PUT', data);
  },
  invitarReclutador(data) { return this.request('empresa/reclutadores', 'POST', data); },
  oferta(id) { return this.request('empresa/ofertas/' + encodeURIComponent(id)); },
  actualizarOferta(id, data) {
    return this.request('empresa/ofertas/' + encodeURIComponent(id), 'PATCH', data);
  },

  async toggleEstadoReclutador(idUsuario, nuevoEstado) {
    return this.request('empresa/reclutadores', 'PATCH', { id_usuario: idUsuario, estado: nuevoEstado });
  },

  async getOfertas() {
    return this.request('empresa/ofertas');
  },

  async crearOferta(ofertaData) {
    return this.request('empresa/ofertas', 'POST', ofertaData);
  },

  reclutador(resource, method = 'GET', fields = {}) {
    const path = 'reclutador/' + resource;
    if (method !== 'GET') return this.request(path, method, fields);
    const query = new URLSearchParams(fields);
    return this.request(path + (query.size ? '?' + query : ''));
  },

  // endpoints del modulo administrador
  async getAdminDashboard(categoria = 'all') {
    const qs = categoria && categoria !== 'all' ? `?categoria=${encodeURIComponent(categoria)}` : '';
    return this.request(`admin/dashboard${qs}`);
  },

  async getAdminEmpresas(estado = '', q = '') {
    const params = new URLSearchParams();
    if (estado) params.set('estado', estado);
    if (q) params.set('q', q);
    const qs = params.toString() ? `?${params.toString()}` : '';
    return this.request(`admin/empresas${qs}`);
  },

  async updateEstadoEmpresa(idEmpresa, campos) {
    return this.request('admin/empresas', 'PATCH', {
      id_empresa: idEmpresa,
      ...campos
    });
  },

  async buscarCuentasAdmin(q = '', soloSuspendidas = false) {
    const params = new URLSearchParams();
    if (q) params.set('q', q);
    if (soloSuspendidas) params.set('solo_suspendidas', '1');
    const qs = params.toString() ? `?${params.toString()}` : '';
    return this.request(`admin/cuentas${qs}`);
  },

  async toggleEstadoCuentaAdmin(idUsuario, nuevoEstado, motivo = '') {
    return this.request('admin/cuentas', 'PATCH', {
      id_usuario: idUsuario,
      estado: nuevoEstado,
      motivo
    });
  },

  async getAdminCatalogos(categoria = '', soloActivos = false, estado = '') {
    const params = new URLSearchParams();
    if (categoria) params.set('categoria', categoria);
    if (soloActivos) params.set('solo_activos', '1');
    if (estado) params.set('estado', estado);
    const qs = params.toString() ? `?${params.toString()}` : '';
    return this.request(`admin/catalogos${qs}`);
  },

  async crearCatalogoItem(payload) {
    return this.request('admin/catalogos', 'POST', payload);
  },

  async actualizarCatalogoItem(payload) {
    return this.request('admin/catalogos', 'PATCH', payload);
  },

  async eliminarCatalogoItem(idCatalogoItem) {
    return this.request('admin/catalogos', 'DELETE', { id_catalogo_item: idCatalogoItem });
  },

  async getAdminParametros() {
    return this.request('admin/parametros');
  },

  async guardarAdminParametros(parametros, motivo) {
    return this.request('admin/parametros', 'PUT', { parametros, motivo });
  },

  async getAdminExperimentos() {
    return this.request('admin/experimentos');
  },

  async getAdminExperimento(id) {
    return this.request('admin/experimentos/' + encodeURIComponent(id));
  },

  async ejecutarAdminExperimento(id, payload = {}) {
    return this.request('admin/experimentos/' + encodeURIComponent(id) + '/ejecutar', 'POST', payload);
  },

  exportarAdminExperimentoUrl(id, formato = 'resumen_csv') {
    return this.apiUrl('admin/experimentos/' + encodeURIComponent(id) + '/exportar?formato=' + encodeURIComponent(formato));
  }
};
