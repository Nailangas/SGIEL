<?php
$pageHeading = 'Mi Disponibilidad Horaria Semanal (CU-10)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>
<div style="background: var(--surface-alt); padding: 1rem 1.25rem; border-radius: var(--radius); margin-bottom: 1.5rem; border: 1.5px solid var(--border);">
    <p style="margin: 0; font-weight: 600; color: var(--primary);"><i class="fa-solid fa-user-check mr-1"></i> Auxiliar: <?= escape($row['apellido'].', '.$row['nombre']) ?></p>
    <p style="margin: 0.35rem 0 0; color: var(--text-muted); font-size: 0.88rem;">Anticipación mínima para cambios: <?= (int)$row['policy']['disponibilidad_horas'] ?> horas.</p>
</div>
<?php if($error!==''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/disponibilidad"><input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="snapshot" value="<?= escape(AuxiliaryAvailability::snapshot($row)) ?>">
<table><caption>Disponibilidad semanal recurrente</caption><thead><tr><th>Día</th><th>Mañana</th><th>Tarde</th></tr></thead><tbody>
<?php foreach(AuxiliaryAvailability::DAYS as $day): ?><tr><th><?= escape($day==='Miercoles'?'Miércoles':$day) ?></th><?php foreach(AuxiliaryAvailability::SHIFTS as $shift): $key=$day.'_'.$shift; ?><td><label><input type="checkbox" name="slots[]" value="<?= escape($key) ?>" <?= in_array($key,$row['slots'],true)?'checked':'' ?>><?= escape($day.' '.$shift) ?></label></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table><button>Guardar disponibilidad</button></form>
<h2>Salas y turnos asignados</h2><ul><?php foreach($row['assignments'] as $a): ?><li><?= escape($a['nombre_espacio'].' — '.$a['fecha_asignacion'].' — '.$a['turno']) ?></li><?php endforeach; ?></ul>
<p style="color: var(--text-muted); font-size: 0.88rem; margin-top: 1rem;">Dentro de la ventana mínima, informá la inasistencia a Dirección.</p>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
