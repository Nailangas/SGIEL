<?php
declare(strict_types=1);

$pageHeading = 'Incidencias del informe';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';

$editable = $snapshot['status'] === 'Borrador Preliminar';
$reportRouteBase = str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/redactor-asistente') ? '/redactor-asistente' : (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/secretario-redactor') ? '/secretario-redactor' : '/memoria-anual');
?>

<main class="rinc-shell">
    <div class="rinc-header">
        <div>
            <h1 class="rinc-title">Incidencias del informe #<?= (int)$id ?></h1>
            <p class="rinc-sub">Sugerencia de revisión, no obligación legal. La selección es manual; también podés elegir incidencias fuera del período. No se envía a IA.</p>
        </div>
        <div>
            <a class="btn btn-secondary" href="<?= escape(BASE_PATH . $reportRouteBase) ?>">Volver a informes</a>
        </div>
    </div>

    <div class="rinc-banner" role="note">
        El título puede contener datos personales y se muestra únicamente para revisión interna.
    </div>

    <?php if (!$editable): ?>
        <p class="rinc-warn">Informe no editable: solo lectura.</p>
    <?php endif; ?>

    <?php if ($error === 'invalid'): ?>
        <p class="rinc-warn" role="alert">Selección inválida; revisá las opciones y volvé a guardar.</p>
    <?php elseif ($error === 'conflict'): ?>
        <p class="rinc-warn" role="alert">El informe o la selección cambió. Revisá lo enviado y lo guardado actualmente; volvé a guardar explícitamente.</p>
    <?php endif; ?>

    <section class="rinc-card">
        <?php if ($editable): ?>
            <form method="post" action="<?= escape(BASE_PATH . $reportRouteBase) ?>/incidencias?id=<?= (int)$id ?>">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <input type="hidden" name="report_token" value="<?= escape($snapshot['report_token']) ?>">
                <input type="hidden" name="selection_token" value="<?= escape($snapshot['selection_token']) ?>">
        <?php endif; ?>

        <?php if (empty($incidents)): ?>
            <p class="rinc-sub">No hay incidencias registradas en pólizas para seleccionar.</p>
        <?php else: ?>
            <ul class="rinc-list">
                <?php foreach ($incidents as $row):
                    $idIncident = (int)$row['id'];
                    $stored = in_array($idIncident, $snapshot['selected'], true);
                    $chosen = $submitted !== null ? in_array($idIncident, $submittedIds, true) : $stored;
                    $date = $row['event_date'];
                    $match = $snapshot['period_year'] !== null
                        && $snapshot['period_month'] !== null
                        && preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/D', $date, $parts)
                        && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])
                        && (int)$parts[1] === $snapshot['period_year']
                        && ($snapshot['period_month'] === 0 || (int)$parts[2] === $snapshot['period_month']);
                ?>
                    <li class="rinc-item">
                        <?php if ($editable): ?>
                            <label><input type="checkbox" name="incidencias[]" value="<?= $idIncident ?>"<?= $chosen ? ' checked' : '' ?>> Seleccionar</label> —
                        <?php endif; ?>
                        <strong>#<?= $idIncident ?></strong> —
                        <span><?= escape($row['tipo_cobertura']) ?></span> —
                        <span><?= escape($date) ?></span> —
                        <span><?= escape($row['kind']) ?></span> —
                        <span><?= escape($row['title']) ?></span>
                        <?php if ($match): ?>
                            <span class="rinc-badge rinc-badge-in">Para revisar: incidencia del período</span>
                        <?php else: ?>
                            <span class="rinc-badge rinc-badge-out">Fuera del período o período no disponible; revisar antes de incluir</span>
                        <?php endif; ?>
                        <?php if ($error === 'conflict'): ?>
                            <span>— Enviado: <?= in_array($idIncident, $submittedIds, true) ? 'sí' : 'no' ?> — Guardado actualmente: <?= $stored ? 'sí' : 'no' ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($editable): ?>
                <button type="submit" class="btn btn-primary">Guardar selección</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="rinc-card">
        <h2>Resumen institucional guardado</h2>
        <p class="rinc-sub" style="margin-bottom: .75rem;">Copiá y revisá este texto manualmente en el editor del informe; no se incorpora ni envía automáticamente.</p>
        <textarea class="rinc-summary" readonly rows="8" aria-label="Resumen institucional"><?= escape(implode("\n\n", array_column($snapshot['items'], 'institutional_summary'))) ?></textarea>
    </section>
</main>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
