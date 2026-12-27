const CONTACTS = window.DCKDEV_CONTACTS || {
  whatsappNumber: "0000000000",
  email: "bonjour@dckdev.com",
  telegramUsername: "dckdev_bot",
};

const root = document.documentElement;
const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
const mobileViewport = window.matchMedia("(max-width: 760px)");
const sections = [...document.querySelectorAll("[data-story-section]")];
const navLinks = [...document.querySelectorAll(".nav-link")];
const themeToggle = document.querySelector("#theme-toggle");
const menuToggle = document.querySelector("#menu-toggle");
const siteNav = document.querySelector("#site-nav");
root.classList.add("hero-active");

function setTheme(theme) {
  const nextTheme = theme === "dark" ? "dark" : "light";
  root.dataset.theme = nextTheme;
  const themeMeta = document.querySelector('meta[name="theme-color"]');
  if (themeMeta) themeMeta.content = nextTheme === "dark" ? "#151a25" : "#f4f3ef";
  themeToggle?.setAttribute("aria-pressed", String(nextTheme === "dark"));
  themeToggle?.setAttribute("aria-label", nextTheme === "dark" ? "Activer le mode clair" : "Activer le mode sombre");
  try {
    localStorage.setItem("dckdev-theme", nextTheme);
  } catch {
    // Storage can be disabled; the theme still works for this page view.
  }
}

try {
  const storedTheme = localStorage.getItem("dckdev-theme");
  if (storedTheme) setTheme(storedTheme);
} catch {
  // Use the default light theme if browser storage is unavailable.
}

themeToggle?.addEventListener("click", () => {
  setTheme(root.dataset.theme === "dark" ? "light" : "dark");
  drawOrbitLines();
});

function closeMobileMenu() {
  menuToggle?.setAttribute("aria-expanded", "false");
  menuToggle?.setAttribute("aria-label", "Ouvrir le menu");
  siteNav?.classList.remove("is-open");
}

menuToggle?.addEventListener("click", () => {
  const isOpen = menuToggle.getAttribute("aria-expanded") === "true";
  menuToggle.setAttribute("aria-expanded", String(!isOpen));
  menuToggle.setAttribute("aria-label", isOpen ? "Ouvrir le menu" : "Fermer le menu");
  siteNav?.classList.toggle("is-open", !isOpen);
});

siteNav?.querySelectorAll("a").forEach((link) => link.addEventListener("click", closeMobileMenu));
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") closeMobileMenu();
});

const currentYear = document.querySelector("#current-year");
if (currentYear) currentYear.textContent = String(new Date().getFullYear());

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

const canvas = document.querySelector("#character-canvas");
const canvasContext = canvas?.getContext("2d", { alpha: true });
const characterNext = document.querySelector("#character-next");
const characterFallbacks = [...document.querySelectorAll(".character-fallback")];
const portrait = new Image();
portrait.decoding = "async";
portrait.src = "personnage.png";
let canvasWidth = 0;
let canvasHeight = 0;
let currentSectionIndex = 0;
let animationFrame = 0;
let imageAvailable = false;

const characterTargets = [
  { x: 0.78, y: 0.58, height: 0.76, rotation: -0.012 },
  { x: 0.79, y: 0.57, height: 0.67, rotation: 0.01 },
  { x: 0.51, y: 0.57, height: 0.76, rotation: 0 },
  { x: 0.79, y: 0.57, height: 0.67, rotation: -0.01 },
  { x: 0.79, y: 0.59, height: 0.73, rotation: 0.01 },
  { x: 0.82, y: 0.65, height: 0.55, rotation: 0 },
];
const characterState = { ...characterTargets[0] };
let characterTarget = { ...characterTargets[0] };

function showCharacterFallback() {
  canvas?.classList.add("is-unavailable");
  characterNext?.classList.add("is-unavailable");
  characterFallbacks.forEach((item) => item.classList.add("is-visible"));
}

