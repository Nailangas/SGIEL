<?php
declare(strict_types=1);

$pageHeading = 'Evidencias';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';

$editable = $snapshot['status'] === 'Borrador Preliminar';
$reportRouteBase = str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/secretario-redactor') ? '/secretario-redactor' : '/memoria-anual';
?>
<main class="container" style="max-width: 1060px; margin: 0 auto; padding: 1.5rem 1.25rem 2.5rem;">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 1rem; margin-bottom: 1.15rem;">
        <div>
            <h1 style="margin: 0; font-size: 1.5rem; font-weight: 700; color: var(--text);">Evidencias del informe #<?= (int)$id ?></h1>
            <p style="margin: .35rem 0 0; color: var(--text-muted); font-size: .9rem;">Selección manual de referencias. No se incorpora al PDF ni se envía a IA; el anexo está pendiente.</p>
            <p style="margin: .2rem 0 0; color: var(--text-muted); font-size: .85rem;">Una reapertura comienza con una selección vacía; la selección aprobada anterior se conserva.</p>
        </div>
        <a class="btn btn-secondary" href="<?= escape(BASE_PATH . $reportRouteBase) ?>">Volver a informes</a>
    </div>

    <?php if (!$editable): ?><p class="alert alert-warning" role="status">Informe no editable: selección de solo lectura.</p><?php endif; ?>
    <?php if (($error ?? null) === 'invalid'): ?><p class="alert alert-danger" role="alert">Selección inválida; revisá los adjuntos y volvé a guardar.</p><?php endif; ?>
    <?php if (($error ?? null) === 'conflict'): ?><p class="alert alert-danger" role="alert">El informe o la selección cambió. Revisá la selección enviada y la selección guardada actual antes de guardar explícitamente de nuevo.</p><?php endif; ?>

    <section class="sgiel-card" style="margin-bottom: 1.25rem;">
        <h2 style="margin-top: 0; font-size: 1.1rem;">Archivos subidos al informe</h2>
        <p style="color: var(--text-muted); font-size: .88rem;">La selección es manual; el anexo PDF está pendiente y los archivos no se envían a IA. Un PDF seleccionado se tratará como documento de un anexo futuro, no se concatenan sus bytes.</p>
        <?php if (($directError ?? null) === 'invalid'): ?><p class="alert alert-danger" role="alert">Selección inválida; revisá los adjuntos y volvé a guardar.</p><?php endif; ?>
        <?php if (($directError ?? null) === 'conflict'): ?><p class="alert alert-danger" role="alert">El informe o la selección cambió. Revisá la selección enviada y la selección guardada actual antes de guardar explícitamente de nuevo.</p><?php endif; ?>

        <?php if ($editable && $directSnapshot !== null): ?>
        <form method="post" action="<?= escape(BASE_PATH . $reportRouteBase) ?>/adjuntos/seleccionar?id=<?= (int)$id ?>">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <input type="hidden" name="direct_report_token" value="<?= escape($directSnapshot['report_token']) ?>">
            <input type="hidden" name="direct_selection_token" value="<?= escape($directSnapshot['selection_token']) ?>">
        <?php endif; ?>
        <ul style="list-style: none; padding: 0; margin: 0 0 1rem; display: flex; flex-direction: column; gap: .55rem;">
        <?php foreach ($directAttachments as $direct): $stored = $directSnapshot !== null && in_array((int)$direct['id'], $directSnapshot['selected'], true); $chosen = $editable && $directSubmitted !== null ? in_array((int)$direct['id'], $directSubmittedIds, true) : $stored; ?>
            <li style="padding: .65rem .85rem; border-radius: 10px; border: 1px solid var(--border); background: var(--bg); font-size: .9rem; color: var(--text);">
                <?php if ($editable && $directSnapshot !== null): ?><label style="display: inline-flex; align-items: center; gap: .35rem; margin: 0;"><input type="checkbox" name="direct_adjuntos[]" value="<?= (int)$direct['id'] ?>" <?= $chosen ? 'checked' : '' ?>> Seleccionar para anexo</label> — <?php endif; ?><a href="<?= escape(BASE_PATH . $reportRouteBase) ?>/evidencias/descargar?id=<?= (int)$id ?>&amp;adjunto=<?= (int)$direct['id'] ?>"><?= escape($direct['filename']) ?></a> — <?= (int)$direct['size'] ?> bytes — <?= escape($direct['created_at']) ?> — <?= $stored ? 'seleccionado para anexo pendiente' : 'no incluido' ?><?php if (($directError ?? null) === 'conflict'): ?> — Guardado actualmente: <?= $stored ? 'sí' : 'no' ?><?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ul>
        <?php if ($editable && $directSnapshot !== null): ?><button type="submit" class="btn btn-primary" style="margin-bottom: 1rem;">Guardar selección de archivos</button></form><?php endif; ?>

        <?php if ($editable): ?>
            <form method="post" enctype="multipart/form-data" action="<?= escape(BASE_PATH . $reportRouteBase) ?>/evidencias/adjuntar?id=<?= (int)$id ?>" style="display: flex; flex-wrap: wrap; gap: .75rem; align-items: flex-end; padding-top: .85rem; border-top: 1px dashed var(--border);">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <input type="hidden" name="report_token" value="<?= escape($snapshot['report_token']) ?>">
                <label style="flex: 1 1 280px; margin: 0;">Archivo PDF, JPG o PNG (máximo 5 MiB) <input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png" required style="margin-top: .35rem;"></label>
                <button type="submit" class="btn btn-secondary" style="margin: 0;">Subir archivo</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="sgiel-card">
        <h2 style="margin-top: 0; font-size: 1.1rem;">Adjuntos de pólizas de seguro</h2>
        <?php if ($editable): ?>
            <form method="post" action="<?= escape(BASE_PATH . $reportRouteBase) ?>/evidencias?id=<?= (int)$id ?>">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <input type="hidden" name="report_token" value="<?= escape($snapshot['report_token']) ?>">
                <input type="hidden" name="selection_token" value="<?= escape($snapshot['selection_token']) ?>">
        <?php endif; ?>
        <ul style="list-style: none; padding: 0; margin: 0 0 1rem; display: flex; flex-direction: column; gap: .55rem;">
        <?php foreach ($attachments as $row): $p = $row['policy']; $a = $row['attachment']; $stored = in_array((int)$a['id'], $snapshot['selected'], true); $selected = $editable && $submitted !== null ? in_array((int)$a['id'], $submittedIds, true) : $stored; ?>
            <?php if ($editable || $selected): ?>
                <li style="padding: .65rem .85rem; border-radius: 10px; border: 1px solid var(--border); background: var(--bg); font-size: .9rem; color: var(--text);">
                    <?php if ($editable): ?><label style="display: inline-flex; align-items: center; gap: .35rem; margin: 0;"><input type="checkbox" name="adjuntos[]" value="<?= (int)$a['id'] ?>" <?= $selected ? 'checked' : '' ?>> Seleccionar</label> <?php endif; ?>
                    <?= escape($p['tipo_cobertura'] . ' — ' . $p['compania_aseguradora'] . ' — ' . $p['numero_poliza']) ?>:
                    <a href="<?= escape(BASE_PATH) ?>/seguros/adjuntos/descargar?id=<?= (int)$p['id_poliza'] ?>&amp;adjunto=<?= (int)$a['id'] ?>"><?= escape($a['filename']) ?></a>
                    — <?= (int)$a['size'] ?> bytes — <?= escape($a['created_at']) ?>
                    <?php if (($error ?? null) === 'conflict'): ?> — Guardado actualmente: <?= $stored ? 'sí' : 'no' ?><?php endif; ?>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
        </ul>
        <?php if ($editable): ?><button type="submit" class="btn btn-primary">Guardar selección</button></form><?php endif; ?>
    </section>
</main>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
