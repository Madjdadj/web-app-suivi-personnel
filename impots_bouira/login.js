document.addEventListener('DOMContentLoaded', function() {
    const employeForm = document.getElementById('employeForm');
    const adminForm = document.getElementById('adminForm');
    const employeError = document.getElementById('employeError');
    const adminError = document.getElementById('adminError');
    const employeLoader = document.getElementById('employeLoader');
    const adminLoader = document.getElementById('adminLoader');
    const employeBtn = document.getElementById('employeBtn');
    const adminBtn = document.getElementById('adminBtn');

    function validateEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }

    function handleFormSubmit(form, errorElement, loader, btn) {
        return function(e) {
            e.preventDefault();
            form.querySelectorAll('input').forEach(input => {
                input.style.border = '';
            });
            errorElement.style.display = 'none';

            let valid = true;
            form.querySelectorAll('input[required]').forEach(input => {
                if (!input.value.trim()) {
                    input.style.border = '1px solid red';
                    valid = false;
                } else if (input.name === 'email_admin' && !validateEmail(input.value.trim())) {
                    input.style.border = '1px solid red';
                    errorElement.textContent = 'Veuillez entrer un email valide';
                    errorElement.style.display = 'block';
                    valid = false;
                }
            });

            if (!valid) return;

            const formData = new FormData(form);

            // ✅ Ajoute manuellement le bouton cliqué dans les données
            if (btn.name) {
                formData.append(btn.name, btn.value || "Connexion");
            }

            loader.style.display = 'block';
            btn.style.display = 'none';

            fetch(form.action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect;
                } else {
                    errorElement.textContent = data.message;
                    errorElement.style.display = 'block';
                }
            })
            .catch(() => {
                errorElement.textContent = 'Erreur de connexion';
                errorElement.style.display = 'block';
            })
            .finally(() => {
                loader.style.display = 'none';
                btn.style.display = 'block';
            });
        };
    }

    employeForm.addEventListener('submit', handleFormSubmit(employeForm, employeError, employeLoader, employeBtn));
    adminForm.addEventListener('submit', handleFormSubmit(adminForm, adminError, adminLoader, adminBtn));

    document.querySelector('input').focus();
});



