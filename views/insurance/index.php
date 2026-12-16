<?php
$error = (string)($error ?? '');
$success = (string)($success ?? '');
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
            'capturado_en' => function_exists('format_datetime_ar') ? format_datetime_ar((string)($v['capturado_en'] ?? '')) : (string)($v['capturado_en'] ?? ''),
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
        'adjuntos_url' => BASE_PATH . '/seguros/adjuntos?id=' . $pid,
        'incidencias_url' => BASE_PATH . '/seguros/incidencias?id=' . $pid,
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
$countAll = count($allPolicies);
$countVigente = 0;
$countProxima = 0;
$countVencida = 0;
foreach ($allPolicies as $ap) {
    $cia = trim((string)($ap['compania_aseguradora'] ?? ''));
    if ($cia !== '') $uniqueCompanies[$cia] = true;
    $stCount = (string)($ap['estado_poliza'] ?? '');
    if ($stCount === 'Vigente') $countVigente++;
    elseif ($stCount === 'Proxima a Vencer') $countProxima++;
    elseif ($stCount === 'Vencida') $countVencida++;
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

    <?php if ($error !== ''): ?>
        <p role="alert" class="alert alert-danger"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p role="status" class="alert alert-success"><?= escape($success) ?></p>
    <?php endif; ?>

    <!-- Barra Superior Unificada -->
    <section aria-label="Acciones principales e historial de pólizas" class="ins-top-bar">
        <div style="flex: 1 1 280px;">
            <div style="display: flex; align-items: center; gap: 0.55rem; margin-bottom: 0.2rem;">
                <i class="fa-solid fa-shield-halved" style="color: var(--primary); font-size: 1.2rem;"></i>
                <h2 style="margin: 0; font-size: 1.08rem; color: var(--primary); font-weight: 800;">Estado de Coberturas, Renovaciones e Historial (Convenio EBY)</h2>
            </div>
            <p style="margin: 0; color: var(--text-muted); font-size: 0.84rem;">
                Alertas automáticas <strong><?= $alertDays ?> días antes</strong> del vencimiento (<a href="<?= escape(BASE_PATH) ?>/configuracion#alerta_seguro_dias" style="color: var(--primary); font-weight: 700; text-decoration: underline;">configurar</a>).
            </p>
        </div>

        <div class="ins-top-actions">
            <button type="button" id="btn-open-insurance-create" class="btn btn-accent" style="margin: 0; background-color: var(--brand-purple); color: #ffffff; padding: 0.58rem 1.05rem; font-weight: 700; font-size: 0.88rem; border: none; border-radius: 10px; cursor: pointer; display: inline-flex; align-items: center; gap: 0.45rem;">
                <i class="fa-solid fa-plus"></i> Registrar Nueva Póliza
            </button>

            <button type="button" id="btn-open-insurance-global-history" class="btn btn-primary" style="margin: 0; background-color: var(--brand-forest); color: #ffffff; padding: 0.58rem 1rem; font-weight: 700; font-size: 0.86rem; border: none; border-radius: 10px; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;" title="Ver registro de renovaciones y cambios guardados en las pólizas">
                <i class="fa-solid fa-clock-rotate-left"></i> Historial de cambios (<?= $totalVersionsCount ?>)
            </button>
        </div>
    </section>

    <!-- 3 Tarjetas Superiores Limpias de Coberturas Obligatorias EBY -->
    <section aria-label="Resumen de coberturas obligatorias EBY" class="ins-cov-grid">
        <?php foreach ($coverages as $cov):
            $covPolicy = $byCoverage[$cov] ?? null;
            $covPayload = $covPolicy ? ($allPayloads[(int)$covPolicy['id_poliza']] ?? null) : null;
            $covPayloadJson = $covPayload ? escape(json_encode($covPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) : '';
            $covSchedule = $covPolicy ? $computeSchedule($covPolicy) : null;
            $covStatus = $covPolicy ? (string)$covPolicy['estado_poliza'] : 'Sin póliza';
            $borderColor = $covStatus === 'Vigente' ? 'var(--status-ok)' : ($covStatus === 'Proxima a Vencer' ? 'var(--status-warn)' : 'var(--status-danger)');
            $barColor = $covSchedule
                ? ($covSchedule['tone'] === 'danger' ? 'var(--status-danger)' : ($covSchedule['tone'] === 'warning' ? 'var(--status-warn)' : 'var(--status-ok)'))
                : 'var(--status-danger)';
        ?>
        <article class="ins-cov-card" style="border-top: 4px solid <?= $borderColor ?>;">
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
                            <span class="badge badge-success" style="font-size: 0.74rem;"><i class="fa-solid fa-circle-check"></i> Vigente</span>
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
                <?php else: ?>
                    <div style="font-size: 0.84rem; color: var(--text-muted); background: var(--surface-alt); border-radius: 8px; padding: 0.75rem; border: 1px dashed var(--border);">
                        <em>Sin póliza cargada para esta cobertura obligatoria.</em>
                    </div>
                <?php endif; ?>
            </div>

            <div class="ins-cov-card__actions">
                <?php if ($covPolicy && $covPayload): ?>
                    <a href="<?= escape($covPayload['renew_url']) ?>" class="btn btn-accent btn-card-renew" data-policy-action="renovar" data-policy-history="<?= $covPayloadJson ?>" style="width: 100%; justify-content: center; margin: 0; background: var(--brand-purple); color: #ffffff; padding: 0.45rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;">
                        <i class="fa-solid fa-arrows-rotate"></i> Renovar
                    </a>
                <?php else: ?>
                    <button type="button" class="btn btn-accent btn-quick-create-cov" data-coverage="<?= escape($cov) ?>" style="width: 100%; justify-content: center; margin: 0; background: var(--brand-purple); color: #ffffff; padding: 0.45rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 700; border: none; cursor: pointer;">
                        <i class="fa-solid fa-plus"></i> Cargar póliza
                    </button>
                <?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </section>

    <p style="margin: 0 0 1.15rem; font-size: 0.78rem; color: var(--text-muted); text-align: right;">
        <strong>Referencias:</strong> Vigente · Próxima a vencer (&le; <?= $alertDays ?> días) · Vencida
    </p>

    <!-- Buscador Unificado en Una Sola Barra Limpia -->
    <div class="sgiel-card sgiel-card--accent-top" style="margin-bottom: 1.25rem;">
        <form id="insurance-filter-form" method="get" action="<?= escape(BASE_PATH) ?>/seguros" autocomplete="off">
            <datalist id="insurance-quick-list">
                <?php foreach ($allPolicies as $ap): ?>
                    <option value="<?= escape((string)$ap['numero_poliza']) ?>"><?= escape((string)$ap['compania_aseguradora'] . ' · ' . $coverageLabel((string)$ap['tipo_cobertura'])) ?></option>
                <?php endforeach; ?>
                <?php foreach (array_keys($uniqueCompanies) as $ciaName): ?>
                    <option value="<?= escape($ciaName) ?>">Compañía aseguradora</option>
                <?php endforeach; ?>
            </datalist>

            <div class="sgiel-toolbar-row">
                <label style="flex: 1 1 220px; font-size: 0.84rem; font-weight: 700; color: var(--text);">
                    N° de Póliza o Compañía
                    <input id="insurance-q-input" type="text" name="q" list="insurance-quick-list" maxlength="100" value="<?= escape($filters['q']) ?>" placeholder="N° de póliza o compañía..." style="margin-top: 0.25rem;">
                </label>

                <label style="flex: 1 1 190px; font-size: 0.84rem; font-weight: 700; color: var(--text);">
                    Tipo de Cobertura
                    <select name="cobertura" class="form-control" style="margin-top: 0.25rem;">
                        <option value="">Todas las coberturas</option>
                        <?php foreach ($coverages as $cov): ?>
                            <option value="<?= escape($cov) ?>" <?= $filters['cobertura'] === $cov ? 'selected' : '' ?>><?= escape($coverageLabel($cov)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label style="flex: 1 1 170px; font-size: 0.84rem; font-weight: 700; color: var(--text);">
                    Estado de Vigencia
                    <select name="estado" class="form-control" style="margin-top: 0.25rem;">
                        <option value="">Todos los estados</option>
                        <option value="Vigente" <?= $filters['estado'] === 'Vigente' ? 'selected' : '' ?>>Vigente</option>
                        <option value="Proxima a Vencer" <?= $filters['estado'] === 'Proxima a Vencer' ? 'selected' : '' ?>>Próxima a Vencer</option>
                        <option value="Vencida" <?= $filters['estado'] === 'Vencida' ? 'selected' : '' ?>>Vencida</option>
                    </select>
                </label>

                <div style="display: flex; gap: 0.5rem; align-items: center;">
                    <button type="submit" class="btn btn-primary" style="margin: 0; min-height: 38px; background-color: var(--brand-forest); color: #ffffff;"><i class="fa-solid fa-magnifying-glass mr-1"></i> Buscar</button>
                    <a href="<?= escape(BASE_PATH) ?>/seguros" class="btn btn-secondary" style="margin: 0; min-height: 38px;">Limpiar</a>
                </div>
            </div>
        </form>
    </div>

    <details class="sgiel-accordion" style="margin-bottom: 1.25rem;">
        <summary id="insurance-catalogue"><i class="fa-solid fa-book-open mr-1"></i> Catálogo orientativo de coberturas y normativa (Ordenanza III - N° 229)</summary>
        <div style="margin-top: 0.75rem; font-size: 0.86rem; color: var(--text); line-height: 1.5;">
            <p style="margin-top: 0;">Coberturas para consultar con una aseguradora o productor habilitado; no son pólizas registradas ni opciones de contratación en este sistema.</p>
            <ul style="margin: 0.5rem 0; padding-left: 1.25rem;">
                <li>Responsabilidad civil por la actividad educativa e institucional.</li>
                <li>Accidentes personales de niños, personal y voluntarios.</li>
                <li>Edificio: incendio y responsabilidad locativa.</li>
                <li>Bienes y equipamiento: robo.</li>
                <li>Salidas y traslados: consultar extensión territorial y actividades; no son automáticas.</li>
            </ul>
            <p>Si existe personal en relación de dependencia, revisar el régimen laboral aplicable con asesoramiento profesional.</p>
            <p>Para establecimientos comprendidos, la <a href="https://digesto.hcdposadas.gob.ar/uploads/textos_definitivos_consolidacion/III%20-%20N%C2%BA%20229.pdf" target="_blank" rel="noopener noreferrer" style="color: var(--primary); font-weight: 700;">Ordenanza III - N° 229, artículo 19</a> exige cobertura integral de menores y personal, incluso fuera del establecimiento. Consultá si corresponde a la institución.</p>
            <p style="margin-bottom: 0; color: var(--text-muted);">Esta guía no acredita contratación, vigencia ni cobertura de un siniestro. Revisá condiciones, exclusiones, sumas, personas y actividades cubiertas con la aseguradora o productor habilitado.</p>
        </div>
    </details>

    <!-- Listado Completo de Pólizas Registradas -->
    <div class="sgiel-card sgiel-card--accent-top">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem;">
            <h2 style="color: var(--primary); font-size: 1.15rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-table-list"></i> Detalle de Pólizas Registradas</h2>
            <div role="tablist" aria-label="Filtrar pólizas por estado" style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                <?php
                $statusTabs = [
                    '' => 'Todas (' . $countAll . ')',
                    'Vigente' => 'Vigentes (' . $countVigente . ')',
                    'Proxima a Vencer' => 'Próximas a vencer (' . $countProxima . ')',
                    'Vencida' => 'Vencidas (' . $countVencida . ')',
                ];
                foreach ($statusTabs as $stVal => $stLabel):
                    $isTabActive = ($filters['estado'] === $stVal);
                    $tabUrl = BASE_PATH . '/seguros' . ($stVal !== '' ? '?estado=' . rawurlencode($stVal) : '');
                ?>
                    <a href="<?= escape($tabUrl) ?>" class="btn <?= $isTabActive ? 'btn-primary' : 'btn-secondary' ?>" style="margin: 0; padding: 0.34rem 0.78rem; font-size: 0.8rem; border-radius: 999px; text-decoration: none;<?= $isTabActive ? ' background: var(--brand-forest); color: #ffffff;' : '' ?>">
                        <?= escape($stLabel) ?>
                    </a>
                <?php endforeach; ?>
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
                                            <span class="badge badge-success" style="display: inline-flex; align-items: center; gap: 0.25rem; font-weight: 700; font-size: 0.78rem; padding: 0.2rem 0.6rem; border-radius: 999px;"><i class="fa-solid fa-circle-check"></i> Vigente</span>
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
                                        <a href="<?= escape(BASE_PATH . '/seguros/editar?id=' . $pid . '&accion=renovar') ?>" class="btn btn-accent btn-policy-renew" data-policy-action="renovar" data-policy-history="<?= $payloadJson ?>" style="background: var(--brand-purple); color: #ffffff; text-decoration: none; border: none;"><i class="fa-solid fa-arrows-rotate"></i> Renovar</a>
                                        <button type="button" class="btn btn-secondary btn-policy-manage" data-policy-history="<?= $payloadJson ?>"><i class="fa-solid fa-sliders"></i> Gestionar</button>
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

<?php $__insCfg = json_encode(['basePath' => BASE_PATH, 'csrfVal' => csrfToken(), 'coverages' => array_values($coverages), 'allPoliciesData' => array_values($allPayloads)], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
<script id="ins-ui-script" src="<?= escape(BASE_PATH) ?>/public/insurance-ui.js" defer data-config="<?= escape($__insCfg ?: '{}') ?>"></script>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
