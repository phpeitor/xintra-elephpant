(() => {
  "use strict";

  const calendarElement = document.querySelector("#attendance-calendar");
  const userSelect = document.querySelector("#attendance-user");
  const entryButton = document.querySelector("#mark-entry");
  const exitButton = document.querySelector("#mark-exit");
  const activity = document.querySelector("#attendance-activity");
  const emptyState = document.querySelector("#attendance-empty");
  const errorState = document.querySelector("#attendance-error");
  const clock = document.querySelector(".attendance-clock");
  const timeLabel = document.querySelector("#attendance-time");
  const dateLabel = document.querySelector("#attendance-date");
  const serverOffset = Number(clock.dataset.serverTime) - Date.now();
  const timeZone = "America/Lima";
  const timeFormat = new Intl.DateTimeFormat("es-PE", {
    timeZone, hourCycle: "h23", hour: "2-digit", minute: "2-digit", second: "2-digit"
  });
  const dateFormat = new Intl.DateTimeFormat("es-PE", {
    timeZone, weekday: "long", day: "numeric", month: "long", year: "numeric"
  });
  const updateClock = () => {
    const now = new Date(Date.now() + serverOffset);
    timeLabel.dateTime = now.toISOString();
    timeLabel.textContent = timeFormat.format(now);
    dateLabel.textContent = dateFormat.format(now);
  };
  updateClock();
  setInterval(updateClock, 1000);
  document.addEventListener("visibilitychange", updateClock);

  const selfId = document.querySelector("#attendance-self")?.dataset.user;
  let calendar;
  let userChoices;

  const setState = (state, message = "") => {
    emptyState.classList.toggle("hidden", state !== "empty");
    errorState.classList.toggle("hidden", state !== "error");
    if (message) errorState.textContent = message;
  };
  const selectedUser = () => selfId || userChoices?.getValue(true) || "";

  const formatAttendanceDate = (value) => {
    const match = String(value || "").match(/^(\d{4})-(\d{2})-(\d{2})[ T]?(\d{2}):(\d{2}):(\d{2})/);
    return match ? `${match[3]}/${match[2]}/${match[1]} ${match[4]}:${match[5]}:${match[6]}` : value;
  };


  const refreshStatus = () => {
    const id = selectedUser();
    entryButton.disabled = true;
    exitButton.disabled = true;
    if (!id) return;
    fetch(`controller/asistencia.php?action=status&usuario=${encodeURIComponent(id)}`)
      .then((response) => response.json())
      .then((json) => {
        if (!json.ok) throw new Error(json.message);
        if (id !== selectedUser()) return;
        entryButton.disabled = json.estado === "ENTRADA";
        exitButton.disabled = json.estado !== "ENTRADA";
      })
      .catch((error) => alertify.error(error.message));
  };

  const loadActivity = () => {
    const query = selectedUser() ? `&usuario=${encodeURIComponent(selectedUser())}` : "";
    fetch(`controller/asistencia.php?action=activity${query}`)
      .then((response) => response.json())
      .then((json) => {
        if (!json.ok) throw new Error(json.message);
        activity.replaceChildren();
        if (!json.data.length) {
          activity.textContent = "No hay registros recientes.";
          return;
        }
        for (const item of json.data) {
          const entry = item.tipo === "ENTRADA";
          const li = document.createElement("li");
          li.className = "attendance-activity-item " + (entry ? "is-entry" : "is-exit");
          const dot = document.createElement("span");
          dot.className = "attendance-activity-dot";
          const detail = document.createElement("div");
          const type = document.createElement("strong");
          type.textContent = entry ? "Entrada" : "Salida";
          const name = document.createElement("span");
          name.textContent = item.usuario;
          const time = document.createElement("time");
          time.textContent = formatAttendanceDate(item.fecha);
          detail.append(type, name, time);
          if (item.aviso) {
            const warning = document.createElement("strong");
            warning.className = "text-warning";
            warning.textContent = item.aviso;
            detail.append(warning);
          }
          li.append(dot, detail);
          activity.append(li);
        }
      })
      .catch((error) => alertify.error(error.message));
  };

  const mark = (tipo) => {
    const body = new URLSearchParams({ action: "mark", usuario: selectedUser(), tipo });
    entryButton.disabled = true;
    exitButton.disabled = true;
    fetch("controller/asistencia.php", { method: "POST", body })
      .then((response) => response.json())
      .then((json) => {
        if (!json.ok) throw new Error(json.message);
        alertify.success(json.message + " " + formatAttendanceDate(json.data.fecha));
        if (json.data.aviso) alertify.warning(json.data.aviso);
        calendar?.refetchEvents();
        loadActivity();
        refreshStatus();
      })
      .catch((error) => { alertify.error(error.message); refreshStatus(); });
  };

  const loadUsers = () => fetch("controller/asistencia.php?action=users")
    .then((response) => response.json())
    .then((json) => {
      if (!json.ok) throw new Error(json.message);
      json.data.forEach((user) => userSelect.add(new Option(user.nombre, user.id)));
      userChoices = new Choices(userSelect, {
        searchEnabled: true,
        searchPlaceholderValue: "Buscar usuario...",
        itemSelectText: "",
        shouldSort: false,
        allowHTML: false,
      });
    });

  const buildCalendar = () => {
    calendar = new FullCalendar.Calendar(calendarElement, {
      locale: "es", firstDay: 1, initialView: "dayGridMonth", height: "auto", expandRows: true, nowIndicator: true, navLinks: true, dayMaxEvents: 3,
      eventOrder: (a, b) => (a.prioridad ?? 2) - (b.prioridad ?? 2) || a.title.localeCompare(b.title),
      eventOrderStrict: true,
      headerToolbar: { left: "prev,next today", center: "title", right: "dayGridMonth,timeGridWeek,listWeek" },
      buttonText: { today: "Hoy", month: "Mes", week: "Semana", list: "Lista" },
      events: (fetchInfo, successCallback, failureCallback) => {
        const params = new URLSearchParams({ action: "events", start: fetchInfo.startStr, end: fetchInfo.endStr });
        if (selectedUser()) params.set("usuario", selectedUser());
        fetch(`controller/asistencia.php?${params}`)
          .then((response) => response.json())
          .then((json) => {
            if (!json.ok) throw new Error(json.message);
            setState(json.data.length ? "ready" : "empty");
            successCallback(json.data);
          })
          .catch((error) => { setState("error", error.message); failureCallback(error); });
      },
      eventClick: (info) => alertify.message(`${info.event.title}<br>${formatAttendanceDate(info.event.extendedProps.fecha)}`),
    });
    calendar.render();
  };

  userSelect?.addEventListener("change", () => { refreshStatus(); loadActivity(); calendar?.refetchEvents(); });
  entryButton.addEventListener("click", () => mark("ENTRADA"));
  exitButton.addEventListener("click", () => mark("SALIDA"));
  (userSelect ? loadUsers() : Promise.resolve()).then(() => { buildCalendar(); loadActivity(); refreshStatus(); }).catch((error) => setState("error", error.message));
})();
