document.addEventListener('DOMContentLoaded', function () {
    // Leave normal form submission untouched if the optional SweetAlert library is unavailable.
    if (typeof window.Swal === 'undefined') {
        return;
    }

    document.querySelectorAll('.delete-student-form').forEach(function (form) {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();

            const result = await window.Swal.fire({
                title: 'Are you sure?',
                text: 'This will withdraw the student. The student record will be retained.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, withdraw',
                cancelButtonText: 'Cancel'
            });

            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
});
