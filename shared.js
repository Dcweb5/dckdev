const root = document.documentElement;
const themeToggle = document.querySelector("#theme-toggle");
const menuToggle = document.querySelector("#menu-toggle");
const siteNav = document.querySelector("#site-nav");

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
