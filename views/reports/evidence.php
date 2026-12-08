<?php $pageHeading='Evidencias'; require dirname(__DIR__).'/layout/header.php'; require dirname(__DIR__).'/layout/nav.php'; ?>
<main>
    <h1>Evidencias del informe #<?= (int)$id ?></h1>
    <p>Selección manual de referencias. No se incorpora al PDF ni se envía a IA; el anexo está pendiente.</p>
    <p>Una reapertura comienza con una selección vacía; la selección aprobada anterior se conserva.</p>
    <p><a href="<?= escape(BASE_PATH) ?>/memoria-anual">Volver a informes</a></p>
    <?php $editable=$snapshot['status']==='Borrador Preliminar'; ?>
    <?php if (!$editable): ?><p>Informe no editable: selección de solo lectura.</p><?php endif; ?>
    <?php if (($error ?? null)==='invalid'): ?><p>Selección inválida; revisá los adjuntos y volvé a guardar.</p><?php endif; ?>
    <?php if (($error ?? null)==='conflict'): ?><p>El informe o la selección cambió. Revisá la selección enviada y la selección guardada actual antes de guardar explícitamente de nuevo.</p><?php endif; ?>
    <h2>Archivos subidos al informe</h2>
    <p>La selección es manual; el anexo PDF está pendiente y los archivos no se envían a IA. Un PDF seleccionado se tratará como documento de un anexo futuro, no se concatenan sus bytes.</p>
    <?php if (($directError ?? null)==='invalid'): ?><p>Selección inválida; revisá los adjuntos y volvé a guardar.</p><?php endif; ?>
    <?php if (($directError ?? null)==='conflict'): ?><p>El informe o la selección cambió. Revisá la selección enviada y la selección guardada actual antes de guardar explícitamente de nuevo.</p><?php endif; ?>
    <?php if ($editable && $directSnapshot !== null): ?>
    <form method="post" action="<?= escape(BASE_PATH) ?>/memoria-anual/adjuntos/seleccionar?id=<?= (int)$id ?>">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="direct_report_token" value="<?= escape($directSnapshot['report_token']) ?>">
        <input type="hidden" name="direct_selection_token" value="<?= escape($directSnapshot['selection_token']) ?>">
    <?php endif; ?>
    <ul>
    <?php foreach ($directAttachments as $direct): $stored=$directSnapshot !== null && in_array((int)$direct['id'],$directSnapshot['selected'],true); $chosen=$editable && $directSubmitted!==null ? in_array((int)$direct['id'],$directSubmittedIds,true) : $stored; ?>
        <li><?php if ($editable && $directSnapshot !== null): ?><label><input type="checkbox" name="direct_adjuntos[]" value="<?= (int)$direct['id'] ?>" <?= $chosen ? 'checked' : '' ?>> Seleccionar para anexo</label> — <?php endif; ?><a href="<?= escape(BASE_PATH) ?>/memoria-anual/evidencias/descargar?id=<?= (int)$id ?>&amp;adjunto=<?= (int)$direct['id'] ?>"><?= escape($direct['filename']) ?></a> — <?= (int)$direct['size'] ?> bytes — <?= escape($direct['created_at']) ?> — <?= $stored ? 'seleccionado para anexo pendiente' : 'no incluido' ?><?php if (($directError ?? null)==='conflict'): ?> — Guardado actualmente: <?= $stored ? 'sí' : 'no' ?><?php endif; ?></li>
    <?php endforeach; ?>
    </ul>
    <?php if ($editable && $directSnapshot !== null): ?><button type="submit">Guardar selección de archivos</button></form><?php endif; ?>
    <?php if ($editable): ?>
        <form method="post" enctype="multipart/form-data" action="<?= escape(BASE_PATH) ?>/memoria-anual/evidencias/adjuntar?id=<?= (int)$id ?>">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <input type="hidden" name="report_token" value="<?= escape($snapshot['report_token']) ?>">
            <label>Archivo PDF, JPG o PNG (máximo 5 MiB) <input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png" required></label>
            <button type="submit">Subir archivo</button>
        </form>
        <form method="post" action="<?= escape(BASE_PATH) ?>/memoria-anual/evidencias?id=<?= (int)$id ?>">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <input type="hidden" name="report_token" value="<?= escape($snapshot['report_token']) ?>">
            <input type="hidden" name="selection_token" value="<?= escape($snapshot['selection_token']) ?>">
    <?php endif; ?>
    <ul>
    <?php foreach ($attachments as $row): $p=$row['policy']; $a=$row['attachment']; $stored=in_array((int)$a['id'],$snapshot['selected'],true); $selected=$editable && $submitted!==null ? in_array((int)$a['id'],$submittedIds,true) : $stored; ?>
        <?php if ($editable || $selected): ?>
            <li>
                <?php if ($editable): ?><label><input type="checkbox" name="adjuntos[]" value="<?= (int)$a['id'] ?>" <?= $selected ? 'checked' : '' ?>> Seleccionar</label><?php endif; ?>
                <?= escape($p['tipo_cobertura'].' — '.$p['compania_aseguradora'].' — '.$p['numero_poliza']) ?>:
                <a href="<?= escape(BASE_PATH) ?>/seguros/adjuntos/descargar?id=<?= (int)$p['id_poliza'] ?>&amp;adjunto=<?= (int)$a['id'] ?>"><?= escape($a['filename']) ?></a>
                — <?= (int)$a['size'] ?> bytes — <?= escape($a['created_at']) ?>
                <?php if (($error ?? null)==='conflict'): ?> — Guardado actualmente: <?= $stored ? 'sí' : 'no' ?><?php endif; ?>
            </li>
        <?php endif; ?>
    <?php endforeach; ?>
    </ul>
    <?php if ($editable): ?><button type="submit">Guardar selección</button></form><?php endif; ?>
</main>
<?php require dirname(__DIR__).'/layout/footer.php'; ?>
