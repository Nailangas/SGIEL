(() => {
    'use strict';
    const form = document.getElementById('kioskForm');
    const dni = document.getElementById('kioskDni');
    const pin = document.getElementById('kioskPin');
    const dialog = document.getElementById('kioskConfirmation');
    const status = document.getElementById('kioskStatus');
    const submit = form.querySelector('[type="submit"]');
    const keypad = document.getElementById('kioskKeypad');
    let active = dni;
    let submitting = false;
    let resetTimer;
    let clockTimer;
    const updateClock = () => {
        const now = new Date();
        document.getElementById('kioskClock').textContent = [now.getHours(), now.getMinutes(), now.getSeconds()]
            .map(value => String(value).padStart(2, '0')).join(':');
    };
    const reset = () => {
        clearTimeout(resetTimer);
        dni.value = '';
        pin.value = '';
        if (dialog) {
            dialog.close();
            dialog.replaceChildren();
        }
        submitting = false;
        submit.disabled = false;
        status.textContent = '';
        active = dni;
        dni.focus();
    };
    [dni, pin].forEach(input => input.addEventListener('focus', () => { active = input; }));
    keypad.hidden = false;
    keypad.addEventListener('click', event => {
        const button = event.target.closest('button[data-key]');
        if (!button || submitting || (dialog && dialog.open)) return;
        const key = button.dataset.key;
        active.focus();
        const start = active.selectionStart ?? active.value.length;
        const end = active.selectionEnd ?? start;
        if (key === 'limpiar') {
            dni.value = ''; pin.value = ''; active = dni; dni.focus();
        } else {
            const from = key === 'borrar' && start === end ? Math.max(0, start - 1) : start;
            const replacement = key === 'borrar' ? '' : key;
            if (active.value.length - (end - from) + replacement.length > active.maxLength) return;
            active.setRangeText(replacement, from, end, 'end');
        }
        active.dispatchEvent(new Event('input', { bubbles: true }));
    });
    form.addEventListener('submit', event => {
        if (submitting || (dialog && dialog.open)) { event.preventDefault(); return; }
        // Native validation has already succeeded; do not disable credential fields or replace POST.
        submitting = true;
        submit.disabled = true;
        status.textContent = 'Enviando fichaje. Esperá el resultado antes de volver a intentar.';
    });
    if (dialog) {
        dialog.close();
        dialog.showModal();
        dialog.focus();
        dialog.addEventListener('cancel', event => event.preventDefault());
        resetTimer = setTimeout(reset, 3000);
    }
    updateClock();
    clockTimer = setInterval(updateClock, 1000);
    window.addEventListener('pagehide', () => {
        clearTimeout(resetTimer); clearInterval(clockTimer);
        dni.value = ''; pin.value = '';
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        reset(); updateClock(); clockTimer = setInterval(updateClock, 1000);
    });
})();
