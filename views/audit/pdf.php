<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Auditoría — SGIEL</title>
<style>
@page { size: A4 portrait; margin: 24px; }
body { font-family: Helvetica, sans-serif; font-size: 8px; color: #222; }
h1 { font-size: 16px; } table { width: 100%; border-collapse: collapse; table-layout: fixed; }
th, td { border: 1px solid #ccc; padding: 4px; overflow-wrap: break-word; }
th { background: #eee; } thead { display: table-header-group; }
</style></head><body>
<h1>Historial de auditoría — SGIEL</h1>
<p>Consulta confidencial de solo lectura. Total: <?= (int)$result['total'] ?>. Orden: fecha e identificador, más recientes primero.</p>
<?php foreach (['usuario' => 'Usuario exacto', 'accion' => 'Acción exacta', 'entidad' => 'Entidad / Tabla', 'desde' => 'Desde', 'hasta' => 'Hasta'] as $key => $label): ?>
<p><?= escape($label) ?>: <?= escape(($filters[$key] ?? '') === '' ? 'Sin filtro' : $filters[$key]) ?></p>
<?php endforeach; ?>
<table><thead><tr><?php foreach (['Fecha y hora','Usuario','Acción','Tabla','Registro','Detalle','IP origen'] as $label): ?><th><?= escape($label) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($result['rows'] as $row): ?><tr>
<?php foreach (['fecha_hora','username','accion','tabla_afectada','id_registro_afectado','detalle_cambio','ip_origen'] as $key): ?><td><?= escape((string)($row[$key] ?? '—')) ?></td><?php endforeach; ?>
</tr><?php endforeach; ?>
</tbody></table>
<?php if (!$result['rows']): ?><p>No hay registros para estos filtros.</p><?php endif; ?>
</body></html>
