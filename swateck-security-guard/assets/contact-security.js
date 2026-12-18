(function () {
  let config = window.swateckSecurity;
  const form = document.querySelector(".contact-form");

  if (!config || !form || form.dataset.secured === "true") return;

  form.dataset.secured = "true";

  const submitButton = form.querySelector('button[type="submit"]');
  const note = form.querySelector(".form-note");

  function appendHidden(name, value) {
    let input = form.querySelector(`[name="${name}"]`);
    if (!input) {
      input = document.createElement("input");
      input.type = "hidden";
      input.name = name;
      form.appendChild(input);
    }
    input.value = value || "";
    return input;
  }

  const securityField = document.createElement("label");
  securityField.className = "security-challenge";
  securityField.innerHTML = '<span>Validación de seguridad</span><p class="form-note">Preparando validación...</p>';

  form.insertBefore(securityField, submitButton);

  appendHidden("website", "");
  const honey = form.querySelector('[name="website"]');
  honey.autocomplete = "off";
  honey.tabIndex = -1;
  honey.setAttribute("aria-hidden", "true");
  honey.style.cssText = "position:absolute;left:-9999px;opacity:0;height:0;width:0;";

  async function loadSecurityConfig() {
    const configUrl = config.configEndpoint || config.endpoint.replace(/contact$/, "contact-config");
    const response = await fetch(`${configUrl}?t=${Date.now()}`, {
      credentials: "same-origin",
      cache: "no-store",
    });
    if (!response.ok) throw new Error("No fue posible preparar la validación de seguridad.");
    config = { ...config, ...(await response.json()) };
    form.method = "post";
    form.action = config.endpoint;
    appendHidden("form_token", config.formToken || "");
    renderChallenge();
  }

  function loadTurnstileScript() {
    if (document.querySelector('script[src*="challenges.cloudflare.com/turnstile"]')) return;
    const script = document.createElement("script");
    script.src = "https://challenges.cloudflare.com/turnstile/v0/api.js";
    script.async = true;
    script.defer = true;
    document.head.appendChild(script);
  }

  function renderChallenge() {
    appendHidden("captcha_token", config.challengeToken || "");

    if (config.turnstileSiteKey) {
      securityField.innerHTML = `
        <span>Validación de seguridad</span>
        <div class="cf-turnstile" data-sitekey="${config.turnstileSiteKey}"></div>
      `;
      loadTurnstileScript();
      return;
    }

    securityField.innerHTML = `
      <span>Validación de seguridad</span>
      <input type="text" inputmode="numeric" name="captcha_answer" autocomplete="off" placeholder="${config.challenge || "Captcha"}" required />
    `;
  }

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    event.stopImmediatePropagation();
    if (!form.reportValidity()) return;

    const originalText = submitButton.innerHTML;
    submitButton.disabled = true;
    submitButton.innerHTML = "Enviando...";
    note.textContent = "Validando seguridad y enviando mensaje...";
    note.classList.remove("form-error", "form-success");

    try {
      const data = new FormData(form);
      const turnstileResponse = form.querySelector('[name="cf-turnstile-response"]')?.value || "";
      if (turnstileResponse) data.set("cf_turnstile_response", turnstileResponse);

      const response = await fetch(config.endpoint, {
        method: "POST",
        credentials: "same-origin",
        body: data,
      });

      const payload = await response.json().catch(() => ({}));
      if (!response.ok || !payload.ok) {
        throw new Error(payload.message || "No fue posible enviar el mensaje.");
      }

      if (window._paq) {
        window._paq.push(["trackEvent", "Contacto", "Formulario seguro enviado", data.get("company") || "Sin empresa"]);
      }

      form.reset();
      note.textContent = payload.message || "Mensaje enviado correctamente.";
      note.classList.add("form-success");
      if (window.turnstile) window.turnstile.reset();
    } catch (error) {
      note.textContent = error.message || "No fue posible enviar el mensaje.";
      note.classList.add("form-error");
      if (window.turnstile) window.turnstile.reset();
    } finally {
      submitButton.disabled = false;
      submitButton.innerHTML = originalText;
    }
  }, true);

  loadSecurityConfig().catch((error) => {
    securityField.innerHTML = `<span>Validación de seguridad</span><p class="form-note form-error">${error.message}</p>`;
    submitButton.disabled = true;
  });
})();
