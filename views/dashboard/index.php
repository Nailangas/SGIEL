<?php
declare(strict_types=1);

$pageHeading = $admin ? 'Tablero de Control y Dirección — Fundación "Esperanza de Luz"' : 'Panel Operativo — Fundación "Esperanza de Luz"';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';

$role = $user['role'] ?? '';
$operationalAccess = in_array($role, ['SuperAdmin', 'Personal Pedagogico'], true);

$filtros = $filtros ?? [
    'desde' => date('Y-m-01'),
    'hasta' => date('Y-m-d'),
    'turno' => 'Todos',
];
$kpis = $kpis ?? [
    'infantes_activos' => 0,
    'espera_fifo' => 0,
    'personal_activo' => 0,
    'raciones_periodo' => 0,
    'alertas_pendientes' => 0,
    'jornadas_inconclusas' => 0,
    'polizas_vigentes' => 0,
];
$dashboard1 = $dashboard1 ?? ['espacios' => [], 'totales' => []];
$dashboard2 = $dashboard2 ?? ['comedor' => [], 'voluntariado' => []];

$totalesD1 = $dashboard1['totales'] ?? [];
$comedorD2 = $dashboard2['comedor'] ?? [];
$voluntariadoD2 = $dashboard2['voluntariado'] ?? [];
$calendario = $calendario ?? [];
?>

<link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/dashboard-ui.css">

<!-- Barra Superior de Filtros Parametrizables -->
<section aria-label="Filtros del Tablero" class="dash-filter-bar" style="padding: 0.72rem 1.15rem; margin-bottom: 1rem;">
    <div style="display: flex; flex-direction: column; gap: 0.15rem;">
        <div class="dash-filter-title" style="font-size: 0.96rem;">
            <i class="fa-solid fa-chart-line" aria-hidden="true"></i> Resumen Estadístico
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); font-weight: 600;">
            Período: <strong><?= escape(format_date_ar((string)$filtros['desde'])) ?></strong> al <strong><?= escape(format_date_ar((string)$filtros['hasta'])) ?></strong>
            <?php if ($filtros['turno'] !== 'Todos'): ?>
                &bull; Turno: <strong><?= escape($filtros['turno'] === 'Manana' ? 'Mañana' : (string)$filtros['turno']) ?></strong>
            <?php endif; ?>
        </div>
    </div>

    <form method="get" action="<?= escape(BASE_PATH) ?>/" class="dash-filter-form" style="gap: 0.6rem; align-items: flex-end;">
        <div class="dash-input-group">
            <label for="f-desde">Desde</label>
            <input type="date" id="f-desde" name="desde" value="<?= escape($filtros['desde']) ?>" class="dash-input" style="padding: 0.36rem 0.6rem; font-size: 0.83rem; margin: 0;" required>
        </div>
        <div class="dash-input-group">
            <label for="f-hasta">Hasta</label>
            <input type="date" id="f-hasta" name="hasta" value="<?= escape($filtros['hasta']) ?>" class="dash-input" style="padding: 0.36rem 0.6rem; font-size: 0.83rem; margin: 0;" required>
        </div>
        <div class="dash-input-group">
            <label for="f-turno">Turno</label>
            <select id="f-turno" name="turno" class="dash-input" style="padding: 0.36rem 1.8rem 0.36rem 0.6rem; font-size: 0.83rem; margin: 0;">
                <option value="Todos" <?= $filtros['turno'] === 'Todos' ? 'selected' : '' ?>>Todos los Turnos</option>
                <option value="Manana" <?= $filtros['turno'] === 'Manana' ? 'selected' : '' ?>>Mañana</option>
                <option value="Tarde" <?= $filtros['turno'] === 'Tarde' ? 'selected' : '' ?>>Tarde</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary" style="background: #1E4D2B; color: #fff; padding: 0.42rem 0.95rem; border: none; border-radius: 8px; font-weight: 700; font-size: 0.83rem; cursor: pointer; margin: 0; display: inline-flex; align-items: center; gap: 0.35rem;">
            <i class="fa-solid fa-filter" aria-hidden="true"></i> Filtrar
        </button>
        <?php if ($filtros['desde'] !== date('Y-m-01') || $filtros['hasta'] !== date('Y-m-d') || $filtros['turno'] !== 'Todos'): ?>
            <a href="<?= escape(BASE_PATH) ?>/" class="btn btn-secondary" style="padding: 0.42rem 0.78rem; border-radius: 8px; font-size: 0.8rem; text-decoration: none; margin: 0;">Restablecer</a>
        <?php endif; ?>
    </form>
</section>

