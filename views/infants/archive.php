<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Baja de matrícula — SGIEL</title></head><body><main>
<h1>Dar de baja matrícula</h1>
<p>La matrícula se archivará sin eliminar el legajo ni su historial.</p>
<?php if (!$enrollments): ?><p>No hay matrículas vigentes.</p><?php else: ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/infantes/baja">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<input type="hidden" name="id_infante" value="<?= (int)$id ?>">
<label>Matrícula <select name="id_matricula" required><option value="">Seleccionar</option>
<?php foreach ($enrollments as $row): ?><option value="<?= (int)$row['id_matricula'] ?>"><?= (int)$row['id_matricula'] ?> — <?= (int)$row['ciclo_lectivo'] ?> — <?= escape($row['nombre_espacio']) ?></option><?php endforeach; ?>
</select></label>
<label><input type="checkbox" name="confirmar" value="1" required> Confirmo la baja lógica de la matrícula seleccionada.</label>
<button type="submit">Dar de baja</button></form><?php endif; ?>
<a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int)$id ?>">Volver al legajo</a>
</main></body></html>
