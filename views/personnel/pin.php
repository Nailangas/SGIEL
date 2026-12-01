<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php') && function_exists('currentUser') && (bool)currentUser();
if ($hasLayout) {
    $pageHeading = 'Regenerar PIN de Fichaje';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Regenerar PIN — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script>
</head>
<body class="operational-shell"><?php if (is_file(__DIR__ . '/../layout/particles.php')) require __DIR__ . '/../layout/particles.php'; ?><main>
<?php } ?>
<div class="card" style="max-width: 540px; margin: 1.5rem auto 2rem; border: 1.5px solid var(--border); border-top: 5px solid var(--primary); border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); padding: 2rem 2.25rem; background: var(--surface);">
<?php if (!$hasLayout): ?>
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-light);">
    <div style="display: inline-flex; align-items: center; gap: 0.6rem;">
        <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; border: 2px solid #a7f3d0;">
            <i class="fa-solid fa-seedling" style="color: #6ee7b7; font-size: 1.1rem;"></i>
        </div>
        <div>
            <div style="font-weight: 800; font-size: 0.92rem; color: var(--primary); letter-spacing: 0.02em;">S.G.I.E.L.</div>
            <div style="font-size: 0.72rem; color: var(--text-muted);">Credenciales de Fichaje</div>
        </div>
    </div>
    <button type="button" id="theme-toggle-btn" class="btn-theme-toggle no-print" onclick="toggleTheme()"><i id="theme-icon" class="fa-solid fa-moon" aria-hidden="true"></i> <span id="theme-label">Modo Oscuro</span></button>
</div>
<?php endif; ?>
<h1 style="color: var(--primary); font-size: 1.5rem; font-weight: 800; margin: 0 0 0.35rem;"><i class="fa-solid fa-key mr-1" style="color: var(--primary);"></i> Regenerar PIN de fichaje <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre regeneración de PIN"></i><span class="sgiel-tooltip-content">Asigna un nuevo PIN de 4 dígitos almacenado exclusivamente con hash bcrypt. No se puede recuperar el PIN anterior.</span></span></h1>
<p><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></p>
<?php if ($pin !== null): ?>
<div style="background: var(--surface-alt); border: 1.5px solid var(--primary); border-radius: var(--radius); padding: 1.5rem; text-align: center; margin-bottom: 1.5rem;">
    <p style="margin: 0 0 0.75rem; color: var(--primary); font-weight: 600; font-size: 0.95rem;"><i class="fa-solid fa-circle-check mr-1"></i> PIN actualizado. Compartilo de forma segura; no volverá a mostrarse.</p>
    <div style="margin: 1rem 0; font-family: monospace; font-size: 2.5rem; font-weight: 800; letter-spacing: 0.25em; color: var(--accent); background: var(--surface); padding: 0.5rem 1.5rem; border-radius: var(--radius); border: 2px dashed var(--accent); display: inline-block;">
        <output id="nuevo-pin"><?= escape($pin) ?></output>
    </div>
    <p style="margin: 0; font-size: 0.82rem; color: var(--text-muted);">El colaborador debe usar este PIN de 4 dígitos en la terminal quiosco.</p>
</div>
<?php else: ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/personal/pin">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<input type="hidden" name="id" value="<?= (int) $row['id_voluntario'] ?>">
<div style="background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius); padding: 1rem 1.25rem; margin-bottom: 1.25rem;">
    <div style="font-weight: 600; font-size: 0.9rem; color: var(--text); margin-bottom: 0.75rem;">Modalidad de asignación:</div>
    <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 500; font-size: 0.92rem; margin-bottom: 0.6rem; cursor: pointer;"><input type="radio" name="modo" value="ingresar" required> Ingresar PIN manual</label>
    <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 500; font-size: 0.92rem; margin-bottom: 0; cursor: pointer;"><input type="radio" name="modo" value="generar" required> Generar PIN aleatorio</label>
</div>
<label style="font-weight: 600; color: var(--text); font-size: 0.9rem; margin-bottom: 0.3rem;"><i class="fa-solid fa-hashtag mr-1" style="color: var(--primary);"></i> Nuevo PIN (cuatro dígitos) <input name="pin" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off" placeholder="••••" style="width: 100%; padding: 0.65rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 1.1rem; font-family: monospace; letter-spacing: 0.15em; margin-top: 0.3rem; margin-bottom: 1rem; background: var(--surface); color: var(--text);"></label>
<div style="background: var(--surface-alt); padding: 0.75rem 1rem; border-radius: var(--radius); margin-bottom: 1.25rem; border: 1px solid var(--border);">
    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; font-weight: 600; color: var(--accent); margin: 0; cursor: pointer;"><input type="checkbox" name="confirmar" value="1" required> Confirmo la regeneración</label>
</div>
<button type="submit" class="btn btn-accent" style="width: 100%; padding: 0.75rem; font-size: 1rem; font-weight: 700; background-color: var(--accent); color: #ffffff; border: none; border-radius: var(--radius); cursor: pointer; transition: all 0.2s ease; box-shadow: var(--shadow-sm);"><i class="fa-solid fa-arrows-rotate mr-1"></i> Regenerar PIN de fichaje</button></form>
<?php endif; ?>
<div style="text-align: center; margin-top: 1.25rem; display: flex; justify-content: center; gap: 0.55rem; flex-wrap: wrap;">
    <a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= (int) $row['id_voluntario'] ?>" class="btn btn-secondary" style="margin: 0; padding: 0.5rem 1.1rem; font-size: 0.88rem; font-weight: 600; text-decoration: none; border-radius: var(--radius);"><i class="fa-solid fa-id-badge mr-1"></i> Volver a la ficha</a>
    <a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary" style="margin: 0; padding: 0.5rem 1.1rem; font-size: 0.88rem; font-weight: 600; text-decoration: none; border-radius: var(--radius);"><i class="fa-solid fa-arrow-left mr-1"></i> Volver al personal</a>
</div>
</div>
<?php if ($hasLayout): require dirname(__DIR__) . '/layout/footer.php'; else: ?></main></body></html><?php endif; ?>
