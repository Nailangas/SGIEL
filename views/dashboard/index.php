<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Panel — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main><h1><?= $admin ? 'Panel de Dirección' : 'Bienvenido a SGIEL' ?></h1>
<p>Usuario: <?= escape($user['username']) ?></p><p>Perfil: <?= escape($user['nombre_rol']) ?></p>
<nav><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php if ($user['role'] === 'SuperAdmin'): ?><a href="<?= escape(BASE_PATH) ?>/admin">Dirección</a> <a href="<?= escape(BASE_PATH) ?>/auditoria">Auditoría</a> <a href="<?= escape(BASE_PATH) ?>/configuracion">Parámetros</a> <a href="<?= escape(BASE_PATH) ?>/personal">Personal</a> <a href="<?= escape(BASE_PATH) ?>/infantes">Infantes</a> <a href="<?= escape(BASE_PATH) ?>/asistencia">Asistencia</a> <a href="<?= escape(BASE_PATH) ?>/comedor">Comedor</a> <a href="<?= escape(BASE_PATH) ?>/asignaciones">Asignaciones</a> <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas">Jornadas</a> <a href="<?= escape(BASE_PATH) ?>/liquidacion">Liquidación</a> <a href="<?= escape(BASE_PATH) ?>/fichaje" target="_blank">Terminal Fichaje</a><?php endif; ?><?php if($user['role']==='Personal Pedagogico'): ?><a href="<?= escape(BASE_PATH) ?>/disponibilidad">Mi disponibilidad</a><?php endif; ?></nav>
<form method="post" action="<?= escape(BASE_PATH) ?>/logout"><input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><button type="submit">Cerrar sesión</button></form>
</main></body></html>
