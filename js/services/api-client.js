/**
 * TalentMatch AI - Cliente de Conexión API REST (Backend PHP / MySQL)
 * Conecta los formularios del Frontend con los endpoints PDO de /api/
 */

const ApiClient = {
  // Ruta relativa base para resolver dinámicamente en cualquier subcarpeta
  getBaseUrl() {
    const origin = window.location.origin;
    const pathname = window.location.pathname;
    
    // detectar subdirectorio para resolver ruta relativa de la api
    if (pathname.includes('/auth/') || pathname.includes('/empresa/') || pathname.includes('/reclutador/') || pathname.includes('/postulante/') || pathname.includes('/admin/')) {
      return '../api';
    }
    return 'api';
  },

  /**
   * Verifica si el servidor PHP backend está activo
   */
  async checkHealth() {
    try {
      const res = await fetch(`${this.getBaseUrl()}/db.php`);
      return await res.json();
    } catch (e) {
      return { success: false, message: 'Servidor backend no disponible' };
    }
  },

  /**
   * Petición POST de Login contra MySQL
   */
  async login(email, password) {
    const res = await fetch(`${this.getBaseUrl()}/auth/login.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, password })
    });
    return await res.json();
  },

  /**
   * Activación de cuenta de Reclutador
   */
  async activarCuenta(email, numeroDocumento, password, token = '') {
    const res = await fetch(`${this.getBaseUrl()}/auth/activar-cuenta.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, numero_documento: numeroDocumento, password, token })
    });
    return await res.json();
  },

  /**
   * Obtener equipo de reclutadores de MySQL
   */
  async getReclutadores(idEmpresa = 1) {
    const res = await fetch(`${this.getBaseUrl()}/empresa/reclutadores.php?id_empresa=${idEmpresa}`);
    return await res.json();
  },

  /**
   * Guardar invitación de reclutador en MySQL
   */
  async invitarReclutador(nombre, email, cargo = 'Reclutador', idEmpresa = 1) {
    const res = await fetch(`${this.getBaseUrl()}/empresa/reclutadores.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ nombre, email, cargo, id_empresa: idEmpresa })
    });
    return await res.json();
  },

  /**
   * Cambiar estado de reclutador en MySQL (activo / inactivo)
   */
  async toggleEstadoReclutador(idUsuario, nuevoEstado) {
    const res = await fetch(`${this.getBaseUrl()}/empresa/reclutadores.php`, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id_usuario: idUsuario, estado: nuevoEstado })
    });
    return await res.json();
  },

  /**
   * Obtener ofertas laborales de MySQL
   */
  async getOfertas(idEmpresa = 1) {
    const res = await fetch(`${this.getBaseUrl()}/empresa/ofertas.php?id_empresa=${idEmpresa}`);
    return await res.json();
  },

  /**
   * Crear oferta laboral en MySQL con transacción
   */
  async crearOferta(ofertaData) {
    const res = await fetch(`${this.getBaseUrl()}/empresa/ofertas.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(ofertaData)
    });
    return await res.json();
  },

  /**
   * Obtener candidatos de MySQL
   */
  async getCandidatos() {
    const res = await fetch(`${this.getBaseUrl()}/reclutador/candidatos.php`);
    return await res.json();
  },

  // endpoints del modulo administrador
  async getAdminDashboard(categoria = 'all') {
    const qs = categoria && categoria !== 'all' ? `?categoria=${encodeURIComponent(categoria)}` : '';
    const res = await fetch(`${this.getBaseUrl()}/admin/dashboard.php${qs}`);
    return await res.json();
  },

  async getAdminEmpresas(estado = '', q = '') {
    const params = new URLSearchParams();
    if (estado) params.set('estado', estado);
    if (q) params.set('q', q);
    const qs = params.toString() ? `?${params.toString()}` : '';
    const res = await fetch(`${this.getBaseUrl()}/admin/empresas.php${qs}`);
    return await res.json();
  },

  async updateEstadoEmpresa(idEmpresa, estadoVerificacion, motivo = '') {
    const res = await fetch(`${this.getBaseUrl()}/admin/empresas.php`, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        id_empresa: idEmpresa,
        estado_verificacion: estadoVerificacion,
        motivo
      })
    });
    return await res.json();
  },

  async buscarCuentasAdmin(q = '', soloSuspendidas = false) {
    const params = new URLSearchParams();
    if (q) params.set('q', q);
    if (soloSuspendidas) params.set('solo_suspendidas', '1');
    const qs = params.toString() ? `?${params.toString()}` : '';
    const res = await fetch(`${this.getBaseUrl()}/admin/cuentas.php${qs}`);
    return await res.json();
  },

  async toggleEstadoCuentaAdmin(idUsuario, nuevoEstado, motivo = '') {
    const res = await fetch(`${this.getBaseUrl()}/admin/cuentas.php`, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        id_usuario: idUsuario,
        estado: nuevoEstado,
        motivo
      })
    });
    return await res.json();
  },

  async getAdminCatalogos(categoria = '', soloActivos = false, estado = '') {
    const params = new URLSearchParams();
    if (categoria) params.set('categoria', categoria);
    if (soloActivos) params.set('solo_activos', '1');
    if (estado) params.set('estado', estado);
    const qs = params.toString() ? `?${params.toString()}` : '';
    const res = await fetch(`${this.getBaseUrl()}/admin/catalogos.php${qs}`);
    return await res.json();
  },

  async crearCatalogoItem(payload) {
    const res = await fetch(`${this.getBaseUrl()}/admin/catalogos.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    return await res.json();
  },

  async actualizarCatalogoItem(payload) {
    const res = await fetch(`${this.getBaseUrl()}/admin/catalogos.php`, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    return await res.json();
  },

  async eliminarCatalogoItem(idCatalogoItem) {
    const res = await fetch(`${this.getBaseUrl()}/admin/catalogos.php`, {
      method: 'DELETE',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id_catalogo_item: idCatalogoItem })
    });
    return await res.json();
  },

  async getAdminParametros() {
    const res = await fetch(`${this.getBaseUrl()}/admin/parametros.php`);
    return await res.json();
  },

  async guardarAdminParametros(parametros, motivo) {
    const res = await fetch(`${this.getBaseUrl()}/admin/parametros.php`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ parametros, motivo })
    });
    return await res.json();
  }
};

window.ApiClient = ApiClient;
