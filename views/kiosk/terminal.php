<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Habilitar terminal</title></head>
<body><main><h1>Habilitar terminal de fichaje</h1>
<p>Habilitá solo un navegador institucional. Al habilitarlo se cerrará tu sesión.</p>
<form method="post" action="<?= escape(BASE_PATH) ?>/terminal">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<button type="submit">Habilitar Terminal</button>
</form></main></body></html>
