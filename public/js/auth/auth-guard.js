(() => {
  const root = document.documentElement;

  async function validate() {
    root.hidden = true;
    try {
      const result = await ApiClient.me();
      if (!result.success && ![401, 403].includes(result.status)) throw new Error();
      const user = result.data?.usuario;
      const segments = location.pathname.split('/').filter(Boolean);
      const currentSection = segments.at(-2);
      if (!user || AuthService.section(user.rol) !== currentSection) {
        location.replace(ApiClient.appUrl('auth/login'));
        return;
      }
      const name = user.nombre_completo || user.email;
      const label = document.querySelector('.tm-navbar__username');
      const avatar = document.querySelector('#profileDropdownBtn .tm-avatar');
      const [menuName, menuDetail] = document.querySelectorAll('#profileDropdownMenu > div:first-child p');
      if (label) label.textContent = name;
      if (avatar) avatar.textContent = name.trim().split(/\s+/).slice(0, 2).map(word => word[0]).join('').toUpperCase();
      if (menuName) menuName.textContent = name;
      if (menuDetail && (menuDetail.hasAttribute('data-session-email') || menuDetail.textContent.includes('@'))) {
        menuDetail.textContent = user.email;
      }
      root.hidden = false;
    } catch {
      location.replace(ApiClient.appUrl('auth/login?aviso=conexion'));
    }
  }

  validate();
  window.addEventListener('pagehide', () => { root.hidden = true; });
  window.addEventListener('pageshow', event => { if (event.persisted) validate(); });
})();
