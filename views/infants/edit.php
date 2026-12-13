<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php') && function_exists('currentUser') && (bool)currentUser();
if ($hasLayout) {
    $pageHeading = 'Modificar Datos de Infante';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Modificar infante — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css"><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"><script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script><script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script></head>
<body class="operational-shell"><?php if (is_file(__DIR__ . '/../layout/particles.php')) require __DIR__ . '/../layout/particles.php'; ?><main>
<?php } ?>
<div class="card" style="max-width: 620px; margin: 1.25rem auto; border: 1.5px solid var(--border); border-top: 5px solid var(--primary); border-radius: var(--radius-lg); padding: 2rem 2.25rem; box-shadow: var(--shadow); background: var(--surface);">
    <h1 style="color: var(--primary); font-size: 1.45rem; font-weight: 800; margin-top: 0;">Modificar datos de infante <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre edición de infante"></i><span class="sgiel-tooltip-content">Actualizá DNI, fecha de nacimiento, tutor o escuela contraturno sin alterar matrículas ni historial clínico.</span></span></h1>
    <div style="margin-bottom: 1.5rem; display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int) $row['id_infante'] ?>" class="btn btn-secondary" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;"><i class="fa-solid fa-arrow-left mr-1"></i> Volver al legajo</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn btn-secondary" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;">Buscar infante</a>
    </div>
    <p id="dni-display-help">El DNI tiene 8 dígitos; los puntos son solo visuales.</p>
    <script src="<?= escape(BASE_PATH) ?>/public/js/dni-display.js"></script>
    <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/editar">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int) $row['id_infante'] ?>">
        <div style="display: flex; flex-direction: column; gap: 1rem; margin-bottom: 1.5rem;">
        <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">DNI <input type="text" name="dni" data-dni-display aria-describedby="dni-display-help" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." required value="<?= escape($row['dni']) ?>" style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background-color: var(--surface); color: var(--text);"></label>
        <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Nombre <input name="nombre" required maxlength="80" value="<?= escape($row['nombre']) ?>" style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background-color: var(--surface); color: var(--text);"></label>
        <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Apellido <input name="apellido" required maxlength="80" value="<?= escape($row['apellido']) ?>" style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background-color: var(--surface); color: var(--text);"></label>
        <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Fecha de nacimiento <input type="date" name="fecha_nacimiento" max="<?= escape(InfantBirthDate::today()) ?>" required value="<?= escape($row['fecha_nacimiento']) ?>" style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background-color: var(--surface); color: var(--text);"></label>
        <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Escuela contraturno <input name="escuela_contra_turno" maxlength="100" value="<?= escape($row['escuela_contra_turno'] ?? '') ?>" style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background-color: var(--surface); color: var(--text);"></label>
        <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Tutor responsable <select style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background-color: var(--surface); color: var(--text);" name="id_tutor" required>
            <?php foreach ($tutors as $tutor): ?>
                <option value="<?= (int) $tutor['id_tutor'] ?>" <?= (int) $tutor['id_tutor'] === (int) $row['id_tutor'] ? 'selected' : '' ?>><?= escape($tutor['apellido'] . ', ' . $tutor['nombre'] . ' (DNI ' . $tutor['dni'] . ')') ?></option>
            <?php endforeach; ?>
        </select></label>
        </div>
        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
            <button type="submit" class="btn btn-accent" style="flex: 1 1 200px; padding: 0.75rem; font-size: 1rem; font-weight: 700; margin: 0;">Guardar</button>
            <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int) $row['id_infante'] ?>" class="btn btn-secondary" style="margin: 0; padding: 0.75rem 1.2rem; display: inline-flex; align-items: center; justify-content: center;">Cancelar</a>
        </div>
    </form>
</div>
<?php if ($hasLayout): require dirname(__DIR__) . '/layout/footer.php'; else: ?></main></body></html><?php endif; ?>
