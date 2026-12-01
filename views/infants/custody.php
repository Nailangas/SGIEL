<?php
if (!function_exists('format_date_ar')) {
    function format_date_ar(?string $date): string {
        if ($date === null || trim($date) === '' || $date === '0000-00-00') return '-';
        $t = trim($date);
        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $t)) return $t;
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $t, $m)) return $m[3] . '/' . $m[2] . '/' . $m[1];
        $ts = strtotime($t);
        return $ts !== false ? date('d/m/Y', $ts) : $t;
    }
}
if (!function_exists('format_datetime_ar')) {
    function format_datetime_ar(?string $datetime): string {
        if ($datetime === null || trim($datetime) === '' || $datetime === '0000-00-00 00:00:00') return '-';
        $t = trim($datetime);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}:\d{2}(?::\d{2})?)/', $t, $m)) return $m[3] . '/' . $m[2] . '/' . $m[1] . ' ' . $m[4];
        $ts = strtotime($t);
        return $ts !== false ? date('d/m/Y H:i:s', $ts) : $t;
    }
}
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php') && function_exists('currentUser') && (bool)currentUser();
if ($hasLayout) {
    $pageHeading = 'Historial de Custodia del Infante';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Consultar custodia</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css"><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"><script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script><script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script></head>
<body class="operational-shell"><?php if (is_file(__DIR__ . '/../layout/particles.php')) require __DIR__ . '/../layout/particles.php'; ?><main>
<?php } ?>
<div class="card" style="max-width: 880px; margin: 1rem auto; border: 1.5px solid var(--border); border-top: 5px solid var(--primary); border-radius: var(--radius-lg); padding: 1.75rem 2rem; box-shadow: var(--shadow); background: var(--surface);">
    <h2 style="color: var(--primary); font-size: 1.4rem; font-weight: 800; margin: 0 0 0.75rem; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-shield-halved" style="color: var(--primary);"></i> Consultar custodia <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre consulta de custodia"></i><span class="sgiel-tooltip-content">Muestra el auxiliar responsable asignado actualmente al infante y el historial versionado de custodia ex-ante.</span></span></h2>
    <p style="margin: 0 0 1.25rem; display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int) $id ?>" class="btn btn-secondary" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;"><i class="fa-solid fa-arrow-left mr-1"></i> Volver al legajo</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn btn-secondary" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;">Buscar infante</a>
    </p>
    <div class="card" style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 1.25rem; margin-bottom: 1.5rem;">
    <form method="get" action="<?= escape(BASE_PATH) ?>/infantes/custodia" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <label style="font-weight: 600; font-size: 0.88rem; margin: 0; flex: 1; min-width: 180px;">Fecha <input type="date" name="fecha" value="<?= escape($date) ?>" required style="width: 100%; margin-top: 0.25rem;"></label>
        <label style="font-weight: 600; font-size: 0.88rem; margin: 0; flex: 1; min-width: 180px;">Turno <select name="turno" required style="width: 100%; margin-top: 0.25rem;"><option value="">Seleccione</option><option value="Manana" <?= $shift === 'Manana' ? 'selected' : '' ?>>Mañana</option><option value="Tarde" <?= $shift === 'Tarde' ? 'selected' : '' ?>>Tarde</option></select></label>
        <button class="btn btn-accent" style="background-color: #4A235A; color: #ffffff; padding: 0.55rem 1.25rem; font-weight: 700; border: none; border-radius: var(--radius); cursor: pointer;"><i class="fa-solid fa-search mr-1"></i> Consultar Custodia</button>
    </form>
    </div>
    <?php if ($result !== null): ?>
        <h2><?= escape($result['infante']['nombre'] . ' ' . $result['infante']['apellido']) ?></h2>
        <p>Las matrículas son posibles para el ciclo: no se registra fecha de baja. La asignación mostrada es la actualmente registrada para esa fecha y turno; puede haber sido reemplazada y no constituye historial inmutable. Las jornadas corresponden al día completo, no necesariamente al turno.</p>
        <?php if (!$result['rows']): ?><p>No consta matrícula para la fecha y ciclo consultados.</p><?php endif; ?>
        <?php foreach ($result['rows'] as $row): ?>
            <section>
                <h3><?= escape($row['nombre_espacio']) ?></h3>
                <?php if ($row['id_asignacion'] === null): ?>
                    <p>Asignación: No consta en los registros disponibles</p>
                <?php else: ?>
                    <p>Responsable designado registrado: <?= escape($row['nombre'] . ' ' . $row['apellido']) ?> — DNI <?= escape($row['dni']) ?> (<?= escape($row['estado_cobertura']) ?>)</p>
                    <?php if (!$row['jornadas']): ?><p>Fichaje: No consta en los registros disponibles</p><?php endif; ?>
                    <?php foreach ($row['jornadas'] as $jornada): ?>
                        <p>Entrada: <?= escape($jornada['hora_entrada']) ?>; salida: <?= escape($jornada['hora_salida'] ?? 'No consta en los registros disponibles') ?>; estado: <?= escape($jornada['estado_jornada']) ?></p>
                    <?php endforeach; ?>
                    <p>Asistencia: <?= escape($row['estado_presentismo'] ?? 'No consta en los registros disponibles') ?>; hora de carga: <?= escape($row['hora_registro'] ?? 'No consta en los registros disponibles') ?>; usuario que registró: No consta en los registros disponibles</p>
                    <?php if (!$row['jornadas'] || $row['estado_presentismo'] === null): ?>
                        <p role="alert">Responsabilidad directiva asignada a <?= escape($row['nombre'] . ' ' . $row['apellido']) ?> - Sin registro de toma de asistencia en aula</p>
                    <?php endif; ?>
                <?php endif; ?>
                <?php $history = $result['historia'][(int) $row['id_asignacion']] ?? null; ?>
                <?php if ($history !== null): ?>
                    <h4>Historia de asignación #<?= (int) $row['id_asignacion'] ?></h4>
                    <p>La captura no reconstruye la responsabilidad histórica en un instante. Los identificadores siguientes son los persistidos, no identidades inferidas. La fila actual, los fichajes del día y la asistencia actual anteriores no se reemplazan por estos snapshots.</p>
                    <?php if (!$history['versiones_disponibles']): ?>
                        <p>Historia no disponible: tabla de versiones no instalada (prerrequisito 021). Procedencia histórica desconocida.</p>
                    <?php elseif (!$history['versiones']): ?>
                        <p>Historia no disponible: sin versiones persistidas; procedencia histórica desconocida. No significa que no hubo cambios.</p>
                    <?php endif; ?>
                    <?php foreach ($history['versiones'] as $version): ?>
                        <article>
                            <h5>Versión <?= (int) $version['version'] ?></h5>
                            <p>Captura: <span data-iso="<?= escape($version['capturado_en']) ?>" title="<?= escape($version['capturado_en']) ?>"><?= escape(format_datetime_ar($version['capturado_en'])) ?></span>; Usuario #<?= (int) $version['id_usuario'] ?>; origen anterior: <?= escape($version['origen_anterior']) ?>.</p>
                            <?php if ($version['origen_anterior'] === 'Desconocido'): ?><p>Procedencia histórica desconocida del estado anterior; observado al capturar, no atribuido al actor de captura.</p><?php endif; ?>
                            <?php foreach (['anterior'=>'Anterior', 'posterior'=>'Posterior'] as $key=>$label): ?>
                                <h6><?= escape($label) ?></h6>
                                <?php if ($version[$key] === null): ?><p>Sin snapshot anterior persistido.</p>
                                <?php else: ?><ul>
                                    <?php foreach ($version[$key] as $field=>$value): ?><li><?= escape($field) ?>: <?= escape((string) $value) ?></li><?php endforeach; ?>
                                </ul><?php endif; ?>
                            <?php endforeach; ?>
                        </article>
                    <?php endforeach; ?>
                    <h4>Operaciones de asistencia persistidas</h4>
                    <?php if (!$history['eventos_disponibles']): ?>
                        <p>Historia no disponible: tabla de eventos no instalada (prerrequisito 019). Actor y asignación históricos desconocidos.</p>
                    <?php elseif (!$history['eventos']): ?>
                        <p>Historia no disponible: sin eventos persistidos para esta consulta. No significa que no se tomó asistencia; actor y asignación históricos desconocidos.</p>
                    <?php endif; ?>
                    <?php foreach ($history['eventos'] as $event): ?>
                        <article><h5>Evento #<?= (int) $event['id_evento'] ?></h5>
                            <p>Usuario #<?= (int) $event['id_usuario'] ?>; fecha de asistencia: <span data-iso="<?= escape($event['fecha']) ?>" title="<?= escape($event['fecha']) ?>"><?= escape(format_date_ar($event['fecha'])) ?></span>; hora de registro: <?= escape($event['hora_registro']) ?>; estado: <?= escape($event['estado_presentismo']) ?>.</p>
                            <p>Snapshot de asignación en la operación (no asignación actual): asignación #<?= (int) $event['id_asignacion'] ?>; auxiliar #<?= (int) $event['id_auxiliar'] ?>; espacio #<?= (int) $event['id_espacio'] ?>; fecha: <span data-iso="<?= escape($event['fecha_asignacion']) ?>" title="<?= escape($event['fecha_asignacion']) ?>"><?= escape(format_date_ar($event['fecha_asignacion'])) ?></span>; turno: <?= escape($event['turno']) ?>; cobertura: <?= escape($event['estado_cobertura']) ?>.</p>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php if ($hasLayout): require dirname(__DIR__) . '/layout/footer.php'; else: ?></main></body></html><?php endif; ?>
