<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Consultar custodia</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
    <h1>Consultar custodia</h1>
    <p><a href="<?= escape(BASE_PATH) ?>/infantes">Buscar infante</a></p>
    <form method="get" action="<?= escape(BASE_PATH) ?>/infantes/custodia">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <label>Fecha <input type="date" name="fecha" value="<?= escape($date) ?>" required></label>
        <label>Turno <select name="turno" required><option value="">Seleccione</option><option value="Manana" <?= $shift === 'Manana' ? 'selected' : '' ?>>Mañana</option><option value="Tarde" <?= $shift === 'Tarde' ? 'selected' : '' ?>>Tarde</option></select></label>
        <button>Consultar Custodia</button>
    </form>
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
                            <p>Captura: <?= escape($version['capturado_en']) ?>; Usuario #<?= (int) $version['id_usuario'] ?>; origen anterior: <?= escape($version['origen_anterior']) ?>.</p>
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
                            <p>Usuario #<?= (int) $event['id_usuario'] ?>; fecha de asistencia: <?= escape($event['fecha']) ?>; hora de registro: <?= escape($event['hora_registro']) ?>; estado: <?= escape($event['estado_presentismo']) ?>.</p>
                            <p>Snapshot de asignación en la operación (no asignación actual): asignación #<?= (int) $event['id_asignacion'] ?>; auxiliar #<?= (int) $event['id_auxiliar'] ?>; espacio #<?= (int) $event['id_espacio'] ?>; fecha: <?= escape($event['fecha_asignacion']) ?>; turno: <?= escape($event['turno']) ?>; cobertura: <?= escape($event['estado_cobertura']) ?>.</p>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</main></body></html>
