<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aptos físicos vencidos — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
</head>
<body style="background: var(--bg); color: var(--text); min-height: 100vh; margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
<?php require __DIR__ . '/../layout/particles.php'; ?>
<?php require __DIR__ . '/../layout/nav.php'; ?>
<main id="contenido" style="max-width: 900px; margin: 2rem auto; padding: 0 1rem;">
    <div style="background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); border-top: 5px solid var(--primary); box-shadow: var(--shadow); padding: 2rem;">
        <h1 style="color: var(--primary); font-size: 1.5rem; font-weight: 800; margin-top: 0; margin-bottom: 0.75rem;">Aptos físicos vencidos — Requiere atención</h1>
        <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 1.5rem; line-height: 1.5; font-weight: 500;">Dirección: revisar la documentación desde el día siguiente al vencimiento. Esta consulta no cambia el estado del infante ni marca alertas como leídas.</p>
        <?php if (!$rows): ?>
            <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 10px; padding: 1rem; color: var(--text-muted); font-size: 0.95rem;">
                <p style="margin: 0;">No hay alertas pendientes de aptos vencidos para infantes activos con matrícula vigente.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 1.5rem; border-radius: var(--radius-lg); overflow: hidden;">
                    <caption style="text-align: left; font-weight: 800; color: var(--primary); margin-bottom: 0.75rem; font-size: 1rem;">Alertas pendientes de revisión por Dirección</caption>
                    <thead>
                        <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
                            <th scope="col" style="padding: 0.85rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Identificador</th>
                            <th scope="col" style="padding: 0.85rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Infante</th>
                            <th scope="col" style="padding: 0.85rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Vencimiento</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td style="white-space: nowrap;"><?= escape((string)$row['id_infante']) ?></td>
                            <td style="white-space: nowrap;"><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></td>
                            <td style="white-space: nowrap;" data-iso="<?= escape($row['fecha_vencimiento']) ?>" title="<?= escape($row['fecha_vencimiento']) ?>"><i class="fa-regular fa-calendar-xmark mr-1 text-amber-500"></i> <?= escape(format_date_ar($row['fecha_vencimiento'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <p style="color: var(--text-muted); font-size: 0.85rem; line-height: 1.4; margin-top: 1rem; margin-bottom: 1.5rem;">Una renovación vigente deja de aparecer aquí. La ausencia de alertas no acredita aptitud médica ni ejecución del proceso nocturno.</p>
        <div style="display: flex; gap: 0.75rem;">
            <a href="<?= escape(BASE_PATH) ?>/" class="btn btn-accent" style="display: inline-flex; align-items: center; justify-content: center; background: var(--accent); color: #ffffff; padding: 0.65rem 1.35rem; font-weight: 700; font-size: 0.9rem; border-radius: 12px; text-decoration: none;">Volver al inicio</a>
        </div>
    </div>
</main>
</body>
</html>
