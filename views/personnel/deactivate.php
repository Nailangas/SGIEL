<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php') && function_exists('currentUser') && (bool)currentUser();
if ($hasLayout) {
    $pageHeading = 'Baja de Personal Voluntario';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Baja de personal — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css"><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"><script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script><script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script></head><body class="operational-shell"><?php if (is_file(__DIR__ . '/../layout/particles.php')) require __DIR__ . '/../layout/particles.php'; ?><main>
<?php } ?>
<div style="margin-bottom: 1.25rem;">
    <a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-secondary">&larr; Volver a la ficha</a>
</div>

<div class="card" style="max-width: 820px; margin: 0 auto 2rem; background: var(--surface); padding: 1.75rem 2rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
    <div style="border-bottom: 2px solid var(--border-light); padding-bottom: 1rem; margin-bottom: 1.5rem;">
        <h1 style="margin: 0; color: var(--danger); font-size: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-user-xmark"></i> Dar de baja personal voluntario
            <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre baja lógica"></i><span class="sgiel-tooltip-content">La baja es lógica: desactiva el acceso web y fichaje conservando el historial de jornadas, asignaciones y liquidaciones.</span></span>
        </h1>
        <p style="margin: 0.35rem 0 0; font-size: 1.15rem; font-weight: 700; color: var(--text);">
            <?= escape($row['apellido'].', '.$row['nombre']) ?>
        </p>
    </div>

    <?php if($error!==''): ?><p role="alert" class="alert alert-danger"><?= escape($error) ?></p><?php endif; ?>

    <div style="background: var(--surface-alt); padding: 0.85rem 1.15rem; border-radius: var(--radius); margin-bottom: 1.5rem; border: 1px solid var(--border);">
        <p style="margin: 0; color: var(--text-muted); font-size: 0.9rem;">Se conservará el historial. Se deshabilitará el acceso asociado y la elegibilidad del PIN, sin borrar sus datos.</p>
    </div>

    <div class="card" style="background: var(--surface); border: 1px solid var(--border); padding: 1.25rem; border-radius: var(--radius); margin-bottom: 1.5rem;">
        <h2 style="margin: 0 0 0.75rem; font-size: 1.15rem; color: var(--primary); display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-door-open"></i> Salas y turnos que requieren reemplazo
        </h2>
        <ul style="margin: 0; padding-left: 1.25rem;">
            <?php foreach($row['assignments'] as $a): ?>
                <li style="margin-bottom: 0.35rem;" data-iso="<?= escape($a['fecha_asignacion']) ?>" title="<?= escape($a['fecha_asignacion']) ?>"><?= escape($a['nombre_espacio'].' — '.format_date_ar($a['fecha_asignacion']).' — '.$a['turno']) ?></li>
            <?php endforeach; ?>
            <?php if(empty($row['assignments'])): ?>
                <li style="color: var(--text-muted); list-style: none; margin-left: -1.25rem;">No registra salas asignadas pendientes.</li>
            <?php endif; ?>
        </ul>
    </div>

    <?php if($row['jornadas']): ?>
        <p role="alert" class="alert alert-warning" style="margin-bottom: 1.5rem;">
            <i class="fa-solid fa-triangle-exclamation mr-1"></i>
            El colaborador registra jornadas abiertas o pendientes de liquidación esta semana. Podés cancelar para revisarlas o confirmar conservando las horas para el cierre semanal.
        </p>
    <?php endif; ?>

    <form method="post" action="<?= escape(BASE_PATH) ?>/personal/baja">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int)$row['id_voluntario'] ?>">
        <input type="hidden" name="snapshot" value="<?= escape(PersonnelDeactivation::snapshot($row)) ?>">

        <label style="font-weight: 600; font-size: 0.9rem; margin-bottom: 1rem;">Motivo de la desvinculación
            <input name="motivo" value="<?= escape(is_string($formReason ?? null) ? $formReason : '') ?>" maxlength="500" placeholder="Motivo explícito del cese de actividades..." required>
        </label>

        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; margin: 1.25rem 0; font-weight: 500;">
            <input type="checkbox" name="confirmar" value="1" required>
            Revisé las advertencias y confirmo la baja lógica
        </label>

        <div style="display: flex; gap: 0.75rem; justify-content: flex-end; align-items: center; margin-top: 1.5rem;">
            <a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-danger" style="background-color: var(--danger); color: #ffffff;">Confirmar Baja Lógica</button>
        </div>
    </form>
</div>
<?php if ($hasLayout): require dirname(__DIR__) . '/layout/footer.php'; else: ?></main></body></html><?php endif; ?>