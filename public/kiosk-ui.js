(() => {
    'use strict';
    const form = document.getElementById('kioskForm');
    const dni = document.getElementById('kioskDni');
    const pin = document.getElementById('kioskPin');
    const dialog = document.getElementById('kioskConfirmation');
    const status = document.getElementById('kioskStatus');
    const submits = form.querySelectorAll('[type="submit"]');
    const keypad = document.getElementById('kioskKeypad');
    let active = dni;
    let submitting = false;
    let resetTimer;
    let clockTimer;
    let countdownTimer;
    const updateClock = () => {
        const now = new Date();
        document.getElementById('kioskClock').textContent = [now.getHours(), now.getMinutes(), now.getSeconds()]
            .map(value => String(value).padStart(2, '0')).join(':');
        document.getElementById('kioskDate').textContent = now.toLocaleDateString('es-AR', {
            weekday: 'long', day: '2-digit', month: 'long', year: 'numeric'
        });
        const minutes = now.getHours() * 60 + now.getMinutes();
        const shift = minutes >= 450 && minutes < 750 ? 'Turno Mañana activo (07:30 a 12:30 hs)'
            : minutes >= 810 && minutes < 1080 ? 'Turno Tarde activo (13:30 a 18:00 hs)'
            : 'Fuera del horario de los turnos de referencia';
        document.getElementById('kioskShift').textContent = `${shift} · referencia local`;
    };
    const reset = () => {
        clearTimeout(resetTimer);
        clearInterval(countdownTimer);
        dni.value = '';
        pin.value = '';
        if (dialog) {
            if (typeof dialog.close === 'function') dialog.close();
            else dialog.removeAttribute('open');
            dialog.hidden = true;
            dialog.replaceChildren();
        }
        submitting = false;
        submits.forEach(button => { button.disabled = false; });
        status.textContent = '';
        active = dni;
        dni.focus();
    };
    [dni, pin].forEach(input => input.addEventListener('focus', () => { active = input; }));
    document.querySelectorAll('.kiosk-selector').forEach(selector => {
        selector.addEventListener('click', () => {
            if (!submitting && !(dialog && dialog.open)) {
                document.getElementById(selector.dataset.input).focus();
            }
        });
    });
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
        submits.forEach(button => { button.disabled = true; });
        status.textContent = 'Enviando fichaje. Esperá el resultado antes de volver a intentar.';
    });
    if (dialog) {
        // Only the server-rendered success message creates this dialog.
        if (typeof dialog.showModal === 'function') {
            dialog.close();
            dialog.showModal();
        }
        dialog.focus();
        dialog.addEventListener('cancel', event => event.preventDefault());
        document.getElementById('confirmationReset').hidden = false;
        let remaining = 3;
        countdownTimer = setInterval(() => {
            remaining = Math.max(0, remaining - 1);
            document.getElementById('confirmationCountdown').textContent = String(remaining);
        }, 1000);
        resetTimer = setTimeout(reset, 3000);
    }
    updateClock();
    clockTimer = setInterval(updateClock, 1000);
    window.addEventListener('pagehide', () => {
        clearTimeout(resetTimer); clearInterval(clockTimer); clearInterval(countdownTimer);
        dni.value = ''; pin.value = '';
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        reset(); updateClock(); clockTimer = setInterval(updateClock, 1000);
    });
})();
