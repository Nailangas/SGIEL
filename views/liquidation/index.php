<?php
$pageHeading = 'Liquidación Semanal de Honorarios';
require_once dirname(__DIR__, 2) . '/controllers/LiquidationPaymentController.php';
$paymentUser = currentUser();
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

$countListos = 0;
$countInconclusas = 0;
$countSinHoras = 0;
$countOtros = 0;
foreach ($volunteers as $v) {
    $hl = round((float)($v['horas_listas'] ?? 0), 2);
    $hlq = round((float)($v['horas_ya_liquidadas'] ?? 0), 2);
    $ic = (int)($v['cant_inconclusas'] ?? 0);
    $oc = (int)($v['cant_abiertas'] ?? 0);
    if ($ic > 0) {
        $countInconclusas++;
    } elseif ($hl > 0) {
        $countListos++;
    } elseif ($oc > 0 || $hlq > 0) {
        $countOtros++;
    } else {
        $countSinHoras++;
    }
}
$totalVols = count($volunteers);
$defaultFilter = ($countListos > 0 && empty($selectedId)) ? 'ready' : 'all';
?>
<style>
.liq-toolbar {
    display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end;
    gap: 0.85rem; margin-bottom: 0.9rem; padding: 0.85rem 1rem;
    background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius);
}
.liq-summary-pills { display: flex; flex-wrap: wrap; gap: 0.45rem; align-items: center; }
.liq-filter-bar {
    display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;
    gap: 0.75rem; margin-bottom: 0.9rem;
}
.liq-search-input {
    min-width: 220px; flex: 1 1 240px; max-width: 340px; margin: 0 !important; min-height: 38px;
}
.liq-filter-pills { display: flex; flex-wrap: wrap; gap: 0.4rem; align-items: center; }
.liq-pill {
    padding: 0.36rem 0.78rem; border-radius: 999px; border: 1.5px solid var(--border);
    background: var(--surface-alt); color: var(--text); font-size: 0.8rem; font-weight: 700;
    cursor: pointer; transition: all 0.15s ease;
}
.liq-pill:hover { border-color: var(--primary); color: var(--primary); }
.liq-pill.is-active { background: var(--primary); border-color: var(--primary); color: #ffffff; }
.liq-pill.is-alert.is-active { background: #dc2626; border-color: #dc2626; color: #ffffff; }
.liq-blocked-banner {
    background: var(--danger-bg); border: 1.5px solid var(--danger); border-left: 5px solid var(--danger);
    border-radius: var(--radius); padding: 0.9rem 1.15rem; margin-bottom: 1.25rem;
    display: flex; justify-content: space-between; align-items: center; gap: 0.85rem; flex-wrap: wrap;
}
</style>

    <?php if ($error !== ''): ?>
        <p role="alert" class="alert alert-danger"><?= escape($error) ?></p>
        <?php if (!empty($blockedVolunteer) && !empty($blockedVolunteer['dni'])): ?>
            <div class="liq-blocked-banner">
                <div style="font-size: 0.9rem; color: var(--danger-text);">
                    <strong>Bloqueo por jornada inconclusa — <?= escape(($blockedVolunteer['apellido'] ?? '') . ', ' . ($blockedVolunteer['nombre'] ?? '')) ?> (DNI <?= escape((string)$blockedVolunteer['dni']) ?>):</strong>
                    regularizá las jornadas inconclusas pendientes para habilitar el cálculo y emisión de haberes.
                </div>
                <a href="<?= escape($buildRegularizeUrl($blockedVolunteer, (string)$dateFrom, (string)$dateTo)) ?>" class="btn btn-accent" style="margin: 0; background-color: #b91c1c; color: #ffffff; text-decoration: none; border-radius: 10px; font-weight: 700; white-space: nowrap;">
                    <i class="fa-solid fa-gavel mr-1"></i> Resolver inconclusas
                </a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success"><?= escape($success) ?></p>
    <?php endif; ?>

    <div class="card" style="background: var(--surface); padding: 1.5rem; border-radius: var(--radius-lg); margin-bottom: 1.5rem; border: 1px solid var(--border); border-top: 4px solid var(--primary); box-shadow: var(--shadow);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.85rem;">
            <div>
                <h3 style="margin: 0; color: var(--primary); font-size: 1.15rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-users-viewfinder"></i> Estado del Plantel en la Semana Seleccionada
                    <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre liquidación semanal"></i><span class="sgiel-tooltip-content">Congela la tarifa vigente al emitir la liquidación y genera el recibo A4 en PDF. Las jornadas inconclusas bloquean la emisión hasta regularizarse.</span></span>
                </h3>
                <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: 600;">
                    Período: <?= escape(format_date_ar((string)$dateFrom)) ?> al <?= escape(format_date_ar((string)$dateTo)) ?>
                </span>
            </div>
            <div class="liq-summary-pills">
                <span class="badge badge-success" style="font-size: 0.78rem;"><?= $countListos ?> listos</span>
                <?php if ($countInconclusas > 0): ?>
                    <span class="badge badge-danger" style="font-size: 0.78rem;"><?= $countInconclusas ?> con inconclusas</span>
                <?php endif; ?>
                <?php if ($countOtros > 0): ?>
                    <span class="badge badge-purple" style="font-size: 0.78rem;"><?= $countOtros ?> liquidados / en curso</span>
                <?php endif; ?>
                <span class="badge" style="background: var(--surface-alt); border: 1px solid var(--border); font-size: 0.78rem;"><?= $countSinHoras ?> sin horas</span>
                <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas" class="btn btn-secondary" style="margin: 0; padding: 0.38rem 0.8rem; font-size: 0.8rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;">
                    <i class="fa-solid fa-triangle-exclamation text-amber-500"></i> Jornadas Inconclusas
                </a>
            </div>
        </div>

        <form method="get" action="<?= escape(BASE_PATH) ?>/liquidacion" class="liq-toolbar">
            <div style="display: flex; gap: 0.65rem; align-items: flex-end; flex-wrap: wrap;">
                <label style="margin: 0; font-size: 0.78rem; font-weight: 700;">Desde
                    <input type="date" name="desde" value="<?= escape((string)$dateFrom) ?>" required style="margin: 0.2rem 0 0; padding: 0.35rem 0.55rem; font-size: 0.84rem;">
                </label>
                <label style="margin: 0; font-size: 0.78rem; font-weight: 700;">Hasta
                    <input type="date" name="hasta" value="<?= escape((string)$dateTo) ?>" required style="margin: 0.2rem 0 0; padding: 0.35rem 0.55rem; font-size: 0.84rem;">
                </label>
                <button type="submit" class="btn btn-primary" style="margin: 0; padding: 0.42rem 0.9rem; font-size: 0.82rem; font-weight: 700;">
                    <i class="fa-solid fa-rotate mr-1"></i> Consultar semana
                </button>
            </div>
            <span id="liq-filtered-counter" style="font-size: 0.82rem; font-weight: 700; color: var(--text-muted);">
                Mostrando <?= $totalVols ?> de <?= $totalVols ?> colaboradores
            </span>
        </form>

        <?php if (empty($volunteers)): ?>
            <p style="margin: 0; color: var(--text-muted);"><em>No hay colaboradores activos registrados.</em></p>
        <?php else: ?>
            <div class="liq-filter-bar">
                <input type="search" id="liq-search" class="form-control liq-search-input" placeholder="Buscar por nombre, apellido o DNI..." aria-label="Buscar colaborador por nombre o DNI">
                <div class="liq-filter-pills" role="group" aria-label="Filtrar estado del plantel">
                    <button type="button" class="liq-pill<?= $defaultFilter === 'ready' ? ' is-active' : '' ?>" data-liq-filter="ready">Listos para liquidar (<?= $countListos ?>)</button>
                    <button type="button" class="liq-pill is-alert" data-liq-filter="inconclusive">Con inconclusas (<?= $countInconclusas ?>)</button>
                    <?php if ($countOtros > 0): ?>
                        <button type="button" class="liq-pill" data-liq-filter="other">Liquidados / En curso (<?= $countOtros ?>)</button>
                    <?php endif; ?>
                    <button type="button" class="liq-pill" data-liq-filter="zero">Sin horas (<?= $countSinHoras ?>)</button>
                    <button type="button" class="liq-pill<?= $defaultFilter === 'all' ? ' is-active' : '' ?>" data-liq-filter="all">Todos (<?= $totalVols ?>)</button>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table id="liq-staff-table" style="width: 100%; border-collapse: collapse; margin: 0; border-radius: var(--radius); overflow: hidden;">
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
                            $rowStatus = $incCount > 0 ? 'inconclusive' : ($horasListas > 0 ? 'ready' : (($openCount > 0 || $horasYaLiq > 0) ? 'other' : 'zero'));
                            $searchKey = mb_strtolower(trim($v['apellido'] . ' ' . $v['nombre'] . ' ' . $v['dni'] . ' ' . $v['funcion_operativa']), 'UTF-8');
                        ?>
                            <tr class="liq-staff-row"
                                data-search="<?= escape($searchKey) ?>"
                                data-status="<?= escape($rowStatus) ?>"
                                style="border-bottom: 1px solid var(--border); <?= $isRowSelected ? 'background: var(--accent-light);' : '' ?>">
                                <td style="padding: 0.6rem 0.85rem; font-weight: 700;"><?= escape($v['apellido'] . ', ' . $v['nombre']) ?></td>
                                <td style="padding: 0.6rem 0.85rem; font-family: monospace;"><?= escape($v['dni']) ?></td>
                                <td style="padding: 0.6rem 0.85rem; font-size: 0.85rem;"><?= escape($v['funcion_operativa']) ?></td>
                                <td style="padding: 0.6rem 0.85rem; text-align: right; font-weight: 700;"><?= escape($formatHoursShort($horasListas)) ?> hs</td>
                                <td style="padding: 0.6rem 0.85rem; text-align: center;">
                                    <?php if ($incCount > 0): ?>
                                        <strong style="color: var(--danger);"><?= $incCount ?></strong>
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
                                        <span class="badge" style="background: var(--danger-bg); color: var(--danger-text); font-weight: 800;">Bloqueado (<?= $incCount ?> <?= $incCount === 1 ? 'inconclusa' : 'inconclusas' ?>)</span>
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
                                        <a href="<?= escape($buildRegularizeUrl($v, (string)$dateFrom, (string)$dateTo)) ?>" class="btn btn-secondary" style="margin: 0; padding: 0.35rem 0.75rem; font-size: 0.8rem; font-weight: 700; color: var(--danger-text); border-color: var(--danger); background: var(--danger-bg); text-decoration: none; border-radius: 8px;">
                                            <i class="fa-solid fa-gavel mr-1"></i> Resolver inconclusas
                                        </a>
                                    <?php elseif ($horasListas > 0): ?>
                                        <a href="<?= escape(BASE_PATH . '/liquidacion?' . http_build_query(['id_voluntario' => $vId, 'desde' => $dateFrom, 'hasta' => $dateTo])) ?>" class="btn btn-accent btn-liq-open" style="margin: 0; padding: 0.35rem 0.85rem; font-size: 0.8rem; font-weight: 700; background-color: #4A235A; color: #ffffff; text-decoration: none; border-radius: 8px;">
                                            <i class="fa-solid fa-calculator mr-1"></i> Liquidar
                                        </a>
                                    <?php elseif ($horasYaLiq > 0 && !empty(($periodReceipts ?? [])[$vId])): ?>
                                        <a href="<?= escape(BASE_PATH . '/liquidacion/recibo?id=' . (int)$periodReceipts[$vId]) ?>" class="btn btn-secondary btn-liq-receipt" data-receipt-title="Recibo #<?= str_pad((string)$periodReceipts[$vId], 6, '0', STR_PAD_LEFT) ?>" style="margin: 0; padding: 0.35rem 0.8rem; font-size: 0.8rem; font-weight: 700; text-decoration: none; border-radius: 8px;">
                                            <i class="fa-solid fa-receipt mr-1"></i> Ver Recibo
                                        </a>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.8rem;">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="liq-empty-row" style="display: none;">
                            <td colspan="8" style="text-align: center; padding: 1.35rem; color: var(--text-muted);">
                                No hay colaboradores que coincidan con el filtro seleccionado.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($preview): ?>
        <template id="liq-preview-tpl"
                  data-title="Pre-liquidación: <?= escape($preview['voluntario']['apellido'] . ', ' . $preview['voluntario']['nombre']) ?>"
                  data-subtitle="Período: <?= escape(format_date_ar($preview['fecha_desde'])) ?> al <?= escape(format_date_ar($preview['fecha_hasta'])) ?> · Tarifa horaria vigente: $<?= number_format($preview['tarifa_hora'], 2) ?>"
                  data-badge="<?= empty($preview['jornadas']) ? 'Sin pendientes' : number_format($preview['total_horas'], 2) . ' hs' ?>"
                  data-can-emit="<?= empty($preview['jornadas']) ? '0' : '1' ?>">
            <div>
                <div class="audit-modal-summary" style="margin-bottom: 0.9rem;">
                    <div><span class="audit-modal-kv__label">Colaborador</span><span class="audit-modal-kv__value"><?= escape($preview['voluntario']['apellido'] . ', ' . $preview['voluntario']['nombre']) ?></span></div>
                    <div><span class="audit-modal-kv__label">Período</span><span class="audit-modal-kv__value" data-iso="<?= escape($preview['fecha_desde']) ?>"><?= escape(format_date_ar($preview['fecha_desde'])) ?> — <?= escape(format_date_ar($preview['fecha_hasta'])) ?></span></div>
                    <div><span class="audit-modal-kv__label">Tarifa vigente (se congelará)</span><span class="audit-modal-kv__value">$<?= number_format($preview['tarifa_hora'], 2) ?> / h</span></div>
                </div>

                <?php if (empty($preview['jornadas'])): ?>
                    <p style="color: var(--text-muted); margin: 1rem 0;"><em>El colaborador no registra horas pendientes de liquidación en el período seleccionado.</em></p>
                <?php else: ?>
                    <div style="overflow-x: auto; margin-bottom: 1rem;">
                        <table style="width: 100%; border-collapse: collapse; margin: 0; border-radius: var(--radius); overflow: hidden;">
                            <thead>
                                <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
                                    <th style="padding: 0.65rem 0.75rem; text-align: left; font-size: 0.8rem;">Fecha</th>
                                    <th style="padding: 0.65rem 0.75rem; text-align: left; font-size: 0.8rem;">Entrada</th>
                                    <th style="padding: 0.65rem 0.75rem; text-align: left; font-size: 0.8rem;">Salida</th>
                                    <th style="padding: 0.65rem 0.75rem; text-align: left; font-size: 0.8rem;">Estado</th>
                                    <th style="padding: 0.65rem 0.75rem; text-align: right; font-size: 0.8rem;">Horas netas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($preview['jornadas'] as $j): ?>
                                    <tr style="border-bottom: 1px solid var(--border);">
                                        <td style="padding: 0.55rem 0.75rem; font-weight: 600; white-space: nowrap;" data-iso="<?= escape($j['fecha']) ?>" title="<?= escape($j['fecha']) ?>"><?= escape(format_date_ar($j['fecha'])) ?></td>
                                        <td style="padding: 0.55rem 0.75rem;"><?= escape(substr($j['hora_entrada'], 0, 5)) ?></td>
                                        <td style="padding: 0.55rem 0.75rem;"><?= escape(substr($j['hora_salida'] ?? '', 0, 5)) ?></td>
                                        <td style="padding: 0.55rem 0.75rem;">
                                            <?php if ($j['estado_jornada'] === 'Cerrada'): ?>
                                                <span class="badge badge-success"><?= escape($j['estado_jornada']) ?></span>
                                            <?php else: ?>
                                                <span class="badge badge-purple"><?= escape($j['estado_jornada']) ?></span>
                                            <?php endif; ?>
                                            <?php $jNote = ($justifications ?? [])[(int)$j['id_jornada']] ?? ''; ?>
                                            <?php if ($jNote !== ''): ?>
                                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.2rem;" title="Justificación directiva"><i class="fa-solid fa-comment-dots mr-1"></i><?= escape($jNote) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding: 0.55rem 0.75rem; text-align: right; font-weight: 600;"><?= number_format((float)$j['horas_trabajadas'], 2) ?> hs</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <form id="modal-liq-emit-form" method="post" action="<?= escape(BASE_PATH) ?>/liquidacion/emitir" data-subtotal="<?= escape(number_format((float)$preview['monto_total'], 2, '.', '')) ?>" style="margin: 0.95rem 0 0;">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="id_voluntario" value="<?= (int)$preview['voluntario']['id_voluntario'] ?>">
                        <input type="hidden" name="desde" value="<?= escape($preview['fecha_desde']) ?>">
                        <input type="hidden" name="hasta" value="<?= escape($preview['fecha_hasta']) ?>">
                        <div style="padding: 0.8rem 0.95rem; border-radius: var(--radius); background: var(--surface-alt); border: 1px solid var(--border); margin-bottom: 0.85rem;">
                            <div style="font-size: 0.8rem; font-weight: 700; color: var(--text); margin-bottom: 0.5rem;">
                                <i class="fa-solid fa-sliders mr-1"></i> Ajuste puntual (opcional — bono, adelanto o préstamo)
                            </div>
                            <div style="display: grid; grid-template-columns: minmax(140px, 180px) 1fr; gap: 0.65rem;">
                                <label style="margin: 0; font-size: 0.78rem; font-weight: 600;">Ajuste ($)
                                    <input type="number" step="0.01" name="ajuste_monto" id="liq-ajuste-monto" class="form-control" placeholder="0.00 (ej: 500 o -100)" style="margin: 0.2rem 0 0;">
                                </label>
                                <label style="margin: 0; font-size: 0.78rem; font-weight: 600;">Concepto / motivo
                                    <input type="text" maxlength="120" name="ajuste_concepto" id="liq-ajuste-concepto" class="form-control" placeholder="Ej: Bono colaboración o Adelanto / préstamo" style="margin: 0.2rem 0 0;">
                                </label>
                            </div>
                            <p id="liq-ajuste-error" style="display: none; margin: 0.45rem 0 0; font-size: 0.78rem; color: var(--danger); font-weight: 700;"></p>
                        </div>
                    </form>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.75rem; padding: 0.9rem 1rem; border-radius: var(--radius); background: var(--surface-alt); border: 1.5px solid var(--border);">
                        <div>
                            <div style="font-size: 0.78rem; color: var(--text-muted); font-weight: 700;">Total de horas a liquidar</div>
                            <div style="font-size: 1.15rem; font-weight: 800; color: var(--primary);"><?= number_format($preview['total_horas'], 2) ?> hs</div>
                        </div>
                        <div>
                            <div style="font-size: 0.78rem; color: var(--text-muted); font-weight: 700;">Subtotal horas</div>
                            <div style="font-size: 1.15rem; font-weight: 800; color: var(--text);">$<?= number_format($preview['monto_total'], 2) ?></div>
                        </div>
                        <div id="liq-modal-ajuste-box" style="display: none;">
                            <div style="font-size: 0.78rem; color: var(--text-muted); font-weight: 700;">Ajuste</div>
                            <div id="liq-modal-ajuste-val" style="font-size: 1.15rem; font-weight: 800;">$0.00</div>
                        </div>
                        <div>
                            <div style="font-size: 0.78rem; color: var(--text-muted); font-weight: 700;">Monto total a abonar</div>
                            <div id="liq-modal-total-val" style="font-size: 1.3rem; font-weight: 800; color: var(--accent);">$<?= number_format($preview['monto_total'], 2) ?></div>
                        </div>
                    </div>
                    <div data-liq-footer style="display: none;">
                        <button type="submit" form="modal-liq-emit-form" id="btn-liq-confirm-emit" class="btn btn-accent" style="margin: 0; background-color: #4A235A; color: #ffffff;">
                            <i class="fa-solid fa-file-invoice mr-1"></i> Confirmar y Emitir Liquidación
                        </button>
                        <button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin: 0;">Cancelar</button>
                    </div>
                <?php endif; ?>
            </div>
        </template>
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
                                    <?php if (LiquidationPaymentController::canAccess($paymentUser)): ?>
                                        <a href="<?= escape(BASE_PATH . '/liquidacion/pagos?id=' . $lid) ?>">Pagos</a>
                                    <?php endif; ?>
                                    <a href="<?= escape(BASE_PATH . '/liquidacion/recibo?id=' . $lid . '&pdf=1') ?>" data-pdf-modal data-pdf-title="Recibo Interno de Liquidación #<?= $lid ?>" class="btn btn-pdf" style="margin: 0; padding: 0.3rem 0.65rem; font-size: 0.78rem; font-weight: 700; text-decoration: none;">
                                        <i class="fa-solid fa-file-pdf"></i> PDF
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var esc = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(s) {
        return String(s === null || s === undefined ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    };

    // 1. Filtrado de tabla de plantel (buscador + pills)
    var searchInput = document.getElementById('liq-search');
    var pills = Array.prototype.slice.call(document.querySelectorAll('.liq-pill'));
    var rows = Array.prototype.slice.call(document.querySelectorAll('#liq-staff-table tbody tr.liq-staff-row'));
    var counterEl = document.getElementById('liq-filtered-counter');
    var emptyRow = document.getElementById('liq-empty-row');
    var totalVols = <?= (int)$totalVols ?>;
    var activeFilter = <?= json_encode($defaultFilter, JSON_UNESCAPED_SLASHES) ?>;

    function applyLiqFilters() {
        var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
        var visible = 0;
        rows.forEach(function(row) {
            var matchSearch = !q || (row.getAttribute('data-search') || '').indexOf(q) !== -1;
            var status = row.getAttribute('data-status') || '';
            var matchStatus = activeFilter === 'all' || status === activeFilter;
            var show = matchSearch && matchStatus;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        if (counterEl) counterEl.textContent = 'Mostrando ' + visible + ' de ' + totalVols + ' colaboradores';
        if (emptyRow) emptyRow.style.display = (visible === 0 && totalVols > 0) ? '' : 'none';
    }

    if (searchInput) searchInput.addEventListener('input', applyLiqFilters);
    pills.forEach(function(pill) {
        pill.addEventListener('click', function() {
            activeFilter = pill.getAttribute('data-liq-filter') || 'all';
            pills.forEach(function(p) { p.classList.remove('is-active'); });
            pill.classList.add('is-active');
            applyLiqFilters();
        });
    });
    if (rows.length) applyLiqFilters();

    // 2. Modal directo de Pre-liquidación
    function openPreviewModalFromTemplate(tpl) {
        if (!tpl || !window.SGIELModal) return false;
        var wrapper = document.createElement('div');
        wrapper.innerHTML = tpl.innerHTML;
        var footerNode = wrapper.querySelector('[data-liq-footer]');
        var footer = '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>';
        if (footerNode) {
            footer = footerNode.innerHTML;
            footerNode.parentNode.removeChild(footerNode);
        }
        window.SGIELModal.open({
            title: tpl.getAttribute('data-title') || 'Pre-liquidación',
            subtitle: tpl.getAttribute('data-subtitle') || '',
            badge: tpl.getAttribute('data-badge') || '',
            size: 'lg',
            bodyHtml: wrapper.innerHTML,
            footerHtml: footer
        });

        // Ajuste en tiempo real + envío atómico sin dejar modal abierto ni pantalla blanca
        var emitForm = document.getElementById('modal-liq-emit-form');
        var adjInput = document.getElementById('liq-ajuste-monto');
        var adjBox = document.getElementById('liq-modal-ajuste-box');
        var adjValEl = document.getElementById('liq-modal-ajuste-val');
        var totalValEl = document.getElementById('liq-modal-total-val');
        var adjErrEl = document.getElementById('liq-ajuste-error');
        var confirmBtn = document.getElementById('btn-liq-confirm-emit');

        function formatMoney(n) {
            return '$' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function updateAdjustmentTotals() {
            if (!emitForm || !totalValEl) return true;
            var subtotal = parseFloat(emitForm.getAttribute('data-subtotal') || '0') || 0;
            var raw = adjInput ? adjInput.value.trim() : '';
            var adj = raw === '' ? 0 : parseFloat(raw);
            if (isNaN(adj)) adj = 0;
            var total = Math.round((subtotal + adj) * 100) / 100;

            if (adjBox && adjValEl) {
                if (Math.abs(adj) > 0.0001) {
                    adjBox.style.display = '';
                    adjValEl.textContent = (adj >= 0 ? '+' : '-') + formatMoney(Math.abs(adj));
                    adjValEl.style.color = adj >= 0 ? 'var(--success)' : 'var(--danger)';
                } else {
                    adjBox.style.display = 'none';
                }
            }
            totalValEl.textContent = formatMoney(Math.max(0, total));
            var valid = total >= 0;
            if (adjErrEl) {
                adjErrEl.textContent = valid ? '' : 'El ajuste negativo no puede superar el subtotal de horas.';
                adjErrEl.style.display = valid ? 'none' : 'block';
            }
            if (confirmBtn) confirmBtn.disabled = !valid;
            return valid;
        }

        if (adjInput) {
            adjInput.addEventListener('input', updateAdjustmentTotals);
            updateAdjustmentTotals();
        }

        if (emitForm && window.fetch) {
            emitForm.addEventListener('submit', function(e) {
                e.preventDefault();
                if (!updateAdjustmentTotals()) return;
                if (confirmBtn) {
                    confirmBtn.disabled = true;
                    confirmBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Emitiendo...';
                }
                fetch(emitForm.getAttribute('action'), {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' },
                    body: new FormData(emitForm)
                })
                .then(function(res) { return res.json().catch(function() { return null; }); })
                .then(function(data) {
                    if (window.SGIELModal && window.SGIELModal.close) window.SGIELModal.close();
                    if (data && data.ok && data.pdf_url) {
                        var dl = document.createElement('a');
                        dl.href = data.pdf_url;
                        dl.style.display = 'none';
                        document.body.appendChild(dl);
                        dl.click();
                        setTimeout(function() {
                            window.location.href = data.redirect_url || window.location.pathname;
                        }, 350);
                    } else if (data && data.redirect_url) {
                        window.location.href = data.redirect_url;
                    } else {
                        window.location.reload();
                    }
                })
                .catch(function() {
                    emitForm.submit();
                });
            });
        }
        return true;
    }

    var initialTpl = document.getElementById('liq-preview-tpl');
    if (initialTpl) {
        openPreviewModalFromTemplate(initialTpl);
    }

    document.querySelectorAll('.btn-liq-open').forEach(function(link) {
        link.addEventListener('click', function(e) {
            if (!window.SGIELModal || !window.fetch || !window.DOMParser) return;
            e.preventDefault();
            var url = link.getAttribute('href');
            var origHtml = link.innerHTML;
            link.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Cargando...';
            fetch(url, { headers: { 'X-Requested-With': 'fetch' } })
                .then(function(res) { return res.text(); })
                .then(function(html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var tpl = doc.getElementById('liq-preview-tpl');
                    if (tpl && openPreviewModalFromTemplate(tpl)) {
                        link.innerHTML = origHtml;
                    } else {
                        window.location.href = url;
                    }
                })
                .catch(function() {
                    window.location.href = url;
                });
        });
    });

    // 3. Vista previa en modal del recibo emitido ("Ver")
    document.querySelectorAll('.btn-liq-receipt').forEach(function(link) {
        link.addEventListener('click', function(e) {
            if (!window.SGIELModal) return;
            e.preventDefault();
            var url = link.getAttribute('href') || '';
            var title = link.getAttribute('data-receipt-title') || 'Recibo de Liquidación';
            window.SGIELModal.open({
                title: title,
                subtitle: 'Comprobante interno inmutable',
                badge: 'Emitido',
                size: 'lg',
                bodyHtml: '<iframe src="' + esc(url) + '" title="' + esc(title) + '" style="width:100%;height:65vh;border:1px solid var(--border);border-radius:10px;background:#fff;"></iframe>',
                footerHtml: '<a href="' + esc(url) + '" target="_blank" rel="noopener" class="btn btn-secondary" style="margin:0;text-decoration:none;"><i class="fa-solid fa-up-right-from-square mr-1"></i> Abrir aparte</a><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
            });
        });
    });
});
</script>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
