const apiBase = new URL('../../api/', document.currentScript.src);
let csrfToken = '';

window.escapeHtml = function (value) {
  const entities = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
  return String(value ?? '').replace(/[&<>"']/g, char => entities[char]);
};

const ApiClient = window.ApiClient = {
  async request(path, method = 'GET', data = null, authenticated = true) {
    const headers = { Accept: 'application/json' };
    if (data !== null && !(data instanceof FormData)) headers['Content-Type'] = 'application/json';
    if (authenticated && method !== 'GET') {
      if (!csrfToken) {
        const session = await this.me();
        if (!session.success) return session;
      }
      headers['X-CSRF-Token'] = csrfToken;
    }
    const response = await fetch(new URL(path, apiBase), {
      method, headers, credentials: 'same-origin', cache: 'no-store',
      body: data === null || data instanceof FormData ? data : JSON.stringify(data)
    });
    const result = await response.json();
    if (result.data?.csrf_token) csrfToken = result.data.csrf_token;
    if (response.status === 401 || (path === 'auth/logout.php' && result.success)) csrfToken = '';
    return { ...result, status: response.status };
  },

  postulanteGet(resource, filters = {}) {
    const params = new URLSearchParams(filters);
    return this.request('postulante/' + resource + '.php' + (params.size ? '?' + params : ''));
  },
  postulanteSave(resource, method, data) {
    return this.request('postulante/' + resource + '.php', method, data);
  },
  subirCv(file) {
    const form = new FormData();
    form.append('cv', file);
    return this.postulanteSave('cv', 'POST', form);
  },
  cvUrl(id) { return new URL('cv/descargar.php?id=' + encodeURIComponent(id), apiBase).href; },

  checkHealth() { return this.request('db.php'); },
  me() { return this.request('auth/me.php'); },
  logout() { return this.request('auth/logout.php', 'POST'); },
  login(email, password) { return this.request('auth/login.php', 'POST', { email, password }, false); },
  registrarEmpresa(data) { return this.request('auth/registro-empresa.php', 'POST', data, false); },
  registrarPostulante(data) { return this.request('auth/registro-postulante.php', 'POST', data, false); },
  activarCuenta(data) { return this.request('auth/activar-cuenta.php', 'POST', data, false); },

  catalogosActivos() { return this.request('catalogos/activos.php'); },
  empresaDashboard() { return this.request('empresa/dashboard.php'); },
  empresaPerfil() { return this.request('empresa/perfil.php'); },
  guardarEmpresaPerfil(data) { return this.request('empresa/perfil.php', 'PUT', data); },
  getReclutadores(id = null) {
    return this.request('empresa/reclutadores.php' + (id ? '?id=' + encodeURIComponent(id) : ''));
  },
  guardarReclutador(id, data) {
    return this.request('empresa/reclutadores.php?id=' + encodeURIComponent(id), 'PUT', data);
  },
  invitarReclutador(data) { return this.request('empresa/reclutadores.php', 'POST', data); },
  oferta(id) { return this.request('empresa/ofertas.php?id=' + encodeURIComponent(id)); },
  actualizarOferta(id, data) {
    return this.request('empresa/ofertas.php?id=' + encodeURIComponent(id), 'PATCH', data);
  },

  async toggleEstadoReclutador(idUsuario, nuevoEstado) {
    return this.request('empresa/reclutadores.php', 'PATCH', { id_usuario: idUsuario, estado: nuevoEstado });
  },

  async getOfertas() {
    return this.request('empresa/ofertas.php');
  },

  async crearOferta(ofertaData) {
    return this.request('empresa/ofertas.php', 'POST', ofertaData);
  },

  reclutador(resource, method = 'GET', fields = {}) {
    const path = 'reclutador/' + resource + '.php';
    if (method !== 'GET') return this.request(path, method, fields);
    const query = new URLSearchParams(fields);
    return this.request(path + (query.size ? '?' + query : ''));
  },

  // endpoints del modulo administrador
  async getAdminDashboard(categoria = 'all') {
    const qs = categoria && categoria !== 'all' ? `?categoria=${encodeURIComponent(categoria)}` : '';
    return this.request(`admin/dashboard.php${qs}`);
  },

  async getAdminEmpresas(estado = '', q = '') {
    const params = new URLSearchParams();
    if (estado) params.set('estado', estado);
    if (q) params.set('q', q);
    const qs = params.toString() ? `?${params.toString()}` : '';
    return this.request(`admin/empresas.php${qs}`);
  },

  async updateEstadoEmpresa(idEmpresa, estadoVerificacion, motivo = '') {
    return this.request('admin/empresas.php', 'PATCH', {
      id_empresa: idEmpresa,
      estado_verificacion: estadoVerificacion,
      motivo
    });
  },

  async buscarCuentasAdmin(q = '', soloSuspendidas = false) {
    const params = new URLSearchParams();
    if (q) params.set('q', q);
    if (soloSuspendidas) params.set('solo_suspendidas', '1');
    const qs = params.toString() ? `?${params.toString()}` : '';
    return this.request(`admin/cuentas.php${qs}`);
  },

  async toggleEstadoCuentaAdmin(idUsuario, nuevoEstado, motivo = '') {
    return this.request('admin/cuentas.php', 'PATCH', {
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
    return this.request(`admin/catalogos.php${qs}`);
  },

  async crearCatalogoItem(payload) {
    return this.request('admin/catalogos.php', 'POST', payload);
  },

  async actualizarCatalogoItem(payload) {
    return this.request('admin/catalogos.php', 'PATCH', payload);
  },

  async eliminarCatalogoItem(idCatalogoItem) {
    return this.request('admin/catalogos.php', 'DELETE', { id_catalogo_item: idCatalogoItem });
  },

  async getAdminParametros() {
    return this.request('admin/parametros.php');
  },

  async guardarAdminParametros(parametros, motivo) {
    return this.request('admin/parametros.php', 'PUT', { parametros, motivo });
  }
};
