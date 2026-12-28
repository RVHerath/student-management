(() => {
    const audience = document.getElementById('audience');
    const recipientField = document.getElementById('recipient-field');

    if (!audience || !recipientField) {
        return;
    }

    recipientField.classList.toggle('d-none', audience.value !== 'individual');

    audience.addEventListener('change', function () {
        recipientField.classList.toggle('d-none', this.value !== 'individual');
    });
})();
