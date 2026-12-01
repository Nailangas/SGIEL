(() => {
    'use strict';
    const dni = document.getElementById('kioskDni');
    const codeDni = document.getElementById('kioskCodeDni');
    const codeOtp = document.getElementById('kioskCodeOtp');
    const requestView = document.getElementById('kioskRequestView');
    const validateView = document.getElementById('kioskValidateView');
    const showValidateBtn = document.getElementById('kioskShowValidateBtn');
    const showRequestBtn = document.getElementById('kioskShowRequestBtn');
    const dialog = document.getElementById('kioskConfirmation');
    const status = document.getElementById('kioskStatus');
    const keypad = document.getElementById('kioskKeypad');
    const errorAlert = document.querySelector('.kiosk-error');

    let active = (validateView && !validateView.hidden) ? (codeOtp || codeDni) : dni;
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
        const shift = minutes >= 450 && minutes < 750 ? 'Turno Mañana (07:30 a 12:30 hs)'
            : minutes >= 810 && minutes < 1080 ? 'Turno Tarde (13:30 a 18:00 hs)'
            : 'Fuera de turno habitual';
        if (shiftEl) {
            shiftEl.textContent = `${shift} · hora local`;
        }
    };

    const reset = () => {
        clearTimeout(resetTimer);
        clearInterval(countdownTimer);
        if (dni) dni.value = '';
        if (codeDni) codeDni.value = '';
        if (codeOtp) codeOtp.value = '';
        if (dialog) {
            if (typeof dialog.close === 'function') dialog.close();
            else dialog.removeAttribute('open');
            dialog.hidden = true;
            dialog.replaceChildren();
        }
        submitting = false;
        document.querySelectorAll('.kiosk-controls [type="submit"]').forEach(b => { b.disabled = false; });
        if (status) status.textContent = '';
        if (dni) {
            active = dni;
            dni.focus();
        }
    };

    [dni, codeDni, codeOtp].forEach(input => {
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
                if (targetInput) {
                    active = targetInput;
                    targetInput.focus();
                }
            }
        });
    });

    if (keypad) {
        keypad.hidden = false;
        keypad.addEventListener('click', event => {
            const button = event.target.closest('button[data-key]');
            if (!button || submitting || (dialog && dialog.open) || !active) return;
            const key = button.dataset.key;
            active.focus();
            const start = active.selectionStart ?? active.value.length;
            const end = active.selectionEnd ?? start;
            if (key === 'limpiar') {
                active.value = '';
                if (errorAlert) errorAlert.style.display = 'none';
            } else {
                const from = key === 'borrar' && start === end ? Math.max(0, start - 1) : start;
                const replacement = key === 'borrar' ? '' : key;
                if (active.maxLength > 0 && active.value.length - (end - from) + replacement.length > active.maxLength) return;
                active.setRangeText(replacement, from, end, 'end');
            }
            active.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }

    // Escáner QR con cámara de la terminal (Variante 2) usando BarcodeDetector nativo
    let qrStream = null;
    let qrScanTimer = null;
    const qrCameraBtn = document.getElementById('kioskQrCameraBtn');
    const qrCameraWrap = document.getElementById('kioskQrCameraWrap');
    const qrVideo = document.getElementById('kioskQrVideo');
    const qrCameraStatus = document.getElementById('kioskQrCameraStatus');
    const qrInput = document.getElementById('kioskQrInput');
    const qrForm = document.getElementById('kioskQrForm');

    const stopQrCamera = () => {
        if (qrScanTimer) { clearInterval(qrScanTimer); qrScanTimer = null; }
        if (qrStream) {
            qrStream.getTracks().forEach(t => t.stop());
            qrStream = null;
        }
        if (qrVideo) qrVideo.srcObject = null;
        if (qrCameraWrap) qrCameraWrap.hidden = true;
        if (qrCameraBtn) qrCameraBtn.innerHTML = '<i class="fa-solid fa-camera" aria-hidden="true"></i> Cámara';
    };

    if (qrCameraBtn && qrCameraWrap && qrVideo && qrInput && qrForm) {
        qrCameraBtn.addEventListener('click', async () => {
            if (qrStream) {
                stopQrCamera();
                return;
            }
            if (!('BarcodeDetector' in window) || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                qrCameraWrap.hidden = false;
                if (qrCameraStatus) qrCameraStatus.textContent = 'Este navegador no soporta cámara QR; usá el lector USB o ingresá el PIN temporal.';
                return;
            }
            try {
                qrStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                qrVideo.srcObject = qrStream;
                await qrVideo.play();
                qrCameraWrap.hidden = false;
                qrCameraBtn.innerHTML = '<i class="fa-solid fa-stop" aria-hidden="true"></i> Detener';
                if (qrCameraStatus) qrCameraStatus.textContent = 'Apuntá el QR temporal frente a la cámara…';
                const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                qrScanTimer = setInterval(async () => {
                    if (!qrStream || qrVideo.readyState < 2) return;
                    try {
                        const codes = await detector.detect(qrVideo);
                        if (codes && codes.length > 0 && codes[0].rawValue) {
                            qrInput.value = codes[0].rawValue.trim();
                            stopQrCamera();
                            if (typeof qrForm.requestSubmit === 'function') qrForm.requestSubmit();
                            else qrForm.submit();
                        }
                    } catch (_) {
                        // Ignorar cuadro sin detección
                    }
                }, 350);
            } catch (_) {
                stopQrCamera();
                qrCameraWrap.hidden = false;
                if (qrCameraStatus) qrCameraStatus.textContent = 'No se pudo acceder a la cámara. Usá el lector USB o ingresá el PIN temporal.';
            }
        });
    }

    if (showValidateBtn && requestView && validateView) {
        showValidateBtn.addEventListener('click', () => {
            if (dni && codeDni && dni.value.trim() !== '' && codeDni.value.trim() === '') {
                codeDni.value = dni.value.trim();
            }
            requestView.hidden = true;
            validateView.hidden = false;
            active = (codeDni && codeDni.value.trim() === '') ? codeDni : (codeOtp || codeDni);
            if (active) active.focus();
        });
    }

    if (showRequestBtn && requestView && validateView) {
        showRequestBtn.addEventListener('click', () => {
            stopQrCamera();
            if (codeDni && dni && codeDni.value.trim() !== '') {
                dni.value = codeDni.value.trim();
            }
            validateView.hidden = true;
            requestView.hidden = false;
            active = dni;
            if (dni) dni.focus();
        });
    }

    ['kioskRequestForm', 'kioskCodeForm', 'kioskQrForm'].forEach(formId => {
        const f = document.getElementById(formId);
        if (!f) return;
        f.addEventListener('submit', event => {
            if (submitting || (dialog && dialog.open)) { event.preventDefault(); return; }
            submitting = true;
            document.querySelectorAll('.kiosk-controls [type="submit"]').forEach(b => { b.disabled = true; });
            if (status) status.textContent = 'Procesando…';
        });
    });

    // Temporizador de verificación por correo y limpieza automática de terminal compartida al vencer
    const verifyTimerEl = document.getElementById('kioskVerifyTimer');
    if (verifyTimerEl) {
        let verifySec = parseInt(verifyTimerEl.getAttribute('data-seconds') || '0', 10);
        const returnUrl = verifyTimerEl.getAttribute('data-cancel-url') || '';
        const verifyId = setInterval(() => {
            if (verifySec <= 0) {
                clearInterval(verifyId);
                verifyTimerEl.textContent = '00:00 (Expirado)';
                if (returnUrl) {
                    setTimeout(() => { window.location.assign(returnUrl); }, 1200);
                }
                return;
            }
            verifySec -= 1;
            const m = String(Math.floor(verifySec / 60)).padStart(2, '0');
            const s = String(verifySec % 60).padStart(2, '0');
            verifyTimerEl.textContent = `${m}:${s}`;
        }, 1000);
    }

    const resendBtn = document.getElementById('kioskResendBtn');
    const resendLabel = document.getElementById('kioskResendLabel');
    if (resendBtn && resendLabel) {
        let cooldown = parseInt(resendBtn.getAttribute('data-cooldown') || '0', 10);
        const updateResendState = () => {
            if (cooldown > 0) {
                resendBtn.disabled = true;
                resendLabel.textContent = `Reenviar (${cooldown}s)`;
            } else {
                resendBtn.disabled = false;
                resendLabel.textContent = 'Reenviar';
            }
        };
        updateResendState();
        if (cooldown > 0) {
            const resendId = setInterval(() => {
                cooldown = Math.max(0, cooldown - 1);
                updateResendState();
                if (cooldown <= 0) clearInterval(resendId);
            }, 1000);
        }
    }

    if (dialog) {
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
        stopQrCamera();
        if (dni) dni.value = '';
        if (codeDni) codeDni.value = '';
        if (codeOtp) codeOtp.value = '';
    });

    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        reset(); updateClock(); clockTimer = setInterval(updateClock, 1000);
    });
})();
