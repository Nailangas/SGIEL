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
<main class="login-card" style="max-width: 480px;">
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
<h1 class="login-title"><i class="fa-solid fa-key mr-1" style="color: var(--primary);"></i> Restablecer contraseña <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre restablecimiento con OTP"></i><span class="sgiel-tooltip-content">Ingresá el código de 6 dígitos recibido por correo (conservando ceros iniciales) y definí una nueva contraseña de 8 a 72 caracteres.</span></span></h1>

<?php if ($notice !== ''): ?><p role="status" aria-live="polite" style="font-weight: 700; font-size: 1rem; color: var(--text); background: var(--surface-alt); border: 2px solid var(--primary); border-radius: 8px; padding: 1rem; margin: 1rem 0;"><?= escape($notice) ?></p><?php endif; ?>
<?php if ($localNotice ?? false): ?>
<div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 8px; padding: 0.65rem 0.85rem; margin-bottom: 1rem; font-size: 0.82rem; color: var(--text-muted);">
    <p role="note" style="margin: 0;">Solo entorno local: si corresponde un envío, consulte Mailpit/MailCatcher; si SMTP no está disponible, lea el código OTP en los archivos privados de storage/mail_outbox/ desde el explorador local, no desde el navegador. Este aviso no confirma una cuenta ni una entrega.</p>
</div>
<?php endif; ?>
<?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>

<form method="post" action="<?= escape(BASE_PATH) ?>/restablecer-contrasena">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">

<!-- Paso 1: Identidad -->
<div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 0.85rem 1rem; margin-bottom: 1rem;">
    <div style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: var(--primary); margin-bottom: 0.4rem; letter-spacing: 0.04em;">
        <i class="fa-solid fa-user-check mr-1"></i> Paso 1: Datos de la Cuenta
    </div>
    <div style="display: grid; grid-template-columns: 1fr; gap: 0.75rem;">
        <div>
            <label for="dni" style="font-weight: 600; color: var(--text); font-size: 0.82rem; margin-bottom: 0.2rem;">DNI</label>
            <input id="dni" name="dni" value="<?= escape($identity['dni']) ?>" required inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="DNI de exactamente 8 dígitos, incluidos ceros iniciales" autocomplete="off" placeholder="Ej: 38452910" style="width: 100%; padding: 0.5rem 0.65rem; border: 1.5px solid var(--border); border-radius: 8px; font-size: 0.88rem; margin: 0; background: var(--surface); color: var(--text);">
        </div>
    </div>
</div>

<!-- Paso 2: Código OTP -->
<div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 0.85rem 1rem; margin-bottom: 1rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
        <span style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: var(--accent); letter-spacing: 0.04em;">
            <i class="fa-solid fa-shield-halved mr-1"></i> Paso 2: Código de Verificación (6 dígitos)
        </span>
        <button type="button" id="btn-paste-otp" onclick="if (navigator.clipboard && navigator.clipboard.readText) { navigator.clipboard.readText().then(function(t) { if (t) document.getElementById('code').value = t.trim(); }).catch(function(){}); }" style="padding: 0.2rem 0.55rem; font-size: 0.72rem; margin: 0; background: var(--surface); color: var(--accent); border: 1.5px solid var(--border); border-radius: 6px; cursor: pointer; font-weight: 600;">
            <i class="fa-solid fa-paste mr-1"></i> Pegar código
        </button>
    </div>
    <label for="code" style="display: none;">Código de verificación</label>
    <input id="code" name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" autocomplete="one-time-code" placeholder="Ej: 482910" style="width: 100%; padding: 0.65rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 1.1rem; font-family: monospace; letter-spacing: 0.15em; text-align: center; margin: 0; background: var(--surface); color: var(--text);">
</div>

<!-- Paso 3: Nueva Contraseña -->
<div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 0.85rem 1rem; margin-bottom: 1.25rem;">
    <div style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: var(--primary); margin-bottom: 0.4rem; letter-spacing: 0.04em;">
        <i class="fa-solid fa-lock mr-1"></i> Paso 3: Nueva Contraseña Segura
    </div>
    <label for="password" style="font-weight: 600; color: var(--text); font-size: 0.82rem; margin-bottom: 0.2rem;">Nueva contraseña</label>
    <div style="position: relative; margin-bottom: 0.35rem;">
        <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password" placeholder="Nueva contraseña segura" style="width: 100%; padding: 0.6rem 2.4rem 0.6rem 0.75rem; border: 1.5px solid var(--border); border-radius: 8px; font-size: 0.92rem; margin: 0; background: var(--surface); color: var(--text);">
        <button type="button" class="sgiel-eye-toggle" onclick="togglePasswordVisibility('password', this)" aria-label="Mostrar u ocultar contraseña" title="Mostrar u ocultar contraseña" tabindex="-1">
            <i class="fa-solid fa-eye"></i>
        </button>
    </div>
    <small style="display: block; color: var(--text-muted); font-size: 0.8rem; margin-bottom: 0.75rem;">Mínimo 8 caracteres</small>

    <label for="confirmation" style="font-weight: 600; color: var(--text); font-size: 0.82rem; margin-bottom: 0.2rem;">Confirmar nueva contraseña</label>
    <div style="position: relative;">
        <input id="confirmation" name="confirmation" type="password" required autocomplete="new-password" placeholder="Repita la nueva contraseña" style="width: 100%; padding: 0.6rem 2.4rem 0.6rem 0.75rem; border: 1.5px solid var(--border); border-radius: 8px; font-size: 0.92rem; margin: 0; background: var(--surface); color: var(--text);">
        <button type="button" class="sgiel-eye-toggle" onclick="togglePasswordVisibility('confirmation', this)" aria-label="Mostrar u ocultar contraseña" title="Mostrar u ocultar contraseña" tabindex="-1">
            <i class="fa-solid fa-eye"></i>
        </button>
    </div>
</div>

<button type="submit" class="btn btn-accent" style="width: 100%; padding: 0.75rem; font-size: 1rem; font-weight: 700; background-color: var(--accent); color: #ffffff; border: none; border-radius: var(--radius); cursor: pointer; transition: all 0.2s ease; box-shadow: var(--shadow-sm);"><i class="fa-solid fa-circle-check mr-1"></i> Actualizar Contraseña</button>
</form>

<div style="display: flex; justify-content: space-between; margin-top: 1.25rem; font-size: 0.88rem;">
<p style="margin: 0;"><a href="<?= escape(BASE_PATH) ?>/recuperar-contrasena" style="color: var(--text-muted); text-decoration: none;"><i class="fa-solid fa-envelope mr-1"></i> Solicitar Código</a></p>
<p style="margin: 0;"><a href="<?= escape(BASE_PATH) ?>/login" style="color: var(--accent); font-weight: 600; text-decoration: none;"><i class="fa-solid fa-arrow-left mr-1"></i> Iniciar sesión</a></p>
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
