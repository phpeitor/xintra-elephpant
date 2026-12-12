(function () {
  "use strict";

  const byId = (id) => document.getElementById(id);
  const routeInfo = {
    "home.php": { category: "Inicio", description: "Indicadores y resumen del negocio", icon: "ri-dashboard-3-line", aliases: "inicio panel dashboard resumen principal" },
    "usuarios.php": { category: "Equipo", description: "Usuarios, roles y accesos", icon: "ri-team-line", aliases: "usuarios personal empleados staff equipo" },
    "asistencia.php": { category: "Equipo", description: "Entradas, salidas y asistencia", icon: "ri-calendar-check-line", aliases: "asistencia horarios marcación entrada salida" },
    "clientes.php": { category: "Clientes", description: "Consulta y administra clientes", icon: "ri-user-heart-line", aliases: "cliente contactos compradores" },
    "categorias.php": { category: "Catálogo", description: "Categorías de productos y servicios", icon: "ri-price-tag-3-line", aliases: "categorías rubros" },
    "items.php": { category: "Catálogo", description: "Productos, servicios e inventario", icon: "ri-box-3-line", aliases: "items artículos productos servicios inventario stock" },
    "tickets.php": { category: "Ventas", description: "Consulta y registra ventas", icon: "ri-receipt-line", aliases: "ventas ticket comprobantes boletas facturas" },
    "reporte.php": { category: "Análisis", description: "Indicadores y reportes del negocio", icon: "ri-bar-chart-box-line", aliases: "reportes estadísticas analítica analytics" },
    "compras.php": { category: "Compras", description: "Historial y recepción de compras", icon: "ri-shopping-bag-3-line", aliases: "compras historial proveedores abastecimiento" },
    "proveedores.php": { category: "Compras", description: "Consulta y administra proveedores", icon: "ri-truck-line", aliases: "proveedor compras abastecimiento" },
    "sucursal.php": { category: "Administración", description: "Sucursales, configuración y cuotas", icon: "ri-building-4-line", aliases: "sucursal sucursales sedes locales" },
    "profile.php": { category: "Cuenta", description: "Perfil y datos personales", icon: "ri-account-circle-line", aliases: "perfil cuenta" },
    "horario.php": { category: "Equipo", description: "Configura los horarios de trabajo", icon: "ri-time-line", aliases: "horario turnos asistencia" },
  };

  const boot = () => {
    const backdrop = byId("global-search-backdrop");
    const dialog = byId("global-search-dialog");
    const input = byId("global-search-input");
    const resultList = byId("global-search-results");
    const headerInput = byId("header-search");
    if (!backdrop || !dialog || !input || !resultList) return;

    const resultLabel = byId("global-search-results-label");
    const resultCount = byId("global-search-count");
    const emptyState = byId("global-search-empty");
    const emptyTitle = byId("global-search-empty-title");
    const emptyCopy = byId("global-search-empty-copy");
    const liveRegion = byId("global-search-live");
    const navItems = collectNavigation();
    const shortcuts = collectShortcuts(navItems);
    const catalog = [...navItems, ...shortcuts];
    let currentResults = [];
    let activeIndex = -1;
    let returnFocus = null;

    function normalize(value) {
      return String(value || "")
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .toLocaleLowerCase("es")
        .replace(/[^a-z0-9]+/g, " ")
        .trim();
    }

    function collectNavigation() {
      const seen = new Set();
      return [...document.querySelectorAll(".main-menu a.side-menu__item[href]")]
        .map((link) => {
          const href = link.getAttribute("href") || "";
          if (!href || href.startsWith("javascript:") || href === "#") return null;
          const url = new URL(href, window.location.href);
          const route = url.pathname.split("/").pop() || "";
          const title = link.textContent.replace(/\s+/g, " ").trim();
          if (!title || !route || seen.has(route)) return null;
          seen.add(route);
          const meta = routeInfo[route] || {};
          return {
            id: route,
            title,
            description: meta.description || `Abrir ${title.toLocaleLowerCase("es")}`,
            category: meta.category || "Módulo",
            icon: meta.icon || "ri-arrow-right-up-line",
            aliases: meta.aliases || "",
            href: url.href,
            kind: "Página",
          };
        })
        .filter(Boolean);
    }

    function collectShortcuts(pages) {
      const visible = new Set(pages.map((page) => page.id));
      const shortcutsByPage = {
        "clientes.php": [
          ["add_cliente.php", "Registrar cliente", "Crear un nuevo cliente", "ri-user-add-line", "nuevo alta agregar"],
        ],
        "items.php": [
          ["add_item.php", "Registrar producto o servicio", "Agregar un artículo al catálogo", "ri-add-box-line", "nuevo alta agregar artículo servicio"],
        ],
        "categorias.php": [
          ["add_categoria.php", "Crear categoría", "Organizar productos y servicios", "ri-folder-add-line", "nueva agregar rubro"],
        ],
        "tickets.php": [
          ["add_ticket.php", "Registrar venta", "Iniciar un nuevo ticket", "ri-add-circle-line", "nueva venta ticket comprobante"],
        ],
        "usuarios.php": [
          ["add_usuario.php", "Agregar usuario", "Invitar o registrar a una persona", "ri-user-add-line", "nuevo usuario personal empleado"],
        ],
        "compras.php": [
          ["crear_compra.php", "Registrar compra", "Agregar una factura de proveedor", "ri-file-add-line", "nueva factura proveedor compra"],
        ],
      };
      const actions = [];
      Object.entries(shortcutsByPage).forEach(([requiredRoute, entries]) => {
        if (!visible.has(requiredRoute)) return;
        entries.forEach(([route, title, description, icon, aliases]) => {
          actions.push({
            id: `action:${route}`,
            title,
            description,
            category: "Acceso directo",
            icon,
            aliases,
            href: new URL(route, window.location.href).href,
            kind: "Acción",
          });
        });
      });
      return actions;
    }

    function scoreResult(item, query, tokens) {
      const title = normalize(item.title);
      const searchable = normalize(`${item.title} ${item.description} ${item.category} ${item.aliases}`);
      let score = 0;
      if (title === query) score += 120;
      else if (title.startsWith(query)) score += 85;
      else if (title.includes(query)) score += 60;
      else if (searchable.includes(query)) score += 35;
      const matchedTokens = tokens.filter((token) => searchable.includes(token));
      if (matchedTokens.length !== tokens.length) return 0;
      score += matchedTokens.length * 12;
      if (item.kind === "Página") score += 2;
      return score;
    }

    function recentIds() {
      try {
        const value = JSON.parse(window.localStorage.getItem("xintra-global-search-recent") || "[]");
        return Array.isArray(value) ? value : [];
      } catch (_) {
        return [];
      }
    }

    function updateRecent(item) {
      try {
        const next = [item.id, ...recentIds().filter((id) => id !== item.id)].slice(0, 5);
        window.localStorage.setItem("xintra-global-search-recent", JSON.stringify(next));
      } catch (_) { /* Recent pages are an optional convenience. */ }
    }

    function defaultResults() {
      const byId = new Map(catalog.map((item) => [item.id, item]));
      const recent = recentIds().map((id) => byId.get(id)).filter(Boolean);
      const priorities = ["home.php", "items.php", "tickets.php", "clientes.php", "compras.php", "reporte.php"];
      const quick = priorities.map((id) => byId.get(id)).filter(Boolean);
      const combined = [...recent, ...quick, ...catalog].filter((item, index, all) => all.findIndex((candidate) => candidate.id === item.id) === index);
      return combined.slice(0, 8);
    }

    function makeOption(item, index) {
      const li = document.createElement("li");
      li.className = "global-search-option";
      li.id = `global-search-option-${index}`;
      li.setAttribute("role", "option");
      li.setAttribute("aria-selected", String(index === activeIndex));
      if (index === activeIndex) li.classList.add("is-active");

      const button = document.createElement("button");
      button.type = "button";
      button.tabIndex = -1;
      button.innerHTML = `<span class="global-search-option-icon"><i class="${item.icon}" aria-hidden="true"></i></span><span class="global-search-option-copy"><span class="global-search-option-title"></span><span class="global-search-option-description"></span></span><span class="global-search-option-category"></span>`;
      button.querySelector(".global-search-option-title").textContent = item.title;
      button.querySelector(".global-search-option-description").textContent = item.description;
      button.querySelector(".global-search-option-category").textContent = item.category;
      button.addEventListener("mouseenter", () => setActive(index));
      button.addEventListener("click", () => navigate(item));
      li.appendChild(button);
      return li;
    }

    function setActive(index) {
      if (!currentResults.length) return;
      activeIndex = (index + currentResults.length) % currentResults.length;
      [...resultList.children].forEach((node, childIndex) => {
        const active = childIndex === activeIndex;
        node.classList.toggle("is-active", active);
        node.setAttribute("aria-selected", String(active));
      });
      const option = byId(`global-search-option-${activeIndex}`);
      if (option) {
        input.setAttribute("aria-activedescendant", option.id);
        option.scrollIntoView({ block: "nearest" });
      }
    }

    function render() {
      const raw = input.value.trim();
      const query = normalize(raw);
      const tokens = query.split(/\s+/).filter(Boolean);
      resultLabel.textContent = query ? "Resultados" : (recentIds().length ? "Recientes y accesos rápidos" : "Accesos rápidos");
      if (!query) currentResults = defaultResults();
      else currentResults = catalog
        .map((item) => ({ item, score: scoreResult(item, query, tokens) }))
        .filter((entry) => entry.score > 0)
        .sort((a, b) => b.score - a.score || a.item.title.localeCompare(b.item.title, "es"))
        .slice(0, 8)
        .map((entry) => entry.item);

      resultList.replaceChildren();
      activeIndex = currentResults.length ? 0 : -1;
      currentResults.forEach((item, index) => resultList.appendChild(makeOption(item, index)));
      const empty = currentResults.length === 0;
      resultList.hidden = empty;
      emptyState.hidden = !empty;
      emptyTitle.textContent = raw ? "No encontramos resultados" : "No hay accesos disponibles";
      emptyCopy.textContent = raw ? "Prueba con otra palabra o busca por módulo." : "No hay páginas disponibles para tu usuario.";
      resultCount.textContent = currentResults.length ? `${currentResults.length} ${currentResults.length === 1 ? "resultado" : "resultados"}` : "";
      input.setAttribute("aria-expanded", String(!empty));
      if (activeIndex >= 0) input.setAttribute("aria-activedescendant", `global-search-option-${activeIndex}`);
      else input.removeAttribute("aria-activedescendant");
      liveRegion.textContent = empty ? "No hay resultados" : `${currentResults.length} resultados disponibles`;
    }

    function open(query = "", trigger = document.activeElement) {
      returnFocus = trigger;
      backdrop.hidden = false;
      document.body.classList.add("global-search-open");
      input.value = query;
      render();
      window.requestAnimationFrame(() => {
        input.focus();
        if (query) input.setSelectionRange(query.length, query.length);
      });
    }

    function close() {
      if (backdrop.hidden) return;
      backdrop.hidden = true;
      document.body.classList.remove("global-search-open");
      input.setAttribute("aria-expanded", "false");
      input.removeAttribute("aria-activedescendant");
      const focusTarget = returnFocus === headerInput ? byId("header-search-open") : returnFocus;
      if (focusTarget && typeof focusTarget.focus === "function" && document.contains(focusTarget)) focusTarget.focus();
    }

    function navigate(item) {
      updateRecent(item);
      window.location.assign(item.href);
    }

    headerInput?.addEventListener("click", () => open(headerInput.value, headerInput));
    headerInput?.addEventListener("focus", () => open(headerInput.value, headerInput));
    byId("header-search-open")?.addEventListener("click", (event) => open("", event.currentTarget));
    byId("header-search-mobile-trigger")?.addEventListener("click", (event) => open("", event.currentTarget));
    byId("global-search-close").addEventListener("click", close);
    backdrop.addEventListener("mousedown", (event) => { if (event.target === backdrop) close(); });
    input.addEventListener("input", render);
    input.addEventListener("keydown", (event) => {
      if (event.key === "ArrowDown") { event.preventDefault(); setActive(activeIndex + 1); }
      else if (event.key === "ArrowUp") { event.preventDefault(); setActive(activeIndex - 1); }
      else if (event.key === "Enter" && activeIndex >= 0) { event.preventDefault(); navigate(currentResults[activeIndex]); }
      else if (event.key === "Escape") { event.preventDefault(); close(); }
      else if (event.key === "Tab") {
        const focusable = [...dialog.querySelectorAll("button:not([disabled]), input:not([disabled])")];
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
      }
    });

    document.addEventListener("keydown", (event) => {
      const target = event.target;
      const typing = target instanceof HTMLElement && (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName));
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k") {
        event.preventDefault();
        if (backdrop.hidden) open();
        else input.focus();
      } else if (!typing && !event.ctrlKey && !event.metaKey && !event.altKey && event.key === "/") {
        event.preventDefault();
        open();
      } else if (!backdrop.hidden && event.key === "Escape") {
        event.preventDefault();
        close();
      }
    });
  };

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot, { once: true });
  else boot();
})();
