document.querySelectorAll('form[data-confirm-message]').forEach(function (form) {
    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (typeof window.Swal === 'undefined') {
            if (window.confirm(form.dataset.confirmMessage)) {
                form.submit();
            }
            return;
        }

        const result = await window.Swal.fire({
            title: 'Are you sure?',
            text: form.dataset.confirmMessage,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Continue',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#176b65'
        });

        if (result.isConfirmed) {
            form.submit();
        }
    });
});