function resizeCharacterCanvas() {
  if (!canvas || !canvasContext || mobileViewport.matches || reducedMotion.matches) {
    if (canvas) canvas.hidden = true;
    characterNext?.classList.add("is-unavailable");
    characterFallbacks.forEach((item) => item.classList.add("is-visible"));
    return;
  }
  canvas.hidden = false;
  characterNext?.classList.remove("is-unavailable");
  characterFallbacks.forEach((item) => item.classList.remove("is-visible"));
  const dpr = Math.min(window.devicePixelRatio || 1, 2);
  canvasWidth = window.innerWidth;
  canvasHeight = window.innerHeight;
  canvas.width = Math.round(canvasWidth * dpr);
  canvas.height = Math.round(canvasHeight * dpr);
  canvasContext.setTransform(dpr, 0, 0, dpr, 0, 0);
  drawCharacter();
}

function updateCharacterHitTarget(drawX, drawY, drawWidth, drawHeight) {
  if (!characterNext || !drawWidth || !drawHeight) return;
  const insetX = drawWidth * 0.2;
  characterNext.style.left = `${Math.max(0, drawX + insetX)}px`;
  characterNext.style.top = `${Math.max(0, drawY + drawHeight * 0.05)}px`;
  characterNext.style.width = `${Math.max(1, drawWidth - insetX * 2)}px`;
  characterNext.style.height = `${Math.max(1, drawHeight * 0.9)}px`;
}

function drawCharacter() {
  if (!canvasContext || canvas?.hidden || !imageAvailable || !canvasWidth || !canvasHeight) return;
  if (currentSectionIndex === 0 || root.classList.contains("orbit-active") || root.classList.contains("offers-active")) {
    canvasContext.clearRect(0, 0, canvasWidth, canvasHeight);
    return;
  }
  const blend = reducedMotion.matches ? 1 : 0.1;
  characterState.x += (characterTarget.x - characterState.x) * blend;
  characterState.y += (characterTarget.y - characterState.y) * blend;
  characterState.height += (characterTarget.height - characterState.height) * blend;
  characterState.rotation += (characterTarget.rotation - characterState.rotation) * blend;

  const height = Math.min(canvasHeight * characterState.height, 900);
  const width = height * portrait.naturalWidth / portrait.naturalHeight;
  const centerX = canvasWidth * characterState.x;
  const centerY = canvasHeight * characterState.y;
  const drawX = centerX - width / 2;
  const drawY = centerY - height / 2;

  canvasContext.clearRect(0, 0, canvasWidth, canvasHeight);
  canvasContext.save();
  canvasContext.translate(centerX, centerY);
  canvasContext.rotate(characterState.rotation);
  canvasContext.drawImage(portrait, -width / 2, -height / 2, width, height);
  canvasContext.restore();
  updateCharacterHitTarget(drawX, drawY, width, height);
  animationFrame = window.requestAnimationFrame(drawCharacter);
}

portrait.addEventListener("load", () => {
  imageAvailable = true;
  if (reducedMotion.matches || mobileViewport.matches) showCharacterFallback();
  resizeCharacterCanvas();
});
portrait.addEventListener("error", showCharacterFallback);
window.addEventListener("resize", () => {
  window.cancelAnimationFrame(animationFrame);
  resizeCharacterCanvas();
  drawOrbitLines();
});
mobileViewport.addEventListener?.("change", resizeCharacterCanvas);
reducedMotion.addEventListener?.("change", resizeCharacterCanvas);

