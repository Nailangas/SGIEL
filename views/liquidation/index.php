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

    <div class="card" style="background: var(--surface); padding: 1.5rem; border-radius: var(--radius-lg); margin-bottom: 1.5rem; border: 1px solid var(--border); box-shadow: var(--shadow);">
        <h3 style="margin-top: 0; margin-bottom: 1rem; color: var(--primary); font-size: 1.15rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-calculator"></i> Parámetros de Liquidación
        </h3>
        <form method="get" action="<?= escape(BASE_PATH) ?>/liquidacion">
            <label style="font-weight: 700; font-size: 0.9rem;">Colaborador:
                <select name="id_voluntario" required style="margin-top: 0.35rem; margin-bottom: 1rem; border-radius: 10px;">
                    <option value="">Seleccione voluntario...</option>
                    <?php foreach ($volunteers as $v): ?>
                        <option value="<?= (int)$v['id_voluntario'] ?>" <?= $selectedId === (int)$v['id_voluntario'] ? 'selected' : '' ?>>
                            <?= escape($v['apellido'] . ', ' . $v['nombre']) ?> (DNI <?= escape($v['dni']) ?> — <?= escape($v['funcion_operativa']) ?> — $<?= escape((string)$v['valor_hora']) ?>/h)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                <label style="font-weight: 700; font-size: 0.9rem;">Desde:
                    <input type="date" name="desde" value="<?= escape($dateFrom) ?>" required style="margin-top: 0.35rem; border-radius: 10px;">
                </label>
                <label style="font-weight: 700; font-size: 0.9rem;">Hasta:
                    <input type="date" name="hasta" value="<?= escape($dateTo) ?>" required style="margin-top: 0.35rem; border-radius: 10px;">
                </label>
            </div>
            <button type="submit" class="btn btn-accent" style="background-color: var(--accent); color: #ffffff; border-radius: 12px; font-weight: 700;">
                <i class="fa-solid fa-calculator mr-1"></i> Calcular Haberes
            </button>
        </form>
    </div>

    <?php if ($preview): ?>
        <div class="card" style="background: var(--surface); padding: 1.5rem; border-radius: var(--radius-lg); margin-bottom: 1.5rem; border: 1px solid var(--border); box-shadow: var(--shadow);">
            <div style="border-bottom: 2px solid var(--border-light); padding-bottom: 0.75rem; margin-bottom: 1rem;">
                <h2 style="margin: 0; color: var(--primary); font-size: 1.3rem; font-weight: 800;">Pre-liquidación: <?= escape($preview['voluntario']['apellido'] . ', ' . $preview['voluntario']['nombre']) ?></h2>
                <p style="margin: 0.35rem 0 0; color: var(--text-muted); font-size: 0.9rem; font-weight: 500;">
                    <strong>Período:</strong> <span data-iso="<?= escape($preview['fecha_desde']) ?>" title="<?= escape($preview['fecha_desde']) ?>"><?= escape(format_date_ar($preview['fecha_desde'])) ?></span> al <span data-iso="<?= escape($preview['fecha_hasta']) ?>" title="<?= escape($preview['fecha_hasta']) ?>"><?= escape(format_date_ar($preview['fecha_hasta'])) ?></span> &bull; 
                    <strong>Tarifa horaria vigente:</strong> $<?= number_format($preview['tarifa_hora'], 2) ?>
                </p>
            </div>

            <?php if (empty($preview['jornadas'])): ?>
                <p style="color: var(--text-muted); margin: 1rem 0;"><em>El colaborador no registra horas pendientes de liquidación en el período seleccionado.</em></p>
            <?php else: ?>
                <div style="overflow-x: auto; margin-bottom: 1.5rem;">
                    <table style="width: 100%; border-collapse: collapse; margin: 0; border-radius: var(--radius-lg); overflow: hidden;">
                        <thead>
                            <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
                                <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">Fecha</th>
                                <th style="padding: 0.75rem 0.85rem; text-align: left;">Entrada</th>
                                <th style="padding: 0.75rem 0.85rem; text-align: left;">Salida</th>
                                <th style="padding: 0.75rem 0.85rem; text-align: left;">Estado</th>
                                <th style="padding: 0.75rem 0.85rem; text-align: right;">Horas netas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($preview['jornadas'] as $j): ?>
                                <tr style="border-bottom: 1px solid var(--border);">
                                    <td style="padding: 0.65rem 0.85rem; font-weight: 600; white-space: nowrap;" data-iso="<?= escape($j['fecha']) ?>" title="<?= escape($j['fecha']) ?>"><?= escape(format_date_ar($j['fecha'])) ?></td>
                                    <td style="padding: 0.65rem 0.85rem;"><?= escape(substr($j['hora_entrada'], 0, 5)) ?></td>
                                    <td style="padding: 0.65rem 0.85rem;"><?= escape(substr($j['hora_salida'] ?? '', 0, 5)) ?></td>
                                    <td style="padding: 0.65rem 0.85rem;">
                                        <?php if ($j['estado_jornada'] === 'Cerrada'): ?>
                                            <span class="badge badge-success"><?= escape($j['estado_jornada']) ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-purple"><?= escape($j['estado_jornada']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 0.65rem 0.85rem; text-align: right; font-weight: 600;"><?= number_format((float)$j['horas_trabajadas'], 2) ?> hs</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr style="background: var(--surface-alt); border-top: 2px solid var(--border);">
                                <th colspan="4" style="padding: 0.75rem 0.85rem; text-align: right;">Total de horas a liquidar:</th>
                                <th style="padding: 0.75rem 0.85rem; text-align: right; font-size: 1.05rem; color: var(--primary);"><?= number_format($preview['total_horas'], 2) ?> hs</th>
                            </tr>
                            <tr style="background: var(--surface-alt);">
                                <th colspan="4" style="padding: 0.75rem 0.85rem; text-align: right;">Monto total a abonar:</th>
                                <th style="padding: 0.75rem 0.85rem; text-align: right; font-size: 1.15rem; color: var(--accent);">$<?= number_format($preview['monto_total'], 2) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <form method="post" action="<?= escape(BASE_PATH) ?>/liquidacion/emitir">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="id_voluntario" value="<?= (int)$preview['voluntario']['id_voluntario'] ?>">
                    <input type="hidden" name="desde" value="<?= escape($preview['fecha_desde']) ?>">
                    <input type="hidden" name="hasta" value="<?= escape($preview['fecha_hasta']) ?>">
                    <button type="submit" class="btn btn-accent" style="padding: 10px 24px; font-size: 1.05rem; background-color: var(--accent); color: #ffffff;">
                        <i class="fa-solid fa-file-invoice mr-1"></i> Confirmar y Emitir Liquidación
                    </button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
