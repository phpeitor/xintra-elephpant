<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once ROOT . '/controller/check_session.php';
?>
<!doctype html>
<html lang="es" dir="ltr" data-nav-layout="vertical" class="light" data-header-styles="light" data-menu-styles="dark" data-width="fullwidth" loader="disable" bg-img="bgimg5" data-vertical-style="overlay">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='75'>🐘</text></svg>" />
  <title>Sucursales | Xintra Elephpant</title>
  <script src="./assets/js/main.js"></script>
  <link href="./assets/css/styles.css" rel="stylesheet">
  <link href="./assets/css/sucursal.css?v=10" rel="stylesheet">
  <link href="./assets/libs/node-waves/waves.min.css" rel="stylesheet">
  <link href="./assets/libs/simplebar/simplebar.min.css" rel="stylesheet">
  <link rel="stylesheet" href="./assets/libs/tabulator-tables/css/tabulator.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/alertify.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/themes/default.min.css">
  <link href="./assets/css/modal-validation.css?v=2" rel="stylesheet">
</head>
<body>
  <?php include ROOT . '/layout/init.php'; ?>
  <div class="page">
    <?php include ROOT . '/layout/header.php'; ?>
    <?php include ROOT . '/layout/sidebar.php'; ?>

    <main class="main-content app-content">
      <div class="container-fluid">
        <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2">
          <div>
            <ol class="breadcrumb mb-1"><li class="breadcrumb-item"><a href="usuarios.php">Administración</a></li><li class="breadcrumb-item active">Sucursales</li></ol>
            <h1 class="page-title font-medium text-lg mb-0">Sucursales</h1>
          </div>
          <button id="btnNuevaSucursal" type="button" class="ti-btn ti-btn-primary !border-0">
            <i class="ri-add-line me-1" aria-hidden="true"></i>Nueva sucursal
          </button>
        </div>

        <section class="box" aria-labelledby="sucursales-heading">
          <div class="box-header flex items-center justify-between flex-wrap gap-2">
            <h2 id="sucursales-heading" class="box-title">Listado de sucursales</h2>
            <div class="flex items-center gap-2 flex-wrap">
              <select id="sucursal-status-filter" class="ti-form-select rounded-sm !py-2 !px-3 w-auto" aria-label="Filtrar sucursales por estado">
                <option value="1" selected>Sucursales activas</option>
                <option value="0">Sucursales inactivas</option>
                <option value="">Todas las sucursales</option>
              </select>
              <button id="btnRecargarSucursales" type="button" class="ti-btn ti-btn-light ti-btn-sm" aria-label="Recargar listado de sucursales">
                <i id="iconRecargarSucursales" class="ri-refresh-line me-1" aria-hidden="true"></i>
                <span id="textoRecargarSucursales">Recargar listado</span>
              </button>
            </div>
          </div>
          <div class="box-body">
            <div id="sucursales-error" class="hidden text-danger mb-3" role="alert"></div>
            <div class="overflow-x-auto table-bordered">
              <div id="tabla-sucursales" class="ti-custom-table ti-striped-table ti-custom-table-hover tabulator" role="grid"></div>
            </div>
          </div>
        </section>
      </div>
    </main>

    <div id="modal-sucursal" class="hs-overlay hidden fixed inset-0 z-[80] overflow-x-hidden overflow-y-auto pointer-events-none" role="dialog" aria-modal="true" tabindex="-1" aria-labelledby="modal-sucursal-titulo">
      <div class="sucursal-modal-dialog sucursal-modal-fall hs-overlay-open:mt-7 hs-overlay-open:opacity-100 hs-overlay-open:duration-500 mt-0 opacity-0 ease-out transition-all sm:max-w-xl sm:w-full m-3 sm:mx-auto">
        <div class="pointer-events-auto flex flex-col bg-white border border-defaultborder shadow-xl rounded-xl dark:bg-bodybg dark:border-white/10">
          <div class="flex justify-between items-center py-3 px-4 border-b border-defaultborder dark:border-white/10">
            <h6 id="modal-sucursal-titulo" class="font-semibold text-defaulttextcolor dark:text-white">Nueva sucursal</h6>
            <button type="button" class="ti-btn ti-btn-light !mb-0" data-hs-overlay="#modal-sucursal" aria-label="Cerrar">
              <i class="ri-close-line" aria-hidden="true"></i>
            </button>
          </div>
          <form id="form-sucursal" class="p-4 space-y-4">
            <input type="hidden" id="sucursal-id" name="id">
            <div class="grid sm:grid-cols-2 gap-4">
              <div class="space-y-2 sm:col-span-2">
                <label for="sucursal-nombre" class="ti-form-label">Nombre</label>
                <input id="sucursal-nombre" name="nombre" class="ti-form-input rounded-sm" type="text" maxlength="100" required autocomplete="organization">
              </div>
               <div class="space-y-2">
                 <label for="sucursal-departamento" class="ti-form-label">Departamento</label>
                 <select id="sucursal-departamento" name="departamento" class="ti-form-select rounded-sm" required>
                   <option value="">Seleccione departamento</option>
                 </select>
               </div>
               <div class="space-y-2">
                 <label for="sucursal-provincia" class="ti-form-label">Provincia</label>
                 <select id="sucursal-provincia" name="provincia" class="ti-form-select rounded-sm" disabled required>
                   <option value="">Seleccione provincia</option>
                 </select>
               </div>
               <div class="space-y-2">
                 <label for="sucursal-distrito" class="ti-form-label">Distrito</label>
                 <select id="sucursal-distrito" name="distrito" class="ti-form-select rounded-sm" disabled required>
                   <option value="">Seleccione distrito</option>
                 </select>
              </div>
              <div class="space-y-2">
                <label for="sucursal-telefono" class="ti-form-label">Teléfono</label>
                <input id="sucursal-telefono" name="telefono" class="ti-form-input rounded-sm" type="tel" maxlength="20" autocomplete="tel" required>
              </div>
              <div class="space-y-2 sm:col-span-2">
                <label for="sucursal-direccion" class="ti-form-label">Dirección</label>
                <input id="sucursal-direccion" name="direccion" class="ti-form-input rounded-sm" type="text" maxlength="200" autocomplete="street-address" required>
              </div>
              <div class="space-y-2">
                 <label for="sucursal-estado-toggle" class="ti-form-label">Estado</label>
                 <div id="sucursal-estado-toggle" class="toggle toggle-sm on mb-0" role="switch" aria-checked="true" tabindex="0"><span></span></div>
                 <input type="hidden" id="sucursal-estado" name="estado" value="1">
              </div>
            </div>
            <p id="sucursal-form-error" class="hidden text-danger text-sm" role="alert"></p>
            <div class="flex justify-end gap-2 border-t border-defaultborder dark:border-white/10 pt-4">
              <button type="button" class="ti-btn ti-btn-light" data-hs-overlay="#modal-sucursal">Cancelar</button>
              <button id="btnGuardarSucursal" type="submit" class="ti-btn ti-btn-primary">Guardar</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    <button id="abrir-modal-sucursal" class="hidden" type="button" data-hs-overlay="#modal-sucursal" aria-hidden="true" tabindex="-1"></button>

    <div id="modal-cuota-sucursal" class="hs-overlay hidden fixed inset-0 z-[80] overflow-x-hidden overflow-y-auto pointer-events-none" role="dialog" aria-modal="true" tabindex="-1" aria-labelledby="modal-cuota-titulo">
      <div class="sucursal-modal-dialog sucursal-modal-fall hs-overlay-open:mt-7 hs-overlay-open:opacity-100 hs-overlay-open:duration-500 mt-0 opacity-0 ease-out transition-all sm:max-w-xl sm:w-full m-3 sm:mx-auto">
        <div class="pointer-events-auto flex flex-col bg-white border border-defaultborder shadow-xl rounded-xl dark:bg-bodybg dark:border-white/10">
          <div class="flex justify-between items-center py-3 px-4 border-b border-defaultborder dark:border-white/10">
            <div>
              <h6 id="modal-cuota-titulo" class="font-semibold text-defaulttextcolor dark:text-white">Aumentar cuota de tickets</h6>
              <p id="cuota-sucursal-nombre" class="text-sm text-textmuted mt-1"></p>
            </div>
            <button type="button" class="ti-btn ti-btn-light !mb-0" data-hs-overlay="#modal-cuota-sucursal" aria-label="Cerrar">
              <i class="ri-close-line" aria-hidden="true"></i>
            </button>
          </div>
          <div class="flex gap-2 px-4 pt-4" role="group" aria-label="Secciones de cuota">
            <button type="button" id="cuota-tab" class="ti-btn" aria-pressed="true" aria-controls="form-cuota-sucursal">Cuota</button>
            <button type="button" id="storage-tab" class="ti-btn" aria-pressed="false" aria-controls="storage-panel">Almacenamiento</button>
          </div>
          <section id="storage-panel" hidden class="p-4 space-y-4" aria-label="Almacenamiento">
            <p class="text-xs text-textmuted">Tamaño estimado de la base de datos compartida por todas las sucursales.</p>
            <div id="storage-summary"></div>
            <p id="storage-status" role="status"></p>
            <div id="storage-tables"></div>
          </section>
          <form id="form-cuota-sucursal" class="p-4 space-y-4">
            <input type="hidden" id="cuota-sucursal-id" name="id_sucursal">
            <div class="grid grid-cols-2 gap-3">
              <div class="rounded-lg border border-defaultborder p-3">
                <p class="text-xs text-textmuted">Tickets usados</p>
                <p id="cuota-tickets-usados" class="text-lg font-semibold">0</p>
              </div>
              <div class="rounded-lg border border-defaultborder p-3">
                <p class="text-xs text-textmuted">Cuota actual</p>
                <p id="cuota-actual" class="text-lg font-semibold">0</p>
              </div>
            </div>
            <div class="space-y-2">
              <label for="cuota-incremento" class="ti-form-label">Tickets adicionales</label>
              <input id="cuota-incremento" name="incremento" class="ti-form-input rounded-sm" type="number" min="1" step="1" required inputmode="numeric" placeholder="Ej. 500">
              <p class="text-xs text-textmuted">La cantidad se sumará a la cuota vigente.</p>
            </div>
            <div class="space-y-2">
              <label for="cuota-nueva" class="ti-form-label">Nueva cuota total</label>
              <input id="cuota-nueva" class="ti-form-input rounded-sm bg-light" type="text" readonly value="0">
            </div>
            <div class="space-y-2">
              <label for="cuota-motivo" class="ti-form-label">Motivo</label>
              <input id="cuota-motivo" name="motivo" class="ti-form-input rounded-sm" type="text" maxlength="250" placeholder="Ej. ampliación de tickets" required>
            </div>
            <div class="border-t border-defaultborder pt-4">
              <div class="flex items-center justify-between mb-2">
                <h6 class="font-medium">Historial de aumentos</h6>
                <span id="cuota-historial-estado" class="text-xs text-textmuted" aria-live="polite"></span>
              </div>
              <ol id="cuota-historial-lista" class="space-y-2 max-h-48 overflow-y-auto" aria-label="Historial de cambios de cuota"></ol>
            </div>
            <p id="cuota-form-error" class="hidden text-danger text-sm" role="alert"></p>
            <div class="flex justify-end gap-2 border-t border-defaultborder pt-4">
              <button type="button" class="ti-btn ti-btn-light" data-hs-overlay="#modal-cuota-sucursal">Cancelar</button>
              <button id="btnAumentarCuota" type="submit" class="ti-btn ti-btn-primary">Aumentar cuota</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    <button id="abrir-modal-cuota" class="hidden" type="button" data-hs-overlay="#modal-cuota-sucursal" aria-hidden="true" tabindex="-1"></button>

    <div id="modal-nubefact-sucursal" class="hs-overlay hidden fixed inset-0 z-[80] overflow-x-hidden overflow-y-auto pointer-events-none" role="dialog" aria-modal="true" tabindex="-1" aria-labelledby="modal-nubefact-titulo">
      <div class="sucursal-modal-dialog sucursal-nubefact-dialog sucursal-modal-fall hs-overlay-open:mt-7 hs-overlay-open:opacity-100 hs-overlay-open:duration-500 mt-0 opacity-0 ease-out transition-all sm:max-w-2xl sm:w-full m-3 sm:mx-auto">
        <div class="pointer-events-auto flex flex-col bg-white border border-defaultborder shadow-xl rounded-xl dark:bg-bodybg dark:border-white/10">
          <div class="flex justify-between items-center py-3 px-4 border-b border-defaultborder dark:border-defaultborder/10">
            <div>
              <h6 id="modal-nubefact-titulo" class="font-semibold text-defaulttextcolor dark:text-white">Facturación electrónica por sucursal</h6>
              <p id="nubefact-sucursal-nombre" class="text-sm text-textmuted mt-1"></p>
            </div>
            <button type="button" class="ti-btn ti-btn-light !mb-0" data-hs-overlay="#modal-nubefact-sucursal" aria-label="Cerrar">
              <i class="ri-close-line" aria-hidden="true"></i>
            </button>
          </div>
          <form id="form-nubefact-sucursal" class="p-4 space-y-4">
            <input type="hidden" id="nubefact-id-sucursal" name="id_sucursal">
            <div class="space-y-2">
              <label for="nubefact-ruc-emisor" class="ti-form-label">RUC del emisor</label>
              <input id="nubefact-ruc-emisor" name="ruc_emisor" type="text" inputmode="numeric" autocomplete="off" maxlength="11" pattern="[0-9]{11}" class="ti-form-input rounded-sm" placeholder="11 dígitos" required>
              <p class="text-xs text-textmuted">RUC asociado a esta sucursal para la configuración de facturación electrónica.</p>
              <span id="nubefact-ruc-emisor-status" class="ruc-validation-status hidden" role="status" aria-live="polite"></span>
            </div>
            <div class="space-y-2">
              <label for="nubefact-entorno-activo" class="ti-form-label">Entorno que se usará al emitir</label>
              <select id="nubefact-entorno-activo" name="entorno_activo" class="ti-form-select rounded-sm" required>
                <option value="demo">Pruebas (Demo)</option>
                <option value="production">Producción (SUNAT)</option>
              </select>
              <p class="text-xs text-textmuted">Completa ambos entornos. Los tokens guardados se conservan si no los cambias.</p>
            </div>

            <details class="rounded-lg border border-defaultborder p-4" open>
              <summary class="cursor-pointer font-semibold">Configuración Demo</summary>
              <div class="grid sm:grid-cols-2 gap-4 mt-4">
                <div class="space-y-2 sm:col-span-2">
                  <label for="nubefact-demo-url" class="ti-form-label">Ruta Demo</label>
                  <input id="nubefact-demo-url" name="demo_url" type="url" class="ti-form-input rounded-sm" placeholder="https://api.nubefact.com/api/v1/..." required>
                </div>
                <div class="space-y-2 sm:col-span-2">
                  <label for="nubefact-demo-token" class="ti-form-label">Token Demo</label>
                  <input id="nubefact-demo-token" name="demo_token" type="password" class="ti-form-input rounded-sm" autocomplete="new-password" placeholder="Ingresa el token" required>
                  <span id="nubefact-demo-token-status" class="text-xs text-textmuted" aria-live="polite"></span>
                </div>
                <div class="space-y-2">
                  <label for="nubefact-demo-serie-boleta" class="ti-form-label">Serie boleta Demo</label>
                  <input id="nubefact-demo-serie-boleta" name="demo_serie_boleta" class="ti-form-input rounded-sm" maxlength="4" placeholder="BBB1" required>
                </div>
                <div class="space-y-2">
                  <label for="nubefact-demo-serie-factura" class="ti-form-label">Serie factura Demo</label>
                  <input id="nubefact-demo-serie-factura" name="demo_serie_factura" class="ti-form-input rounded-sm" maxlength="4" placeholder="FFF1" required>
                </div>
                <div class="space-y-2">
                  <label for="nubefact-demo-num-boleta" class="ti-form-label">Próximo N.º boleta</label>
                  <input id="nubefact-demo-num-boleta" name="demo_numero_inicial_boleta" type="number" min="1" max="99999999" step="1" class="ti-form-input rounded-sm" required>
                </div>
                <div class="space-y-2">
                  <label for="nubefact-demo-num-factura" class="ti-form-label">Próximo N.º factura</label>
                  <input id="nubefact-demo-num-factura" name="demo_numero_inicial_factura" type="number" min="1" max="99999999" step="1" class="ti-form-input rounded-sm" required>
                </div>
              </div>
            </details>

            <details class="rounded-lg border border-defaultborder p-4">
              <summary class="cursor-pointer font-semibold">Configuración Producción</summary>
              <div class="grid sm:grid-cols-2 gap-4 mt-4">
                <div class="space-y-2 sm:col-span-2">
                  <label for="nubefact-production-url" class="ti-form-label">Ruta Producción</label>
                  <input id="nubefact-production-url" name="production_url" type="url" class="ti-form-input rounded-sm" placeholder="https://api.nubefact.com/api/v1/..." required>
                </div>
                <div class="space-y-2 sm:col-span-2">
                  <label for="nubefact-production-token" class="ti-form-label">Token Producción</label>
                  <input id="nubefact-production-token" name="production_token" type="password" class="ti-form-input rounded-sm" autocomplete="new-password" placeholder="Ingresa el token" required>
                  <span id="nubefact-production-token-status" class="text-xs text-textmuted" aria-live="polite"></span>
                </div>
                <div class="space-y-2">
                  <label for="nubefact-production-serie-boleta" class="ti-form-label">Serie boleta Producción</label>
                  <input id="nubefact-production-serie-boleta" name="production_serie_boleta" class="ti-form-input rounded-sm" maxlength="4" placeholder="B001" required>
                </div>
                <div class="space-y-2">
                  <label for="nubefact-production-serie-factura" class="ti-form-label">Serie factura Producción</label>
                  <input id="nubefact-production-serie-factura" name="production_serie_factura" class="ti-form-input rounded-sm" maxlength="4" placeholder="F001" required>
                </div>
                <div class="space-y-2">
                  <label for="nubefact-production-num-boleta" class="ti-form-label">Próximo N.º boleta</label>
                  <input id="nubefact-production-num-boleta" name="production_numero_inicial_boleta" type="number" min="1" max="99999999" step="1" class="ti-form-input rounded-sm" required>
                </div>
                <div class="space-y-2">
                  <label for="nubefact-production-num-factura" class="ti-form-label">Próximo N.º factura</label>
                  <input id="nubefact-production-num-factura" name="production_numero_inicial_factura" type="number" min="1" max="99999999" step="1" class="ti-form-input rounded-sm" required>
                </div>
              </div>
            </details>

            <p id="nubefact-form-error" class="hidden text-danger text-sm" role="alert"></p>
            <div class="flex justify-end gap-2 border-t border-defaultborder pt-4">
              <button type="button" class="ti-btn ti-btn-light" data-hs-overlay="#modal-nubefact-sucursal">Cancelar</button>
              <button id="btnGuardarNubefact" type="submit" class="ti-btn ti-btn-primary">Guardar configuración</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    <button id="abrir-modal-nubefact" class="hidden" type="button" data-hs-overlay="#modal-nubefact-sucursal" aria-hidden="true" tabindex="-1"></button>

    <?php include ROOT . '/layout/footer.php'; ?>
  </div>

  <?php include ROOT . '/layout/scroll.php'; ?>
  <script src="./assets/js/switch.js"></script>
  <script src="./assets/libs/@popperjs/core/umd/popper.min.js"></script>
  <script src="./assets/libs/preline/preline.js"></script>
  <script src="./assets/js/defaultmenu.min.js"></script>
  <script src="./assets/libs/node-waves/waves.min.js"></script>
  <script src="./assets/js/sticky.js"></script>
  <script src="./assets/libs/simplebar/simplebar.min.js"></script>
  <script src="./assets/js/simplebar.js"></script>
  <script src="./assets/libs/tabulator-tables/js/tabulator.min.js"></script>
  <script src="./assets/js/xintra-tooltip.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/alertify.min.js"></script>
  <script src="./assets/js/modal-validation.js?v=2"></script>
  <script src="./assets/js/sucursal.js?v=13"></script>
</body>
</html>
