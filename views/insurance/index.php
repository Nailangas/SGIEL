<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Pólizas de Seguro Institucional (Convenio EBY — CU-37)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pólizas de Seguro Institucional (CU-37) — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body style="background: var(--bg); min-height: 100vh; margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;"><main style="max-width: 1100px; margin: 2rem auto; padding: 0 1rem;">
<h1 style="color: var(--primary); font-weight: 800; font-size: 1.6rem; margin-top: 0; margin-bottom: 0.5rem;">Pólizas de Seguro Institucional (CU-37)</h1><a href="<?= escape(BASE_PATH) ?>/" style="color: #4A235A; text-decoration: none; font-weight: 600; font-size: 0.9rem;">&larr; Volver al Inicio</a>
<?php } ?>

    <?php if ($error !== ''): ?>
        <p role="alert"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success"><?= escape($success) ?></p>
    <?php endif; ?>

    <!-- Tarjeta Formulario de Alta de Alto Contraste -->
    <div style="background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); border-top: 5px solid #1E4D2B; box-shadow: var(--shadow); padding: 1.5rem 2rem; margin-bottom: 2rem;">
        <h2 style="color: #1E4D2B; font-size: 1.25rem; font-weight: 800; margin-top: 0; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-file-circle-plus"></i> Registrar Nueva Póliza Oficial</h2>
        <form method="post" action="<?= escape(BASE_PATH) ?>/seguros/guardar" style="display: flex; flex-direction: column; gap: 1rem;">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 700; color: var(--text);">Número de Póliza:
                    <input type="text" name="numero_poliza" required maxlength="60" placeholder="Ej: POL-2026-EBY-01" style="padding: 0.6rem 0.8rem; border: 1.5px solid var(--border); border-radius: 10px; font-size: 0.95rem; background: var(--surface); color: var(--text); font-weight: 600;">
                </label>
                <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 700; color: var(--text);">Compañía Aseguradora:
                    <input type="text" name="compania_aseguradora" required maxlength="100" placeholder="Ej: Nación Seguros S.A." style="padding: 0.6rem 0.8rem; border: 1.5px solid var(--border); border-radius: 10px; font-size: 0.95rem; background: var(--surface); color: var(--text); font-weight: 600;">
                </label>
                <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 700; color: var(--text);">Tipo de Cobertura:
                    <select name="tipo_cobertura" required style="padding: 0.6rem 0.8rem; border: 1.5px solid var(--border); border-radius: 10px; font-size: 0.95rem; background: var(--surface); color: var(--text); font-weight: 600;">
                        <?php foreach ($coverages as $cov): ?>
                            <option value="<?= escape($cov) ?>"><?= escape($cov) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 700; color: var(--text);">Vigencia Desde:
                    <input type="date" name="fecha_vigencia_desde" value="<?= date('Y-m-d') ?>" required style="padding: 0.6rem 0.8rem; border: 1.5px solid var(--border); border-radius: 10px; font-size: 0.95rem; background: var(--surface); color: var(--text); font-weight: 600;">
                </label>
                <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 700; color: var(--text);">Fecha Vencimiento:
                    <input type="date" name="fecha_vencimiento" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required style="padding: 0.6rem 0.8rem; border: 1.5px solid var(--border); border-radius: 10px; font-size: 0.95rem; background: var(--surface); color: var(--text); font-weight: 600;">
                </label>
            </div>
            <div style="margin-top: 0.5rem;">
                <button type="submit" class="btn btn-accent" style="background-color: #4A235A; color: #ffffff; padding: 0.7rem 1.5rem; font-weight: 700; font-size: 0.92rem; border: none; border-radius: 12px; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; transition: all 0.2s;"><i class="fa-solid fa-shield-halved text-amber-300"></i> Registrar Póliza Oficial</button>
            </div>
        </form>
    </div>

    <!-- Tarjeta Listado de Pólizas de Alto Contraste -->
    <div style="background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); border-top: 5px solid #1E4D2B; box-shadow: var(--shadow); padding: 1.5rem 2rem;">
        <h2 style="color: #1E4D2B; font-size: 1.25rem; font-weight: 800; margin-top: 0; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-table-list"></i> Pólizas Registradas</h2>
        <?php if (empty($policies)): ?>
            <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 10px; padding: 1.25rem; color: var(--text-muted); font-size: 0.95rem;">
                <em>No hay pólizas de seguro registradas en el sistema.</em>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="insurance-table" style="width: 100%; border-collapse: collapse; margin: 0; border-radius: var(--radius-lg); overflow: hidden; white-space: nowrap;">
                    <thead>
                        <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Nº Póliza</th>
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Compañía</th>
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Tipo de Cobertura</th>
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Desde</th>
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Vencimiento</th>
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Estado</th>
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Acciones e historial</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($policies as $p): ?>
                            <tr>
                                <td style="white-space: nowrap;"><strong><?= escape($p['numero_poliza']) ?></strong></td>
                                <td style="white-space: nowrap;"><?= escape($p['compania_aseguradora']) ?></td>
                                <td style="white-space: nowrap;"><?= escape($p['tipo_cobertura']) ?></td>
                                <td style="white-space: nowrap;" data-iso="<?= escape($p['fecha_vigencia_desde']) ?>" title="<?= escape($p['fecha_vigencia_desde']) ?>"><i class="fa-regular fa-calendar mr-1" style="color: var(--accent);"></i> <?= escape(format_date_ar($p['fecha_vigencia_desde'])) ?></td>
                                <td style="white-space: nowrap;" data-iso="<?= escape($p['fecha_vencimiento']) ?>" title="<?= escape($p['fecha_vencimiento']) ?>"><i class="fa-regular fa-calendar-check mr-1" style="color: var(--primary);"></i> <?= escape(format_date_ar($p['fecha_vencimiento'])) ?></td>
                                <td style="white-space: nowrap;">
                                    <?php if ($p['estado_poliza'] === 'Vigente'): ?>
                                        <span class="badge badge-success" style="display: inline-flex; align-items: center; gap: 0.25rem; font-weight: 700; font-size: 0.8rem; padding: 0.25rem 0.65rem; border-radius: 999px; white-space: nowrap;"><i class="fa-solid fa-shield-check"></i> Vigente</span>
                                    <?php elseif ($p['estado_poliza'] === 'Proxima a Vencer'): ?>
                                        <span class="badge badge-warning animate-pulse" style="display: inline-flex; align-items: center; gap: 0.25rem; font-weight: 700; font-size: 0.8rem; padding: 0.25rem 0.65rem; border-radius: 999px; white-space: nowrap;"><i class="fa-solid fa-triangle-exclamation"></i> Próxima a Vencer</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger" style="display: inline-flex; align-items: center; gap: 0.25rem; font-weight: 700; font-size: 0.8rem; padding: 0.25rem 0.65rem; border-radius: 999px; white-space: nowrap;"><i class="fa-solid fa-circle-xmark"></i> Vencida</span>
                                    <?php endif; ?>
                                </td>
                                <td style="white-space: nowrap;">
                                    <div style="display: inline-flex; gap: 0.4rem; align-items: center; white-space: nowrap;">
                                        <a href="<?= escape(BASE_PATH . '/seguros/editar?id=' . $p['id_poliza'] . '&accion=actualizar') ?>" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem; border-radius: 6px; font-weight: 600; text-decoration: none; font-size: 0.82rem; white-space: nowrap;"><i class="fa-solid fa-clock-rotate-left mr-1"></i> Actualizar / historial</a>
                                        <a href="<?= escape(BASE_PATH . '/seguros/editar?id=' . $p['id_poliza'] . '&accion=renovar') ?>" class="btn btn-accent" style="display: inline-flex; align-items: center; gap: 0.35rem; background: #4A235A; color: #ffffff; padding: 0.35rem 0.75rem; border-radius: 6px; font-weight: 600; text-decoration: none; font-size: 0.82rem; border: none; white-space: nowrap;"><i class="fa-solid fa-arrows-rotate mr-1 text-amber-300"></i> Renovar</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
