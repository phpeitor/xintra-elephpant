(() => {
  "use strict";

  function message(field) {
    if (!field.willValidate) return "";
    const state = field.validity;
    const value = field.value.trim();
    if (state.customError) return field.validationMessage;
    if (state.badInput) return "Ingresa un número válido.";
    if (state.valueMissing || (field.required && !value)) {
      return field.tagName === "SELECT" ? "Selecciona una opción." : "Completa este campo.";
    }
    if (state.typeMismatch) {
      return field.type === "email" ? "Ingresa un correo válido." : "Ingresa una URL completa, por ejemplo https://ejemplo.pe.";
    }
    if (state.patternMismatch) {
      const digits = field.pattern.match(/^\[0-9\]\{(\d+)\}$/);
      return digits ? "Ingresa " + digits[1] + " dígitos." : "Revisa el formato del campo.";
    }
    if (state.rangeUnderflow) return "El valor mínimo es " + field.min + ".";
    if (state.rangeOverflow) return "El valor máximo es " + field.max + ".";
    if (state.stepMismatch) return field.step === "1" ? "Ingresa un número entero." : "Revisa el valor ingresado.";
    if (state.tooShort || (value && field.minLength > value.length)) {
      return "Ingresa al menos " + field.minLength + " caracteres.";
    }
    return state.valid ? "" : "Revisa este campo.";
  }

  function show(field, error) {
    const id = field.id + "-validation";
    let note = document.getElementById(id);
    const refs = new Set((field.getAttribute("aria-describedby") || "").split(/\s+/).filter(Boolean));
    const status = document.getElementById(field.id + "-status");
    if (status) refs.add(status.id);
    if (error) {
      field.setAttribute("aria-invalid", "true");
      // El RUC verificado en el servidor ya tiene su propio mensaje.
      if (field.validity.customError && status?.textContent === error) {
        note?.remove();
        refs.delete(id);
      } else {
        if (!note) {
          note = document.createElement("span");
          note.id = id;
          note.className = "modal-field-error";
          note.setAttribute("aria-live", "polite");
          field.after(note);
        }
        if (note.textContent !== error) note.textContent = error;
        refs.add(id);
      }
    } else {
      field.removeAttribute("aria-invalid");
      note?.remove();
      refs.delete(id);
    }
    if (refs.size) field.setAttribute("aria-describedby", [...refs].join(" "));
    else field.removeAttribute("aria-describedby");
    return !error;
  }

  for (const form of document.querySelectorAll(".hs-overlay form")) {
    form.noValidate = true;
    const fields = () => [...form.querySelectorAll("input:not([type=hidden]), select, textarea")];
    const clear = () => form.querySelectorAll('[aria-invalid="true"]').forEach(field => show(field, ""));
    const check = field => show(field, message(field));
    form.addEventListener("submit", event => {
      const invalid = fields().filter(field => !check(field));
      if (!invalid.length) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      for (const field of invalid) {
        const section = field.closest("details");
        if (section) section.open = true;
      }
      invalid[0].focus();
    }, true);
    form.addEventListener("focusout", ({ target }) => {
      if (target.matches("input, select, textarea")) check(target);
    });
    form.addEventListener("input", ({ target }) => {
      if (target.matches('[aria-invalid="true"]')) check(target);
    });
    form.addEventListener("change", () => {
      form.querySelectorAll('[aria-invalid="true"]').forEach(check);
    });
    form.addEventListener("validationchange", ({ target }) => check(target));
    form.addEventListener("reset", clear);
    form.closest(".hs-overlay").addEventListener("close.hs.overlay", clear);
  }
})();
