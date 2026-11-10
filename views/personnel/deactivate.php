<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Baja de personal — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head><body><main>
<h1>Dar de baja personal voluntario</h1><p><?= escape($row['apellido'].', '.$row['nombre']) ?></p>
<?php if($error!==''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
<p>Se conservará el historial. Se deshabilitará el acceso asociado y la elegibilidad del PIN, sin borrar sus datos.</p>
<h2>Salas y turnos que requieren reemplazo</h2><ul><?php foreach($row['assignments'] as $a): ?><li><?= escape($a['nombre_espacio'].' — '.$a['fecha_asignacion'].' — '.$a['turno']) ?></li><?php endforeach; ?></ul>
<?php if($row['jornadas']): ?><p role="alert">El colaborador registra jornadas abiertas o pendientes de liquidación esta semana. Podés cancelar para revisarlas o confirmar conservando las horas para el cierre semanal.</p><?php endif; ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/personal/baja"><input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id_voluntario'] ?>"><input type="hidden" name="snapshot" value="<?= escape(PersonnelDeactivation::snapshot($row)) ?>">
<label>Motivo de la desvinculación<input name="motivo" maxlength="500" required></label><label><input type="checkbox" name="confirmar" value="1" required>Revisé las advertencias y confirmo la baja lógica</label><button>Confirmar Baja Lógica</button></form>
<a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= (int)$row['id_voluntario'] ?>">Cancelar</a></main></body></html>
