
document.addEventListener('DOMContentLoaded', function () {

    // ========================================
    // GET HTML ELEMENTS
    // ========================================

    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const themeText = document.getElementById('themeText');


    // ========================================
    // APPLY SELECTED THEME
    // ========================================

    function applyTheme(theme) {

        // Apply theme to body
        document.body.setAttribute('data-theme', theme);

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

    const savedTheme = localStorage.getItem('studenthub-theme');

    // Default theme is dark
    const initialTheme =
        savedTheme === 'light' ? 'light' : 'dark';

    applyTheme(initialTheme);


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
        localStorage.setItem('studenthub-theme', newTheme);

        // Apply selected theme
        applyTheme(newTheme);

    });

});
