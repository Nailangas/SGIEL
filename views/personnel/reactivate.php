<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php') && function_exists('currentUser') && (bool)currentUser();
if ($hasLayout) {
    $pageHeading = 'Reactivar Personal Voluntario';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Reactivar personal — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css"><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"><script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script><script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script></head><body class="operational-shell"><?php if (is_file(__DIR__ . '/../layout/particles.php')) require __DIR__ . '/../layout/particles.php'; ?><main>
<?php } ?>
<div style="margin-bottom: 1.25rem;">
    <a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-secondary">&larr; Volver a la ficha</a>
</div>

<div class="card" style="max-width: 820px; margin: 0 auto 2rem; background: var(--surface); padding: 1.75rem 2rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
    <div style="border-bottom: 2px solid var(--border-light); padding-bottom: 1rem; margin-bottom: 1.5rem;">
        <h1 style="margin: 0; color: var(--primary); font-size: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-user-check"></i> Reactivar personal voluntario
            <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre reactivación"></i><span class="sgiel-tooltip-content">Habilita nuevamente al colaborador inactivo para recibir asignaciones y fichar en terminal con su historial preservado.</span></span>
        </h1>
        <p style="margin: 0.35rem 0 0; font-size: 1.15rem; font-weight: 700; color: var(--text);">
            <?= escape($row['apellido'].', '.$row['nombre']) ?>
        </p>
        <p style="margin: 0.25rem 0 0; font-size: 0.88rem; color: var(--text-muted);">
            DNI <?= escape((string)$row['dni']) ?> · <?= escape((string)$row['funcion_operativa']) ?>
        </p>
    </div>

    <?php if($error!==''): ?><p role="alert" class="alert alert-danger"><?= escape($error) ?></p><?php endif; ?>

    <div style="background: var(--surface-alt); padding: 0.85rem 1.15rem; border-radius: var(--radius); margin-bottom: 1.5rem; border: 1px solid var(--border);">
        <p style="margin: 0; color: var(--text-muted); font-size: 0.9rem; line-height: 1.45;">
            El colaborador volverá a figurar como <strong>Activo</strong> en la nómina y habilitará su PIN de fichaje previo conservando todo su historial.
            <?php if (!empty($row['id_usuario'])): ?>
                También se reactivará su cuenta web asociada (<strong>@<?= escape((string)($row['username'] ?? '')) ?></strong>).
            <?php endif; ?>
        </p>
    </div>

    <form method="post" action="<?= escape(BASE_PATH) ?>/personal/reactivar">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int)$row['id_voluntario'] ?>">
        <input type="hidden" name="snapshot" value="<?= escape(PersonnelReactivation::snapshot($row)) ?>">

        <label style="font-weight: 600; font-size: 0.9rem; margin-bottom: 1rem;">Motivo de la reactivación
            <input name="motivo" value="<?= escape(is_string($formReason ?? null) ? $formReason : '') ?>" maxlength="500" placeholder="Motivo de la reincorporación o alta nuevamente en nómina..." required>
        </label>

        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; margin: 1.25rem 0; font-weight: 500;">
            <input type="checkbox" name="confirmar" value="1" required>
            Confirmo la reactivación lógica del colaborador en el sistema
        </label>

        <div style="display: flex; gap: 0.75rem; justify-content: flex-end; align-items: center; margin-top: 1.5rem;">
            <a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary" style="background-color: #1E4D2B; color: #ffffff;">Confirmar Reactivación</button>
        </div>
    </form>
</div>
<?php if ($hasLayout): require dirname(__DIR__) . '/layout/footer.php'; else: ?></main></body></html><?php endif; ?>
