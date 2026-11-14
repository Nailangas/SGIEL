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
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</main></body></html>
