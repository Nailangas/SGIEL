<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Restablecer contraseña — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main><h1>Restablecer contraseña</h1>
<?php if ($notice !== ''): ?><p role="status"><?= escape($notice) ?></p><?php endif; ?>
<?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/restablecer-contrasena">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<label for="dni">DNI</label><input id="dni" name="dni" value="<?= escape($identity['dni']) ?>" required autocomplete="off">
<label for="email">Correo electrónico registrado</label><input id="email" name="email" type="email" value="<?= escape($identity['email']) ?>" required autocomplete="email">
<label for="code">Código de verificación</label><input id="code" name="code" required autocomplete="one-time-code">
<label for="password">Nueva contraseña</label><input id="password" name="password" type="password" minlength="8" required autocomplete="new-password"><small>Mínimo 8 caracteres</small>
<label for="confirmation">Confirmar nueva contraseña</label><input id="confirmation" name="confirmation" type="password" required autocomplete="new-password">
<button type="submit">Actualizar Contraseña</button>
</form><p><a href="<?= escape(BASE_PATH) ?>/recuperar-contrasena">Solicitar Código</a></p><p><a href="<?= escape(BASE_PATH) ?>/login">Iniciar sesión</a></p></main></body></html>
