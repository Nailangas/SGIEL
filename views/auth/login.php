<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <script src="<?= escape(BASE_PATH) ?>/public/assets/vendor/tsparticles/tsparticles.slim.bundle.min.js" defer></script>
    <script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script>
</head>
<body class="operational-shell">
<div id="tsparticles-bg"></div>
<main style="max-width: 460px; margin: 5vh auto 2rem; position: relative; z-index: 10; background: var(--surface); border: 1.5px solid var(--border); border-top: 5px solid var(--primary); border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); padding: 2rem 2.25rem;">
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-light);">
    <div style="display: inline-flex; align-items: center; gap: 0.6rem;">
        <div style="width: 38px; height: 38px; border-radius: 50%; background: linear-gradient(135deg, #1E4D2B, #4A235A); display: flex; align-items: center; justify-content: center; border: 2px solid #a7f3d0; box-shadow: 0 2px 4px rgba(0,0,0,0.12);">
            <i class="fa-solid fa-seedling" style="color: #6ee7b7; font-size: 1.15rem;"></i>
        </div>
        <div>
            <div style="font-weight: 900; font-size: 0.95rem; color: var(--primary); letter-spacing: 0.02em;">S.G.I.E.L.</div>
            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 600;">Jardín Maternal "Rayito de Luz"</div>
        </div>
    </div>
    <button type="button" id="theme-toggle-btn" class="theme-toggle no-print" onclick="toggleTheme()" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">🌙 Modo Oscuro</button>
</div>

<!-- Resumen Institucional de Servicios Comunitarios y Convenio -->
<div style="background: var(--surface-alt); border: 1px solid var(--border); border-left: 4px solid var(--accent); border-radius: 12px; padding: 0.75rem 0.95rem; margin-bottom: 1.25rem; font-size: 0.78rem; line-height: 1.45; color: var(--text-muted);">
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.35rem;">
        <strong style="color: var(--primary); font-size: 0.82rem;"><i class="fa-solid fa-hand-holding-heart mr-1" style="color: var(--accent);"></i> Fundación "Esperanza de Luz"</strong>
        <span style="font-size: 0.7rem; font-weight: 700; color: var(--accent); background: var(--surface); padding: 0.15rem 0.45rem; border-radius: 999px; border: 1px solid var(--border);">Barrio A-4 &bull; Posadas</span>
    </div>
    <div style="font-weight: 600; color: var(--text); margin-bottom: 0.35rem;">
        <i class="fa-solid fa-seedling mr-1" style="color: #10b981;"></i> Jardín Maternal "Rayito de Luz" &bull; Primera Infancia (45 días a 3 años) y Huerta Educativa
    </div>
    <div style="font-size: 0.73rem; color: var(--text-muted); border-top: 1px dashed var(--border); padding-top: 0.35rem;">
        <strong>Servicios y Actividades del Convenio:</strong> Alimentación saludable (desayuno, refuerzos y almuerzo), talleres de cocina, huerta y música, clases de Educación Física Infantil (EFI), festejos, paseos recreativos y actividades comunitarias / talleres informativos.
    </div>
</div>

<h1 style="color: var(--primary); font-size: 1.45rem; font-weight: 800; margin: 0 0 0.25rem; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-lock" style="color: var(--primary); font-size: 1.2rem;"></i> Iniciar sesión</h1>
<h2 style="color: var(--accent); font-size: 0.95rem; font-weight: 700; margin: 0 0 1.15rem;">Acceso al Sistema Institucional</h2>

<?php if (($_SESSION['password_recovery_complete'] ?? false) === true): unset($_SESSION['password_recovery_complete']); ?><p role="status">Iniciar sesión</p><?php endif; ?>
<?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>

<form method="post" action="<?= escape(BASE_PATH) ?>/login">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<label for="username" style="font-weight: 600; color: var(--text); font-size: 0.88rem; margin-bottom: 0.3rem;"><i class="fa-solid fa-user mr-1" style="color: var(--primary);"></i> Usuario</label>
<input id="username" name="username" maxlength="50" autocomplete="username" required placeholder="Ingrese su usuario" style="width: 100%; padding: 0.65rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; margin-bottom: 1rem; background: var(--surface); color: var(--text);">

<label for="password" style="font-weight: 600; color: var(--text); font-size: 0.88rem; margin-bottom: 0.3rem;"><i class="fa-solid fa-key mr-1" style="color: var(--primary);"></i> Contraseña</label>
<div style="position: relative; margin-bottom: 1.25rem;">
    <input id="password" type="password" name="password" maxlength="4096" autocomplete="current-password" required placeholder="••••••••" style="width: 100%; padding: 0.65rem 2.4rem 0.65rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; margin: 0; background: var(--surface); color: var(--text);">
    <button type="button" class="sgiel-eye-toggle" onclick="togglePasswordVisibility('password', this)" aria-label="Mostrar u ocultar contraseña" title="Mostrar u ocultar contraseña" tabindex="-1">
        <i class="fa-solid fa-eye"></i>
    </button>
</div>

<button type="submit" class="btn btn-accent" style="width: 100%; padding: 0.75rem; font-size: 1rem; font-weight: 700; background-color: var(--accent); color: #ffffff; border: none; border-radius: var(--radius); cursor: pointer; transition: all 0.2s ease; box-shadow: var(--shadow-sm);"><i class="fa-solid fa-arrow-right-to-bracket mr-1"></i> Ingresar</button>
<p style="text-align: center; margin-top: 1.25rem; font-size: 0.88rem;"><a href="<?= escape(BASE_PATH) ?>/recuperar-contrasena" style="color: var(--accent); font-weight: 600; text-decoration: none;"><i class="fa-solid fa-circle-question mr-1"></i> Olvidé mi contraseña</a></p>
</form>
</main>
</body>
</html>
