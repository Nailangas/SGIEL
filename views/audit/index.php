<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Historial de Auditoría Inmutable (RN-09)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Auditoría — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main><h1>Historial de auditoría</h1><nav><a href="<?= escape(BASE_PATH) ?>/">Inicio</a></nav>
<?php } ?>

<form method="get" action="<?= escape(BASE_PATH) ?>/auditoria">
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
<?php foreach (['usuario' => 'Usuario exacto', 'accion' => 'Acción exacta', 'desde' => 'Desde', 'hasta' => 'Hasta'] as $key => $label): ?>
<label><?= escape($label) ?> <input type="<?= in_array($key, ['desde', 'hasta'], true) ? 'date' : 'text' ?>" name="<?= $key ?>" value="<?= escape($filters[$key]) ?>" maxlength="100"></label>
<?php endforeach; ?>
</div>
<div style="display: flex; gap: 0.5rem; align-items: center; margin-top: 0.5rem;">
<button type="submit"><i class="fa-solid fa-filter mr-1"></i> Filtrar</button>
<a href="<?= escape(BASE_PATH) ?>/auditoria" class="btn btn-secondary">Limpiar filtros</a>
</div>
</form>
<p>Total: <?= $result['total'] ?> · Página <?= $page ?></p>
<p id="audit-scroll-hint">Desplace la tabla horizontalmente para consultar todas las columnas.</p>
<div class="op-table-scroll" tabindex="0" role="region" aria-label="Historial de auditoría desplazable" aria-describedby="audit-scroll-hint">
<table><thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Tabla</th><th>Registro</th><th>Detalle</th><th>IP</th></tr></thead><tbody>
<?php foreach ($result['rows'] as $row): ?><tr data-audit-row>
<?php foreach (['fecha_hora', 'username', 'accion', 'tabla_afectada', 'id_registro_afectado', 'detalle_cambio', 'ip_origen'] as $column): ?><td><?= escape((string) ($row[$column] ?? '—')) ?></td><?php endforeach; ?>
</tr><?php endforeach; ?></tbody></table>
</div>
<?php if (!$result['rows']): ?><p>No hay registros para estos filtros.</p><?php endif; ?>
<nav aria-label="Paginación">
<?php foreach (['Anterior' => $page - 1, 'Siguiente' => $page + 1] as $label => $target): ?>
<?php if ($target >= 1 && $target <= (int) ceil($result['total'] / $result['limit'])): ?><a href="<?= escape(BASE_PATH . '/auditoria?' . http_build_query(array_merge($filters, ['pagina' => $target]))) ?>"><?= $label ?></a><?php endif; ?>
<?php endforeach; ?></nav>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
