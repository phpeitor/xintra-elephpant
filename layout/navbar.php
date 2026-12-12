<?php
    require_once ROOT . '/model/notify.php';
    $obj = new Notify();
    $notificaciones = $obj->obtenerNotificacion();
?>

<ul class="header-content-right">
    <li class="header-element md:!hidden block">
        <button aria-label="Abrir búsqueda global" type="button" id="header-search-mobile-trigger" class="header-link global-search-mobile-trigger">
            <i class="bi bi-search header-link-icon" aria-hidden="true"></i>
        </button>
    </li>
    <li class="header-element header-theme-mode hidden !items-center sm:block md:!px-[0.5rem] px-2">
        <a aria-label="anchor"
            class="hs-dark-mode-active:hidden flex hs-dark-mode group flex-shrink-0 justify-center items-center gap-2  rounded-full font-medium transition-all text-xs dark:bg-bgdark dark:hover:bg-black/20 text-textmuted dark:text-textmuted/50 dark:hover:text-white dark:focus:ring-white/10 dark:focus:ring-offset-white/10"
            href="javascript:void(0);" data-hs-theme-click-value="dark">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 header-link-icon" fill="none" viewBox="0 0 24 24"
                stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z">
                </path>
            </svg>
        </a>
        <a aria-label="anchor"
            class="hs-dark-mode-active:flex hidden hs-dark-mode group flex-shrink-0 justify-center items-center gap-2  rounded-full font-medium text-defaulttextcolor  transition-all text-xs dark:bg-bodybg dark:bg-bgdark dark:hover:bg-black/20  dark:hover:text-white dark:focus:ring-white/10 dark:focus:ring-offset-white/10"
            href="javascript:void(0);" data-hs-theme-click-value="light">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 header-link-icon" fill="none" viewBox="0 0 24 24"
                stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z">
                </path>
            </svg>
        </a>
    </li>
    <li class="header-element cart-dropdown hs-dropdown ti-dropdown [--auto-close:inside]">
        <!--<a aria-label="anchor" href="javascript:void(0);" class="header-link hs-dropdown-toggle ti-dropdown-toggle" data-bs-auto-close="outside" data-bs-toggle="dropdown">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 header-link-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"></path>
        </svg>
        <span class="badge bg-secondary rounded-full header-icon-badge text-white" id="cart-icon-badge">5</span> 
        </a>-->
        <div class="main-header-dropdown hs-dropdown-menu ti-dropdown-menu hidden" data-popper-placement="none"
            role="menu">
            <div class="p-4">
                <div class="flex items-center justify-between">
                    <p class="mb-0 text-[15px] font-medium">Cart Items<span
                            class="badge bg-primarytint2color text-white ms-1 !py-[0.15rem] rounded-full"
                            id="cart-data">5</span></p>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-medium text-textmuted dark:text-textmuted/50">Sub Total : </span>
                        <h6 class="mb-0"> $740</h6>
                    </div>
                </div>
            </div>
            <hr class="dropdown-divider">
            <ul class="list-none mb-0" id="header-cart-items-scroll" data-simplebar="init">
                <div class="simplebar-wrapper" style="margin: 0px;">
                    <div class="simplebar-height-auto-observer-wrapper">
                        <div class="simplebar-height-auto-observer"></div>
                    </div>
                    <div class="simplebar-mask">
                        <div class="simplebar-offset" style="right: 0px; bottom: 0px;">
                            <div class="simplebar-content-wrapper" tabindex="0" role="region"
                                aria-label="scrollable content" style="height: auto; overflow: hidden;">
                                <div class="simplebar-content" style="padding: 0px;">
                                    <li class="ti-dropdown-item block">
                                        <div class="flex items-center cart-dropdown-item gap-4">
                                            <div class="leading-none"> <span class="avatar avatar-xl bg-primary/10">
                                                    <img src="./assets/images/ecommerce/png/30.png"
                                                        alt="Wireless Headphones"> </span> </div>
                                            <div class="flex-auto">
                                                <div class="flex items-center justify-between mb-0">
                                                    <div class="mb-0 text-[14px] font-medium">
                                                        <a href="#">Wireless Headphones</a>
                                                        <div class="truncate">
                                                            <p
                                                                class="mb-0 header-cart-text truncate text-[11px] text-textmuted dark:text-textmuted/50">
                                                                Wireless freedom with crystal-clear sound and
                                                                comfortable </p>
                                                            <h6 class="font-medium mb-0 mt-1"><span
                                                                    class="text-success font-normal me-1 text-[11px] inline-block">(Qty
                                                                    : 1)</span>$78</h6>
                                                        </div>
                                                    </div>
                                                    <div class="text-end">
                                                        <a href="javascript:void(0);"
                                                            class="header-cart-remove dropdown-item-close"
                                                            aria-label="anchor"><i class="ri-close-line"></i></a>
                                                        <h6 class="font-medium mb-0 mt-3"><span
                                                                class="text-info op-4 font-normal me-1 text-[11px] inline-block">Total
                                                                :</span>$75</h6>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </li>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="simplebar-placeholder" style="width: 0px; height: 0px;"></div>
                </div>
                <div class="simplebar-track simplebar-horizontal" style="visibility: hidden;">
                    <div class="simplebar-scrollbar" style="width: 0px; display: none;"></div>
                </div>
                <div class="simplebar-track simplebar-vertical" style="visibility: hidden;">
                    <div class="simplebar-scrollbar" style="height: 0px; display: none;"></div>
                </div>
            </ul>
            <div class="p-4 empty-header-item border-t grid items-center"> <a href="#"
                    class="ti-btn ti-btn-primary btn-wave text-center waves-effect waves-light">Proceed to checkout</a>
            </div>
            <div class="p-[3rem] empty-item hidden">
                <div class="text-center">
                    <span class="avatar avatar-xl avatar-rounded bg-primary/10 !text-primary"> <i
                            class="ri-shopping-cart-2-line fs-2"></i> </span>
                    <h6 class="font-medium mb-1 mt-3">Your Cart is Empty</h6>
                    <span class="mb-3 font-normal text-[13px] block">Add some items to make me happy :)</span> <a
                        href="#"
                        class="ti-btn bg-primarytint1color text-white btn-wave ti-btn-sm m-1 waves-effect waves-light"
                        data-abc="true">continue shopping <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
    </li>

    <li class="header-element notifications-dropdown !hidden xl:!block hs-dropdown ti-dropdown [--auto-close:inside]">
        <a aria-label="anchor" href="javascript:void(0);" class="header-link hs-dropdown-toggle ti-dropdown-toggle"
            data-bs-toggle="dropdown" data-bs-auto-close="outside" id="messageDropdown" aria-expanded="false">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 header-link-icon" fill="none" viewBox="0 0 24 24"
                stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0M3.124 7.5A8.969 8.969 0 0 1 5.292 3m13.416 0a8.969 8.969 0 0 1 2.168 4.5">
                </path>
            </svg>
            <span class="badge bg-secondary rounded-full header-icon-badge text-white" id="notification-icon-badge">
                <?= count($notificaciones ?? []) ?>
            </span>
        </a>
        <div class="main-header-dropdown hs-dropdown-menu ti-dropdown-menu hidden" data-popper-placement="none"
            role="menu">

            <div class="p-4">
                <div class="flex items-center justify-between">
                    <p class="mb-0 text-[15px] font-medium">Notifications</p>
                    <span class="badge bg-secondary text-white rounded-sm" id="notification-data">
                        <?= count($notificaciones ?? []) ?>
                    </span>
                </div>
            </div>

            <div class="dropdown-divider"></div>

            <ul class="list-none mb-0" id="header-notification-scroll" data-simplebar="init">
                <div class="simplebar-content" style="padding: 0px;">

                    <?php if (!empty($notificaciones)): ?>
                    <?php foreach ($notificaciones as $n): ?>
                    <?php
                        static $userFaces = [];

                        $faces = [
                            1 => ['11.jpg', '12.jpg', '10.jpg', '14.jpg'],
                            2 => ['1.jpg', '3.jpg', '6.jpg'],  
                        ];

                        if (isset($userFaces[$n['usuario']])) {
                            $img = $userFaces[$n['usuario']];
                        } else {
                            $sexo = (int)($n['sexo'] ?? 1);
                            $imgs = $faces[$sexo] ?? $faces[1];
                            $imgSeleccionada = './assets/images/faces/' . $imgs[array_rand($imgs)];
                            $userFaces[$n['usuario']] = $imgSeleccionada;
                            $img = $imgSeleccionada;
                        }

                        if ($n['origen'] === 'login') {
                            $titulo = 'Login Request';
                            $texto = "<span class='text-info'>{$n['usuario']}</span> ha iniciado sesión";
                            $fecha = $n['fecha']; 
                            $url = '#';
                        } else {
                            $titulo = 'Ticket Request';
                            $colores = ['success', 'purplemain', 'primarytint3color', 'primarytint2color'];
                            $color = $colores[array_rand($colores)];
                            $texto = "<span class='text-{$color}'>{$n['usuario']}</span> tiene un ticket #{$n['id_ticket']}";
                            $fecha = substr($n['fecha'], 0, 10); 
                            $url = 'upd_ticket.php?hash=' . $n['hash_ticket'];
                        }
                    ?>

                    <li class="ti-dropdown-item block">
                        <div class="flex items-center">
                            <div class="pe-2 leading-none">
                                <span class="avatar avatar-md bg-success avatar-rounded">
                                    <img src="<?= $img ?>" alt="user">
                                </span>
                            </div>

                            <div class="grow flex items-center justify-between">
                                <div>
                                    <p class="mb-0 font-medium"><a href="<?= $url ?>"><?= $titulo ?></a></p>
                                    <div
                                        class="text-textmuted dark:text-textmuted/50 font-normal text-xs header-notification-text truncate">
                                        <?= $texto ?>
                                    </div>
                                    <div class="font-normal text-[10px] text-textmuted dark:text-textmuted/50 op-8">
                                        <?= $fecha ?>
                                    </div>
                                </div>
                                <div>
                                    <a aria-label="anchor" href="javascript:void(0);"
                                        class="min-w-fit-content dropdown-item-close1">
                                        <i class="ri-close-line"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <li class="text-center text-sm text-gray-500 p-3">
                        No hay notificaciones disponibles.
                    </li>
                    <?php endif; ?>

                </div>
            </ul>

            <div class="p-4 empty-header-item1 border-t">
                <div class="grid"> <a href="javascript:void(0);"
                        class="ti-btn ti-btn-primary btn-wave waves-effect waves-light">View All</a> </div>
            </div>
            <div class="p-[3rem] empty-item1 hidden">
                <div class="text-center">
                    <span class="avatar avatar-xl avatar-rounded bg-secondary/10 !text-secondary"> <i
                            class="ri-notification-off-line fs-2"></i> </span>
                    <h6 class="font-medium mt-3">No New Notifications</h6>
                </div>
            </div>
        </div>
    </li>
    <li class="header-element header-fullscreen">
        <a onclick="openFullscreen();" href="javascript:void(0);" class="header-link" aria-label="anchor">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 full-screen-open header-link-icon" fill="none"
                viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15">
                </path>
            </svg>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 full-screen-close header-link-icon hidden"
                fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M9 9V4.5M9 9H4.5M9 9 3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5 5.25 5.25">
                </path>
            </svg>
        </a>
    </li>
    <li class="header-element ti-dropdown hs-dropdown">
        <a aria-label="anchor" href="javascript:void(0);" class="header-link hs-dropdown-toggle ti-dropdown-toggle"
            id="mainHeaderProfile" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
            <div class="flex items-center">
                <div> <img src="./assets/images/faces/15.jpg" alt="Perfil de <?= htmlspecialchars((string)($_SESSION['session_nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="avatar avatar-sm mb-0"> </div>
            </div>
        </a>
        <ul class="main-header-dropdown hs-dropdown-menu ti-dropdown-menu pt-0 overflow-hidden header-profile-dropdown hidden"
            aria-labelledby="mainHeaderProfile" role="menu">
            <li>
                <div
                    class="ti-dropdown-item text-center border-b border-defaultborder dark:border-defaultborder/10 block">
                    <span><?= htmlspecialchars((string)($_SESSION['session_nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="block text-xs text-textmuted dark:text-textmuted/50"><?= htmlspecialchars((string)($_SESSION['session_usuario'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </li>
            <li><a class="ti-dropdown-item flex items-center" href="profile.php"><i
                        class="fe fe-user p-1 rounded-full bg-primary/10 text-primary me-2 text-[1rem]"></i>Mi perfil</a>
            </li>
            <li class="border-t border-defaultborder dark:border-defaultborder/10 bg-light"><a
                    class="ti-dropdown-item flex items-center" href="#"><i
                        class="fe fe-help-circle p-1 rounded-full bg-primary/10 text-primary set me-2 text-[1rem]"></i>Help</a>
            </li>
            <li><a class="ti-dropdown-item flex items-center" href="controller/logout.php" id="logout-btn"><i
                        class="fe fe-lock p-1 rounded-full bg-primary/10 text-primary ut me-2 text-[1rem]"></i>Log
                    Out</a></li>
        </ul>
    </li>
    <li class="header-element">
        <a href="javascript:void(0);" class="header-link switcher-icon" data-hs-overlay="#hs-overlay-switcher"
            aria-label="anchor">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 header-link-icon" fill="none" viewBox="0 0 24 24"
                stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z">
                </path>
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"></path>
            </svg>
        </a>
    </li>
</ul>
