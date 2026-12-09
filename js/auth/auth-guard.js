(() => {
  const root = document.documentElement;

  async function validate() {
    root.hidden = true;
    try {
      const result = await ApiClient.me();
      if (!result.success && ![401, 403].includes(result.status)) throw new Error();
      const user = result.data?.usuario;
      if (!user || AuthService.section(user.rol) !== location.pathname.split('/').at(-2)) {
        location.replace('../auth/login.html');
        return;
      }
      const name = user.nombre_completo || user.email;
      const label = document.querySelector('.tm-navbar__username');
      const avatar = document.querySelector('#profileDropdownBtn .tm-avatar');
      const [menuName, menuDetail] = document.querySelectorAll('#profileDropdownMenu > div:first-child p');
      if (label) label.textContent = name;
      if (avatar) avatar.textContent = name.trim().split(/\s+/).slice(0, 2).map(word => word[0]).join('').toUpperCase();
      if (menuName) menuName.textContent = name;
      if (menuDetail && (menuDetail.hasAttribute('data-session-email') || menuDetail.textContent.includes('@'))) menuDetail.textContent = user.email;
      root.hidden = false;
    } catch {
      location.replace('../auth/login.html?aviso=conexion');
    }
  }

  validate();
  window.addEventListener('pagehide', () => { root.hidden = true; });
  window.addEventListener('pageshow', event => { if (event.persisted) validate(); });
})();
