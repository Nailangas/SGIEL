<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Cambiar contraseña — SGIEL</title></head><body><main>
<h1>Cambiar contraseña obligatoriamente</h1>
<?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/cambiar-contrasena"><input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<label>Contraseña temporal <input type="password" name="actual" autocomplete="current-password" required></label>
<label>Nueva contraseña (máximo 72 bytes) <input type="password" name="nueva" autocomplete="new-password" required></label>
<label>Confirmar nueva contraseña <input type="password" name="confirmar" autocomplete="new-password" required></label><button>Cambiar</button></form>
<form method="post" action="<?= escape(BASE_PATH) ?>/logout"><input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><button>Salir</button></form>
</main></body></html>
