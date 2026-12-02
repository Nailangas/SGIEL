<?php
$emittedAt = date('d/m/Y H:i:s');
$fmtDateAr = static function (?string $val): string {
    $v = trim((string)$val);
    if ($v === '') return '—';
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:\s+(\d{2}:\d{2})(?::\d{2})?)?$/', $v, $m)) {
        return $m[3] . '/' . $m[2] . '/' . $m[1] . (isset($m[4]) && $m[4] !== '' ? ' ' . $m[4] : '');
    }
    return $v;
};
$traceCode = 'AUD-LIQ-' . str_pad((string)$r['id_liquidacion'], 6, '0', STR_PAD_LEFT);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recibo Interno de Liquidación #<?= (int)$r['id_liquidacion'] ?> — SGIEL</title>
    <?php if (empty($isPdf)): ?>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script>
    <?php endif; ?>
    <style>
        .receipt-container { max-width: 820px; margin: 20px auto; padding: 28px; border: 1.5px solid var(--border, #cbd5e1); border-top: 4px solid var(--primary, #1e4d2b); background: var(--surface, #ffffff); color: var(--text, #1e293b); font-family: Helvetica, Arial, sans-serif; box-shadow: var(--shadow, none); border-radius: var(--radius-lg, 12px); }
        .receipt-header { text-align: center; border-bottom: 2px solid var(--primary, #1e4d2b); padding-bottom: 12px; margin-bottom: 18px; }
        .receipt-header h1 { margin: 0; font-size: 1.45em; color: var(--primary, #1e4d2b); letter-spacing: -0.01em; }
        .receipt-header p { margin: 3px 0; color: var(--text-muted, #475569); font-size: 0.88em; }
        .receipt-legal-note { font-size: 0.82em; color: var(--text-muted, #475569); margin-top: 5px; font-style: italic; }
        .receipt-meta { display: flex; justify-content: space-between; margin-bottom: 18px; color: var(--text, #1e293b); font-size: 0.92em; }
        .receipt-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 0.9em; }
        <?php if (!empty($isPdf)): ?>
        @page { size: A4 portrait; margin: 2.8cm 1.5cm 2.3cm 1.5cm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 10pt; color: #1e293b; margin: 0; padding: 0; }
        .pdf-running-header { position: fixed; top: -2.2cm; left: 0; right: 0; border-bottom: 2px solid #1e4d2b; padding-bottom: 6px; }
        .pdf-running-footer { position: fixed; bottom: -1.65cm; left: 0; right: 0; border-top: 1px solid #cbd5e1; padding-top: 5px; font-size: 7.2pt; color: #475569; }
        .receipt-container { max-width: 100%; margin: 0; padding: 0; border: none; box-shadow: none; border-radius: 0; }
        table.receipt-table { display: table; overflow: visible; white-space: normal; }
        .receipt-meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .receipt-meta-table td { vertical-align: top; width: 50%; border: none; padding: 0; font-size: 9pt; }
        .receipt-sig-table { width: 100%; border-collapse: collapse; margin-top: 42px; }
        .receipt-sig-table td { width: 50%; text-align: center; border: none; padding: 0 28px; }
        <?php endif; ?>
        .receipt-table th, .receipt-table td { border: 1px solid var(--border, #cbd5e1); padding: 7px 9px; text-align: left; }
        .receipt-table th { background: var(--primary-light, #eaf2eb); color: var(--primary, #1e4d2b); font-weight: bold; }
        .receipt-total { text-align: right; font-size: 1.05em; font-weight: bold; margin-bottom: 26px; color: var(--text, #1e293b); }
        .receipt-signatures { display: flex; justify-content: space-between; margin-top: 45px; padding: 0 36px; }
        .signature-line { border-top: 1px solid #334155; width: 220px; text-align: center; padding-top: 6px; font-size: 0.85em; color: var(--text, #334155); margin: 0 auto; }
        <?php if (empty($isPdf)): ?>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
            .receipt-container { border: none !important; box-shadow: none !important; margin: 0 !important; padding: 0 !important; max-width: 100% !important; }
        }
        <?php endif; ?>
    </style>
</head>
<body>
<?php if (empty($isPdf)): ?>
<?php require __DIR__ . '/../layout/particles.php'; ?>
<div class="no-print" style="max-width: 820px; margin: 15px auto; text-align: right; display: flex; justify-content: flex-end; align-items: center; gap: 10px; flex-wrap: wrap;">
    <button type="button" id="theme-toggle-btn" class="btn-theme-toggle no-print" onclick="toggleTheme()">🌙 Modo Oscuro</button>
    <a href="<?= escape(BASE_PATH) ?>/liquidacion" class="btn btn-secondary" style="margin: 0; text-decoration: none;">&larr; Volver a liquidaciones</a>
    <button type="button" onclick="window.print()" class="btn btn-secondary" style="margin: 0; padding: 8px 14px; font-size: 0.9rem;"><i class="fa-solid fa-print"></i> Imprimir</button>
    <a href="<?= escape(BASE_PATH) ?>/liquidacion/recibo?id=<?= (int)$r['id_liquidacion'] ?>&pdf=1"
       data-pdf-modal
       data-pdf-title="Recibo Interno de Liquidación #<?= str_pad((string)$r['id_liquidacion'], 6, '0', STR_PAD_LEFT) ?>"
       class="btn btn-pdf" style="margin: 0; padding: 8px 16px; text-decoration: none; font-size: 0.9rem;">
        <i class="fa-solid fa-file-pdf"></i> Opciones PDF Oficial (A4)
    </a>
</div>
<?php else: ?>
<div class="pdf-running-header">
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="border: none; padding: 0; vertical-align: top;">
                <div style="color: #1e4d2b; font-size: 12.5pt; font-weight: bold;">FUNDACIÓN &ldquo;ESPERANZA DE LUZ&rdquo;</div>
                <div style="color: #475569; font-size: 7.5pt;">Jardín Maternal &ldquo;Rayito de Luz&rdquo; y Huerta Educativa &bull; Barrio A-4, Posadas, Misiones</div>
                <div style="color: #475569; font-size: 7.5pt;">Personería Jurídica A-3288 &bull; Convenio Entidad Binacional Yacyretá (EBY)</div>
            </td>
            <td style="border: none; padding: 0; text-align: right; vertical-align: top; font-size: 7.5pt; color: #4a235a; font-weight: bold;">
                DOCUMENTO OFICIAL S.G.I.E.L.<br>
                Emisión: <?= escape($emittedAt) ?><br>
                Trazabilidad: <?= escape($traceCode) ?>
            </td>
        </tr>
    </table>
</div>
<div class="pdf-running-footer">
    Resguardo institucional y confidencialidad bajo la <strong>Ley Nacional N&deg; 25.326 de Protección de Datos Personales</strong>.<br>
    Fundación &ldquo;Esperanza de Luz&rdquo; &bull; Código de Auditoría: <?= escape($traceCode) ?>
</div>
<?php endif; ?>

<main class="receipt-container">
    <div class="receipt-header">
        <h1>FUNDACIÓN "ESPERANZA DE LUZ"</h1>
        <p>Jardín Maternal "Rayito de Luz" y Huerta Educativa &bull; Barrio A-4 — Posadas, Misiones</p>
        <p>Personería Jurídica A-3288 &bull; Convenio EBY</p>
        <p><strong>COMPROBANTE INTERNO DE LIQUIDACIÓN DE HONORARIOS</strong></p>
        <p class="receipt-legal-note">Documento de control interno no fiscal — Compensación de gastos de voluntariado &bull; Trazabilidad: <?= escape($traceCode) ?></p>
    </div>

    <?php if (!empty($isPdf)): ?>
    <table class="receipt-meta-table">
        <tr>
            <td>
                <p style="margin: 2px 0;"><strong>Liquidación Nº:</strong> <?= str_pad((string)$r['id_liquidacion'], 6, '0', STR_PAD_LEFT) ?></p>
                <p style="margin: 2px 0;"><strong>Fecha de emisión:</strong> <?= escape($fmtDateAr((string)$r['fecha_emision'])) ?></p>
                <p style="margin: 2px 0;"><strong>Período liquidado:</strong> <?= escape($fmtDateAr((string)$r['fecha_desde'])) ?> al <?= escape($fmtDateAr((string)$r['fecha_hasta'])) ?></p>
            </td>
            <td>
                <p style="margin: 2px 0;"><strong>Colaborador/a:</strong> <?= escape($r['apellido'] . ', ' . $r['nombre']) ?></p>
                <p style="margin: 2px 0;"><strong>DNI:</strong> <?= escape($r['dni']) ?></p>
                <p style="margin: 2px 0;"><strong>Función:</strong> <?= escape($r['funcion_operativa']) ?></p>
            </td>
        </tr>
    </table>
    <?php else: ?>
    <div class="receipt-meta">
        <div>
            <p><strong>Liquidación Nº:</strong> <?= str_pad((string)$r['id_liquidacion'], 6, '0', STR_PAD_LEFT) ?></p>
            <p><strong>Fecha de emisión:</strong> <?= escape($fmtDateAr((string)$r['fecha_emision'])) ?></p>
            <p><strong>Período liquidado:</strong> <?= escape($fmtDateAr((string)$r['fecha_desde'])) ?> al <?= escape($fmtDateAr((string)$r['fecha_hasta'])) ?></p>
        </div>
        <div>
            <p><strong>Colaborador/a:</strong> <?= escape($r['apellido'] . ', ' . $r['nombre']) ?></p>
            <p><strong>DNI:</strong> <?= escape($r['dni']) ?></p>
            <p><strong>Función:</strong> <?= escape($r['funcion_operativa']) ?></p>
        </div>
    </div>
    <?php endif; ?>

    <?php if (empty($r['desglose'])): ?>
        <p>Detalle histórico no disponible.</p>
    <?php else: ?>
    <table class="receipt-table">
        <thead>
            <tr>
                <th>Fecha de servicio</th>
                <th>Hora Entrada</th>
                <th>Hora Salida</th>
                <th>Estado Jornada</th>
                <th>Horas Netas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($r['desglose'] as $row): ?>
                <tr>
                    <td><?= escape($fmtDateAr((string)$row['fecha'])) ?></td>
                    <td><?= escape(substr($row['hora_entrada'], 0, 5)) ?> hs</td>
                    <td><?= escape(substr($row['hora_salida'] ?? '', 0, 5)) ?> hs</td>
                    <td><?= escape(match ($row['estado_jornada']) {
                        'Cerrada' => 'Cerrada Válida',
                        'Regularizada' => 'Regularizada por Dirección',
                        default => $row['estado_jornada'],
                    }) ?></td>
                    <td><?= number_format((float)$row['horas_trabajadas'], 2) ?> hs</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <div class="receipt-total">
        <p>Total de horas computadas: <?= number_format((float)$r['total_horas_liquidadas'], 2) ?> hs</p>
        <p>Tarifa horaria congelada: $<?= number_format((float)$r['tarifa_hora_congelada'], 2) ?> / hora</p>
        <?php $adjMonto = (float)($r['ajuste_monto'] ?? 0); $adjConcepto = trim((string)($r['ajuste_concepto'] ?? '')); ?>
        <?php if (abs($adjMonto) > 0.0001): ?>
            <?php $subtotalHoras = round((float)$r['total_horas_liquidadas'] * (float)$r['tarifa_hora_congelada'], 2); ?>
            <p>Subtotal horas: $<?= number_format($subtotalHoras, 2) ?></p>
            <p>Ajuste puntual<?= $adjConcepto !== '' ? ' (' . escape($adjConcepto) . ')' : '' ?>: <?= $adjMonto >= 0 ? '+' : '-' ?>$<?= number_format(abs($adjMonto), 2) ?></p>
        <?php endif; ?>
        <p style="font-size: 1.25em; color: #4a235a;">MONTO TOTAL LIQUIDADO: $<?= number_format((float)$r['monto_total'], 2) ?></p>
    </div>

    <?php if (!empty($isPdf)): ?>
    <table class="receipt-sig-table">
        <tr>
            <td>
                <div class="signature-line">
                    Firma del Colaborador/a<br>
                    Aclaración / DNI
                </div>
            </td>
            <td>
                <div class="signature-line">
                    Firma Dirección<br>
                    Fundación Esperanza de Luz
                </div>
            </td>
        </tr>
    </table>
    <?php else: ?>
    <div class="receipt-signatures">
        <div class="signature-line">
            Firma del Colaborador/a<br>
            Aclaración / DNI
        </div>
        <div class="signature-line">
            Firma Dirección<br>
            Fundación Esperanza de Luz
        </div>
    </div>
    <?php endif; ?>
</main>
<?php if (empty($isPdf)) { require dirname(__DIR__) . '/layout/modal.php'; } ?>
</body>
</html>
