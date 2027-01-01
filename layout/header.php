<header class="app-header sticky" id="header">
    <div class="main-header-container container-fluid">
        <div class="header-content-left">
            <div class="header-element">
                <div class="horizontal-logo">
                    <a class="header-logo" href="index.php">
                        <img alt="Xintra PHPeitor" class="desktop-logo" src="./assets/resources/phpeitor.svg" />
                        <img alt="Xintra" class="toggle-dark" src="./assets/images/brand-logos/toggle-logo.png" />
                        <img alt="Xintra PHPeitor" class="desktop-dark" src="./assets/resources/phpeitor-light.svg" />
                        <img alt="Xintra" class="toggle-logo" src="./assets/images/brand-logos/toggle-logo.png" />
                        <img alt="Xintra" class="toggle-white" src="./assets/images/brand-logos/toggle-logo.png" />
                        <img alt="Xintra PHPeitor" class="desktop-white" src="./assets/resources/phpeitor-light.svg" />
                    </a>
                </div>
            </div>
            <div class="header-element mx-lg-0">
                <a aria-label="Hide Sidebar"
                    class="sidemenu-toggle header-link animated-arrow hor-toggle horizontal-navtoggle"
                    data-bs-toggle="sidebar" href="javascript:void(0);">
                    <span></span>
                </a>
            </div>
            <div class="header-element header-search md:!block !hidden my-auto auto-complete-search">
                <div class="autoComplete_wrapper global-search-launcher">
                    <input aria-haspopup="dialog" aria-controls="global-search-dialog" aria-label="Abrir búsqueda global"
                        aria-keyshortcuts="Control+K Meta+K" autocomplete="off" autocapitalize="off" readonly
                        class="header-search-bar form-control" id="header-search"
                        placeholder="Buscar en toda la aplicación..." title="Buscar en toda la aplicación (Ctrl+K)" type="search" />
                    <kbd class="global-search-launcher-shortcut" aria-hidden="true">Ctrl K</kbd>
                </div>
                <button aria-label="Abrir búsqueda global" class="header-search-icon border-0" id="header-search-open" type="button">
                    <i class="ri-search-line"></i>
                </button>
            </div>
        </div>
        <?php include ROOT . '/layout/navbar.php'; ?>
    </div>
</header>
<link rel="stylesheet" href="./assets/css/global-search.css?v=1">
<link rel="stylesheet" href="./assets/css/dialogs.css?v=1">
<link rel="stylesheet" href="./assets/css/app-base.css?v=4">
<div class="global-search-backdrop" id="global-search-backdrop" hidden>
    <section class="global-search-dialog" id="global-search-dialog" role="dialog" aria-modal="true" aria-labelledby="global-search-title" aria-describedby="global-search-description">
        <div class="global-search-head">
            <div class="global-search-brand-mark" aria-hidden="true"><i class="ri-search-line"></i></div>
            <div class="global-search-head-copy">
                <h2 id="global-search-title">Búsqueda global</h2>
                <p id="global-search-description">Encuentra módulos y accesos de Xintra PHPeitor</p>
            </div>
            <button class="global-search-close" id="global-search-close" type="button" aria-label="Cerrar búsqueda"><i class="ri-close-line"></i></button>
        </div>
        <label class="global-search-field" for="global-search-input">
            <i class="ri-search-line" aria-hidden="true"></i>
            <input id="global-search-input" type="search" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Buscar clientes, productos, ventas..." role="combobox" aria-autocomplete="list" aria-controls="global-search-results" aria-expanded="false">
            <kbd>ESC</kbd>
        </label>
        <div class="global-search-results-heading"><span id="global-search-results-label">Accesos rápidos</span><span id="global-search-count"></span></div>
        <ul id="global-search-results" class="global-search-results" role="listbox" aria-label="Resultados de búsqueda"></ul>
        <div id="global-search-empty" class="global-search-empty" hidden>
            <span class="global-search-empty-icon"><i class="ri-search-eye-line" aria-hidden="true"></i></span>
            <strong id="global-search-empty-title">No encontramos resultados</strong>
            <span id="global-search-empty-copy">Prueba con otra palabra o busca por módulo.</span>
        </div>
        <div id="global-search-live" class="sr-only" role="status" aria-live="polite"></div>
        <footer class="global-search-footer"><span><kbd>↑</kbd><kbd>↓</kbd> navegar</span><span><kbd>↵</kbd> abrir</span><span><kbd>ESC</kbd> cerrar</span><span class="global-search-shortcut-hint">Atajo <kbd>Ctrl</kbd> <kbd>K</kbd></span></footer>
    </section>
</div>
<script src="./assets/js/global-search.js?v=1" defer></script>
<script src="./assets/js/logout.js"></script>
