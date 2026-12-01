<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terminal de Fichaje — SGIEL</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='30' fill='%23eaf2eb' stroke='%231E4D2B' stroke-width='3'/%3E%3Cpath d='M32 50V26' stroke='%231E4D2B' stroke-width='4.5' stroke-linecap='round'/%3E%3Cpath d='M32 33C20 33 14 24 14 15c10 0 18 7 18 18z' fill='%231E4D2B'/%3E%3Cpath d='M32 27c12 0 18-9 18-18-10 0-18 7-18 18z' fill='%232E7D32'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/kiosk-ui.css">
    <script src="<?= escape(BASE_PATH) ?>/public/kiosk-ui.js" defer></script>
</head>
<body>
<?php require __DIR__ . '/../layout/particles.php'; ?>
<header class="kiosk-brand">SGIEL <span>Fundación Esperanza de Luz</span></header>
<main class="kiosk-container">
    <section class="kiosk-guide" aria-labelledby="kioskTitle">
        <p class="kiosk-eyebrow">TERMINAL INGRESO A-4</p>
        <h1 id="kioskTitle">Registro Horario del Voluntariado</h1>
        <p class="kiosk-subtitle">Auxiliares de Sala, Cocina y Mantenimiento</p>
        <div class="kiosk-time-panel">
            <p id="kioskDate"><?= date('d/m/Y') ?></p>
            <div class="kiosk-clock" id="kioskClock" aria-label="Hora local"><?= date('H:i:s') ?></div>
            <p id="kioskShift">Turno de referencia: consultá los horarios con la Directora.</p>
            <small>Referencia del reloj local, no una asignación de turno del sistema.</small>
        </div>
        <div class="kiosk-information">
            <p><strong>RN-03:</strong> Entradas sin salida a las 23:59 hs pasan a estado <strong>Inconclusa</strong>.</p>
            <p>Ingresá tu DNI y tu PIN de 4 dígitos. No compartas tu PIN.</p>
            <small>Si no podés fichar o el resultado es desconocido, avisá a la Directora antes de volver a intentar.</small>
        </div>
    </section>
    <section class="kiosk-controls" aria-label="Identificación para fichar">
        <?php if (!empty($terminalEnabled)): ?><p role="status">Terminal habilitada correctamente.</p><?php endif; ?>
        <?php if ($error): ?>
            <p class="kiosk-error" role="alert"><?= escape($error) ?></p>
        <?php endif; ?>
        <?php if (!empty($pendingVerification)): ?>
            <div class="kiosk-verification-panel" role="region" aria-label="Verificación de identidad por correo" style="background:#f8fafc;border:2px solid #4A235A;border-radius:12px;padding:1.25rem;margin-bottom:1rem;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.5rem;">
                    <h2 style="margin:0;font-size:1.1rem;color:#4A235A;">Verificación Anti-Suplantación (Ventana 4 min)</h2>
                    <details style="position:relative;">
                        <summary title="Ver resumen de ayuda" aria-label="Ayuda sobre el código de verificación" style="list-style:none;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:#ede9fe;color:#4A235A;font-weight:800;font-size:0.9rem;border:1px solid #c4b5fd;">?</summary>
                        <div style="margin-top:0.45rem;padding:0.75rem;background:#ffffff;border:1px solid #cbd5e1;border-radius:8px;font-size:0.82rem;color:#334155;line-height:1.45;">
                            <strong>Resumen de ayuda:</strong> Revisá tu bandeja de entrada (o spam). Tenés 4 minutos y hasta 5 intentos para ingresar el código de 6 dígitos. Si vence el tiempo, cancelá o volvé a ingresar DNI y PIN.
                        </div>
                    </details>
                </div>
                <p style="margin:0 0 0.6rem;font-size:0.9rem;">
                    Colaborador: <strong><?= escape((string)$pendingVerification['nombre']) ?></strong><br>
                    Enviamos un código de 6 dígitos a <strong><?= escape((string)$pendingVerification['masked_email']) ?></strong>.
                </p>
                <p style="margin:0 0 0.8rem;font-size:0.9rem;color:#1E4D2B;font-weight:700;">
                    Tiempo restante: <span id="kioskVerifyTimer" data-seconds="<?= (int)$pendingVerification['remaining_seconds'] ?>"><?= sprintf('%02d:%02d', intdiv((int)$pendingVerification['remaining_seconds'], 60), (int)$pendingVerification['remaining_seconds'] % 60) ?></span>
                    <small style="font-weight:400;color:#475569;">(vence a las <?= escape((string)$pendingVerification['expires_time']) ?> · intentos restantes: <?= (int)$pendingVerification['attempts_left'] ?>)</small>
                </p>
                <?php if (!empty($pendingVerification['open_session'])): ?>
                    <p style="margin:0 0 0.8rem;font-size:0.85rem;color:#4A235A;">Al confirmar el código, se registrará el fichaje y accederás directamente a tu panel de Auxiliar de Sala.</p>
                <?php endif; ?>
                <form method="post" action="<?= escape(BASE_PATH) ?>/fichaje/verificar" autocomplete="off" style="display:flex;gap:0.6rem;flex-wrap:wrap;align-items:center;">
                    <input type="hidden" name="kiosk_csrf" value="<?= escape((string)($_SESSION['kiosk_pending_verification']['csrf'] ?? '')) ?>">
                    <input type="text" name="otp_code" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="Código de 6 dígitos" required autofocus style="padding:0.6rem 0.8rem;border:1.5px solid #4A235A;border-radius:8px;font-size:1.1rem;letter-spacing:0.2em;width:12rem;">
                    <button type="submit" class="kiosk-submit" style="margin:0;">Confirmar y Fichar</button>
                </form>
                <form method="post" action="<?= escape(BASE_PATH) ?>/fichaje/cancelar-verificacion" style="margin-top:0.6rem;">
                    <button type="submit" style="background:transparent;border:none;color:#64748B;text-decoration:underline;cursor:pointer;padding:0;">Cancelar verificación</button>
                </form>
                <script>
                (function(){
                    var el = document.getElementById('kioskVerifyTimer');
                    if (!el) return;
                    var sec = parseInt(el.getAttribute('data-seconds') || '0', 10);
                    var id = setInterval(function(){
                        if (sec <= 0) { clearInterval(id); el.textContent = '00:00 (Expirado)'; return; }
                        sec--;
                        var m = String(Math.floor(sec / 60)).padStart(2, '0');
                        var s = String(sec % 60).padStart(2, '0');
                        el.textContent = m + ':' + s;
                    }, 1000);
                })();
                </script>
            </div>
        <?php endif; ?>
        <form id="kioskForm" method="post" action="<?= escape(BASE_PATH) ?>/fichaje" autocomplete="off">
            <div class="kiosk-selectors">
                <div class="kiosk-selector" data-input="kioskDni">
                    <label for="kioskDni">1. NÚMERO DE DNI</label>
                    <input id="kioskDni" type="text" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="Ingresá tu DNI" required autofocus>
                </div>
                <div class="kiosk-selector" data-input="kioskPin">
                    <label for="kioskPin">2. PIN SECRETO (4 DÍGITOS)</label>
                    <input id="kioskPin" type="password" name="pin" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" title="El PIN debe contener exactamente 4 dígitos." placeholder="••••" required>
                </div>
            </div>
            <fieldset id="kioskKeypad" hidden>
                <legend>Teclado numérico · seleccioná DNI o PIN</legend>
                <div class="kiosk-keys">
                    <?php foreach (['1','2','3','4','5','6','7','8','9','limpiar','0','borrar'] as $key): ?>
                        <button type="button" data-key="<?= escape($key) ?>"<?= $key === 'borrar' ? ' aria-label="Borrar último dígito o selección"' : '' ?>><?= $key === 'limpiar' ? 'Limpiar' : ($key === 'borrar' ? '⌫' : escape($key)) ?></button>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <p id="kioskToggleHelp" class="kiosk-toggle-help">Ambos botones envían el mismo fichaje automático: el sistema determina si corresponde entrada o salida según tu jornada actual. El botón elegido no fuerza la acción.</p>
            <div class="kiosk-verify-options" style="margin:0.75rem 0;display:flex;flex-direction:column;gap:0.45rem;font-size:0.85rem;color:#334155;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:0.75rem;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                    <strong style="color:#4A235A;font-size:0.85rem;">Opciones de verificación e ingreso</strong>
                    <details style="display:inline-block;">
                        <summary title="Ver resumen de ayuda" aria-label="Ver resumen de ayuda sobre verificación e ingreso" style="list-style:none;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#ede9fe;color:#4A235A;font-weight:800;font-size:0.85rem;border:1px solid #c4b5fd;">?</summary>
                        <div style="margin-top:0.45rem;padding:0.7rem 0.85rem;background:#ffffff;border:1px solid #cbd5e1;border-radius:8px;font-size:0.8rem;color:#334155;line-height:1.45;">
                            <strong>¿Cómo funciona?</strong>
                            <ul style="margin:0.35rem 0 0;padding-left:1.1rem;">
                                <li><strong>Anti-suplantación (4 min):</strong> envía un código de 6 dígitos a tu correo para confirmar que sos vos quien ficha.</li>
                                <li><strong>Acceso Auxiliar:</strong> si sos Auxiliar de Sala activo, al confirmar el código ingresás directo a tu panel sin volver a iniciar sesión (Dirección nunca abre sesión desde kiosco).</li>
                            </ul>
                        </div>
                    </details>
                </div>
                <label style="display:flex;align-items:center;gap:0.45rem;cursor:pointer;">
                    <input type="checkbox" id="kioskVerifyEmail" name="verify_email"> Verificar identidad por correo (ventana de 4 minutos anti-suplantación)
                </label>
                <label style="display:flex;align-items:center;gap:0.45rem;cursor:pointer;">
                    <input type="checkbox" id="kioskOpenAuxSession" name="open_aux_session"> Ingresar a mi cuenta de Auxiliar de Sala al confirmar
                </label>
                <div style="margin-top:0.25rem;">
                    <button type="button" id="kioskVerifyAndLoginBtn" style="padding:0.5rem 0.9rem;border-radius:8px;border:1.5px solid #4A235A;background:#f5eef8;color:#4A235A;font-weight:700;font-size:0.84rem;cursor:pointer;">
                        Fichar con código por correo e ingresar (Auxiliar)
                    </button>
                </div>
            </div>
            <script>
            (function(){
                var btn = document.getElementById('kioskVerifyAndLoginBtn');
                var form = document.getElementById('kioskForm');
                if (!btn || !form) return;
                btn.addEventListener('click', function(){
                    var ve = document.getElementById('kioskVerifyEmail');
                    var oa = document.getElementById('kioskOpenAuxSession');
                    if (ve) ve.checked = true;
                    if (oa) oa.checked = true;
                    if (typeof form.requestSubmit === 'function') form.requestSubmit();
                    else form.submit();
                });
            })();
            </script>
            <div class="kiosk-actions">
                <button type="submit" class="kiosk-submit" aria-describedby="kioskToggleHelp">FICHAR ENTRADA (CU-13)</button>
                <button type="submit" class="kiosk-submit kiosk-submit-exit" aria-describedby="kioskToggleHelp">FICHAR SALIDA (CU-14)</button>
            </div>
            <noscript><p>Usá el teclado para completar DNI y PIN y luego enviá el formulario. El reloj no se actualiza sin JavaScript.</p></noscript>
            <p id="kioskStatus" role="status" aria-live="polite"></p>
        </form>
    </section>
</main>
<?php if ($message): ?>
    <dialog id="kioskConfirmation" class="<?= $message['tipo'] === 'SALIDA' ? 'confirmation-exit' : 'confirmation-entry' ?>" aria-labelledby="confirmationTitle" aria-describedby="confirmationMessage confirmationReset" tabindex="-1" open>
        <p class="kiosk-eyebrow">Fichaje confirmado</p>
        <h2 id="confirmationTitle"><?= escape($message['tipo']) ?> REGISTRADA</h2>
        <p id="confirmationMessage"><?= escape($message['mensaje']) ?></p>
        <p id="confirmationReset" hidden>La pantalla se limpia automáticamente en <span id="confirmationCountdown">3</span> segundos.</p>
        <noscript><p>Para continuar, <a href="<?= escape(BASE_PATH) ?>/fichaje">volver al formulario</a>.</p></noscript>
    </dialog>
<?php endif; ?>
</body>
</html>
