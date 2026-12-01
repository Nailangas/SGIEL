<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cambiar contraseña — SGIEL</title>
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
<h1 class="login-title"><i class="fa-solid fa-shield-halved mr-1" style="color: var(--primary);"></i> <?= ($forced ?? true) ? 'Cambiar contraseña obligatoriamente' : 'Cambiar contraseña institucional' ?> <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre cambio de contraseña"></i><span class="sgiel-tooltip-content">Ingresá tu contraseña actual y definí una nueva clave de al menos 8 caracteres. Al guardar se renueva la sesión por seguridad.</span></span></h1>
<p style="color: var(--text-muted); font-size: 0.88rem; margin: 0 0 1.25rem;"><?= ($forced ?? true) ? 'Por motivos de seguridad, debe actualizar su contraseña temporal antes de continuar utilizando el sistema.' : 'Actualice su contraseña institucional. La nueva clave regirá de inmediato para sus próximos inicios de sesión.' ?></p>
<?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/cambiar-contrasena">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">

<label for="actual" style="font-weight: 600; color: var(--text); font-size: 0.9rem; margin-bottom: 0.3rem;"><i class="fa-solid fa-lock-open mr-1" style="color: var(--primary);"></i> <?= ($forced ?? true) ? 'Contraseña temporal' : 'Contraseña actual' ?></label>
<div style="position: relative; margin-bottom: 1rem;">
    <input type="password" id="actual" name="actual" autocomplete="current-password" required placeholder="••••••••" style="width: 100%; padding: 0.65rem 2.4rem 0.65rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; margin: 0; background: var(--surface); color: var(--text);">
    <button type="button" class="sgiel-eye-toggle" onclick="togglePasswordVisibility('actual', this)" aria-label="Mostrar u ocultar contraseña" title="Mostrar u ocultar contraseña" tabindex="-1">
        <i class="fa-solid fa-eye"></i>
    </button>
</div>

<label for="nueva" style="font-weight: 600; color: var(--text); font-size: 0.9rem; margin-bottom: 0.3rem;"><i class="fa-solid fa-key mr-1" style="color: var(--primary);"></i> Nueva contraseña (máximo 72 bytes)</label>
<div style="position: relative; margin-bottom: 0.35rem;">
    <input type="password" id="nueva" name="nueva" autocomplete="new-password" required placeholder="Mínimo 8 caracteres" style="width: 100%; padding: 0.65rem 2.4rem 0.65rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; margin: 0; background: var(--surface); color: var(--text);">
    <button type="button" class="sgiel-eye-toggle" onclick="togglePasswordVisibility('nueva', this)" aria-label="Mostrar u ocultar contraseña" title="Mostrar u ocultar contraseña" tabindex="-1">
        <i class="fa-solid fa-eye"></i>
    </button>
</div>
<small style="display: block; color: var(--text-muted); font-size: 0.8rem; margin-bottom: 1rem;">Mínimo 8 caracteres; máximo 72 bytes.</small>

<label for="confirmar" style="font-weight: 600; color: var(--text); font-size: 0.9rem; margin-bottom: 0.3rem;"><i class="fa-solid fa-check-double mr-1" style="color: var(--primary);"></i> Confirmar nueva contraseña</label>
<div style="position: relative; margin-bottom: 1.25rem;">
    <input type="password" id="confirmar" name="confirmar" autocomplete="new-password" required placeholder="Repita la nueva contraseña" style="width: 100%; padding: 0.65rem 2.4rem 0.65rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; margin: 0; background: var(--surface); color: var(--text);">
    <button type="button" class="sgiel-eye-toggle" onclick="togglePasswordVisibility('confirmar', this)" aria-label="Mostrar u ocultar contraseña" title="Mostrar u ocultar contraseña" tabindex="-1">
        <i class="fa-solid fa-eye"></i>
    </button>
</div>

<button type="submit" class="btn btn-accent" style="width: 100%; padding: 0.75rem; font-size: 1rem; font-weight: 700; background-color: var(--accent); color: #ffffff; border: none; border-radius: var(--radius); cursor: pointer; transition: all 0.2s ease; box-shadow: var(--shadow-sm);"><i class="fa-solid fa-rotate mr-1"></i> Cambiar</button>
</form>
<?php if (!($forced ?? true)): ?>
<div style="text-align: center; margin-top: 0.75rem;">
    <a href="<?= escape(BASE_PATH) ?>/" class="btn btn-secondary" style="width: 100%; padding: 0.65rem; font-size: 0.92rem; font-weight: 600; text-decoration: none; border-radius: var(--radius); display: block;"><i class="fa-solid fa-arrow-left mr-1"></i> Cancelar / Volver al Inicio</a>
</div>
<?php endif; ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/logout" style="margin-top: 0.75rem;">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<button type="submit" class="btn btn-secondary" style="width: 100%; padding: 0.65rem; font-size: 0.92rem; font-weight: 600; background: var(--surface); color: var(--text-muted); border: 1.5px solid var(--border); border-radius: var(--radius); cursor: pointer; transition: all 0.2s ease;"><i class="fa-solid fa-arrow-right-from-bracket mr-1"></i> Salir</button>
</form>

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
