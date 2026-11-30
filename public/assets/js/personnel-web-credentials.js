(() => {
    const role = document.getElementById('alta_funcion_operativa');
    const block = document.getElementById('web-credentials');
    const username = document.getElementById('web_username');
    const first = document.getElementById('alta_nombre');
    const last = document.getElementById('alta_apellido');
    if (!role || !block || !username || !first || !last) return;
    let edited = username.value !== '';
    const email = block.querySelector('[name=email], [name="web_credentials[email]"]');
    const password = block.querySelector('[name=password], [name="web_credentials[password]"]');
    const generator = document.getElementById('generate-web-password');
    if (generator && password) {
        generator.disabled = !window.crypto || !window.crypto.getRandomValues;
        generator.addEventListener('click', () => {
            if (!window.crypto || !window.crypto.getRandomValues) return;
            const bytes = new Uint8Array(16);
            window.crypto.getRandomValues(bytes);
            password.value = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
        });
    }
    const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]/g, '');
    const suggest = () => { if (!edited) username.value = [normalize(first.value), normalize(last.value)].filter(Boolean).join('.'); };
    username.addEventListener('input', () => { edited = true; });
    first.addEventListener('input', suggest);
    last.addEventListener('input', suggest);
    const update = () => {
        const eligible = ['Directora', 'Auxiliar de Sala'].includes(role.value);
        block.hidden = !eligible;
        block.disabled = !eligible;
        if (email) email.required = eligible;
        if (password) password.required = eligible && block.dataset.existingAccount !== '1';
    };
    role.addEventListener('change', update);
    update();
})();
