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

<div style="background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow); padding: 1.5rem; margin-bottom: 1.5rem;">
    <h3 style="margin: 0 0 1rem; font-size: 1.15rem; color: #1E4D2B; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;">
        <i class="fa-solid fa-filter" style="color: #1E4D2B;"></i> Criterios de Búsqueda y Filtrado
    </h3>
    <form method="get" action="<?= escape(BASE_PATH) ?>/auditoria">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
    <?php foreach (['usuario' => 'Usuario exacto', 'accion' => 'Acción exacta', 'desde' => 'Desde', 'hasta' => 'Hasta'] as $key => $label): ?>
    <label style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: flex; flex-direction: column; gap: 0.35rem;"><?= escape($label) ?> <input type="<?= in_array($key, ['desde', 'hasta'], true) ? 'date' : 'text' ?>" name="<?= $key ?>" value="<?= escape($filters[$key]) ?>" maxlength="100" style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: 10px; font-size: 0.9rem; background: var(--surface); color: var(--text);"></label>
    <?php endforeach; ?>
    </div>
    <div style="display: flex; gap: 0.75rem; align-items: center; margin-top: 1.25rem;">
    <button type="submit" class="btn btn-accent" style="background-color: #4A235A; color: #ffffff; padding: 0.65rem 1.4rem; font-weight: 700; border-radius: 12px;"><i class="fa-solid fa-filter mr-1"></i> Filtrar</button>
    <a href="<?= escape(BASE_PATH) ?>/auditoria" class="btn btn-secondary" style="padding: 0.65rem 1.25rem; font-weight: 700; border-radius: 12px; text-decoration: none;">Limpiar filtros</a>
    </div>
    </form>
</div>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
    <div style="display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 700; font-size: 0.92rem; color: var(--text);">
        <span class="badge" style="background: #eaf2eb; color: #1E4D2B; font-weight: 800; padding: 0.35rem 0.75rem; border: 1px solid #c7e1ce; border-radius: 9999px;">
            Total: <?= $result['total'] ?> · Página <?= $page ?>
        </span>
    </div>
    <p id="audit-scroll-hint" style="margin: 0; font-size: 0.82rem; color: var(--text-muted); font-weight: 500;"><i class="fa-solid fa-arrows-left-right mr-1"></i> Desplace la tabla horizontalmente para consultar todas las columnas.</p>
</div>

<div class="op-table-scroll" tabindex="0" role="region" aria-label="Historial de auditoría desplazable" aria-describedby="audit-scroll-hint" style="border-radius: var(--radius-lg); box-shadow: var(--shadow); overflow-x: auto; border: 1px solid var(--border); background: var(--surface);">
<table style="width: 100%; min-width: 980px; margin: 0; border-collapse: collapse;">
<thead>
    <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
        <th style="white-space: nowrap; width: 17%; padding: 0.85rem 0.95rem; font-weight: 700; color: #ffffff;">Fecha y Hora</th>
        <th style="width: 13%; padding: 0.85rem 0.95rem; font-weight: 700; color: #ffffff;">Usuario</th>
        <th style="width: 18%; padding: 0.85rem 0.95rem; font-weight: 700; color: #ffffff;">Acción</th>
        <th style="width: 13%; padding: 0.85rem 0.95rem; font-weight: 700; color: #ffffff;">Tabla</th>
        <th style="width: 7%; padding: 0.85rem 0.95rem; font-weight: 700; color: #ffffff;">Registro</th>
        <th style="width: 20%; padding: 0.85rem 0.95rem; font-weight: 700; color: #ffffff;">Detalle</th>
        <th style="white-space: nowrap; width: 12%; min-width: 130px; padding: 0.85rem 0.95rem; font-weight: 700; color: #ffffff;">IP Origen</th>
    </tr>
</thead>
<tbody>
<?php foreach ($result['rows'] as $row): ?><tr data-audit-row style="border-bottom: 1px solid var(--border);">
    <td style="white-space: nowrap; font-size: 0.85rem; padding: 0.65rem 0.85rem; color: var(--text); font-weight: 600;"><?= escape((string) ($row['fecha_hora'] ?? '—')) ?></td>
    <td style="font-size: 0.85rem; padding: 0.65rem 0.85rem; color: var(--primary); font-weight: 700;"><?= escape((string) ($row['username'] ?? '—')) ?></td>
    <td style="font-size: 0.85rem; padding: 0.65rem 0.85rem; color: #4A235A; font-weight: 700;"><?= escape((string) ($row['accion'] ?? '—')) ?></td>
    <td style="font-size: 0.85rem; padding: 0.65rem 0.85rem; color: var(--text-muted); font-weight: 600;"><?= escape((string) ($row['tabla_afectada'] ?? '—')) ?></td>
    <td style="font-size: 0.85rem; padding: 0.65rem 0.85rem; color: var(--text); font-weight: 600;"><?= escape((string) ($row['id_registro_afectado'] ?? '—')) ?></td>
    <td style="font-size: 0.85rem; padding: 0.65rem 0.85rem; color: var(--text); word-break: break-word;"><?= escape((string) ($row['detalle_cambio'] ?? '—')) ?></td>
    <td style="white-space: nowrap; min-width: 130px; font-size: 0.85rem; padding: 0.65rem 0.85rem; color: var(--text); font-family: monospace; font-weight: 600;"><?= escape((string) ($row['ip_origen'] ?? '—')) ?></td>
</tr><?php endforeach; ?>
</tbody></table>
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
