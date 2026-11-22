<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recibo Interno de Liquidación #<?= (int)$r['id_liquidacion'] ?> — SGIEL</title>
    <?php if (empty($isPdf)): ?>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <?php endif; ?>
    <style>
        .receipt-container { max-width: 800px; margin: 20px auto; padding: 30px; border: 1.5px solid var(--border); border-top: 4px solid var(--primary); background: var(--surface); color: var(--text); font-family: sans-serif; box-shadow: var(--shadow); border-radius: var(--radius-lg); }
        .receipt-header { text-align: center; border-bottom: 2px solid var(--primary); padding-bottom: 15px; margin-bottom: 20px; }
        .receipt-header h1 { margin: 0; font-size: 1.6em; color: var(--primary); letter-spacing: -0.01em; }
        .receipt-header p { margin: 4px 0; color: var(--text-muted); }
        .receipt-legal-note { font-size: 0.85em; color: var(--text-muted); margin-top: 5px; font-style: italic; }
        .receipt-meta { display: flex; justify-content: space-between; margin-bottom: 20px; color: var(--text); }
        .receipt-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        <?php if (!empty($isPdf)): ?>
        /* Keep Dompdf's table layout despite the global mobile table rule. */
        table.receipt-table { display: table; overflow: visible; white-space: normal; }
        <?php endif; ?>
        .receipt-table th, .receipt-table td { border: 1px solid var(--border); padding: 8px; text-align: left; }
        .receipt-table th { background: var(--primary-light); color: var(--primary); font-weight: bold; }
        .receipt-total { text-align: right; font-size: 1.2em; font-weight: bold; margin-bottom: 40px; color: var(--text); }
        .receipt-signatures { display: flex; justify-content: space-between; margin-top: 60px; padding: 0 40px; }
        .signature-line { border-top: 1px solid var(--border); width: 220px; text-align: center; padding-top: 8px; font-size: 0.9em; color: var(--text); }
        @page { size: A4 portrait; margin: 15mm; }
        @media print {
            body { background: #fff !important; color: #000 !important; margin: 0; }
            .no-print { display: none !important; }
            .receipt-container { background: #fff !important; color: #000 !important; border: none; padding: 0; max-width: 100%; box-shadow: none; }
            .receipt-table th { background: #eaf2eb !important; color: #1e4d2b !important; }
            .receipt-table td { color: #000 !important; border: 1px solid #ddd !important; }
            .signature-line { border-top: 1px solid #333 !important; color: #000 !important; }
        }
    </style>
</head>
<body>
<?php if (empty($isPdf)): ?>
<div class="no-print" style="max-width: 800px; margin: 15px auto; text-align: right; display: flex; justify-content: flex-end; align-items: center; gap: 10px;">
    <button type="button" id="theme-toggle-btn" class="theme-toggle no-print" onclick="toggleTheme()" style="padding: 0.35rem 0.75rem; font-size: 0.82rem; margin: 0;">🌙 Modo Oscuro</button>
    <a href="<?= escape(BASE_PATH) ?>/liquidacion" class="btn btn-secondary" style="text-decoration: none;">&larr; Volver a liquidaciones</a>
    <a href="<?= escape(BASE_PATH) ?>/liquidacion/recibo?id=<?= (int)$r['id_liquidacion'] ?>&pdf=1" class="btn btn-pdf" style="padding: 8px 16px; text-decoration: none; font-size: 0.9rem;">📄 Descargar PDF Oficial (A4)</a>
    <button onclick="window.print()" class="btn btn-secondary" style="margin: 0; padding: 8px 16px; cursor: pointer;"><i class="fa-solid fa-print mr-1"></i> Imprimir</button>
</div>
<?php endif; ?>

<main class="receipt-container">
    <div class="receipt-header">
        <h1>FUNDACIÓN "ESPERANZA DE LUZ"</h1>
        <p>Barrio A-4 — Posadas, Misiones</p>
        <p><strong>COMPROBANTE INTERNO DE LIQUIDACIÓN DE HONORARIOS</strong></p>
        <p class="receipt-legal-note">Documento de control interno no fiscal — Compensación de gastos de voluntariado (RN-08)</p>
    </div>

    <div class="receipt-meta">
        <div>
            <p><strong>Liquidación Nº:</strong> <?= str_pad((string)$r['id_liquidacion'], 6, '0', STR_PAD_LEFT) ?></p>
            <p><strong>Fecha de emisión:</strong> <?= escape($r['fecha_emision']) ?></p>
            <p><strong>Período liquidado:</strong> <?= escape($r['fecha_desde']) ?> al <?= escape($r['fecha_hasta']) ?></p>
        </div>
        <div>
            <p><strong>Colaborador/a:</strong> <?= escape($r['apellido'] . ', ' . $r['nombre']) ?></p>
            <p><strong>DNI:</strong> <?= escape($r['dni']) ?></p>
            <p><strong>Función:</strong> <?= escape($r['funcion_operativa']) ?></p>
        </div>
    </div>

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
                    <td><?= escape($row['fecha']) ?></td>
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
        <p style="font-size: 1.3em; color: #4a235a;">MONTO TOTAL LIQUIDADO: $<?= number_format((float)$r['monto_total'], 2) ?></p>
    </div>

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
</main>
</body>
</html>
