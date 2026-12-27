(() => {
  const STORAGE_KEY = "dckdev-consent";
  const STORAGE_VERSION = 1;
  const CONSENT_TTL = 180 * 24 * 60 * 60 * 1000;

  function readConsent() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) return null;
      const parsed = JSON.parse(raw);
      if (!parsed || parsed.version !== STORAGE_VERSION) return null;
      if (typeof parsed.external !== "boolean") return null;
      const updatedAt = Date.parse(parsed.updatedAt || "");
      if (!Number.isFinite(updatedAt) || Date.now() - updatedAt > CONSENT_TTL) return null;
      return parsed;
    } catch {
      return null;
    }
  }

  function saveConsent(external) {
    const record = {
      version: STORAGE_VERSION,
      necessary: true,
      external: Boolean(external),
      updatedAt: new Date().toISOString(),
    };
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(record));
    } catch {
      // The choice still applies to the current page view.
    }
    return record;
  }

  const state = { consent: readConsent() };

  const fontLinks = [...document.querySelectorAll('link[data-consent="external"]')];

  function applyExternalConsent(granted) {
    fontLinks.forEach((link) => {
      const href = link.dataset.consentHref;
      if (!href) return;
      if (granted) {
        link.href = href;
        link.disabled = false;
      } else {
        link.disabled = true;
        link.removeAttribute("href");
      }
    });

    if (granted) {
      if (!document.querySelector('link[data-consent-preconnect]')) {
        ["https://fonts.googleapis.com", "https://fonts.gstatic.com"].forEach((origin, index) => {
          const preconnect = document.createElement("link");
          preconnect.rel = "preconnect";
          preconnect.href = origin;
          preconnect.dataset.consentPreconnect = "true";
          if (index === 1) preconnect.crossOrigin = "anonymous";
          document.head.append(preconnect);
        });
      }
    } else {
      document.querySelectorAll("link[data-consent-preconnect]").forEach((link) => link.remove());
    }
  }

  applyExternalConsent(Boolean(state.consent?.external));

  const popup = document.createElement("div");
  popup.className = "cookie-popup";
  popup.id = "cookie-popup";
  popup.setAttribute("role", "dialog");
  popup.setAttribute("aria-modal", "false");
  popup.setAttribute("aria-labelledby", "cookie-title");
  popup.hidden = true;
  popup.innerHTML = `
    <p class="section-index"><span>Cookies</span> Vos préférences</p>
    <h2 id="cookie-title" tabindex="-1">Votre choix, sans détour.</h2>
    <div data-cookie-view="intro">
      <p>Ce site n’utilise aucun cookie publicitaire. Seuls les stockages nécessaires au fonctionnement sont actifs. Les polices Google Fonts ne sont chargées qu’avec votre accord. <a href="politique-cookies.html">Lire la politique cookies</a>.</p>
      <div class="cookie-actions">
        <button type="button" class="cookie-btn cookie-btn-primary" data-cookie-action="accept">Tout accepter</button>
        <button type="button" class="cookie-btn" data-cookie-action="refuse">Tout refuser</button>
        <button type="button" class="cookie-btn" data-cookie-action="customize">Personnaliser</button>
      </div>
    </div>
    <div data-cookie-view="prefs" hidden>
      <p>Choisissez les ressources autorisées. Les stockages nécessaires restent actifs : ils assurent le thème, la session du chatbot et la mémorisation de votre choix.</p>
      <div class="cookie-options">
        <label class="cookie-option">
          <input type="checkbox" checked disabled />
          <span><strong>Nécessaires</strong><span>Préférences d’affichage, session du chatbot, mémorisation du consentement.</span></span>
        </label>
        <label class="cookie-option">
          <input type="checkbox" data-cookie-external />
          <span><strong>Polices Google Fonts</strong><span>Chargement des polices DM Sans et Manrope depuis les serveurs de Google. Refusé par défaut.</span></span>
        </label>
      </div>
      <div class="cookie-prefs-actions">
        <button type="button" class="cookie-btn cookie-btn-primary" data-cookie-action="save">Enregistrer mes choix</button>
        <button type="button" class="cookie-btn" data-cookie-action="back">Retour</button>
      </div>
    </div>
  `;
  document.body.append(popup);

  const externalCheckbox = popup.querySelector("[data-cookie-external]");
  const title = popup.querySelector("#cookie-title");
  let lastTrigger = null;

  function setView(view) {
    popup.querySelectorAll("[data-cookie-view]").forEach((panel) => {
      panel.hidden = panel.dataset.cookieView !== view;
    });
    if (view === "prefs" && externalCheckbox) {
      externalCheckbox.checked = Boolean(state.consent?.external);
    }
  }

  function openPopup(view = "intro", focus = true) {
    popup.hidden = false;
    setView(view);
    if (focus) {
      if (view === "prefs") externalCheckbox?.focus();
      else title?.focus();
    }
  }

  function closePopup() {
    popup.hidden = true;
    lastTrigger?.focus?.();
    lastTrigger = null;
  }

  function commit(external) {
    state.consent = saveConsent(external);
    applyExternalConsent(Boolean(external));
    closePopup();
  }

  popup.addEventListener("click", (event) => {
    const button = event.target.closest("[data-cookie-action]");
    if (!button) return;
    const action = button.dataset.cookieAction;
    if (action === "accept") commit(true);
    else if (action === "refuse") commit(false);
    else if (action === "customize") {
      setView("prefs");
      externalCheckbox?.focus();
    } else if (action === "back") setView("intro");
    else if (action === "save") commit(Boolean(externalCheckbox?.checked));
  });

  document.addEventListener("click", (event) => {
    const trigger = event.target.closest("[data-cookie-settings]");
    if (!trigger) return;
    event.preventDefault();
    lastTrigger = trigger;
    openPopup("prefs", true);
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && !popup.hidden) closePopup();
  });

  window.dckdevConsent = {
    get: () => state.consent,
    open: (view = "prefs") => openPopup(view, true),
  };

  if (!state.consent) openPopup("intro", false);
})();