<!-- 1. Tarjetas KPI en Vivo (5 Indicadores Clave Clicables en Tiempo Real) -->
<section aria-label="Indicadores Clave de Rendimiento" class="kpi-grid">
    <!-- KPI 1: Infantes Activos -->
    <a href="<?= escape(BASE_PATH) ?>/infantes" class="kpi-card kpi-card--green">
        <div class="kpi-card-top">
            <span class="kpi-card-title">Infantes Matriculados</span>
            <div class="kpi-card-icon"><i class="fa-solid fa-child-reaching"></i></div>
        </div>
        <div class="kpi-val"><?= (int)$kpis['infantes_activos'] ?></div>
        <div class="kpi-sub"><span class="kpi-card-link">Matrícula vigente en salitas <i class="fa-solid fa-arrow-right"></i></span></div>
    </a>

    <!-- KPI 2: Lista de Espera FIFO -->
    <a href="<?= escape(BASE_PATH) ?>/infantes/espera" class="kpi-card kpi-card--purple">
        <div class="kpi-card-top">
            <span class="kpi-card-title">Espera FIFO</span>
            <div class="kpi-card-icon"><i class="fa-solid fa-hourglass-half"></i></div>
        </div>
        <div class="kpi-val"><?= (int)$kpis['espera_fifo'] ?></div>
        <div class="kpi-sub"><span class="kpi-card-link">Postulantes en cola FIFO <i class="fa-solid fa-arrow-right"></i></span></div>
    </a>

    <!-- KPI 3: Personal Voluntario Activo -->
    <a href="<?= escape(BASE_PATH) ?>/personal" class="kpi-card kpi-card--blue">
        <div class="kpi-card-top">
            <span class="kpi-card-title">Personal Voluntario</span>
            <div class="kpi-card-icon"><i class="fa-solid fa-users"></i></div>
        </div>
        <div class="kpi-val"><?= (int)$kpis['personal_activo'] ?></div>
        <div class="kpi-sub"><span class="kpi-card-link">Equipo pedagógico y aux. <i class="fa-solid fa-arrow-right"></i></span></div>
    </a>

    <!-- KPI 4: Raciones Comedor Período -->
    <a href="<?= escape(BASE_PATH) ?>/comedor" class="kpi-card kpi-card--orange">
        <div class="kpi-card-top">
            <span class="kpi-card-title">Raciones en Cocina</span>
            <div class="kpi-card-icon"><i class="fa-solid fa-utensils"></i></div>
        </div>
        <div class="kpi-val"><?= (int)$kpis['raciones_periodo'] ?></div>
        <div class="kpi-sub"><span class="kpi-card-link">Orden y raciones del período <i class="fa-solid fa-arrow-right"></i></span></div>
    </a>

    <!-- KPI 5: Alertas del Sistema Pendientes -->
    <a href="<?= escape(BASE_PATH) ?>/alertas" class="kpi-card kpi-card--rose">
        <div class="kpi-card-top">
            <span class="kpi-card-title">Alertas Pendientes</span>
            <div class="kpi-card-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
        </div>
        <div class="kpi-val <?= (int)$kpis['alertas_pendientes'] > 0 ? 'kpi-val--alert' : 'kpi-val--ok' ?>">
            <?= (int)$kpis['alertas_pendientes'] ?>
        </div>
        <div class="kpi-sub"><span class="kpi-card-link">Bandeja general de alertas <i class="fa-solid fa-arrow-right"></i></span></div>
    </a>
</section>

<!-- 1B. Banner compacto de Urgencias de Hoy (Opción B: solo visible si hay pendientes reales) -->
<?php
$urg = $urgenciasHoy ?? [];
$uSalas = (int)($urg['salas_descubiertas'] ?? 0);
$uPolizas = (int)($urg['polizas_atencion'] ?? 0);
$uJornadas = (int)($urg['jornadas_inconclusas'] ?? ($kpis['jornadas_inconclusas'] ?? 0));
$uInasistencias = (int)($urg['inasistencias_revision'] ?? 0);
$urgencyParts = [];
if ($uSalas > 0) $urgencyParts[] = $uSalas . ' sala' . ($uSalas === 1 ? '' : 's') . ' sin auxiliar hoy';
if ($uPolizas > 0) $urgencyParts[] = $uPolizas . ' póliza' . ($uPolizas === 1 ? '' : 's') . ' por vencer o vencida' . ($uPolizas === 1 ? '' : 's');
if ($uJornadas > 0) $urgencyParts[] = $uJornadas . ' jornada' . ($uJornadas === 1 ? '' : 's') . ' inconclusa' . ($uJornadas === 1 ? '' : 's');
if ($uInasistencias > 0) $urgencyParts[] = $uInasistencias . ' inasistencia' . ($uInasistencias === 1 ? '' : 's') . ' por revisar';
?>
<?php if (($admin || in_array($role, ['SuperAdmin', 'Directora'], true)) && !empty($urgencyParts)): ?>
<section aria-label="Atención urgente de hoy" class="dash-urgency-banner" role="region">
    <div class="dash-urgency-banner__text">
        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
        <span>ATENCIÓN HOY: <?= escape(implode(' · ', $urgencyParts)) ?></span>
    </div>
    <div class="dash-urgency-banner__actions">
        <?php if ($uSalas > 0): ?>
            <a href="<?= escape(BASE_PATH) ?>/asignaciones" class="dash-urgency-btn">Ir a Custodia y Salas <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        <?php endif; ?>
        <?php if ($uPolizas > 0): ?>
            <a href="<?= escape(BASE_PATH) ?>/seguros" class="dash-urgency-btn">Ver Seguros EBY <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        <?php endif; ?>
        <?php if ($uJornadas > 0): ?>
            <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas" class="dash-urgency-btn">Regularizar Jornadas <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        <?php endif; ?>
        <?php if ($uInasistencias > 0): ?>
            <a href="<?= escape(BASE_PATH) ?>/ausencias/revision" class="dash-urgency-btn">Revisar Inasistencias <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<!-- 1C. Calendario horizontal compacto (Cumpleaños y Vencimientos) -->
