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

<div style="background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); padding: 1.5rem; margin-bottom: 1.5rem;">
    <h3 style="margin: 0 0 1rem; font-size: 1.1rem; color: #1E4D2B; font-weight: 700; display: flex; align-items: center; gap: 0.5rem;">
        <i class="fa-solid fa-filter" style="color: #1E4D2B;"></i> Criterios de Búsqueda y Filtrado
    </h3>
    <form method="get" action="<?= escape(BASE_PATH) ?>/auditoria">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
    <?php foreach (['usuario' => 'Usuario exacto', 'accion' => 'Acción exacta', 'desde' => 'Desde', 'hasta' => 'Hasta'] as $key => $label): ?>
    <label style="font-weight: 600; font-size: 0.88rem; color: var(--text); display: flex; flex-direction: column; gap: 0.35rem;"><?= escape($label) ?> <input type="<?= in_array($key, ['desde', 'hasta'], true) ? 'date' : 'text' ?>" name="<?= $key ?>" value="<?= escape($filters[$key]) ?>" maxlength="100" style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.9rem; background: var(--surface); color: var(--text);"></label>
    <?php endforeach; ?>
    </div>
    <div style="display: flex; gap: 0.75rem; align-items: center; margin-top: 1.25rem;">
    <button type="submit" class="btn btn-accent" style="background-color: #4A235A; color: #ffffff; padding: 0.65rem 1.4rem; font-weight: 700; border-radius: var(--radius);"><i class="fa-solid fa-filter mr-1"></i> Filtrar</button>
    <a href="<?= escape(BASE_PATH) ?>/auditoria" class="btn btn-secondary" style="padding: 0.65rem 1.25rem; font-weight: 600; border-radius: var(--radius); text-decoration: none;">Limpiar filtros</a>
    </div>
    </form>
</div>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
    <div style="display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600; font-size: 0.92rem; color: var(--text);">
        <span class="badge" style="background: #eaf2eb; color: #1E4D2B; font-weight: 800; padding: 0.35rem 0.75rem; border: 1px solid #c7e1ce; border-radius: 999px;">
            Total: <?= $result['total'] ?> · Página <?= $page ?>
        </span>
    </div>
    <p id="audit-scroll-hint" style="margin: 0; font-size: 0.82rem; color: var(--text-muted);"><i class="fa-solid fa-arrows-left-right mr-1"></i> Desplace la tabla horizontalmente para consultar todas las columnas.</p>
</div>

<div class="op-table-scroll" tabindex="0" role="region" aria-label="Historial de auditoría desplazable" aria-describedby="audit-scroll-hint" style="border-radius: var(--radius); box-shadow: var(--shadow-sm); overflow: hidden; border: 1px solid var(--border);">
<table style="margin: 0;"><thead><tr style="background: #1E4D2B; color: #ffffff;"><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Tabla</th><th>Registro</th><th>Detalle</th><th>IP</th></tr></thead><tbody>
<?php foreach ($result['rows'] as $row): ?><tr data-audit-row>
<?php foreach (['fecha_hora', 'username', 'accion', 'tabla_afectada', 'id_registro_afectado', 'detalle_cambio', 'ip_origen'] as $column): ?><td><?= escape((string) ($row[$column] ?? '—')) ?></td><?php endforeach; ?>
</tr><?php endforeach; ?></tbody></table>
</div>
<?php if (!$result['rows']): ?><p style="margin-top: 1rem; padding: 1rem; background: var(--surface-alt); border-radius: var(--radius); text-align: center; color: var(--text-muted);">No hay registros para estos filtros.</p><?php endif; ?>
<nav aria-label="Paginación" style="margin-top: 1.25rem;">
<?php foreach (['Anterior' => $page - 1, 'Siguiente' => $page + 1] as $label => $target): ?>
<?php if ($target >= 1 && $target <= (int) ceil($result['total'] / $result['limit'])): ?><a href="<?= escape(BASE_PATH . '/auditoria?' . http_build_query(array_merge($filters, ['pagina' => $target]))) ?>" class="btn btn-secondary" style="margin-right: 0.5rem; text-decoration: none;"><?= $label ?></a><?php endif; ?>
<?php endforeach; ?></nav>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
