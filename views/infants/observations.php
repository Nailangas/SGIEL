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

    <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/observaciones">
        <input type="hidden" name="id" value="<?= (int) $infant['id_infante'] ?>">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <label for="observacion">Nueva observación pedagógica confidencial (máximo 2000 caracteres):</label>
        <textarea id="observacion" name="observacion" maxlength="2000" required style="min-height: 120px;"></textarea>
        <button type="submit" class="btn btn-accent"><i class="fa-solid fa-plus mr-1"></i> Registrar Observación</button>
    </form>
    <h2>Historial Evolutivo Registrado</h2>
    <?php foreach ($rows as $row): ?>
        <article>
            <p><?= escape($row['fecha_hora']) ?> — <?= escape($row['username']) ?></p>
            <p><?= nl2br(escape($row['observacion'])) ?></p>
        </article>
    <?php endforeach; ?>
    <?php if (empty($rows)): ?>
        <p><em>No hay observaciones pedagógicas registradas aún para este infante.</em></p>
    <?php endif; ?>
    <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
    <?php if ($page > 1): ?><a href="?id=<?= (int) $infant['id_infante'] ?>&amp;pagina=<?= $page - 1 ?>">Anterior</a><?php endif; ?>
    <?php if ($more): ?><a href="?id=<?= (int) $infant['id_infante'] ?>&amp;pagina=<?= $page + 1 ?>">Siguiente</a><?php endif; ?>
    </div>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
