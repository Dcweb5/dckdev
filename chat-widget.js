(() => {
  const CONTACTS = window.DCKDEV_CONTACTS || {
    whatsappNumber: "0000000000",
    email: "bonjour@dckdev.com",
    telegramUsername: "dckdev_bot",
  };

  function contactUrl(kind, topic = "Parlons de mon projet") {
    const message = `Bonjour DCKDEV, ${topic}.`;
    if (kind === "whatsapp") return `https://wa.me/${CONTACTS.whatsappNumber}?text=${encodeURIComponent(message)}`;
    if (kind === "email") return `mailto:${CONTACTS.email}?subject=${encodeURIComponent("Demande de projet — DCKDEV")}&body=${encodeURIComponent(message)}`;
    if (kind === "telegram") return `https://t.me/${CONTACTS.telegramUsername}`;
    return "#";
  }

  function updateContactLinks(topic) {
    document.querySelectorAll("[data-contact]").forEach((link) => {
      const kind = link.dataset.contact;
      link.href = contactUrl(kind, topic || "Parlons de mon projet");
      if (kind !== "email") {
        link.target = "_blank";
        link.rel = "noopener noreferrer";
      }
    });
  }

  updateContactLinks();

  let widget = document.querySelector("#chat-widget");
  if (!widget) {
    widget = document.createElement("div");
    widget.className = "chat-widget";
    widget.id = "chat-widget";
    widget.innerHTML = `
      <section class="chat-panel" id="chat-panel" role="dialog" aria-modal="false" aria-labelledby="chat-title" aria-hidden="true">
        <header class="chat-header"><div class="chat-avatar" aria-hidden="true">D<span></span></div><div class="chat-heading"><h2 id="chat-title">Parlons de votre projet</h2><p><span class="status-dot"></span> Agent commercial DCKDEV</p></div><button class="chat-close" id="chat-close" type="button" aria-label="Fermer le chat">×</button></header>
        <div class="privacy-notice" id="privacy-notice">Les messages sont transmis à DeepSeek et conservés jusqu’à 90 jours. Évitez les informations sensibles. <a href="politique-de-confidentialite.html">Confidentialité</a></div>
        <div class="chat-messages" id="chat-messages" aria-live="polite" aria-relevant="additions text">
          <div class="message message-assistant"><p>Bonjour, je suis Chris, l’agent commercial de DCKDEV. Quel est votre projet principal ?</p></div>
          <div class="quick-replies" id="quick-replies"><button type="button" data-quick="Créer un site ou une application">Site / application</button><button type="button" data-quick="Automatiser mon entreprise avec l’IA">Automatisation IA</button><button type="button" data-quick="Un community manager IA">Community manager IA</button></div>
        </div>
        <div class="chat-cta-row"><a class="chat-cta" href="onboarding.html">Devis &amp; rendez-vous <span aria-hidden="true">↗</span></a><span class="chat-cta-note">Sans engagement</span></div>
        <div class="chat-contact-row"><a href="#" data-contact="whatsapp">WhatsApp</a><a href="#" data-contact="email">Email</a><a href="#" data-contact="telegram">Telegram</a></div>
        <form class="chat-form" id="chat-form"><label class="visually-hidden" for="chat-input">Votre message</label><input id="chat-input" name="message" type="text" maxlength="2000" placeholder="Écrivez votre message…" autocomplete="off" required /><button type="submit" aria-label="Envoyer le message"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12 20 4l-5 16-3-7-8-1Zm8 1 8-9" /></svg></button></form>
        <p class="chat-status" id="chat-status" role="status"></p>
      </section>
      <button class="chat-launcher" id="chatbot-toggle" type="button" aria-label="Ouvrir le chat DCKDEV" aria-expanded="false" aria-controls="chat-panel"><span class="launcher-pulse"></span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11.5a7.5 7.5 0 0 1-8 7.5 8.7 8.7 0 0 1-3.5-.8L4 20l1.2-3.8A7.5 7.5 0 1 1 20 11.5Z" /><path d="M8 11.5h.01M12 11.5h.01M16 11.5h.01" /></svg></button>
    `;
    document.body.append(widget);
  }

  if (!widget.querySelector(".chat-cta-row")) {
    const ctaRow = document.createElement("div");
    ctaRow.className = "chat-cta-row";
    ctaRow.innerHTML = '<a class="chat-cta" href="onboarding.html">Devis &amp; rendez-vous <span aria-hidden="true">↗</span></a><span class="chat-cta-note">Sans engagement</span>';
    const panel = widget.querySelector(".chat-panel");
    const contactRow = widget.querySelector(".chat-contact-row");
    const form = widget.querySelector("#chat-form");
    if (panel) {
      if (contactRow) panel.insertBefore(ctaRow, contactRow);
      else if (form) panel.insertBefore(ctaRow, form);
      else panel.append(ctaRow);
    }
  }

  updateContactLinks();

  const panel = widget.querySelector("#chat-panel");
  const toggle = widget.querySelector("#chatbot-toggle");
  const close = widget.querySelector("#chat-close");
  const form = widget.querySelector("#chat-form");
  const input = widget.querySelector("#chat-input");
  const messages = widget.querySelector("#chat-messages");
  const status = widget.querySelector("#chat-status");
  const privacyNotice = widget.querySelector("#privacy-notice");
  const quickReplies = widget.querySelector("#quick-replies");
  let busy = false;
  let lastOpener = null;

  function openChat(topic = "") {
    widget.classList.add("is-open");
    panel?.setAttribute("aria-hidden", "false");
    toggle?.setAttribute("aria-expanded", "true");
    if (topic && input) {
      input.value = topic;
      updateContactLinks(topic);
    }
    window.setTimeout(() => input?.focus(), 80);
  }

  function closeChat() {
    if (!widget.classList.contains("is-open")) return;
    widget.classList.remove("is-open");
    panel?.setAttribute("aria-hidden", "true");
    toggle?.setAttribute("aria-expanded", "false");
    lastOpener?.focus?.();
  }

  toggle?.addEventListener("click", () => {
    if (widget.classList.contains("is-open")) closeChat();
    else openChat();
  });
  close?.addEventListener("click", closeChat);
  document.querySelectorAll("[data-open-chat]").forEach((button) => {
    button.addEventListener("click", () => {
      lastOpener = button;
      openChat(button.dataset.topic || "");
    });
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") closeChat();
  });

  function appendMessage(text, role = "assistant", className = "") {
    const bubble = document.createElement("div");
    bubble.className = `message ${role === "user" ? "message-user" : "message-assistant"} ${className}`.trim();
    const paragraph = document.createElement("p");
    paragraph.textContent = text;
    bubble.append(paragraph);
    messages?.append(bubble);
    if (messages) messages.scrollTop = messages.scrollHeight;
    return bubble;
  }

  function getConversationId() {
    try {
      let id = sessionStorage.getItem("dckdev-conversation");
      if (!id) {
        id = crypto.randomUUID();
        sessionStorage.setItem("dckdev-conversation", id);
      }
      return id;
    } catch {
      return "";
    }
  }

  function rememberContact(message) {
    const emailMatch = message.match(/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i);
    const phoneMatch = message.match(/(?:\+?\d[\d\s().-]{6,}\d)/);
    if (!emailMatch && !phoneMatch) return;
    try {
      const current = JSON.parse(sessionStorage.getItem("dckdev-lead-prefill") || "{}");
      if (emailMatch) current.email = emailMatch[0];
      if (phoneMatch) current.phone = phoneMatch[0];
      sessionStorage.setItem("dckdev-lead-prefill", JSON.stringify(current));
    } catch {
      // Prefill is optional.
    }
  }

  async function submitMessage(rawText) {
    const message = rawText.trim();
    if (!message || busy) return;
    busy = true;
    if (privacyNotice) privacyNotice.hidden = true;
    if (quickReplies) quickReplies.hidden = true;
    if (status) status.textContent = "";
    appendMessage(message, "user");
    rememberContact(message);
    const pending = appendMessage("Chris prépare une réponse…", "assistant", "message-pending");
    const submit = form?.querySelector("button[type='submit']");
    if (submit) submit.disabled = true;
    if (input) input.value = "";

    try {
      const response = await fetch("/api/chat.php", {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        body: JSON.stringify({ message, conversation_id: getConversationId() }),
      });
      const payload = await response.json();
      if (payload.conversation_id) {
        try { sessionStorage.setItem("dckdev-conversation", payload.conversation_id); } catch { /* Conversation remains usable in memory. */ }
      }
      if (!response.ok || typeof payload.reply !== "string") {
        throw new Error(payload.error || "Le service de réponse est momentanément indisponible.");
      }
      pending.remove();
      appendMessage(payload.reply, "assistant");
      if (status) status.textContent = "";
    } catch (error) {
      pending.remove();
      appendMessage("Je ne peux pas répondre pour le moment. Vous pouvez réserver un créneau via « Devis & rendez-vous » ou nous joindre directement.");
      if (input) input.value = message;
      if (status) status.textContent = error instanceof Error ? error.message : "Connexion indisponible.";
      updateContactLinks(message);
    } finally {
      busy = false;
      if (submit) submit.disabled = false;
      input?.focus();
    }
  }

  form?.addEventListener("submit", (event) => {
    event.preventDefault();
    submitMessage(input?.value || "");
  });
  quickReplies?.querySelectorAll("[data-quick]").forEach((button) => {
    button.addEventListener("click", () => submitMessage(button.dataset.quick || ""));
  });

  window.DCKDEV_CHAT = { open: openChat, close: closeChat };
})();
