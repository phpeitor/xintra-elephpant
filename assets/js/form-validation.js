(function () {
  "use strict";

  const escapeHtml = (value) => String(value ?? "").replace(/[&<>"']/g, (character) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
  }[character]));

  const ruleDefs = {
    required: (el) => {
      if (el.type === "checkbox") return el.checked || "Este campo es obligatorio.";
      if (el.type === "radio") {
        const group = el.name;
        const anyChecked = !!el.form.querySelector(`input[type="radio"][name="${group}"]:checked`);
        return anyChecked || "Selecciona una opción.";
      }
      return (el.value || "").trim() ? true : "Este campo es obligatorio.";
    },
    email:   (el) => /\S+@\S+\.\S+/.test((el.value || "").trim()) || "Correo inválido.",
    numeric: (el) => /^-?\d+(\.\d+)?$/.test((el.value || "").trim()) || "Solo números (o decimales).",
    min:     (n)  => (el) => ((el.value || "").trim().length >= +n) || `Mínimo ${n} caracteres.`,
    max:     (n)  => (el) => ((el.value || "").trim().length <= +n) || `Máximo ${n} caracteres.`,
    length:  (n)  => (el) => ((el.value || "").trim().length === +n) || `Debe tener ${n} caracteres.`,
 
  };

  function findErrorEl(el) {
    const key = el.type === "radio" ? el.name : (el.id || el.name);
    if (!key) return null;
    return el.form.querySelector(`[data-error-for="${CSS.escape(key)}"]`);
  }

  function setError(el, message) {
    const errorEl = findErrorEl(el);
    el.setAttribute("aria-invalid", "true");
    el.classList.add("ring-1", "ring-red-500", "focus:ring-red-500");
    if (errorEl) {
      errorEl.textContent = message || "";
      errorEl.classList.toggle("hidden", !message);
    }
    el.setCustomValidity(message || "");
  }

  function clearError(el) {
    const errorEl = findErrorEl(el);
    el.removeAttribute("aria-invalid");
    el.classList.remove("ring-1", "ring-red-500", "focus:ring-red-500");
    if (errorEl) {
      errorEl.textContent = "";
      errorEl.classList.add("hidden");
    }
    el.setCustomValidity("");
  }

  function validateElement(el) {
    const raw = (el.getAttribute("data-rules") || "").trim();
    if (!raw) { clearError(el); return true; }

    const parts = raw.split("|").map(s => s.trim()).filter(Boolean);

    for (const part of parts) {
      const [name, arg] = part.split(":");
      const def = ruleDefs[name];
      if (!def) continue;

      const fn = typeof def === "function" && arg === undefined ? def : def(arg);

      const res = fn(el);
      const ok = res === true;
      if (!ok) {
        const msg = typeof res === "string" ? res : "Valor inválido.";
        setError(el, msg);
        return false;
      }
    }

    clearError(el);
    return true;
  }

  function validateForm(form) {
    const controls = Array.from(form.querySelectorAll("[data-rules]"));
    let ok = true;
    for (const el of controls) {
      if (el.type === "radio") {
        const firstInGroup = form.querySelector(`input[type="radio"][name="${el.name}"]`);
        if (el !== firstInGroup) continue;
      }
      ok = validateElement(el) && ok;
    }
    return ok;
  }
  
  function attachToForm(form) {
    form.addEventListener("submit", (e) => {
      const ok = validateForm(form);
      if (!ok) {
        e.preventDefault();
        const firstInvalid = form.querySelector("[aria-invalid='true']");
        firstInvalid?.scrollIntoView({ behavior: "smooth", block: "center" });
        form.reportValidity?.();
      }
    });

    form.addEventListener("input", (e) => {
      const el = e.target;
      if (!(el instanceof HTMLElement)) return;
      if (!el.matches("[data-rules]")) return;

      if (el.type === "radio") {
        const firstInGroup = form.querySelector(`input[type="radio"][name="${el.name}"]`);
        validateElement(firstInGroup);
      } else {
        validateElement(el);
      }
    });

    form.addEventListener("change", (e) => {
      const el = e.target;
      if (!(el instanceof HTMLElement)) return;
      if (el.matches("[data-rules]")) validateElement(el);
    });
  }

  async function cargarUsuario(hash) {
    try {
      const res = await fetch(`controller/get_usuario.php?hash=${hash}`);
      const json = await res.json();

      if (!json.ok) {
        alertify.error(json.message || "Usuario no encontrado");
        return;
      }

      const u = json.data;
      document.querySelector('#firstName').value = u.NOMBRES || '';
      document.querySelector('#lastName').value = u.APELLIDOS || '';
      document.querySelector('#documento').value = u.DOC || '';
      document.querySelector('#email').value = u.EMAIL || '';
      document.querySelector('#phone').value = u.TLF || '';

      document.querySelectorAll('input[name="sexo"]').forEach(r => {
        r.checked = parseInt(r.value) === parseInt(u.SEXO);
      });

      const toggle = document.querySelector('#estadoToggle');
      const estadoInput = document.querySelector('#estadoInput');

      if (toggle && estadoInput) {
        if (parseInt(u.IDESTADO) === 1) {
          toggle.classList.add('on');
          estadoInput.value = '1';
        } else {
          toggle.classList.remove('on');
          estadoInput.value = '0';
        }
      }

      inicializarToggle();

    } catch (err) {
      console.error("❌ Error al cargar usuario:", err);
    }
  }

  async function cargarCliente(hash) {
    try {
      const res = await fetch(`controller/get_cliente.php?hash=${hash}`);
      const json = await res.json();

      if (!json.ok) {
        alertify.error(json.message || "Cliente no encontrado");
        return;
      }

      const u = json.data;
      const tipoDocumento = document.querySelector('#tipo_documento');
      if (tipoDocumento) {
        tipoDocumento.value = u.tipo_documento || (String(u.documento || '').length === 11 ? 'RUC' : 'DNI');
        tipoDocumento.dispatchEvent(new Event('change', { bubbles: true }));
      }
      document.querySelector('#firstName').value = u.nombres || '';
      document.querySelector('#lastName').value = u.apellidos || '';
      document.querySelector('#documento').value = u.documento || '';
      document.querySelector('#email').value = u.email || '';
      document.querySelector('#phone').value = u.telefono || '';

      document.querySelectorAll('input[name="sexo"]').forEach(r => {
        r.checked = parseInt(r.value) === parseInt(u.sexo);
      });


    } catch (err) {
      console.error("❌ Error al cargar usuario:", err);
    }
  }

  async function cargarItem(hash) {
    try {
      const res = await fetch(`controller/get_item.php?hash=${hash}`);
      const json = await res.json();

      if (!json.ok) {
        alertify.error(json.message || "Item no encontrado");
        return;
      }

      const u = json.data;
      const grupoSelect = document.querySelector("#grupo");
      grupoSelect.value = u.grupo || "";
      window.itemChoices.toggleStockField(u.grupo);

      await window.itemChoices.cargarCategorias(u.grupo);
      await new Promise((resolve) => setTimeout(resolve, 150));

      const choices = window.itemChoices.categoriaInstance;
      const categoriaValor = String(u.categoria);
      const opciones = choices._currentState.choices.map((c) => String(c.value));

      if (opciones.includes(categoriaValor)) {
        choices.setChoiceByValue(categoriaValor);

        const sel = document.querySelector("#categoria");
        sel.value = categoriaValor;
        sel.dispatchEvent(new Event("change", { bubbles: true }));
      } else {
        console.warn("⚠️ Categoría no encontrada en las opciones cargadas");
      }

      document.querySelector("#nombre").value = u.nombre || "";
      document.querySelector("#precio").value = u.precio || "";
      document.querySelector("#stock").value = u.stock_final || "";

      const toggle = document.querySelector("#estadoToggle");
      const estadoInput = document.querySelector("#estadoInput");
      if (toggle && estadoInput) {
        if (parseInt(u.estado) === 1) {
          toggle.classList.add("on");
          estadoInput.value = "1";
        } else {
          toggle.classList.remove("on");
          estadoInput.value = "0";
        }
      }

      inicializarToggle();
    } catch (err) {
      console.error("❌ Error al cargar item:", err);
    }
  }

  async function cargarCategoria(hash) {
    try {
      const res = await fetch(`controller/get_categoria_hash.php?hash=${hash}`);
      const json = await res.json();

      if (!json.ok) {
        alertify.error(json.message || "Categoría no encontrada");
        return;
      }

      const c = json.data;

      const tipoInput = document.querySelector("#grupo");
      const nombreInput = document.querySelector("#nombre");
      if (tipoInput) tipoInput.value = c.tpo || "";
      if (nombreInput) nombreInput.value = c.nombre || "";

      const toggle = document.querySelector("#estadoToggle");
      const estadoInput = document.querySelector("#estadoInput");
      if (toggle && estadoInput) {
        if (parseInt(c.estado) === 1) {
          toggle.classList.add("on");
          estadoInput.value = "1";
        } else {
          toggle.classList.remove("on");
          estadoInput.value = "0";
        }
      }

      inicializarToggle();
    } catch (err) {
      console.error("❌ Error al cargar categoría:", err);
    }
  }

  async function cargarStock(hash) {
    try {
      const res = await fetch(`controller/get_item.php?hash=${hash}`);
      const json = await res.json();

      if (!json.ok) {
        alertify.error(json.message || "Item no encontrado");
        return;
      }

      const u = json.data;
      document.querySelector("#producto").textContent  = u.nombre || "";
      document.querySelector("#categoria").textContent  = u.nom_categoria || "";
      document.querySelector("#almacen").textContent  = u.stock1 || "0";
      document.querySelector("#ventas").textContent  = u.stock2 || "0";

      updateStockVisual(u.stock_final);

    } catch (err) {
      console.error("❌ Error al cargar item:", err);
    }
  }

  async function cargarTicket(hash) {
    const itemsLoader = document.getElementById("ticket-items-loader");
    const cartBody = document.querySelector("#cartBody");
    const tableWrap = document.getElementById("ticket-items-table-wrap");
    const setItemsLoader = (visible) => {
      if (!itemsLoader) return;
      itemsLoader.classList.toggle("hidden", !visible);
      itemsLoader.classList.toggle("flex", visible);
      if (tableWrap) {
        tableWrap.classList.toggle("invisible", visible);
      }
    };
    const loaderStartedAt = Date.now();
    const minLoaderVisibleMs = 900;

    setItemsLoader(true);

    try {
      const res = await fetch(`controller/venta/get_ticket.php?hash=${hash}`);
      const json = await res.json();

      if (!json.ok) {
        alertify.error(json.message || "Ticket no encontrado");
        return;
      }

      const u = json.data;
      const detalle = json.detalle || [];

      const ticketIdInput = document.querySelector("#ticket-id");
      if (ticketIdInput) ticketIdInput.textContent = u.id || "-";

      const ticketCreatedAtInput = document.querySelector("#ticket-created-at");
      if (ticketCreatedAtInput) {
        const registrationDate = String(u.fecha_registro || "");
        const match = registrationDate.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2}):(\d{2})/);
        ticketCreatedAtInput.textContent = match
          ? `${match[3]}/${match[2]}/${match[1]} ${match[4]}:${match[5]}:${match[6]}`
          : (registrationDate || "-");
      }

      if (window.itemChoices?.clienteInstance) {
        setChoiceValueWhenReady(window.itemChoices.clienteInstance, u.cliente);
      }

      if (window.itemChoices?.personalInstance) {
        setChoiceValueWhenReady(window.itemChoices.personalInstance, u.usuario);
      }

      const fechaInput = document.querySelector("#date");
      if (fechaInput) fechaInput.value = u.fecha;

      const dsctoInput = document.querySelector("#descuento");
      if (dsctoInput) {
        const dsctoNum = parseFloat(u.dscto || 0) || 0;
        dsctoInput.textContent = `S/. ${dsctoNum.toFixed(2)}`;
      }

      const dsctoHidden = document.querySelector("#descuentoInput");
      if (dsctoHidden) {
        const dsctoNum = parseFloat(u.dscto || 0) || 0;
        dsctoHidden.value = dsctoNum.toFixed(2);
      }

      const tipoDsctoInput = document.querySelector("#promo-code");
      const promoCode = (u.tipo_dscto === "NA" || u.tipo_dscto === "NO APLICA") ? "" : u.tipo_dscto;
      if (tipoDsctoInput) {
        tipoDsctoInput.value = promoCode;
        tipoDsctoInput.readOnly = true;
      }

      const promoBtn = document.querySelector("#coupons");
      if (promoBtn) {
        promoBtn.disabled = true;
        promoBtn.classList.add("opacity-50", "cursor-not-allowed");
      }

      if (typeof window.lockPromoForEdit === "function") {
        window.lockPromoForEdit(promoCode, parseFloat(u.dscto || 0) || 0);
      }

      const pagoSelect = document.querySelector("#pago");
      if (pagoSelect) {
        pagoSelect.value = u.pago || "EFECTIVO"; 
      }

      if (!cartBody) return;
      cartBody.innerHTML = ""; 

      detalle.forEach((item) => {
        const {
          id_productservice: id,
          item: nombre,
          categoria,
          precio,
          cantidad,
          subtotal,
          stock_final,
          tpo: tipo
        } = item;

        const row = document.createElement("tr");
        row.setAttribute("data-id", id);
        row.setAttribute("data-tipo", tipo);

        row.innerHTML = `
          <td>
            <div class="flex items-center">
              <div class="flex-auto">
                <div class="mb-1 text-[14px] font-semibold">
                  <a href="javascript:void(0);">${escapeHtml(categoria)}: ${escapeHtml(nombre)}</a>
                </div>
                ${
                  tipo === "PRODUCTO"
                    ? `<span class="badge ${
                        stock_final > 5
                          ? "bg-success/10 text-success"
                          : "bg-danger/10 text-danger"
                      }">
                        ${stock_final > 0 ? "Stock: " + stock_final : "Sin stock"}
                      </span>`
                    : ""
                }
              </div>
            </div>
          </td>
          <td>
            <div class="font-semibold text-[14px]">S/. ${parseFloat(precio).toFixed(2)}</div>
          </td>
          <td class="product-quantity-container">
            <div class="flex items-center flex-nowrap gap-1 rounded-full cart-input-group">
              <button type="button" class="ti-btn ti-btn-icon ti-btn-sm !rounded-full bg-primary/10 text-primary border btn-minus">
                <i class="ri-subtract-line"></i>
              </button>
              <input type="number" class="form-control form-control-sm !rounded-full text-center p-0 qty-input"
                value="${cantidad}" min="0" max="${tipo === "PRODUCTO" ? (Number(stock_final) || 0) + (Number(cantidad) || 0) : 99}" readonly>
              <button type="button" class="ti-btn ti-btn-icon ti-btn-sm !rounded-full bg-primary/10 text-primary border btn-plus">
                <i class="ri-add-line"></i>
              </button>
            </div>
          </td>
          <td>
            <div class="text-[14px] font-semibold total-cell">S/. ${parseFloat(subtotal).toFixed(2)}</div>
          </td>
          <td>
            <div class="flex items-center">
              <a href="#" class="ti-btn ti-btn-icon bg-primary text-white ti-btn-sm me-1 hs-tooltip-toggle"> 
                <i class="ri-heart-line"></i> 
              </a>
              <div class="hs-tooltip ti-main-tooltip ltr:[--placement:left] rtl:[--placement:right]"> 
                <a href="javascript:void(0);" class="ti-btn ti-btn-icon bg-danger text-white ti-btn-sm btn-remove waves-effect waves-light">
                  <i class="ri-delete-bin-line"></i> 
                  <span class="hs-tooltip-content ti-main-tooltip-content py-1 px-2 !bg-black !text-xs !font-medium !text-white shadow-sm hidden" role="tooltip"> Eliminar</span> 
                </a> 
              </div>
            </div>
          </td>
        `;

        cartBody.appendChild(row);
        if (typeof reinitTooltips === "function") reinitTooltips(row);
        if (typeof updateCartEvents === "function") updateCartEvents(row);

      });

      if (typeof actualizarResumen === "function") actualizarResumen();
      if (typeof validarCarrito === "function") validarCarrito();

    } catch (err) {
      console.error("❌ Error al cargar ticket:", err);
    } finally {
      const elapsed = Date.now() - loaderStartedAt;
      const remaining = Math.max(0, minLoaderVisibleMs - elapsed);
      window.setTimeout(() => setItemsLoader(false), remaining);
    }
  }

  function setChoiceValueWhenReady(choiceInstance, value, maxRetries = 20) {
    let retries = 0;
    const interval = setInterval(() => {
      const choice = choiceInstance._store.choices.find(
        c => String(c.value) === String(value)
      );

      if (choice) {
        choiceInstance.setChoiceByValue(String(value));
        clearInterval(interval);
      } else if (retries++ >= maxRetries) {
        clearInterval(interval);
        console.warn(`⚠️ No se encontró el valor "${value}" en Choices.`);
      }
    }, 150);
  }

  function prepararFormularioEdicion(form, hash) {
    if (!hash) return;

    let hidden = form.querySelector("input[name='hash']");
    if (!hidden) {
      hidden = document.createElement("input");
      hidden.type = "hidden";
      hidden.name = "hash";
      hidden.value = hash;
      form.appendChild(hidden);
    }

    form.dataset.mode = "update";
  }

  function updateStockVisual(stock) {
    const box = document.getElementById("stock-box");
    const icon = document.getElementById("stock-icon");
    const badge = document.getElementById("stock-badge");
    const s = parseInt(stock ?? 0, 10);

    box.className = "box border";
    icon.className = "ri-circle-fill p-1 leading-none text-[0.4375rem] rounded-md me-2 align-middle";
    badge.className = "badge text-white";

    if (s <= 5) {
      box.classList.add("border-primarytint2color/50");
      icon.classList.add("bg-primarytint2color/10", "text-primarytint2color");
      badge.classList.add("bg-primarytint2color");
    } else if (s <= 10) {
      box.classList.add("border-primarytint3color/50");
      icon.classList.add("bg-primarytint3color/10", "text-primarytint3color");
      badge.classList.add("bg-primarytint3color");
    } else {
      box.classList.add("border-success/50");
      icon.classList.add("bg-success/10", "text-success");
      badge.classList.add("bg-success");
    }

    badge.textContent = s;
  }

  function inicializarToggle() {
    const toggle = document.querySelector("#estadoToggle");
    const estadoInput = document.querySelector("#estadoInput");

    if (!toggle || !estadoInput) return;

    toggle.replaceWith(toggle.cloneNode(true));

    const nuevoToggle = document.querySelector("#estadoToggle");
    nuevoToggle.addEventListener("click", () => {
      nuevoToggle.classList.toggle("on");
      estadoInput.value = nuevoToggle.classList.contains("on") ? "1" : "0";
    });
  }

  document.addEventListener("DOMContentLoaded", () => {
      const form = document.querySelector("form.ti-custom-validation, form.ti-custom-validation-user, form.ti-custom-validation-item, form.ti-custom-validation-ticket, form.ti-custom-validation-category");

      const params = new URLSearchParams(window.location.search);
      const hash = params.get("hash");

      // --- FORMULARIOS (si existe alguno) ---
      if (form) {
        attachToForm(form);
        inicializarToggle();

        if (hash && form.classList.contains("ti-custom-validation-user")) {
          cargarUsuario(hash);
          prepararFormularioEdicion(form, hash);
        }

        if (form.classList.contains("ti-custom-validation-user")) {
          const inputDocumento = form.querySelector("#documento");
          const inputNombre = form.querySelector("#firstName");
          const inputApellido = form.querySelector("#lastName");

          if (inputDocumento && inputNombre && inputApellido) {
            let lastQuery = "";

            inputDocumento.addEventListener("keyup", async (e) => {
              const value = e.target.value.trim();

              if (/^\d{8}$/.test(value) && value !== lastQuery) {
                lastQuery = value;

                try {
                  const res = await fetch(`./config/api.php?dni=${value}`);
                  if (!res.ok) throw new Error(`HTTP ${res.status}`);
                  const data = await res.json();

                  if (data && (data.NOMBRES || data.PATERNO || data.MATERNO)) {
                    const apellidos = [data.PATERNO, data.MATERNO].filter(Boolean).join(" ");
                    inputNombre.value = data.NOMBRES || "";
                    inputApellido.value = apellidos;
                    alertify.success("Datos RENIEC completados automáticamente ✅");
                  } else {
                    alertify.warning("No se encontró información asociada al documento.");
                  }
                } catch (err) {
                  console.error("Error al consultar el documento:", err);
                  alertify.error("No se pudo consultar la información del documento.");
                }
              }

              if (value.length < 8) {
                inputNombre.value = "";
                inputApellido.value = "";
              }
            });
          }
        }

        if (form.classList.contains("ti-custom-validation")) {
          const tipoDocumento = form.querySelector("#tipo_documento");
          const inputDocumento = form.querySelector("#documento");
          const inputNombre = form.querySelector("#firstName");
          const inputApellido = form.querySelector("#lastName");
          const grupoApellidos = form.querySelector("#lastName-group");
          const labelNombre = form.querySelector("#firstName-label");

          if (tipoDocumento && inputDocumento && inputNombre && inputApellido) {
            let lastQuery = "";
            let lastAutoFilledDocument = "";
            let lookupSequence = 0;

            const aplicarTipoDocumento = (limpiar = false) => {
              const esRuc = tipoDocumento.value === "RUC";
              lookupSequence++;
              lastQuery = "";
              inputDocumento.maxLength = esRuc ? 11 : 8;
              inputDocumento.dataset.rules = esRuc
                ? "required|numeric|length:11"
                : "required|numeric|length:8";
              inputNombre.maxLength = esRuc ? 100 : 50;
              inputNombre.dataset.rules = esRuc
                ? "required|min:2|max:100"
                : "required|min:2|max:50";
              if (labelNombre) labelNombre.textContent = esRuc ? "Razón social" : "Nombres";
              grupoApellidos?.classList.toggle("hidden", esRuc);
              inputApellido.disabled = esRuc;
              if (esRuc) {
                inputApellido.value = "";
                inputApellido.removeAttribute("data-rules");
              } else {
                inputApellido.dataset.rules = "required|min:2|max:50";
              }
              if (limpiar) {
                inputDocumento.value = "";
                inputNombre.value = "";
                inputApellido.value = "";
                lastAutoFilledDocument = "";
              }
            };

            tipoDocumento.addEventListener("change", () => aplicarTipoDocumento(true));
            aplicarTipoDocumento(false);

            inputDocumento.addEventListener("input", async () => {
              const tipo = tipoDocumento.value;
              const requiredLength = tipo === "RUC" ? 11 : 8;
              const value = inputDocumento.value.replace(/\D/g, "");
              if (inputDocumento.value !== value) inputDocumento.value = value;

              if (lastAutoFilledDocument && value !== lastAutoFilledDocument) {
                inputNombre.value = "";
                inputApellido.value = "";
                lastAutoFilledDocument = "";
              }
              if (value.length !== requiredLength) {
                lastQuery = "";
                return;
              }
              if (value === lastQuery) return;

              lastQuery = value;
              const currentSequence = ++lookupSequence;
              const endpoint = tipo === "RUC"
                ? `./config/api_ruc.php?ruc=${encodeURIComponent(value)}`
                : `./config/api.php?dni=${encodeURIComponent(value)}`;

              try {
                const response = await fetch(endpoint);
                const data = await response.json();
                if (currentSequence !== lookupSequence || inputDocumento.value !== value || tipoDocumento.value !== tipo) return;
                if (!response.ok || data?.error || data?.ok === false) {
                  throw new Error(data?.message || data?.error || `HTTP ${response.status}`);
                }

                if (tipo === "RUC") {
                  const razonSocial = (data.nombre || data.name || "").trim();
                  if (!razonSocial) throw new Error("La API no devolvió la razón social del RUC.");
                  inputNombre.value = razonSocial;
                  inputApellido.value = "";
                } else {
                  if (!(data.NOMBRES || data.PATERNO || data.MATERNO)) {
                    throw new Error("No se encontró información asociada al DNI.");
                  }
                  inputNombre.value = data.NOMBRES || "";
                  inputApellido.value = [data.PATERNO, data.MATERNO].filter(Boolean).join(" ");
                }
                lastAutoFilledDocument = value;
                alertify.success(tipo === "RUC" ? "Razón social completada automáticamente ✅" : "Datos RENIEC completados automáticamente ✅");
              } catch (error) {
                console.error(`Error consultando documento ${tipo}:`, error);
                alertify.warning(error.message || "No se pudo consultar el documento.");
              }
            });
          }
        }

        if (hash && form.classList.contains("ti-custom-validation")) {
          cargarCliente(hash);
          prepararFormularioEdicion(form, hash);
        }

        if (hash && form.classList.contains("ti-custom-validation-item")) {
          cargarItem(hash);
          prepararFormularioEdicion(form, hash);
        }

        if (hash && form.classList.contains("ti-custom-validation-category")) {
          cargarCategoria(hash);
          prepararFormularioEdicion(form, hash);
        }

        if (form.classList.contains("ti-custom-validation-ticket")) {

          validarPedidoTotal();
          const inputDate = document.querySelector("#date");

          if (!inputDate.value) {
            const hoy = new Date();
            const yyyy = hoy.getFullYear();
            const mm = String(hoy.getMonth() + 1).padStart(2, "0");
            const dd = String(hoy.getDate()).padStart(2, "0");
            inputDate.value = `${yyyy}-${mm}-${dd}`; 
          }

          flatpickr(inputDate, {
            dateFormat: "Y-m-d",
            defaultDate: inputDate.value, 
            maxDate: "today",
            disableMobile: true,
          });

          if(hash){
            setTimeout(() => {
              cargarTicket(hash);
            }, 300);
            prepararFormularioEdicion(form, hash);
          }
        }

        form.addEventListener("submit", async (e) => {
          e.preventDefault();

          const submitBtn = form.querySelector("[type='submit']");
          const okCustom = typeof validateForm === "function" ? validateForm(form) : true;

          if (!okCustom) {
            form.reportValidity?.();
            return;
          }

          if (!form.checkValidity()) {
            form.reportValidity();
            return;
          }

          if (submitBtn) {
            if (submitBtn.disabled) return; 
            submitBtn.disabled = true;
            submitBtn.classList.add("opacity-50", "cursor-not-allowed");
          }

          let actionUrl = "";
          let redirectUrl = "";

          if (form.classList.contains("ti-custom-validation")) {
            const isUpdate = form.dataset.mode === "update";
            actionUrl = isUpdate
              ? "controller/upd_cliente.php"
              : "controller/add_cliente.php";
            redirectUrl = "clientes.php";
          } else if (form.classList.contains("ti-custom-validation-user")) {
            const isUpdate = form.dataset.mode === "update";
            actionUrl = isUpdate
              ? "controller/upd_usuario.php"
              : "controller/add_usuario.php";
            redirectUrl = "usuarios.php";
          } else if (form.classList.contains("ti-custom-validation-item")) {
            const isUpdate = form.dataset.mode === "update";
            actionUrl = isUpdate
              ? "controller/upd_item.php"
              : "controller/add_item.php";
            redirectUrl = "items.php";
          } else if (form.classList.contains("ti-custom-validation-category")) {
            const isUpdate = form.dataset.mode === "update";
            actionUrl = isUpdate
              ? "controller/upd_categoria.php"
              : "controller/add_categoria.php";
            redirectUrl = "categorias.php";
          }else if (form.classList.contains("ti-custom-validation-ticket")) {
            const isUpdate = form.dataset.mode === "update";
            actionUrl = isUpdate
              ? "controller/venta/upd_ticket.php"
              : "controller/venta/add_ticket.php";
            redirectUrl = "tickets.php";
          }

          let mantenerEnvioBloqueado = false;
          try {
            const formData = new FormData(form);

            if (form.classList.contains("ti-custom-validation-ticket")) {
              let items = [];

              try {
                items =
                  typeof window.obtenerItemsCarrito === "function"
                    ? window.obtenerItemsCarrito()
                    : [];
              } catch (e) {
                console.error("Error al obtener items del carrito:", e);
                items = [];
              }

              if (!items.length) {
                alertify.error("Debe agregar al menos un ítem al carrito 🛒");
                submitBtn.disabled = false;
                submitBtn.classList.remove("opacity-50", "cursor-not-allowed");
                return;
              }

              formData.append("items", JSON.stringify(items));
            }

            const res = await fetch(actionUrl, { method: "POST", body: formData });
            const ct = res.headers.get("content-type") || "";
            const json = ct.includes("application/json")
              ? await res.json()
              : { ok: false, message: await res.text() };

            if (json.ok) {
              form.reset();
              window.location.href = redirectUrl;
            } else {
              alertify.error("Error: " + (json.message || "No se pudo guardar."));
              if (json.code === "ticket_quota_exceeded") {
                mantenerEnvioBloqueado = true;
                if (submitBtn) submitBtn.disabled = true;
                document.querySelectorAll(".div_upgrade").forEach((div) => div.classList.remove("!hidden"));
              }
            }
          } catch (err) {
              console.error(err);
              alertify.error("Fallo de red o excepción, revisa la consola");
          } finally {
              if (submitBtn && !mantenerEnvioBloqueado) {
                submitBtn.disabled = false;
                submitBtn.classList.remove("opacity-50", "cursor-not-allowed");
              }
          }
        });
      }

      // --- SECCIÓN STOCK (sin form) ---
      const stockContainer = document.querySelector(".ti-stock-item");
      if (hash && stockContainer && stockContainer.classList.contains("ti-stock-item")) {
          cargarStock(hash);

          const cantidadInput = document.querySelector("#deal-lead-score");
          const fechaInput = document.querySelector("#targetDate");
          const btnGuardar = document.querySelector("#btnGuardarStock");

          if (window.flatpickr && fechaInput) {
            const ahora = new Date();
            const yyyy = ahora.getFullYear();
            const mm = String(ahora.getMonth() + 1).padStart(2, "0");
            const dd = String(ahora.getDate()).padStart(2, "0");
            const hh = String(ahora.getHours()).padStart(2, "0");
            const min = String(ahora.getMinutes()).padStart(2, "0");

            const fechaHoraActual = `${yyyy}-${mm}-${dd} ${hh}:${min}`;
            fechaInput.value = fechaHoraActual;

            flatpickr(fechaInput, {
              dateFormat: "Y-m-d H:i", 
              defaultDate: fechaHoraActual,
              enableTime: true,
              time_24hr: true, 
              minTime: "08:00",
              maxTime: "22:00",
              maxDate: "today",
              disableMobile: true,
              appendTo: fechaInput.closest('.modal') || document.body,
            });
          }

          btnGuardar?.addEventListener("click", async () => {
            const stock = cantidadInput.value.trim();
            const fecha = fechaInput.value.trim();

            if (!stock || isNaN(stock) || stock <= 0) {
              alertify.error("Por favor ingrese una cantidad válida");
              return;
            }

            try {
              const res = await fetch("./controller/add_stock.php", {
                method: "POST",
                body: new URLSearchParams({ stock, fecha, id: hash })
              });

              const data = await res.json();

              if (data.ok) {
                alertify.success("Stock guardado correctamente ✅");
                location.reload(); 
              } else {
                alertify.error("Error: " + (data.message || "No se pudo guardar"));
              }
            } catch (e) {
              console.error(e);
              alertify.error("Error al guardar stock.");
            }
          });
      }
      
  });
})();
