<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Restablecer cuenta — SGIEL</title></head><body><main>
<h1>Restablecer cuenta web</h1><p><?= escape($row['nombre'].' '.$row['apellido']) ?></p>
<?php if ($temporary !== null): ?><p>Contraseña temporal (se muestra una sola vez): <strong><?= escape($temporary) ?></strong></p><p>Entregala por un medio seguro. La cuenta deberá cambiarla al ingresar.</p>
<?php else: ?><p>Las sesiones anteriores dejarán de ser válidas en su próxima solicitud al sistema.</p><form method="post" action="<?= escape(BASE_PATH) ?>/personal/restablecer-cuenta"><input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id_voluntario'] ?>"><label><input type="checkbox" name="confirmar" value="1" required> Confirmo el restablecimiento</label><button>Restablecer</button></form><?php endif; ?>
<a href="<?= escape(BASE_PATH) ?>/personal">Volver</a></main></body></html>
