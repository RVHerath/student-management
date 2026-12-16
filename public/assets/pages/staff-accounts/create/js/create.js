document.querySelectorAll('input[name="role"]').forEach(function (roleInput) {
    roleInput.addEventListener('change', function () {
        const departmentField = document.querySelector('.department-field');
        if (!departmentField) return;

        const selected = document.querySelector('input[name="role"]:checked');
        const isHod = selected && selected.value === 'hod';
        departmentField.hidden = !isHod;
        document.getElementById('department_id').required = isHod;
    });
});
