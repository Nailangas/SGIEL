<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pólizas de Seguro Institucional — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
</head>
<body>
<main>
    <h1>Pólizas de Seguro Institucional (Convenio EBY — CU-37)</h1>
    <nav>
        <a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/personal">Personal</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes">Infantes</a>
    </nav>

    <?php if ($error !== ''): ?>
        <p role="alert" style="color: red;"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p role="status" style="color: green; font-weight: bold;"><?= escape($success) ?></p>
    <?php endif; ?>

    <h2>Registrar Nueva Póliza</h2>
    <form method="post" action="<?= escape(BASE_PATH) ?>/seguros/guardar">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <label>Número de Póliza:
            <input type="text" name="numero_poliza" required maxlength="60">
        </label>
        <label>Compañía Aseguradora:
            <input type="text" name="compania_aseguradora" required maxlength="100">
        </label>
        <label>Tipo de Cobertura:
            <select name="tipo_cobertura" required>
                <?php foreach ($coverages as $cov): ?>
                    <option value="<?= escape($cov) ?>"><?= escape($cov) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Vigencia Desde:
            <input type="date" name="fecha_vigencia_desde" value="<?= date('Y-m-d') ?>" required>
        </label>
        <label>Fecha Vencimiento:
            <input type="date" name="fecha_vencimiento" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required>
        </label>
        <button type="submit">Registrar Póliza Oficial</button>
    </form>

    <h2>Pólizas Registradas</h2>
    <?php if (empty($policies)): ?>
        <p><em>No hay pólizas de seguro registradas en el sistema.</em></p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Nº Póliza</th>
                    <th>Compañía</th>
                    <th>Tipo de Cobertura</th>
                    <th>Desde</th>
                    <th>Vencimiento</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($policies as $p): ?>
                    <tr>
                        <td><strong><?= escape($p['numero_poliza']) ?></strong></td>
                        <td><?= escape($p['compania_aseguradora']) ?></td>
                        <td><?= escape($p['tipo_cobertura']) ?></td>
                        <td><?= escape($p['fecha_vigencia_desde']) ?></td>
                        <td><?= escape($p['fecha_vencimiento']) ?></td>
                        <td><span style="color: green; font-weight: bold;"><?= escape($p['estado_poliza']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>
</body>
</html>
