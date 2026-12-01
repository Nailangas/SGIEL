<?php
$pageHeading = 'Liquidación Semanal de Honorarios (CU-16)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';

$formatHoursShort = static function (float $hours): string {
    $s = number_format($hours, 2, '.', '');
    $s = rtrim($s, '0');
    if (str_ends_with($s, '.')) {
        $s .= '0';
    }
    return $s;
};
$buildRegularizeUrl = static function (array $vol, string $from, string $to): string {
    return BASE_PATH . '/jornadas/inconclusas?' . http_build_query([
        'q' => (string)($vol['dni'] ?? ''),
        'return_to' => 'liquidacion',
        'voluntario_id' => (int)($vol['id_voluntario'] ?? 0),
        'desde' => $from,
        'hasta' => $to,
    ]);
};
?>

    <?php if ($error !== ''): ?>
        <p role="alert"><?= escape($error) ?></p>
        <?php if (!empty($blockedVolunteer) && !empty($blockedVolunteer['dni'])): ?>
            <div style="background: #fef2f2; border: 1.5px solid #fca5a5; border-left: 5px solid #dc2626; border-radius: var(--radius); padding: 0.9rem 1.15rem; margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; gap: 0.85rem; flex-wrap: wrap;">
                <div style="font-size: 0.9rem; color: #7f1d1d;">
                    <strong>Bloqueo RN-03 — <?= escape(($blockedVolunteer['apellido'] ?? '') . ', ' . ($blockedVolunteer['nombre'] ?? '')) ?> (DNI <?= escape((string)$blockedVolunteer['dni']) ?>):</strong>
                    regularizá las jornadas inconclusas pendientes para habilitar el cálculo y emisión de haberes.
                </div>
                <a href="<?= escape($buildRegularizeUrl($blockedVolunteer, (string)$dateFrom, (string)$dateTo)) ?>" class="btn btn-accent" style="margin: 0; background-color: #b91c1c; color: #ffffff; text-decoration: none; border-radius: 10px; font-weight: 700; white-space: nowrap;">
                    <i class="fa-solid fa-gavel mr-1"></i> Regularizar inconclusas (CU-15)
                </a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success"><?= escape($success) ?></p>
    <?php endif; ?>

    <div class="card" style="background: var(--surface); padding: 1.5rem; border-radius: var(--radius-lg); margin-bottom: 1.5rem; border: 1px solid var(--border); border-top: 4px solid var(--primary); box-shadow: var(--shadow);">
        <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem;">
            <div>
                <h3 style="margin: 0; color: var(--primary); font-size: 1.15rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-users-viewfinder"></i> Estado del Plantel en la Semana Seleccionada
                    <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre liquidación semanal"></i><span class="sgiel-tooltip-content">Congela la tarifa vigente al emitir la liquidación y genera el recibo A4 en PDF. Las jornadas inconclusas bloquean la emisión hasta regularizarse.</span></span>
                </h3>
                <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: 600;">
                    Período: <?= escape(format_date_ar((string)$dateFrom)) ?> al <?= escape(format_date_ar((string)$dateTo)) ?>
                </span>
            </div>
            <div style="display: flex; gap: 0.5rem; align-items: flex-end; flex-wrap: wrap;">
                <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas" class="btn btn-secondary" style="margin: 0; padding: 0.42rem 0.85rem; font-size: 0.82rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;">
                    <i class="fa-solid fa-triangle-exclamation text-amber-500"></i> Jornadas Inconclusas
                </a>
                <form method="get" action="<?= escape(BASE_PATH) ?>/liquidacion" style="display: flex; gap: 0.5rem; align-items: flex-end; flex-wrap: wrap; margin: 0;">
                    <?php if ($selectedId): ?><input type="hidden" name="id_voluntario" value="<?= (int)$selectedId ?>"><?php endif; ?>
                    <label style="margin: 0; font-size: 0.78rem; font-weight: 700;">Desde
                        <input type="date" name="desde" value="<?= escape((string)$dateFrom) ?>" required style="margin: 0.2rem 0 0; padding: 0.35rem 0.55rem; font-size: 0.84rem;">
                    </label>
                    <label style="margin: 0; font-size: 0.78rem; font-weight: 700;">Hasta
                        <input type="date" name="hasta" value="<?= escape((string)$dateTo) ?>" required style="margin: 0.2rem 0 0; padding: 0.35rem 0.55rem; font-size: 0.84rem;">
                    </label>
                    <button type="submit" class="btn btn-secondary" style="margin: 0; padding: 0.4rem 0.8rem; font-size: 0.82rem; font-weight: 700;">
                        <i class="fa-solid fa-rotate mr-1"></i> Consultar semana
                    </button>
                </form>
            </div>
        </div>
        <?php if (empty($volunteers)): ?>
            <p style="margin: 0; color: var(--text-muted);"><em>No hay colaboradores activos registrados.</em></p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin: 0; border-radius: var(--radius); overflow: hidden;">
                    <thead>
                        <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
                            <th style="padding: 0.7rem 0.85rem; text-align: left; font-size: 0.82rem;">Colaborador</th>
                            <th style="padding: 0.7rem 0.85rem; text-align: left; font-size: 0.82rem;">DNI</th>
                            <th style="padding: 0.7rem 0.85rem; text-align: left; font-size: 0.82rem;">Función</th>
                            <th style="padding: 0.7rem 0.85rem; text-align: right; font-size: 0.82rem;">Horas Listas</th>
                            <th style="padding: 0.7rem 0.85rem; text-align: center; font-size: 0.82rem;">Inconclusas</th>
                            <th style="padding: 0.7rem 0.85rem; text-align: center; font-size: 0.82rem;">Abiertas</th>
                            <th style="padding: 0.7rem 0.85rem; text-align: left; font-size: 0.82rem;">Estado</th>
                            <th style="padding: 0.7rem 0.85rem; text-align: right; font-size: 0.82rem;">Acción Directa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($volunteers as $v):
                            $vId = (int)$v['id_voluntario'];
                            $horasListas = round((float)($v['horas_listas'] ?? 0), 2);
                            $horasYaLiq = round((float)($v['horas_ya_liquidadas'] ?? 0), 2);
                            $incCount = (int)($v['cant_inconclusas'] ?? 0);
                            $openCount = (int)($v['cant_abiertas'] ?? 0);
                            $isRowSelected = ($selectedId === $vId);
                        ?>
                            <tr style="border-bottom: 1px solid var(--border); <?= $isRowSelected ? 'background: rgba(74, 35, 90, 0.06);' : '' ?>">
                                <td style="padding: 0.6rem 0.85rem; font-weight: 700;"><?= escape($v['apellido'] . ', ' . $v['nombre']) ?></td>
                                <td style="padding: 0.6rem 0.85rem; font-family: monospace;"><?= escape($v['dni']) ?></td>
                                <td style="padding: 0.6rem 0.85rem; font-size: 0.85rem;"><?= escape($v['funcion_operativa']) ?></td>
                                <td style="padding: 0.6rem 0.85rem; text-align: right; font-weight: 700;"><?= escape($formatHoursShort($horasListas)) ?> hs</td>
                                <td style="padding: 0.6rem 0.85rem; text-align: center;">
                                    <?php if ($incCount > 0): ?>
                                        <span class="badge" style="background: #fee2e2; color: #b91c1c; font-weight: 800; border: 1px solid #fca5a5;"><?= $incCount ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">0</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 0.6rem 0.85rem; text-align: center;">
                                    <?php if ($openCount > 0): ?>
                                        <span class="badge" style="background: #fef3c7; color: #92400e; font-weight: 800; border: 1px solid #fcd34d;"><?= $openCount ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">0</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 0.6rem 0.85rem;">
                                    <?php if ($incCount > 0): ?>
                                        <span class="badge" style="background: #fee2e2; color: #991b1b; font-weight: 800;">Bloqueado (RN-03)</span>
                                    <?php elseif ($horasListas > 0): ?>
                                        <span class="badge badge-success" style="font-weight: 800;">Listo</span>
                                    <?php elseif ($openCount > 0): ?>
                                        <span class="badge" style="background: #fef3c7; color: #92400e; font-weight: 700;">Jornada abierta</span>
                                    <?php elseif ($horasYaLiq > 0): ?>
                                        <span class="badge badge-purple" style="font-weight: 700;">Liquidado (<?= escape($formatHoursShort($horasYaLiq)) ?> hs)</span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.84rem;">Sin horas</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 0.6rem 0.85rem; text-align: right; white-space: nowrap;">
                                    <?php if ($incCount > 0): ?>
                                        <a href="<?= escape($buildRegularizeUrl($v, (string)$dateFrom, (string)$dateTo)) ?>" class="btn btn-secondary" style="margin: 0; padding: 0.35rem 0.75rem; font-size: 0.8rem; font-weight: 700; color: #b91c1c; border-color: #fca5a5; background: #fef2f2; text-decoration: none; border-radius: 8px;">
                                            <i class="fa-solid fa-gavel mr-1"></i> Regularizar inconclusas
                                        </a>
                                    <?php elseif ($horasListas > 0): ?>
                                        <a href="<?= escape(BASE_PATH . '/liquidacion?' . http_build_query(['id_voluntario' => $vId, 'desde' => $dateFrom, 'hasta' => $dateTo])) ?>" class="btn btn-accent" style="margin: 0; padding: 0.35rem 0.85rem; font-size: 0.8rem; font-weight: 700; background-color: #4A235A; color: #ffffff; text-decoration: none; border-radius: 8px;">
                                            <i class="fa-solid fa-calculator mr-1"></i> Liquidar
                                        </a>
                                    <?php elseif ($horasYaLiq > 0 && !empty(($periodReceipts ?? [])[$vId])): ?>
                                        <a href="<?= escape(BASE_PATH . '/liquidacion/recibo?id=' . (int)$periodReceipts[$vId]) ?>" class="btn btn-secondary" style="margin: 0; padding: 0.35rem 0.8rem; font-size: 0.8rem; font-weight: 700; text-decoration: none; border-radius: 8px;">
                                            <i class="fa-solid fa-receipt mr-1"></i> Ver Recibo
                                        </a>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.8rem;">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card" style="background: var(--surface); padding: 1.5rem; border-radius: var(--radius-lg); margin-bottom: 1.5rem; border: 1px solid var(--border); box-shadow: var(--shadow);">
        <h3 style="margin-top: 0; margin-bottom: 1rem; color: var(--primary); font-size: 1.15rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-calculator"></i> Parámetros de Liquidación
        </h3>
        <form method="get" action="<?= escape(BASE_PATH) ?>/liquidacion">
            <label style="font-weight: 700; font-size: 0.9rem;">Colaborador:
                <select name="id_voluntario" required style="margin-top: 0.35rem; margin-bottom: 1rem; border-radius: 10px;">
                    <option value="">Seleccione voluntario...</option>
                    <?php foreach ($volunteers as $v):
                        $horasListas = round((float)($v['horas_listas'] ?? 0), 2);
                        $horasYaLiq = round((float)($v['horas_ya_liquidadas'] ?? 0), 2);
                        $incCount = (int)($v['cant_inconclusas'] ?? 0);
                        $openCount = (int)($v['cant_abiertas'] ?? 0);
                        if ($incCount > 0) {
                            $statusTag = '[BLOQUEADO: ' . $incCount . ' ' . ($incCount === 1 ? 'inconclusa' : 'inconclusas')
                                . ($openCount > 0 ? ', ' . $openCount . ' abierta' : '') . ']';
                        } elseif ($horasListas > 0) {
                            $statusTag = '[Listo: ' . $formatHoursShort($horasListas) . ' hs'
                                . ($openCount > 0 ? ' · ' . $openCount . ' abierta' : '') . ']';
                        } elseif ($openCount > 0) {
                            $statusTag = '[En curso: ' . $openCount . ' abierta]';
                        } elseif ($horasYaLiq > 0) {
                            $statusTag = '[Liquidado: ' . $formatHoursShort($horasYaLiq) . ' hs]';
                        } else {
                            $statusTag = '[Sin horas]';
                        }
                    ?>
                        <option value="<?= (int)$v['id_voluntario'] ?>" <?= $selectedId === (int)$v['id_voluntario'] ? 'selected' : '' ?>>
                            <?= escape($v['apellido'] . ', ' . $v['nombre']) ?> (DNI <?= escape($v['dni']) ?> — <?= escape($v['funcion_operativa']) ?> — $<?= escape((string)$v['valor_hora']) ?>/h) <?= escape($statusTag) ?>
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
                                        <?php $jNote = ($justifications ?? [])[(int)$j['id_jornada']] ?? ''; ?>
                                        <?php if ($jNote !== ''): ?>
                                            <div style="font-size: 0.76rem; color: var(--text-muted); margin-top: 0.2rem;" title="Justificación directiva"><i class="fa-solid fa-comment-dots mr-1"></i><?= escape($jNote) ?></div>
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

    <!-- Historial de Liquidaciones Emitidas y Acceso a Recibos -->
    <div class="card" style="background: var(--surface); padding: 1.5rem; border-radius: var(--radius-lg); margin-bottom: 1.5rem; border: 1px solid var(--border); border-top: 4px solid #4A235A; box-shadow: var(--shadow);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem;">
            <div>
                <h3 style="margin: 0; color: var(--primary); font-size: 1.15rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-file-invoice-dollar"></i> Historial de Liquidaciones Emitidas
                </h3>
                <span style="font-size: 0.83rem; color: var(--text-muted);">Consultá o reimprimí recibos oficiales ya emitidos (con desglose inmutable en <code>liquidacion_jornada</code>).</span>
            </div>
        </div>
        <?php if (empty($recentLiquidations)): ?>
            <p style="margin: 0; color: var(--text-muted);"><em>Todavía no hay liquidaciones emitidas en el sistema.</em></p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin: 0; border-radius: var(--radius); overflow: hidden;">
                    <thead>
                        <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
                            <th style="padding: 0.65rem 0.8rem; text-align: left; font-size: 0.82rem;">Recibo #</th>
                            <th style="padding: 0.65rem 0.8rem; text-align: left; font-size: 0.82rem;">Colaborador</th>
                            <th style="padding: 0.65rem 0.8rem; text-align: left; font-size: 0.82rem;">Período</th>
                            <th style="padding: 0.65rem 0.8rem; text-align: right; font-size: 0.82rem;">Horas</th>
                            <th style="padding: 0.65rem 0.8rem; text-align: right; font-size: 0.82rem;">Monto</th>
                            <th style="padding: 0.65rem 0.8rem; text-align: left; font-size: 0.82rem;">Emitido</th>
                            <th style="padding: 0.65rem 0.8rem; text-align: right; font-size: 0.82rem;">Recibo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentLiquidations as $liq): $lid = (int)$liq['id_liquidacion']; ?>
                            <tr style="border-bottom: 1px solid var(--border);">
                                <td style="padding: 0.6rem 0.8rem; font-family: monospace; font-weight: 700;">#<?= str_pad((string)$lid, 6, '0', STR_PAD_LEFT) ?></td>
                                <td style="padding: 0.6rem 0.8rem; font-weight: 700;"><?= escape($liq['apellido'] . ', ' . $liq['nombre']) ?> <span style="font-weight: 500; font-size: 0.78rem; color: var(--text-muted);">(DNI <?= escape($liq['dni']) ?>)</span></td>
                                <td style="padding: 0.6rem 0.8rem; white-space: nowrap; font-size: 0.85rem;"><?= escape(format_date_ar((string)$liq['fecha_desde'])) ?> al <?= escape(format_date_ar((string)$liq['fecha_hasta'])) ?></td>
                                <td style="padding: 0.6rem 0.8rem; text-align: right; font-weight: 600;"><?= escape($formatHoursShort((float)$liq['total_horas_liquidadas'])) ?> hs</td>
                                <td style="padding: 0.6rem 0.8rem; text-align: right; font-weight: 800; color: var(--accent);">$<?= number_format((float)$liq['monto_total'], 2) ?></td>
                                <td style="padding: 0.6rem 0.8rem; white-space: nowrap; font-size: 0.82rem; color: var(--text-muted);"><?= escape(format_datetime_ar((string)$liq['fecha_emision'])) ?></td>
                                <td style="padding: 0.6rem 0.8rem; text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; gap: 0.35rem;">
                                        <a href="<?= escape(BASE_PATH . '/liquidacion/recibo?id=' . $lid) ?>" class="btn btn-secondary" style="margin: 0; padding: 0.3rem 0.65rem; font-size: 0.78rem; font-weight: 700; text-decoration: none;">
                                            <i class="fa-solid fa-eye"></i> Ver
                                        </a>
                                        <a href="<?= escape(BASE_PATH . '/liquidacion/recibo?id=' . $lid . '&pdf=1') ?>" data-pdf-modal data-pdf-title="Recibo Interno de Liquidación #<?= $lid ?>" class="btn btn-pdf" style="margin: 0; padding: 0.3rem 0.65rem; font-size: 0.78rem; font-weight: 700; text-decoration: none;">
                                            <i class="fa-solid fa-file-pdf"></i> PDF
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
