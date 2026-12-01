<?php
declare(strict_types=1);
$emittedAt = date('d/m/Y H:i');
$person = $person ?? null;
$isFilled = is_array($person) && !empty($person['id_voluntario']);
$fmtDate = static function (?string $raw): string {
    $v = trim((string)$raw);
    if ($v === '' || $v === '0000-00-00') return '';
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m)) return $m[3] . '/' . $m[2] . '/' . $m[1];
    return $v;
};
$fullName = $isFilled ? trim((string)($person['apellido'] ?? '') . ', ' . (string)($person['nombre'] ?? ''), ', ') : '';
$roleVal = $isFilled ? (string)($person['funcion_operativa'] ?? '') : '';
$availStr = $isFilled ? (string)($person['disponibilidad'] ?? '') : '';
$hasSlot = static fn(string $day, string $shift): bool => $availStr !== '' && stripos($availStr, $day . ' ' . $shift) !== false;
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Ficha de Inscripción de Personal — S.G.I.E.L.</title>
    <style>
        @page {
            margin: 2.9cm 1.4cm 2.1cm 1.4cm;
            size: A4 portrait;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.2pt;
            line-height: 1.35;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .header {
            position: fixed;
            top: -2.2cm;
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
            padding: 0;
        }
        .brand-title {
            color: #1e4d2b;
            font-size: 12.5pt;
            font-weight: bold;
            margin: 0 0 2px 0;
        }
        .brand-sub {
            color: #475569;
            font-size: 7.5pt;
            margin: 0;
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
            bottom: -1.5cm;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 5px;
            padding-right: 115px;
            font-size: 7.2pt;
            color: #64748b;
            text-align: left;
        }
        .report-title {
            text-align: center;
            font-size: 11.5pt;
            font-weight: bold;
            color: #4a235a;
            margin: 4px 0 10px 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .section {
            margin-bottom: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            overflow: hidden;
        }
        .section-head {
            background: #eef5f0;
            color: #1e4d2b;
            font-weight: bold;
            font-size: 8.6pt;
            text-transform: uppercase;
            padding: 5px 9px;
            border-bottom: 1px solid #cbd5e1;
        }
        .grid-table {
            width: 100%;
            border-collapse: collapse;
        }
        .grid-table td {
            padding: 7px 9px;
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            vertical-align: bottom;
            font-size: 8.6pt;
        }
        .grid-table tr:last-child td {
            border-bottom: none;
        }
        .grid-table td:last-child {
            border-right: none;
        }
        .field-label {
            display: block;
            font-size: 7.1pt;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .check-row {
            padding: 6px 9px;
            font-size: 8.4pt;
            border-bottom: 1px solid #e2e8f0;
        }
        .check-box {
            display: inline-block;
            width: 10px;
            height: 10px;
            border: 1px solid #475569;
            margin-right: 4px;
            vertical-align: middle;
        }
        .check-opt {
            display: inline-block;
            margin-right: 14px;
        }
        .avail-table {
            width: 100%;
            border-collapse: collapse;
        }
        .avail-table th, .avail-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            text-align: center;
            font-size: 8pt;
        }
        .avail-table th {
            background: #f8fafc;
            color: #334155;
            font-weight: bold;
        }
        .declaration {
            font-size: 7.8pt;
            color: #334155;
            padding: 8px 10px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            line-height: 1.4;
        }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
        }
        .sign-table td {
            width: 50%;
            padding: 28px 14px 8px 14px;
            text-align: center;
            font-size: 8pt;
            color: #475569;
            border-right: 1px solid #e2e8f0;
        }
        .sign-table td:last-child {
            border-right: none;
        }
        .sign-line {
            border-top: 1px solid #334155;
            padding-top: 4px;
            font-weight: bold;
            color: #1e293b;
        }
    </style>
</head>
<body>
<div class="header">
    <table class="header-table">
        <tr>
            <td>
                <div class="brand-title">FUNDACIÓN "ESPERANZA DE LUZ"</div>
                <div class="brand-sub">Sistema de Gestión Integral (S.G.I.E.L.) — Documentación Institucional</div>
            </td>
            <td class="doc-badge">
                FORMULARIO OFICIAL A4<br>
                Emisión: <?= escape($emittedAt) ?>
            </td>
        </tr>
    </table>
</div>

<div class="legal-footer">
    Fundación "Esperanza de Luz" · Resguardo de Datos Personales (Ley N° 25.326)
</div>

<div class="report-title"><?= $isFilled ? 'Ficha Individual — Personal Voluntario y Colaboradores' : 'Ficha de Inscripción — Personal Voluntario y Colaboradores' ?></div>

<div class="section">
    <div class="section-head">1. Datos Personales</div>
    <table class="grid-table">
        <tr>
            <td style="width: 62%;"><span class="field-label">Apellido y Nombre Completo</span><?= $fullName !== '' ? '<strong>' . escape($fullName) . '</strong>' : '&nbsp;' ?></td>
            <td style="width: 38%;"><span class="field-label">DNI</span><?= $isFilled ? '<strong>' . escape((string)($person['dni'] ?? '')) . '</strong>' : '&nbsp;' ?></td>
        </tr>
        <tr>
            <td><span class="field-label">Fecha de Nacimiento (DD/MM/AAAA)</span><?= ($dob = $isFilled ? $fmtDate($person['fecha_nacimiento'] ?? null) : '') !== '' ? escape($dob) : '&nbsp;' ?></td>
            <td><span class="field-label">Estado / Cuenta Web</span><?= $isFilled ? escape(((int)($person['activo'] ?? 0) === 1 ? 'Activo' : 'Inactivo') . (!empty($person['web_username']) ? ' · @' . $person['web_username'] : '')) : '&nbsp;' ?></td>
        </tr>
        <tr>
            <td colspan="2"><span class="field-label">Domicilio Actual / Barrio</span>&nbsp;</td>
        </tr>
    </table>
</div>

<div class="section">
    <div class="section-head">2. Contacto y Emergencias</div>
    <table class="grid-table">
        <tr>
            <td style="width: 45%;"><span class="field-label">Teléfono / WhatsApp</span><?= $isFilled && !empty($person['telefono_whatsapp']) ? escape((string)$person['telefono_whatsapp']) : '&nbsp;' ?></td>
            <td style="width: 55%;"><span class="field-label">Correo Electrónico</span><?= $isFilled && !empty($person['web_email']) ? escape((string)$person['web_email']) : '&nbsp;' ?></td>
        </tr>
        <tr>
            <td colspan="2"><span class="field-label">Contacto de Emergencia (Apellido, Nombre, Vínculo y Teléfono)</span>&nbsp;</td>
        </tr>
    </table>
</div>

<div class="section">
    <div class="section-head">3. Rol Operativo y Disponibilidad Horaria</div>
    <div class="check-row">
        <span class="field-label" style="margin-bottom: 5px;">Función / Área de Colaboración</span>
        <?php foreach (['Directora', 'Auxiliar de Sala', 'Cocina y Comedor', 'Mantenimiento y Limpieza', 'Gabinete Profesional'] as $rOpt): ?>
            <span class="check-opt"><span class="check-box" style="<?= $roleVal === $rOpt ? 'background:#1e4d2b;border-color:#1e4d2b;' : '' ?>"></span> <?= escape($rOpt) ?></span>
        <?php endforeach; ?>
    </div>
    <table class="grid-table">
        <tr>
            <td style="width: 50%;"><span class="field-label">Fecha de Ingreso (DD/MM/AAAA)</span><?= ($ing = $isFilled ? $fmtDate($person['fecha_ingreso'] ?? null) : '') !== '' ? escape($ing) : '&nbsp;' ?></td>
            <td style="width: 50%;"><span class="field-label">Sala / Asignación Vigente</span><?= $isFilled && !empty($person['asignaciones']) ? escape((string)$person['asignaciones']) : '&nbsp;' ?></td>
        </tr>
    </table>
    <table class="avail-table">
        <thead>
            <tr>
                <th style="width: 20%;">Turno</th>
                <th>Lunes</th>
                <th>Martes</th>
                <th>Miércoles</th>
                <th>Jueves</th>
                <th>Viernes</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Mañana</strong></td>
                <?php foreach (['Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes'] as $dKey): ?>
                    <td><span class="check-box" style="<?= $hasSlot($dKey, 'Manana') ? 'background:#1e4d2b;border-color:#1e4d2b;' : '' ?>"></span></td>
                <?php endforeach; ?>
            </tr>
            <tr>
                <td><strong>Tarde</strong></td>
                <?php foreach (['Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes'] as $dKey): ?>
                    <td><span class="check-box" style="<?= $hasSlot($dKey, 'Tarde') ? 'background:#1e4d2b;border-color:#1e4d2b;' : '' ?>"></span></td>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>
</div>

<div class="section">
    <div class="section-head">4. Declaración y Conformidad</div>
    <div class="declaration">
        Declaro que los datos consignados son verídicos y me comprometo a respetar las normas de convivencia, cuidado integral y confidencialidad de la Fundación "Esperanza de Luz" (Ley N° 25.326).
    </div>
    <table class="sign-table">
        <tr>
            <td>
                <div class="sign-line">Firma del Colaborador/a</div>
                Aclaración y DNI: ___________________________
            </td>
            <td>
                <div class="sign-line">Recepción / Dirección</div>
                Fecha de registro: ____ / ____ / ________
            </td>
        </tr>
    </table>
</div>
</body>
</html>
