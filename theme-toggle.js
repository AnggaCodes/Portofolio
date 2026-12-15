/* ==========================================================================
   theme-toggle.js
   Handles switching between dark and light mode, and remembers the choice
   in localStorage so it persists across page reloads and visits.
   ========================================================================== */

const themeToggle = document.getElementById("themeToggle");
const THEME_KEY = "portfolio-theme"; // localStorage key, namespaced so it won't clash with other scripts

// On first load, apply whatever the user picked last time.
// Defaulting to dark mode if nothing is stored yet, since that's this
// site's original, intended look.
const savedTheme = localStorage.getItem(THEME_KEY);
if (savedTheme === "light") {
  document.body.classList.add("light-mode");
}

themeToggle.addEventListener("click", () => {
  document.body.classList.toggle("light-mode");

  // Save whichever state we just switched to, so it sticks next visit.
  const currentTheme = document.body.classList.contains("light-mode") ? "light" : "dark";
  localStorage.setItem(THEME_KEY, currentTheme);
});
