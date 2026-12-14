    <script src="{{ asset('assets/bootstrap-5.3.9-dist/js/bootstrap.bundle.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
document.addEventListener('DOMContentLoaded', function () {

    const deleteForms = document.querySelectorAll('.delete-student-form');

    deleteForms.forEach(function (form) {

        form.addEventListener('submit', async function (event) {

            event.preventDefault();

            const result = await Swal.fire({
                title: 'Are you sure?',
                text: 'You will not be able to recover this student!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, Withraw it!',
                cancelButtonText: 'Cancel'
            });

            if (result.isConfirmed) {
                form.submit();
            }

        });

    });

});
</script>
</body>
</html>
