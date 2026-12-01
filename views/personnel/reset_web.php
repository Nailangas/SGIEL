<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php') && function_exists('currentUser') && (bool)currentUser();
if ($hasLayout) {
    $pageHeading = 'Restablecer Cuenta Web';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Restablecer cuenta — SGIEL</title>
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
            <div style="font-size: 0.72rem; color: var(--text-muted);">Acceso Web y Seguridad</div>
        </div>
    </div>
    <button type="button" id="theme-toggle-btn" class="btn-theme-toggle no-print" onclick="toggleTheme()"><i id="theme-icon" class="fa-solid fa-moon" aria-hidden="true"></i> <span id="theme-label">Modo Oscuro</span></button>
</div>
<?php endif; ?>
<h1 style="color: var(--primary); font-size: 1.5rem; font-weight: 800; margin: 0 0 0.35rem;"><i class="fa-solid fa-user-shield mr-1" style="color: var(--primary);"></i> Restablecer cuenta web <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre restablecimiento web"></i><span class="sgiel-tooltip-content">Genera una clave temporal de 8 dígitos, revoca sesiones activas del colaborador y exige cambio obligatorio al próximo ingreso.</span></span></h1>
<div style="background: var(--surface-alt); padding: 0.75rem 1rem; border-radius: var(--radius); margin-bottom: 1.25rem; border: 1px solid var(--border);">
    <span style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700; letter-spacing: 0.04em;">Personal y usuario web:</span>
    <p style="margin: 0.15rem 0 0; font-size: 1.05rem; font-weight: 700; color: var(--primary);"><?= escape($row['nombre'].' '.$row['apellido']) ?></p>
    <p style="margin: 0.25rem 0 0; font-size: 0.85rem; color: var(--text-muted);">
        Usuario web <?= !empty($row['id_usuario']) ? 'asignado' : 'por defecto' ?>:
        <strong>@<?= escape((string)($suggestedUsername ?? ($row['username'] ?? ''))) ?></strong>
    </p>
</div>
<?php if (!empty($error)): ?>
<p role="alert" class="alert alert-danger" style="margin-bottom: 1.15rem;"><?= escape((string)$error) ?></p>
<?php endif; ?>
<?php if ($temporary !== null): ?>
<div style="background: var(--surface-alt); border: 2px solid var(--primary); border-radius: var(--radius-lg); padding: 1.75rem; text-align: center; margin-bottom: 1.5rem; box-shadow: var(--shadow);">
    <div style="display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; border-radius: 50%; background: var(--primary-light); color: var(--primary); font-size: 1.25rem; margin-bottom: 0.75rem;">
        <i class="fa-solid fa-key"></i>
    </div>
    <h3 style="margin: 0 0 0.5rem; color: var(--primary); font-size: 1.15rem; font-weight: 800;">Credencial Temporal Generada</h3>
    <p>Usuario: <?= escape($row['username'] ?? '') ?></p>
    <p style="margin: 0 0 0.75rem; color: var(--text-muted); font-size: 0.88rem;">Contraseña temporal de 8 dígitos (se muestra una sola vez). Seleccionala y copiala sin omitir ceros iniciales:</p>
    
    <div style="background: var(--surface); border: 1.5px dashed var(--primary); border-radius: var(--radius); padding: 0.85rem 1rem; margin-bottom: 1rem; display: flex; align-items: center; justify-content: center; gap: 0.5rem; flex-wrap: wrap;">
        <span style="font-family: monospace; font-size: 1.15rem; font-weight: 800; color: var(--accent); letter-spacing: 0.05em; word-break: break-all;"><strong id="temp-web-password"><?= escape($temporary) ?></strong></span>
    </div>

    <div style="margin-bottom: 1rem;">
        <button type="button" id="btn-copy-cred" class="btn btn-secondary" style="padding: 0.5rem 1.1rem; font-size: 0.88rem; font-weight: 700; border-radius: var(--radius); cursor: pointer;" onclick="
            var el = document.getElementById('temp-web-password');
            if (!el) return;
            var text = el.textContent.trim();
            var done = function() {
                var b = document.getElementById('btn-copy-cred');
                var old = b.innerHTML;
                b.innerHTML = '<i class=&quot;fa-solid fa-check mr-1&quot;></i> ¡Copiada!';
                setTimeout(function() { b.innerHTML = old; }, 2500);
            };
            if (window.SgielUI && window.SgielUI.copyText) { window.SgielUI.copyText(text, done); }
            else if (navigator.clipboard) { navigator.clipboard.writeText(text).then(done).catch(function(){}); }
        ">
            <i class="fa-regular fa-copy mr-1"></i> Copiar contraseña
        </button>
    </div>

    <p style="margin: 0; font-size: 0.84rem; color: var(--text-muted);"><i class="fa-solid fa-lock mr-1" style="color: var(--accent);"></i> Entregala por un medio seguro. La cuenta deberá cambiarla obligatoriamente al ingresar.</p>
</div>

<?php else: ?>
<div style="background: var(--surface-alt); padding: 0.85rem 1rem; border-radius: var(--radius); margin-bottom: 1.25rem; border: 1px solid var(--border); border-left: 4px solid var(--accent);">
    <p style="margin: 0; font-size: 0.88rem; color: var(--text-muted);"><i class="fa-solid fa-shield-halved mr-1" style="color: var(--accent);"></i> Las sesiones anteriores dejarán de ser válidas en su próxima solicitud al sistema.</p>
</div>
<form method="post" action="<?= escape(BASE_PATH) ?>/personal/restablecer-cuenta">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<input type="hidden" name="id" value="<?= (int)$row['id_voluntario'] ?>">
<?php if (!$row['id_usuario']): ?>
<div class="alert alert-warning" role="status" style="margin-bottom: 1rem; font-size: 0.86rem;">
    <strong>FALTAN DATOS:</strong> esta cuenta aún no tiene correo ni clave inicial. Completá el correo electrónico para habilitar el usuario <strong>@<?= escape((string)($suggestedUsername ?? '')) ?></strong> y generar la contraseña temporal.
</div>
<label style="font-weight: 600; font-size: 0.9rem; display: block; margin-bottom: 1rem;">Correo electrónico
    <input type="email" name="email" value="<?= escape((string)($enteredEmail ?? '')) ?>" maxlength="100" placeholder="ejemplo@correo.com" required style="margin-top: 0.3rem;">
</label>
<?php endif; ?>
<div style="background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius); padding: 0.85rem 1rem; margin-bottom: 1.25rem;">
    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; font-weight: 600; color: var(--accent); margin: 0; cursor: pointer;"><input type="checkbox" name="confirmar" value="1" required> Confirmo el restablecimiento</label>
</div>
<button type="submit" class="btn btn-accent" style="width: 100%; padding: 0.75rem; font-size: 1rem; font-weight: 700; background-color: var(--accent); color: #ffffff; border: none; border-radius: var(--radius); cursor: pointer; transition: all 0.2s ease; box-shadow: var(--shadow-sm);"><i class="fa-solid fa-rotate mr-1"></i> Restablecer</button>
</form>
<?php endif; ?>
<div style="text-align: center; margin-top: 1.25rem; display: flex; justify-content: center; gap: 0.55rem; flex-wrap: wrap;">
    <a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-secondary" style="margin: 0; padding: 0.5rem 1.1rem; font-size: 0.88rem; font-weight: 600; text-decoration: none; border-radius: var(--radius);"><i class="fa-solid fa-id-badge mr-1"></i> Volver a la ficha</a>
    <a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary" style="margin: 0; padding: 0.5rem 1.1rem; font-size: 0.88rem; font-weight: 600; text-decoration: none; border-radius: var(--radius);"><i class="fa-solid fa-arrow-left mr-1"></i> Volver</a>
</div>
</div>
<?php if ($hasLayout): require dirname(__DIR__) . '/layout/footer.php'; else: ?></main></body></html><?php endif; ?>
