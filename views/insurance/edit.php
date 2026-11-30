<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
$pageHeading = $action === 'renovar' ? 'Renovar póliza de seguro' : 'Actualizar póliza de seguro';
if ($hasLayout) {
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= escape($pageHeading) ?> — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head><body style="background: var(--bg); min-height: 100vh; margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;"><main style="max-width: 1000px; margin: 2rem auto; padding: 0 1rem;">
<h1 style="color: var(--primary); font-weight: 800; font-size: 1.6rem; margin-top: 0; margin-bottom: 0.5rem;"><?= escape($pageHeading) ?></h1>
<?php } ?>
<div style="margin-bottom: 1.25rem;">
    <a href="<?= escape(BASE_PATH) ?>/seguros" style="display: inline-flex; align-items: center; gap: 0.35rem; color: var(--accent); font-weight: 600; text-decoration: none; font-size: 0.9rem;"><i class="fa-solid fa-arrow-left"></i> Volver a pólizas</a>
</div>

<div class="sgiel-settings-card" style="background: var(--surface); border-radius: var(--radius-lg); border: 1.5px solid var(--border); border-top: 5px solid var(--primary); box-shadow: var(--shadow-sm); padding: 1.5rem 2rem; margin-bottom: 2rem;">
    <p style="color: var(--text-muted); font-size: 0.95rem; margin-top: 0; margin-bottom: 1rem; line-height: 1.5;">El número identifica el contrato y no puede cambiar. Se conserva cada versión anterior.</p>
    <?php if ($action === 'renovar'): ?>
    <p style="color: var(--primary); background: var(--surface-alt); border-left: 4px solid var(--primary); padding: 0.75rem 1rem; border-radius: var(--radius); font-weight: 600; font-size: 0.9rem; margin-bottom: 1.25rem;">Indique las fechas del contrato renovado: el vencimiento debe ser posterior al actual. Las fechas no se cambian automáticamente.</p>
    <?php endif; ?>

    <form method="post" action="<?= escape(BASE_PATH) ?>/seguros/editar" style="display: flex; flex-direction: column; gap: 1rem;">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= escape((string)$policy['id_poliza']) ?>">
        <input type="hidden" name="accion" value="<?= escape($action) ?>">
        <input type="hidden" name="revision" value="<?= escape($revision) ?>">
        <div class="sgiel-settings-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 600; color: var(--text);">
                <span style="display: inline-flex; align-items: center;">Número de Póliza: <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">Identificador único del contrato; permanece bloqueado para preservar trazabilidad.</span></span></span>
                <input name="numero_poliza" value="<?= escape($policy['numero_poliza']) ?>" readonly style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background: var(--surface-alt); color: var(--text-muted); cursor: not-allowed;">
            </label>
            <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 600; color: var(--text);">
                <span style="display: inline-flex; align-items: center;">Compañía Aseguradora: <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">Nombre de la compañía emisora de la póliza (ej. Nación Seguros, Sancor Seguros).</span></span></span>
                <input name="compania_aseguradora" value="<?= escape($policy['compania_aseguradora']) ?>" required maxlength="100" style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background: var(--surface); color: var(--text);">
            </label>
            <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 600; color: var(--text);">
                <span style="display: inline-flex; align-items: center;">Tipo de Cobertura: <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">Cobertura obligatoria del Convenio EBY asignada a este contrato.</span></span></span>
                <select name="tipo_cobertura" class="form-control" required style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background-color: var(--surface); color: var(--text);">
                    <?php foreach ($coverages as $coverage): ?>
                    <option value="<?= escape($coverage) ?>" <?= $coverage === $policy['tipo_cobertura'] ? 'selected' : '' ?>><?= escape($coverage === 'Edilicio EBY' ? 'Edificio EBY' : $coverage) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <div class="sgiel-settings-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 600; color: var(--text);">
                <span style="display: inline-flex; align-items: center;">Vigencia Desde: <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">Fecha de inicio del período de vigencia.</span></span></span>
                <input type="date" name="fecha_vigencia_desde" value="<?= escape($policy['fecha_vigencia_desde']) ?>" required style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background: var(--surface); color: var(--text);">
            </label>
            <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 600; color: var(--text);">
                <span style="display: inline-flex; align-items: center;">Fecha Vencimiento: <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content"><?= $action === 'renovar' ? 'Debe ser posterior al vencimiento actual.' : 'Fecha de finalización del contrato.' ?></span></span></span>
                <input type="date" name="fecha_vencimiento" value="<?= escape($policy['fecha_vencimiento']) ?>" required style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background: var(--surface); color: var(--text);">
            </label>
        </div>
        <p style="color: var(--text-muted); font-size: 0.88rem; margin: 0.25rem 0;">Estado actual: <strong><?= escape($policy['estado_poliza']) ?></strong>. Si otra operación cambia la póliza, deberá recargar antes de guardar.</p>
        <div style="margin-top: 0.5rem; display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center;">
            <button type="submit" class="btn btn-accent" style="margin: 0; background-color: var(--accent); color: #ffffff; padding: 0.65rem 1.4rem; font-weight: 700; font-size: 0.92rem; border: none; border-radius: var(--radius); cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; transition: background 0.2s;"><?= $action === 'renovar' ? 'Renovar póliza' : 'Guardar actualización' ?></button>
            <a href="<?= escape(BASE_PATH) ?>/seguros" class="btn btn-secondary" style="margin: 0; padding: 0.65rem 1.2rem; text-decoration: none;">Cancelar</a>
        </div>
    </form>
