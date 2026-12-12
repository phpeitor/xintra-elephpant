(() => {
  "use strict";
  const form = document.getElementById("marks-form");
  const { mes, usuario, tipo } = form.elements;
  const status = document.getElementById("marks-status");
  const exportButton = document.getElementById("marks-export");
  const table = document.getElementById("marks-table");
  const body = table.tBodies[0];
  const endpoint = "controller/reporte_marcaciones.php";
  const panel = document.querySelector(".marks-page");
  const cards = [...panel.querySelectorAll(".marks-card")];
  const feedback = document.getElementById("marks-feedback");
  const matches = (row, kind) => kind === "TARDE" ? Boolean(row.aviso) : !kind || row.tipo === kind;

  function summarize() {
    const [year, month] = mes.value.split("-").map(Number);
    const days = new Date(year, month, 0).getDate();
    const label = new Date(year, month - 1, 1).toLocaleDateString("es-PE", { month: "long", year: "numeric" });
    document.getElementById("marks-period").textContent = label + " · Hora de Lima";
    cards.forEach((card, i) => {
      const daily = Array(days).fill(0);
      let total = 0;
      for (const row of rows) {
        if (!matches(row, card.dataset.kind)) continue;
        daily[Number(row.fecha.slice(8, 10)) - 1]++;
        total++;
      }
      card.querySelector("strong").textContent = total.toLocaleString("es-PE");
      const peak = Math.max(...daily, 1);
      const points = daily.map((n, index) => (160 * index / (days - 1)) + " " + (29 - 26 * n / peak));
      card.querySelector("path").setAttribute("d", "M -3 36 L " + points.join(" L ") + " L 163 36 Z");
      card.disabled = false;
      if (!matchMedia("(prefers-reduced-motion: reduce)").matches) {
        card.querySelector("svg").animate?.([{ clipPath: "inset(0 100% 0 0)" }, { clipPath: "inset(0)" }],
          { duration: 520, delay: i * 65, fill: "backwards", easing: "ease-out" });
      }
    });
  }

  let rows = [];
  let request;

  async function getData(params, signal) {
    const response = await fetch(endpoint + "?" + new URLSearchParams(params), { signal, cache: "no-store" });
    const result = await response.json();
    if (!response.ok || !result.ok) throw new Error(result.message);
    return result.data;
  }

  function render() {
    const filtered = rows.filter(row => matches(row, tipo.value));
    cards.forEach(card => card.setAttribute("aria-pressed", String(card.dataset.kind === tipo.value)));
    feedback.hidden = filtered.length > 0;
    feedback.textContent = filtered.length ? "" : "📭 No hay marcaciones para esta selección.";
    table.parentElement.scrollTop = 0;
    body.replaceChildren();
    const fragment = document.createDocumentFragment();
    for (const row of filtered) {
      const tr = document.createElement("tr");
      const entry = row.tipo === "ENTRADA";
      tr.insertCell().textContent = row.fecha.slice(0, 10).split("-").reverse().join("/");
      tr.insertCell().textContent = row.usuario;
      tr.insertCell().textContent = row.fecha.slice(11);
      const badge = document.createElement("span");
      badge.className = entry ? "marks-badge marks-in" : "marks-badge marks-out";
      badge.textContent = entry ? "Entrada" : "Salida";
      tr.insertCell().append(badge);
      const note = tr.insertCell();
      note.textContent = row.aviso || "—";
      if (row.aviso) note.className = "marks-late";
      fragment.append(tr);
    }
    body.append(fragment);
    status.textContent = filtered.length ? filtered.length + " registros" : "0 registros";
    exportButton.disabled = !filtered.length;
  }

  async function load() {
    request?.abort();
    panel.setAttribute("aria-busy", "true");
    feedback.hidden = false;
    feedback.textContent = "";
    document.getElementById("marks-period").textContent = "";
    cards.forEach(card => {
      card.disabled = true;
      card.querySelector("path").removeAttribute("d");
    });
    request = new AbortController();
    const { signal } = request;
    body.replaceChildren();
    exportButton.disabled = tipo.disabled = true;
    document.querySelectorAll("[data-count]").forEach(el => el.textContent = "—");
    status.textContent = "Consultando marcaciones…";
    try {
      if (!mes.validity.valid || !/^\d{4}-\d{2}$/.test(mes.value)) {
        status.textContent = "Selecciona un mes válido.";
        return;
      }
      if (usuario && usuario.options.length === 1 && !usuario.dataset.loaded) {
        const users = await getData({ action: "users" }, signal);
        users.forEach(user => usuario.add(new Option(user.nombre, user.id)));
        usuario.dataset.loaded = "1";
      }
      const params = { action: "report", mes: mes.value };
      if (usuario?.value) params.usuario = usuario.value;
      rows = await getData(params, signal);
      summarize();
      tipo.disabled = false;
      render();
    } catch (error) {
      if (!signal.aborted) status.textContent = "No se pudo cargar el reporte. Pulsa Actualizar para reintentar.";
    } finally {
      if (!signal.aborted) {
        panel.setAttribute("aria-busy", "false");
        if (tipo.disabled) feedback.textContent = "🔎 Revisa la selección y vuelve a intentarlo.";
      }
    }
  }

  cards.forEach(card => card.addEventListener("click", () => {
    tipo.value = card.dataset.kind;
    render();
  }));
  form.addEventListener("submit", event => { event.preventDefault(); load(); });
  mes.addEventListener("change", load);
  usuario?.addEventListener("change", load);
  tipo.addEventListener("change", render);
  exportButton.addEventListener("click", () => {
    const data = Array.from(table.rows, row => Array.from(row.cells, cell => cell.textContent));
    const book = XLSX.utils.book_new();
    const sheet = XLSX.utils.aoa_to_sheet(data);
    sheet["!cols"] = [15, 36, 13, 16, 48].map(wch => ({ wch }));
    XLSX.utils.book_append_sheet(book, sheet, "Marcaciones");
    XLSX.writeFile(book, "Marcaciones-" + mes.value + ".xlsx");
  });
  load();
})();
