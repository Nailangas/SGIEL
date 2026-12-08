<?php
$filters = $filters ?? ['q' => '', 'cobertura' => '', 'estado' => ''];
$allPolicies = $allPolicies ?? $policies;
$revisionsByPolicy = $revisionsByPolicy ?? [];
$alertDays = isset($alertDays) ? (int)$alertDays : 15;
$pendingAlerts = is_array($pendingAlerts ?? null) ? $pendingAlerts : [];
$fmtDate = static function (?string $iso): string {
    if (!$iso) return '-';
    return function_exists('format_date_ar') ? format_date_ar($iso) : $iso;
};
$coverageLabel = static fn(string $cov): string => $cov === 'Edilicio EBY' ? 'Edificio EBY' : $cov;
$coverageHelp = [
    'Edilicio EBY' => 'Cobertura obligatoria sobre las instalaciones del Jardín Maternal y Huerta Educativa cedidas bajo Convenio EBY.',
    'Responsabilidad Civil' => 'Póliza de responsabilidad civil frente a terceros, familias y visitantes durante actividades institucionales.',
    'Accidentes Personales Voluntariado' => 'Cobertura de accidentes personales exigida para todo el personal voluntario y auxiliares en servicio.',
];
$monthShort = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];
$monthFull = [1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'];

$todayDate = new DateTimeImmutable(date('Y-m-d'));
$todayYm = $todayDate->format('Y-m');

$buildPolicyPayload = static function (array $p) use ($versionsByPolicy, $revisionsByPolicy, $fmtDate): array {
    $pid = (int)$p['id_poliza'];
    $rawVersions = $versionsByPolicy[$pid] ?? [];
    $timeline = array_map(static function (array $v): array {
        $before = json_decode((string)($v['anterior'] ?? '{}'), true);
        $after = json_decode((string)($v['posterior'] ?? '{}'), true);
        return [
            'version' => (int)($v['version'] ?? 0),
            'operacion' => (string)($v['operacion'] ?? ''),
            'origen' => (string)($v['origen_anterior'] ?? ''),
            'capturado_en' => (string)($v['capturado_en'] ?? ''),
            'usuario' => (string)($v['usuario_nombre'] ?? ('Usuario #' . (int)($v['id_usuario'] ?? 0))),
            'antes' => is_array($before) ? $before : [],
            'despues' => is_array($after) ? $after : [],
        ];
    }, $rawVersions);
    return [
        'id' => $pid,
        'numero' => (string)$p['numero_poliza'],
        'compania' => (string)$p['compania_aseguradora'],
        'cobertura' => (string)$p['tipo_cobertura'],
        'desde' => (string)$p['fecha_vigencia_desde'],
        'vencimiento' => (string)$p['fecha_vencimiento'],
        'desde_ar' => $fmtDate((string)$p['fecha_vigencia_desde']),
        'vencimiento_ar' => $fmtDate((string)$p['fecha_vencimiento']),
        'estado' => (string)$p['estado_poliza'],
        'revision' => (string)($revisionsByPolicy[$pid] ?? ''),
        'update_url' => BASE_PATH . '/seguros/editar?id=' . $pid . '&accion=actualizar',
        'renew_url' => BASE_PATH . '/seguros/editar?id=' . $pid . '&accion=renovar',
        'versions' => $timeline,
    ];
};

$computeSchedule = static function (array $p) use ($todayDate, $todayYm, $alertDays, $monthShort, $monthFull): array {
    $start = DateTimeImmutable::createFromFormat('Y-m-d', (string)$p['fecha_vigencia_desde']) ?: $todayDate;
    $end = DateTimeImmutable::createFromFormat('Y-m-d', (string)$p['fecha_vencimiento']) ?: $todayDate;
    $totalDays = max(1, (int)$start->diff($end)->days);
    $daysLeft = (int)$todayDate->diff($end)->format('%r%a');
    $elapsedDays = (int)$start->diff($todayDate)->format('%r%a');
    $progressPct = $daysLeft < 0 ? 100 : max(0, min(100, (int)round(($elapsedDays / $totalDays) * 100)));

    $endMonthNum = (int)$end->format('n');
    $endMonthLabel = ($monthFull[$endMonthNum] ?? '') . ' ' . $end->format('Y');
    $todayMonthLabel = ($monthShort[(int)$todayDate->format('n')] ?? '') . ' ' . $todayDate->format('Y');

    $status = (string)($p['estado_poliza'] ?? 'Vigente');
    $isExpired = $daysLeft < 0 || $status === 'Vencida';
    $isDueSoon = !$isExpired && ($daysLeft <= $alertDays || $status === 'Proxima a Vencer');

    if ($isExpired) {
        $overdueDays = abs($daysLeft);
        $headline = $overdueDays > 0
            ? 'Adeuda renovación desde ' . $endMonthLabel . ' (vencida hace ' . $overdueDays . ' día' . ($overdueDays === 1 ? '' : 's') . ')'
            : 'Vencida — Requiere renovación inmediata';
        $shortDue = 'Adeuda desde ' . $endMonthLabel;
        $tone = 'danger';
    } elseif ($isDueSoon) {
        $headline = $daysLeft === 0
            ? 'Vence hoy — Corresponde renovar en ' . $endMonthLabel
            : 'Próxima a vencer en ' . $daysLeft . ' día' . ($daysLeft === 1 ? '' : 's') . ' · Renovar en ' . $endMonthLabel;
        $shortDue = 'Renovar en ' . $daysLeft . ' d (' . $endMonthLabel . ')';
        $tone = 'warning';
    } else {
        $headline = 'Al día (' . $todayMonthLabel . ' cubierto) · Próxima renovación: ' . $endMonthLabel . ' (faltan ' . $daysLeft . ' días)';
        $shortDue = 'Faltan ' . $daysLeft . ' d · ' . $endMonthLabel;
        $tone = 'success';
    }

    // Build compact monthly timeline chips (up to 12 months of the policy period)
    $months = [];
    $cursor = $start->modify('first day of this month');
    $endMonthStart = $end->modify('first day of this month');
    $endYm = $endMonthStart->format('Y-m');
    $count = 0;
    while ($cursor <= $endMonthStart && $count < 12) {
        $ym = $cursor->format('Y-m');
        $mNum = (int)$cursor->format('n');
        $chipLabel = ($monthShort[$mNum] ?? '') . ' ' . $cursor->format('y');
        if ($isExpired && $ym === $endYm) {
            $chipState = 'overdue';
            $chipTitle = 'Vencida / Adeuda renovación desde ' . $chipLabel;
        } elseif ($ym === $endYm) {
            $chipState = $isDueSoon ? 'due' : 'renewal';
            $chipTitle = 'Mes de vencimiento y renovación: ' . $chipLabel;
        } elseif ($ym === $todayYm) {
            $chipState = 'current';
            $chipTitle = 'Mes en curso (cubierto): ' . $chipLabel;
        } elseif ($ym < $todayYm) {
            $chipState = 'covered';
            $chipTitle = 'Mes cubierto: ' . $chipLabel;
        } else {
            $chipState = 'upcoming';
            $chipTitle = 'Mes cubierto próximo: ' . $chipLabel;
        }
        $months[] = ['label' => $chipLabel, 'state' => $chipState, 'title' => $chipTitle];
        $cursor = $cursor->modify('+1 month');
        $count++;
    }

    return [
        'days_left' => $daysLeft,
        'progress_pct' => $progressPct,
        'end_month_label' => $endMonthLabel,
        'headline' => $headline,
        'short_due' => $shortDue,
        'tone' => $tone,
        'is_expired' => $isExpired,
        'is_due_soon' => $isDueSoon,
        'months' => $months,
    ];
};

$allPayloads = [];
$totalVersionsCount = 0;
foreach ($allPolicies as $apRow) {
    $pl = $buildPolicyPayload($apRow);
    $allPayloads[(int)$apRow['id_poliza']] = $pl;
    $totalVersionsCount += count($pl['versions']);
}

$byCoverage = [];
$attentionPolicies = [];
foreach ($allPolicies as $ap) {
    $c = (string)($ap['tipo_cobertura'] ?? '');
    if ($c !== '') {
        $st = (string)($ap['estado_poliza'] ?? '');
        if (!isset($byCoverage[$c]) || $st === 'Vigente') {
            $byCoverage[$c] = $ap;
        }
    }
    $sch = $computeSchedule($ap);
    if ($sch['is_expired'] || $sch['is_due_soon']) {
        $attentionPolicies[] = ['policy' => $ap, 'schedule' => $sch];
    }
}

$uniqueCompanies = [];
foreach ($allPolicies as $ap) {
    $cia = trim((string)($ap['compania_aseguradora'] ?? ''));
    if ($cia !== '') $uniqueCompanies[$cia] = true;
}

$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Pólizas de Seguro Institucional (Convenio EBY)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pólizas de Seguro Institucional — S.G.I.E.L.</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body style="background: var(--bg); min-height: 100vh; margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;"><main style="max-width: 1100px; margin: 2rem auto; padding: 0 1rem;">
<h1 style="color: var(--primary); font-weight: 800; font-size: 1.6rem; margin-top: 0; margin-bottom: 0.5rem;">Pólizas de Seguro Institucional</h1><a href="<?= escape(BASE_PATH) ?>/" style="color: #4A235A; text-decoration: none; font-weight: 600; font-size: 0.9rem;">&larr; Volver al Inicio</a>
<?php } ?>

