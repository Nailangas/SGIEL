<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recuperar contraseña — SGIEL</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='30' fill='%23eaf2eb' stroke='%231E4D2B' stroke-width='3'/%3E%3Cpath d='M32 50V26' stroke='%231E4D2B' stroke-width='4.5' stroke-linecap='round'/%3E%3Cpath d='M32 33C20 33 14 24 14 15c10 0 18 7 18 18z' fill='%231E4D2B'/%3E%3Cpath d='M32 27c12 0 18-9 18-18-10 0-18 7-18 18z' fill='%232E7D32'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script>
</head>
<body class="operational-shell login-shell">
<?php require __DIR__ . '/../layout/particles.php'; ?>
<main class="login-card">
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
<h1 class="login-title"><i class="fa-solid fa-envelope-open-text mr-1" style="color: var(--primary);"></i> Recuperar contraseña <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre recuperación de contraseña"></i><span class="sgiel-tooltip-content">Ingresá tu DNI de 8 dígitos. Si tu cuenta web está activa y tiene correo registrado, recibirás un código OTP de 6 dígitos válido por 15 minutos.</span></span></h1>
<p style="color: var(--text-muted); font-size: 0.86rem; margin: 0 0 1rem;">Ingrese su DNI para solicitar el código de seis dígitos al correo registrado (validez de 15 minutos).</p>

<?php if ($localNotice ?? false): ?>
<div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 8px; padding: 0.65rem 0.85rem; margin-bottom: 1rem; font-size: 0.82rem; color: var(--text-muted);">
    <p role="note" style="margin: 0;">Solo entorno local: consulte Mailpit/MailCatcher o los archivos privados de storage/mail_outbox/ desde el explorador local para leer el OTP cuando corresponda. Este aviso no confirma una cuenta ni una entrega.</p>
</div>
<?php endif; ?>

<form method="post" action="<?= escape(BASE_PATH) ?>/recuperar-contrasena" class="login-form">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<label for="dni" class="login-label"><i class="fa-solid fa-id-card mr-1" style="color: var(--primary);"></i> DNI</label>
<input id="dni" name="dni" required inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="DNI de exactamente 8 dígitos, incluidos ceros iniciales" autocomplete="off" placeholder="Ej: 38452910" class="login-input">

<button type="submit" class="btn btn-accent login-submit"><i class="fa-solid fa-paper-plane mr-1"></i> Solicitar Código</button>
</form>

<p class="login-recovery-link"><a href="<?= escape(BASE_PATH) ?>/login"><i class="fa-solid fa-arrow-left mr-1"></i> Iniciar sesión</a></p>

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