<?php if (!empty($calendario)): ?>
<section aria-labelledby="calendar-strip-title" class="dash-cal-card">
    <div class="dash-cal-head">
        <h2 id="calendar-strip-title" class="dash-cal-title">
            <i class="fa-regular fa-calendar-days" aria-hidden="true"></i> Agenda y Cumpleaños de la Fundación
        </h2>
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
            <div class="dash-cal-legend" aria-label="Referencias del calendario">
                <span class="dash-cal-legend__item"><span class="dash-cal-legend__dot dash-cal-legend__dot--today"></span> Hoy</span>
                <span class="dash-cal-legend__item"><span class="dash-cal-legend__dot dash-cal-legend__dot--bday"></span> Cumpleaños</span>
                <span class="dash-cal-legend__item"><span class="dash-cal-legend__dot dash-cal-legend__dot--exp"></span> Vencimientos</span>
            </div>
            <a href="<?= escape(BASE_PATH) ?>/calendario-infantil" class="dash-quick-pill"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Calendario infantil · Ver y editar</a>
        </div>
    </div>
    <?php if (!empty($calendarInstallationPending)): ?>
        <p class="sgiel-callout sgiel-callout--warning" style="margin: 0 0 0.65rem; font-size: 0.82rem;">Calendario infantil pendiente de instalación</p>
    <?php endif; ?>
    <div class="dash-cal-strip-wrap">
        <button type="button" id="dash-cal-prev" class="dash-cal-arrow" aria-label="Desplazar calendario a días anteriores">&#8249;</button>
        <div id="dash-cal-track" class="dash-cal-track" role="region" aria-label="Tira de días" data-base-path="<?= escape(BASE_PATH) ?>">
            <?php foreach ($calendario as $day):
                $bdays = $day['birthdays'] ?? [];
                $exps = $day['expiries'] ?? [];
                $hasEvents = ($bdays !== [] || $exps !== []);
                $classes = ['dash-cal-day'];
                if (!empty($day['is_today'])) $classes[] = 'is-today';
                if ($bdays !== []) $classes[] = 'has-bday';
                if ($exps !== []) $classes[] = 'has-exp';
                $tag = $hasEvents ? 'button' : 'div';
                $payloadJson = $hasEvents ? json_encode([
                    'date_ar' => $day['date_ar'],
                    'day_name' => $day['day_name'],
                    'is_today' => !empty($day['is_today']),
                    'birthdays' => $bdays,
                    'expiries' => $exps,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
            ?>
            <<?= $tag ?><?= $hasEvents ? ' type="button" aria-expanded="false" data-cal-payload="' . escape((string)$payloadJson) . '"' : '' ?> class="<?= implode(' ', $classes) ?>">
                <span class="dash-cal-day__dow"><?= escape((string)$day['day_name']) ?></span>
                <span class="dash-cal-day__num"><?= escape((string)$day['day_num']) ?> <span style="font-size:0.65rem;font-weight:700;color:var(--text-muted);"><?= escape((string)$day['month_short']) ?></span></span>
                <span class="dash-cal-day__icons">
                    <?php if ($bdays !== []): ?><i class="fa-solid fa-cake-candles dash-cal-ico--bday" title="<?= count($bdays) ?> cumpleaños" aria-hidden="true"></i><?php endif; ?>
                    <?php if ($exps !== []): ?><i class="fa-solid fa-triangle-exclamation dash-cal-ico--exp" title="<?= count($exps) ?> vencimiento(s)" aria-hidden="true"></i><?php endif; ?>
                    <?php if (!$hasEvents && !empty($day['is_today'])): ?><span class="dash-cal-today-dot">Hoy</span><?php endif; ?>
                </span>
            </<?= $tag ?>>
            <?php endforeach; ?>
        </div>
        <button type="button" id="dash-cal-next" class="dash-cal-arrow" aria-label="Desplazar calendario a próximos días">&#8250;</button>
    </div>
    <?php
    $childActivitiesCount = 0;
    foreach ($calendario as $day) {
        $childActivitiesCount += count($day['child_activities'] ?? []);
    }
    if ($childActivitiesCount > 0):
        $kinds = ['school' => 'Escolar', 'daycare' => 'Guardería', 'workshop' => 'Taller'];
        $statuses = ['open' => 'Abierta', 'closed' => 'Cerrada', 'pending' => 'Pendiente'];
    ?>
    <details style="margin-top: 0.65rem; border-top: 1px dashed var(--border); padding-top: 0.55rem;">
        <summary style="cursor: pointer; font-size: 0.8rem; font-weight: 700; color: var(--primary);">
            Ver detalle de actividades infantiles del período (<?= $childActivitiesCount ?>)
        </summary>
        <div style="margin-top: 0.5rem; max-height: 220px; overflow-y: auto; display: flex; flex-direction: column; gap: 0.3rem; font-size: 0.78rem; color: var(--text-muted);">
            <?php foreach ($calendario as $day): foreach (($day['child_activities'] ?? []) as $activity): ?>
                <p style="margin: 0;">Actividad infantil · <?= escape((string)$day['date_ar']) ?> · <?= escape($kinds[$activity['activity']] ?? (string)$activity['activity']) ?> · <?= escape($statuses[$activity['status']] ?? (string)$activity['status']) ?> · <?= escape((string)$activity['label']) ?> · <?= escape((string)$activity['source']) ?><?= !empty($activity['provisional']) ? ' · Provisional' : '' ?><?php if (!empty($activity['start_time']) && !empty($activity['end_time'])): ?> · <?= escape(substr((string)$activity['start_time'], 0, 5)) ?>–<?= escape(substr((string)$activity['end_time'], 0, 5)) ?><?php endif; ?></p>
            <?php endforeach; endforeach; ?>
        </div>
    </details>
    <?php endif; ?>
</section>
<?php endif; ?>

<!-- Barra de Pestañas para reducir scroll + Accesos rápidos de Dirección -->
<div class="dash-tabs-bar">
    <div class="dash-tablist" role="tablist" aria-label="Vistas del Tablero de Dirección">
        <button type="button" class="dash-tab-btn" id="dash-tab-d1" role="tab" aria-selected="false" aria-controls="dash-panel-d1" data-dash-tab="d1">
            <i class="fa-solid fa-school" aria-hidden="true"></i> Ocupación y Salas
        </button>
        <button type="button" class="dash-tab-btn" id="dash-tab-d2" role="tab" aria-selected="false" aria-controls="dash-panel-d2" data-dash-tab="d2">
            <i class="fa-solid fa-utensils" aria-hidden="true"></i> Comedor y Voluntariado
        </button>
        <button type="button" class="dash-tab-btn is-active" id="dash-tab-all" role="tab" aria-selected="true" aria-controls="dash-panel-d1 dash-panel-d2" data-dash-tab="all">
            <i class="fa-solid fa-table-columns" aria-hidden="true"></i> Ver todo
        </button>
    </div>
    <?php if ($admin): ?>
    <div class="dash-quick-pills" aria-label="Accesos rápidos de Dirección">
        <a href="<?= escape(BASE_PATH) ?>/asistencia" class="dash-quick-pill"><i class="fa-solid fa-clipboard-user" aria-hidden="true"></i> Asistencia</a>
        <a href="<?= escape(BASE_PATH) ?>/ausencias/revision" class="dash-quick-pill"><i class="fa-solid fa-user-clock" aria-hidden="true"></i> Inasistencias</a>
        <a href="<?= escape(BASE_PATH) ?>/liquidacion" class="dash-quick-pill"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i> Liquidación</a>
        <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas" class="dash-quick-pill"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Jornadas (<?= (int)$kpis['jornadas_inconclusas'] ?>)</a>
    </div>
    <?php endif; ?>
</div>

<!-- 2. DASHBOARD 1: Afluencia, Presentismo y Ocupación por Espacio Formativo y Turno -->
<section id="dash-panel-d1" role="tabpanel" aria-labelledby="d1-heading" class="dashboard-section">
    <div class="dash-header">
        <h2 id="d1-heading" class="dash-title">
            <i class="fa-solid fa-school text-amber-300"></i> Afluencia y Presentismo por Salita y Turno
            <span class="sgiel-tooltip-wrapper">
                <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Afluencia y Presentismo" style="color: #fef08a;"></i>
                <span class="sgiel-tooltip-content">Resume la ocupación de cupos y el presentismo de la fecha seleccionada por sala y turno.</span>
            </span>
        </h2>
        <div style="font-size: 0.8rem; font-weight: 700; color: #fef08a; display: flex; align-items: center; gap: 0.85rem; flex-wrap: wrap;">
            <span><i class="fa-solid fa-chart-pie mr-1"></i> Ocupación Global: <strong><?= $totalesD1['pct_ocupacion_global'] ?? 0 ?>%</strong> (<?= (int)($totalesD1['matriculados'] ?? 0) ?>/<?= (int)($totalesD1['cupo_maximo'] ?? 0) ?>)</span>
            <?php if (($totalesD1['pct_presentismo_global'] ?? null) !== null): ?>
                <span><i class="fa-solid fa-user-check mr-1"></i> Tasa de Asistencia: <strong><?= $totalesD1['pct_presentismo_global'] ?>%</strong></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="dash-body">
        <!-- Tarjetas Visuales por Espacio -->
        <div class="space-card-grid">
            <?php foreach ($dashboard1['espacios'] as $esp): ?>
                <?php
                    $ocupPct = min(100.0, (float)$esp['pct_ocupacion']);
                    $presPct = $esp['pct_presentismo'];
                    $badgeClass = $esp['turno'] === 'Manana' ? 'space-badge--manana' : 'space-badge--tarde';
                    $ocupColor = $ocupPct >= 100 ? '#e11d48' : ($ocupPct >= 80 ? '#d97706' : '#16a34a');
                ?>
                <div class="space-stat-card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.65rem;">
                        <div>
                            <span class="space-badge <?= $badgeClass ?>"><?= $esp['turno'] === 'Manana' ? 'Turno Mañana' : 'Turno Tarde' ?></span>
                            <h3 style="margin: 0.35rem 0 0; font-size: 0.98rem; font-weight: 800; color: var(--text);">
                                <?= escape($esp['nombre_espacio']) ?>
                            </h3>
                        </div>
                        <span style="font-size: 0.82rem; font-weight: 800; color: <?= $ocupColor ?>;">
                            <?= $esp['matriculados'] ?> / <?= $esp['cupo_maximo'] ?> cupos
                        </span>
                    </div>

                    <!-- Barra de Ocupación de Cupo -->
                    <div style="margin-bottom: 0.85rem;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.74rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.25rem;">
                            <span>Ocupación de Cupo</span>
                            <span><?= $ocupPct ?>%</span>
                        </div>
                        <div class="space-progress-bar">
                            <div class="space-progress-fill" style="width: <?= $ocupPct ?>%; background: <?= $ocupColor ?>;"></div>
                        </div>
                    </div>

                    <!-- Métrica y Barra de Presentismo (Período) -->
                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.74rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.25rem;">
                            <span>Asistencia en Período</span>
                            <span>
                                <?php if ($presPct !== null): ?>
                                    <strong><?= $presPct ?>%</strong> (<?= $esp['presentes'] ?> pres. / <?= $esp['ausentes'] ?> aus.)
                                <?php else: ?>
                                    <em>Sin registros en fechas</em>
                                <?php endif; ?>
                            </span>
                        </div>
                        <?php if ($presPct !== null): ?>
                            <div class="space-progress-bar" title="<?= $esp['presentes'] ?> presentes, <?= $esp['ausentes'] ?> ausentes">
                                <div class="space-progress-fill" style="width: <?= $presPct ?>%; background: #16a34a;"></div>
                                <div class="space-progress-fill" style="width: <?= 100 - $presPct ?>%; background: #f87171;"></div>
                            </div>
                        <?php else: ?>
                            <div class="space-progress-bar">
                                <div class="space-progress-fill" style="width: 100%; background: #cbd5e1;"></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Gráfico SVG Comparativo General (colapsable para evitar doble densidad visual con las tarjetas) -->
        <details style="background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 0.9rem 1.2rem; overflow-x: auto;">
            <summary style="cursor: pointer; font-weight: 800; font-size: 0.88rem; color: var(--primary); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                <span><i class="fa-solid fa-chart-column mr-1"></i> Comparativa Visual de Plazas y Presentismo</span>
                <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">
                    <span style="display: inline-block; width: 10px; height: 10px; background: #16a34a; border-radius: 2px; margin-right: 3px;"></span> Matriculados
                    <span style="display: inline-block; width: 10px; height: 10px; background: var(--surface-alt); border: 1px solid var(--border); border-radius: 2px; margin: 0 3px 0 8px;"></span> Vacantes Disponibles
                </span>
            </summary>

            <?php if (!empty($dashboard1['espacios'])): ?>
            <!-- SVG Bar Chart -->
            <svg viewBox="0 0 800 <?= max(220, count($dashboard1['espacios']) * 36 + 40) ?>" width="100%" style="height: auto; overflow: visible; font-family: system-ui, sans-serif; margin-top: 0.85rem;">
                <?php
                    $y = 20;
                    $barHeight = 18;
                    $maxCupoFound = 1;
                    foreach ($dashboard1['espacios'] as $esp) {
                        if ($esp['cupo_maximo'] > $maxCupoFound) $maxCupoFound = $esp['cupo_maximo'];
                    }
                    $scale = 400 / max(1, $maxCupoFound);
                ?>
                <?php foreach ($dashboard1['espacios'] as $idx => $esp): ?>
                    <?php
                        $wMax = $esp['cupo_maximo'] * $scale;
                        $wMat = $esp['matriculados'] * $scale;
                        $labelName = mb_strimwidth($esp['nombre_espacio'], 0, 28, '...');
                        $turnoTag = $esp['turno'] === 'Manana' ? '[M]' : '[T]';
                    ?>
                    <g transform="translate(0, <?= $y ?>)">
                        <text x="210" y="<?= $barHeight - 4 ?>" text-anchor="end" font-size="11" font-weight="600" fill="currentColor" opacity="0.85">
                            <?= escape($labelName) ?> <?= $turnoTag ?>
                        </text>
                        <rect x="225" y="0" width="<?= max(4, $wMax) ?>" height="<?= $barHeight ?>" rx="4" fill="currentColor" fill-opacity="0.14"></rect>
                        <rect x="225" y="0" width="<?= max(0, $wMat) ?>" height="<?= $barHeight ?>" rx="4" fill="#16a34a"></rect>
                        <text x="<?= 235 + $wMax ?>" y="<?= $barHeight - 4 ?>" font-size="11" font-weight="700" fill="currentColor">
                            <?= $esp['matriculados'] ?>/<?= $esp['cupo_maximo'] ?>
                            <?php if ($esp['pct_presentismo'] !== null): ?>
                                <tspan fill="#16a34a" font-weight="800"> (<?= $esp['pct_presentismo'] ?>% pres.)</tspan>
                            <?php endif; ?>
                        </text>
                    </g>
                    <?php $y += 36; ?>
                <?php endforeach; ?>
            </svg>
            <?php else: ?>
                <div style="font-size: 0.88rem; color: var(--text-muted); font-style: italic; text-align: center; padding: 1.5rem 0;">
                    <i class="fa-solid fa-circle-info mr-1"></i> No se registran espacios formativos para el filtro seleccionado.
                </div>
            <?php endif; ?>
        </details>
    </div>
</section>

<!-- 3. DASHBOARD 2: Distribución Bromatológica y Horas de Voluntariado -->
<section id="dash-panel-d2" role="tabpanel" aria-labelledby="d2-heading" class="dashboard-section">
    <div class="dash-header dash-header--purple">
        <h2 id="d2-heading" class="dash-title">
            <i class="fa-solid fa-utensils text-amber-300"></i> Comedor, Dietas Especiales y Horas de Voluntariado
        </h2>
        <div style="font-size: 0.8rem; font-weight: 700; color: #f5d0fe;">
            <span><i class="fa-solid fa-shield-halved mr-1"></i> Ley N° 25.326: Agregación Anónima Estricta</span>
        </div>
    </div>

    <div class="dash-body">
        <div class="dash-d2-grid">
            <!-- Columna A: Bromatología y Menús Especiales -->
            <div class="dash-col-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 class="dash-col-title dash-col-title--purple">
                        <i class="fa-solid fa-bowl-food"></i> Raciones y Menús Especiales
                    </h3>
                    <span class="badge dash-badge--purple">
                        <?= (int)($comedorD2['total_raciones'] ?? 0) ?> Raciones Totales
                    </span>
                </div>

                <!-- Resumen Comparativo SVG Donut Chart -->
                <?php
                    $totEst = (int)($comedorD2['total_estandar'] ?? 0);
                    $totEsp = (int)($comedorD2['total_especiales'] ?? 0);
                    $totRac = $totEst + $totEsp;
                    $pctEst = $totRac > 0 ? round(($totEst / $totRac) * 100) : 0;
                    $pctEsp = $totRac > 0 ? 100 - $pctEst : 0;
                    // Cálculo de arcos SVG para donut (circunferencia = 2 * PI * 40 = 251.32)
                    $circ = 251.32;
                    $dashEst = ($pctEst / 100) * $circ;
                    $dashEsp = ($pctEsp / 100) * $circ;
                ?>
                <div style="display: flex; align-items: center; justify-content: space-around; gap: 1rem; margin-bottom: 1.25rem; flex-wrap: wrap;">
                    <div style="position: relative; width: 120px; height: 120px; flex-shrink: 0;">
                        <svg viewBox="0 0 100 100" width="120" height="120" style="transform: rotate(-90deg);">
                            <circle cx="50" cy="50" r="40" fill="transparent" class="dash-donut-track" stroke-width="16"></circle>
                            <!-- Estándar (Verde) -->
                            <circle cx="50" cy="50" r="40" fill="transparent" stroke="#16a34a" stroke-width="16"
                                    stroke-dasharray="<?= $dashEst ?> <?= $circ ?>" stroke-dashoffset="0"></circle>
                            <!-- Especiales (Ámbar / Púrpura) -->
                            <circle cx="50" cy="50" r="40" fill="transparent" stroke="#d97706" stroke-width="16"
                                    stroke-dasharray="<?= $dashEsp ?> <?= $circ ?>" stroke-dashoffset="-<?= $dashEst ?>"></circle>
                        </svg>
                        <div style="position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 800; color: var(--text);">
                            <span style="font-size: 1.15rem; font-weight: 800;"><?= $totRac ?></span>
                            <span style="font-size: 0.65rem; color: var(--text-muted); text-transform: uppercase;">Raciones</span>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.5rem; flex: 1; min-width: 140px;">
                        <?php if ($totRac === 0): ?><span class="dash-empty-pill"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Sin raciones registradas</span><?php endif; ?>
                        <div style="display: flex; align-items: center; justify-content: space-between; background: var(--surface); padding: 0.45rem 0.65rem; border-radius: 8px; border: 1px solid var(--border); font-size: 0.78rem;">
                            <span style="display: flex; align-items: center; gap: 0.35rem; font-weight: 600;">
                                <span style="width: 10px; height: 10px; border-radius: 50%; background: #16a34a;"></span> Estándar:
                            </span>
                            <strong><?= $totEst ?><?= $totRac > 0 ? ' (' . $pctEst . '%)' : '' ?></strong>
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between; background: var(--surface); padding: 0.45rem 0.65rem; border-radius: 8px; border: 1px solid var(--border); font-size: 0.78rem;">
                            <span style="display: flex; align-items: center; gap: 0.35rem; font-weight: 600;">
                                <span style="width: 10px; height: 10px; border-radius: 50%; background: #d97706;"></span> Dietas Esp.:
                            </span>
                            <strong><?= $totEsp ?><?= $totRac > 0 ? ' (' . $pctEsp . '%)' : '' ?></strong>
                        </div>
                    </div>
                </div>

                <!-- Desglose Agregado Anónimo de Alérgenos (Ley 25.326) -->
                <div style="margin-top: auto;">
                    <div style="font-weight: 700; font-size: 0.78rem; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.5rem; letter-spacing: 0.04em;">
                        Restricciones alimentarias activas (anónimo):
                    </div>
                    <?php if (!empty($comedorD2['alergias_agregadas'])): ?>
                        <div style="display: flex; flex-direction: column; gap: 0.4rem;">
                            <?php foreach (array_slice($comedorD2['alergias_agregadas'], 0, 5) as $al): ?>
                                <div class="dash-allergen-row">
                                    <span class="dash-allergen-name" title="<?= escape($al['alergeno']) ?>">
                                        <i class="fa-solid fa-triangle-exclamation text-amber-500 mr-1" aria-hidden="true"></i> <?= escape($al['alergeno']) ?>
                                    </span>
                                    <span class="badge dash-allergen-badge">
                                        <?= (int)$al['cantidad'] ?> infante<?= (int)$al['cantidad'] > 1 ? 's' : '' ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="dash-empty-box"><i class="fa-regular fa-circle-check" aria-hidden="true"></i> No se registran restricciones alimentarias activas.</div>
                    <?php endif; ?>

                    <div style="margin-top: 0.85rem; font-size: 0.72rem; color: var(--text-muted); line-height: 1.4; border-top: 1px dashed var(--border); padding-top: 0.5rem;">
                        <i class="fa-solid fa-user-lock text-purple-700 mr-1" aria-hidden="true"></i> Datos disociados y cuantitativos (Ley N° 25.326).
                    </div>
                </div>
            </div>

            <!-- Columna B: Horas de Voluntariado -->
            <div class="dash-col-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 class="dash-col-title dash-col-title--green">
                        <i class="fa-solid fa-hand-holding-heart"></i> Voluntariado y Jornadas
                    </h3>
                    <span class="badge dash-badge--green">
                        <?= (float)($voluntariadoD2['total_horas'] ?? 0) ?> Horas Totales
                    </span>
                </div>

                <!-- Gráfico de Evolución de Horas Diarias (SVG Bar Chart) -->
                <?php
                    $dias = $voluntariadoD2['horas_por_dia'] ?? [];
                    $maxHoras = 1.0;
                    foreach ($dias as $d) {
                        if ((float)$d['total_horas'] > $maxHoras) $maxHoras = (float)$d['total_horas'];
                    }
                ?>
                <div style="margin-bottom: 1rem;">
                    <div style="font-weight: 700; font-size: 0.78rem; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.4rem; letter-spacing: 0.04em;">
                        Evolución de Horas Cumplidas por Día:
                    </div>
                    <?php if (!empty($dias)): ?>
                        <div style="background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 0.75rem 0.5rem;">
                            <svg viewBox="0 0 320 100" width="100%" height="90" style="overflow: visible;">
                                <?php
                                    $nDias = count($dias);
                                    $availWidth = 280;
                                    $gap = $nDias > 14 ? 2 : ($nDias > 8 ? 4 : 6);
                                    $colWidth = max(4, min(36, ($availWidth - max(0, $nDias - 1) * $gap) / max(1, $nDias)));
                                    $totalUsed = $nDias * $colWidth + max(0, $nDias - 1) * $gap;
                                    $startX = 20 + max(0, ($availWidth - $totalUsed) / 2);
                                    $labelStep = $nDias > 20 ? 4 : ($nDias > 12 ? 2 : 1);
                                ?>
                                <?php foreach ($dias as $idx => $dia): ?>
                                    <?php
                                        $hVal = (float)$dia['total_horas'];
                                        $barH = max(4, round(($hVal / $maxHoras) * 65));
                                        $x = $startX + $idx * ($colWidth + $gap);
                                        $y = 75 - $barH;
                                        $dateLabel = substr($dia['fecha'], 5); // MM-DD
                                        $showLabel = ($idx % $labelStep === 0) || ($idx === $nDias - 1);
                                    ?>
                                    <g>
                                        <rect x="<?= round($x, 2) ?>" y="<?= $y ?>" width="<?= round($colWidth, 2) ?>" height="<?= $barH ?>" rx="3" fill="#166534" opacity="0.85">
                                            <title><?= escape(format_date_ar((string)$dia['fecha'])) ?>: <?= $hVal ?> hs (<?= (int)$dia['voluntarios_activos'] ?> voluntarios)</title>
                                        </rect>
                                        <?php if ($nDias <= 14): ?>
                                        <!-- Valor sobre la barra -->
                                        <text x="<?= round($x + ($colWidth / 2), 2) ?>" y="<?= $y - 3 ?>" text-anchor="middle" font-size="8.5" font-weight="700" fill="currentColor">
                                            <?= round($hVal, 1) ?>h
                                        </text>
                                        <?php endif; ?>
                                        <?php if ($showLabel): ?>
                                        <!-- Fecha abajo -->
                                        <text x="<?= round($x + ($colWidth / 2), 2) ?>" y="88" text-anchor="middle" font-size="7.5" font-weight="600" fill="currentColor" opacity="0.7">
                                            <?= escape($dateLabel) ?>
                                        </text>
                                        <?php endif; ?>
                                    </g>
                                <?php endforeach; ?>
                            </svg>
                        </div>
                    <?php else: ?>
                        <div class="dash-empty-box"><i class="fa-regular fa-clock" aria-hidden="true"></i> No se registran jornadas cerradas en el período seleccionado.</div>
                    <?php endif; ?>
                </div>

                <!-- Desglose por Rol Operativo -->
                <div style="margin-top: auto;">
                    <div style="font-weight: 700; font-size: 0.78rem; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.4rem; letter-spacing: 0.04em;">
                        Aporte Horario por Función Operativa:
                    </div>
                    <?php if (!empty($voluntariadoD2['horas_por_rol'])): ?>
                        <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                            <?php foreach ($voluntariadoD2['horas_por_rol'] as $hr): ?>
                                <?php
                                    $totRol = (float)$hr['horas_totales'];
                                    $pctRol = (float)($voluntariadoD2['total_horas'] ?? 0) > 0
                                        ? round(($totRol / (float)$voluntariadoD2['total_horas']) * 100)
                                        : 0;
                                ?>
                                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.78rem; background: var(--surface); padding: 0.35rem 0.65rem; border-radius: 6px; border: 1px solid var(--border);">
                                    <span style="font-weight: 600; color: var(--text);">
                                        <?= escape($hr['funcion_operativa']) ?>
                                    </span>
                                    <span class="dash-role-hours">
                                        <?= round($totRol, 1) ?> hs (<?= $pctRol ?>%)
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="dash-empty-box"><i class="fa-regular fa-calendar-xmark" aria-hidden="true"></i> Sin jornadas computadas en el período.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="<?= escape(BASE_PATH) ?>/public/dashboard-ui.js" defer></script>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
