(async () => {
  const stats = document.querySelector('.tm-stats');
  try {
    const response = await fetch('api/public/stats.php', { cache: 'no-store' });
    if (!response.ok) throw new Error();
    const { data } = await response.json();
    const number = new Intl.NumberFormat('es-PE');
    for (const field of stats.querySelectorAll('[data-estadistica]')) {
      field.textContent = number.format(data[field.dataset.estadistica]);
    }
  } catch {
    stats.setAttribute('aria-label', 'Indicadores temporalmente no disponibles');
  }
  document.querySelector('a[href="#acceso-datos"]').addEventListener('click', () => {
    document.getElementById('acceso-datos').open = true;
  });
})();
