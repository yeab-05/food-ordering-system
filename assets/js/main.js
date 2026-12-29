
// ==========================================
// CAMPUS EATS — SHARED JAVASCRIPT
// ==========================================

(function () {
    "use strict";

    const themeKey = "food-theme";
    const html = document.documentElement;

    // Apply the saved theme, or use the system preference.
    let savedTheme = null;

    try {
        savedTheme = localStorage.getItem(themeKey);
    } catch (error) {
        savedTheme = null;
    }

    const systemDark = window.matchMedia &&
        window.matchMedia("(prefers-color-scheme: dark)").matches;

    const initialTheme = savedTheme ||
        (systemDark ? "dark" : "light");

    html.setAttribute("data-theme", initialTheme);

    // Update the theme button's accessible label.
    function updateThemeButton() {
        const button = document.getElementById("theme-toggle");

        if (!button) return;

        const currentTheme = html.getAttribute("data-theme");

        button.setAttribute(
            "aria-label",
            currentTheme === "dark"
                ? "Switch to light mode"
                : "Switch to dark mode"
        );
    }

    // Switch between light and dark themes.
    function toggleTheme() {
        const currentTheme = html.getAttribute("data-theme");

        const newTheme =
            currentTheme === "dark" ? "light" : "dark";

        html.setAttribute("data-theme", newTheme);

        try {
            localStorage.setItem(themeKey, newTheme);
        } catch (error) {
            // Theme still works if browser storage is unavailable.
        }

        updateThemeButton();
    }

    // Connect shared interactions after the page loads.
    document.addEventListener("DOMContentLoaded", function () {
        const themeButton = document.getElementById("theme-toggle");

        if (themeButton) {
            themeButton.addEventListener("click", toggleTheme);
        }

        updateThemeButton();

        // Prevent accidental multiple submissions.
        document.querySelectorAll("[data-confirm]").forEach(function (element) {
            element.addEventListener("click", function (event) {
                const message = element.getAttribute("data-confirm");

                if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });
    });
})();
