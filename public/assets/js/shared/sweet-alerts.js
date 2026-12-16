(async function () {
    const messageElement = document.getElementById('sweetAlertMessages');

    if (!messageElement || typeof window.Swal === 'undefined') {
        return;
    }

    const messages = JSON.parse(messageElement.textContent);

    for (const message of messages) {
        await window.Swal.fire({
            icon: message.icon,
            title: message.title,
            text: Array.isArray(message.text) ? message.text.join('; ') : message.text,
            confirmButtonText: 'OK',
            confirmButtonColor: '#176b65'
        });
    }

    document.querySelectorAll('.alert-success, .alert-danger').forEach(function (alert) {
        alert.remove();
    });
})();
