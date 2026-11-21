<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aptos físicos vencidos — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
</head>
<body style="background: #F8F9FA; min-height: 100vh; margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
<?php require __DIR__ . '/../layout/nav.php'; ?>
<main id="contenido" style="max-width: 900px; margin: 2rem auto; padding: 0 1rem;">
    <div style="background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0; border-top: 5px solid #1E4D2B; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.07); padding: 2rem;">
        <h1 style="color: #1E4D2B; font-size: 1.5rem; font-weight: 800; margin-top: 0; margin-bottom: 0.75rem;">Aptos físicos vencidos — Requiere atención</h1>
        <p style="color: #475569; font-size: 0.95rem; margin-bottom: 1.5rem; line-height: 1.5;">Dirección: revisar la documentación desde el día siguiente al vencimiento. Esta consulta no cambia el estado del infante ni marca alertas como leídas.</p>
        <?php if (!$rows): ?>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 1rem; color: #64748b; font-size: 0.95rem;">
                <p style="margin: 0;">No hay alertas pendientes de aptos vencidos para infantes activos con matrícula vigente.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 1.5rem;">
                    <caption style="text-align: left; font-weight: 700; color: #1E4D2B; margin-bottom: 0.75rem; font-size: 1rem;">Alertas pendientes de revisión por Dirección</caption>
                    <thead>
                        <tr style="background: #f1f5f9; border-bottom: 2px solid #cbd5e1;">
                            <th scope="col" style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #334155;">Identificador</th>
                            <th scope="col" style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #334155;">Infante</th>
                            <th scope="col" style="padding: 0.75rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #334155;">Vencimiento</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem 1rem; font-size: 0.9rem; color: #0f172a; font-weight: 600;"><?= escape((string)$row['id_infante']) ?></td>
                            <td style="padding: 0.75rem 1rem; font-size: 0.9rem; color: #0f172a;"><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></td>
                            <td style="padding: 0.75rem 1rem; font-size: 0.9rem; color: #dc2626; font-weight: 600;"><?= escape($row['fecha_vencimiento']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <p style="color: #64748b; font-size: 0.85rem; line-height: 1.4; margin-top: 1rem; margin-bottom: 1.5rem;">Una renovación vigente deja de aparecer aquí. La ausencia de alertas no acredita aptitud médica ni ejecución del proceso nocturno.</p>
        <div style="display: flex; gap: 0.75rem;">
            <a href="<?= escape(BASE_PATH) ?>/" style="display: inline-flex; align-items: center; justify-content: center; background: #4A235A; color: #ffffff; padding: 0.6rem 1.25rem; font-weight: 600; font-size: 0.9rem; border-radius: 6px; text-decoration: none;">Volver al inicio</a>
        </div>
    </div>
</main>
</body>
</html>
