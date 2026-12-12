<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once ROOT . '/controller/check_session.php';
$puedeElegirUsuario = Permisos::puedeElegirUsuarioAsistencia();
?>
<!doctype html>
<html lang="es" dir="ltr" data-nav-layout="vertical" class="light" data-header-styles="light" data-menu-styles="dark" data-width="fullwidth" loader="disable" bg-img="bgimg5" data-vertical-style="overlay">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='75'>🐘</text></svg>" />
  <title>Reporte de marcaciones | Xintra</title>
  <meta name="Description" content="Tailwind Responsive Admin Web Dashboard HTML5 Template">
  <meta name="Author" content="amvsoft.tech Technologies Private Limited">
  <meta name="keywords" content="tailwind template,tailwind dashboard,tailwind,tailwind admin template,dashboard,tailwind css templates,html dashboard template,tailwind dashboard template,dashboard tailwind,admin,html css templates,html dashboard,html css javascript templates,dashboard tailwind template,tailwind css dashboard">
  <script src="./assets/js/main.js"></script>
  <link href="./assets/css/styles.css" rel="stylesheet">
  <link href="./assets/libs/node-waves/waves.min.css" rel="stylesheet">
  <link href="./assets/libs/simplebar/simplebar.min.css" rel="stylesheet">
  <link href="./assets/libs/@simonwep/pickr/themes/nano.min.css" rel="stylesheet">
  <link href="./assets/libs/@tarekraafat/autocomplete.js/css/autoComplete.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/alertify.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/themes/default.min.css">
  <link rel="stylesheet" href="./assets/css/reporte-marcaciones.css?v=1">
</head>
<body>
<?php include ROOT . '/layout/init.php'; ?>
<div class="page">
  <?php include ROOT . '/layout/header.php'; ?>
  <?php include ROOT . '/layout/sidebar.php'; ?>
  <main class="main-content app-content">
    <div class="container-fluid marks-page">
      <div class="page-header-breadcrumb flex items-center justify-between flex-wrap gap-2">
        <div>
          <a href="asistencia.php" class="text-primary">Asistencia</a> <span aria-hidden="true"> / </span> Reportes
          <h1 class="page-title font-medium text-lg">Reporte de marcaciones</h1>
        </div>
        <button type="button" class="ti-btn ti-btn-success" id="marks-export" disabled>
          <i class="ri-file-excel-2-line" aria-hidden="true"></i> Descargar Excel
        </button>
      </div>
      <section class="box">
        <div class="box-body">
          <form id="marks-form" class="flex flex-wrap gap-3 items-end">
            <label>Mes
              <input class="ti-form-input rounded-sm" type="month" name="mes" required
                value="<?= (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->format('Y-m') ?>">
            </label>
            <?php if ($puedeElegirUsuario): ?>
            <label>Usuario
              <select class="ti-form-select rounded-sm" name="usuario">
                <option value="">Todos los usuarios</option>
              </select>
            </label>
            <?php endif; ?>
            <label>Marcación
              <select class="ti-form-select rounded-sm" name="tipo">
                <option value="">Todas las marcaciones</option>
                <option value="ENTRADA">Entradas</option>
                <option value="SALIDA">Salidas</option>
                <option value="TARDE">Solo tardanzas</option>
              </select>
            </label>
            <button class="ti-btn ti-btn-primary" type="submit"><i class="ri-refresh-line" aria-hidden="true"></i> Actualizar</button>
          </form>
        </div>
      </section>
      <div class="marks-summary" role="group" aria-label="Filtrar por marcación">
        <?php foreach ([
          ['', 'Total', '📋', 'Marcaciones'],
          ['ENTRADA', 'Entradas', '👋', 'Entradas'],
          ['SALIDA', 'Salidas', '🚪', 'Salidas'],
          ['TARDE', 'Tardanzas', '⏰', 'Tardanzas'],
        ] as [$key, $titulo, $emoji, $label]): ?>
          <button type="button" class="box marks-card" data-kind="<?= $key ?>" aria-pressed="<?= $key === '' ? 'true' : 'false' ?>" disabled>
            <span class="marks-icon" aria-hidden="true"><?= $emoji ?></span>
            <span class="marks-label"><?= $label ?></span>
            <strong data-count="<?= $titulo ?>">—</strong>
            <svg viewBox="0 0 160 32" preserveAspectRatio="none" aria-hidden="true"><path></path></svg>
          </button>
        <?php endforeach; ?>
      </div>
      <section class="box marks-detail">
        <div class="box-header flex flex-wrap justify-between gap-2">
          <div>
            <h2 class="box-title">Detalle de marcaciones</h2>
            <p id="marks-period"></p>
          </div>
          <span id="marks-status" role="status"></span>
        </div>
        <div id="marks-feedback" hidden></div>
        <div class="marks-scroll" tabindex="0" role="region" aria-label="Registros de asistencia">
          <table id="marks-table">
            <thead><tr><th>Fecha</th><th>Usuario</th><th>Hora</th><th>Marcación</th><th>Observación</th></tr></thead>
            <tbody></tbody>
          </table>
        </div>
        <p class="marks-note">Las tardanzas se calculan con el horario vigente de cada usuario. Las gráficas muestran el número de registros por día.</p>
      </section>
    </div>
  </main>
  <?php include ROOT . '/layout/footer.php'; ?>
</div>
<script src="./assets/libs/@popperjs/core/umd/popper.min.js"></script>
<script src="./assets/libs/preline/preline.js"></script>
<script src="./assets/js/defaultmenu.min.js"></script>
<script src="./assets/libs/node-waves/waves.min.js"></script>
<script src="./assets/js/sticky.js"></script>
<script src="./assets/libs/simplebar/simplebar.min.js"></script>
<script src="./assets/libs/@tarekraafat/autocomplete.js/autoComplete.min.js"></script>
<script src="./assets/libs/@simonwep/pickr/pickr.es5.min.js"></script>
<script src="./assets/js/simplebar.js"></script>
<script src="./assets/js/custom-switcher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/alertify.min.js"></script>
<script src="./assets/js/custom.js"></script>
<script src="./assets/libs/xlsx/xlsx.full.min.js"></script>
<script src="./assets/js/reporte-marcaciones.js?v=2"></script>
</body>
</html>
