<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Restablecer contraseña — SGIEL</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='30' fill='%23eaf2eb' stroke='%231E4D2B' stroke-width='3'/%3E%3Cpath d='M32 50V26' stroke='%231E4D2B' stroke-width='4.5' stroke-linecap='round'/%3E%3Cpath d='M32 33C20 33 14 24 14 15c10 0 18 7 18 18z' fill='%231E4D2B'/%3E%3Cpath d='M32 27c12 0 18-9 18-18-10 0-18 7-18 18z' fill='%232E7D32'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script>
</head>
<body class="operational-shell login-shell">
<?php require __DIR__ . '/../layout/particles.php'; ?>
<main class="login-card login-card--wide">
<div class="login-brand-bar">
    <div style="display: inline-flex; align-items: center; gap: 0.55rem; min-width: 0;">
        <div style="width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #1E4D2B, #4A235A); display: flex; align-items: center; justify-content: center; border: 2px solid #a7f3d0; box-shadow: 0 2px 4px rgba(0,0,0,0.12); flex-shrink: 0;">
            <i class="fa-solid fa-seedling" style="color: #6ee7b7; font-size: 1rem;"></i>
        </div>
        <div style="min-width: 0;">
            <div style="font-weight: 900; font-size: 0.92rem; color: var(--primary); letter-spacing: 0.02em; line-height: 1.15;">S.G.I.E.L.</div>
            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 600; line-height: 1.2;">Fundación "Esperanza de Luz"</div>
        </div>
    </div>
    <button type="button" id="theme-toggle-btn" class="btn-theme-toggle no-print" onclick="toggleTheme()"><i id="theme-icon" class="fa-solid fa-moon" aria-hidden="true"></i> <span id="theme-label">Modo Oscuro</span></button>
</div>
<h1 class="login-title">
    <i class="fa-solid fa-key mr-1" style="color: var(--primary);"></i>
    <span>Restablecer contraseña</span>
    <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--down">
        <button type="button" class="sgiel-tooltip-trigger-btn" aria-label="Ayuda sobre restablecimiento con código">
            <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" aria-hidden="true"></i>
        </button>
        <span class="sgiel-tooltip-content" role="tooltip">Ingresá el código de 6 dígitos recibido por correo (conservando ceros iniciales) y definí una nueva contraseña de 8 a 72 caracteres.</span>
    </span>
</h1>

<?php if ($notice !== ''): ?><p role="status" aria-live="polite" class="reset-notice"><?= escape($notice) ?></p><?php endif; ?>
<?php if ($localNotice ?? false): ?>
<div class="reset-local-note">
    <p role="note">Solo entorno local: si corresponde un envío, consulte Mailpit/MailCatcher; si SMTP no está disponible, lea el código OTP en los archivos privados de storage/mail_outbox/ desde el explorador local, no desde el navegador. Este aviso no confirma una cuenta ni una entrega.</p>
</div>
<?php endif; ?>
<?php if ($error !== ''): ?><p role="alert" class="alert alert-danger"><?= escape($error) ?></p><?php endif; ?>

<form method="post" action="<?= escape(BASE_PATH) ?>/restablecer-contrasena">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">

<!-- Paso 1: Identidad -->
<div class="reset-step">
    <div class="reset-step__header">
        <span class="reset-step__title">
            <i class="fa-solid fa-user-check mr-1" aria-hidden="true"></i> Paso 1: Datos de la Cuenta
        </span>
    </div>
    <div>
        <label for="dni" class="reset-label">DNI</label>
        <input id="dni" name="dni" value="<?= escape($identity['dni']) ?>" required inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="DNI de exactamente 8 dígitos, incluidos ceros iniciales" autocomplete="off" placeholder="Ej: 38452910" class="reset-input">
    </div>
</div>

