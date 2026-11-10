<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Alta de personal — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main><h1>Registrar personal voluntario</h1>
<a href="<?= escape(BASE_PATH) ?>/personal">Volver al padrón</a>
<?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/personal/alta" autocomplete="off">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<label>DNI<input name="dni" inputmode="numeric" pattern="[0-9]{1,15}" maxlength="15" required></label>
<label>Nombre<input name="nombre" maxlength="80" required></label>
<label>Apellido<input name="apellido" maxlength="80" required></label>
<label>Teléfono WhatsApp<input type="tel" name="telefono_whatsapp" maxlength="25" required></label>
<label>Función<select name="funcion_operativa"><?php foreach (PersonalVoluntario::ROLES as $role): ?><option value="<?= escape($role) ?>"><?= escape($role) ?></option><?php endforeach; ?></select></label>
<label>Valor por hora<input name="valor_hora" inputmode="decimal" placeholder="0.00" required></label>
<label>PIN de fichaje (4 dígitos)<input type="password" name="pin" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" autocomplete="new-password" required></label>
<p>Se registra activo, sin crear una cuenta web. El PIN no se vuelve a mostrar. La tarifa se ingresa explícitamente; no modifica valores anteriores.</p>
<button>Registrar</button></form></main></body></html>
