<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Recuperar contraseña — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main><h1>Recuperar contraseña</h1>
<form method="post" action="<?= escape(BASE_PATH) ?>/recuperar-contrasena">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<label for="dni">DNI</label><input id="dni" name="dni" required autocomplete="off">
<label for="email">Correo electrónico registrado</label><input id="email" name="email" type="email" required autocomplete="email">
<button type="submit">Solicitar Código</button>
</form><p><a href="<?= escape(BASE_PATH) ?>/login">Iniciar sesión</a></p></main></body></html>
