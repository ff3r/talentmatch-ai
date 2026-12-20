(async () => {
  const stats = document.querySelector('.tm-stats');
  if (!stats) return;

  const apiMeta = document.querySelector('meta[name="api-base"]')?.content?.trim();
  const base = (apiMeta ? apiMeta.replace(/\/+$/, '') : '/api/v1');

  try {
    const response = await fetch(`${base}/public/stats`, {
      cache: 'no-store',
      headers: { Accept: 'application/json' }
    });
    if (!response.ok) throw new Error();
    const { data } = await response.json();
    const number = new Intl.NumberFormat('es-PE');
    for (const field of stats.querySelectorAll('[data-estadistica]')) {
      const value = data?.[field.dataset.estadistica];
      field.textContent = typeof value === 'number' ? number.format(value) : '—';
    }
  } catch {
    stats.setAttribute('aria-label', 'Indicadores temporalmente no disponibles');
  }

  document.querySelector('a[href="#acceso-datos"]')?.addEventListener('click', () => {
    const item = document.getElementById('acceso-datos');
    if (item) item.open = true;
  });
})();