function setActiveSection(index, progress = 0) {
  const wasCharacterHidden = currentSectionIndex === 0 || root.classList.contains("orbit-active") || root.classList.contains("offers-active");
  currentSectionIndex = Math.max(0, Math.min(index, sections.length - 1));
  const isHeroActive = currentSectionIndex === 0;
  const isOrbitActive = currentSectionIndex === 2;
  const isOffersActive = currentSectionIndex === 5;
  root.classList.toggle("hero-active", isHeroActive);
  root.classList.toggle("orbit-active", isOrbitActive);
  root.classList.toggle("offers-active", isOffersActive);
  const isCharacterHidden = isHeroActive || isOrbitActive || isOffersActive;
  if (wasCharacterHidden !== isCharacterHidden) {
    window.cancelAnimationFrame(animationFrame);
    if (isCharacterHidden && canvasContext) canvasContext.clearRect(0, 0, canvasWidth, canvasHeight);
    if (!isCharacterHidden && imageAvailable && !mobileViewport.matches && !reducedMotion.matches) drawCharacter();
  }
  characterTarget = { ...characterTargets[currentSectionIndex] };
  if (!reducedMotion.matches && currentSectionIndex !== 2) {
    characterTarget.y += Math.sin(progress * Math.PI) * 0.012;
  }
  const activeHref = ["#sec-hero", "#sec-web", "#sec-orbit", "#sec-web", "#sec-web", "#sec-offres"][currentSectionIndex];
  navLinks.forEach((link) => link.classList.toggle("is-active", link.hash === activeHref));
}

function advanceStorySection() {
  const next = Math.min(currentSectionIndex + 1, sections.length - 1);
  sections[next]?.scrollIntoView({ behavior: reducedMotion.matches ? "auto" : "smooth", block: "start" });
}
characterNext?.addEventListener("click", advanceStorySection);
document.querySelector("#orbit-character-next")?.addEventListener("click", advanceStorySection);
document.querySelectorAll("[data-character-mobile]").forEach((button) => {
  button.addEventListener("click", advanceStorySection);
});
document.querySelectorAll("[data-character-footer]").forEach((button) => {
  button.addEventListener("click", () => {
    document.querySelector(".site-footer")?.scrollIntoView({
      behavior: reducedMotion.matches ? "auto" : "smooth",
      block: "start",
    });
  });
});

const revealItems = [...document.querySelectorAll(".reveal-item")];
if (!reducedMotion.matches) root.classList.add("js-motion");
if (window.gsap && window.ScrollTrigger && !reducedMotion.matches) {
  window.gsap.registerPlugin(window.ScrollTrigger);
  revealItems.forEach((item) => {
    window.ScrollTrigger.create({
      trigger: item,
      start: "top 88%",
      once: true,
      onEnter: () => item.classList.add("is-revealed"),
    });
  });
  sections.forEach((section, index) => {
    window.ScrollTrigger.create({
      trigger: section,
      start: "top 54%",
      end: "bottom 46%",
      onEnter: () => setActiveSection(index),
      onEnterBack: () => setActiveSection(index),
      onUpdate: (trigger) => {
        if (index === 2 && mobileViewport.matches) renderOrbit(trigger.progress);
        if (index === currentSectionIndex) setActiveSection(index, trigger.progress);
      },
    });
  });
  const orbitSection = document.querySelector("#sec-orbit");
  const orbitStage = document.querySelector(".orbit-stage");
  if (orbitSection && orbitStage && window.gsap.matchMedia) {
    const pinMedia = window.gsap.matchMedia();
    pinMedia.add("(min-width: 761px) and (prefers-reduced-motion: no-preference)", () => {
      const pinTrigger = window.ScrollTrigger.create({
        trigger: orbitSection,
        pin: orbitStage,
        start: "top top",
        end: "+=620",
        scrub: 0.45,
        onUpdate: (trigger) => renderOrbit(trigger.progress),
      });
      return () => pinTrigger.kill();
    });
  }
  const syncActiveSection = () => {
    let nearest = currentSectionIndex;
    let distance = Infinity;
    sections.forEach((section, index) => {
      const rect = section.getBoundingClientRect();
      const nextDistance = Math.abs(rect.top + rect.height * 0.5 - window.innerHeight * 0.5);
      if (nextDistance < distance) {
        distance = nextDistance;
        nearest = index;
      }
    });
    if (nearest !== currentSectionIndex) setActiveSection(nearest);
  };
  let scrollFrame = 0;
  window.addEventListener("scroll", () => {
    if (scrollFrame) return;
    scrollFrame = window.requestAnimationFrame(() => {
      scrollFrame = 0;
      syncActiveSection();
    });
  }, { passive: true });
  syncActiveSection();
} else {
  revealItems.forEach((item) => item.classList.add("is-revealed"));
  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      const index = sections.indexOf(entry.target.closest("[data-story-section]") || entry.target);
      if (index >= 0) setActiveSection(index);
      observer.unobserve(entry.target);
    });
  }, { threshold: 0.25 });
  sections.forEach((section, index) => {
    observer.observe(section);
    if (index === currentSectionIndex && section.getBoundingClientRect().top < innerHeight * 0.5) setActiveSection(index);
  });
  window.addEventListener("scroll", () => {
    let nearest = currentSectionIndex;
    let distance = Infinity;
    sections.forEach((section, index) => {
      const rect = section.getBoundingClientRect();
      const nextDistance = Math.abs(rect.top + rect.height * 0.5 - innerHeight * 0.5);
      if (nextDistance < distance) { distance = nextDistance; nearest = index; }
    });
    setActiveSection(nearest);
  }, { passive: true });
}

