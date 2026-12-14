<?php
declare(strict_types=1);
$emittedAt = date('d/m/Y H:i:s');
$traceCode = 'AUD-INF-' . date('YmdHis');
$rows = $result['rows'] ?? [];
$total = (int)($result['total'] ?? count($rows));
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Nómina Oficial de Infantes — SGIEL</title>
    <style>
        @page {
            margin: 3.1cm 1.4cm 2.3cm 1.4cm;
            size: A4 portrait;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.35;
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
            margin-bottom: 12px;
        }
        .report-title {
            margin: 0;
            font-size: 11.5pt;
            color: #1e4d2b;
            font-weight: bold;
        }
        .report-meta {
            margin: 3px 0 0;
            font-size: 8pt;
            color: #475569;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        table.data-table th {
            background-color: #1e4d2b;
            color: #ffffff;
            text-align: left;
            padding: 6px 7px;
            font-size: 8pt;
            font-weight: bold;
        }
        table.data-table td {
            padding: 5px 7px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 8pt;
            vertical-align: top;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <div class="brand-title">Fundación "Esperanza de Luz" — S.G.I.E.L.</div>
                    <p class="brand-sub">Jardín Maternal "Rayito de Luz" &amp; Huerta Educativa · Posadas, Misiones</p>
                </td>
                <td class="doc-badge">
                    NÓMINA OFICIAL DE INFANTES<br>
                    Emitido: <?= escape($emittedAt) ?><br>
                    Ref: <?= escape($traceCode) ?>
                </td>
            </tr>
        </table>
    </div>

    <div class="legal-footer">
        Documento oficial de uso interno institucional. Resguardo y confidencialidad conforme a la Ley N.º 25.326 de Protección de Datos Personales (sin inclusión de diagnósticos clínicos).
    </div>

    <div class="report-title-box">
        <h1 class="report-title">Padrón Institucional de Infantes</h1>
        <p class="report-meta">
            Total de registros exportados: <strong><?= $total ?></strong> &bull;
            Emitido por: <strong><?= escape(function_exists('pdf_emitter_label') ? pdf_emitter_label() : 'Sistema S.G.I.E.L.') ?></strong>
            <?php
            $activeFilters = [];
            if (!empty($filters['dni'])) $activeFilters[] = 'DNI: ' . $filters['dni'];
            if (!empty($filters['nombre'])) $activeFilters[] = 'Nombre: ' . $filters['nombre'];
            if (!empty($filters['dni_tutor'])) $activeFilters[] = 'DNI tutor: ' . $filters['dni_tutor'];
            if (!empty($filters['apellido_tutor'])) $activeFilters[] = 'Apellido tutor: ' . $filters['apellido_tutor'];
            if (!empty($filters['sin_sala'])) $activeFilters[] = 'Sin sala asignada';
            if (!empty($filters['turno'])) $activeFilters[] = 'Turno: ' . ($filters['turno'] === 'Manana' ? 'Mañana' : $filters['turno']);
            if (!empty($filters['estado'])) $activeFilters[] = 'Estado: ' . $filters['estado'];
            ?>
            &bull; Filtros aplicados: <?= $activeFilters ? escape(implode(' · ', $activeFilters)) : 'Sin filtros (nómina completa)' ?>
        </p>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>DNI</th>
                <th>Apellido y Nombre</th>
                <th>Edad</th>
                <th>Salita / Turno</th>
                <th>Tutor Responsable</th>
                <th>Teléfono</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="7" style="text-align: center; color: #64748b; padding: 14px;">Sin registros para los criterios seleccionados.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row):
                    $turnoLabel = ($row['turno'] ?? '') === 'Manana' ? 'Mañana' : (string)($row['turno'] ?? '');
                    $salitaLabel = !empty($row['nombre_espacio'])
                        ? ($row['nombre_espacio'] . ($turnoLabel !== '' ? ' (' . $turnoLabel . ')' : ''))
                        : 'Sin salita asignada';
                ?>
                <tr>
                    <td><?= escape((string)$row['dni']) ?></td>
                    <td><strong><?= escape(trim((string)$row['apellido'] . ', ' . (string)$row['nombre'])) ?></strong></td>
                    <td><?= (int)($row['edad'] ?? 0) ?> años</td>
                    <td><?= escape($salitaLabel) ?></td>
                    <td><?= escape(trim((string)$row['tutor_apellido'] . ', ' . (string)$row['tutor_nombre'])) ?></td>
                    <td><?= escape((string)($row['tutor_telefono'] ?? '-')) ?></td>
                    <td><?= escape((string)$row['estado_expediente']) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
