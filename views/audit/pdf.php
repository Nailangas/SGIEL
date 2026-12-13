<?php
declare(strict_types=1);
$emittedAt = date('d/m/Y H:i:s');
$traceCode = 'AUD-LOG-' . date('YmdHis');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Historial de Auditoría Inmutable — SGIEL</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 3.1cm 1.2cm 2.3cm 1.2cm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 7.5pt;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .pdf-header {
            position: fixed;
            top: -2.4cm;
            left: 0;
            right: 0;
            border-bottom: 2px solid #1e4d2b;
            padding-bottom: 7px;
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
            font-size: 7.2pt;
            margin: 0;
        }
        .doc-badge {
            text-align: right;
            font-size: 7.2pt;
            color: #4a235a;
            font-weight: bold;
        }
        .pdf-footer {
            position: fixed;
            bottom: -1.65cm;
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
            font-size: 11pt;
            color: #1e4d2b;
        }
        .title-box p {
            margin: 2px 0 0;
            font-size: 7.5pt;
            color: #475569;
        }
        table.audit-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.audit-table thead {
            display: table-header-group;
        }
        table.audit-table th {
            background: #1e4d2b;
            color: #ffffff;
            border: 1px solid #1e4d2b;
            padding: 4px 5px;
            text-align: left;
            font-size: 7.4pt;
        }
        table.audit-table td {
            border: 1px solid #cbd5e1;
            padding: 3.5px 5px;
            overflow-wrap: break-word;
            vertical-align: top;
        }
        table.audit-table tr.even td {
            background: #f8fafc;
        }
        td.col-date {
            white-space: nowrap;
        }
        td.col-detail {
            white-space: pre-wrap;
            word-break: break-word;
            line-height: 1.35;
        }
    </style>
</head>
<body>

<div class="pdf-header">
    <table class="header-table">
        <tr>
            <td>
                <div class="brand-title">FUNDACIÓN &ldquo;ESPERANZA DE LUZ&rdquo;</div>
                <div class="brand-sub">Actividades Educativas, Comunitarias y Formativas &bull; Barrio A-4, Posadas, Misiones</div>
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
    Consulta confidencial inmutable (Append-Only) resguardada bajo la <strong>Ley Nacional N&deg; 25.326 de Protección de Datos Personales</strong>.<br>
    Fundación &ldquo;Esperanza de Luz&rdquo; &bull; Código de Auditoría: <?= escape($traceCode) ?>
</div>

<div class="title-box">
    <h1>HISTORIAL DE AUDITORÍA INMUTABLE</h1>
    <p>
        <strong>Total de asientos:</strong> <?= (int)$result['total'] ?> &bull;
        <strong>Emitido por:</strong> <?= escape(function_exists('pdf_emitter_label') ? pdf_emitter_label() : 'Sistema S.G.I.E.L.') ?> &bull;
        <?php
        $fmtDateAr = static function (?string $val): string {
            $v = trim((string)$val);
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:\s+(\d{2}:\d{2}(?::\d{2})?))?$/', $v, $m)) {
                return $m[3] . '/' . $m[2] . '/' . $m[1] . (isset($m[4]) && $m[4] !== '' ? ' ' . $m[4] : '');
            }
            return $v;
        };
        $fParts = [];
        foreach (['usuario' => 'Usuario', 'accion' => 'Acción', 'entidad' => 'Entidad', 'desde' => 'Desde', 'hasta' => 'Hasta'] as $key => $label) {
            $rawVal = (string)($filters[$key] ?? '');
            $dispVal = $rawVal === '' ? 'Todos' : (in_array($key, ['desde', 'hasta'], true) ? $fmtDateAr($rawVal) : $rawVal);
            $fParts[] = $label . ': ' . $dispVal;
        }
        echo escape(implode(' | ', $fParts));
        ?>
    </p>
</div>

<table class="audit-table">
    <thead>
        <tr>
            <th style="width: 15%; white-space: nowrap;">Fecha y hora</th>
            <th style="width: 10%;">Usuario</th>
            <th style="width: 15%;">Acción</th>
            <th style="width: 12%;">Tabla</th>
            <th style="width: 6%;">Reg.</th>
            <th style="width: 32%;">Detalle</th>
            <th style="width: 10%;">IP origen</th>
        </tr>
    </thead>
    <tbody>
    <?php
    $formatPdfDetail = static function (string $raw): string {
        $trimmed = trim($raw);
        if ($trimmed === '') return '—';
        if (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                $lines = [];
                foreach ($decoded as $k => $v) {
                    if (is_array($v)) {
                        $v = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    } elseif (is_bool($v)) {
                        $v = $v ? 'Sí' : 'No';
                    } elseif ($v === null || $v === '') {
                        $v = '—';
                    }
                    $lines[] = is_string($k) ? ($k . ': ' . (string)$v) : (string)$v;
                }
                if ($lines !== []) {
                    return implode("\n", $lines);
                }
            }
        }
        return $trimmed;
    };
    foreach ($result['rows'] as $rowIdx => $row): ?>
        <tr<?= ($rowIdx & 1) === 1 ? ' class="even"' : '' ?>>
            <?php foreach (['fecha_hora', 'username', 'accion', 'tabla_afectada', 'id_registro_afectado', 'detalle_cambio', 'ip_origen'] as $key): ?>
                <?php $cellVal = (string)($row[$key] ?? '—'); ?>
                <?php if ($key === 'fecha_hora'): ?>
                    <td class="col-date"><?= escape($fmtDateAr($cellVal)) ?></td>
                <?php elseif ($key === 'detalle_cambio'): ?>
                    <td class="col-detail"><?= escape($formatPdfDetail($cellVal)) ?></td>
                <?php else: ?>
                    <td><?= escape($cellVal) ?></td>
                <?php endif; ?>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php if (!$result['rows']): ?>
    <p style="margin-top: 12px; color: #64748b;">No hay registros para estos filtros.</p>
<?php endif; ?>

</body>
</html>
