<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Editar personal — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main><h1>Editar personal voluntario</h1><a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= (int)$row['id_voluntario'] ?>">Cancelar y volver a la ficha</a>
<?php if($error!==''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/personal/editar">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id_voluntario'] ?>"><input type="hidden" name="snapshot" value="<?= escape($snapshot) ?>">
<?php foreach(['dni'=>'DNI','nombre'=>'Nombre','apellido'=>'Apellido','telefono_whatsapp'=>'Teléfono WhatsApp','valor_hora'=>'Valor por hora'] as $key=>$label): ?>
<label><?= escape($label) ?><input type="text" <?= $key === 'dni' ? 'inputmode="numeric" pattern="[0-9]{8}" minlength="8" title="El DNI debe contener exactamente 8 dígitos."' : '' ?> name="<?= escape($key) ?>" value="<?= escape((string)$values[$key]) ?>" maxlength="<?= ['dni'=>8,'nombre'=>80,'apellido'=>80,'telefono_whatsapp'=>25,'valor_hora'=>11][$key] ?>" required></label>
<?php endforeach; ?>
<label>Función<select name="funcion_operativa"><?php if(!in_array($values['funcion_operativa'],PersonalVoluntario::ROLES,true)): ?><option value="<?= escape($values['funcion_operativa']) ?>" selected><?= escape($values['funcion_operativa']) ?></option><?php endif; ?><?php foreach(PersonalVoluntario::ROLES as $role): ?><option value="<?= escape($role) ?>" <?= $values['funcion_operativa']===$role?'selected':'' ?>><?= escape($role) ?></option><?php endforeach; ?></select></label>
<p>Corregir el DNI conserva el mismo legajo e historial y se audita. No se cambia el PIN ni la cuenta web. No se puede quitar la función de auxiliar con asignaciones vigentes.</p><button>Guardar cambios</button></form></main></body></html>
