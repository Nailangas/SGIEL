<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión — SGIEL</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Keep existing styles intact; opt in to utilities with the tw- prefix.
        tailwind.config = {
            corePlugins: { preflight: false },
            prefix: 'tw-',
            important: false
        };
    </script>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
</head>
<body><main>
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
    <div style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; font-weight: 700; color: var(--primary);">
        <i class="fa-solid fa-seedling"></i> S.G.I.E.L.
    </div>
    <button type="button" id="theme-toggle-btn" class="theme-toggle" onclick="toggleTheme()" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">🌙 Modo Oscuro</button>
</div>
<h1>SGIEL</h1><h2>Iniciar sesión</h2>
<?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/login">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<label for="username">Usuario</label><input id="username" name="username" maxlength="50" autocomplete="username" required>
<label for="password">Contraseña</label><input id="password" type="password" name="password" maxlength="4096" autocomplete="current-password" required>
<button type="submit">Ingresar</button>
<p><a role="link" aria-disabled="true" aria-describedby="password-recovery-pending" class="text-muted">¿Olvidaste tu contraseña? (CU-03)</a><br>
<small id="password-recovery-pending" class="text-muted">Pendiente de implementación: la recuperación de contraseña no está disponible.</small></p>
</form></main></body></html>
