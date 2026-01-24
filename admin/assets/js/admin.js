(function(){
  const themeKey = 'fds_admin_theme';
  const root = document.documentElement;

  function applyTheme(t){
    if(t === 'light') root.setAttribute('data-theme','light');
    else root.removeAttribute('data-theme');
  }

  applyTheme(localStorage.getItem(themeKey) || 'dark');

  const btn = document.querySelector('[data-toggle-theme]');
  if(btn){
    btn.addEventListener('click', function(){
      const next = (localStorage.getItem(themeKey) || 'dark') === 'dark' ? 'light' : 'dark';
      localStorage.setItem(themeKey, next);
      applyTheme(next);
    });
  }

  async function refreshStats(){
    const el = document.querySelector('[data-live-stats]');
    if(!el) return;

    try{
      const res = await fetch('api/stats.php', {credentials:'same-origin'});
      const json = await res.json();
      if(!json.ok) return;

      const s = json.data;
      document.querySelector('[data-kpi="orders_today"]').textContent = s.orders_today;
      document.querySelector('[data-kpi="revenue_today"]').textContent = s.revenue_today_formatted;
      document.querySelector('[data-kpi="active_drivers"]').textContent = s.active_drivers;
      document.querySelector('[data-kpi="pending_orders"]').textContent = s.pending_orders;

      if(window.Chart && window.__salesChart){
        window.__salesChart.data.labels = s.sales.labels;
        window.__salesChart.data.datasets[0].data = s.sales.values;
        window.__salesChart.update();
      }
    }catch(e){
      // ignore
    }
  }

  refreshStats();
  setInterval(refreshStats, 5000);
})();
