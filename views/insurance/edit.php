<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
$pageHeading = $action === 'renovar' ? 'Renovar póliza de seguro' : 'Actualizar póliza de seguro';
if ($hasLayout) {
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= escape($pageHeading) ?> — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head><body><main>
<h1><?= escape($pageHeading) ?></h1>
<?php } ?>
<a href="<?= escape(BASE_PATH) ?>/seguros">Volver a pólizas</a>
<p>El número identifica el contrato y no puede cambiar. Se conserva cada versión anterior.</p>
<?php if ($action === 'renovar'): ?>
<p>Indique las fechas del contrato renovado: el vencimiento debe ser posterior al actual. Las fechas no se cambian automáticamente.</p>
<?php endif; ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/seguros/editar">
    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
    <input type="hidden" name="id" value="<?= escape((string)$policy['id_poliza']) ?>">
    <input type="hidden" name="accion" value="<?= escape($action) ?>">
    <input type="hidden" name="revision" value="<?= escape($revision) ?>">
    <label>Número de Póliza: <input name="numero_poliza" value="<?= escape($policy['numero_poliza']) ?>" readonly></label>
    <label>Compañía Aseguradora: <input name="compania_aseguradora" value="<?= escape($policy['compania_aseguradora']) ?>" required maxlength="100"></label>
    <label>Tipo de Cobertura:
        <select name="tipo_cobertura" required>
            <?php foreach ($coverages as $coverage): ?>
            <option value="<?= escape($coverage) ?>" <?= $coverage === $policy['tipo_cobertura'] ? 'selected' : '' ?>><?= escape($coverage) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Vigencia Desde: <input type="date" name="fecha_vigencia_desde" value="<?= escape($policy['fecha_vigencia_desde']) ?>" required></label>
    <label>Fecha Vencimiento: <input type="date" name="fecha_vencimiento" value="<?= escape($policy['fecha_vencimiento']) ?>" required></label>
    <p>Estado actual: <?= escape($policy['estado_poliza']) ?>. Si otra operación cambia la póliza, deberá recargar antes de guardar.</p>
    <button type="submit"><?= $action === 'renovar' ? 'Renovar póliza' : 'Guardar actualización' ?></button>
</form>
<h2>Historial del contrato</h2>
<p>La fecha de captura es la de esta operación, no la fecha original del contrato. Baseline identifica la fila anterior observada al primer cambio; su autor y fecha históricos son desconocidos.</p>
<?php if (!$versions): ?><p>No hay versiones capturadas todavía.</p><?php endif; ?>
<?php foreach ($versions as $version): ?>
<section>
    <h3>Versión <?= escape((string)$version['version']) ?> — <?= escape($version['operacion']) ?></h3>
    <p>Operación capturada: <?= escape($version['capturado_en']) ?>. Usuario del cambio: <?= escape((string)$version['id_usuario']) ?>. Origen anterior: <?= escape($version['origen_anterior']) ?>.</p>
    <table>
        <thead><tr><th>Campo</th><th>Antes</th><th>Después</th></tr></thead>
        <tbody>
        <?php
        $before = json_decode($version['anterior'], true, 512, JSON_THROW_ON_ERROR);
        $after = json_decode($version['posterior'], true, 512, JSON_THROW_ON_ERROR);
        foreach (['numero_poliza'=>'Número', 'compania_aseguradora'=>'Compañía', 'tipo_cobertura'=>'Cobertura', 'fecha_vigencia_desde'=>'Desde', 'fecha_vencimiento'=>'Vencimiento', 'estado_poliza'=>'Estado'] as $key=>$label): ?>
        <tr><th><?= escape($label) ?></th><td><?= escape((string)($before[$key] ?? '')) ?></td><td><?= escape((string)($after[$key] ?? '')) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endforeach; ?>
<?php if ($hasLayout) require dirname(__DIR__) . '/layout/footer.php'; else { ?></main></body></html><?php } ?>
