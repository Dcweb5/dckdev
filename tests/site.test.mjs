import test from "node:test";
import assert from "node:assert/strict";
import { existsSync, readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";

const htmlPath = fileURLToPath(new URL("../index.html", import.meta.url));
const html = readFileSync(htmlPath, "utf8");
const ids = ["sec-hero", "sec-web", "sec-orbit", "sec-ia", "sec-gestion", "sec-offres"];

test("has the six DCKDEV sections in the approved order", () => {
  const positions = ids.map((id) => html.indexOf(`id="${id}"`));
  assert.ok(positions.every((position) => position >= 0));
  assert.deepEqual(positions, [...positions].sort((a, b) => a - b));
});

test("uses the character canvas and the ambient mascot module", () => {
  assert.match(html, /<canvas[^>]+id="character-canvas"/);
  assert.match(html, /<div class="hero-mascot" id="hero-mascot">/);
  assert.match(html, /mascotte\/mascot-poster\.webp/);
  assert.doesNotMatch(html, /<video\b/i);
  for (const asset of ["mascot-idle.mp4", "mascot-hover.mp4", "mascot-click.mp4", "mascot-poster.webp", "eyes.json"]) {
    assert.ok(existsSync(fileURLToPath(new URL(`../mascotte/${asset}`, import.meta.url))), `${asset} should exist`);
  }
  assert.match(html, /personnage\.png/);
  assert.equal((html.match(/data-character-mobile/g) || []).length, 3);
});

test("loads separated styles and application code", () => {
  assert.match(html, /href="styles\.css\?v=21"/);
  assert.match(html, /src="app\.js\?v=20"/);
  assert.match(html, /src="mascot\.js\?v=1"/);
  assert.match(html, /src="cookie-consent\.js\?v=1"/);
});

test("animates the portrait on canvas with accessible reduced-motion fallback", () => {
  const app = readFileSync(fileURLToPath(new URL("../app.js", import.meta.url)), "utf8");
  assert.match(app, /drawImage/);
  assert.match(app, /prefers-reduced-motion/);
  assert.match(app, /character-fallback/);
});

test("clears fixed orbit offsets before assigning scroll positions", () => {
  const app = readFileSync(fileURLToPath(new URL("../app.js", import.meta.url)), "utf8");
  assert.match(app, /node\.style\.right\s*=\s*["']auto["']/);
  assert.match(app, /node\.style\.bottom\s*=\s*["']auto["']/);
});

test("keeps the hero mascot tappable on mobile", () => {
  const css = readFileSync(fileURLToPath(new URL("../styles.css", import.meta.url)), "utf8");
  const mascot = readFileSync(fileURLToPath(new URL("../mascot.js", import.meta.url)), "utf8");
  assert.match(html, /<div class="hero-mascot" id="hero-mascot">/);
  assert.match(mascot, /class="dckm-hit"/);
  assert.match(mascot, /aria-label="Saluer la mascotte DCKDEV"/);
  assert.match(css, /\.hero-mascot \.dckm-hit\s*\{[^}]*cursor:\s*pointer/s);
  assert.match(css, /@media \(max-width: 760px\)[\s\S]*?\.hero-mascot\s*\{[^}]*top:\s*auto/s);
});

test("mounts the animated mascot with pointer, hover, and click behavior", () => {
  const mascot = readFileSync(fileURLToPath(new URL("../mascot.js", import.meta.url)), "utf8");
  assert.match(mascot, /function mountMascot\(/);
  assert.match(mascot, /base: 'mascotte\/'/);
  assert.match(mascot, /NAMES = \['idle', 'hover', 'click'\]/);
  assert.match(mascot, /on\(area, 'pointermove', track/);
  assert.match(mascot, /on\(hit, 'pointerenter'/);
  assert.match(mascot, /on\(hit, 'click'/);
  assert.match(mascot, /getContext\('webgl'/);
  assert.match(mascot, /requestVideoFrameCallback/);
  assert.match(mascot, /eyes\.json/);
  assert.match(mascot, /prefers-reduced-motion/);
});

test("keeps the closed chat panel out of the page hit area", () => {
  const css = readFileSync(fileURLToPath(new URL("../styles.css", import.meta.url)), "utf8");
  const panelRule = css.match(/\.chat-panel\s*\{([^}]+)\}/s)?.[1] || "";
  assert.match(panelRule, /position:\s*absolute/);
});

test("keeps a clickable portrait step on the final section", () => {
  assert.match(html, /data-character-footer/);
  const app = readFileSync(fileURLToPath(new URL("../app.js", import.meta.url)), "utf8");
  assert.match(app, /data-character-footer/);
});

test("includes keyboard-accessible chat and contact controls", () => {
  assert.match(html, /id="chatbot-toggle"/);
  assert.match(html, /aria-label=/);
  assert.match(html, /data-contact="whatsapp"/);
  assert.match(html, /data-contact="email"/);
  assert.match(html, /data-contact="telegram"/);
});

test("states the closing prompt before the hero calls to action", () => {
  assert.match(html, /class="hero-promise"[^>]*>Votre besoin, votre budget,/);
  assert.ok(html.indexOf("hero-promise") < html.indexOf("hero-actions"));
});

test("introduces the services and SEO keywords in the hero", () => {
  assert.match(html, /<h1>Votre site web,<br \/><span>votre application,<br \/>votre IA\.<\/span><\/h1>/);
  assert.match(html, /sites web et e-commerce optimisés pour le référencement \(SEO\)/);
  assert.match(html, /applications web et mobiles sur mesure, des chatbots IA et des automatisations/);
  assert.match(html, /<title>DCKDEV — Agence digitale : sites web, applications et IA<\/title>/);
});

const legalPages = [
  "politique-de-confidentialite.html",
  "conditions-generales.html",
  "conditions-utilisation-applications.html",
  "confidentialite-applications.html",
  "politique-cookies.html",
];

test("publishes every legal page and links it from the home footer", () => {
  for (const page of legalPages) {
    const pageHtml = readFileSync(fileURLToPath(new URL(`../${page}`, import.meta.url)), "utf8");
    assert.match(pageHtml, /<html lang="fr" data-theme="light">/);
    assert.match(pageHtml, /src="cookie-consent\.js\?v=1"/);
    assert.match(pageHtml, /href="styles\.css\?v=21"/);
    assert.ok(html.includes(`href="${page}"`), `${page} should be linked from index.html`);
    assert.ok(pageHtml.includes('href="politique-cookies.html"'));
  }
});

test("keeps the app-terms and app-privacy disclaimers verbatim", () => {
  const appTerms = readFileSync(fileURLToPath(new URL("../conditions-utilisation-applications.html", import.meta.url)), "utf8");
  const appPrivacy = readFileSync(fileURLToPath(new URL("../confidentialite-applications.html", import.meta.url)), "utf8");
  assert.ok(appTerms.includes("Ces conditions s’appliquent aux applications éditées et publiées par DCKDEV. Les applications réalisées pour des clients sont régies par les conditions de leur éditeur."));
  assert.ok(appPrivacy.includes("Cette politique décrit les données traitées par les applications éditées par DCKDEV. Les applications réalisées pour des clients ont leur propre politique, publiée par leur éditeur."));
});

test("provides a cookie consent manager on every page", () => {
  const consent = readFileSync(fileURLToPath(new URL("../cookie-consent.js", import.meta.url)), "utf8");
  assert.match(consent, /Tout accepter/);
  assert.match(consent, /Tout refuser/);
  assert.match(consent, /Personnaliser/);
  assert.match(consent, /localStorage\.setItem\(STORAGE_KEY/);
  assert.match(consent, /data-consent="external"/);
  assert.ok(html.includes("data-cookie-settings"));
});

test("publishes a references page whose demo sites are consultable", () => {
  const refs = readFileSync(fileURLToPath(new URL("../references.html", import.meta.url)), "utf8");
  assert.match(refs, /data-ref-open="comptoir"/);
  assert.match(refs, /data-ref-open="kawa"/);
  assert.match(refs, /data-ref-open="jarvis"/);
  assert.match(refs, /data-ref-open="logitrack"/);
  assert.match(refs, /id="ref-viewer"/);
  assert.match(refs, /references\/tableau_de_bord\.html/);
  assert.match(html, /href="references\.html"/);
  for (const demo of ["le-comptoir", "kawa", "jarvis", "tableau_de_bord"]) {
    const demoHtml = readFileSync(fileURLToPath(new URL(`../references/${demo}.html`, import.meta.url)), "utf8");
    assert.match(demoHtml, /Modèle DCKDEV/);
  }
});

test("keeps the Kawa scroll 3D model self-contained", () => {
  const kawa = readFileSync(fileURLToPath(new URL("../references/kawa.html", import.meta.url)), "utf8");
  assert.match(kawa, /kawa-frames\/f\$\{String\(i\)\.padStart\(3,'0'\)\}\.jpg/);
  assert.match(kawa, /href="kawa-fonts\.css"/);
  assert.doesNotMatch(kawa, /fonts\.googleapis\.com/);
  assert.ok(existsSync(fileURLToPath(new URL("../references/kawa-frames/f000.jpg", import.meta.url))));
  assert.ok(existsSync(fileURLToPath(new URL("../references/kawa-frames/f119.jpg", import.meta.url))));
  assert.ok(existsSync(fileURLToPath(new URL("../references/captures/kawa.webp", import.meta.url))));
});

test("uses the supplied DCKDEV logo for the wordmark and favicon", () => {
  const css = readFileSync(fileURLToPath(new URL("../styles.css", import.meta.url)), "utf8");
  assert.match(css, /logo\/dckdev-symbol\.svg/);
  assert.match(html, /rel="icon" href="favicon\.svg" type="image\/svg\+xml"/);
  assert.match(html, /rel="manifest" href="site\.webmanifest"/);
});

test("uses the configured WhatsApp number and public contacts", () => {
  const config = readFileSync(fileURLToPath(new URL("../site-config.js", import.meta.url)), "utf8");
  assert.match(config, /whatsappNumber:\s*"15053175363"/);
  assert.match(config, /email:\s*"bonjour@dckdev\.com"/);
  assert.match(config, /telegramUsername:\s*"dckdev_bot"/);
});

test("mounts the chat widget and its onboarding CTA across public pages", () => {
  const widget = readFileSync(fileURLToPath(new URL("../chat-widget.js", import.meta.url)), "utf8");
  assert.match(widget, /Devis &amp; rendez-vous/);
  assert.match(widget, /openChat/);
  for (const page of ["index.html", "references.html", "onboarding.html", ...legalPages]) {
    const pageHtml = readFileSync(fileURLToPath(new URL(`../${page}`, import.meta.url)), "utf8");
    assert.match(pageHtml, /src="site-config\.js\?v=2"/);
    assert.match(pageHtml, /src="chat-widget\.js\?v=2"/);
    assert.match(pageHtml, /href="onboarding\.html"/);
  }
});

test("publishes the quote and meeting onboarding form", () => {
  const onboarding = readFileSync(fileURLToPath(new URL("../onboarding.html", import.meta.url)), "utf8");
  assert.match(onboarding, /id="onboarding-form"/);
  assert.match(onboarding, /api\/lead\.php/);
  assert.match(onboarding, /name="budget"/);
  assert.match(onboarding, /name="project_type"/);
  assert.match(onboarding, /name="next_step"/);
  assert.match(onboarding, /data-prev-step/);
  assert.match(onboarding, /politique-de-confidentialite\.html/);
});
