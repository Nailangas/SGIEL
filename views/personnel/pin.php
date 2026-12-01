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
<h1 style="color: var(--primary); font-size: 1.45rem; font-weight: 800; margin: 0 0 0.35rem;"><i class="fa-solid fa-shield-halved mr-1" style="color: var(--primary);"></i> Asistencia y Respaldo de Fichaje</h1>
<p style="margin: 0 0 1.25rem; color: var(--text-muted); font-size: 0.92rem;">
    <strong><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></strong>
    <?php if (!empty($row['dni'])): ?> · DNI <?= escape((string)$row['dni']) ?><?php endif; ?>
    <?php if (!empty($row['email'])): ?> · <?= escape((string)$row['email']) ?><?php endif; ?>
</p>

<?php if (!empty($actionError)): ?>
<p class="alert alert-danger" role="alert" style="margin-bottom: 1rem;"><?= escape((string)$actionError) ?></p>
<?php endif; ?>

<?php $vigenciaMin = (int)($temporalMinutes ?? 10); ?>
<?php if (!empty($resendEmail)): ?>
<div class="alert alert-success" role="status" style="margin-bottom: 1.25rem;">
    <i class="fa-solid fa-paper-plane mr-1"></i> QR temporal, PIN temporal y enlace <strong>"Sí, soy yo"</strong> enviados a <strong><?= escape((string)$resendEmail) ?></strong> (válido por <?= $vigenciaMin ?> minutos).
</div>
<?php endif; ?>

<?php if (!empty($backupCode)): ?>
<div style="background: var(--surface-alt); border: 1.5px solid var(--primary); border-radius: var(--radius); padding: 1.25rem; text-align: center; margin-bottom: 1.25rem;">
    <p style="margin: 0 0 0.75rem; color: var(--primary); font-weight: 700; font-size: 0.92rem;"><i class="fa-solid fa-qrcode mr-1"></i> Respaldo temporal generado (vigencia: <?= $vigenciaMin ?> min)</p>
    <?php if (!empty($backupQrSvg)): ?>
    <div style="display: inline-block; padding: 0.5rem; background: #ffffff; border-radius: var(--radius); border: 1px solid var(--border); margin-bottom: 0.75rem;">
        <?= $backupQrSvg ?>
    </div>
    <?php endif; ?>
    <div style="margin: 0.5rem 0 0.75rem; font-family: monospace; font-size: 2.2rem; font-weight: 800; letter-spacing: 0.22em; color: var(--accent); background: var(--surface); padding: 0.45rem 1.35rem; border-radius: var(--radius); border: 2px dashed var(--accent); display: inline-block;">
        <output id="codigo-respaldo"><?= escape((string)$backupCode) ?></output>
    </div>
    <p style="margin: 0; font-size: 0.82rem; color: var(--text-muted);">El colaborador puede escanear este QR en la terminal o ingresar su DNI + PIN temporal en la pestaña <strong>"QR / PIN Temporal"</strong>.</p>
</div>
<?php endif; ?>

<?php if ($pin !== null): ?>
<div style="background: var(--surface-alt); border: 1.5px solid var(--primary); border-radius: var(--radius); padding: 1.5rem; text-align: center; margin-bottom: 1.5rem;">
    <p style="margin: 0 0 0.75rem; color: var(--primary); font-weight: 600; font-size: 0.95rem;"><i class="fa-solid fa-circle-check mr-1"></i> PIN fijo actualizado. Compartilo de forma segura; no volverá a mostrarse.</p>
    <div style="margin: 1rem 0; font-family: monospace; font-size: 2.5rem; font-weight: 800; letter-spacing: 0.25em; color: var(--accent); background: var(--surface); padding: 0.5rem 1.5rem; border-radius: var(--radius); border: 2px dashed var(--accent); display: inline-block;">
        <output id="nuevo-pin"><?= escape($pin) ?></output>
    </div>
    <p style="margin: 0; font-size: 0.82rem; color: var(--text-muted);">El colaborador debe usar este PIN de 4 dígitos en la terminal quiosco.</p>
