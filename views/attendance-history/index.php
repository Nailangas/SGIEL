<?php
$pageHeading = 'Historial de jornadas del personal';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>
<h1>Historial de jornadas del personal</h1>
<p>Las horas son las registradas en cada jornada, no una liquidación de haberes. Sin salida no se muestran horas.</p>
<form method="get" action="<?= escape(BASE_PATH) ?>/jornadas/historial">
    <label for="desde">Desde</label> <input id="desde" name="desde" type="date" value="<?= escape($from) ?>" required>
    <label for="hasta">Hasta</label> <input id="hasta" name="hasta" type="date" value="<?= escape($to) ?>" required>
    <button type="submit">Consultar</button>
</form>
<?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php else: ?>
<table><caption>Jornadas registradas</caption><thead><tr><th>Personal</th><th>Fecha</th><th>Entrada</th><th>Salida</th><th>Estado</th><th>Horas registradas</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr>
<td><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></td><td><?= escape($row['fecha']) ?></td><td><?= escape($row['hora_entrada']) ?></td><td><?= escape($row['hora_salida'] ?? 'Sin salida') ?></td><td><?= escape($row['estado_jornada']) ?></td><td><?= $row['hora_salida'] === null || $row['hora_salida'] === '' ? 'Sin salida' : escape($row['horas_trabajadas']) ?></td>
</tr><?php endforeach; ?>
</tbody></table>
<?php if (!$rows): ?><p>No hay jornadas en el período.</p><?php endif; endif; ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
