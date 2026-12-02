<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terminal de Fichaje — SGIEL</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='30' fill='%23eaf2eb' stroke='%231E4D2B' stroke-width='3'/%3E%3Cpath d='M32 50V26' stroke='%231E4D2B' stroke-width='4.5' stroke-linecap='round'/%3E%3Cpath d='M32 33C20 33 14 24 14 15c10 0 18 7 18 18z' fill='%231E4D2B'/%3E%3Cpath d='M32 27c12 0 18-9 18-18-10 0-18 7-18 18z' fill='%232E7D32'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/kiosk-ui.css">
    <style>.kiosk-controls .kiosk-btn-ghost, .kiosk-controls .kiosk-secondary-btn, #theme-toggle-btn { min-height: 44px; }</style>
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <script src="<?= escape(BASE_PATH) ?>/public/kiosk-ui.js" defer></script>
</head>
<body>
<?php require __DIR__ . '/../layout/particles.php'; ?>
<header class="kiosk-brand">
    <div class="kiosk-brand-left">
        <div class="kiosk-brand-badge" aria-hidden="true">
            <i class="fa-solid fa-seedling"></i>
        </div>
        <div>
            <div class="kiosk-brand-name">S.G.I.E.L. — Terminal de Fichaje</div>
            <div class="kiosk-brand-sub">Fundación Esperanza de Luz</div>
        </div>
    </div>
    <button type="button" id="theme-toggle-btn" class="btn-theme-toggle no-print" onclick="toggleTheme()">
        <i id="theme-icon" class="fa-solid fa-moon" aria-hidden="true"></i>
        <span id="theme-label">Modo Oscuro</span>
    </button>