</div>

<div style="background: var(--surface); border-radius: var(--radius-lg); border: 1.5px solid var(--border); border-top: 5px solid var(--primary); box-shadow: var(--shadow-sm); padding: 1.5rem 2rem;">
    <h2 style="color: var(--primary); font-size: 1.25rem; font-weight: 700; margin-top: 0; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-clock-rotate-left"></i> Historial del contrato</h2>
    <p style="color: var(--text-muted); font-size: 0.88rem; line-height: 1.5; margin-bottom: 1.5rem;">La fecha de captura es la de esta operación, no la fecha original del contrato. Baseline identifica la fila anterior observada al primer cambio; su autor y fecha históricos son desconocidos.</p>
    <?php if (!$versions): ?>
        <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 1rem; color: var(--text-muted); font-size: 0.92rem;">
            <p style="margin: 0;">No hay versiones capturadas todavía.</p>
        </div>
    <?php endif; ?>
    <?php foreach ($versions as $version): ?>
    <section style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 1.25rem; margin-bottom: 1.25rem;">
        <h3 style="color: #1E4D2B; font-size: 1.05rem; font-weight: 700; margin-top: 0; margin-bottom: 0.35rem;">Versión <?= escape((string)$version['version']) ?> — <?= escape($version['operacion']) ?></h3>
        <p style="color: #64748b; font-size: 0.85rem; margin-top: 0; margin-bottom: 1rem;">Operación capturada: <?= escape($version['capturado_en']) ?>. Usuario del cambio: <?= escape((string)$version['id_usuario']) ?>. Origen anterior: <?= escape($version['origen_anterior']) ?>.</p>
        <p id="history-hint-<?= escape((string)$version['version']) ?>" style="color: var(--text-muted); font-size: 0.85rem;">Use las flechas izquierda y derecha para desplazarse por la tabla cuando sea necesario.</p>
        <div style="overflow-x: auto;" tabindex="0" role="region" aria-label="Historial de la versión <?= escape((string)$version['version']) ?>" aria-describedby="history-hint-<?= escape((string)$version['version']) ?>">
            <table style="width: 100%; border-collapse: collapse; background: #ffffff; border-radius: 4px; overflow: hidden; border: 1px solid #e2e8f0;">
                <thead>
                    <tr style="background: #f1f5f9; border-bottom: 2px solid #cbd5e1;">
                        <th style="padding: 0.6rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #334155; width: 25%;">Campo</th>
                        <th style="padding: 0.6rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #334155; width: 37%;">Antes</th>
                        <th style="padding: 0.6rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #334155; width: 38%;">Después</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $before = json_decode($version['anterior'], true, 512, JSON_THROW_ON_ERROR);
                $after = json_decode($version['posterior'], true, 512, JSON_THROW_ON_ERROR);
                foreach (['numero_poliza'=>'Número', 'compania_aseguradora'=>'Compañía', 'tipo_cobertura'=>'Cobertura', 'fecha_vigencia_desde'=>'Desde', 'fecha_vencimiento'=>'Vencimiento', 'estado_poliza'=>'Estado'] as $key=>$label): ?>
                <tr style="border-bottom: 1px solid #e2e8f0;">
                    <th style="padding: 0.6rem 0.85rem; text-align: left; font-size: 0.85rem; font-weight: 600; color: #475569; background: #f8fafc;"><?= escape($label) ?></th>
                    <td style="padding: 0.6rem 0.85rem; font-size: 0.85rem; color: #334155;"><?= escape((string)($before[$key] ?? '')) ?></td>
                    <td style="padding: 0.6rem 0.85rem; font-size: 0.85rem; color: #0f172a; font-weight: 600;"><?= escape((string)($after[$key] ?? '')) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endforeach; ?>
</div>

<?php if ($hasLayout) require dirname(__DIR__) . '/layout/footer.php'; else { ?></main></body></html><?php } ?>
