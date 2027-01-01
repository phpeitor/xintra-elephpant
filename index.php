<?php
require_once __DIR__ . '/config/bootstrap.php';

if (isset($_SESSION['session_usuario'])) {
    header('Location: home.php');
    exit;
}

$turnstileSiteKey = $_ENV['TURNSTILE_SITE_KEY'] ?? '';
$backgroundVideo = 'video' . random_int(1, 3) . '.mp4';
?>
<!doctype html>
<html lang="es" class="login-page">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#edf3f7">
  <title>Ingresar | Xintra PHPeitor</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='75'>🐘</text></svg>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./assets/css/login-xintra.css?v=6">
  <link rel="stylesheet" href="./assets/css/login-yeti-ux.css?v=10">
  <link rel="stylesheet" href="./assets/css/app-base.css?v=5">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/alertify.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/themes/default.min.css">
</head>
<body>
<video class="page-video" autoplay muted loop playsinline preload="metadata" aria-hidden="true">
  <source src="./assets/resources/<?= htmlspecialchars($backgroundVideo, ENT_QUOTES, 'UTF-8') ?>" type="video/mp4">
</video>
<div class="page-wash" aria-hidden="true"></div>
<main id="login-app" class="login-shell" data-has-turnstile="<?= $turnstileSiteKey !== '' ? '1' : '0' ?>">
  <section class="login-panel" aria-label="Ingreso a Xintra PHPeitor">
    <header class="login-header">
      <a class="brand" href="./index.php" aria-label="Xintra PHPeitor">
        <img src="./assets/resources/phpeitor.svg?v=2" alt="Xintra PHPeitor" class="brand-logo" width="170" height="34">
      </a>
      <ol class="login-steps" aria-label="Pasos para ingresar">
        <li id="step-verify" class="is-active" aria-current="step"><b>1</b> Verifica</li>
        <li id="step-login"><b>2</b> Ingresa</li>
      </ol>
    </header>

    <div class="login-content">
      <p class="step-caption"><span id="step-index">01</span><span>/</span><span id="step-caption">Verificación segura</span></p>
      <section class="verify-step" id="verify-step" aria-labelledby="verify-title">
        <div class="heading-row">
          <span class="security-mark" id="security-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span>
          <div><h1 id="verify-title">Verifica que eres tú</h1><p id="verify-copy">Completa la verificación para abrir tu espacio de trabajo.</p></div>
        </div>

        <div class="security-visual" id="security-visual" aria-hidden="true">
          <div class="visual-grid"></div>
          <div class="verify-bubbles"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
          <div class="visual-topline"><span class="signal-dot"></span> RESUMEN DE VENTAS <span class="visual-lock">HOY · EN VIVO</span></div>
          <div class="flow-graphic">
            <div class="sales-card">
              <div class="sales-card-head"><span>VENTAS</span><b>+12.8%</b></div>
              <strong>S/ 4,280</strong><small>vs. ayer</small>
              <svg class="sales-trend" viewBox="0 0 112 30" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                  <path id="sales-curve" d="M2 25 C10 25 10 19 17 19 S23 24 30 22 S38 10 45 13 S54 22 62 15 S70 6 77 9 S86 15 93 8 S102 5 110 3"/>
                  <linearGradient id="sales-shade" x2="0" y2="1">
                    <stop stop-color="#32a582" stop-opacity=".32"/>
                    <stop offset="1" stop-color="#32a582" stop-opacity="0"/>
                  </linearGradient>
                </defs>
                <use href="#sales-curve" fill="none" stroke="#cadae2" stroke-width="2"/>
                <g class="sales-trace">
                  <path d="M2 25 C10 25 10 19 17 19 S23 24 30 22 S38 10 45 13 S54 22 62 15 S70 6 77 9 S86 15 93 8 S102 5 110 3 V30 H2Z" fill="url(#sales-shade)"/>
                  <use href="#sales-curve" fill="none" stroke="#16836d" stroke-width="2.5" stroke-linecap="round"/>
                </g>
              </svg>
            </div>
            <div class="flow-path"><i></i><i></i><i></i></div>
            <div class="sales-order"><span class="order-icon"><svg viewBox="0 0 24 24"><path d="M4 5h2l2 10h9l2-7H7M10 19h.01M17 19h.01"/><path d="M9 9h8M10 12h6"/></svg></span><b>Venta registrada</b><small>Pedido #0248 · S/ 320</small><span class="order-check">✓</span></div>
          </div>
          <div class="visual-bottomline"><span>PRODUCTOS</span><span class="visual-divider"></span><span>VENTAS</span><span class="visual-divider"></span><span>CRECIMIENTO</span></div>
        </div>

        <?php if ($turnstileSiteKey !== ''): ?>
          <div class="turnstile-box">
            <div class="turnstile-copy"><span class="turnstile-check">✓</span><span><strong>Verificación de seguridad</strong><small>Confirma que eres una persona</small></span></div>
            <div class="cf-turnstile" data-sitekey="<?= htmlspecialchars($turnstileSiteKey, ENT_QUOTES, 'UTF-8') ?>" data-theme="light" data-callback="xintraTurnstileSuccess" data-expired-callback="xintraTurnstileExpired" data-error-callback="xintraTurnstileExpired"></div>
          </div>
        <?php else: ?>
          <div class="turnstile-box turnstile-local"><span class="turnstile-check">✓</span><span><strong>Protección de acceso activa</strong><small>Continúa con la verificación Xintra</small></span></div>
        <?php endif; ?>

        <div class="verify-progress" aria-label="Progreso de verificación">
          <span class="progress-step is-current" data-progress="0"><i></i>Identidad</span><span class="progress-line"></span>
          <span class="progress-step" data-progress="1"><i></i>Seguridad</span><span class="progress-line"></span>
          <span class="progress-step" data-progress="2"><i></i>Acceso</span>
        </div>
        <button class="verify-button" id="verify-button" type="button" aria-describedby="verify-hint" <?= $turnstileSiteKey !== '' ? 'disabled data-waiting' : '' ?>>
          <span class="verify-fill" id="verify-fill"></span>
          <span class="verify-label"><svg viewBox="0 0 24 24"><path d="M12 3v12m-5-5 5 5 5-5M5 17v3h14v-3"/></svg><span id="verify-label"><?= $turnstileSiteKey !== '' ? 'Esperando a Cloudflare' : 'Mantén presionado para verificar' ?></span></span>
        </button>
        <p class="verify-hint" id="verify-hint" role="status"><?= $turnstileSiteKey !== '' ? 'El botón se habilitará al completar el control de seguridad.' : 'Mantén presionado hasta completar la verificación' ?></p>
        <p class="sr-only" id="verify-live" aria-live="polite"></p>
      </section>

      <form id="credentials-form" class="credentials-form" hidden novalidate>
        <p class="form-eyebrow">VERIFICACIÓN COMPLETADA</p>
        <h1 id="form-title">Bienvenido</h1>
        <p class="form-copy">Ingresa tus credenciales para continuar a tu espacio de trabajo.</p>
        <label class="field" id="loginEmailLabel" for="loginEmail"><span>Usuario</span><div class="input-shell"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg><input id="loginEmail" type="text" maxlength="25" placeholder="Tu usuario" autocomplete="username" autocapitalize="none" required></div></label>
        <div class="field"><label class="field-caption" id="loginPasswordLabel" for="loginPassword">Contraseña</label><div class="input-shell" id="showPasswordToggle"><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3"/></svg><input id="loginPassword" type="password" maxlength="30" placeholder="Ingresa tu contraseña" autocomplete="current-password" required><label id="toggle-password" class="password-toggle" aria-label="Mostrar contraseña" aria-pressed="false"><input id="showPasswordCheck" type="checkbox" aria-label="Mostrar contraseña"><svg viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></label></div></div>
        <p class="login-error" id="login-error" role="alert" aria-live="polite"></p>
        <button class="login-button" id="login-submit" type="submit"><span id="login-submit-label">Ingresar</span><svg viewBox="0 0 24 24"><path d="M5 12h14m-7-7 7 7-7 7"/></svg></button>
        <p class="secure-footnote"><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3"/></svg> Conexión protegida y cifrada</p>
      </form>
    </div>
    <footer class="login-footer"><span>© <?= date('Y') ?> Xintra PHPeitor</span><span>Una plataforma · infinitas posibilidades</span></footer>
  </section>

  <aside class="yeti-panel" aria-label="Xintra PHPeitor, gestión para crecer">
    <div class="yeti-backdrop-glow"></div><div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
    <div class="mascot-stage" id="mascot-stage">
      <div class="stage-ring ring-back"></div><div class="stage-ring ring-front"></div>
      <span class="spark spark-a">✦</span><span class="spark spark-b">✧</span><span class="spark spark-c">✦</span>
      <span class="data-orbit orbit-a"><i></i></span><span class="data-orbit orbit-b"><i></i></span><span class="data-orbit orbit-c"><i></i></span>
      <button type="button" class="yeti-badge" id="play-yeti" aria-label="Jugar con el Yeti" title="Jugar con el Yeti">
      <svg class="yeti-svg mySVG svgContainer" id="yeti-mascot" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 200 200" role="img" aria-label="Yeti Xintra">
        <defs><circle id="armMaskPath" cx="100" cy="100" r="100"/></defs><clipPath id="armMask"><use xlink:href="#armMaskPath" overflow="visible"/></clipPath>
        <circle cx="100" cy="100" r="100" fill="#a9ddf3"/>
        <g class="body"><path class="bodyBGchanged svg-variant-hidden" fill="#fff" d="M200 122h-35h-14.9V72c0-27.6-22.4-50-50-50s-50 22.4-50 50v50H35.8H0l0 91h200L200 122z"/><path class="bodyBGnormal" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="#fff" d="M200 158.5c0-20.2-14.8-36.5-35-36.5h-14.9V72.8c0-27.4-21.7-50.4-49.1-50.8-28-.5-50.9 22.1-50.9 50v50H35.8C16 122 0 138 0 157.8V213h200v-54.5z"/><path fill="#DDF1FA" d="M100 156.4c-22.9 0-43 11.1-54.1 27.7 15.6 10 34.2 15.9 54.1 15.9s38.5-5.8 54.1-15.9c-11.1-16.6-31.2-27.7-54.1-27.7z"/></g>
        <g class="earL"><g class="outerEar" fill="#ddf1fa" stroke="#3a5e77" stroke-width="2.5"><circle cx="47" cy="83" r="11.5"/><path d="M46.3 78.9c-2.3 0-4.1 1.9-4.1 4.1 0 2.3 1.9 4.1 4.1 4.1" stroke-linecap="round" stroke-linejoin="round"/></g><g class="earHair"><rect x="51" y="64" fill="#fff" width="15" height="35"/><path d="M53.4 62.8C48.5 67.4 45 72.2 42.8 77c3.4-.1 6.8-.1 10.1.1-4 3.7-6.8 7.6-8.2 11.6 2.1 0 4.2 0 6.3.2-2.6 4.1-3.8 8.3-3.7 12.5 1.2-.7 3.4-1.4 5.2-1.9" fill="#fff" stroke="#3a5e77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></g></g>
        <g class="earR"><g class="outerEar"><circle fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" cx="153" cy="83" r="11.5"/><path fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M153.7 78.9c2.3 0 4.1 1.9 4.1 4.1 0 2.3-1.9 4.1-4.1 4.1"/></g><g class="earHair"><rect x="134" y="64" fill="#fff" width="15" height="35"/><path fill="#fff" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M146.6 62.8c4.9 4.6 8.4 9.4 10.6 14.2-3.4-.1-6.8-.1-10.1.1 4 3.7 6.8 7.6 8.2 11.6-2.1 0-4.2 0-6.3.2 2.6 4.1 3.8 8.3 3.7 12.5-1.2-.7-3.4-1.4-5.2-1.9"/></g></g>
        <path class="chin" d="M84.1 121.6c2.7 2.9 6.1 5.4 9.8 7.5l.9-4.5c2.9 2.5 6.3 4.8 10.2 6.5 0-1.9-.1-3.9-.2-5.8 3 1.2 6.2 2 9.7 2.5-.3-2.1-.7-4.1-1.2-6.1" fill="none" stroke="#3a5e77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
        <path class="face" fill="#DDF1FA" d="M134.5 46v35.5c0 21.815-15.446 39.5-34.5 39.5S65.5 103.315 65.5 81.5V46"/><path class="hair" fill="#fff" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M81.457 27.929c1.755-4.084 5.51-8.262 11.253-11.77.979 2.565 1.883 5.14 2.712 7.723 3.162-4.265 8.626-8.27 16.272-11.235-.737 3.293-1.588 6.573-2.554 9.837 4.857-2.116 11.049-3.64 18.428-4.156-2.403 3.23-5.021 6.391-7.852 9.474"/>
        <g class="eyebrow"><path fill="#fff" d="M138.142 55.064c-4.93 1.259-9.874 2.118-14.787 2.599-.336 3.341-.776 6.689-1.322 10.037-4.569-1.465-8.909-3.222-12.996-5.226-.98 3.075-2.07 6.137-3.267 9.179-5.514-3.067-10.559-6.545-15.097-10.329-1.806 2.889-3.745 5.73-5.816 8.515-7.916-4.124-15.053-9.114-21.296-14.738l1.107-11.768h73.475v11.731z"/><path fill="#fff" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M63.56 55.102c6.243 5.624 13.38 10.614 21.296 14.738 2.071-2.785 4.01-5.626 5.816-8.515 4.537 3.785 9.583 7.263 15.097 10.329 1.197-3.043 2.287-6.104 3.267-9.179 4.087 2.004 8.427 3.761 12.996 5.226.545-3.348.986-6.696 1.322-10.037 4.913-.481 9.857-1.34 14.787-2.599"/></g>
        <g class="eyeL"><circle cx="85.5" cy="78.5" r="3.5" fill="#3a5e77"/><circle cx="84" cy="76" r="1" fill="#fff"/></g><g class="eyeR"><circle cx="114.5" cy="78.5" r="3.5" fill="#3a5e77"/><circle cx="113" cy="76" r="1" fill="#fff"/></g>
        <g class="mouth">
          <path class="mouthBG" fill="#617E92" d="M100.2,101c-0.4,0-1.4,0-1.8,0c-2.7-0.3-5.3-1.1-8-2.5c-0.7-0.3-0.9-1.2-0.6-1.8c0.2-0.5,0.7-0.7,1.2-0.7c0.2,0,0.5,0.1,0.6,0.2c3,1.5,5.8,2.3,8.6,2.3s5.7-0.7,8.6-2.3c0.2-0.1,0.4-0.2,0.6-0.2c0.5,0,1,0.3,1.2,0.7c0.4,0.7,0.1,1.5-0.6,1.9c-2.6,1.4-5.3,2.2-7.9,2.5C101.7,101,100.5,101,100.2,101z"/>
          <path class="mouthSmallBG svg-variant-hidden" fill="#617E92" d="M100.2,101c-0.4,0-1.4,0-1.8,0c-2.7-0.3-5.3-1.1-8-2.5c-0.7-0.3-0.9-1.2-0.6-1.8c0.2-0.5,0.7-0.7,1.2-0.7c0.2,0,0.5,0.1,0.6,0.2c3,1.5,5.8,2.3,8.6,2.3s5.7-.7 8.6-2.3c0.2-.1.4-.2.6-.2.5 0 1 .3 1.2.7.4.7.1 1.5-.6 1.9-2.6 1.4-5.3 2.2-7.9 2.5C101.7,101,100.5,101,100.2,101z"/>
          <path class="mouthMediumBG svg-variant-hidden" d="M95,104.2c-4.5,0-8.2-3.7-8.2-8.2v-2c0-1.2,1-2.2,2.2-2.2h22c1.2,0,2.2,1,2.2,2.2v2c0,4.5-3.7,8.2-8.2,8.2H95z"/>
          <path class="mouthLargeBG svg-variant-hidden" d="M100 110.2c-9 0-16.2-7.3-16.2-16.2 0-2.3 1.9-4.2 4.2-4.2h24c2.3 0 4.2 1.9 4.2 4.2 0 9-7.2 16.2-16.2 16.2z" fill="#617e92" stroke="#3a5e77" stroke-linejoin="round" stroke-width="2.5"/>
          <defs><path id="mouthMaskPath" d="M100.2,101c-0.4,0-1.4,0-1.8,0c-2.7-0.3-5.3-1.1-8-2.5c-0.7-0.3-0.9-1.2-0.6-1.8c0.2-0.5,0.7-0.7,1.2-0.7c0.2,0,0.5,0.1,0.6,0.2c3,1.5,5.8,2.3,8.6,2.3s5.7-0.7,8.6-2.3c0.2-0.1,0.4-0.2,0.6-0.2c0.5,0,1,0.3,1.2,0.7c0.4,0.7,0.1,1.5-0.6,1.9c-2.6,1.4-5.3,2.2-7.9,2.5C101.7,101,100.5,101,100.2,101z"/></defs>
          <clipPath id="mouthMask"><use xlink:href="#mouthMaskPath" overflow="visible"/></clipPath>
          <g clip-path="url(#mouthMask)"><g class="tongue"><circle cx="100" cy="107" r="8" fill="#cc4a6c"/><ellipse class="tongueHighlight" cx="100" cy="100.5" rx="3" ry="1.5" opacity=".1" fill="#fff"/></g></g>
          <path clip-path="url(#mouthMask)" class="tooth" fill="#fff" d="M106,97h-4c-1.1,0-2-0.9-2-2v-2h8v2C108,96.1,107.1,97,106,97z"/>
          <path class="mouthOutline" fill="none" stroke="#3A5E77" stroke-width="2.5" stroke-linejoin="round" d="M100.2,101c-0.4,0-1.4,0-1.8,0c-2.7-0.3-5.3-1.1-8-2.5c-0.7-0.3-0.9-1.2-0.6-1.8c0.2-0.5,0.7-0.7,1.2-0.7c0.2,0,0.5,0.1,0.6,0.2c3,1.5,5.8,2.3,8.6,2.3s5.7-0.7,8.6-2.3c0.2-0.1,0.4-0.2,0.6-0.2c0.5,0,1,0.3,1.2,0.7c0.4,0.7,0.1,1.5-0.6,1.9c-2.6,1.4-5.3,2.2-7.9,2.5C101.7,101,100.5,101,100.2,101z"/>
        </g>
        <path class="nose" d="M97.7 79.9h4.7c1.9 0 3 2.2 1.9 3.7l-2.3 3.3c-.9 1.3-2.9 1.3-3.8 0l-2.3-3.3c-1.3-1.6-.2-3.7 1.8-3.7z" fill="#3a5e77"/>
        <g class="result-face face-failure" fill="none" stroke="#39596d" stroke-width="2.8" stroke-linecap="round">
          <path d="M79 75q5 1 10-4m22 0q5 5 10 4"/>
          <circle cx="86" cy="81" r="2.6" fill="#39596d"/><circle cx="114" cy="81" r="2.6" fill="#39596d"/>
          <path d="M90 101q9-12 20-2"/>
        </g>
        <g class="result-face face-success" stroke="#39596d" stroke-linecap="round" stroke-width="2.8">
          <path d="M79 81q6-10 12 0m18 0q6-10 12 0" fill="none"/>
          <path d="M87 95q13 4 26 0c-2 17-24 17-26 0Z" fill="#58768a"/>
          <path d="M91 97q9 2 18 0" fill="none" stroke="#fff"/>
          <g fill="#e9a59f" stroke="none"><ellipse cx="77" cy="88" rx="5" ry="2.4"/><ellipse cx="123" cy="88" rx="5" ry="2.4"/></g>
        </g>
        <g class="play-face" fill="none" stroke="#39596d" stroke-width="2.8" stroke-linecap="round">
          <path d="M109 80q6-7 12 0M88 96q12 16 25-2"/>
          <path d="M119 86l3-2m1 5 3-2" stroke="#e49a99"/>
        </g>
        <g class="bubble-face">
          <defs>
            <radialGradient id="soap-film" cx=".34" cy=".25" r=".8">
              <stop stop-color="#fff" stop-opacity=".85"/><stop offset=".45" stop-color="#a8edfc" stop-opacity=".4"/>
              <stop offset=".82" stop-color="#82cedf" stop-opacity=".7"/><stop offset="1" stop-color="#dcb7ef"/>
            </radialGradient>
            <g id="soap-bubble">
              <circle r="8" fill="url(#soap-film)" stroke="#639eb3" stroke-width=".8"/>
              <path d="M-5-2q1-3 4-3" fill="none" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
            </g>
          </defs>
          <g class="puffed-cheeks" fill="#c0e4ee" stroke="#98c7d6" stroke-width="1">
            <ellipse cx="79" cy="95" rx="9" ry="7"/><ellipse cx="121" cy="95" rx="9" ry="7"/>
          </g>
          <ellipse cx="102" cy="99" rx="4" ry="5" fill="#39596d"/>
          <g transform="translate(107 98)">
            <use class="blown-bubble" href="#soap-bubble"/>
            <use class="blown-bubble" href="#soap-bubble"/>
            <use class="blown-bubble" href="#soap-bubble"/>
          </g>
        </g>
        <g class="laugh-face" stroke="#39596d" stroke-width="2.6" stroke-linecap="round">
          <path d="m80 75 9 5-9 3m40-8-9 5 9 3" fill="none"/>
          <path d="M87 94q13 5 26 0c0 19-25 20-26 0Z" fill="#537287"/>
          <path d="M95 105q5-5 11-1" fill="none" stroke="#ef9ba8"/>
        </g>
        <g class="arms" clip-path="url(#armMask)">
          <g class="armL" visibility="hidden">
            <polygon fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" points="121.3,98.4 111,59.7 149.8,49.3 169.8,85.4"/>
            <path fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" d="M134.4,53.5l19.3-5.2c2.7-.7 5.4.9 6.1 3.5v0c.7 2.7-.9 5.4-3.5 6.1L146 60.7"/>
            <path fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" d="M150.9,59.4l26-7c2.7-.7 5.4.9 6.1 3.5v0c.7 2.7-.9 5.4-3.5 6.1l-21.3 5.7"/>
            <g class="twoFingers">
              <path fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" d="M158.3,67.8l23.1-6.2c2.7-.7 5.4.9 6.1 3.5v0c.7 2.7-.9 5.4-3.5 6.1l-23.1 6.2"/>
              <path fill="#A9DDF3" d="M180.1,65l2.2-.6c1.1-.3 2.2.3 2.4 1.4v0c.3 1.1-.3 2.2-1.4 2.4l-2.2.6-1-3.2z"/>
              <path fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" d="M160.8,77.5l19.4-5.2c2.7-.7 5.4.9 6.1 3.5v0c.7 2.7-.9 5.4-3.5 6.1l-18.3 4.9"/>
              <path fill="#A9DDF3" d="M178.8,75.7l2.2-.6c1.1-.3 2.2.3 2.4 1.4v0c.3 1.1-.3 2.2-1.4 2.4l-2.2.6-1-3.2z"/>
            </g>
            <path fill="#A9DDF3" d="M175.5,55.9l2.2-.6c1.1-.3 2.2.3 2.4 1.4v0c.3 1.1-.3 2.2-1.4 2.4l-2.2.6-1-3.8z"/>
            <path fill="#A9DDF3" d="M152.1,50.4l2.2-.6c1.1-.3 2.2.3 2.4 1.4v0c.3 1.1-.3 2.2-1.4 2.4l-2.2.6-1-3.8z"/>
            <path fill="#fff" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M123.5,97.8c-41.4,14.9-84.1,30.7-108.2,35.5L1.2,81c33.5-9.9,71.9-16.5,111.9-21.8"/>
            <path fill="#fff" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M108.5,60.4c7.7-5.3,14.3-8.4,22.8-13.2-2.4,5.3-4.7,10.3-6.7,15.1 4.3.3,8.4.7,12.3,1.3-4.2,5-8.1,9.6-11.5,13.9 3.1,1.1,6,2.4,8.7,3.8-1.4,2.9-2.7,5.8-3.9,8.5 2.5,3.5,4.6,7.2,6.3,11-4.9-.8-9-.7-16.2-2.7"/>
            <path fill="#fff" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M94.5,103.8c-.6,4-3.8,8.9-9.4,14.7-2.6-1.8-5-3.7-7.2-5.7-2.5,4.1-6.6,8.8-12.2,14-1.9-2.2-3.4-4.5-4.5-6.9-4.4,3.3-9.5,6.9-15.4,10.8-.2-3.4.1-7.1 1.1-10.9"/>
            <path fill="#fff" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M97.5,63.9c-1.7-2.4-5.9-4.1-12.4-5.2-.9,2.2-1.8,4.3-2.5,6.5-3.8-1.8-9.4-3.1-17-3.8.5,2.3,1.2,4.5,1.9,6.8-5-.6-11.2-.9-18.4-1 2,2.9.9,3.5 3.9,6.2"/>
          </g>
          <g class="armR" visibility="hidden">
            <path fill="#DDF1FA" stroke="#3A5E77" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" stroke-width="2.5" d="M265.4 97.3l10.4-38.6-38.9-10.5-20 36.1z"/>
            <path fill="#DDF1FA" stroke="#3A5E77" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" stroke-width="2.5" d="M252.4 52.4 233 47.2c-2.7-.7-5.4.9-6.1 3.5-.7 2.7.9 5.4 3.5 6.1l10.3 2.8M226 76.4l-19.4-5.2c-2.7-.7-5.4.9-6.1 3.5-.7 2.7.9 5.4 3.5 6.1l18.3 4.9M228.4 66.7l-23.1-6.2c-2.7-.7-5.4.9-6.1 3.5-.7 2.7.9 5.4 3.5 6.1l23.1 6.2M235.8 58.3l-26-7c-2.7-.7-5.4.9-6.1 3.5-.7 2.7.9 5.4 3.5 6.1l21.3 5.7"/>
            <path fill="#A9DDF3" d="M207.9 74.7l-2.2-.6c-1.1-.3-2.2.3-2.4 1.4-.3 1.1.3 2.2 1.4 2.4l2.2.6 1-3.8zM206.7 64l-2.2-.6c-1.1-.3-2.2.3-2.4 1.4-.3 1.1.3 2.2 1.4 2.4l2.2.6 1-3.8zM211.2 54.8l-2.2-.6c-1.1-.3-2.2.3-2.4 1.4-.3 1.1.3 2.2 1.4 2.4l2.2.6 1-3.8zM234.6 49.4l-2.2-.6c-1.1-.3-2.2.3-2.4 1.4-.3 1.1.3 2.2 1.4 2.4l2.2.6 1-3.8z"/>
            <path fill="#fff" stroke="#3A5E77" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M263.3 96.7c41.4 14.9 84.1 30.7 108.2 35.5l14-52.3C352 70 313.6 63.5 273.6 58.1"/>
            <path fill="#fff" stroke="#3A5E77" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M278.2 59.3l-18.6-10 2.5 11.9-10.7 6.5 9.9 8.7-13.9 6.4 9.1 5.9-13.2 9.2 23.1-.9M284.5 100.1c-.4 4 1.8 8.9 6.7 14.8 3.5-1.8 6.7-3.6 9.7-5.5 1.8 4.2 5.1 8.9 10.1 14.1 2.7-2.1 5.1-4.4 7.1-6.8 4.1 3.4 9 7 14.7 11 1.2-3.4 1.8-7 1.7-10.9M314 66.7s5.4-5.7 12.6-7.4c1.7 2.9 3.3 5.7 4.9 8.6 3.8-2.5 9.8-4.4 18.2-5.7.1 3.1.1 6.1 0 9.2 5.5-1 12.5-1.6 20.8-1.9-1.4 3.9-2.5 8.4-2.5 8.4"/>
          </g>
        </g>
      </svg>
      </button>
      <svg class="result-seal" viewBox="0 0 40 40" aria-hidden="true">
        <circle cx="20" cy="20" r="18" fill="currentColor" stroke="white" stroke-width="2"/>
        <g fill="none" stroke="white" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
          <path class="seal-check" pathLength="1" d="m11 20 6 6 12-13"/>
          <path class="seal-cross" d="m14 14 12 12m0-12L14 26"/>
        </g>
      </svg>
      <span class="sr-only" id="mascot-status-text" role="status" aria-live="polite">Yeti Xintra preparado para ayudarte.</span>
    </div>
    <div class="yeti-copy"><span class="copy-kicker">TU NEGOCIO, EN MOVIMIENTO</span><h2>Hola, soy <span>Xintra.</span></h2><p>Ventas, clientes e inventario conectados para que cada día tu negocio llegue más lejos.</p></div>
    <div class="panel-foot"><span>Xintra PHPeitor</span><i></i><span>Gestión inteligente para crecer</span></div>
  </aside>
</main>
<button type="button" id="login" hidden tabindex="-1" aria-hidden="true"></button>
<script src="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/alertify.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/1.20.3/TweenMax.min.js"></script>
<script src="./assets/js/loginscript.js?v=5"></script>
<script src="./assets/js/login-xintra.js?v=11" defer></script>
<?php if ($turnstileSiteKey !== ''): ?><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" defer></script><?php endif; ?>
</body>
</html>
