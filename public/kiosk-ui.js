(() => {
    'use strict';
    const form = document.getElementById('kioskForm');
    const dni = document.getElementById('kioskDni');
    const pin = document.getElementById('kioskPin');
    if (!form || !dni || !pin) return;
    const dialog = document.getElementById('kioskConfirmation');
    const status = document.getElementById('kioskStatus');
    const submits = form.querySelectorAll('[type="submit"]');
    const keypad = document.getElementById('kioskKeypad');
    const errorAlert = document.querySelector('.kiosk-error');
    let active = dni;
    let submitting = false;
    let resetTimer;
    let clockTimer;
    let countdownTimer;

    const updateClock = () => {
        const now = new Date();
        const clockEl = document.getElementById('kioskClock');
        const dateEl = document.getElementById('kioskDate');
        const shiftEl = document.getElementById('kioskShift');
        if (clockEl) {
            clockEl.textContent = [now.getHours(), now.getMinutes(), now.getSeconds()]
                .map(value => String(value).padStart(2, '0')).join(':');
        }
        if (dateEl) {
            dateEl.textContent = now.toLocaleDateString('es-AR', {
                weekday: 'long', day: '2-digit', month: 'long', year: 'numeric'
            });
        }
        const minutes = now.getHours() * 60 + now.getMinutes();
        const shift = minutes >= 450 && minutes < 750 ? 'Turno Mañana activo (07:30 a 12:30 hs)'
            : minutes >= 810 && minutes < 1080 ? 'Turno Tarde activo (13:30 a 18:00 hs)'
            : 'Fuera del horario de los turnos de referencia';
        if (shiftEl) {
            shiftEl.textContent = `${shift} · referencia local`;
        }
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
        if (status) status.textContent = '';
        active = dni;
        dni.focus();
    };

    // Si la página cargó con error de credenciales, limpiar inputs y enfocar DNI para reintento inmediato
    if (errorAlert) {
        dni.value = '';
        pin.value = '';
        active = dni;
        dni.focus();
    }

    [dni, pin].forEach(input => {
        if (!input) return;
        input.addEventListener('focus', () => { active = input; });
        input.addEventListener('input', () => {
            if (errorAlert && errorAlert.style.opacity !== '0.5') {
                errorAlert.style.transition = 'opacity 0.3s ease';
                errorAlert.style.opacity = '0.7';
            }
        });
    });

    document.querySelectorAll('.kiosk-selector').forEach(selector => {
        selector.addEventListener('click', () => {
            if (!submitting && !(dialog && dialog.open)) {
                const targetInput = document.getElementById(selector.dataset.input);
                if (targetInput) targetInput.focus();
            }
        });
    });

    if (keypad) {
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
                if (errorAlert) { errorAlert.style.display = 'none'; }
            } else {
                const from = key === 'borrar' && start === end ? Math.max(0, start - 1) : start;
                const replacement = key === 'borrar' ? '' : key;
                if (active.value.length - (end - from) + replacement.length > active.maxLength) return;
                active.setRangeText(replacement, from, end, 'end');
            }
            active.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }

    form.addEventListener('submit', event => {
        if (submitting || (dialog && dialog.open)) { event.preventDefault(); return; }
        // Native validation has already succeeded; do not disable credential fields or replace POST.
        submitting = true;
        submits.forEach(button => { button.disabled = true; });
        if (status) status.textContent = 'Enviando fichaje. Esperá el resultado antes de volver a intentar.';
    });

    if (dialog) {
        // Only the server-rendered success message creates this dialog.
        if (typeof dialog.showModal === 'function') {
            dialog.close();
            dialog.showModal();
        }
        dialog.focus();
        dialog.addEventListener('cancel', event => event.preventDefault());
        const confirmReset = document.getElementById('confirmationReset');
        if (confirmReset) confirmReset.hidden = false;
        let remaining = 3;
        countdownTimer = setInterval(() => {
            remaining = Math.max(0, remaining - 1);
            const countEl = document.getElementById('confirmationCountdown');
            if (countEl) countEl.textContent = String(remaining);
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
