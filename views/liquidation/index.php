<?php
$pageHeading = 'Liquidación Semanal de Honorarios (CU-16)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>

    <?php if ($error !== ''): ?>
        <p role="alert"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success"><?= escape($success) ?></p>
    <?php endif; ?>

    <div style="background: var(--surface-alt); padding: 1.25rem; border-radius: var(--radius); margin-bottom: 1.5rem; border: 1.5px solid var(--border);">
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
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <label>Desde:
            <input type="date" name="desde" value="<?= escape($dateFrom) ?>" required>
        </label>
        <label>Hasta:
            <input type="date" name="hasta" value="<?= escape($dateTo) ?>" required>
        </label>
        </div>
        <button type="submit" class="btn btn-accent"><i class="fa-solid fa-calculator mr-1"></i> Calcular Haberes</button>
    </form>
    </div>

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
                <button type="submit" class="btn btn-accent" style="padding: 10px 20px; font-size: 1.05rem;">
                    <i class="fa-solid fa-file-invoice mr-1"></i> Confirmar y Emitir Liquidación
                </button>
            </form>
        <?php endif; ?>
    <?php endif; ?>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
