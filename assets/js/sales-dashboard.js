(() => {
  'use strict';

  const byId = id => document.getElementById(id);
  const status = byId('home-status');
  const period = byId('sales-period');
  const refresh = byId('home-refresh');
  const users = byId('home-users');
  const number = value => Number(value).toLocaleString('es-PE');
  const money = value => 'S/ ' + Number(value).toLocaleString('es-PE', {
    minimumFractionDigits: 2, maximumFractionDigits: 2
  });
  const sum = (rows, key) => rows.reduce((total, row) => total + Number(row[key] || 0), 0);
  const month = key => new Date(key + '-01T12:00:00').toLocaleDateString('es-PE', {
    month: 'short', year: '2-digit'
  });
  const charts = new Map();
  const primary = 'rgb(' + getComputedStyle(document.documentElement).getPropertyValue('--primary-rgb') + ')';
  const colors = [primary, '#e354d4', '#ff5d9f', '#ff8e6f', '#ffc76f', '#63c0de'];
  let sales = [];
  let currentMonth;

  // Misma convención de variación que analytics-reporte.js.
  function variation(current, previous) {
    if (previous > 0) return (current - previous) / previous * 100;
    return current > 0 ? 100 : 0;
  }

  function change(element, current, previous, rate = previous > 0 ? variation(current, previous) : null) {
    element.dataset.trend = rate > 0 ? 'up' : rate < 0 ? 'down' : 'flat';
    element.textContent = rate === null ? 'Sin base' :
      (rate > 0 ? '+' : '') + rate.toFixed(1) + '%';
  }

  async function draw(id, options) {
    const target = byId(id);
    charts.get(id)?.destroy();
    charts.delete(id);
    target.replaceChildren();
    target.removeAttribute('aria-busy');
    if (!options) {
      target.textContent = 'Sin actividad en este período';
      return;
    }
    try {
      const chart = new ApexCharts(target, {
        colors,
        dataLabels: { enabled: false },
        legend: { position: 'bottom', labels: { colors: 'currentColor' } },
        ...options,
        chart: {
          toolbar: { show: false }, fontFamily: 'inherit', foreColor: '#8694a8',
          animations: { enabled: false }, ...options.chart
        }
      });
      charts.set(id, chart);
      await chart.render();
    } catch (error) {
      target.textContent = 'No se pudo mostrar el gráfico.';
      console.error(error);
    }
  }

  function showSales() {
    const [year, monthNumber] = currentMonth.split('-').map(Number);
    const count = Number(period.value);
    const keys = Array.from({ length: count }, (_, i) =>
      new Date(Date.UTC(year, monthNumber - count + i, 1)).toISOString().slice(0, 7));
    const rows = keys.map(key => sales.find(row => row.mes === key));
    byId('sales-sum').textContent = money(sum(rows.filter(Boolean), 'total'));
    const values = key => rows.map(row => Number(row?.[key] || 0));
    draw('sales-overview', rows.some(Boolean) && {
      // La barra define el área de cada mes para el tooltip compartido.
      chart: { type: 'bar', height: 322 },
      colors: [primary, '#12be98', '#e354d4'],
      series: [
        { name: 'Total', type: 'column', data: values('total') },
        { name: 'Servicios', type: 'area', data: values('servicio') },
        { name: 'Productos', type: 'line', data: values('producto') }
      ],
      plotOptions: { bar: { columnWidth: '29%', borderRadius: 4 } },
      stroke: { width: [0, 3, 3], curve: 'smooth' },
      fill: { opacity: [.96, .12, 1] },
      grid: { strokeDashArray: 4, borderColor: '#8899aa30' },
      xaxis: { categories: keys.map(month), labels: { hideOverlappingLabels: true } },
      yaxis: { labels: { formatter: value => 'S/ ' + number(Math.round(value)) } },
      tooltip: { shared: true, intersect: false, y: { formatter: money } }
    });
  }

  function message(text) {
    users.replaceChildren();
    const cell = users.insertRow().insertCell();
    cell.colSpan = 6;
    cell.textContent = text;
  }

  function amount(row, value, date) {
    const cell = row.insertCell();
    cell.textContent = date ? money(value) : '—';
    if (date) {
      const label = document.createElement('small');
      label.textContent = month(date);
      cell.append(label);
    }
  }

  function showRanking(rows) {
    const list = byId('home-ranking');
    list.replaceChildren();
    const leaders = rows.filter(user => Number(user.total_actual) > 0)
      .sort((a, b) => b.total_actual - a.total_actual).slice(0, 3);
    if (!leaders.length) list.textContent = 'Sin ventas registradas';
    leaders.forEach((user, index) => {
      const item = document.createElement('li');
      const name = document.createElement('span');
      const value = document.createElement('b');
      name.textContent = ['🥇 ', '🥈 ', '🥉 '][index] + user.usuario;
      value.textContent = money(user.total_actual);
      item.append(name, value);
      list.append(item);
    });
  }

  function showUsers(rows) {
    showRanking(rows);
    users.replaceChildren();
    if (!rows.length) message('No hay usuarios con actividad.');
    const ranked = rows.map(user => ({
      user,
      rate: variation(Number(user.total_actual || 0), Number(user.total_anteriores || 0))
    })).sort((a, b) => b.rate - a.rate);
    const positions = new Map(ranked.map(({ user, rate }, index) => {
      const emoji = index === 0 ? '👑' : index === ranked.length - 1 ? '😢'
        : ['😊', '😐', '😡'][Math.min(index - 1, 2)];
      return [user, { rate, emoji, rank: index + 1 }];
    }));
    for (const user of rows) {
      const { rate, emoji, rank } = positions.get(user);
      const row = users.insertRow();
      const name = row.insertCell();
      const mood = document.createElement('span');
      mood.className = 'performance-emoji';
      mood.dataset.rank = rank;
      mood.title = 'Puesto ' + rank + ' por variación porcentual';
      mood.setAttribute('role', 'img');
      mood.setAttribute('aria-label', mood.title);
      mood.textContent = emoji;
      name.append(mood, ' ', String(user.usuario));
      row.insertCell().textContent = number(user.tickets_actuales);
      row.insertCell().textContent = number(user.items_actuales);
      amount(row, user.total_actual, user.mes_actual);
      amount(row, user.total_anteriores, user.mes_anterior);
      const badge = document.createElement('span');
      change(badge, user.total_actual, user.total_anteriores, rate);
      row.insertCell().append(badge);
    }

    const total = sum(rows, 'total_actual');
    const items = sum(rows, 'items_actuales');
    const comparable = rows.every(user => user.mes_anterior);
    byId('team-sum').textContent = money(total);
    change(byId('team-change'), total, comparable && sum(rows, 'total_anteriores'));
    change(byId('item-change'), items, comparable && sum(rows, 'items_anteriores'));

    const active = rows.filter(user => user.items_actuales > 0);
    const labels = active.slice(0, 5).map(user => String(user.usuario));
    const series = active.slice(0, 5).map(user => Number(user.items_actuales));
    if (active.length > 5) {
      labels.push('Otros');
      series.push(sum(active.slice(5), 'items_actuales'));
    }
    draw('orders', series.length && {
      chart: { type: 'donut', height: 290 },
      labels, series,
      stroke: { width: 2 },
      plotOptions: { pie: { donut: {
        size: '74%',
        labels: {
          show: true,
          total: { show: true, label: 'Ítems', formatter: () => number(items) }
        }
      } } },
      tooltip: { y: { formatter: value => number(value) + ' ítems' } }
    });
  }

  const panel = document.querySelector('.home-panel');

  async function load(manual = false) {
    if (refresh.disabled) return;
    const minimum = manual ? new Promise(resolve => setTimeout(resolve, 700)) : null;
    if (manual) panel.classList.add('is-refreshing');
    panel.setAttribute('aria-busy', 'true');
    refresh.disabled = true;
    status.textContent = 'Actualizando indicadores…';
    try {
      const response = await fetch('controller/dashboard/apx_contadores.php', { cache: 'no-store' });
      if (!response.ok) throw new Error(response.status);
      const data = await response.json();
      const counters = data.contadores?.[0];
      if (!counters) throw new Error('Faltan indicadores');
      const now = new Date();
      currentMonth = now.toLocaleDateString('sv-SE', { timeZone: 'America/Lima' }).slice(0, 7);
      sales = data.grafico || [];
      byId('total_producto').textContent = number(counters.total_productos);
      byId('total_servicio').textContent = number(counters.total_servicios);
      byId('total_usuario').textContent = number(counters.total_personal);
      byId('total_ticket').textContent = number(counters.total_pedidos);
      showSales();
      showUsers(data.versus || []);
      period.disabled = false;
      await minimum;
      status.textContent = 'Actualizado el ' + now.toLocaleString('es-PE', {
        timeZone: 'America/Lima', dateStyle: 'medium', timeStyle: 'short'
      });
    } catch (error) {
      console.error(error);
      await minimum;
      status.textContent = 'No se pudo actualizar. Vuelve a intentarlo.';
      if (period.disabled) {
        message('Información no disponible');
        byId('home-ranking').textContent = 'Información no disponible';
        for (const id of ['sales-overview', 'orders']) {
          byId(id).removeAttribute('aria-busy');
          byId(id).textContent = 'Información no disponible';
        }
      }
    } finally {
      panel.classList.remove('is-refreshing');
      panel.setAttribute('aria-busy', 'false');
      refresh.disabled = false;
    }
  }

  period.addEventListener('change', showSales);
  refresh.addEventListener('click', () => load(true));
  load();
})();
