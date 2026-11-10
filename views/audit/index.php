<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Auditoría — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main><h1>Historial de auditoría</h1><nav><a href="<?= escape(BASE_PATH) ?>/">Inicio</a></nav>
<form method="get" action="<?= escape(BASE_PATH) ?>/auditoria">
<?php foreach (['usuario' => 'Usuario exacto', 'accion' => 'Acción exacta', 'desde' => 'Desde', 'hasta' => 'Hasta'] as $key => $label): ?>
<label><?= escape($label) ?> <input type="<?= in_array($key, ['desde', 'hasta'], true) ? 'date' : 'text' ?>" name="<?= $key ?>" value="<?= escape($filters[$key]) ?>" maxlength="100"></label>
<?php endforeach; ?><button type="submit">Filtrar</button><a href="<?= escape(BASE_PATH) ?>/auditoria">Limpiar filtros</a></form>
<p>Total: <?= $result['total'] ?> · Página <?= $page ?></p>
<table><thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Tabla</th><th>Registro</th><th>Detalle</th><th>IP</th></tr></thead><tbody>
<?php foreach ($result['rows'] as $row): ?><tr data-audit-row>
<?php foreach (['fecha_hora', 'username', 'accion', 'tabla_afectada', 'id_registro_afectado', 'detalle_cambio', 'ip_origen'] as $column): ?><td><?= escape((string) ($row[$column] ?? '—')) ?></td><?php endforeach; ?>
</tr><?php endforeach; ?></tbody></table>
<?php if (!$result['rows']): ?><p>No hay registros para estos filtros.</p><?php endif; ?>
<nav aria-label="Paginación">
<?php foreach (['Anterior' => $page - 1, 'Siguiente' => $page + 1] as $label => $target): ?>
<?php if ($target >= 1 && $target <= (int) ceil($result['total'] / 20)): ?><a href="<?= escape(BASE_PATH . '/auditoria?' . http_build_query(array_merge($filters, ['pagina' => $target]))) ?>"><?= $label ?></a><?php endif; ?>
<?php endforeach; ?></nav>
</main></body></html>
