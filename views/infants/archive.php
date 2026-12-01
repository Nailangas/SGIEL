<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php') && function_exists('currentUser') && (bool)currentUser();
if ($hasLayout) {
    $pageHeading = 'Dar de baja matrícula';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Baja de matrícula — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css"><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"><script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script><script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script></head><body class="operational-shell"><?php if (is_file(__DIR__ . '/../layout/particles.php')) require __DIR__ . '/../layout/particles.php'; ?><main>
<?php } ?>
<div class="card" style="max-width: 560px; margin: 1.5rem auto; border: 1.5px solid var(--border); border-top: 5px solid var(--danger); border-radius: var(--radius-lg); padding: 2rem 2.25rem; box-shadow: var(--shadow); background: var(--surface);">
<h1 style="color: var(--danger); font-size: 1.4rem; font-weight: 800; margin: 0 0 0.5rem; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-user-xmark" style="color: var(--danger);"></i> Dar de baja matrícula <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre baja de matrícula"></i><span class="sgiel-tooltip-content">Libera el cupo de la salita y conserva el historial del infante. Si no mantiene otra matrícula vigente, pasa a Baja Lógica.</span></span></h1>
<p style="color: var(--text-muted); font-size: 0.88rem; margin: 0 0 1.25rem;">La matrícula se archivará sin eliminar el legajo ni su historial.</p>
<?php if (!$enrollments): ?><p style="color: var(--text-muted);">No hay matrículas vigentes.</p><?php else: ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/infantes/baja">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<input type="hidden" name="id_infante" value="<?= (int)$id ?>">
<div style="display: flex; flex-direction: column; gap: 1rem; margin-bottom: 1.25rem;">
<label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Matrícula <select name="id_matricula" required style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background-color: var(--surface); color: var(--text);"><option value="">Seleccionar</option>
<?php foreach ($enrollments as $row): ?><option value="<?= (int)$row['id_matricula'] ?>"><?= (int)$row['id_matricula'] ?> — <?= (int)$row['ciclo_lectivo'] ?> — <?= escape($row['nombre_espacio']) ?></option><?php endforeach; ?>
</select></label>
<label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 500; font-size: 0.88rem; color: var(--text); cursor: pointer;"><input type="checkbox" name="confirmar" value="1" required style="width: 18px; height: 18px; accent-color: var(--danger);"> Confirmo la baja lógica de la matrícula seleccionada.</label>
</div>
<div style="display: flex; gap: 0.65rem; flex-wrap: wrap;"><button type="submit" class="btn btn-danger" style="flex: 1 1 200px; padding: 0.75rem 1rem; font-weight: 700; margin: 0;">Dar de baja</button><a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int)$id ?>" class="btn btn-secondary" style="margin: 0; padding: 0.75rem 1.2rem; display: inline-flex; align-items: center; justify-content: center;">Cancelar</a></div></form><?php endif; ?>
<div style="margin-top: 1.25rem; text-align: center;"><a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int)$id ?>" class="btn btn-secondary" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;"><i class="fa-solid fa-arrow-left mr-1"></i> Volver al legajo</a></div>
</div>
<?php if ($hasLayout): require dirname(__DIR__) . '/layout/footer.php'; else: ?></main></body></html><?php endif; ?>
