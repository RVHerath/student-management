(() => {
    const audience = document.getElementById('audience');
    const recipientField = document.getElementById('recipient-field');

    if (!audience || !recipientField) {
        return;
    }

    audience.addEventListener('change', function () {
        recipientField.classList.toggle('d-none', this.value !== 'individual');
    });
})();
