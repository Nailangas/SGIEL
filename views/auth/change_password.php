<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cambiar contraseña — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
</head>
<body><main style="max-width: 480px; margin: 6vh auto 2rem; background: var(--surface); border: 1.5px solid var(--border); border-top: 5px solid var(--primary); border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); padding: 2rem 2.25rem;">
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-light);">
    <div style="display: inline-flex; align-items: center; gap: 0.6rem;">
        <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; border: 2px solid #a7f3d0; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <i class="fa-solid fa-seedling" style="color: #6ee7b7; font-size: 1.1rem;"></i>
        </div>
        <div>
            <div style="font-weight: 800; font-size: 0.92rem; color: var(--primary); letter-spacing: 0.02em;">S.G.I.E.L.</div>
            <div style="font-size: 0.72rem; color: var(--text-muted);">Seguridad Institucional</div>
        </div>
    </div>
    <button type="button" id="theme-toggle-btn" class="theme-toggle no-print" onclick="toggleTheme()" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">🌙 Modo Oscuro</button>
</div>
<h1 style="color: var(--primary); font-size: 1.45rem; font-weight: 800; margin: 0 0 0.5rem;"><i class="fa-solid fa-shield-halved mr-1" style="color: var(--primary);"></i> <?= ($forced ?? true) ? 'Cambiar contraseña obligatoriamente' : 'Cambiar contraseña institucional' ?></h1>
<p style="color: var(--text-muted); font-size: 0.88rem; margin: 0 0 1.25rem;"><?= ($forced ?? true) ? 'Por motivos de seguridad, debe actualizar su contraseña temporal antes de continuar utilizando el sistema.' : 'Actualice su contraseña institucional. La nueva clave regirá de inmediato para sus próximos inicios de sesión.' ?></p>
<?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/cambiar-contrasena">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">

<label for="actual" style="font-weight: 600; color: var(--text); font-size: 0.9rem; margin-bottom: 0.3rem;"><i class="fa-solid fa-lock-open mr-1" style="color: var(--primary);"></i> <?= ($forced ?? true) ? 'Contraseña temporal' : 'Contraseña actual' ?></label>
<div style="position: relative; margin-bottom: 1rem;">
    <input type="password" id="actual" name="actual" autocomplete="current-password" required placeholder="••••••••" style="width: 100%; padding: 0.65rem 2.4rem 0.65rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; margin: 0; background: var(--surface); color: var(--text);">
    <button type="button" onclick="var p = document.getElementById('actual'); p.type = p.type === 'password' ? 'text' : 'password';" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: transparent; border: none; margin: 0; padding: 4px; color: var(--text-muted); cursor: pointer;" title="Mostrar / Ocultar contraseña" aria-label="Mostrar u ocultar contraseña actual">👁️</button>
</div>

<label for="nueva" style="font-weight: 600; color: var(--text); font-size: 0.9rem; margin-bottom: 0.3rem;"><i class="fa-solid fa-key mr-1" style="color: var(--primary);"></i> Nueva contraseña (máximo 72 bytes)</label>
<div style="position: relative; margin-bottom: 0.35rem;">
    <input type="password" id="nueva" name="nueva" autocomplete="new-password" required placeholder="Mínimo 8 caracteres" style="width: 100%; padding: 0.65rem 2.4rem 0.65rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; margin: 0; background: var(--surface); color: var(--text);">
    <button type="button" onclick="var p = document.getElementById('nueva'); p.type = p.type === 'password' ? 'text' : 'password';" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: transparent; border: none; margin: 0; padding: 4px; color: var(--text-muted); cursor: pointer;" title="Mostrar / Ocultar contraseña" aria-label="Mostrar u ocultar nueva contraseña">👁️</button>
</div>
<small style="display: block; color: var(--text-muted); font-size: 0.8rem; margin-bottom: 1rem;">Mínimo 8 caracteres</small>

<label for="confirmar" style="font-weight: 600; color: var(--text); font-size: 0.9rem; margin-bottom: 0.3rem;"><i class="fa-solid fa-check-double mr-1" style="color: var(--primary);"></i> Confirmar nueva contraseña</label>
<div style="position: relative; margin-bottom: 1.25rem;">
    <input type="password" id="confirmar" name="confirmar" autocomplete="new-password" required placeholder="Repita la nueva contraseña" style="width: 100%; padding: 0.65rem 2.4rem 0.65rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; margin: 0; background: var(--surface); color: var(--text);">
    <button type="button" onclick="var p = document.getElementById('confirmar'); p.type = p.type === 'password' ? 'text' : 'password';" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: transparent; border: none; margin: 0; padding: 4px; color: var(--text-muted); cursor: pointer;" title="Mostrar / Ocultar contraseña" aria-label="Mostrar u ocultar confirmación de contraseña">👁️</button>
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
</main></body></html>
