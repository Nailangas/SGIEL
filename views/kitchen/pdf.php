<?php
declare(strict_types=1);
$shiftLabel = ($shift ?? 'Manana') === 'Manana' ? 'Mañana' : 'Tarde';
$dateLabel = function_exists('format_date_ar') ? format_date_ar((string)$date) : (string)$date;
$emittedAt = date('d/m/Y H:i:s');
$traceCode = 'AUD-COM-' . str_replace('-', '', (string)$date) . '-' . strtoupper(substr($shiftLabel, 0, 1));
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Instructivo Operativo de Cocina — S.G.I.E.L.</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 2.8cm 1.3cm 2.1cm 1.3cm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.32;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .pdf-header {
            position: fixed;
            top: -2.2cm;
            left: 0;
            right: 0;
            border-bottom: 2px solid #1e4d2b;
            padding-bottom: 6px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
            border: none;
            padding: 0;
        }
        .brand-title {
            color: #1e4d2b;
            font-size: 12pt;
            font-weight: bold;
            margin: 0 0 2px 0;
        }
        .brand-sub {
            color: #475569;
            font-size: 7.4pt;
            margin: 0;
        }
        .doc-badge {
            text-align: right;
            font-size: 7.4pt;
            color: #4a235a;
            font-weight: bold;
        }
        .pdf-footer {
            position: fixed;
            bottom: -1.55cm;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 5px;
            font-size: 7pt;
            color: #475569;
        }
        .title-box {
            background: #f4f7f4;
            border-left: 4px solid #1e4d2b;
            padding: 6px 10px;
            margin-bottom: 10px;
        }
        .title-box h1 {
            margin: 0;
            font-size: 11.5pt;
            color: #1e4d2b;
        }
        .title-box p {
            margin: 2px 0 0;
            font-size: 8pt;
            color: #475569;
        }
        .summary-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 10px -6px;
        }
        .summary-card {
            width: 33.33%;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 7px 10px;
            text-align: center;
        }
        .summary-card--green { background: #eaf2eb; border-top: 3px solid #1e4d2b; color: #1e4d2b; }
        .summary-card--emerald { background: #e8f6f3; border-top: 3px solid #117a65; color: #0e6251; }
        .summary-card--purple { background: #f5eef8; border-top: 3px solid #4a235a; color: #4a235a; }
        .summary-label { font-size: 7.2pt; font-weight: bold; text-transform: uppercase; }
        .summary-num { font-size: 16pt; font-weight: bold; margin: 2px 0; }
        .section-title {
            font-size: 9.5pt;
            font-weight: bold;
            color: #1e4d2b;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 2px;
            margin: 8px 0 6px 0;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8.2pt;
        }
        table.data-table th {
            background: #1e4d2b;
            color: #ffffff;
            text-align: left;
            padding: 4px 7px;
            border: 1px solid #1e4d2b;
        }
        table.data-table td {
            padding: 4px 7px;
            border: 1px solid #cbd5e1;
        }
        table.data-table tr:nth-child(even) td { background: #f8fafc; }
        .allergy-box {
            border: 1.5px solid #dc2626;
            border-left: 5px solid #dc2626;
            background: #fef2f2;
            padding: 6px 9px;
            margin-bottom: 6px;
            page-break-inside: avoid;
        }
        .allergy-head { font-weight: bold; color: #991b1b; font-size: 8.6pt; }
        .allergy-sub { font-weight: bold; color: #1e293b; font-size: 8.4pt; margin-top: 2px; }
        .allergy-note { font-size: 7.5pt; color: #475569; margin-top: 4px; font-style: italic; }
        .signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 22px;
        }
        .signatures td {
            width: 50%;
            text-align: center;
            padding: 0 24px;
            border: none;
        }
        .sig-line {
            border-top: 1px solid #334155;
            padding-top: 4px;
            font-size: 8pt;
            color: #334155;
        }
    </style>
</head>
<body>

<div class="pdf-header">
    <table class="header-table">
        <tr>
            <td>
                <div class="brand-title">FUNDACIÓN &ldquo;ESPERANZA DE LUZ&rdquo;</div>
                <div class="brand-sub">Jardín Maternal &ldquo;Rayito de Luz&rdquo; y Huerta Educativa &bull; Barrio A-4, Posadas, Misiones</div>
                <div class="brand-sub">Personería Jurídica A-3288 &bull; Convenio Entidad Binacional Yacyretá (EBY)</div>
            </td>
            <td class="doc-badge">
                DOCUMENTO OFICIAL S.G.I.E.L.<br>
                Emisión: <?= escape($emittedAt) ?><br>
                Trazabilidad: <?= escape($traceCode) ?>
            </td>
        </tr>
    </table>
</div>

<div class="pdf-footer">
    En cumplimiento de la <strong>Ley Nacional N&deg; 25.326 de Protección de Datos Personales</strong>, cocina visualiza únicamente restricciones alimentarias y menú sustituto, sin diagnósticos médicos.<br>
    Fundación &ldquo;Esperanza de Luz&rdquo; &bull; Código de Auditoría: <?= escape($traceCode) ?>
</div>

<div class="title-box">
    <h1>ORDEN DE SERVICIO E INSTRUCTIVO OPERATIVO DE COCINA</h1>
    <p><strong>Fecha de servicio:</strong> <?= escape($dateLabel) ?> &bull; <strong>Turno:</strong> <?= escape($shiftLabel) ?> &bull; <strong>Emitido por:</strong> <?= escape(function_exists('pdf_emitter_label') ? pdf_emitter_label() : 'Sistema S.G.I.E.L.') ?> &bull; <strong>Emisión oficial A4</strong></p>
</div>

<table class="summary-grid">
    <tr>
        <td class="summary-card summary-card--green">
            <div class="summary-label">Total Infantes Presentes</div>
            <div class="summary-num"><?= (int)$orden['total_presentes'] ?></div>
            <div style="font-size: 7.4pt;">asistencias relevadas</div>
        </td>
        <td class="summary-card summary-card--emerald">
            <div class="summary-label">Menús Estándar / Comunes</div>
            <div class="summary-num"><?= (int)$orden['raciones_estandar'] ?></div>
            <div style="font-size: 7.4pt;">raciones generales</div>
        </td>
        <td class="summary-card summary-card--purple">
            <div class="summary-label">Menús Especiales</div>
            <div class="summary-num"><?= (int)$orden['raciones_especiales'] ?></div>
            <div style="font-size: 7.4pt;">dietas sustitutas obligatorias</div>
        </td>
    </tr>
</table>

<div class="section-title">Desglose de Raciones por Salita y Turno</div>
<table class="data-table">
    <thead>
        <tr>
            <th>Salita / Taller</th>
            <th>Turno</th>
            <th style="text-align: right;">Presentes</th>
            <th style="text-align: right;">Menú Estándar</th>
            <th style="text-align: right;">Menús Especiales</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($breakdown)): ?>
            <tr><td colspan="5" style="text-align: center; color: #64748b;">Sin asistencias relevadas para la fecha y turno seleccionados.</td></tr>
        <?php else: ?>
            <?php foreach ($breakdown as $b): ?>
            <tr>
                <td><strong><?= escape($b['nombre_espacio']) ?></strong></td>
                <td><?= escape($b['turno'] === 'Manana' ? 'Mañana' : $b['turno']) ?></td>
                <td style="text-align: right;"><?= (int)$b['presentes'] ?></td>
                <td style="text-align: right;"><?= (int)$b['estandar'] ?></td>
                <td style="text-align: right; font-weight: bold; color: #4a235a;"><?= (int)$b['especiales'] ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<div class="section-title" style="color: #991b1b;">Alerta Crítica de Alergias y Menú Sustituto Obligatorio</div>
<?php if (empty($orden['alertas_dieta'])): ?>
    <p style="font-size: 8.4pt; color: #475569; margin: 4px 0 8px;">No se registran infantes con restricciones alimentarias entre los presentes del turno.</p>
<?php else: ?>
    <?php foreach ($orden['alertas_dieta'] as $al): ?>
        <div class="allergy-box">
            <div class="allergy-head"><?= escape($al['infante']) ?> (<?= escape($al['salita']) ?>) &mdash; RESTRICCIÓN: <?= escape($al['alergeno']) ?> [Severidad: <?= escape($al['gravedad']) ?>]</div>
            <div class="allergy-sub">MENÚ SUSTITUTO OBLIGATORIO: <?= escape($al['dieta_sustituta']) ?></div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<div class="allergy-note">Disociación de datos clínicos aplicada conforme Ley Nacional N&deg; 25.326.</div>

<table class="signatures">
    <tr>
        <td>
            <div style="height: 28px;"></div>
            <div class="sig-line"><strong>Responsable de Cocina y Comedor</strong><br>Control de Elaboración y Entrega</div>
        </td>
        <td>
            <div style="height: 28px;"></div>
            <div class="sig-line"><strong>Dirección / Coordinación</strong><br>Fundación &ldquo;Esperanza de Luz&rdquo;</div>
        </td>
    </tr>
</table>

</body>
</html>
