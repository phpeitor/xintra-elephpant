(function () {
  "use strict";

  const byId = (id) => document.getElementById(id);
  const app = byId("login-app");
  if (!app) return;

  const verifyStep = byId("verify-step");
  const credentialsForm = byId("credentials-form");
  const verifyButton = byId("verify-button");
  const verifyLabel = byId("verify-label");
  const verifyCopy = byId("verify-copy");
  const verifyHint = byId("verify-hint");
  const verifyLive = byId("verify-live");
  const mascotStage = byId("mascot-stage");
  const mascotStatus = byId("mascot-status-text");
  const userInput = byId("loginEmail");
  const passwordInput = byId("loginPassword");
  const submitButton = byId("login-submit");
  const submitLabel = byId("login-submit-label");
  const errorBox = byId("login-error");
  const yetiEyeLeft = document.querySelector("#yeti-mascot .eyeL");
  const yetiEyeRight = document.querySelector("#yeti-mascot .eyeR");
  const yetiSvg = byId("yeti-mascot");
  const yetiArmLeft = yetiSvg.querySelector(".armL");
  const yetiArmRight = yetiSvg.querySelector(".armR");
  const passwordToggle = byId("toggle-password");
  const passwordVisibilityCheck = byId("showPasswordCheck");
  const hasTurnstile = app.dataset.hasTurnstile === "1";
  const reduceMotion = window.matchMedia?.("(prefers-reduced-motion: reduce)").matches || false;
  const holdDuration = reduceMotion ? 650 : 1350;
  let turnstileToken = "";
  let holdStarted = 0;
  let holdFrame = 0;
  let capturedPointer = null;
  let isVerified = false;
  let submitting = false;
  let gazeCanvas = null;
  let armHideTimer = 0;

  function setYetiArmPose(arm, x, y, rotation, scaleY = 1) {
    const scale = yetiSvg.getBoundingClientRect().width / 200;
    arm.style.setProperty("--arm-x", `${x * scale}px`);
    arm.style.setProperty("--arm-y", `${y * scale}px`);
    arm.style.setProperty("--arm-rotation", `${rotation}deg`);
    arm.style.setProperty("--arm-scale-y", scaleY);
  }

  function initializeYetiArms() {
    setYetiArmPose(yetiArmLeft, -93, 220, 105);
    setYetiArmPose(yetiArmRight, -93, 220, -105);
    yetiArmLeft.style.visibility = "hidden";
    yetiArmRight.style.visibility = "hidden";
  }

  window.xintraCoverYetiEyes = () => {
    window.clearTimeout(armHideTimer);
    mascotStage.classList.add("is-protecting");
    yetiArmLeft.style.visibility = "visible";
    yetiArmRight.style.visibility = "visible";
    window.requestAnimationFrame(() => {
      setYetiArmPose(yetiArmLeft, -93, 15, 0, 0.38);
      setYetiArmPose(yetiArmRight, -93, 15, 0, 0.38);
    });
  };

  window.xintraUncoverYetiEyes = () => {
    window.clearTimeout(armHideTimer);
    mascotStage.classList.remove("is-protecting");
    setYetiArmPose(yetiArmLeft, -93, 220, 105);
    setYetiArmPose(yetiArmRight, -93, 220, -105);
    armHideTimer = window.setTimeout(() => {
      if (!mascotStage.classList.contains("is-protecting")) {
        yetiArmLeft.style.visibility = "hidden";
        yetiArmRight.style.visibility = "hidden";
      }
    }, reduceMotion ? 0 : 440);
  };

  initializeYetiArms();

  window.xintraTrackYetiCaret = () => {
    if (!yetiEyeLeft || !yetiEyeRight) return;
    const style = window.getComputedStyle(userInput);
    gazeCanvas ||= document.createElement("canvas");
    const context = gazeCanvas.getContext("2d");
    context.font = style.font || `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;
    const caret = Number.isInteger(userInput.selectionStart) ? userInput.selectionStart : userInput.value.length;
    const textWidth = context.measureText(userInput.value.slice(0, caret)).width;
    const rangeWidth = Math.max(1, Math.min(userInput.clientWidth * 0.72, context.measureText("mmmmmm").width));
    const progress = Math.max(0, Math.min(1, textWidth / rangeWidth));
    const gazeX = (progress - 0.5) * 8;
    const gazeY = 0;
    if (window.TweenMax) {
      TweenMax.to([yetiEyeLeft, yetiEyeRight], 0.28, { x: gazeX, y: gazeY, ease: Power2.easeOut, overwrite: "auto" });
    }
  };

  function refreshOriginalYetiCoordinates() {
    if (!window.mySVG || !window.email || !window.getPosition) return;
    const svgBounds = window.mySVG.getBoundingClientRect();
    const svgPosition = window.getPosition(window.mySVG);
    const scale = svgBounds.width / 200;
    window.svgCoords = svgPosition;
    window.emailCoords = window.getPosition(window.email);
    window.screenCenter = svgPosition.x + svgBounds.width / 2;
    window.eyeLCoords = { x: svgPosition.x + 85.5 * scale, y: svgPosition.y + 78.5 * scale };
    window.eyeRCoords = { x: svgPosition.x + 114.5 * scale, y: svgPosition.y + 78.5 * scale };
    window.noseCoords = { x: svgPosition.x + 100 * scale, y: svgPosition.y + 83 * scale };
    window.mouthCoords = { x: svgPosition.x + 100 * scale, y: svgPosition.y + 100 * scale };
    window.emailScrollMax = window.email.scrollWidth;
    if (window.email.value && window.onEmailInput) window.onEmailInput();
    if (window.xintraTrackYetiCaret) window.xintraTrackYetiCaret();
  }
  function celebrateYeti() {
    mascotStage.classList.add("is-sale-success");
    window.setTimeout(() => mascotStage.classList.remove("is-sale-success"), 950);
  }

  window.xintraTurnstileSuccess = (token) => {
    turnstileToken = String(token || "");
    const box = document.querySelector(".turnstile-box");
    box?.classList.add("is-verified");
    if (turnstileToken && !isVerified) {
      verifyButton.disabled = false;
      verifyCopy.textContent = "Perfecto. Mantén presionado para preparar tu espacio de trabajo.";
      verifyHint.textContent = "Verificación de seguridad lista";
    }
  };

  window.xintraTurnstileExpired = () => {
    turnstileToken = "";
    document.querySelector(".turnstile-box")?.classList.remove("is-verified");
    if (!isVerified) {
      verifyButton.disabled = true;
      verifyCopy.textContent = "Completa la verificación de seguridad para continuar.";
      verifyHint.textContent = "Vuelve a verificar para habilitar el siguiente paso";
    }
  };

  if (hasTurnstile) verifyButton.disabled = true;

  const readAttempts = () => {
    try {
      const value = JSON.parse(localStorage.getItem("loginAttempts") || "null");
      if (!value || Date.now() - Number(value.timestamp) > 5 * 60 * 1000) return { count: 0, timestamp: 0 };
      return { count: Number(value.count) || 0, timestamp: Number(value.timestamp) || Date.now() };
    } catch (_) {
      return { count: 0, timestamp: 0 };
    }
  };

  const saveAttempts = (value) => {
    try { localStorage.setItem("loginAttempts", JSON.stringify(value)); } catch (_) { /* Storage can be disabled. */ }
  };

  function setProgress(value) {
    const progress = Math.max(0, Math.min(1, value));
    const percent = `${Math.round(progress * 100)}%`;
    verifyStep.style.setProperty("--progress", percent);
    byId("security-visual").style.setProperty("--progress", percent);
    byId("verify-fill").style.width = percent;
    document.querySelectorAll("[data-progress]").forEach((node) => {
      const index = Number(node.dataset.progress);
      node.classList.toggle("is-complete", isVerified || progress >= (index + 1) / 3);
      node.classList.toggle("is-current", !isVerified && progress >= index / 3 && progress < (index + 1) / 3);
    });
  }

  function showCredentials() {
    byId("step-verify").classList.remove("is-active");
    byId("step-verify").classList.add("is-complete");
    byId("step-verify").removeAttribute("aria-current");
    byId("step-login").classList.add("is-active");
    byId("step-login").setAttribute("aria-current", "step");
    byId("step-index").textContent = "02";
    byId("step-caption").textContent = "Ingreso a tu cuenta";
    verifyStep.hidden = true;
    credentialsForm.hidden = false;
    mascotStatus.textContent = "ACCESO VERIFICADO";
    window.requestAnimationFrame(() => {
      refreshOriginalYetiCoordinates();
      (userInput.value ? passwordInput : userInput).focus();
    });
  }

  function finishVerification() {
    if (isVerified) return;
    isVerified = true;
    verifyButton.disabled = true;
    verifyStep.classList.remove("is-pressing");
    verifyStep.classList.add("is-complete");
    mascotStage.classList.remove("is-verifying");
    celebrateYeti();
    mascotStatus.textContent = "IDENTIDAD CONFIRMADA";
    byId("security-mark").classList.add("is-complete");
    verifyLabel.textContent = "Verificación completada";
    verifyCopy.textContent = "¡Listo! Tu espacio de trabajo está preparado.";
    verifyHint.textContent = "Identidad confirmada de forma segura";
    verifyLive.textContent = "Verificación completada. Ya puedes ingresar.";
    setProgress(1);
    window.setTimeout(showCredentials, reduceMotion ? 150 : 650);
  }

  function animateHold(now) {
    if (!holdStarted || isVerified) return;
    const progress = Math.min(1, (now - holdStarted) / holdDuration);
    setProgress(progress);
    if (progress >= 1) {
      holdStarted = 0;
      holdFrame = 0;
      if (capturedPointer !== null) {
        try {
          if (verifyButton.hasPointerCapture(capturedPointer)) verifyButton.releasePointerCapture(capturedPointer);
        } catch (_) { /* Capture can already be released by the browser. */ }
        capturedPointer = null;
      }
      finishVerification();
      return;
    }
    holdFrame = window.requestAnimationFrame(animateHold);
  }

  function startHold(event) {
    if (isVerified || submitting || holdStarted || verifyButton.disabled) return;
    if (event.button !== undefined && event.button !== 0) return;
    event.preventDefault();
    if (event.pointerId !== undefined) {
      capturedPointer = event.pointerId;
      try { verifyButton.setPointerCapture(capturedPointer); } catch (_) { /* Capture is optional. */ }
    }
    holdStarted = performance.now();
    verifyButton.classList.add("is-pressed");
    verifyStep.classList.add("is-pressing");
    mascotStage.classList.remove("is-sale-success");
    mascotStage.classList.add("is-verifying");
    mascotStatus.textContent = "VERIFICANDO TU ACCESO";
    verifyLabel.textContent = "Verificando… mantén presionado";
    verifyCopy.textContent = "Xintra está protegiendo tu espacio de trabajo.";
    verifyLive.textContent = "Verificación en curso";
    holdFrame = window.requestAnimationFrame(animateHold);
  }

  function stopHold() {
    if (!holdStarted || isVerified) return;
    holdStarted = 0;
    if (capturedPointer !== null) {
      try {
        if (verifyButton.hasPointerCapture(capturedPointer)) verifyButton.releasePointerCapture(capturedPointer);
      } catch (_) { /* Capture can already be released by the browser. */ }
      capturedPointer = null;
    }
    if (holdFrame) window.cancelAnimationFrame(holdFrame);
    holdFrame = 0;
    verifyButton.classList.remove("is-pressed");
    verifyStep.classList.remove("is-pressing");
    mascotStage.classList.remove("is-verifying");
    mascotStatus.textContent = "LISTO PARA VENDER";
    verifyLabel.textContent = "Mantén presionado para verificar";
    verifyCopy.textContent = hasTurnstile && !turnstileToken
      ? "Completa la verificación de seguridad para continuar."
      : "Completa la verificación para abrir tu espacio de trabajo.";
    verifyLive.textContent = "Verificación pausada. Mantén presionado para continuar.";
    setProgress(0);
  }

  verifyButton.addEventListener("pointerdown", startHold);
  ["pointerup", "pointercancel", "lostpointercapture"].forEach((type) => verifyButton.addEventListener(type, stopHold));
  verifyButton.addEventListener("keydown", (event) => {
    if ([" ", "Enter"].includes(event.key)) {
      event.preventDefault();
      if (!event.repeat) startHold(event);
    }
  });
  verifyButton.addEventListener("keyup", (event) => {
    if ([" ", "Enter"].includes(event.key)) {
      event.preventDefault();
      stopHold();
    }
  });
  verifyButton.addEventListener("contextmenu", (event) => event.preventDefault());
  document.addEventListener("visibilitychange", () => { if (document.hidden) stopHold(); });

  userInput.addEventListener("focus", () => {
    refreshOriginalYetiCoordinates();
  });
  ["keyup", "click", "select", "pointerup"].forEach((eventName) => {
    userInput.addEventListener(eventName, () => window.calculateFaceMove?.());
  });
  window.addEventListener("resize", refreshOriginalYetiCoordinates);
  passwordInput.addEventListener("focus", () => {
    if (passwordInput.type === "password") mascotStage.classList.add("is-protecting");
  });
  passwordInput.addEventListener("blur", () => {
    window.setTimeout(() => {
      if (document.activeElement !== passwordVisibilityCheck && passwordInput.type === "password") mascotStage.classList.remove("is-protecting");
    }, 0);
  });
  [userInput, passwordInput].forEach((input) => input.addEventListener("input", () => {
    input.removeAttribute("aria-invalid");
    input.classList.remove("is-invalid");
    errorBox.textContent = "";
    errorBox.classList.remove("is-visible");
  }));

  passwordVisibilityCheck.addEventListener("focus", () => {
    if (!passwordVisibilityCheck.checked) mascotStage.classList.add("is-protecting");
  });
  passwordVisibilityCheck.addEventListener("blur", () => {
    if (!passwordVisibilityCheck.checked && document.activeElement !== passwordInput) mascotStage.classList.remove("is-protecting");
  });
  passwordVisibilityCheck.addEventListener("change", () => {
    const visible = passwordVisibilityCheck.checked;
    passwordInput.type = visible ? "text" : "password";
    passwordToggle.setAttribute("aria-pressed", String(visible));
    passwordToggle.setAttribute("aria-label", visible ? "Ocultar contraseña" : "Mostrar contraseña");
    mascotStage.classList.toggle("is-protecting", !visible);
  });

  function returnToVerification(message) {
    isVerified = false;
    credentialsForm.hidden = true;
    verifyStep.hidden = false;
    byId("step-login").classList.remove("is-active");
    byId("step-login").removeAttribute("aria-current");
    byId("step-verify").classList.remove("is-complete");
    byId("step-verify").classList.add("is-active");
    byId("step-verify").setAttribute("aria-current", "step");
    byId("step-index").textContent = "01";
    byId("step-caption").textContent = "Verificación segura";
    verifyStep.classList.remove("is-complete");
    verifyButton.disabled = hasTurnstile && !turnstileToken;
    verifyLabel.textContent = "Mantén presionado para verificar";
    verifyCopy.textContent = message;
    verifyHint.textContent = hasTurnstile && !turnstileToken ? "Completa el nuevo desafío de seguridad" : "Mantén presionado hasta completar la verificación";
    mascotStage.classList.remove("is-protecting");
    mascotStatus.textContent = "VERIFICACIÓN REQUERIDA";
    setProgress(0);
    window.scrollTo({ top: 0, behavior: reduceMotion ? "auto" : "smooth" });
  }

  credentialsForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (submitting) return;
    if (!isVerified) {
      returnToVerification("Completa primero la verificación de acceso.");
      return;
    }
    const username = userInput.value.trim();
    const password = passwordInput.value.trim();
    userInput.classList.toggle("is-invalid", !username);
    passwordInput.classList.toggle("is-invalid", !password);
    if (username) userInput.removeAttribute("aria-invalid");
    else userInput.setAttribute("aria-invalid", "true");
    if (password) passwordInput.removeAttribute("aria-invalid");
    else passwordInput.setAttribute("aria-invalid", "true");
    if (!username || !password) {
      errorBox.textContent = "Ingresa tu usuario y contraseña para continuar.";
      errorBox.classList.add("is-visible");
      (!username ? userInput : passwordInput).focus();
      return;
    }
    if (hasTurnstile && !turnstileToken) {
      returnToVerification("La verificación de seguridad venció. Complétala nuevamente.");
      return;
    }

    submitting = true;
    submitButton.disabled = true;
    submitLabel.textContent = "Ingresando…";
    if (window.uncoverEyes) window.uncoverEyes();
    mascotStage.classList.remove("is-protecting");
    mascotStatus.textContent = "CONECTANDO A TU CUENTA";
    const formData = new FormData();
    formData.append("usuario", username);
    formData.append("password", password);
    formData.append("cf-turnstile-response", turnstileToken);
    try {
      const response = await fetch("controller/acceso.php", { method: "POST", body: formData, credentials: "same-origin" });
      const result = await response.json();
      if (result.ok) {
        try { localStorage.removeItem("loginAttempts"); } catch (_) { /* Storage is optional. */ }
        celebrateYeti();
        mascotStatus.textContent = "BIENVENIDO A XINTRA PHPEITOR";
        submitLabel.textContent = "Acceso correcto";
        window.setTimeout(() => window.location.assign("home.php"), reduceMotion ? 150 : 650);
        return;
      }

      submitting = false;
      submitButton.disabled = false;
      submitLabel.textContent = "Ingresar";

      if (result.verification_required) {
        turnstileToken = "";
        saveAttempts({ count: 0, timestamp: Date.now() });
        returnToVerification("Después de tres intentos, vuelve a verificar tu identidad para continuar.");
        if (hasTurnstile && window.turnstile) window.turnstile.reset();
        return;
      }

      if (result.login_failure) {
        const failedAttempts = Number(result.failed_attempts) || readAttempts().count + 1;
        saveAttempts({ count: failedAttempts, timestamp: Date.now() });
        passwordInput.setAttribute("aria-invalid", "true");
        passwordInput.classList.add("is-invalid");
        mascotStatus.textContent = "REVISA TUS CREDENCIALES";
      }
      errorBox.textContent = result.message || "No se pudo iniciar sesión. Revisa tus datos.";
      errorBox.classList.add("is-visible");
    } catch (error) {
      console.error("Error al iniciar sesión:", error);
      submitting = false;
      submitButton.disabled = false;
      submitLabel.textContent = "Ingresar";
      errorBox.textContent = "No se pudo conectar con el servidor. Inténtalo nuevamente.";
      errorBox.classList.add("is-visible");
    }
  });
})();
