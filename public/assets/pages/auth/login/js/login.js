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

    const loginImage = document.querySelector('.vs-login-image');
    const canTiltImage = window.matchMedia('(pointer: fine)').matches &&
        !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (loginImage && canTiltImage) {
        const imagePanel = loginImage.closest('.vs-image-container');
        imagePanel.addEventListener('pointermove', function (event) {
            const bounds = imagePanel.getBoundingClientRect();
            const x = (event.clientX - bounds.left) / bounds.width - 0.5;
            const y = (event.clientY - bounds.top) / bounds.height - 0.5;
            loginImage.style.setProperty('--image-shift-x', `${x * -10}px`);
            loginImage.style.setProperty('--image-shift-y', `${y * -10}px`);
        });

        imagePanel.addEventListener('pointerleave', function () {
            loginImage.style.removeProperty('--image-shift-x');
            loginImage.style.removeProperty('--image-shift-y');
        });
    }

})();
