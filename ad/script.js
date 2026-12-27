(() => {
  "use strict";

  const DURATION = 33;
  const params = new URLSearchParams(window.location.search);
  const vertical = params.get("format") === "vertical";
  document.body.dataset.format = vertical ? "vertical" : "landscape";
  document.documentElement.style.fontSize = vertical ? "13px" : "16px";

  const $ = (selector) => document.querySelector(selector);
  const $$ = (selector) => Array.from(document.querySelectorAll(selector));

  const clamp01 = (value) => Math.min(1, Math.max(0, value));
  const prog = (time, start, duration) => clamp01((time - start) / duration);
  const outCubic = (value) => 1 - Math.pow(1 - value, 3);
  const outQuart = (value) => 1 - Math.pow(1 - value, 4);
  const outExpo = (value) => (value >= 1 ? 1 : 1 - Math.pow(2, -10 * value));
  const inOutCubic = (value) => (value < 0.5 ? 4 * value * value * value : 1 - Math.pow(-2 * value + 2, 3) / 2);
  const mix = (a, b, value) => a + (b - a) * value;
  const rem = (value) => `${value}rem`;

  const scenes = [
    { id: "hook", start: 0, end: 5.2, label: "Projet", index: "01", dark: false },
    { id: "services", start: 5.2, end: 12.4, label: "Systèmes", index: "02", dark: true },
    { id: "ai", start: 12.4, end: 18.8, label: "Intelligence", index: "03", dark: false },
    { id: "promise", start: 18.8, end: 23.0, label: "Promesse", index: "04", dark: true },
    { id: "cta", start: 23.0, end: 27.5, label: "Rencontre", index: "05", dark: false },
    { id: "end", start: 27.5, end: 33.0, label: "DCKDEV", index: "06", dark: true },
  ];

  const sceneEls = scenes.map((scene) => ({ ...scene, el: $(`#scene-${scene.id}`) }));
  const stage = $("#stage");
  const chapterIndex = $("#chapter-index");
  const chapterLabel = $("#chapter-label");
  const wipe = $("#wipe");
  const fade = $("#fade");

  const hook = {
    kicker: $("[data-hook-kicker]"),
    lines: $$("[data-hook-line]"),
    foot: $("[data-hook-foot]"),
    orb: $("[data-hook-orb]"),
    portrait: $("[data-hook-portrait]"),
    tag: $("[data-hook-tag]"),
    rings: $$("[data-hook-ring]"),
  };

  const services = {
    eyebrow: $("[data-services-eyebrow]"),
    lines: $$("[data-services-line]"),
    sub: $("[data-services-sub]"),
    cards: $$("[data-card]"),
    bubbles: $$("[data-services-bubble]"),
  };

  const ai = {
    eyebrow: $("[data-ai-eyebrow]"),
    titleLines: $$("[data-ai-title-line]"),
    items: $$("[data-ai-item]"),
    note: $("[data-ai-note]"),
    orbit: $("[data-ai-orbit]"),
    rings: $$("[data-ai-ring]"),
    nodes: $$("[data-ai-node]"),
    chat: $("[data-ai-chat]"),
    bubbles: $$("[data-ai-bubble]"),
    toast: $("[data-ai-toast]"),
  };

  const promise = {
    eyebrow: $("[data-promise-eyebrow]"),
    lines: $$("[data-promise-line]"),
    foot: $("[data-promise-foot]"),
    mark: $("[data-promise-mark]"),
    rule: $("[data-promise-rule]"),
  };

  const cta = {
    eyebrow: $("[data-cta-eyebrow]"),
    lines: $$("[data-cta-line]"),
    text: $("[data-cta-text]"),
    button: $("[data-cta-button]"),
    note: $("[data-cta-note]"),
    disc: $("[data-cta-disc]"),
    ring: $("[data-cta-ring]"),
    calendar: $("[data-cta-calendar]"),
    chip: $("[data-cta-chip]"),
  };

  const end = {
    mark: $("[data-end-mark]"),
    lockup: $("[data-end-lockup]"),
    title: $("[data-end-title]"),
    url: $("[data-end-url]"),
    services: $("[data-end-services]"),
    tagline: $("[data-end-tagline]"),
    orbit: $("[data-end-orbit]"),
  };

  const transitions = [
    { time: 5.2, color: "var(--cobalt)" },
    { time: 12.4, color: "var(--ink)" },
    { time: 18.8, color: "var(--lime)" },
    { time: 23.0, color: "var(--ink)" },
    { time: 27.5, color: "var(--cobalt)" },
  ];

  function setOpacity(element, value) {
    if (element) element.style.opacity = String(clamp01(value));
  }

  function setY(element, remValue) {
    if (element) element.style.transform = `translateY(${remValue}rem)`;
  }

  function revealLine(element, progress) {
    if (!element) return;
    element.style.transform = `translateY(${(1 - outExpo(progress)) * 112}%)`;
  }

  function fadeUp(element, progress, distance = 1.6, rotate = 0) {
    if (!element) return;
    const eased = outCubic(progress);
    element.style.opacity = String(progress);
    element.style.transform = `translateY(${(1 - eased) * distance}rem) rotate(${rotate}deg)`;
  }

  function renderHook(time) {
    const kickerP = prog(time, 0.05, 0.55);
    setOpacity(hook.kicker, outCubic(kickerP));
    setY(hook.kicker, (1 - outCubic(kickerP)) * 1.4);

    const lineStarts = [0.3, 1.25, 2.15];
    hook.lines.forEach((line, index) => {
      revealLine(line, prog(time, lineStarts[index], 0.72));
    });

    const footP = prog(time, 3.15, 0.6);
    setOpacity(hook.foot, footP);
    setY(hook.foot, (1 - outCubic(footP)) * 1.2);

    const portraitP = prog(time, -0.25, 1.35);
    const portraitE = outCubic(portraitP);
    if (hook.portrait) {
      hook.portrait.style.opacity = String(mix(0.55, 1, clamp01(portraitP)));
      const float = Math.sin(time * 1.25) * 0.28;
      hook.portrait.style.transform = `translateY(${(1 - portraitE) * 2.4 + float}rem) scale(${mix(1.065, 1, portraitE)})`;
    }

    const orbP = prog(time, -0.1, 1.25);
    const orbE = outCubic(orbP);
    if (hook.orb) {
      hook.orb.style.opacity = String(mix(0.65, 1, clamp01(orbP)));
      hook.orb.style.transform = `scale(${mix(0.78, 1, orbE)}) translateY(${Math.sin(time * 0.8) * 0.3}rem)`;
    }

    hook.rings.forEach((ring, index) => {
      const direction = index === 0 ? 1 : -1;
      ring.style.transform = `rotate(${time * 7.5 * direction + index * 12}deg)`;
    });

    const tagP = prog(time, 2.7, 0.55);
    setOpacity(hook.tag, outCubic(tagP));
    if (hook.tag) {
      hook.tag.style.transform = `translateY(${(1 - outCubic(tagP)) * 1.2}rem) scale(${mix(0.94, 1, outCubic(tagP))})`;
    }
  }

  function renderServices(time) {
    const eyebrowP = prog(time, 0.14, 0.55);
    fadeUp(services.eyebrow, eyebrowP, 0.8);

    const titleStarts = [0.36, 1.82, 3.28];
    services.lines.forEach((line, index) => {
      revealLine(line, prog(time, titleStarts[index], 0.75));
    });

    const subP = prog(time, 4.95, 0.6);
    setOpacity(services.sub, subP);
    if (services.sub) services.sub.style.transform = `translateY(${(1 - outCubic(subP)) * 1.2}rem)`;

    const cardStarts = [0.86, 2.42, 4.08];
    const baseRotations = [-4.5, 4.5, -2.5];
    services.cards.forEach((card, index) => {
      const p = prog(time, cardStarts[index], 0.85);
      const e = outExpo(p);
      const float = Math.sin(time * 1.12 + index * 1.7) * 0.3;
      if (card) {
        card.style.opacity = String(p);
        card.style.transform = `translate3d(0, ${(1 - e) * 4.2 + float}rem, 0) rotate(${baseRotations[index] + (1 - e) * 5}deg) scale(${mix(0.9, 1, outCubic(p))})`;
      }
    });

    const bubbleStarts = [4.25, 4.55, 4.85];
    services.bubbles.forEach((bubble, index) => {
      const p = prog(time, bubbleStarts[index], 0.45);
      bubble.style.opacity = String(p);
      bubble.style.transform = `translateY(${(1 - outCubic(p)) * 0.8}rem)`;
    });
  }

  function renderAi(time) {
    const eyebrowP = prog(time, 0.14, 0.55);
    fadeUp(ai.eyebrow, eyebrowP, 0.8);

    const titleStarts = [0.3, 1.2, 2.1];
    ai.titleLines.forEach((line, index) => {
      revealLine(line, prog(time, titleStarts[index], 0.75));
    });

    const itemStarts = [0.95, 1.95, 2.95];
    ai.items.forEach((item, index) => {
      const p = prog(time, itemStarts[index], 0.6);
      item.style.opacity = String(p);
      item.style.transform = `translateY(${(1 - outCubic(p)) * 1.1}rem)`;
    });

    const noteP = prog(time, 3.75, 0.65);
    fadeUp(ai.note, noteP, 0.9);

    const orbitP = prog(time, 0.05, 1.05);
    if (ai.orbit) {
      ai.orbit.style.opacity = String(clamp01(orbitP));
      ai.orbit.style.transform = `scale(${mix(0.82, 1, outCubic(orbitP))})`;
    }

    ai.rings.forEach((ring, index) => {
      const direction = index === 0 ? 1 : -1;
      ring.style.transform = `rotate(${time * 6.4 * direction + index * 18}deg)`;
    });

    ai.nodes.forEach((node, index) => {
      const p = prog(time, 0.55 + index * 0.22, 0.55);
      const e = outCubic(p);
      node.style.opacity = String(p);
      node.style.transform = `translate(-50%, -50%) scale(${mix(0.78, 1, e)})`;
    });

    const chatP = prog(time, 0.7, 0.75);
    if (ai.chat) {
      ai.chat.style.opacity = String(chatP);
      ai.chat.style.transform = `translateY(${(1 - outCubic(chatP)) * 2.2}rem) scale(${mix(0.96, 1, outCubic(chatP))})`;
    }

    const bubbleStarts = [0.84, 1.44, 2.04, 2.64];
    ai.bubbles.forEach((bubble, index) => {
      const p = prog(time, bubbleStarts[index], 0.45);
      bubble.style.opacity = String(p);
      bubble.style.transform = `translateY(${(1 - outCubic(p)) * 0.85}rem)`;
    });

    const toastP = prog(time, 3.32, 0.5);
    if (ai.toast) {
      ai.toast.style.opacity = String(toastP);
      ai.toast.style.transform = `translateY(${(1 - outCubic(toastP)) * 0.8}rem)`;
    }
  }

  function renderPromise(time) {
    const eyebrowP = prog(time, 0.14, 0.55);
    fadeUp(promise.eyebrow, eyebrowP, 0.8);

    const lineStarts = [0.3, 1.22, 2.16];
    promise.lines.forEach((line, index) => {
      revealLine(line, prog(time, lineStarts[index], 0.82));
    });

    const footP = prog(time, 3.25, 0.65);
    setOpacity(promise.foot, footP);
    if (promise.foot) promise.foot.style.transform = `translateY(${(1 - outCubic(footP)) * 1.2}rem)`;

    if (promise.mark) {
      promise.mark.style.transform = `rotate(${15 + time * 1.7}deg) scale(${mix(0.92, 1, outCubic(prog(time, 0, 1.2)))})`;
    }

    const ruleP = prog(time, 2.65, 0.8);
    if (promise.rule) promise.rule.style.transform = `scaleX(${outCubic(ruleP)})`;
  }

  function renderCta(time) {
    const eyebrowP = prog(time, 0.14, 0.55);
    fadeUp(cta.eyebrow, eyebrowP, 0.8);

    const lineStarts = [0.3, 0.78];
    cta.lines.forEach((line, index) => {
      revealLine(line, prog(time, lineStarts[index], 0.78));
    });

    const textP = prog(time, 1.0, 0.65);
    fadeUp(cta.text, textP, 1.2);

    const buttonP = prog(time, 1.55, 0.6);
    if (cta.button) {
      cta.button.style.opacity = String(buttonP);
      cta.button.style.transform = `translateY(${(1 - outCubic(buttonP)) * 1.2}rem) scale(${mix(0.94, 1, outCubic(buttonP))})`;
    }

    const noteP = prog(time, 2.05, 0.55);
    setOpacity(cta.note, noteP);
    if (cta.note) cta.note.style.transform = `translateY(${(1 - outCubic(noteP)) * 0.8}rem)`;

    const discP = prog(time, 0.02, 1.0);
    if (cta.disc) {
      cta.disc.style.opacity = String(mix(0.4, 1, clamp01(discP)));
      cta.disc.style.transform = `scale(${mix(0.72, 1, outCubic(discP))}) translateY(${Math.sin(time * 1.1) * 0.28}rem)`;
    }

    if (cta.ring) cta.ring.style.transform = `rotate(${time * 6}deg)`;

    const chipP = prog(time, 1.35, 0.55);
    if (cta.chip) {
      cta.chip.style.opacity = String(chipP);
      cta.chip.style.transform = `translateY(${(1 - outCubic(chipP)) * 1}rem) rotate(-4deg)`;
    }

    const calendarP = prog(time, 0.85, 0.72);
    if (cta.calendar) {
      cta.calendar.style.opacity = String(calendarP);
      cta.calendar.style.transform = `translateY(${(1 - outCubic(calendarP)) * 2}rem) rotate(${-2 + (1 - outCubic(calendarP)) * 3}deg)`;
    }
  }

  function renderEnd(time) {
    const markP = prog(time, 0.05, 0.7);
    if (end.mark) {
      end.mark.style.opacity = String(markP);
      end.mark.style.transform = `scale(${mix(0.72, 1, outCubic(markP))}) rotate(${(1 - outCubic(markP)) * -18}deg)`;
    }

    const lockupP = prog(time, 0.28, 0.78);
    if (end.lockup) {
      end.lockup.style.opacity = String(lockupP);
      end.lockup.style.transform = `translateY(${(1 - outCubic(lockupP)) * 1.5}rem)`;
    }

    const titleP = prog(time, 0.8, 0.65);
    if (end.title) {
      end.title.style.opacity = String(titleP);
      end.title.style.transform = `translateY(${(1 - outCubic(titleP)) * 1.2}rem)`;
    }

    const urlP = prog(time, 1.12, 0.65);
    if (end.url) {
      end.url.style.opacity = String(urlP);
      end.url.style.transform = `translateY(${(1 - outCubic(urlP)) * 1.1}rem) scale(${mix(0.95, 1, outCubic(urlP))})`;
    }

    const servicesP = prog(time, 1.48, 0.55);
    if (end.services) {
      end.services.style.opacity = String(servicesP);
      end.services.style.transform = `translateY(${(1 - outCubic(servicesP)) * 0.8}rem)`;
    }

    const taglineP = prog(time, 1.72, 0.55);
    if (end.tagline) {
      end.tagline.style.opacity = String(taglineP);
      end.tagline.style.transform = `translateY(${(1 - outCubic(taglineP)) * 0.8}rem)`;
    }

    if (end.orbit) end.orbit.style.transform = `rotate(${time * 2.8}deg)`;
  }

  function renderWipe(time) {
    let active = null;
    for (const transition of transitions) {
      if (time >= transition.time - 0.42 && time <= transition.time + 0.42) {
        active = transition;
        break;
      }
    }
    if (!active) {
      wipe.style.transform = "translateX(100%)";
      return;
    }
    wipe.style.background = active.color;
    let x = 100;
    if (time < active.time) {
      const p = (time - (active.time - 0.42)) / 0.42;
      x = 100 - 100 * inOutCubic(clamp01(p));
    } else {
      const p = (time - active.time) / 0.42;
      x = -100 * inOutCubic(clamp01(p));
    }
    wipe.style.transform = `translateX(${x}%)`;
  }

  function render(time) {
    const t = Math.max(0, Math.min(DURATION, time));
    let activeScene = sceneEls[sceneEls.length - 1];
    sceneEls.forEach((scene) => {
      const active = t >= scene.start && t < scene.end;
      scene.el.classList.toggle("is-active", active);
      if (active) activeScene = scene;
    });

    stage.dataset.theme = activeScene.dark ? "dark" : "light";
    chapterIndex.textContent = activeScene.index;
    chapterLabel.textContent = activeScene.label;

    const local = t - activeScene.start;
    if (activeScene.id === "hook") renderHook(local);
    if (activeScene.id === "services") renderServices(local);
    if (activeScene.id === "ai") renderAi(local);
    if (activeScene.id === "promise") renderPromise(local);
    if (activeScene.id === "cta") renderCta(local);
    if (activeScene.id === "end") renderEnd(local);

    renderWipe(t);
    fade.style.opacity = "0";
  }

  window.__duration = DURATION;
  window.__seek = render;

  async function boot() {
    const images = Array.from(document.images);
    await Promise.all(images.map((image) => (image.complete ? Promise.resolve() : new Promise((resolve) => {
      image.addEventListener("load", resolve, { once: true });
      image.addEventListener("error", resolve, { once: true });
    }))));
    if (document.fonts && document.fonts.ready) await document.fonts.ready;
    render(0);
    window.__ready = true;
    if (params.get("render") !== "1") {
      const started = performance.now();
      const tick = (now) => {
        render(((now - started) / 1000) % DURATION);
        requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    }
  }

  boot();
})();
