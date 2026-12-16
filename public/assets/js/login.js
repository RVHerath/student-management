(function () {
    'use strict';

    const passwordButtons = document.querySelectorAll('[data-pw-toggle]');

    passwordButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            const inputId = button.getAttribute('data-pw-toggle');
            const passwordInput = document.getElementById(inputId);

            if (!passwordInput) return;

            const isPasswordHidden = passwordInput.type === 'password';

            passwordInput.type = isPasswordHidden ? 'text' : 'password';

            button.setAttribute(
                'aria-pressed',
                isPasswordHidden ? 'true' : 'false'
            );

            button.textContent = isPasswordHidden ? 'Hide' : 'Show';
        });
    });

})();
