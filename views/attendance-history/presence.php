<?php
$pageHeading = 'Asistencias registradas';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>
<h1>Asistencias registradas</h1>
<p>Los registros no indican quién está actualmente en el establecimiento. Para infantes no se muestra una salida en esta consulta.</p>
<form method="get" action="<?= escape(BASE_PATH) ?>/presencias">
<label for="fecha">Fecha</label> <input id="fecha" name="fecha" type="date" value="<?= escape($date) ?>" required> <button type="submit">Consultar</button>
</form>
<?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php else: ?>
<table><caption>Infantes con asistencia registrada como presente</caption><thead><tr><th>Infante</th><th>Sala registrada</th><th>Turno</th></tr></thead><tbody>
<?php foreach ($children as $row): ?><tr><td><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></td><td><?= escape($row['nombre_espacio']) ?></td><td><?= escape($row['turno']) ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php if (!$children): ?><p>No hay asistencias de infantes registradas como presentes.</p><?php endif; ?>
<table><caption>Jornadas registradas del personal</caption><thead><tr><th>Personal</th><th>Entrada</th><th>Salida</th><th>Estado</th><th>Horas registradas</th></tr></thead><tbody>
<?php foreach ($staff as $row): ?><tr><td><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></td><td><?= escape($row['hora_entrada']) ?></td><td><?= escape($row['hora_salida'] ?? 'Sin salida') ?></td><td><?= escape($row['estado_jornada']) ?></td><td><?= $row['hora_salida'] === null || $row['hora_salida'] === '' ? 'Sin salida' : escape($row['horas_trabajadas']) ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php if (!$staff): ?><p>No hay jornadas registradas.</p><?php endif; endif; ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
