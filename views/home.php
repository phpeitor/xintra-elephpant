<?php
  require_once __DIR__ . '/../config/bootstrap.php';
  require_once ROOT . '/controller/check_session.php';
?>

<html bg-img="bgimg5" class="light" data-header-styles="light" data-menu-styles="dark" data-nav-layout="vertical"
    data-vertical-style="default" data-width="fullwidth" dir="ltr" lang="es" loader="disable">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <meta content="IE=edge" http-equiv="X-UA-Compatible" />
    <link rel="icon"
        href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='75'>🐘</text></svg>" />
    <title>Inicio | Xintra Elephant</title>
    <meta content="Tailwind Responsive Admin Web Dashboard HTML5 Template" name="Description" />
    <meta content="amvsoft.tech Technologies Private Limited" name="Author" />
    <meta
        content="tailwind template,tailwind dashboard,tailwind,tailwind admin template,dashboard,tailwind css templates,html dashboard template,tailwind dashboard template,dashboard tailwind,admin,html css templates,html dashboard,html css javascript templates,dashboard tailwind template,tailwind css dashboard"
        name="keywords" />
    <script src="./assets/js/main.js"></script>
    <link href="./assets/css/styles.css" rel="stylesheet" />
    <link href="./assets/libs/node-waves/waves.min.css" rel="stylesheet" />
    <link href="./assets/libs/simplebar/simplebar.min.css" rel="stylesheet" />
    <link href="./assets/libs/flatpickr/flatpickr.min.css" rel="stylesheet" />
    <link href="./assets/libs/@simonwep/pickr/themes/nano.min.css" rel="stylesheet" />
    <link href="./assets/libs/choices.js/public/assets/styles/choices.min.css" rel="stylesheet" />
    <link href="./assets/libs/@tarekraafat/autocomplete.js/css/autoComplete.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/alertify.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/themes/default.min.css" />
    <link href="./assets/css/xintra-ux.css" rel="stylesheet" />
    <link href="./assets/css/home.css?v=6" rel="stylesheet" />
    <meta content="no" http-equiv="imagetoolbar" />
</head>

<body>
    <?php include ROOT . '/layout/init.php'; ?>

    <div class="page">
        <?php include ROOT . '/layout/header.php'; ?>
        <?php include ROOT . '/layout/sidebar.php'; ?>

        <div class="main-content app-content">
            <main class="container-fluid home-panel">
                <header class="home-head">
                    <div>
                        <h1>Panel de ventas</h1>
                        <p id="home-status" role="status">Cargando indicadores…</p>
                    </div>
                    <button type="button" id="home-refresh" class="ti-btn ti-btn-primary">
                        <i class="ri-refresh-line" aria-hidden="true"></i> Actualizar
                    </button>
                </header>
                <section class="home-metrics" aria-label="Indicadores de la sucursal">
                    <?php foreach ([
                        ['producto', 'Productos', 'shopping-cart'],
                        ['usuario', 'Usuarios', 'group'],
                        ['ticket', 'Tickets', 'money-dollar-circle'],
                        ['servicio', 'Servicios', 'bar-chart'],
                    ] as [$key, $label, $icon]): ?>
                        <div class="box main-content-card home-metric">
                            <i class="ri-<?= $icon ?>-line" aria-hidden="true"></i>
                            <div><?= $label ?><strong id="total_<?= $key ?>">—</strong></div>
                        </div>
                    <?php endforeach; ?>
                </section>
                <div class="home-charts">
                    <section class="box">
                        <div class="home-head">
                            <div>
                                <h2>Ventas mensuales</h2>
                                <strong id="sales-sum">—</strong>
                            </div>
                            <select id="sales-period" aria-label="Período de ventas" disabled>
                                <option value="3">Últimos 3 meses</option>
                                <option value="6">Últimos 6 meses</option>
                                <option value="12" selected>Últimos 12 meses</option>
                            </select>
                        </div>
                        <div id="sales-overview" aria-busy="true">Cargando ventas…</div>
                    </section>
                    <section class="box">
                        <h2>Ítems por usuario</h2>
                        <p>Último mes con actividad de cada usuario</p>
                        <div id="orders" aria-busy="true">Cargando distribución…</div>
                        <div class="home-change">Variación de ítems <span id="item-change">—</span></div>
                    </section>
                </div>
                <section class="box home-leaders">
                    <h2>🏆 Mayores ventas</h2>
                    <p>Último mes activo de cada usuario</p>
                    <ol id="home-ranking"><li>Cargando…</li></ol>
                </section>
                <aside class="box main-dashboard-banner home-pro">
                    <h2>Actualizar a Pro</h2>
                    <p>Conoce el plan Profesional y consulta precios para tu sucursal.</p>
                    <?php
                        $proUrl = trim($_ENV['PRO_PLAN_URL'] ?? '');
                        if (!filter_var($proUrl, FILTER_VALIDATE_URL) || parse_url($proUrl, PHP_URL_SCHEME) !== 'https') {
                            $proUrl = 'https://www.instagram.com/amvsoft.tech/';
                        }
                    ?>
                    <a href="<?= htmlspecialchars($proUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                        Consultar plan <i class="ri-arrow-right-line" aria-hidden="true"></i>
                    </a>
                    <img src="./assets/images/media/media-86.png" alt="">
                </aside>
                <section class="box home-detail">
                    <div class="home-head">
                        <div>
                            <h2>Ventas por usuario</h2>
                            <p>Los emojis indican el puesto por variación porcentual entre los dos últimos meses con actividad.</p>
                        </div>
                        <div class="home-change"><strong id="team-sum">—</strong> <span id="team-change">—</span></div>
                    </div>
                    <div class="home-scroll" tabindex="0" role="region" aria-label="Detalle de ventas por usuario">
                        <table>
                            <thead><tr>
                                <th>Usuario</th><th>Tickets</th><th>Ítems</th>
                                <th>Último mes activo</th><th>Mes activo anterior</th><th>Variación</th>
                            </tr></thead>
                            <tbody id="home-users"><tr><td colspan="6">Cargando usuarios…</td></tr></tbody>
                        </table>
                    </div>
                </section>
            </main>
        </div>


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
    <script src="./assets/libs/@tarekraafat/autocomplete.js/autoComplete.min.js"></script>
    <script src="./assets/libs/@simonwep/pickr/pickr.es5.min.js"></script>
    <script src="./assets/libs/flatpickr/flatpickr.min.js"></script>
    <script src="./assets/libs/apexcharts/apexcharts.min.js"></script>
    <script src="./assets/js/xintra-tooltip.js?v=1.3"></script>
    <script src="./assets/js/sales-ranking.js?v=2"></script>
    <script src="./assets/js/sales-dashboard.js?v=4.2"></script>
    <script src="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/alertify.min.js"></script>
    <script src="./assets/js/custom.js?v=2"></script>
    <script src="./assets/js/custom-switcher.min.js"></script>
</body>

</html>
