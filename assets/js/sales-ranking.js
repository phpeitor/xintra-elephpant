window.rankSalesGrowth = function (rows) {
  const ranked = [];
  for (const user of rows) {
    const previous = Number(user.total_anteriores);
    const current = Number(user.total_actual);
    if (!user.mes_anterior || !(previous > 0) || !Number.isFinite(previous) || !Number.isFinite(current)) continue;
    ranked.push({ user, rate: (current - previous) / previous * 100 });
  }
  ranked.sort((a, b) => b.rate - a.rate);
  return new Map(ranked.map(({ user, rate }, index) => {
    const emoji = index === 0 ? '👑' : index === ranked.length - 1 ? '😢'
      : ['😊', '😐', '😡'][Math.min(index - 1, 2)];
    return [user, { rate, emoji, rank: index + 1 }];
  }));
};

window.salesGrowthIcon = function (position, variation = false) {
  const icon = document.createElement(variation ? 'i' : 'span');
  icon.className = variation ? 'ti ti-database-off text-textmuted text-lg' : 'performance-emoji';
  if (!variation) {
    icon.textContent = position?.emoji ?? '🆕';
    if (position) icon.dataset.rank = position.rank;
  }
  icon.title = position ? 'Puesto ' + position.rank + ' por variación porcentual'
    : 'Sin ventas anteriores para calcular la variación';
  icon.setAttribute('role', 'img');
  icon.setAttribute('aria-label', icon.title);
  return icon;
};
