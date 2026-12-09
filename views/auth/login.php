<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión — SGIEL</title>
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

<h1 class="login-title"><i class="fa-solid fa-lock" style="color: var(--primary); font-size: 1.05rem;"></i> Iniciar sesión</h1>
<h2 class="login-subtitle">Acceso al Sistema Institucional</h2>

<?php if (($_SESSION['password_recovery_complete'] ?? false) === true): unset($_SESSION['password_recovery_complete']); ?><p role="status" class="alert alert-success">Contraseña actualizada correctamente. Ya podés iniciar sesión.</p><?php endif; ?>
<?php if ($error !== ''): ?><p role="alert" class="alert alert-danger"><?= escape($error) ?></p><?php endif; ?>

<form method="post" action="<?= escape(BASE_PATH) ?>/login" class="login-form">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<?php if (!empty($next)): ?><input type="hidden" name="next" value="<?= escape((string)$next) ?>"><?php endif; ?>
<label for="username" class="login-label"><i class="fa-solid fa-user mr-1" style="color: var(--primary);"></i> Usuario</label>
<input id="username" name="username" maxlength="50" autocomplete="username" required placeholder="Ingrese su usuario" class="login-input">

<label for="password" class="login-label"><i class="fa-solid fa-key mr-1" style="color: var(--primary);"></i> Contraseña</label>
<div class="login-password-wrap login-password-wrap--with-hint">
    <input id="password" type="password" name="password" maxlength="4096" autocomplete="current-password" required placeholder="••••••••" aria-describedby="login-password-hint" class="login-input login-input--password">
    <button type="button" class="sgiel-eye-toggle" onclick="togglePasswordVisibility('password', this)" aria-label="Mostrar u ocultar contraseña" title="Mostrar u ocultar contraseña">
        <i class="fa-solid fa-eye" aria-hidden="true"></i>
    </button>
</div>
<p id="login-password-hint" class="login-field-hint">Mínimo 8 caracteres</p>

<button type="submit" class="btn btn-accent login-submit"><i class="fa-solid fa-arrow-right-to-bracket mr-1"></i> Ingresar</button>

<div class="login-actions-row">
    <a href="<?= escape(BASE_PATH) ?>/recuperar-contrasena" class="login-action-link"><i class="fa-solid fa-key mr-1" aria-hidden="true"></i> Olvidé mi contraseña</a>
    <button type="button" id="login-help-btn" class="login-help-trigger" aria-expanded="false" aria-controls="login-help-panel">
        <i class="fa-solid fa-circle-question mr-1" aria-hidden="true"></i> Ayuda
    </button>
</div>

<section id="login-help-panel" class="login-help-panel" aria-labelledby="login-help-title" hidden>
    <div class="login-help-panel__header">
        <strong id="login-help-title" class="login-help-panel__title"><i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i> Ayuda para iniciar sesión</strong>
        <button type="button" id="login-help-close" class="login-help-panel__close" aria-label="Cerrar ayuda">&times;</button>
    </div>
    <ul class="login-help-panel__list">
        <li><strong>Usuario:</strong> ingresá con tu usuario institucional asignado.</li>
        <li><strong>Contraseña:</strong> mínimo 8 caracteres (distingue mayúsculas y minúsculas).</li>
        <li><strong>¿Olvidaste tu clave?</strong> Podés recuperar el acceso validando tu DNI y un código de 6 dígitos.</li>
    </ul>
    <div class="login-help-panel__footer">
        <a href="<?= escape(BASE_PATH) ?>/recuperar-contrasena" class="login-help-panel__cta">Ir a Restablecer contraseña <i class="fa-solid fa-arrow-right ml-1" aria-hidden="true"></i></a>
    </div>
</section>
</form>

<script>
(function () {
    var btn = document.getElementById('login-help-btn');
    var panel = document.getElementById('login-help-panel');
    var closeBtn = document.getElementById('login-help-close');
    if (!btn || !panel) return;

    function setOpen(open) {
        panel.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    btn.addEventListener('click', function () {
        setOpen(panel.hidden);
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            setOpen(false);
            btn.focus();
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !panel.hidden) {
            setOpen(false);
            btn.focus();
        }
    });
})();
</script>

<!-- Detalle SVG de brotes de huerta en el pie de la tarjeta -->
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