<!-- Paso 2: Código OTP -->
<div class="reset-step">
    <div class="reset-step__header reset-step__header--split">
        <span class="reset-step__title reset-step__title--accent">
            <i class="fa-solid fa-shield-halved mr-1" aria-hidden="true"></i> Paso 2: Código de 6 dígitos
        </span>
        <button type="button" id="btn-paste-otp" class="reset-paste-btn" onclick="if (navigator.clipboard && navigator.clipboard.readText) { navigator.clipboard.readText().then(function(t) { if (t) { document.getElementById('code').value = t.trim(); if (window.showToast) window.showToast('Código pegado', 'success', 2000); } }).catch(function(){}); }">
            <i class="fa-solid fa-paste" aria-hidden="true"></i>
            <span>Pegar código</span>
        </button>
    </div>
    <label for="code" class="sr-only" style="display: none;">Código de verificación</label>
    <input id="code" name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" autocomplete="one-time-code" placeholder="Ej: 482910" class="reset-input reset-input--otp">
</div>

<!-- Paso 3: Nueva Contraseña -->
<div class="reset-step reset-step--last">
    <div class="reset-step__header">
        <span class="reset-step__title">
            <i class="fa-solid fa-lock mr-1" aria-hidden="true"></i> Paso 3: Nueva Contraseña Segura
        </span>
    </div>
    <label for="password" class="reset-label">Nueva contraseña</label>
    <div class="login-password-wrap login-password-wrap--with-hint">
        <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password" aria-describedby="reset-password-hint" placeholder="Nueva contraseña segura" class="reset-input reset-input--password">
        <button type="button" class="sgiel-eye-toggle" onclick="togglePasswordVisibility('password', this)" aria-label="Mostrar u ocultar contraseña" title="Mostrar u ocultar contraseña">
            <i class="fa-solid fa-eye" aria-hidden="true"></i>
        </button>
    </div>
    <p id="reset-password-hint" class="login-field-hint login-field-hint--spaced">Mínimo 8 caracteres (hasta 72).</p>

    <label for="confirmation" class="reset-label">Confirmar nueva contraseña</label>
    <div class="login-password-wrap login-password-wrap--compact">
        <input id="confirmation" name="confirmation" type="password" required autocomplete="new-password" placeholder="Repita la nueva contraseña" class="reset-input reset-input--password">
        <button type="button" class="sgiel-eye-toggle" onclick="togglePasswordVisibility('confirmation', this)" aria-label="Mostrar u ocultar contraseña" title="Mostrar u ocultar contraseña">
            <i class="fa-solid fa-eye" aria-hidden="true"></i>
        </button>
    </div>
</div>

<button type="submit" class="btn btn-accent login-submit"><i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i> Actualizar Contraseña</button>
</form>

<div class="reset-footer-links">
    <p><a href="<?= escape(BASE_PATH) ?>/recuperar-contrasena" class="reset-footer-link--muted"><i class="fa-solid fa-envelope mr-1" aria-hidden="true"></i> Solicitar Código</a></p>
    <p><a href="<?= escape(BASE_PATH) ?>/login" class="reset-footer-link--accent"><i class="fa-solid fa-arrow-left mr-1" aria-hidden="true"></i> Iniciar sesión</a></p>
</div>

<div class="login-garden-strip" aria-hidden="true">
    <svg class="login-sprout login-sprout--a" viewBox="0 0 36 32" fill="none">
        <path d="M18 30V14" stroke="#1E4D2B" stroke-width="2.2" stroke-linecap="round"/>
        <path d="M18 20C11 20 7 15 7 10c5 0 11 4 11 10z" fill="#1E4D2B"/>
        <path d="M18 16c7 0 11-5 11-10-5 0-11 4-11 10z" fill="#2E7D32"/>
    </svg>
    <span id="daily-botanical-quote" class="login-garden-caption js-daily-botanical-quote">&ldquo;Sembrar en la huerta y acompañar en la sala es lo mismo: dar luz, agua limpia y tiempo para crecer.&rdquo;</span>
    <svg class="login-sprout login-sprout--b" viewBox="0 0 36 32" fill="none">
        <path d="M18 30V15" stroke="#2E7D32" stroke-width="2.2" stroke-linecap="round"/>
        <path d="M18 20c-6 0-10-4-10-9 5 0 10 3.5 10 9z" fill="#2E7D32"/>
        <circle cx="18" cy="10" r="3.2" fill="#4A235A"/>
        <circle cx="18" cy="10" r="1.3" fill="#FDE047"/>
    </svg>
</div>
</main>
</body>
</html>
