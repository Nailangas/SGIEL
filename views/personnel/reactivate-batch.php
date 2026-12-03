<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Reactivar personal — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body class="operational-shell"><main>
    <h1>Reactivar personal voluntario</h1>
    <p role="alert"><?= escape($error) ?></p>
    <?php if ($allInactive): ?>
        <p>Todos los colaboradores inactivos. La lista de inactivos puede cambiar antes de confirmar.</p>
    <?php else: ?>
        <p>Seleccionados: <?= count($ids) ?> — IDs: <?= escape(implode(', ', $ids)) ?></p>
    <?php endif; ?>
    <p>Revisá el motivo y la selección, y confirmá nuevamente antes de continuar.</p>
    <form method="post" action="<?= escape(BASE_PATH) ?>/personal/reactivar-lote">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <?php if ($allInactive): ?>
            <input type="hidden" name="todos" value="1">
        <?php else: foreach ($ids as $id): ?>
            <input type="hidden" name="ids[]" value="<?= (int)$id ?>">
        <?php endforeach; endif; ?>
        <label>Motivo de la reactivación
            <input name="motivo" value="<?= escape($formReason) ?>" maxlength="500" required>
        </label>
        <label><input type="checkbox" name="confirmar" value="1" required> Confirmo nuevamente la reactivación</label>
        <a href="<?= escape(BASE_PATH) ?>/personal?estado=0">Cancelar</a>
        <button type="submit">Confirmar reactivación</button>
    </form>
</main></body></html>
