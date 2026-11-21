<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Pólizas de Seguro Institucional (Convenio EBY — CU-37)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pólizas de Seguro Institucional (CU-37) — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body style="background: #F8F9FA; min-height: 100vh; margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;"><main style="max-width: 1100px; margin: 2rem auto; padding: 0 1rem;">
<h1 style="color: #1E4D2B; font-weight: 800; font-size: 1.6rem; margin-top: 0; margin-bottom: 0.5rem;">Pólizas de Seguro Institucional (CU-37)</h1><a href="<?= escape(BASE_PATH) ?>/" style="color: #4A235A; text-decoration: none; font-weight: 600; font-size: 0.9rem;">&larr; Volver al Inicio</a>
<?php } ?>

    <?php if ($error !== ''): ?>
        <p role="alert" style="color: #b91c1c; background: #fef2f2; border-left: 4px solid #ef4444; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 600; margin-bottom: 1.25rem;"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success" style="color: #15803d; background: #f0fdf4; border-left: 4px solid #1E4D2B; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 600; margin-bottom: 1.25rem;"><?= escape($success) ?></p>
    <?php endif; ?>

    <!-- Tarjeta Formulario de Alta -->
    <div style="background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0; border-top: 5px solid #1E4D2B; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.07); padding: 1.5rem 2rem; margin-bottom: 2rem;">
        <h2 style="color: #1E4D2B; font-size: 1.25rem; font-weight: 700; margin-top: 0; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-file-circle-plus"></i> Registrar Nueva Póliza</h2>
        <form method="post" action="<?= escape(BASE_PATH) ?>/seguros/guardar" style="display: flex; flex-direction: column; gap: 1rem;">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 600; color: #334155;">Número de Póliza:
                    <input type="text" name="numero_poliza" required maxlength="60" placeholder="Ej: POL-2026-EBY-01" style="padding: 0.55rem 0.75rem; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; background: #ffffff; color: #1e293b;">
                </label>
                <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 600; color: #334155;">Compañía Aseguradora:
                    <input type="text" name="compania_aseguradora" required maxlength="100" placeholder="Ej: Nación Seguros S.A." style="padding: 0.55rem 0.75rem; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; background: #ffffff; color: #1e293b;">
                </label>
                <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 600; color: #334155;">Tipo de Cobertura:
                    <select name="tipo_cobertura" required style="padding: 0.55rem 0.75rem; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; background: #ffffff; color: #1e293b;">
                        <?php foreach ($coverages as $cov): ?>
                            <option value="<?= escape($cov) ?>"><?= escape($cov) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 600; color: #334155;">Vigencia Desde:
                    <input type="date" name="fecha_vigencia_desde" value="<?= date('Y-m-d') ?>" required style="padding: 0.55rem 0.75rem; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; background: #ffffff; color: #1e293b;">
                </label>
                <label style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 600; color: #334155;">Fecha Vencimiento:
                    <input type="date" name="fecha_vencimiento" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required style="padding: 0.55rem 0.75rem; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; background: #ffffff; color: #1e293b;">
                </label>
            </div>
            <div style="margin-top: 0.5rem;">
                <button type="submit" style="background-color: #4A235A; color: #ffffff; padding: 0.65rem 1.4rem; font-weight: 700; font-size: 0.92rem; border: none; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; transition: background 0.2s;"><i class="fa-solid fa-shield-halved"></i> Registrar Póliza Oficial</button>
            </div>
        </form>
    </div>

    <!-- Tarjeta Listado de Pólizas -->
    <div style="background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0; border-top: 5px solid #1E4D2B; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.07); padding: 1.5rem 2rem;">
        <h2 style="color: #1E4D2B; font-size: 1.25rem; font-weight: 700; margin-top: 0; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-table-list"></i> Pólizas Registradas</h2>
        <?php if (empty($policies)): ?>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 1.25rem; color: #64748b; font-size: 0.95rem;">
                <em>No hay pólizas de seguro registradas en el sistema.</em>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f1f5f9; border-bottom: 2px solid #cbd5e1;">
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #334155;">Nº Póliza</th>
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #334155;">Compañía</th>
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #334155;">Tipo de Cobertura</th>
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #334155;">Desde</th>
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #334155;">Vencimiento</th>
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #334155;">Estado</th>
                            <th style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #334155;">Acciones e historial</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($policies as $p): ?>
                            <tr style="border-bottom: 1px solid #e2e8f0; background: #ffffff;">
                                <td style="padding: 0.75rem 1rem; font-size: 0.9rem; color: #1E4D2B;"><strong style="font-weight: 700;"><?= escape($p['numero_poliza']) ?></strong></td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.9rem; color: #334155;"><?= escape($p['compania_aseguradora']) ?></td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.9rem; color: #334155;"><?= escape($p['tipo_cobertura']) ?></td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.9rem; color: #334155;"><?= escape($p['fecha_vigencia_desde']) ?></td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.9rem; color: #334155; font-weight: 600;"><?= escape($p['fecha_vencimiento']) ?></td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.85rem;">
                                    <?php if ($p['estado_poliza'] === 'Vigente'): ?>
                                        <span class="badge badge-success" style="display: inline-flex; align-items: center; gap: 0.25rem; background: #dcfce7; color: #15803d; padding: 0.25rem 0.6rem; border-radius: 9999px; font-weight: 700; font-size: 0.8rem; border: 1px solid #86efac;"><i class="fa-solid fa-shield-check"></i> Vigente</span>
                                    <?php elseif ($p['estado_poliza'] === 'Proxima a Vencer'): ?>
                                        <span class="badge badge-warning animate-pulse" style="display: inline-flex; align-items: center; gap: 0.25rem; background: #fef9c3; color: #854d0e; padding: 0.25rem 0.6rem; border-radius: 9999px; font-weight: 700; font-size: 0.8rem; border: 1px solid #fde047;"><i class="fa-solid fa-triangle-exclamation"></i> Próxima a Vencer</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger" style="display: inline-flex; align-items: center; gap: 0.25rem; background: #fee2e2; color: #b91c1c; padding: 0.25rem 0.6rem; border-radius: 9999px; font-weight: 700; font-size: 0.8rem; border: 1px solid #fca5a5;"><i class="fa-solid fa-circle-xmark"></i> Vencida</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.88rem; white-space: nowrap;">
                                    <div style="display: inline-flex; gap: 0.5rem; align-items: center;">
                                        <a href="<?= escape(BASE_PATH . '/seguros/editar?id=' . $p['id_poliza'] . '&accion=actualizar') ?>" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 0.35rem; background: #ffffff; color: #1E4D2B; padding: 0.35rem 0.75rem; border-radius: 6px; font-weight: 600; text-decoration: none; border: 1.5px solid #1E4D2B; font-size: 0.82rem;"><i class="fa-solid fa-clock-rotate-left mr-1"></i> Actualizar / historial</a>
                                        <a href="<?= escape(BASE_PATH . '/seguros/editar?id=' . $p['id_poliza'] . '&accion=renovar') ?>" class="btn btn-accent" style="display: inline-flex; align-items: center; gap: 0.35rem; background: #4A235A; color: #ffffff; padding: 0.35rem 0.75rem; border-radius: 6px; font-weight: 600; text-decoration: none; font-size: 0.82rem; border: none;"><i class="fa-solid fa-arrows-rotate mr-1"></i> Renovar</a>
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
