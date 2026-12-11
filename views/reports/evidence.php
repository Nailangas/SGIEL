<?php
declare(strict_types=1);

$pageHeading = 'Evidencias';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';

$editable = $snapshot['status'] === 'Borrador Preliminar';
$reportRouteBase = str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/redactor-asistente') ? '/redactor-asistente' : (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/secretario-redactor') ? '/secretario-redactor' : '/memoria-anual');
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

    <?php
    $imageWeeks = [1 => [], 2 => [], 3 => [], 4 => [], 5 => []];
    $totalImages = 0;
    foreach ($directAttachments as $direct) {
        $mime = strtolower((string)($direct['mime'] ?? ''));
        $fname = strtolower((string)($direct['filename'] ?? ''));
        $isImg = in_array($mime, ['image/jpeg', 'image/jpg', 'image/png'], true) || (bool)preg_match('/\.(jpe?g|png)$/i', $fname);
        if (!$isImg) {
            continue;
        }
        $ts = strtotime((string)($direct['created_at'] ?? '')) ?: time();
        $day = (int)date('j', $ts);
        $week = min(5, max(1, (int)ceil($day / 7)));
        $imageWeeks[$week][] = $direct;
        ++$totalImages;
    }
    ?>
    <section class="sgiel-card" style="margin-bottom: 1.25rem;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.5rem;">
            <h2 style="margin: 0; font-size: 1.1rem;">Galería Semanal EXIF (Semanas 1 a 5)</h2>
            <span class="badge badge-info">Auto-agrupamiento por fecha EXIF / carga</span>
        </div>
        <p style="color: var(--text-muted); font-size: .86rem; margin-top: 0;">Las imágenes JPG/PNG adjuntas al informe se agrupan automáticamente por semana del mes (Semanas 1–5) leyendo el metadato EXIF <code>DateTimeOriginal</code> cuando está disponible.</p>
        <?php if ($totalImages === 0): ?>
            <p style="color: var(--text-muted); font-size: .86rem; margin: 0;">Todavía no hay imágenes JPG/PNG adjuntas en este informe.</p>
        <?php else: ?>
            <div id="sgiel-exif-gallery" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 0.85rem;">
                <?php for ($w = 1; $w <= 5; $w++): ?>
                    <div class="exif-week-col" data-week="<?= $w ?>" style="border: 1px solid var(--border); border-radius: 10px; padding: 0.7rem; background: var(--bg);">
                        <div style="font-weight: 800; font-size: 0.84rem; color: var(--primary); margin-bottom: 0.55rem; display: flex; justify-content: space-between;">
                            <span>Semana <?= $w ?></span>
                            <span class="exif-week-count" style="color: var(--text-muted); font-weight: 600;"><?= count($imageWeeks[$w]) ?></span>
                        </div>
                        <div class="exif-week-items" style="display: flex; flex-direction: column; gap: 0.55rem;">
                            <?php foreach ($imageWeeks[$w] as $img): $imgUrl = BASE_PATH . $reportRouteBase . '/evidencias/descargar?id=' . (int)$id . '&adjunto=' . (int)$img['id']; ?>
                                <figure class="exif-photo-card" data-img-url="<?= escape($imgUrl) ?>" data-mime="<?= escape((string)($img['mime'] ?? '')) ?>" style="margin: 0; border: 1px solid var(--border); border-radius: 8px; overflow: hidden; background: var(--surface);">
                                    <a href="<?= escape($imgUrl) ?>" target="_blank" rel="noopener">
                                        <img src="<?= escape($imgUrl) ?>" alt="<?= escape($img['filename']) ?>" loading="lazy" style="width: 100%; height: 105px; object-fit: cover; display: block;">
                                    </a>
                                    <figcaption style="padding: 0.4rem 0.5rem; font-size: 0.74rem; color: var(--text); line-height: 1.35;">
                                        <div style="font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= escape($img['filename']) ?></div>
                                        <div class="exif-meta-line" style="color: var(--text-muted); margin-top: 0.15rem;">Fecha subida: <?= escape(substr((string)$img['created_at'], 0, 10)) ?></div>
                                    </figcaption>
                                </figure>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>
            <script>
            (function() {
                function parseExifDate(buffer) {
                    var view = new DataView(buffer);
                    if (view.byteLength < 12 || view.getUint16(0, false) !== 0xFFD8) return null;
                    var offset = 2;
                    while (offset + 4 < view.byteLength) {
                        var marker = view.getUint16(offset, false);
                        offset += 2;
                        if (marker === 0xFFE1) {
                            if (view.getUint32(offset + 2, false) !== 0x45786966) return null;
                            var tiff = offset + 8;
                            var little = view.getUint16(tiff, false) === 0x4949;
                            var ifd0 = tiff + view.getUint32(tiff + 4, little);
                            var readAscii = function(off, len) {
                                var s = '';
                                for (var i = 0; i < len - 1 && off + i < view.byteLength; i++) {
                                    var c = view.getUint8(off + i);
                                    if (c === 0) break;
                                    s += String.fromCharCode(c);
                                }
                                return s;
                            };
                            var scanIfd = function(dirOff) {
                                if (dirOff + 2 > view.byteLength) return { date: null, exifIfd: null };
                                var count = view.getUint16(dirOff, little), foundDate = null, exifIfd = null;
                                for (var i = 0; i < count; i++) {
                                    var e = dirOff + 2 + i * 12;
                                    if (e + 12 > view.byteLength) break;
                                    var tag = view.getUint16(e, little);
                                    var cnt = view.getUint32(e + 4, little);
                                    var valOff = cnt > 4 ? (tiff + view.getUint32(e + 8, little)) : (e + 8);
                                    if (tag === 0x8769) exifIfd = tiff + view.getUint32(e + 8, little);
                                    if ((tag === 0x9003 || tag === 0x0132) && !foundDate) foundDate = readAscii(valOff, cnt);
                                }
                                return { date: foundDate, exifIfd: exifIfd };
                            };
                            var r0 = scanIfd(ifd0);
                            var dt = r0.exifIfd ? (scanIfd(r0.exifIfd).date || r0.date) : r0.date;
                            return dt && /^\d{4}:\d{2}:\d{2}/.test(dt) ? dt : null;
                        } else if ((marker & 0xFF00) !== 0xFF00) {
                            break;
                        } else {
                            offset += view.getUint16(offset, false);
                        }
                    }
                    return null;
                }
                function refreshCounts() {
                    document.querySelectorAll('#sgiel-exif-gallery .exif-week-col').forEach(function(col) {
                        var c = col.querySelectorAll('.exif-photo-card').length;
                        var badge = col.querySelector('.exif-week-count');
                        if (badge) badge.textContent = String(c);
                    });
                }
                document.querySelectorAll('#sgiel-exif-gallery .exif-photo-card').forEach(function(card) {
                    var mime = (card.getAttribute('data-mime') || '').toLowerCase();
                    var url = card.getAttribute('data-img-url') || '';
                    if (!url || (mime && mime.indexOf('jpeg') === -1 && mime.indexOf('jpg') === -1)) return;
                    fetch(url, { credentials: 'same-origin' })
                        .then(function(r) { return r.ok ? r.arrayBuffer() : null; })
                        .then(function(buf) {
                            if (!buf) return;
                            var exifDt = parseExifDate(buf);
                            if (!exifDt) return;
                            var iso = exifDt.slice(0, 10).replace(/:/g, '-');
                            var day = parseInt(iso.slice(8, 10), 10);
                            if (!day || day < 1 || day > 31) return;
                            var week = Math.min(5, Math.max(1, Math.ceil(day / 7)));
                            var meta = card.querySelector('.exif-meta-line');
                            if (meta) meta.textContent = 'EXIF: ' + iso;
                            var target = document.querySelector('#sgiel-exif-gallery .exif-week-col[data-week="' + week + '"] .exif-week-items');
                            if (target && card.parentElement !== target) {
                                target.appendChild(card);
                                refreshCounts();
                            }
                        })
                        .catch(function() {});
                });
            })();
            </script>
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