<style>
    .ins-top-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.85rem;
        background: var(--surface);
        border: 1.5px solid var(--border);
        border-left: 5px solid var(--primary);
        border-radius: var(--radius-lg);
        padding: 1rem 1.35rem;
        margin-bottom: 1.15rem;
        box-shadow: var(--shadow-sm);
    }
    .ins-top-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.55rem;
        align-items: center;
    }
    .ins-cov-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.1rem;
        margin-bottom: 1.1rem;
        align-items: stretch;
    }
    .ins-cov-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 1.15rem 1.25rem;
        box-shadow: var(--shadow-sm);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 0.8rem;
    }
    .ins-cov-card__body {
        display: flex;
        flex-direction: column;
        gap: 0.7rem;
    }
    .ins-cov-card__head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 0.6rem;
        flex-wrap: wrap;
    }
    .ins-cov-card__title {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-weight: 800;
        font-size: 1rem;
        color: var(--text);
        line-height: 1.25;
    }
    .ins-cov-card__actions {
        display: flex;
        gap: 0.45rem;
        flex-wrap: wrap;
        align-items: center;
        padding-top: 0.7rem;
        border-top: 1px solid var(--border);
    }
    .ins-progress-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.45rem;
        flex-wrap: wrap;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-muted);
        margin-bottom: 0.3rem;
    }
    .ins-progress-pct {
        font-size: 0.72rem;
        font-weight: 700;
        color: var(--text);
        background: var(--surface-alt);
        border: 1px solid var(--border);
        padding: 0.08rem 0.45rem;
        border-radius: 999px;
    }
    .ins-headline-box {
        font-size: 0.82rem;
        font-weight: 700;
        line-height: 1.4;
        background: var(--surface-alt);
        border-radius: 8px;
        padding: 0.5rem 0.7rem;
        border: 1px solid var(--border);
    }
    .ins-due--danger { color: #991b1b; }
    .ins-due--warning { color: #92400e; }
    .ins-due--success { color: #166534; }
    html.dark .ins-due--danger, body.dark .ins-due--danger, html.dark-mode .ins-due--danger, body.dark-mode .ins-due--danger { color: #fca5a5; }
    html.dark .ins-due--warning, body.dark .ins-due--warning, html.dark-mode .ins-due--warning, body.dark-mode .ins-due--warning { color: #fde68a; }
    html.dark .ins-due--success, body.dark .ins-due--success, html.dark-mode .ins-due--success, body.dark-mode .ins-due--success { color: #86efac; }

    .ins-ref-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.65rem;
        margin-bottom: 1.25rem;
        font-size: 0.8rem;
        color: var(--text);
        padding: 0.6rem 0.95rem;
        background: var(--surface-alt);
        border-radius: 10px;
        border: 1px solid var(--border);
    }
    .insurance-table th,
    .insurance-table td {
        padding: 0.78rem 0.95rem;
        vertical-align: middle;
    }
    .insurance-table tbody tr {
        border-bottom: 1px solid var(--border);
        transition: background-color 0.15s ease;
    }
    .insurance-table tbody tr:hover {
        background: var(--surface-alt);
    }
    .ins-date-cell {
        white-space: nowrap;
        font-size: 0.84rem;
        color: var(--text);
        line-height: 1.5;
    }
    .ins-row-actions {
        display: inline-flex;
        gap: 0.4rem;
        align-items: center;
        white-space: nowrap;
    }
    .ins-row-actions .btn {
        margin: 0;
        min-height: 34px;
        padding: 0.34rem 0.72rem;
        font-size: 0.8rem;
        border-radius: 7px;
        flex-shrink: 0;
    }
    .ins-progress-track {
        width: 100%;
        height: 8px;
        border-radius: 999px;
        background: var(--surface-alt);
        border: 1px solid var(--border);
        overflow: hidden;
    }
    .ins-progress-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.25s ease;
    }
    .ins-month-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 0.3rem;
        align-items: center;
    }
    .ins-month-chip {
        font-size: 0.7rem;
        font-weight: 700;
        padding: 0.16rem 0.45rem;
        border-radius: 6px;
        border: 1px solid var(--border);
        background: var(--surface-alt);
        color: var(--text-muted);
        white-space: nowrap;
    }
    .ins-month-chip--covered {
        background: rgba(22, 163, 74, 0.12);
        border-color: rgba(22, 163, 74, 0.35);
        color: #15803d;
    }
    .ins-month-chip--current {
        background: #1E4D2B;
        border-color: #1E4D2B;
        color: #ffffff;
    }
    .ins-month-chip--renewal {
        background: rgba(74, 35, 90, 0.12);
        border-color: rgba(74, 35, 90, 0.4);
        color: #4A235A;
    }
    .ins-month-chip--due {
        background: rgba(245, 158, 11, 0.18);
        border-color: #f59e0b;
        color: #92400e;
    }
    .ins-month-chip--overdue {
        background: rgba(220, 38, 38, 0.16);
        border-color: #dc2626;
        color: #b91c1c;
    }
    html.dark .ins-month-chip--covered, body.dark .ins-month-chip--covered { color: #86efac; }
    html.dark .ins-month-chip--renewal, body.dark .ins-month-chip--renewal { color: #e9d5ff; }
    html.dark .ins-month-chip--due, body.dark .ins-month-chip--due { color: #fde68a; }
    html.dark .ins-month-chip--overdue, body.dark .ins-month-chip--overdue { color: #fca5a5; }
</style>

    <?php if ($error !== ''): ?>
        <p role="alert" class="alert alert-danger"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p role="status" class="alert alert-success"><?= escape($success) ?></p>
    <?php endif; ?>

    <!-- Barra Superior de Acciones, Historial de Cambios y Alarmas (siempre visible arriba) -->
    <section aria-label="Acciones principales e historial de pólizas" class="ins-top-bar">
        <div style="flex: 1 1 280px;">
            <div style="display: flex; align-items: center; gap: 0.55rem; margin-bottom: 0.25rem;">
                <i class="fa-solid fa-shield-halved" style="color: var(--primary); font-size: 1.2rem;"></i>
                <h2 style="margin: 0; font-size: 1.05rem; color: var(--primary); font-weight: 800;">Estado de Coberturas, Renovaciones e Historial (Convenio EBY)</h2>
            </div>
            <p style="margin: 0; color: var(--text-muted); font-size: 0.84rem; line-height: 1.45;">
                Consultá al instante qué póliza está <strong>al día</strong>, qué <strong>mes corresponde renovar</strong> y cuál está <strong>vencida/adeudada</strong>.
                Las alarmas se generan automáticamente <strong><?= $alertDays ?> días antes</strong> del vencimiento
                (<a href="<?= escape(BASE_PATH) ?>/configuracion#alerta_seguro_dias" style="color: var(--primary); font-weight: 700; text-decoration: underline;">cambiar días de aviso</a>).
            </p>
        </div>

        <div class="ins-top-actions">
            <button type="button" id="btn-open-insurance-create" class="btn btn-accent" style="margin: 0; background-color: #4A235A; color: #ffffff; padding: 0.58rem 1.05rem; font-weight: 700; font-size: 0.88rem; border: none; border-radius: 10px; cursor: pointer; display: inline-flex; align-items: center; gap: 0.45rem;">
                <i class="fa-solid fa-file-circle-plus text-amber-300"></i> + Registrar Nueva Póliza
            </button>

            <button type="button" id="btn-open-insurance-global-history" class="btn btn-primary" style="margin: 0; background-color: #1E4D2B; color: #ffffff; padding: 0.58rem 1rem; font-weight: 700; font-size: 0.86rem; border: none; border-radius: 10px; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;" title="Ver registro de renovaciones y cambios guardados en las pólizas">
                <i class="fa-solid fa-clock-rotate-left"></i> Historial de cambios (<?= $totalVersionsCount ?>)
            </button>

            <a href="<?= escape(BASE_PATH) ?>/alertas?tipo=Vencimiento+Seguro+EBY" class="btn btn-secondary" style="margin: 0; padding: 0.55rem 0.95rem; font-weight: 700; font-size: 0.85rem; border-radius: 10px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem;">
                <i class="fa-solid fa-bell" style="color: <?= count($pendingAlerts) > 0 || !empty($attentionPolicies) ? '#dc2626' : 'var(--primary)' ?>;"></i>
                Alarmas (<?= count($pendingAlerts) ?>)
            </a>
        </div>
    </section>

    <!-- Aviso Activo de Vencimientos / Renovaciones Pendientes -->
    <?php if (!empty($attentionPolicies) || !empty($pendingAlerts)): ?>
        <div role="region" aria-label="Pólizas que requieren atención" style="background: rgba(245, 158, 11, 0.11); border: 1.5px solid rgba(217, 119, 6, 0.45); border-left: 5px solid #d97706; border-radius: var(--radius-lg); padding: 0.9rem 1.15rem; margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: flex-start; gap: 0.65rem; flex: 1 1 300px;">
                <i class="fa-solid fa-triangle-exclamation" style="color: #d97706; font-size: 1.15rem; margin-top: 0.15rem;"></i>
                <div style="font-size: 0.86rem; line-height: 1.45;">
                    <strong style="color: var(--text);">Atención requerida en seguros EBY:</strong>
                    <?php if (!empty($attentionPolicies)): ?>
                        tenés <strong><?= count($attentionPolicies) ?></strong> póliza(s) próxima(s) a vencer o adeudando renovación. Usá el botón <strong>Renovar</strong> en la tarjeta correspondiente para extender la vigencia y volver a estado <em>Vigente</em>.
                    <?php else: ?>
                        tenés <strong><?= count($pendingAlerts) ?></strong> alarma(s) pendiente(s) en la Bandeja de Alertas.
                    <?php endif; ?>
                </div>
            </div>
            <div style="display: flex; gap: 0.45rem; flex-wrap: wrap;">
                <a href="<?= escape(BASE_PATH) ?>/seguros?estado=Vencida" class="btn btn-secondary" style="margin: 0; font-size: 0.8rem; padding: 0.38rem 0.75rem;">Ver vencidas</a>
                <a href="<?= escape(BASE_PATH) ?>/seguros?estado=Proxima+a+Vencer" class="btn btn-secondary" style="margin: 0; font-size: 0.8rem; padding: 0.38rem 0.75rem;">Ver próximas a vencer</a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Tarjetas estilo Seguro de Auto: 3 Coberturas Obligatorias EBY con Acciones arriba y Línea Mensual -->
    <section aria-label="Resumen de coberturas obligatorias EBY" class="ins-cov-grid">
        <?php foreach ($coverages as $cov):
            $covPolicy = $byCoverage[$cov] ?? null;
            $covPayload = $covPolicy ? ($allPayloads[(int)$covPolicy['id_poliza']] ?? null) : null;
            $covPayloadJson = $covPayload ? escape(json_encode($covPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) : '';
            $covSchedule = $covPolicy ? $computeSchedule($covPolicy) : null;
            $covStatus = $covPolicy ? (string)$covPolicy['estado_poliza'] : 'Sin póliza';
            $borderColor = $covStatus === 'Vigente' ? '#16a34a' : ($covStatus === 'Proxima a Vencer' ? '#f59e0b' : '#dc2626');
            $barColor = $covSchedule
                ? ($covSchedule['tone'] === 'danger' ? '#dc2626' : ($covSchedule['tone'] === 'warning' ? '#f59e0b' : '#16a34a'))
                : '#dc2626';
        ?>
        <article class="ins-cov-card sgiel-settings-card" style="border-top: 4px solid <?= $borderColor ?>;">
            <div class="ins-cov-card__body">
                <div class="ins-cov-card__head">
                    <div class="ins-cov-card__title">
                        <?= escape($coverageLabel($cov)) ?>
                        <span class="sgiel-tooltip-wrapper">
                            <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre <?= escape($coverageLabel($cov)) ?>"></i>
                            <span class="sgiel-tooltip-content"><?= escape($coverageHelp[$cov] ?? 'Cobertura institucional obligatoria.') ?></span>
                        </span>
                    </div>
                    <div>
                        <?php if ($covStatus === 'Vigente'): ?>
                            <span class="badge badge-success" style="font-size: 0.74rem;"><i class="fa-solid fa-shield-check"></i> Vigente</span>
                        <?php elseif ($covStatus === 'Proxima a Vencer'): ?>
                            <span class="badge badge-warning" style="font-size: 0.74rem;"><i class="fa-solid fa-triangle-exclamation"></i> Próxima a Vencer</span>
                        <?php elseif ($covStatus === 'Vencida'): ?>
                            <span class="badge badge-danger" style="font-size: 0.74rem;"><i class="fa-solid fa-circle-xmark"></i> Vencida</span>
                        <?php else: ?>
                            <span class="badge badge-danger" style="font-size: 0.74rem;"><i class="fa-solid fa-circle-exclamation"></i> Sin cobertura</span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($covPolicy && $covSchedule): ?>
                    <div style="font-size: 0.85rem; color: var(--text);">
                        <strong><?= escape($covPolicy['numero_poliza']) ?></strong> · <?= escape($covPolicy['compania_aseguradora']) ?>
                        <div style="color: var(--text-muted); font-size: 0.8rem; margin-top: 0.2rem;">
                            Vigencia: <strong style="color: var(--text);"><?= escape($fmtDate($covPolicy['fecha_vigencia_desde'])) ?></strong> al <strong style="color: var(--text);"><?= escape($fmtDate($covPolicy['fecha_vencimiento'])) ?></strong>
                        </div>
                    </div>

                    <div class="ins-headline-box ins-due--<?= escape($covSchedule['tone']) ?>">
                        <?= escape($covSchedule['headline']) ?>
                    </div>

                    <div>
                        <div class="ins-progress-meta">
                            <span>Inicio <?= escape($fmtDate($covPolicy['fecha_vigencia_desde'])) ?></span>
                            <span class="ins-progress-pct"><?= (int)$covSchedule['progress_pct'] ?>%</span>
                            <span>Vence <?= escape($fmtDate($covPolicy['fecha_vencimiento'])) ?></span>
                        </div>
                        <div class="ins-progress-track" role="progressbar" aria-valuenow="<?= (int)$covSchedule['progress_pct'] ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="ins-progress-fill" style="width: <?= (int)$covSchedule['progress_pct'] ?>%; background: <?= $barColor ?>;"></div>
                        </div>
                    </div>

                    <details style="font-size: 0.78rem;">
                        <summary style="cursor: pointer; font-weight: 700; color: var(--text-muted); margin-bottom: 0.35rem;">Calendario mensual de cobertura</summary>
                        <div class="ins-month-strip" aria-label="Calendario mensual de cobertura">
                            <?php foreach ($covSchedule['months'] as $mc): ?>
                                <span class="ins-month-chip ins-month-chip--<?= escape($mc['state']) ?>" title="<?= escape($mc['title']) ?>">
                                    <?php if ($mc['state'] === 'covered'): ?>✓<?php elseif ($mc['state'] === 'current'): ?>●<?php elseif ($mc['state'] === 'due' || $mc['state'] === 'renewal'): ?>🔔<?php elseif ($mc['state'] === 'overdue'): ?>⚠<?php endif; ?>
                                    <?= escape($mc['label']) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php else: ?>
                    <div style="font-size: 0.84rem; color: var(--text-muted); background: var(--surface-alt); border-radius: 8px; padding: 0.75rem; border: 1px dashed var(--border);">
                        <em>Todavía no hay póliza cargada para esta cobertura obligatoria. Hacé clic en <strong>Cargar póliza</strong> para registrarla.</em>
                    </div>
                <?php endif; ?>
            </div>

            <div class="ins-cov-card__actions">
                <?php if ($covPolicy && $covPayload): ?>
                    <a href="<?= escape($covPayload['renew_url']) ?>" class="btn btn-accent btn-card-renew" data-policy-action="renovar" data-policy-history="<?= $covPayloadJson ?>" style="margin: 0; background: #4A235A; color: #ffffff; padding: 0.34rem 0.72rem; border-radius: 7px; font-size: 0.78rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.3rem;">
                        <i class="fa-solid fa-arrows-rotate"></i> Renovar
                    </a>
                    <a href="<?= escape($covPayload['update_url']) ?>" class="btn btn-secondary btn-card-edit" data-policy-action="actualizar" data-policy-history="<?= $covPayloadJson ?>" style="margin: 0; padding: 0.34rem 0.68rem; border-radius: 7px; font-size: 0.78rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.28rem;">
                        <i class="fa-solid fa-pen-to-square"></i> Editar
                    </a>
                    <button type="button" class="btn btn-secondary btn-card-versions" data-policy-history="<?= $covPayloadJson ?>" style="margin: 0; margin-left: auto; padding: 0.34rem 0.68rem; border-radius: 7px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.28rem;" title="Ver historial de renovaciones y cambios de esta póliza">
                        <i class="fa-solid fa-clock-rotate-left"></i> <?= count($covPayload['versions']) ?>
                    </button>
                <?php else: ?>
                    <button type="button" class="btn btn-accent btn-quick-create-cov" data-coverage="<?= escape($cov) ?>" style="margin: 0; background: #4A235A; color: #ffffff; padding: 0.36rem 0.75rem; border-radius: 7px; font-size: 0.8rem; font-weight: 700; border: none; cursor: pointer;">
                        <i class="fa-solid fa-plus"></i> Cargar póliza
                    </button>
                <?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </section>

    <!-- Leyenda compacta del calendario mensual + Ayuda de Historial -->
    <div class="ins-ref-bar">
        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center;">
            <strong>Referencias:</strong>
            <span class="ins-month-chip ins-month-chip--covered">✓ Mes cubierto</span>
            <span class="ins-month-chip ins-month-chip--current">● Mes actual</span>
            <span class="ins-month-chip ins-month-chip--renewal">🔔 Mes de renovación</span>
            <span class="ins-month-chip ins-month-chip--overdue">⚠ Adeuda renovación</span>
        </div>
        <div style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 600;">
            <i class="fa-solid fa-clock-rotate-left" style="color: var(--primary);"></i>
            <span>¿Qué es el Historial?</span>
            <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre el historial de pólizas"></i>
                <span class="sgiel-tooltip-content">Registro inmutable de cada renovación o modificación guardada sobre una póliza (qué cambió, quién lo hizo y cuándo).</span>
            </span>
        </div>
    </div>

    <!-- Buscador Rápido con Lista Desplegable de N° de Póliza / Compañía -->
    <div class="sgiel-settings-card" style="background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); border-top: 5px solid #1E4D2B; box-shadow: var(--shadow); padding: 1.15rem 1.4rem; margin-bottom: 1.4rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.9rem;">
            <div>
                <h2 style="color: #1E4D2B; font-size: 1.1rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-magnifying-glass"></i> Buscador y Acceso Rápido de Pólizas
                </h2>
                <p style="margin: 0.2rem 0 0; font-size: 0.82rem; color: var(--text-muted);">Elegí directamente una póliza de la lista rápida o filtrá por número, compañía, cobertura o estado.</p>
            </div>
            <?php if (!empty($allPolicies)): ?>
                <div style="min-width: 260px; flex: 0 1 360px;">
                    <label for="insurance-quick-jump" style="display: block; font-size: 0.82rem; font-weight: 700; color: var(--text); margin-bottom: 0.25rem;">Selección rápida (N° de Póliza — Compañía)</label>
                    <select id="insurance-quick-jump" class="form-control" style="margin: 0; font-size: 0.86rem; padding: 0.45rem 0.7rem;">
                        <option value="">Elegir una póliza para filtrar al instante...</option>
                        <?php foreach ($allPolicies as $ap): ?>
                            <option value="<?= escape((string)$ap['numero_poliza']) ?>" <?= $filters['q'] === (string)$ap['numero_poliza'] ? 'selected' : '' ?>>
                                <?= escape((string)$ap['numero_poliza'] . ' — ' . (string)$ap['compania_aseguradora'] . ' (' . $coverageLabel((string)$ap['tipo_cobertura']) . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
        </div>

        <form id="insurance-filter-form" method="get" action="<?= escape(BASE_PATH) ?>/seguros" autocomplete="off">
            <datalist id="insurance-quick-list">
                <?php foreach ($allPolicies as $ap): ?>
                    <option value="<?= escape((string)$ap['numero_poliza']) ?>"><?= escape((string)$ap['compania_aseguradora'] . ' · ' . $coverageLabel((string)$ap['tipo_cobertura'])) ?></option>
                <?php endforeach; ?>
                <?php foreach (array_keys($uniqueCompanies) as $ciaName): ?>
                    <option value="<?= escape($ciaName) ?>">Compañía aseguradora</option>
                <?php endforeach; ?>
            </datalist>

            <div class="sgiel-settings-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.85rem; margin-bottom: 0.9rem;">
                <label style="margin: 0; font-size: 0.85rem; font-weight: 700; color: var(--text);">
                    <span style="display: inline-flex; align-items: center;">
                        N° de Póliza o Compañía
                        <span class="sgiel-tooltip-wrapper">
                            <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre búsqueda de póliza o compañía"></i>
                            <span class="sgiel-tooltip-content">Desplegá la lista o escribí parte del número (ej. <strong>EBY-2026</strong>) o aseguradora (ej. <strong>Nación</strong>, <strong>Sancor</strong>).</span>
                        </span>
                    </span>
                    <input id="insurance-q-input" type="text" name="q" list="insurance-quick-list" maxlength="100" value="<?= escape($filters['q']) ?>" placeholder="Elegí o escribí N° de póliza o compañía..." style="margin-top: 0.3rem;">
                </label>

                <label style="margin: 0; font-size: 0.85rem; font-weight: 700; color: var(--text);">
                    <span style="display: inline-flex; align-items: center;">
                        Tipo de Cobertura
                        <span class="sgiel-tooltip-wrapper">
                            <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre tipo de cobertura"></i>
                            <span class="sgiel-tooltip-content">Filtrá por una de las 3 coberturas obligatorias del Convenio EBY: Edificio EBY, Responsabilidad Civil o Accidentes Personales.</span>
                        </span>
                    </span>
                    <select name="cobertura" class="form-control" style="margin-top: 0.3rem;">
                        <option value="">Todas las coberturas</option>
                        <?php foreach ($coverages as $cov): ?>
                            <option value="<?= escape($cov) ?>" <?= $filters['cobertura'] === $cov ? 'selected' : '' ?>><?= escape($coverageLabel($cov)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label style="margin: 0; font-size: 0.85rem; font-weight: 700; color: var(--text);">
                    <span style="display: inline-flex; align-items: center;">
                        Estado de Vigencia
                        <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                            <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre estado de vigencia"></i>
                            <span class="sgiel-tooltip-content"><strong>Vigente:</strong> al día. <strong>Próxima a Vencer:</strong> dentro de los <?= $alertDays ?> días de alerta. <strong>Vencida:</strong> adeuda renovación urgente.</span>
                        </span>
                    </span>
                    <select name="estado" class="form-control" style="margin-top: 0.3rem;">
                        <option value="">Todos los estados</option>
                        <option value="Vigente" <?= $filters['estado'] === 'Vigente' ? 'selected' : '' ?>>Vigente</option>
                        <option value="Proxima a Vencer" <?= $filters['estado'] === 'Proxima a Vencer' ? 'selected' : '' ?>>Próxima a Vencer</option>
                        <option value="Vencida" <?= $filters['estado'] === 'Vencida' ? 'selected' : '' ?>>Vencida</option>
                    </select>
                </label>
            </div>

            <div style="display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
                <button type="submit" class="btn btn-primary" style="margin: 0; background-color: #1E4D2B; color: #ffffff;"><i class="fa-solid fa-magnifying-glass mr-1"></i> Buscar</button>
                <a href="<?= escape(BASE_PATH) ?>/seguros" class="btn btn-secondary" style="margin: 0;">Limpiar filtros</a>
                <span class="badge" style="margin-left: auto; font-size: 0.85rem; color: var(--text); background: var(--surface-alt); border: 1px solid var(--border); padding: 0.38rem 0.75rem; font-weight: 700;">
                    Mostrando <?= count($policies) ?> de <?= count($allPolicies) ?> póliza(s)
                </span>
            </div>
        </form>
    </div>

    <section aria-labelledby="insurance-catalogue" class="ins-cov-card" style="margin-bottom: 1.25rem;">
        <div id="insurance-catalogue"><h2>Catálogo orientativo</h2></div>
        <p>Coberturas para consultar con una aseguradora o productor habilitado; no son pólizas registradas ni opciones de contratación en este sistema.</p>
        <ul>
            <li>Responsabilidad civil por la actividad educativa e institucional.</li>
            <li>Accidentes personales de niños, personal y voluntarios.</li>
            <li>Edificio: incendio y responsabilidad locativa.</li>
            <li>Bienes y equipamiento: robo.</li>
            <li>Salidas y traslados: consultar extensión territorial y actividades; no son automáticas.</li>
        </ul>
        <p>Si existe personal en relación de dependencia, revisar el régimen laboral aplicable con asesoramiento profesional.</p>
        <p>Para establecimientos comprendidos, la <a href="https://digesto.hcdposadas.gob.ar/uploads/textos_definitivos_consolidacion/III%20-%20N%C2%BA%20229.pdf">Ordenanza III - N° 229, artículo 19</a> exige cobertura integral de menores y personal, incluso fuera del establecimiento. Consultá si corresponde a la institución.</p>
        <p>Esta guía no acredita contratación, vigencia ni cobertura de un siniestro. Revisá condiciones, exclusiones, sumas, personas y actividades cubiertas con la aseguradora o productor habilitado.</p>
    </section>

    <!-- Listado Completo de Pólizas Registradas -->
    <div style="background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); border-top: 5px solid #1E4D2B; box-shadow: var(--shadow); padding: 1.35rem 1.6rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem;">
            <div>
                <h2 style="color: #1E4D2B; font-size: 1.18rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-table-list"></i> Detalle de Pólizas Registradas</h2>
                <p style="margin: 0.2rem 0 0; font-size: 0.82rem; color: var(--text-muted);">Cada fila muestra la vigencia, el mes de próxima renovación y el acceso directo a <strong>Renovar</strong>, <strong>Actualizar</strong> o consultar su <strong>Historial de cambios</strong>.</p>
            </div>
        </div>
        <?php if (empty($policies)): ?>
            <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 10px; padding: 1.25rem; color: var(--text-muted); font-size: 0.95rem;">
                <em><?= empty($allPolicies) ? 'No hay pólizas de seguro registradas en el sistema.' : 'No se encontraron pólizas con los filtros aplicados.' ?></em>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="insurance-table" style="width: 100%; border-collapse: collapse; margin: 0; border-radius: var(--radius-lg); overflow: hidden;">
                    <thead>
                        <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
                            <th style="text-align: left; font-size: 0.84rem; font-weight: 700; color: #ffffff;">Póliza y Compañía</th>
                            <th style="text-align: left; font-size: 0.84rem; font-weight: 700; color: #ffffff;">Cobertura</th>
                            <th style="text-align: left; font-size: 0.84rem; font-weight: 700; color: #ffffff;">Vigencia</th>
                            <th style="text-align: left; font-size: 0.84rem; font-weight: 700; color: #ffffff;">Estado y Próxima Renovación</th>
                            <th style="text-align: left; font-size: 0.84rem; font-weight: 700; color: #ffffff;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($policies as $p):
                            $pid = (int)$p['id_poliza'];
                            $policyHistoryPayload = $allPayloads[$pid] ?? $buildPolicyPayload($p);
                            $timeline = $policyHistoryPayload['versions'];
                            $payloadJson = escape(json_encode($policyHistoryPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                            $rowSchedule = $computeSchedule($p);
                        ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 800; color: var(--text); font-size: 0.9rem;"><?= escape($p['numero_poliza']) ?></div>
                                    <div style="font-size: 0.82rem; color: var(--text-muted); margin-top: 0.15rem; font-weight: 600;"><?= escape($p['compania_aseguradora']) ?></div>
                                </td>
                                <td style="font-weight: 600; color: var(--text); font-size: 0.86rem;"><?= escape($coverageLabel((string)$p['tipo_cobertura'])) ?></td>
                                <td class="ins-date-cell">
                                    <div data-iso="<?= escape($p['fecha_vigencia_desde']) ?>" title="Desde <?= escape($p['fecha_vigencia_desde']) ?>">
                                        <span style="font-weight: 600; color: var(--text-muted);">Desde:</span> <?= escape($fmtDate((string)$p['fecha_vigencia_desde'])) ?>
                                    </div>
                                    <div data-iso="<?= escape($p['fecha_vencimiento']) ?>" title="Vence <?= escape($p['fecha_vencimiento']) ?>">
                                        <span style="font-weight: 600; color: var(--text-muted);">Vence:</span> <strong><?= escape($fmtDate((string)$p['fecha_vencimiento'])) ?></strong>
                                    </div>
                                </td>
                                <td>
                                    <div style="margin-bottom: 0.3rem;">
                                        <?php if ($p['estado_poliza'] === 'Vigente'): ?>
                                            <span class="badge badge-success" style="display: inline-flex; align-items: center; gap: 0.25rem; font-weight: 700; font-size: 0.78rem; padding: 0.2rem 0.6rem; border-radius: 999px;"><i class="fa-solid fa-shield-check"></i> Vigente</span>
                                        <?php elseif ($p['estado_poliza'] === 'Proxima a Vencer'): ?>
                                            <span class="badge badge-warning" style="display: inline-flex; align-items: center; gap: 0.25rem; font-weight: 700; font-size: 0.78rem; padding: 0.2rem 0.6rem; border-radius: 999px;"><i class="fa-solid fa-triangle-exclamation"></i> Próxima a Vencer</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger" style="display: inline-flex; align-items: center; gap: 0.25rem; font-weight: 700; font-size: 0.78rem; padding: 0.2rem 0.6rem; border-radius: 999px;"><i class="fa-solid fa-circle-xmark"></i> Vencida</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ins-due--<?= escape($rowSchedule['tone']) ?>" style="font-size: 0.79rem; font-weight: 700;">
                                        <?= escape($rowSchedule['short_due']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="ins-row-actions">
                                        <a class="btn btn-secondary" href="<?= escape(BASE_PATH . '/seguros/adjuntos?id=' . $pid) ?>">Adjuntos</a>
                                         <a class="btn btn-secondary" href="<?= escape(BASE_PATH . '/seguros/incidencias?id=' . $pid) ?>">Incidencias</a>
                                        <a href="<?= escape(BASE_PATH . '/seguros/editar?id=' . $pid . '&accion=renovar') ?>" class="btn btn-accent btn-policy-renew" data-policy-action="renovar" data-policy-history="<?= $payloadJson ?>" style="background: #4A235A; color: #ffffff; text-decoration: none; border: none;"><i class="fa-solid fa-arrows-rotate text-amber-300"></i> Renovar</a>
                                        <a href="<?= escape(BASE_PATH . '/seguros/editar?id=' . $pid . '&accion=actualizar') ?>" class="btn btn-secondary btn-policy-edit" data-policy-action="actualizar" data-policy-history="<?= $payloadJson ?>" style="text-decoration: none;"><i class="fa-solid fa-pen-to-square"></i> Actualizar</a>
                                        <button type="button" class="btn btn-primary btn-policy-versions" data-policy-history="<?= $payloadJson ?>" style="background: #1E4D2B; color: #ffffff; border: none;" title="Ver qué cambios y renovaciones tuvo esta póliza"><i class="fa-solid fa-clock-rotate-left"></i> Cambios (<?= count($timeline) ?>)</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Plantilla del Modal de Alta de Póliza -->
    <template id="insurance-create-tpl">
        <form id="modal-insurance-create-form" method="post" action="<?= escape(BASE_PATH) ?>/seguros/guardar" style="display: flex; flex-direction: column; gap: 1rem;">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <p style="margin: 0; font-size: 0.86rem; color: var(--text-muted); line-height: 1.45;">
                Completá los datos del frente de póliza emitido por la compañía aseguradora.
            </p>
            <div class="sgiel-settings-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.9rem;">
                <label style="margin: 0; font-size: 0.88rem; font-weight: 700; color: var(--text);">
                    <span style="display: inline-flex; align-items: center;">
                        Número de Póliza
                        <span class="sgiel-tooltip-wrapper">
                            <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i>
                            <span class="sgiel-tooltip-content">Código único del contrato en la aseguradora (ej. <strong>EBY-2026-F104</strong>). Luego no podrá modificarse.</span>
                        </span>
                    </span>
                    <input type="text" name="numero_poliza" required maxlength="60" placeholder="Ej: POL-2026-EBY-01" style="margin-top: 0.3rem;">
                </label>

                <label style="margin: 0; font-size: 0.88rem; font-weight: 700; color: var(--text);">
                    <span style="display: inline-flex; align-items: center;">
                        Compañía Aseguradora
                        <span class="sgiel-tooltip-wrapper">
                            <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i>
                            <span class="sgiel-tooltip-content">Nombre completo de la aseguradora (ej. <strong>Nación Seguros S.A.</strong>, <strong>Sancor Seguros</strong>).</span>
                        </span>
                    </span>
                    <input type="text" name="compania_aseguradora" required maxlength="100" placeholder="Ej: Nación Seguros S.A." style="margin-top: 0.3rem;">
                </label>

                <label style="margin: 0; font-size: 0.88rem; font-weight: 700; color: var(--text);">
                    <span style="display: inline-flex; align-items: center;">
                        Tipo de Cobertura
                        <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                            <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i>
                            <span class="sgiel-tooltip-content">Elegí cuál de las 3 coberturas del Convenio EBY cubre este contrato.</span>
                        </span>
                    </span>
                    <select name="tipo_cobertura" class="form-control" required style="margin-top: 0.3rem;">
                        <?php foreach ($coverages as $cov): ?>
                            <option value="<?= escape($cov) ?>"><?= escape($coverageLabel($cov)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label style="margin: 0; font-size: 0.88rem; font-weight: 700; color: var(--text);">
                    <span style="display: inline-flex; align-items: center;">
                        Vigencia Desde
                        <span class="sgiel-tooltip-wrapper">
                            <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i>
                            <span class="sgiel-tooltip-content">Fecha de inicio de cobertura indicada en el certificado.</span>
                        </span>
                    </span>
                    <input type="date" name="fecha_vigencia_desde" value="<?= date('Y-m-d') ?>" required style="margin-top: 0.3rem;">
                </label>

                <label style="margin: 0; font-size: 0.88rem; font-weight: 700; color: var(--text);">
                    <span style="display: inline-flex; align-items: center;">
                        Fecha Vencimiento
                        <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                            <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i>
                            <span class="sgiel-tooltip-content">Fecha límite de vigencia. El sistema generará alertas preventivas <?= $alertDays ?> días antes de este vencimiento.</span>
                        </span>
                    </span>
                    <input type="date" name="fecha_vencimiento" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required style="margin-top: 0.3rem;">
                </label>
            </div>
        </form>
    </template>

    <noscript>
        <div style="margin-top: 1.5rem; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 1.25rem;">
            <h3>Registrar Nueva Póliza Oficial (sin JavaScript)</h3>
            <form method="post" action="<?= escape(BASE_PATH) ?>/seguros/guardar">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <label>Número de Póliza <input type="text" name="numero_poliza" required maxlength="60"></label>
                <label>Compañía Aseguradora <input type="text" name="compania_aseguradora" required maxlength="100"></label>
                <label>Tipo de Cobertura <select name="tipo_cobertura" required><?php foreach ($coverages as $cov): ?><option value="<?= escape($cov) ?>"><?= escape($coverageLabel($cov)) ?></option><?php endforeach; ?></select></label>
                <label>Vigencia Desde <input type="date" name="fecha_vigencia_desde" value="<?= date('Y-m-d') ?>" required></label>
                <label>Fecha Vencimiento <input type="date" name="fecha_vencimiento" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required></label>
                <button type="submit" class="btn btn-accent">Registrar Póliza Oficial</button>
            </form>
        </div>
    </noscript>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var basePath = <?= json_encode(BASE_PATH, JSON_UNESCAPED_SLASHES) ?>;
    var csrfVal = <?= json_encode(csrfToken(), JSON_UNESCAPED_SLASHES) ?>;
    var coverages = <?= json_encode(array_values($coverages), JSON_UNESCAPED_UNICODE) ?>;
    var allPoliciesData = <?= json_encode(array_values($allPayloads), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    var esc = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    };
    function covLabel(c) {
        return c === 'Edilicio EBY' ? 'Edificio EBY' : c;
    }

    // Selector rápido de póliza en buscador
    var quickJump = document.getElementById('insurance-quick-jump');
    var qInput = document.getElementById('insurance-q-input');
    var filterForm = document.getElementById('insurance-filter-form');
    if (quickJump && qInput && filterForm) {
        quickJump.addEventListener('change', function() {
            qInput.value = quickJump.value;
            filterForm.submit();
        });
    }

    function openCreateModal(presetCoverage) {
        var createTpl = document.getElementById('insurance-create-tpl');
        if (!window.SGIELModal || !createTpl) return;
        window.SGIELModal.open({
            title: 'Registrar Nueva Póliza Oficial',
            subtitle: 'Alta de cobertura institucional · Convenio EBY',
            badge: 'Nueva Póliza',
            size: 'lg',
            bodyHtml: createTpl.innerHTML,
            footerHtml: '<button type="submit" form="modal-insurance-create-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-shield-halved"></i> Registrar Póliza Oficial</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
        });
        if (presetCoverage) {
            var sel = document.querySelector('#modal-insurance-create-form select[name="tipo_cobertura"]');
            if (sel) sel.value = presetCoverage;
        }
    }

    var createBtn = document.getElementById('btn-open-insurance-create');
    if (createBtn) {
        createBtn.addEventListener('click', function() { openCreateModal(''); });
    }
    document.querySelectorAll('.btn-quick-create-cov').forEach(function(btn) {
        btn.addEventListener('click', function() {
            openCreateModal(btn.getAttribute('data-coverage') || '');
        });
    });

    function openEditOrRenewModal(p, action) {
        if (!window.SGIELModal || !p || !p.revision) return false;
        var isRenew = action === 'renovar';
        var covOptions = coverages.map(function(c) {
            return '<option value="' + esc(c) + '"' + (p.cobertura === c ? ' selected' : '') + '>' + esc(covLabel(c)) + '</option>';
        }).join('');
        var hintBox = isRenew
            ? '<div style="background:var(--surface-alt);border:1px solid var(--border);border-left:4px solid var(--primary);border-radius:10px;padding:0.8rem 1rem;margin-bottom:0.9rem;font-size:0.86rem;">Ingresá las nuevas fechas de la póliza renovada: la fecha de vencimiento debe ser posterior a <strong>' + esc(p.vencimiento_ar || p.vencimiento) + '</strong>. Al guardar, el estado pasará a <strong>Vigente</strong>.</div>'
            : '<div style="background:var(--surface-alt);border:1px solid var(--border);border-left:4px solid var(--accent);border-radius:10px;padding:0.8rem 1rem;margin-bottom:0.9rem;font-size:0.86rem;">Corregí aseguradora, tipo de cobertura o fechas del contrato. El número de póliza es inmutable y se guardará una versión histórica previa.</div>';

        var bodyHtml =
            hintBox +
            '<form id="modal-insurance-change-form" method="post" action="' + esc(basePath) + '/seguros/editar">' +
                '<input type="hidden" name="csrf" value="' + esc(csrfVal) + '">' +
                '<input type="hidden" name="id" value="' + esc(p.id) + '">' +
                '<input type="hidden" name="accion" value="' + esc(action) + '">' +
                '<input type="hidden" name="revision" value="' + esc(p.revision) + '">' +
                '<div class="sgiel-settings-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:0.85rem;">' +
                    '<label style="margin:0;font-weight:700;font-size:0.88rem;">' +
                        '<span style="display:inline-flex;align-items:center;">Número de Póliza <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">Identificador único del contrato; no puede cambiarse en actualizaciones ni renovaciones.</span></span></span>' +
                        '<input type="text" name="numero_poliza" value="' + esc(p.numero) + '" readonly style="margin-top:0.3rem;background:var(--surface-alt);color:var(--text-muted);cursor:not-allowed;">' +
                    '</label>' +
                    '<label style="margin:0;font-weight:700;font-size:0.88rem;">' +
                        '<span style="display:inline-flex;align-items:center;">Compañía Aseguradora <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">Razón social de la compañía emisora de la póliza.</span></span></span>' +
                        '<input type="text" name="compania_aseguradora" maxlength="100" value="' + esc(p.compania) + '" required style="margin-top:0.3rem;">' +
                    '</label>' +
                    '<label style="margin:0;font-weight:700;font-size:0.88rem;">' +
                        '<span style="display:inline-flex;align-items:center;">Tipo de Cobertura <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">Cobertura institucional EBY correspondiente al contrato.</span></span></span>' +
                        '<select name="tipo_cobertura" class="form-control" required style="margin-top:0.3rem;">' + covOptions + '</select>' +
                    '</label>' +
                    '<label style="margin:0;font-weight:700;font-size:0.88rem;">' +
                        '<span style="display:inline-flex;align-items:center;">Vigencia Desde <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">Fecha de inicio del período de cobertura.</span></span></span>' +
                        '<input type="date" name="fecha_vigencia_desde" value="' + esc(p.desde) + '" required style="margin-top:0.3rem;">' +
                    '</label>' +
                    '<label style="margin:0;font-weight:700;font-size:0.88rem;">' +
                        '<span style="display:inline-flex;align-items:center;">Fecha Vencimiento <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">' + (isRenew ? 'Debe ser posterior al vencimiento actual (' + esc(p.vencimiento_ar || p.vencimiento) + ').' : 'Fecha de finalización del contrato vigente.') + '</span></span></span>' +
                        '<input type="date" name="fecha_vencimiento" value="' + esc(p.vencimiento) + '" required style="margin-top:0.3rem;">' +
                    '</label>' +
                '</div>' +
            '</form>';

        window.SGIELModal.open({
            title: (isRenew ? 'Renovar Póliza — ' : 'Actualizar Póliza — ') + p.numero,
            subtitle: 'Se guardará automáticamente una copia histórica antes de aplicar el cambio',
            badge: isRenew ? 'Renovación' : 'Actualización',
            size: 'lg',
            bodyHtml: bodyHtml,
            footerHtml: '<button type="submit" form="modal-insurance-change-form" class="btn ' + (isRenew ? 'btn-accent' : 'btn-primary') + '" style="margin:0;background:' + (isRenew ? '#4A235A' : '#1E4D2B') + ';color:#fff;"><i class="fa-solid ' + (isRenew ? 'fa-arrows-rotate' : 'fa-floppy-disk') + '"></i> ' + (isRenew ? 'Confirmar Renovación' : 'Guardar Actualización') + '</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
        });
        return true;
    }

    function renderVersionTimelineHtml(versions) {
        var fields = [
            ['compania_aseguradora', 'Compañía'],
            ['tipo_cobertura', 'Cobertura'],
            ['fecha_vigencia_desde', 'Desde'],
            ['fecha_vencimiento', 'Vencimiento'],
            ['estado_poliza', 'Estado']
        ];
        if (!versions || !versions.length) {
            return '<div style="padding: 0.9rem; border-radius: 10px; background: var(--surface-alt); border: 1px solid var(--border); color: var(--text-muted); font-size: 0.9rem;">Esta póliza todavía conserva su carga inicial y no tiene renovaciones ni ediciones registradas.</div>';
        }
        return versions.map(function(v) {
            var rows = fields.map(function(f) {
                var k = f[0], lbl = f[1];
                var a = (v.antes && v.antes[k]) ? v.antes[k] : '';
                var b = (v.despues && v.despues[k]) ? v.despues[k] : '';
                var changed = a !== b;
                return '<tr' + (changed ? ' style="background: rgba(30,77,43,0.06);"' : '') + '><th style="text-align: left; padding: 0.35rem 0.5rem; font-size: 0.8rem;">' + esc(lbl) + '</th>' +
                    '<td style="padding: 0.35rem 0.5rem; font-size: 0.8rem;">' + esc(a) + '</td>' +
                    '<td style="padding: 0.35rem 0.5rem; font-size: 0.8rem; font-weight: ' + (changed ? '800' : '500') + ';">' + esc(b) + '</td></tr>';
            }).join('');
            return '<section style="border: 1px solid var(--border); background: var(--surface-alt); border-radius: 10px; padding: 0.85rem; margin-bottom: 0.85rem;">' +
                '<div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.5rem;">' +
                    '<strong>Versión ' + esc(v.version) + ' &mdash; ' + esc(v.operacion) + '</strong>' +
                    '<span style="font-size: 0.78rem; color: var(--text-muted);">' + esc(v.capturado_en) + ' · Usuario: ' + esc(v.usuario) + ' (' + esc(v.origen) + ')</span>' +
                '</div>' +
                '<div style="overflow-x: auto;"><table style="width: 100%; border-collapse: collapse;">' +
                    '<thead><tr><th style="text-align:left; padding: 0.3rem 0.5rem; font-size:0.75rem;">Campo</th><th style="text-align:left; padding: 0.3rem 0.5rem; font-size:0.75rem;">Antes</th><th style="text-align:left; padding: 0.3rem 0.5rem; font-size:0.75rem;">Después</th></tr></thead>' +
                    '<tbody>' + rows + '</tbody></table></div></section>';
        }).join('');
    }

    function openPolicyHistoryModal(p) {
        if (!window.SGIELModal || !p) return;
        var versions = Array.isArray(p.versions) ? p.versions : [];
        var bodyHtml = '' +
            '<p style="margin: 0 0 0.85rem; font-size: 0.85rem; color: var(--text-muted);">Registro inmutable de todas las <strong>renovaciones y actualizaciones</strong> realizadas sobre esta póliza.</p>' +
            '<div class="audit-modal-summary">' +
                '<div><div class="audit-modal-kv__label">Nº de Póliza</div><div class="audit-modal-kv__value">' + esc(p.numero) + '</div></div>' +
                '<div><div class="audit-modal-kv__label">Aseguradora Actual</div><div class="audit-modal-kv__value">' + esc(p.compania) + '</div></div>' +
                '<div><div class="audit-modal-kv__label">Vigencia Actual</div><div class="audit-modal-kv__value">' + esc(p.desde_ar || p.desde) + ' al ' + esc(p.vencimiento_ar || p.vencimiento) + '</div></div>' +
                '<div><div class="audit-modal-kv__label">Estado</div><div class="audit-modal-kv__value">' + esc(p.estado) + '</div></div>' +
            '</div>' +
            '<div class="audit-modal-section-title"><i class="fa-solid fa-clock-rotate-left mr-1"></i> Cambios y Renovaciones Guardadas</div>' +
            renderVersionTimelineHtml(versions);

        var footerHtml = '' +
            '<button type="button" id="modal-hist-renew" class="btn btn-accent" style="margin:0;background-color: #4A235A; color: #fff;"><i class="fa-solid fa-arrows-rotate mr-1"></i> Renovar Póliza</button>' +
            '<button type="button" id="modal-hist-edit" class="btn btn-secondary" style="margin:0;">Actualizar Datos</button>' +
            '<button type="button" class="btn btn-secondary" data-sgiel-modal-close data-modal-close style="margin:0;">Cerrar</button>';

        window.SGIELModal.open({
            title: 'Historial de Cambios — Póliza ' + p.numero,
            subtitle: 'Control de Cobertura Institucional (Convenio EBY)',
            badge: p.estado,
            size: 'lg',
            bodyHtml: bodyHtml,
            footerHtml: footerHtml
        });

        var histRenew = document.getElementById('modal-hist-renew');
        if (histRenew) histRenew.addEventListener('click', function() { openEditOrRenewModal(p, 'renovar'); });
        var histEdit = document.getElementById('modal-hist-edit');
        if (histEdit) histEdit.addEventListener('click', function() { openEditOrRenewModal(p, 'actualizar'); });
    }

    // Botón superior "Historial de cambios": permite elegir rápidamente cualquier póliza
    var globalHistBtn = document.getElementById('btn-open-insurance-global-history');
    if (globalHistBtn) {
        globalHistBtn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            if (!allPoliciesData.length) {
                window.SGIELModal.open({
                    title: 'Historial de Cambios de Pólizas',
                    subtitle: 'Registro de renovaciones y modificaciones',
                    bodyHtml: '<p style="margin:0;color:var(--text-muted);">Todavía no hay pólizas registradas en el sistema.</p>',
                    footerHtml: '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
                });
                return;
            }
            var optionsHtml = allPoliciesData.map(function(p, idx) {
                var cnt = Array.isArray(p.versions) ? p.versions.length : 0;
                return '<option value="' + idx + '">' + esc(p.numero + ' — ' + p.compania + ' (' + covLabel(p.cobertura) + ') · ' + cnt + ' cambio(s)') + '</option>';
            }).join('');

            var bodyHtml =
                '<p style="margin:0 0 0.8rem;font-size:0.86rem;color:var(--text-muted);">Elegí una póliza para ver su historial completo de renovaciones y ediciones (qué cambió, quién lo hizo y cuándo):</p>' +
                '<select id="global-history-policy-select" class="form-control" style="margin-bottom:1rem;width:100%;">' + optionsHtml + '</select>' +
                '<div id="global-history-policy-body"></div>';

            window.SGIELModal.open({
                title: 'Historial de Cambios y Renovaciones',
                subtitle: 'Auditoría inmutable de pólizas EBY',
                badge: allPoliciesData.length + ' póliza(s)',
                size: 'lg',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="button" id="global-hist-renew" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-arrows-rotate"></i> Renovar seleccionada</button><button type="button" id="global-hist-edit" class="btn btn-secondary" style="margin:0;">Actualizar seleccionada</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
            });

            var sel = document.getElementById('global-history-policy-select');
            var body = document.getElementById('global-history-policy-body');
            function renderSelected() {
                var p = allPoliciesData[Number(sel.value)] || allPoliciesData[0];
                body.innerHTML =
                    '<div class="audit-modal-summary">' +
                        '<div><div class="audit-modal-kv__label">Nº de Póliza</div><div class="audit-modal-kv__value">' + esc(p.numero) + '</div></div>' +
                        '<div><div class="audit-modal-kv__label">Aseguradora</div><div class="audit-modal-kv__value">' + esc(p.compania) + '</div></div>' +
                        '<div><div class="audit-modal-kv__label">Vigencia</div><div class="audit-modal-kv__value">' + esc(p.desde_ar || p.desde) + ' al ' + esc(p.vencimiento_ar || p.vencimiento) + '</div></div>' +
                        '<div><div class="audit-modal-kv__label">Estado</div><div class="audit-modal-kv__value">' + esc(p.estado) + '</div></div>' +
                    '</div>' + renderVersionTimelineHtml(p.versions || []);
            }
            if (sel && body) {
                renderSelected();
                sel.addEventListener('change', renderSelected);
                var gRenew = document.getElementById('global-hist-renew');
                if (gRenew) gRenew.addEventListener('click', function() {
                    openEditOrRenewModal(allPoliciesData[Number(sel.value)] || allPoliciesData[0], 'renovar');
                });
                var gEdit = document.getElementById('global-hist-edit');
                if (gEdit) gEdit.addEventListener('click', function() {
                    openEditOrRenewModal(allPoliciesData[Number(sel.value)] || allPoliciesData[0], 'actualizar');
                });
            }
        });
    }

    document.querySelectorAll('.btn-policy-edit, .btn-policy-renew, .btn-card-edit, .btn-card-renew').forEach(function(link) {
        link.addEventListener('click', function(e) {
            if (!window.SGIELModal) return;
            var p;
            try { p = JSON.parse(link.getAttribute('data-policy-history') || '{}'); } catch (err) { return; }
            var action = link.getAttribute('data-policy-action') || 'actualizar';
            if (openEditOrRenewModal(p, action)) {
                e.preventDefault();
            }
        });
    });

    document.querySelectorAll('.btn-policy-versions, .btn-card-versions').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var p;
            try { p = JSON.parse(btn.getAttribute('data-policy-history') || '{}'); } catch (e) { return; }
            openPolicyHistoryModal(p);
        });
    });
});
</script>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