</div>
<?php else: ?>
<div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 1.1rem 1.2rem; margin-bottom: 1.1rem;">
    <div style="font-weight: 700; font-size: 0.92rem; color: var(--accent); margin-bottom: 0.35rem;"><i class="fa-solid fa-bolt mr-1"></i> Respaldo inmediato para fichar</div>
    <p style="margin: 0 0 0.85rem; font-size: 0.83rem; color: var(--text-muted); line-height: 1.45;">Usá estas opciones si el colaborador no recibió el correo o no tiene su celular disponible en este momento (no modifica su PIN fijo):</p>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.65rem;">
        <form method="post" action="<?= escape(BASE_PATH) ?>/personal/pin" style="margin: 0;">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= (int) $row['id_voluntario'] ?>">
            <input type="hidden" name="modo" value="respaldo_temporal">
            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; font-weight: 700;">
                <i class="fa-solid fa-qrcode mr-1"></i> Generar QR + PIN temporal (<?= $vigenciaMin ?> min)
            </button>
        </form>
        <form method="post" action="<?= escape(BASE_PATH) ?>/personal/pin" style="margin: 0;">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= (int) $row['id_voluntario'] ?>">
            <input type="hidden" name="modo" value="reenviar_codigo">
            <button type="submit" class="btn btn-accent" style="width: 100%; justify-content: center; font-weight: 700;"<?= empty($row['email']) ? ' disabled title="Sin correo registrado"' : '' ?>>
                <i class="fa-solid fa-paper-plane mr-1"></i> Reenviar código al correo
            </button>
        </form>
    </div>
</div>

<details style="background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 0.85rem 1.1rem;">
    <summary style="cursor: pointer; font-weight: 700; font-size: 0.88rem; color: var(--text-muted);">
        <i class="fa-solid fa-wrench mr-1"></i> Opciones avanzadas: cambiar PIN fijo de 4 dígitos
    </summary>
    <form method="post" action="<?= escape(BASE_PATH) ?>/personal/pin" style="margin-top: 1rem;">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int) $row['id_voluntario'] ?>">
        <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 0.9rem 1.1rem; margin-bottom: 1rem;">
            <div style="font-weight: 600; font-size: 0.88rem; color: var(--text); margin-bottom: 0.6rem;">Modalidad de asignación:</div>
            <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 500; font-size: 0.9rem; margin-bottom: 0.5rem; cursor: pointer;"><input type="radio" name="modo" value="ingresar" required> Ingresar PIN manual</label>
            <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 500; font-size: 0.9rem; margin-bottom: 0; cursor: pointer;"><input type="radio" name="modo" value="generar" required> Generar PIN aleatorio</label>
        </div>
        <label style="font-weight: 600; color: var(--text); font-size: 0.88rem; margin-bottom: 0.3rem;"><i class="fa-solid fa-hashtag mr-1" style="color: var(--primary);"></i> Nuevo PIN (cuatro dígitos) <input name="pin" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off" placeholder="••••" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 1.1rem; font-family: monospace; letter-spacing: 0.15em; margin-top: 0.3rem; margin-bottom: 0.9rem; background: var(--surface); color: var(--text);"></label>
        <div style="background: var(--surface-alt); padding: 0.7rem 0.95rem; border-radius: var(--radius); margin-bottom: 1rem; border: 1px solid var(--border);">
            <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.86rem; font-weight: 600; color: var(--accent); margin: 0; cursor: pointer;"><input type="checkbox" name="confirmar" value="1" required> Confirmo la regeneración del PIN fijo</label>
        </div>
        <button type="submit" class="btn btn-accent" style="width: 100%; padding: 0.7rem; font-size: 0.95rem; font-weight: 700; background-color: var(--accent); color: #ffffff; border: none; border-radius: var(--radius); cursor: pointer;"><i class="fa-solid fa-arrows-rotate mr-1"></i> Regenerar PIN fijo</button>
    </form>
</details>
<?php endif; ?>
<div style="text-align: center; margin-top: 1.25rem; display: flex; justify-content: center; gap: 0.55rem; flex-wrap: wrap;">
    <a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= (int) $row['id_voluntario'] ?>" class="btn btn-secondary" style="margin: 0; padding: 0.5rem 1.1rem; font-size: 0.88rem; font-weight: 600; text-decoration: none; border-radius: var(--radius);"><i class="fa-solid fa-id-badge mr-1"></i> Volver a la ficha</a>
    <a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary" style="margin: 0; padding: 0.5rem 1.1rem; font-size: 0.88rem; font-weight: 600; text-decoration: none; border-radius: var(--radius);"><i class="fa-solid fa-arrow-left mr-1"></i> Volver al personal</a>
</div>
</div>
<?php if ($hasLayout): require dirname(__DIR__) . '/layout/footer.php'; else: ?></main></body></html><?php endif; ?>
