<?php $pageHeading = 'Adjuntos de póliza'; require dirname(__DIR__) . '/layout/header.php'; require dirname(__DIR__) . '/layout/nav.php'; ?>
<main>
    <h1>Adjuntos de póliza #<?= (int)$policy ?></h1>
    <p><a href="<?= escape(BASE_PATH) ?>/seguros">Volver a seguros</a></p>
    <p>PDF, JPG o PNG; hasta 5 MiB por archivo y 10 archivos por póliza. Adjuntos: <?= count($attachments) ?>/10.</p>
    <form method="post" enctype="multipart/form-data" action="<?= escape(BASE_PATH) ?>/seguros/adjuntos?id=<?= (int)$policy ?>">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <label>Archivo <input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png" required></label>
        <button type="submit">Adjuntar</button>
    </form>
    <ul>
        <?php foreach ($attachments as $attachment): ?>
            <li><a href="<?= escape(BASE_PATH) ?>/seguros/adjuntos/descargar?id=<?= (int)$policy ?>&amp;adjunto=<?= (int)$attachment['id'] ?>"><?= escape($attachment['filename']) ?></a> — <?= (int)$attachment['size'] ?> bytes — <?= escape($attachment['created_at']) ?></li>
        <?php endforeach; ?>
    </ul>
</main>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
