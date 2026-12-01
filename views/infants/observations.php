<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Observaciones Pedagógicas y Seguimiento Evolutivo (CU-24)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Observaciones Pedagógicas — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
<h1>Observaciones pedagógicas</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>
<div style="background: var(--surface-alt); padding: 1rem 1.25rem; border-radius: var(--radius); margin-bottom: 1.5rem; border: 1.5px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
    <p style="margin: 0; font-weight: 700; color: var(--primary); font-size: 1.05rem;">
        <i class="fa-solid fa-child mr-1"></i> Infante: <?= escape($infant['apellido'] . ', ' . $infant['nombre']) ?>
    </p>
    <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int) $infant['id_infante'] ?>" class="btn btn-secondary" style="margin: 0; font-size: 0.85rem;">&larr; Volver al legajo</a>
</div>

<div class="card" style="background: var(--surface); border: 1.5px solid var(--border); border-top: 4px solid var(--accent); border-radius: var(--radius-lg); padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm);">
    <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/observaciones">
        <input type="hidden" name="id" value="<?= (int) $infant['id_infante'] ?>">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <label for="observacion" style="display: block; font-weight: 700; color: var(--accent); margin-bottom: 0.5rem; font-size: 0.95rem;">Nueva observación pedagógica confidencial (máximo 2000 caracteres):</label>
        <textarea id="observacion" name="observacion" maxlength="2000" required style="width: 100%; min-height: 120px; padding: 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; margin-bottom: 1rem; background: var(--surface); color: var(--text);"></textarea>
        <button type="submit" class="btn btn-accent" style="background-color: var(--accent); color: #ffffff; padding: 0.65rem 1.5rem; font-weight: 700; border: none; border-radius: var(--radius); cursor: pointer;"><i class="fa-solid fa-plus mr-1"></i> Registrar Observación</button>
    </form>
</div>

<div class="card" style="background: var(--surface); border: 1.5px solid var(--border); border-top: 4px solid var(--primary); border-radius: var(--radius-lg); padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm);">
    <h2 style="color: var(--primary); margin: 0 0 1rem; font-size: 1.25rem;"><i class="fa-solid fa-clock-rotate-left mr-1"></i> Historial Evolutivo Registrado <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre observaciones pedagógicas"></i><span class="sgiel-tooltip-content">Las observaciones pedagógicas son append-only (no se editan ni borran) y registran autor y fecha exacta.</span></span></h2>
    <?php foreach ($rows as $row): ?>
        <article style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 1rem 1.25rem; margin-bottom: 0.75rem;">
            <p><span data-iso="<?= escape($row['fecha_hora']) ?>" title="<?= escape($row['fecha_hora']) ?>"><i class="fa-regular fa-clock mr-1 text-purple-600"></i> <?= escape(format_datetime_ar($row['fecha_hora'])) ?></span> — <strong><?= escape($row['username']) ?></strong></p>
            <p><?= nl2br(escape($row['observacion'])) ?></p>
        </article>
    <?php endforeach; ?>
    <?php if (empty($rows)): ?>
        <p style="color: var(--text-muted); margin: 0;"><em>No hay observaciones pedagógicas registradas aún para este infante.</em></p>
    <?php endif; ?>
    <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
    <?php if ($page > 1): ?><a href="?id=<?= (int) $infant['id_infante'] ?>&amp;pagina=<?= $page - 1 ?>" class="btn btn-secondary" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;">Anterior</a><?php endif; ?>
    <?php if ($more): ?><a href="?id=<?= (int) $infant['id_infante'] ?>&amp;pagina=<?= $page + 1 ?>" class="btn btn-secondary" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;">Siguiente</a><?php endif; ?>
    </div>
</div>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
