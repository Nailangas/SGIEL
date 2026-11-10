<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mi disponibilidad — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head><body><main>
<h1>Mi disponibilidad horaria</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a><p><?= escape($row['apellido'].', '.$row['nombre']) ?></p>
<?php if($error!==''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
<p>Anticipación mínima: <?= (int)$row['policy']['disponibilidad_horas'] ?> horas. Los cambios sin asignaciones no requieren horarios configurados.</p>
<form method="post" action="<?= escape(BASE_PATH) ?>/disponibilidad"><input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="snapshot" value="<?= escape(AuxiliaryAvailability::snapshot($row)) ?>">
<table><caption>Disponibilidad semanal recurrente</caption><thead><tr><th>Día</th><th>Mañana</th><th>Tarde</th></tr></thead><tbody>
<?php foreach(AuxiliaryAvailability::DAYS as $day): ?><tr><th><?= escape($day==='Miercoles'?'Miércoles':$day) ?></th><?php foreach(AuxiliaryAvailability::SHIFTS as $shift): $key=$day.'_'.$shift; ?><td><label><input type="checkbox" name="slots[]" value="<?= escape($key) ?>" <?= in_array($key,$row['slots'],true)?'checked':'' ?>><?= escape($day.' '.$shift) ?></label></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table><button>Guardar disponibilidad</button></form>
<h2>Salas y turnos asignados</h2><ul><?php foreach($row['assignments'] as $a): ?><li><?= escape($a['nombre_espacio'].' — '.$a['fecha_asignacion'].' — '.$a['turno']) ?></li><?php endforeach; ?></ul>
<p>Dentro de la ventana mínima, informá la inasistencia a Dirección. El registro de avisos y los enlaces persistentes se incorporarán en una etapa posterior.</p></main></body></html>