</header>
<main class="kiosk-container">
    <section class="kiosk-guide" aria-labelledby="kioskTitle">
        <p class="kiosk-eyebrow">TERMINAL INGRESO A-4</p>
        <h1 id="kioskTitle">Registro Horario</h1>
        <p class="kiosk-subtitle">Voluntariado · Salas, Cocina y Mantenimiento</p>
        <div class="kiosk-time-panel">
            <p id="kioskDate"><?= date('d/m/Y') ?></p>
            <div class="kiosk-clock" id="kioskClock" aria-label="Hora local"><?= date('H:i:s') ?></div>
            <p id="kioskShift">Referencia horaria local</p>
        </div>
        <div class="kiosk-information">
            <p><strong>Cierre diario:</strong> Entradas sin salida a las 23:59 hs pasan a <strong>Inconclusa</strong>.</p>
            <small>Vigencia QR / PIN temporal: <?= (int)($temporalMinutes ?? 10) ?> min. Ante inconvenientes, consultá con la Directora.</small>
        </div>
    </section>
    <section class="kiosk-controls" aria-label="Identificación para fichar">
        <?php if (!empty($terminalEnabled)): ?>
            <p class="kiosk-notice" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Terminal habilitada correctamente.</p>
        <?php endif; ?>
        <?php if (!empty($notice)): ?>
            <p class="kiosk-notice" role="status"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> <?= escape((string)$notice) ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="kiosk-error" role="alert"><?= escape($error) ?></p>
        <?php endif; ?>

        <?php if (!empty($pendingVerification)): ?>
            <div class="kiosk-verification-panel" role="region" aria-label="Verificación de identidad por correo">
                <div class="kiosk-verification-header">
                    <h2><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Verificación por Correo</h2>
                </div>
                <p class="kiosk-verification-meta">
                    Colaborador: <strong><?= escape((string)$pendingVerification['nombre']) ?></strong><br>
                    Ingresá el código de 6 dígitos o confirmá con <strong>"Sí, soy yo"</strong> en <strong><?= escape((string)$pendingVerification['masked_email']) ?></strong>.
                </p>
                <p class="kiosk-verification-timer">
                    Tiempo restante: <span id="kioskVerifyTimer" data-seconds="<?= (int)$pendingVerification['remaining_seconds'] ?>" data-cancel-url="<?= escape(BASE_PATH) ?>/fichaje"><?= sprintf('%02d:%02d', intdiv((int)$pendingVerification['remaining_seconds'], 60), (int)$pendingVerification['remaining_seconds'] % 60) ?></span>
                    <small>(vence <?= escape((string)$pendingVerification['expires_time']) ?> · intentos: <?= (int)$pendingVerification['attempts_left'] ?>)</small>
                </p>
                <form method="post" action="<?= escape(BASE_PATH) ?>/fichaje/verificar" autocomplete="off" class="kiosk-otp-form">
                    <input type="hidden" name="kiosk_csrf" value="<?= escape((string)($_SESSION['kiosk_pending_verification']['csrf'] ?? '')) ?>">
                    <input type="text" name="otp_code" class="kiosk-otp-input" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="000000" aria-label="Código de 6 dígitos" required autofocus>
                    <button type="submit" class="kiosk-submit" style="width:auto;padding:0 1.25rem;min-height:46px;">Confirmar y Fichar</button>
                </form>
                <div class="kiosk-verification-footer">
                    <form method="post" action="<?= escape(BASE_PATH) ?>/fichaje/reenviar-verificacion">
                        <input type="hidden" name="kiosk_csrf" value="<?= escape((string)($_SESSION['kiosk_pending_verification']['csrf'] ?? '')) ?>">
                        <button type="submit" id="kioskResendBtn" class="kiosk-btn-ghost" data-cooldown="<?= (int)($pendingVerification['resend_cooldown'] ?? 0) ?>">
                            <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                            <span id="kioskResendLabel">Reenviar</span>
                        </button>
                    </form>
                    <form method="post" action="<?= escape(BASE_PATH) ?>/fichaje/cancelar-verificacion">
                        <button type="submit" class="kiosk-btn-ghost">
                            <i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i> Liberar terminal
                        </button>
                    </form>
                </div>
            </div>
        <?php else:
            $isValidateView = (($activeTab ?? 'pin') === 'codigo');
            $prefillCodeDni = (string)($codeDni ?? '');
        ?>
            <!-- Paso 1: Solicitar QR + PIN temporal con DNI + teclado táctil -->
            <div id="kioskRequestView"<?= $isValidateView ? ' hidden' : '' ?>>
                <form id="kioskRequestForm" method="post" action="<?= escape(BASE_PATH) ?>/fichaje/solicitar-codigo" autocomplete="off">
                    <div class="kiosk-selector kiosk-selector--single" data-input="kioskDni">
                        <label for="kioskDni">NÚMERO DE DNI (8 DÍGITOS)</label>
                        <input id="kioskDni" type="text" name="dni" value="<?= escape($prefillCodeDni) ?>" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="Ingresá tu DNI" required<?= $isValidateView ? '' : ' autofocus' ?>>
                    </div>
                    <div class="kiosk-actions kiosk-actions--single" style="margin-top:0.75rem;">
                        <button type="submit" class="kiosk-submit">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> ENVIAR QR Y PIN TEMPORAL
                        </button>
                    </div>
                </form>
                <div class="kiosk-mode-switch">
                    <button type="button" id="kioskShowValidateBtn" class="kiosk-btn-ghost">
                        <i class="fa-solid fa-qrcode" aria-hidden="true"></i> Ya tengo QR o PIN temporal
                    </button>
                </div>
            </div>

            <!-- Paso 2: Validar QR temporal (cámara/lector) o ingresar PIN temporal -->
            <div id="kioskValidateView"<?= $isValidateView ? '' : ' hidden' ?>>
                <div class="kiosk-validate-topbar">
                    <span class="kiosk-validate-title"><i class="fa-solid fa-qrcode" aria-hidden="true"></i> Validar QR o PIN temporal</span>
                    <button type="button" id="kioskShowRequestBtn" class="kiosk-btn-ghost">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Solicitar nuevo
                    </button>
                </div>

                <form id="kioskQrForm" method="post" action="<?= escape(BASE_PATH) ?>/fichaje/fichar-qr" autocomplete="off" class="kiosk-inline-row" style="margin-bottom:0.75rem;">
                    <input id="kioskQrInput" type="text" name="qr_payload" placeholder="Escanear QR (lector USB o cámara)" aria-label="Código QR temporal" required>
                    <button type="submit" class="kiosk-secondary-btn">Validar QR</button>
                    <button type="button" id="kioskQrCameraBtn" class="kiosk-btn-ghost" title="Escanear con cámara">
                        <i class="fa-solid fa-camera" aria-hidden="true"></i> Cámara
                    </button>
                </form>
                <div id="kioskQrCameraWrap" class="kiosk-qr-camera-wrap" hidden>
                    <video id="kioskQrVideo" class="kiosk-qr-video" playsinline muted></video>
                    <p id="kioskQrCameraStatus" class="kiosk-qr-status">Apuntá el QR temporal frente a la cámara…</p>
                </div>

                <form id="kioskCodeForm" method="post" action="<?= escape(BASE_PATH) ?>/fichaje/fichar-con-codigo" autocomplete="off">
                    <div class="kiosk-selectors" style="margin-bottom:0.65rem;">
                        <div class="kiosk-selector" data-input="kioskCodeDni">
                            <label for="kioskCodeDni">DNI (8 DÍGITOS)</label>
                            <input id="kioskCodeDni" type="text" name="dni" value="<?= escape($prefillCodeDni) ?>" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" placeholder="DNI" required>
                        </div>
                        <div class="kiosk-selector" data-input="kioskCodeOtp">
                            <label for="kioskCodeOtp">PIN TEMPORAL (6 DÍGITOS)</label>
                            <input id="kioskCodeOtp" type="text" name="otp_code" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="000000" required<?= $isValidateView ? ' autofocus' : '' ?>>
                        </div>
                    </div>
                    <button type="submit" class="kiosk-submit">
                        <i class="fa-solid fa-check-double" aria-hidden="true"></i> FICHAR CON PIN TEMPORAL
                    </button>
                </form>
            </div>

            <!-- Teclado numérico táctil único compartido para DNI y PIN temporal -->
            <fieldset id="kioskKeypad" hidden>
                <legend>Teclado táctil</legend>
                <div class="kiosk-keys">
                    <?php foreach (['1','2','3','4','5','6','7','8','9','limpiar','0','borrar'] as $key): ?>
                        <button type="button" data-key="<?= escape($key) ?>"<?= $key === 'borrar' ? ' aria-label="Borrar último dígito"' : '' ?>><?= $key === 'limpiar' ? 'Limpiar' : ($key === 'borrar' ? '⌫' : escape($key)) ?></button>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <p id="kioskStatus" role="status" aria-live="polite"></p>
            <noscript><style>#kioskRequestView[hidden], #kioskValidateView[hidden] { display: block; }</style><p>Completá tu DNI para solicitar o validar tu QR / PIN temporal.</p></noscript>
        <?php endif; ?>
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
