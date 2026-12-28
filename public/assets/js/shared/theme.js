
document.addEventListener('DOMContentLoaded', function () {

    // ========================================
    // GET HTML ELEMENTS
    // ========================================

    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const themeText = document.getElementById('themeText');
    const appearanceThemeStyles = document.getElementById('appearanceThemeStyles');
    const motionThemeStyles = document.getElementById('motionThemeStyles');
    const themeStorageKey = 'studenthub-theme-v2';


    // ========================================
    // APPLY SELECTED THEME
    // ========================================

    function applyTheme(theme) {

        // Apply theme to body
        document.body.setAttribute('data-theme', theme);
        if (appearanceThemeStyles) {
            appearanceThemeStyles.disabled = theme === 'light';
        }
        if (motionThemeStyles) {
            motionThemeStyles.disabled = theme === 'light';
        }

        // Update toggle button appearance
        if (themeIcon && themeText) {

            if (theme === 'light') {

                themeIcon.textContent = '☾';
                themeText.textContent = 'Dark Mode';

            } else {

                themeIcon.textContent = '☀';
                themeText.textContent = 'Light Mode';

            }

        }

        // Notify other JavaScript files
        document.dispatchEvent(
            new CustomEvent('studenthub:theme-changed', {
                detail: {
                    theme: theme
                }
            })
        );

    }


    // ========================================
    // LOAD SAVED THEME
    // ========================================

    const savedTheme = localStorage.getItem(themeStorageKey);

    const initialTheme = savedTheme === 'light' ? 'light' : 'dark';

    applyTheme(initialTheme);

    window.addEventListener('storage', function (event) {
        if (event.key === themeStorageKey) {
            applyTheme(event.newValue === 'light' ? 'light' : 'dark');
        }
    });


    // ========================================
    // THEME TOGGLE BUTTON
    // ========================================

    if (!themeToggle) {
        return;
    }

    themeToggle.addEventListener('click', function () {

        const currentTheme =
            document.body.getAttribute('data-theme');

        const newTheme =
            currentTheme === 'dark' ? 'light' : 'dark';

        // Save selected theme
        localStorage.setItem(themeStorageKey, newTheme);

        // Apply selected theme
        applyTheme(newTheme);

    });

});