const orbitScene = document.querySelector("#orbit-scene");
const orbitLines = document.querySelector("#orbit-lines");
const orbitContext = orbitLines?.getContext("2d");
const orbitNodes = [...document.querySelectorAll(".orbit-node")];
const orbitPreview = document.querySelector("#orbit-preview p");
const serviceDescriptions = {
  sites: "Une présence rapide, claire et fidèle à votre marque.",
  apps: "Des produits numériques construits autour de vos usages.",
  chatbot: "Des conversations utiles, disponibles au bon moment.",
  connect: "Vos outils et vos données reliés aux bons modèles d’IA.",
  funnel: "Des parcours pensés pour transformer l’intérêt en action.",
  content: "Des contenus cohérents, créés avec méthode et intention.",
  social: "Une présence sociale mieux organisée et soutenue par l’IA.",
  ops: "Des opérations simplifiées pour rendre du temps à vos équipes.",
};
const orbitAngles = [205, 245, 290, 335, 25, 70, 115, 160];
let orbitProgress = 0;

function resizeOrbitCanvas() {
  if (!orbitLines || !orbitScene || !orbitContext) return;
  const rect = orbitScene.getBoundingClientRect();
  const dpr = Math.min(window.devicePixelRatio || 1, 2);
  orbitLines.width = Math.max(1, Math.round(rect.width * dpr));
  orbitLines.height = Math.max(1, Math.round(rect.height * dpr));
  orbitContext.setTransform(dpr, 0, 0, dpr, 0, 0);
  drawOrbitLines();
}

function renderOrbit(progress = orbitProgress) {
  orbitProgress = Math.max(0, Math.min(1, progress));
  if (!orbitScene) return;
  const bounds = orbitScene.getBoundingClientRect();
  const width = bounds.width;
  const height = bounds.height;
  const centerX = width / 2;
  const centerY = height / 2;
  const radiusX = width * (mobileViewport.matches ? 0.41 : 0.39);
  const radiusY = height * (mobileViewport.matches ? 0.38 : 0.28);
  const rotation = orbitProgress * Math.PI * 2;
  orbitNodes.forEach((node, index) => {
    const angle = orbitAngles[index] * Math.PI / 180 + rotation;
    const x = centerX + Math.cos(angle) * radiusX;
    const y = centerY + Math.sin(angle) * radiusY;
    const depth = (Math.sin(angle) + 1) / 2;
    node.style.right = "auto";
    node.style.bottom = "auto";
    node.style.left = `${x}px`;
    node.style.top = `${y}px`;
    node.style.transform = `translate(-50%, -50%) scale(${0.92 + depth * 0.12})`;
    node.style.opacity = String(0.72 + depth * 0.28);
    // Stays under the portrait (z-index 30) so services pass behind him as they orbit.
    node.style.zIndex = String(20 + Math.round(depth * 6));
  });
  drawOrbitLines();
}

