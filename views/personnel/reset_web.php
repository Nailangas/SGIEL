<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Restablecer cuenta — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
</head>
<body><?php require __DIR__ . '/../layout/particles.php'; ?><main style="max-width: 520px; margin: 6vh auto 2rem; border: 1.5px solid var(--border); border-top: 5px solid var(--primary); border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); padding: 2rem 2.25rem;">
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-light);">
    <div style="display: inline-flex; align-items: center; gap: 0.6rem;">
        <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; border: 2px solid #a7f3d0; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <i class="fa-solid fa-seedling" style="color: #6ee7b7; font-size: 1.1rem;"></i>
        </div>
        <div>
            <div style="font-weight: 800; font-size: 0.92rem; color: var(--primary); letter-spacing: 0.02em;">S.G.I.E.L.</div>
            <div style="font-size: 0.72rem; color: var(--text-muted);">Acceso Web y Seguridad (CU-56)</div>
        </div>
    </div>
    <button type="button" id="theme-toggle-btn" class="btn-theme-toggle no-print" onclick="toggleTheme()">🌙 Modo Oscuro</button>
</div>
<h1 style="color: var(--primary); font-size: 1.5rem; font-weight: 800; margin: 0 0 0.35rem;"><i class="fa-solid fa-user-shield mr-1" style="color: var(--primary);"></i> Restablecer cuenta web</h1>
<div style="background: var(--surface-alt); padding: 0.75rem 1rem; border-radius: var(--radius); margin-bottom: 1.25rem; border: 1px solid var(--border);">
    <span style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700; letter-spacing: 0.04em;">Usuario asociado:</span>
    <p style="margin: 0.15rem 0 0; font-size: 1.05rem; font-weight: 700; color: var(--primary);"><?= escape($row['nombre'].' '.$row['apellido']) ?></p>
</div>
<?php if ($temporary !== null): ?>
<div style="background: var(--surface-alt); border: 2px solid var(--primary); border-radius: var(--radius-lg); padding: 1.75rem; text-align: center; margin-bottom: 1.5rem; box-shadow: var(--shadow);">
    <div style="display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; border-radius: 50%; background: #eaf2eb; color: #1E4D2B; font-size: 1.25rem; margin-bottom: 0.75rem;">
        <i class="fa-solid fa-key"></i>
    </div>
    <h3 style="margin: 0 0 0.5rem; color: var(--primary); font-size: 1.15rem; font-weight: 800;">Credencial Temporal Generada</h3>
    <p>Usuario: <?= escape($row['username'] ?? '') ?></p>
    <p style="margin: 0 0 0.75rem; color: var(--text-muted); font-size: 0.88rem;">Contraseña temporal de 8 dígitos (se muestra una sola vez). Seleccionala y copiala sin omitir ceros iniciales:</p>
    
    <div style="background: var(--surface); border: 1.5px dashed var(--primary); border-radius: var(--radius); padding: 0.85rem 1rem; margin-bottom: 1rem; display: flex; align-items: center; justify-content: center; gap: 0.5rem; flex-wrap: wrap;">
        <span style="font-family: monospace; font-size: 1.15rem; font-weight: 800; color: #4A235A; letter-spacing: 0.05em; word-break: break-all;"><strong><?= escape($temporary) ?></strong></span>
    </div>

    <div style="margin-bottom: 1rem;">
        <button type="button" id="btn-copy-cred" class="btn btn-secondary" style="padding: 0.5rem 1.1rem; font-size: 0.88rem; font-weight: 700; border-radius: var(--radius); cursor: pointer; transition: all 0.2s ease;" onclick="
            var el = document.querySelector('strong');
            if (el && navigator.clipboard) {
                navigator.clipboard.writeText(el.textContent.trim()).then(function() {
                    var b = document.getElementById('btn-copy-cred');
                    var old = b.innerHTML;
                    b.innerHTML = '<i class=\"fa-solid fa-check mr-1\"></i> ¡Copiada!';
                    b.style.background = '#dcfce7';
                    b.style.color = '#14532d';
                    setTimeout(function() { b.innerHTML = old; b.style.background = ''; b.style.color = ''; }, 2500);
                });
            }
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
<label>Correo electrónico <input type="email" name="email" maxlength="100" required></label>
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
</main></body></html>
