document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.login-box input[type="password"]').forEach((input) => {
        input.setAttribute('data-toggle-password', '');
    });

    const passwordInputs = document.querySelectorAll('input[data-toggle-password]');
    const forms = new Set();

    passwordInputs.forEach((input) => {
        let group = input.closest('.input-group');

        if (!group) {
            group = document.createElement('div');
            group.className = 'input-group';
            input.parentNode.insertBefore(group, input);
            group.appendChild(input);
        }

        let append = group.querySelector('.input-group-append');

        if (!append) {
            append = document.createElement('div');
            append.className = 'input-group-append';

            const lock = document.createElement('span');
            lock.className = 'input-group-text';
            lock.innerHTML = '<i class="fas fa-lock" aria-hidden="true"></i>';
            append.appendChild(lock);
            group.appendChild(append);
        }

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'input-group-text password-toggle-button';
        const initiallyHidden = input.type === 'password';
        const initialLabel = initiallyHidden ? 'Mostrar contraseña' : 'Ocultar contraseña';
        button.setAttribute('aria-label', initialLabel);
        button.title = initialLabel;
        button.innerHTML = `<i class="fas ${initiallyHidden ? 'fa-eye' : 'fa-eye-slash'}" aria-hidden="true"></i>`;

        button.addEventListener('click', () => {
            const showing = input.type === 'password';

            input.type = showing ? 'text' : 'password';
            button.setAttribute('aria-label', showing ? 'Ocultar contraseña' : 'Mostrar contraseña');
            button.title = showing ? 'Ocultar contraseña' : 'Mostrar contraseña';
            button.innerHTML = `<i class="fas ${showing ? 'fa-eye-slash' : 'fa-eye'}" aria-hidden="true"></i>`;
        });

        append.appendChild(button);

        if (input.form) {
            forms.add(input.form);
        }
    });

    forms.forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('input[data-toggle-password]').forEach((input) => {
                input.type = 'password';
                const button = input.closest('.input-group')?.querySelector('.password-toggle-button');

                if (button) {
                    button.setAttribute('aria-label', 'Mostrar contraseña');
                    button.title = 'Mostrar contraseña';
                    button.innerHTML = '<i class="fas fa-eye" aria-hidden="true"></i>';
                }
            });
        });
    });
});
