<?php
$title = $pageHeading = 'Calendario infantil';
require __DIR__.'/../layout/header.php';
require __DIR__.'/../layout/nav.php';
$activities = ['school'=>'Escolar','daycare'=>'Guardería','workshop'=>'Taller'];
$statuses = ['open'=>'Abierto','closed'=>'Cerrado','pending'=>'Pendiente'];
?>
<section class="card">
<h2>Calendario infantil <span class="badge">Provisional</span></h2>
<p>Planificación de actividades infantiles: períodos escolares, guarderías y talleres. No determina jornadas ni restricciones de trabajo del personal o voluntariado.</p>
<form method="get" action="<?= escape(BASE_PATH) ?>/calendario-infantil">
<label>Desde <input type="date" name="from" value="<?= escape($from) ?>" required></label>
<label>Hasta <input type="date" name="to" value="<?= escape($to) ?>" required></label>
<button class="btn btn-secondary">Consultar</button>
</form>
<?php if ($error !== ''): ?><p class="alert" role="alert"><?= escape($error) ?></p><?php endif; ?>
<table><thead><tr><th>Fecha</th><th>Actividad</th><th>Estado</th><th>Descripción</th><th>Fuente</th><th>Horario</th><?php if ($admin): ?><th>Acción</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr>
<td><?= escape((string)$row['activity_date']) ?></td><td><?= escape($activities[$row['activity']] ?? (string)$row['activity']) ?></td><td><?= escape($statuses[$row['status']] ?? (string)$row['status']) ?></td>
<td><?= escape((string)$row['label']) ?> <?php if ($row['provisional']): ?><span class="badge">Provisional</span><?php endif; ?></td><td><?= escape((string)$row['source']) ?></td><td><?= escape((string)($row['start_time'] ?? '')) ?>–<?= escape((string)($row['end_time'] ?? '')) ?></td>
<?php if ($admin): ?><td><a class="btn btn-secondary" href="<?= escape(BASE_PATH.'/calendario-infantil?'.http_build_query(['from'=>$from,'to'=>$to,'edit'=>$row['id']])) ?>">Editar</a></td><?php endif; ?></tr><?php endforeach; ?>
</tbody></table>
<?php if ($admin): ?><h3><?= $editing ? 'Editar actividad' : 'Crear actividad' ?></h3>
<form method="post" action="<?= escape(BASE_PATH) ?>/calendario-infantil/guardar">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<?php if ($editing): ?><input type="hidden" name="id" value="<?= escape((string)($form['id'] ?? '')) ?>"><input type="hidden" name="revision" value="<?= escape((string)($form['revision'] ?? '')) ?>"><?php endif; ?>
<label>Fecha <input type="date" name="date" required value="<?= escape((string)($form['date'] ?? '')) ?>"></label>
<label>Actividad <select name="activity"><?php foreach ($activities as $key=>$label): ?><option value="<?= escape($key) ?>" <?= ($form['activity'] ?? '') === $key ? 'selected' : '' ?>><?= escape($label) ?></option><?php endforeach; ?></select></label>
<label>Estado <select name="status"><?php foreach ($statuses as $key=>$label): ?><option value="<?= escape($key) ?>" <?= ($form['status'] ?? '') === $key ? 'selected' : '' ?>><?= escape($label) ?></option><?php endforeach; ?></select></label>
<label>Descripción <input name="label" maxlength="150" required value="<?= escape((string)($form['label'] ?? '')) ?>"></label>
<label>Fuente <input name="source" maxlength="150" required value="<?= escape((string)($form['source'] ?? '')) ?>"></label>
<label><input type="checkbox" name="provisional" value="1" <?= ($form['provisional'] ?? true) ? 'checked' : '' ?>> Provisional</label>
<label>Inicio <input type="time" name="start" value="<?= escape((string)($form['start'] ?? '')) ?>"></label>
<label>Fin <input type="time" name="end" value="<?= escape((string)($form['end'] ?? '')) ?>"></label>
<button class="btn btn-primary">Guardar</button></form><?php endif; ?>
</section>
<section class="card" id="child-activity-preview">
<h2>Vista previa de actividades infantiles</h2>
<p>Esta vista provisional no genera asistencia real ni determina restricciones para personal o voluntariado.</p>
<table><thead><tr><th>Fecha</th><th>Actividad</th><th>Horario</th><th>Fuente</th><th>Revisión</th></tr></thead><tbody>
<?php foreach ($preview as $entry): ?><tr data-preview-entry="<?= escape((string)$entry['source_id']) ?>">
<td><?= escape($entry['date']) ?></td><td><?= escape($activities[$entry['activity']] ?? $entry['activity']) ?></td>
<td><?= escape($entry['start']) ?>–<?= escape($entry['end']) ?></td><td><?= escape($entry['source']) ?><?php if ($entry['provisional']): ?> <span class="badge">Provisional</span><?php endif; ?></td><td><?= escape((string)$entry['source_revision']) ?></td>
</tr><?php endforeach; ?>
</tbody></table></section>
<?php require __DIR__.'/../layout/footer.php'; ?>
