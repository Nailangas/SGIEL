<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Liquidación Semanal de Honorarios — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
</head>
<body>
<main>
    <h1>Liquidación Semanal de Honorarios (CU-16)</h1>
    <nav>
        <a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/personal">Personal</a>
        <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas">Jornadas Inconclusas</a>
    </nav>

    <?php if ($error !== ''): ?>
        <p role="alert" style="color: red;"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p role="status" style="color: green;"><?= escape($success) ?></p>
    <?php endif; ?>

    <form method="get" action="<?= escape(BASE_PATH) ?>/liquidacion">
        <label>Colaborador:
            <select name="id_voluntario" required>
                <option value="">Seleccione voluntario...</option>
                <?php foreach ($volunteers as $v): ?>
                    <option value="<?= (int)$v['id_voluntario'] ?>" <?= $selectedId === (int)$v['id_voluntario'] ? 'selected' : '' ?>>
                        <?= escape($v['apellido'] . ', ' . $v['nombre']) ?> (DNI <?= escape($v['dni']) ?> — <?= escape($v['funcion_operativa']) ?> — $<?= escape((string)$v['valor_hora']) ?>/h)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Desde:
            <input type="date" name="desde" value="<?= escape($dateFrom) ?>" required>
        </label>
        <label>Hasta:
            <input type="date" name="hasta" value="<?= escape($dateTo) ?>" required>
        </label>
        <button type="submit">Calcular Haberes</button>
    </form>

    <?php if ($preview): ?>
        <h2>Pre-liquidación: <?= escape($preview['voluntario']['apellido'] . ', ' . $preview['voluntario']['nombre']) ?></h2>
        <p><strong>Período:</strong> <?= escape($preview['fecha_desde']) ?> al <?= escape($preview['fecha_hasta']) ?></p>
        <p><strong>Tarifa horaria vigente:</strong> $<?= number_format($preview['tarifa_hora'], 2) ?></p>

        <?php if (empty($preview['jornadas'])): ?>
            <p><em>El colaborador no registra horas pendientes de liquidación en el período seleccionado.</em></p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Entrada</th>
                        <th>Salida</th>
                        <th>Estado</th>
                        <th>Horas netas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($preview['jornadas'] as $j): ?>
                        <tr>
                            <td><?= escape($j['fecha']) ?></td>
                            <td><?= escape(substr($j['hora_entrada'], 0, 5)) ?></td>
                            <td><?= escape(substr($j['hora_salida'] ?? '', 0, 5)) ?></td>
                            <td><?= escape($j['estado_jornada']) ?></td>
                            <td><?= number_format((float)$j['horas_trabajadas'], 2) ?> hs</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" style="text-align: right;">Total de horas a liquidar:</th>
                        <th><?= number_format($preview['total_horas'], 2) ?> hs</th>
                    </tr>
                    <tr>
                        <th colspan="4" style="text-align: right;">Monto total a abonar:</th>
                        <th>$<?= number_format($preview['monto_total'], 2) ?></th>
                    </tr>
                </tfoot>
            </table>

            <form method="post" action="<?= escape(BASE_PATH) ?>/liquidacion/emitir">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <input type="hidden" name="id_voluntario" value="<?= (int)$preview['voluntario']['id_voluntario'] ?>">
                <input type="hidden" name="desde" value="<?= escape($preview['fecha_desde']) ?>">
                <input type="hidden" name="hasta" value="<?= escape($preview['fecha_hasta']) ?>">
                <button type="submit" style="padding: 10px 16px; font-size: 1.1em; background: #27ae60; color: white;">
                    Confirmar y Emitir Liquidación
                </button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
