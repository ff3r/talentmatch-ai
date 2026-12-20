const AuthService = {
  section(role) {
    return { empresa: 'empresa', reclutador: 'reclutador', postulante: 'postulante', administrador: 'admin' }[role];
  },

  async logout(button) {
    button.disabled = true;
    try {
      const response = await ApiClient.logout();
      if (response.success || response.status === 401) {
        location.replace(ApiClient.appUrl('auth/login'));
        return;
      }
      window.alert(response.message);
    } catch {
      window.alert('No se pudo confirmar el cierre de sesión. Vuelve a intentarlo.');
    } finally {
      button.disabled = false;
    }
  }
};

document.addEventListener('click', event => {
  const button = event.target.closest('[data-logout]');
  if (button) AuthService.logout(button);
});
