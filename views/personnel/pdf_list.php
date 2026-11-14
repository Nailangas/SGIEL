<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Nómina Oficial de Personal — SGIEL</title>
    <style>
        @page {
            margin: 1.5cm 1.5cm 2cm 1.5cm;
            size: A4 portrait;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.4;
            color: #222;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #1e4d2b;
            padding-bottom: 12px;
            margin-bottom: 20px;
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
            font-size: 15pt;
            font-weight: bold;
            margin: 0 0 3px 0;
            letter-spacing: -0.01em;
        }
        .brand-sub {
            color: #555;
            font-size: 8.5pt;
            margin: 0;
        }
        .doc-badge {
            text-align: right;
            font-size: 8.5pt;
            color: #4a235a;
            font-weight: bold;
        }
        .report-title-box {
            background-color: #f4f7f4;
            border-left: 4px solid #1e4d2b;
            padding: 8px 12px;
            margin-bottom: 18px;
        }
        .report-title {
            margin: 0;
            font-size: 12pt;
            color: #1e4d2b;
            font-weight: bold;
        }
        .meta-info {
            font-size: 8pt;
            color: #666;
            margin-top: 4px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
            font-size: 8.5pt;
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
            border: 1px solid #ddd;
            vertical-align: middle;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #fbfdfb;
        }
        .badge-active {
            color: #1e4d2b;
            font-weight: bold;
        }
        .badge-inactive {
            color: #c0392b;
        }
        .footer-signatures {
            margin-top: 40px;
            width: 100%;
            border-collapse: collapse;
        }
        .footer-signatures td {
            width: 50%;
            text-align: center;
            vertical-align: bottom;
            border: none;
            padding: 0 30px;
        }
        .sig-line {
            border-top: 1px solid #333;
            padding-top: 6px;
            font-size: 8.5pt;
            color: #333;
        }
        .legal-footer {
            margin-top: 30px;
            border-top: 1px solid #e0e0e0;
            padding-top: 8px;
            font-size: 7.5pt;
            color: #777;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="header">
    <table class="header-table">
        <tr>
            <td>
                <div class="brand-title">FUNDACIÓN &ldquo;ESPERANZA DE LUZ&rdquo;</div>
                <div class="brand-sub">Jardín Maternal Rayito de Luz &bull; Barrio A-4, Posadas, Misiones</div>
                <div class="brand-sub">Personería Jurídica A-3288 &bull; Convenio Entidad Binacional Yacyretá (EBY)</div>
            </td>
            <td class="doc-badge">
                DOCUMENTO OFICIAL S.G.I.E.L.<br>
                <span style="font-size: 7.5pt; color: #888; font-weight: normal;">Gestión de Recursos Humanos</span>
            </td>
        </tr>
    </table>
</div>

<div class="report-title-box">
    <div class="report-title">NÓMINA OFICIAL DE PERSONAL VOLUNTARIO Y COLABORADORES</div>
    <div class="meta-info">
        <strong>Fecha de emisión:</strong> <?= date('d/m/Y H:i:s') ?> &bull; 
        <strong>Total de registros:</strong> <?= count($result['rows']) ?> colaborador(es) &bull;
        <strong>Filtros aplicados:</strong> <?= !empty($filters['rol']) ? escape($filters['rol']) : 'Todos los roles' ?>, 
        <?= !empty($filters['estado']) && $filters['estado'] === '0' ? 'Inactivos' : 'Activos' ?>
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
            <td colspan="6" style="text-align: center; padding: 20px; color: #888;">
                No se registraron colaboradores con los criterios seleccionados.
            </td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>

<table class="footer-signatures">
    <tr>
        <td>
            <div style="height: 45px;"></div>
            <div class="sig-line">
                <strong>Firma y Sello de la Dirección</strong><br>
                Lic. Andrea V. Motte / Dirección General
            </div>
        </td>
        <td>
            <div style="height: 45px;"></div>
            <div class="sig-line">
                <strong>Responsable de RRHH / Coordinación</strong><br>
                Fundación &ldquo;Esperanza de Luz&rdquo;
            </div>
        </td>
    </tr>
</table>

<div class="legal-footer">
    Comprobante emitido automáticamente por el Sistema Integral de Gestión Esperanza de Luz (S.G.I.E.L.).<br>
    Los datos de contacto y antecedentes contenidos revisten carácter confidencial amparado por la Ley Nacional de Protección de Datos Personales N&deg; 25.326.
</div>

</body>
</html>
