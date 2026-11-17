<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aptos físicos vencidos — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
</head>
<body>
<?php require __DIR__ . '/../layout/nav.php'; ?>
<main id="contenido">
    <h1>Aptos físicos vencidos — Requiere atención</h1>
    <p>Dirección: revisar la documentación desde el día siguiente al vencimiento. Esta consulta no cambia el estado del infante ni marca alertas como leídas.</p>
    <?php if (!$rows): ?>
        <p>No hay alertas pendientes de aptos vencidos para infantes activos con matrícula vigente.</p>
    <?php else: ?>
        <table>
            <caption>Alertas pendientes de revisión por Dirección</caption>
            <thead><tr><th scope="col">Identificador</th><th scope="col">Infante</th><th scope="col">Vencimiento</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr><td><?= escape((string)$row['id_infante']) ?></td><td><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></td><td><?= escape($row['fecha_vencimiento']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <p>Una renovación vigente deja de aparecer aquí. La ausencia de alertas no acredita aptitud médica ni ejecución del proceso nocturno.</p>
    <a href="<?= escape(BASE_PATH) ?>/">Volver al inicio</a>
</main>
</body>
</html>
