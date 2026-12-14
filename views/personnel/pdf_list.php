<?php
declare(strict_types=1);
$emittedAt = date('d/m/Y H:i:s');
$traceCode = 'AUD-NOM-' . date('YmdHis');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Nómina Oficial de Personal — SGIEL</title>
    <style>
        @page {
            margin: 3.1cm 1.4cm 2.3cm 1.4cm;
            size: A4 portrait;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.38;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .header {
            position: fixed;
            top: -2.4cm;
            left: 0;
            right: 0;
            border-bottom: 2px solid #1e4d2b;
            padding-bottom: 8px;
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
            font-size: 13pt;
            font-weight: bold;
            margin: 0 0 2px 0;
        }
        .brand-sub {
            color: #475569;
            font-size: 7.5pt;
            margin: 0;
            line-height: 1.3;
        }
        .doc-badge {
            text-align: right;
            font-size: 7.5pt;
            color: #4a235a;
            font-weight: bold;
            line-height: 1.35;
        }
        .legal-footer {
            position: fixed;
            bottom: -1.65cm;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            font-size: 7.2pt;
            color: #475569;
        }
        .report-title-box {
            background-color: #f4f7f4;
            border-left: 4px solid #1e4d2b;
            padding: 8px 12px;
            margin-bottom: 14px;
        }
        .report-title {
            margin: 0;
            font-size: 11.5pt;
            color: #1e4d2b;
            font-weight: bold;
        }
        .meta-info {
            font-size: 8pt;
            color: #475569;
            margin-top: 4px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 8.4pt;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table th {
            background-color: #1e4d2b;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 6px 8px;
            border: 1px solid #1e4d2b;
        }
        table.data-table td {
            padding: 5px 8px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .badge-active {
            color: #1e4d2b;
            font-weight: bold;
        }
        .badge-inactive {
            color: #b91c1c;
        }
        .footer-signatures {
            margin-top: 32px;
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .footer-signatures td {
            width: 50%;
            text-align: center;
            vertical-align: bottom;
            border: none;
            padding: 0 30px;
        }
        .sig-line {
            border-top: 1px solid #334155;
            padding-top: 6px;
            font-size: 8.2pt;
            color: #334155;
        }
    </style>
</head>
<body>

<div class="header">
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

<div class="legal-footer">
    Resguardo institucional y confidencialidad bajo la <strong>Ley Nacional N&deg; 25.326 de Protección de Datos Personales</strong>.<br>
    Fundación &ldquo;Esperanza de Luz&rdquo; &bull; Código de Auditoría: <?= escape($traceCode) ?>
</div>

<div class="report-title-box">
    <div class="report-title">NÓMINA OFICIAL DE PERSONAL VOLUNTARIO Y COLABORADORES</div>
    <div class="meta-info">
        <strong>Fecha de emisión:</strong> <?= escape($emittedAt) ?> &bull;
        <strong>Emitido por:</strong> <?= escape(function_exists('pdf_emitter_label') ? pdf_emitter_label() : 'Sistema S.G.I.E.L.') ?> &bull;
        <strong>Total de registros:</strong> <?= count($result['rows']) ?> colaborador(es) &bull;
        <strong>Filtros aplicados:</strong> <?= ($filters['rol'] ?? '') !== '' ? escape($filters['rol']) : 'Todos los roles' ?>,
        <?php $filterValueLabel = static function (string $k, string $v): string {
            if ($k === 'turno') return $v === 'Manana' ? 'Mañana' : $v;
            if ($k === 'dia') return match ($v) { 'Miercoles' => 'Miércoles', 'sin_carga' => 'Sin carga', default => $v };
            return $v;
        }; ?>
        <?= ($filters['estado'] ?? '1') === '0' ? 'Inactivos' : 'Activos' ?><?php foreach (['dni' => 'DNI', 'nombre' => 'Nombre', 'dia' => 'Día', 'turno' => 'Turno'] as $key => $label): ?><?php if (($filters[$key] ?? '') !== '' && !($key === 'turno' && ($filters['dia'] ?? '') === 'sin_carga')): ?>,
        <?= $label ?>: <?= escape($filterValueLabel($key, (string)$filters[$key])) ?><?php endif; ?><?php endforeach; ?>
    </div>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th style="width: 12%;">DNI</th>
            <th style="width: 25%;">Apellido y Nombre</th>
            <th style="width: 20%;">Función Operativa</th>
            <th style="width: 15%;">Teléfono / WApp</th>
            <th style="width: 18%;">Asignación Hoy</th>
            <th style="width: 10%;">Estado</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($result['rows'] as $row): ?>
        <tr>
            <td><strong><?= escape((string)$row['dni']) ?></strong></td>
            <td><?= escape((string)$row['apellido'] . ', ' . $row['nombre']) ?></td>
            <td><?= escape((string)$row['funcion_operativa']) ?></td>
            <td><?= escape((string)$row['telefono_whatsapp']) ?></td>
            <td><?= escape(!empty($row['asignaciones']) ? (string)$row['asignaciones'] : 'Sin asignación') ?></td>
            <td>
                <?php if ((int)$row['activo'] === 1): ?>
                    <span class="badge-active">Activo</span>
                <?php else: ?>
                    <span class="badge-inactive">Inactivo</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($result['rows'])): ?>
        <tr>
            <td colspan="6" style="text-align: center; padding: 20px; color: #64748b;">
                No se registraron colaboradores con los criterios seleccionados.
            </td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>

<table class="footer-signatures">
    <tr>
        <td>
            <div style="height: 40px;"></div>
            <div class="sig-line">
                <strong>Firma y Sello de la Dirección</strong><br>
                Dirección General — Fundación &ldquo;Esperanza de Luz&rdquo;
            </div>
        </td>
        <td>
            <div style="height: 40px;"></div>
            <div class="sig-line">
                <strong>Responsable de RRHH / Coordinación</strong><br>
                Fundación &ldquo;Esperanza de Luz&rdquo;
            </div>
        </td>
    </tr>
</table>

</body>
</html>
