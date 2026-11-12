<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Regenerar PIN — SGIEL</title></head>
<body><main><h1>Regenerar PIN de fichaje</h1>
<p><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></p>
<?php if ($pin !== null): ?>
<p>PIN actualizado. Compartilo de forma segura; no volverá a mostrarse.</p>
<output id="nuevo-pin"><?= escape($pin) ?></output>
<?php else: ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/personal/pin">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<input type="hidden" name="id" value="<?= (int) $row['id_voluntario'] ?>">
<label><input type="radio" name="modo" value="ingresar" required> Ingresar PIN</label>
<label><input type="radio" name="modo" value="generar" required> Generar PIN aleatorio</label>
<label>Nuevo PIN (cuatro dígitos) <input name="pin" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off"></label>
<label><input type="checkbox" name="confirmar" value="1" required> Confirmo la regeneración</label>
<button>Regenerar PIN de fichaje</button></form>
<?php endif; ?>
<a href="<?= escape(BASE_PATH) ?>/personal">Volver al personal</a>
</main></body></html>
