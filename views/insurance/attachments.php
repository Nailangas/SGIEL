<?php
declare(strict_types=1);

$pageHeading = 'Adjuntos de póliza';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>
<main class="container" style="max-width: 980px; margin: 0 auto; padding: 1.5rem 1.25rem 2.5rem;">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 1rem; margin-bottom: 1.15rem;">
        <div>
            <h1 style="margin: 0; font-size: 1.5rem; font-weight: 700; color: var(--text);">Adjuntos de póliza #<?= (int)$policy ?></h1>
            <p style="margin: .35rem 0 0; color: var(--text-muted); font-size: .9rem;">PDF, JPG o PNG; hasta 5 MiB por archivo y 10 archivos por póliza. Adjuntos: <strong><?= count($attachments) ?>/10</strong>.</p>
        </div>
        <div style="display: flex; gap: .5rem; flex-wrap: wrap;">
            <a class="btn btn-secondary" href="<?= escape(BASE_PATH) ?>/seguros/incidencias?id=<?= (int)$policy ?>">Incidencias</a>
            <a class="btn btn-secondary" href="<?= escape(BASE_PATH) ?>/seguros">Volver a seguros</a>
        </div>
    </div>

    <section class="sgiel-card" style="margin-bottom: 1.25rem;">
        <h2 style="margin-top: 0; font-size: 1.05rem;">Subir nuevo comprobante</h2>
        <form method="post" enctype="multipart/form-data" action="<?= escape(BASE_PATH) ?>/seguros/adjuntos?id=<?= (int)$policy ?>" style="display: flex; flex-wrap: wrap; gap: .85rem; align-items: flex-end; margin: 0;">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <div style="flex: 1 1 280px;">
                <label for="evidence-file">Archivo</label>
                <input id="evidence-file" type="file" name="archivo" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" required aria-describedby="evidence-guidance evidence-status" style="margin-top: .35rem;">
                <p id="evidence-guidance" style="margin: .35rem 0;">PDF, JPG o PNG no vacío, hasta 5 MiB. Imágenes: hasta 12.000 píxeles por lado y 64 megapíxeles. El servidor verifica el archivo.</p>
                <p id="evidence-status" role="status" aria-live="polite" style="margin: .35rem 0;"></p>
                <img id="evidence-preview" alt="Vista previa del archivo seleccionado" hidden style="max-width: 100%; max-height: 240px; height: auto;">
            </div>
            <button type="submit" class="btn btn-primary" style="margin: 0;">Adjuntar</button>
        </form>
    </section>

    <section class="sgiel-card">
        <h2 style="margin-top: 0; font-size: 1.05rem;">Archivos registrados (<?= count($attachments) ?>)</h2>
        <?php if (empty($attachments)): ?>
            <p style="margin: 0; color: var(--text-muted); font-size: .9rem;">No hay archivos adjuntos para esta póliza.</p>
        <?php else: ?>
            <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: .6rem;">
                <?php foreach ($attachments as $attachment): ?>
                    <li style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .5rem; padding: .75rem .9rem; border-radius: 10px; border: 1px solid var(--border); background: var(--bg);">
                        <a href="<?= escape(BASE_PATH) ?>/seguros/adjuntos/descargar?id=<?= (int)$policy ?>&amp;adjunto=<?= (int)$attachment['id'] ?>" style="font-weight: 700;">
                            <i class="fa-solid fa-paperclip mr-1"></i> <?= escape($attachment['filename']) ?>
                        </a>
                        <span style="font-size: .84rem; color: var(--text-muted);">
                            <?= (int)$attachment['size'] ?> bytes — <?= escape($attachment['created_at']) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</main>
<script src="<?= escape(BASE_PATH) ?>/public/evidence-upload.js" defer></script>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
