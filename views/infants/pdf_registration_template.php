<?php
declare(strict_types=1);
$emittedAt = date('d/m/Y H:i');
$dossier = $dossier ?? null;
$isFilled = is_array($dossier) && !empty($dossier['id_infante']);
$fmtDate = static function (?string $raw): string {
    $v = trim((string)$raw);
    if ($v === '' || $v === '0000-00-00') return '';
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m)) return $m[3] . '/' . $m[2] . '/' . $m[1];
    return $v;
};
$infName = $isFilled ? trim((string)($dossier['apellido'] ?? '') . ', ' . (string)($dossier['nombre'] ?? ''), ', ') : '';
$tutName = $isFilled ? trim((string)($dossier['tutor_apellido'] ?? '') . ', ' . (string)($dossier['tutor_nombre'] ?? ''), ', ') : '';
$turnoVal = $isFilled ? (string)($dossier['turno'] ?? '') : '';
$alergiasList = $isFilled && is_array($dossier['alergias'] ?? null) ? $dossier['alergias'] : [];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Ficha de Inscripción de Infantes y Tutores — S.G.I.E.L.</title>
    <style>
        @page {
            margin: 2.9cm 1.4cm 2.1cm 1.4cm;
            size: A4 portrait;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.32;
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
            font-size: 11.2pt;
            font-weight: bold;
            color: #4a235a;
            margin: 4px 0 9px 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .section {
            margin-bottom: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            overflow: hidden;
        }
        .section-head {
            background: #eef5f0;
            color: #1e4d2b;
            font-weight: bold;
            font-size: 8.4pt;
            text-transform: uppercase;
            padding: 4px 9px;
            border-bottom: 1px solid #cbd5e1;
        }
        .grid-table {
            width: 100%;
            border-collapse: collapse;
        }
        .grid-table td {
            padding: 6px 9px;
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            vertical-align: bottom;
            font-size: 8.4pt;
        }
        .grid-table tr:last-child td {
            border-bottom: none;
        }
        .grid-table td:last-child {
            border-right: none;
        }
        .field-label {
            display: block;
            font-size: 7pt;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
            margin-bottom: 9px;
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
            margin-right: 12px;
            font-size: 8.2pt;
        }
        .declaration {
            font-size: 7.6pt;
            color: #334155;
            padding: 7px 10px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            line-height: 1.38;
        }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
        }
        .sign-table td {
            width: 50%;
            padding: 24px 14px 8px 14px;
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

<div class="report-title"><?= $isFilled ? 'Ficha Individual — Infante y Tutor Responsable' : 'Ficha de Inscripción — Infantes y Tutores Responsables' ?></div>

<div class="section">
    <div class="section-head">1. Datos del Niño / Niña</div>
    <table class="grid-table">
        <tr>
            <td style="width: 62%;"><span class="field-label">Apellido y Nombre Completo</span><?= $infName !== '' ? '<strong>' . escape($infName) . '</strong>' : '&nbsp;' ?></td>
            <td style="width: 38%;"><span class="field-label">DNI</span><?= $isFilled ? '<strong>' . escape((string)($dossier['dni'] ?? '')) . '</strong>' : '&nbsp;' ?></td>
        </tr>
        <tr>
            <td><span class="field-label">Fecha de Nacimiento (DD/MM/AAAA)</span><?= ($dob = $isFilled ? $fmtDate($dossier['fecha_nacimiento'] ?? null) : '') !== '' ? escape($dob . (isset($dossier['edad']) ? ' (' . (int)$dossier['edad'] . ' años)' : '')) : '&nbsp;' ?></td>
            <td><span class="field-label">Sala / Espacio Asignado</span><?= $isFilled && !empty($dossier['nombre_espacio']) ? escape((string)$dossier['nombre_espacio']) : '&nbsp;' ?></td>
        </tr>
        <tr>
            <td>
                <span class="field-label" style="margin-bottom: 5px;">Turno Solicitado / Vigente</span>
                <span class="check-opt"><span class="check-box" style="<?= $turnoVal === 'Manana' ? 'background:#1e4d2b;border-color:#1e4d2b;' : '' ?>"></span> Mañana</span>
                <span class="check-opt"><span class="check-box" style="<?= $turnoVal === 'Tarde' ? 'background:#1e4d2b;border-color:#1e4d2b;' : '' ?>"></span> Tarde</span>
            </td>
            <td><span class="field-label">Escuela Contraturno</span><?= $isFilled && !empty($dossier['escuela_contra_turno']) ? escape((string)$dossier['escuela_contra_turno']) : '&nbsp;' ?></td>
        </tr>
        <tr>
            <td colspan="2"><span class="field-label">Personas Autorizadas para el Retiro (Nombre completo y DNI)</span><?= $isFilled && !empty($dossier['autorizados_retiro']) ? escape((string)$dossier['autorizados_retiro']) : '&nbsp;' ?></td>
        </tr>
    </table>
</div>

<div class="section">
    <div class="section-head">2. Datos de Salud y Alimentación Básicos</div>
    <table class="grid-table">
        <tr>
            <td style="width: 55%;"><span class="field-label">Obra Social / Cobertura Médica</span><?= $isFilled && !empty($dossier['obra_social']) ? escape((string)$dossier['obra_social']) : '&nbsp;' ?></td>
            <td style="width: 45%;"><span class="field-label">Grupo Sanguíneo / Factor</span><?= $isFilled && !empty($dossier['grupo_sanguineo']) ? escape((string)$dossier['grupo_sanguineo']) : '&nbsp;' ?></td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="field-label" style="margin-bottom: 5px;">¿Presenta alergias o restricciones alimentarias?</span>
                <?php if ($isFilled): ?>
                    <?php if ($alergiasList === []): ?>
                        <span class="check-opt"><span class="check-box" style="background:#1e4d2b;border-color:#1e4d2b;"></span> No registra alergias activas</span>
                    <?php else: ?>
                        <span class="check-opt"><span class="check-box" style="background:#1e4d2b;border-color:#1e4d2b;"></span> Sí — <?= escape(implode(', ', $alergiasList)) ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="check-opt"><span class="check-box"></span> No</span>
                    <span class="check-opt"><span class="check-box"></span> Sí — Especificar: ________________________________________________________</span>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td>
                <span class="field-label" style="margin-bottom: 5px;">Documentación Sanitaria Adjunta</span>
                <span class="check-opt"><span class="check-box" style="<?= $isFilled && !empty($dossier['tiene_apto']) ? 'background:#1e4d2b;border-color:#1e4d2b;' : '' ?>"></span> Apto Físico</span>
                <span class="check-opt"><span class="check-box" style="<?= $isFilled && !empty($dossier['tiene_vacunas']) ? 'background:#1e4d2b;border-color:#1e4d2b;' : '' ?>"></span> Calendario de Vacunas</span>
            </td>
            <td><span class="field-label">Observaciones Médicas Relevantes</span><?= $isFilled && !empty($dossier['observaciones_medicas']) ? escape((string)$dossier['observaciones_medicas']) : '&nbsp;' ?></td>
        </tr>
    </table>
</div>

<div class="section">
    <div class="section-head">3. Datos del Tutor / Responsable</div>
    <table class="grid-table">
        <tr>
            <td style="width: 62%;"><span class="field-label">Apellido y Nombre Completo</span><?= $tutName !== '' ? '<strong>' . escape($tutName) . '</strong>' : '&nbsp;' ?></td>
            <td style="width: 38%;"><span class="field-label">DNI</span><?= $isFilled && !empty($dossier['tutor_dni']) ? '<strong>' . escape((string)$dossier['tutor_dni']) . '</strong>' : '&nbsp;' ?></td>
        </tr>
        <tr>
            <td><span class="field-label">Parentesco / Vínculo</span><?= $isFilled && !empty($dossier['tutor_parentesco']) ? escape((string)$dossier['tutor_parentesco']) : '&nbsp;' ?></td>
            <td><span class="field-label">Teléfono / WhatsApp</span><?= $isFilled && !empty($dossier['tutor_telefono']) ? escape((string)$dossier['tutor_telefono']) : '&nbsp;' ?></td>
        </tr>
        <tr>
            <td><span class="field-label">Correo Electrónico</span><?= $isFilled && !empty($dossier['tutor_email']) ? escape((string)$dossier['tutor_email']) : '&nbsp;' ?></td>
            <td><span class="field-label">Domicilio / Barrio</span><?= $isFilled && !empty($dossier['tutor_domicilio']) ? escape((string)$dossier['tutor_domicilio']) : '&nbsp;' ?></td>
        </tr>
    </table>
</div>

<div class="section">
    <div class="section-head">4. Autorización y Firmas</div>
    <div class="declaration">
        Declaro bajo juramento que la información suministrada es verídica y autorizo la participación del niño/a en las actividades educativas y servicio de comedor de la Fundación "Esperanza de Luz".
    </div>
    <table class="sign-table">
        <tr>
            <td>
                <div class="sign-line">Firma del Tutor Responsable</div>
                Aclaración y DNI: ___________________________
            </td>
            <td>
                <div class="sign-line">Recepción / Dirección</div>
                Fecha de inscripción: ____ / ____ / ________
            </td>
        </tr>
    </table>
</div>
</body>
</html>