function drawOrbitLines() {
  if (!orbitContext || !orbitLines || !orbitScene || !orbitLines.width) return;
  const bounds = orbitScene.getBoundingClientRect();
  const centerX = bounds.width / 2;
  const centerY = bounds.height / 2;
  orbitContext.clearRect(0, 0, bounds.width, bounds.height);
  orbitContext.lineWidth = 1;
  orbitContext.strokeStyle = root.dataset.theme === "dark" ? "rgba(140,168,255,.18)" : "rgba(36,79,202,.16)";
  orbitNodes.forEach((node, index) => {
    const angle = orbitAngles[index] * Math.PI / 180 + orbitProgress * Math.PI * 2;
    const x = centerX + Math.cos(angle) * bounds.width * (mobileViewport.matches ? 0.41 : 0.39);
    const y = centerY + Math.sin(angle) * bounds.height * (mobileViewport.matches ? 0.38 : 0.28);
    orbitContext.beginPath();
    orbitContext.moveTo(centerX, centerY);
    orbitContext.quadraticCurveTo((centerX + x) / 2, centerY + Math.sin(angle) * 11, x, y);
    orbitContext.stroke();
    orbitContext.fillStyle = root.dataset.theme === "dark" ? "rgba(140,168,255,.7)" : "rgba(36,79,202,.65)";
    orbitContext.beginPath();
    orbitContext.arc(x, y, 2, 0, Math.PI * 2);
    orbitContext.fill();
  });
}

orbitNodes.forEach((node) => {
  const showPreview = () => {
    const key = node.dataset.service;
    if (orbitPreview) orbitPreview.textContent = serviceDescriptions[key] || "Un levier pensé pour compléter votre écosystème.";
    orbitNodes.forEach((item) => item.setAttribute("aria-pressed", String(item === node)));
    drawOrbitLines();
  };
  node.addEventListener("mouseenter", showPreview);
  node.addEventListener("focus", showPreview);
  node.addEventListener("click", () => {
    showPreview();
    const target = node.dataset.service === "sites" || node.dataset.service === "apps" ? "sec-web" :
      node.dataset.service === "ops" ? "sec-gestion" : "sec-ia";
    document.getElementById(target)?.scrollIntoView({ behavior: reducedMotion.matches ? "auto" : "smooth" });
  });
});
window.addEventListener("resize", resizeOrbitCanvas);
resizeOrbitCanvas();
renderOrbit(0);

document.querySelectorAll("[data-tilt]").forEach((card) => {
  if (reducedMotion.matches || !window.matchMedia("(hover: hover) and (pointer: fine)").matches) return;
  card.addEventListener("pointermove", (event) => {
    const rect = card.getBoundingClientRect();
    const x = (event.clientX - rect.left) / rect.width - 0.5;
    const y = (event.clientY - rect.top) / rect.height - 0.5;
    card.style.transform = `perspective(900px) rotateY(${x * 3}deg) rotateX(${-y * 3}deg) translateY(-2px)`;
    card.style.setProperty("--mx", `${(event.clientX - rect.left) / rect.width * 100}%`);
    card.style.setProperty("--my", `${(event.clientY - rect.top) / rect.height * 100}%`);
  });
  card.addEventListener("pointerleave", () => { card.style.transform = ""; });
});

if (!reducedMotion.matches && window.matchMedia("(hover: hover) and (pointer: fine)").matches) {
  document.querySelectorAll(".nav-link, .button, .text-link, .offer-cta").forEach((element) => {
    element.addEventListener("pointermove", (event) => {
      const rect = element.getBoundingClientRect();
      const x = (event.clientX - rect.left - rect.width / 2) * 0.12;
      const y = (event.clientY - rect.top - rect.height / 2) * 0.18;
      element.style.transform = `translate(${x}px, ${y}px)`;
    });
    element.addEventListener("pointerleave", () => { element.style.transform = ""; });
  });
}

if (portrait.complete && portrait.naturalWidth > 0) {
  imageAvailable = true;
  resizeCharacterCanvas();
} else if (portrait.complete && portrait.naturalWidth === 0) {
  showCharacterFallback();
}

window.addEventListener("pagehide", () => {
  window.cancelAnimationFrame(animationFrame);
  window.ScrollTrigger?.getAll?.().forEach((trigger) => trigger.kill());
});
