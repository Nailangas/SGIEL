<?php
declare(strict_types=1);

$pageHeading = $admin ? 'Tablero de Control y Dirección — Huerta "Rayito de Luz"' : 'Panel Operativo — Huerta "Rayito de Luz"';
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
?>

<style>
    /* Estilos Generales de Dashboards M12 */
    .dash-filter-bar {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 1.15rem 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: var(--shadow);
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        align-items: flex-end;
        justify-content: space-between;
    }
    .dash-filter-form {
        display: flex;
        flex-wrap: wrap;
        gap: 0.85rem;
        align-items: flex-end;
    }
    .dash-input-group {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }
    .dash-input-group label {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--text-muted);
        letter-spacing: 0.04em;
    }
    .dash-input {
        padding: 0.45rem 0.75rem;
        border: 1.5px solid var(--border);
        border-radius: 8px;
        background-color: var(--surface);
        color: var(--text);
        font-size: 0.88rem;
        font-weight: 600;
    }
    .dash-input:focus {
        border-color: #1E4D2B;
        outline: none;
        box-shadow: 0 0 0 3px rgba(30, 77, 43, 0.15);
    }

    /* KPI Cards Grid */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }
    .kpi-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 1.25rem;
        box-shadow: var(--shadow);
        position: relative;
        overflow: hidden;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        text-decoration: none;
        color: inherit;
        cursor: pointer;
    }
    .kpi-card:hover,
    .kpi-card:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px -4px rgba(0, 0, 0, 0.14);
        border-color: var(--accent);
        outline: none;
    }
    .kpi-card-link {
        color: var(--primary);
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }
    html.dark .kpi-card-link,
    body.dark .kpi-card-link {
        color: #6EE7B7;
    }
    .kpi-card-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 0.75rem;
    }
    .kpi-card-title {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--text-muted);
    }
    .kpi-card-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
    }
    .kpi-val {
        font-size: 2.1rem;
        font-weight: 800;
        line-height: 1.1;
        color: var(--text);
        margin-bottom: 0.35rem;
    }
    .kpi-sub {
        font-size: 0.78rem;
        color: var(--text-muted);
        font-weight: 500;
    }
    .kpi-card--green .kpi-card-icon { background: #dcfce7; color: #166534; }
    .kpi-card--blue .kpi-card-icon { background: #dbeafe; color: #1e40af; }
    .kpi-card--purple .kpi-card-icon { background: #f3e8ff; color: #6b21a8; }
    .kpi-card--orange .kpi-card-icon { background: #ffedd5; color: #9a3412; }
    .kpi-card--rose .kpi-card-icon { background: #ffe4e6; color: #be123c; }

    /* Secciones de Gráficos M12 */
    .dashboard-section {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow);
        margin-bottom: 2rem;
        overflow: hidden;
    }
    .dash-header {
        background: linear-gradient(120deg, #1E4D2B 0%, #2e7d32 100%);
        color: #ffffff;
        padding: 1rem 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.75rem;
    }
    .dash-header--purple {
        background: linear-gradient(120deg, #4A235A 0%, #6b21a8 100%);
    }
    .dash-title {
        font-size: 1.1rem;
        font-weight: 800;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #ffffff;
    }
    .dash-body {
        padding: 1.5rem;
    }

    /* Grillas y Barras de Progreso SVG/HTML */
    .space-progress-bar {
        height: 12px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        position: relative;
        display: flex;
    }
    .space-progress-fill {
        height: 100%;
        transition: width 0.3s ease;
    }
    .space-card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 1.25rem;
        margin-bottom: 1.5rem;
    }
    .space-stat-card {
        background: var(--surface-alt);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 1.15rem;
    }
    .space-badge {
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        padding: 0.2rem 0.5rem;
        border-radius: 6px;
    }
    .space-badge--manana { background: #eaf2eb; color: #1E4D2B; }
    .space-badge--tarde { background: #fef3c7; color: #92400e; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .kpi-card--green .kpi-card-icon { background: rgba(16, 185, 129, 0.18); color: #6EE7B7; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .kpi-card--blue .kpi-card-icon { background: rgba(59, 130, 246, 0.18); color: #93C5FD; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .kpi-card--purple .kpi-card-icon { background: rgba(168, 85, 247, 0.2); color: #D8B4FE; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .kpi-card--orange .kpi-card-icon { background: rgba(245, 158, 11, 0.18); color: #FCD34D; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .kpi-card--rose .kpi-card-icon { background: rgba(244, 63, 94, 0.18); color: #FDA4AF; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .space-progress-bar { background: rgba(255, 255, 255, 0.12); }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .space-badge--manana { background: rgba(16, 185, 129, 0.18); color: #6EE7B7; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .space-badge--tarde { background: rgba(245, 158, 11, 0.18); color: #FDE68A; }
</style>

<!-- Barra Superior de Filtros Parametrizables (M12) -->
<section aria-label="Filtros del Tablero" class="dash-filter-bar">
    <div>
        <div style="font-weight: 800; font-size: 1.05rem; color: #1E4D2B; display: flex; align-items: center; gap: 0.45rem;">
            <i class="fa-solid fa-chart-line text-emerald-600"></i> Tableros Estadísticos Parametrizables (M12)
        </div>
        <div style="font-size: 0.8rem; color: var(--text-muted); font-weight: 500;">
            Mostrando métricas y registros del período: <strong><?= escape(format_date_ar((string)$filtros['desde'])) ?></strong> al <strong><?= escape(format_date_ar((string)$filtros['hasta'])) ?></strong>
            <?php if ($filtros['turno'] !== 'Todos'): ?>
                &bull; Turno: <strong><?= escape($filtros['turno'] === 'Manana' ? 'Mañana' : (string)$filtros['turno']) ?></strong>
            <?php endif; ?>
        </div>
    </div>

    <form method="get" action="<?= escape(BASE_PATH) ?>/" class="dash-filter-form">
        <div class="dash-input-group">
            <label for="f-desde">Desde</label>
            <input type="date" id="f-desde" name="desde" value="<?= escape($filtros['desde']) ?>" class="dash-input" required>
        </div>
        <div class="dash-input-group">
            <label for="f-hasta">Hasta</label>
            <input type="date" id="f-hasta" name="hasta" value="<?= escape($filtros['hasta']) ?>" class="dash-input" required>
        </div>
        <div class="dash-input-group">
            <label for="f-turno">Turno</label>
            <select id="f-turno" name="turno" class="dash-input">
                <option value="Todos" <?= $filtros['turno'] === 'Todos' ? 'selected' : '' ?>>Todos los Turnos</option>
                <option value="Manana" <?= $filtros['turno'] === 'Manana' ? 'selected' : '' ?>>Mañana</option>
                <option value="Tarde" <?= $filtros['turno'] === 'Tarde' ? 'selected' : '' ?>>Tarde</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary" style="background: #1E4D2B; color: #fff; padding: 0.5rem 1.15rem; border: none; border-radius: 8px; font-weight: 700; font-size: 0.88rem; cursor: pointer; height: fit-content; display: inline-flex; align-items: center; gap: 0.35rem;">
            <i class="fa-solid fa-filter"></i> Filtrar
        </button>
        <?php if ($filtros['desde'] !== date('Y-m-01') || $filtros['hasta'] !== date('Y-m-d') || $filtros['turno'] !== 'Todos'): ?>
            <a href="<?= escape(BASE_PATH) ?>/" class="btn btn-secondary" style="padding: 0.5rem 0.85rem; border-radius: 8px; font-size: 0.82rem; text-decoration: none;">Restablecer</a>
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
        <div class="kpi-val" style="color: <?= (int)$kpis['alertas_pendientes'] > 0 ? '#e11d48' : '#166534' ?>;">
            <?= (int)$kpis['alertas_pendientes'] ?>
        </div>
        <div class="kpi-sub"><span class="kpi-card-link">Bandeja general de alertas <i class="fa-solid fa-arrow-right"></i></span></div>
    </a>
</section>

<!-- 2. DASHBOARD 1: Afluencia, Presentismo y Ocupación por Espacio Formativo y Turno -->
<section aria-labelledby="d1-heading" class="dashboard-section">
    <div class="dash-header">
        <h2 id="d1-heading" class="dash-title">
            <i class="fa-solid fa-school text-amber-300"></i> Dashboard 1: Afluencia y Presentismo por Espacio Formativo y Turno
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
            <svg viewBox="0 0 800 <?= max(220, count($dashboard1['espacios']) * 36 + 40) ?>" width="100%" height="auto" style="overflow: visible; font-family: system-ui, sans-serif; margin-top: 0.85rem;">
                <?php
                    $y = 20;
                    $barHeight = 18;
                    $maxCupoFound = 1;
                    foreach ($dashboard1['espacios'] as $esp) {
                        if ($esp['cupo_maximo'] > $maxCupoFound) $maxCupoFound = $esp['cupo_maximo'];
                    }
                    $scale = 460 / max(1, $maxCupoFound);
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
<section aria-labelledby="d2-heading" class="dashboard-section">
    <div class="dash-header dash-header--purple">
        <h2 id="d2-heading" class="dash-title">
            <i class="fa-solid fa-utensils text-amber-300"></i> Dashboard 2: Distribución Bromatológica y Horas de Voluntariado
        </h2>
        <div style="font-size: 0.8rem; font-weight: 700; color: #f5d0fe;">
            <span><i class="fa-solid fa-shield-halved mr-1"></i> Ley N° 25.326: Agregación Anónima Estricta</span>
        </div>
    </div>

    <div class="dash-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 1.5rem;">
            <!-- Columna A: Bromatología y Menús Especiales -->
            <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 12px; padding: 1.25rem; display: flex; flex-direction: column;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1rem; font-weight: 800; color: #4A235A; margin: 0; display: flex; align-items: center; gap: 0.35rem;">
                        <i class="fa-solid fa-bowl-food text-purple-700"></i> Raciones y Menús Especiales
                    </h3>
                    <span class="badge" style="background: #4A235A; color: #fff; font-size: 0.72rem; font-weight: 800; border-radius: 6px; padding: 0.2rem 0.5rem;">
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
                            <circle cx="50" cy="50" r="40" fill="transparent" stroke="#e2e8f0" stroke-width="16"></circle>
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
                        <?php if ($totRac === 0): ?><span>Sin raciones registradas</span><?php endif; ?><div style="display: flex; align-items: center; justify-content: space-between; background: var(--surface); padding: 0.45rem 0.65rem; border-radius: 8px; border: 1px solid var(--border); font-size: 0.78rem;">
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
                        Top Restricciones Alimentarias Activas (Sin Nombres ni Diagnósticos):
                    </div>
                    <?php if (!empty($comedorD2['alergias_agregadas'])): ?>
                        <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                            <?php foreach (array_slice($comedorD2['alergias_agregadas'], 0, 5) as $al): ?>
                                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.78rem; background: var(--surface); padding: 0.35rem 0.65rem; border-radius: 6px; border: 1px solid var(--border);">
                                    <span style="font-weight: 600; color: var(--text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 220px;">
                                        <i class="fa-solid fa-triangle-exclamation text-amber-500 mr-1"></i> <?= escape($al['alergeno']) ?>
                                    </span>
                                    <span class="badge" style="background: #fef3c7; color: #92400e; font-weight: 800; border-radius: 999px; padding: 0.1rem 0.45rem; font-size: 0.7rem;">
                                        <?= (int)$al['cantidad'] ?> infante<?= (int)$al['cantidad'] > 1 ? 's' : '' ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="font-size: 0.8rem; color: var(--text-muted); font-style: italic;">No se registran restricciones alimentarias activas.</div>
                    <?php endif; ?>

                    <div style="margin-top: 0.85rem; font-size: 0.72rem; color: var(--text-muted); line-height: 1.4; border-top: 1px dashed var(--border); padding-top: 0.5rem;">
                        <i class="fa-solid fa-user-lock text-purple-700 mr-1"></i> <strong>Blindaje Ley N° 25.326:</strong> La información bromatológica se exhibe de manera disociada y puramente cuantitativa.
                    </div>
                </div>
            </div>

            <!-- Columna B: Horas de Voluntariado -->
            <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 12px; padding: 1.25rem; display: flex; flex-direction: column;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1rem; font-weight: 800; color: #1E4D2B; margin: 0; display: flex; align-items: center; gap: 0.35rem;">
                        <i class="fa-solid fa-hand-holding-heart text-emerald-700"></i> Voluntariado y Jornadas
                    </h3>
                    <span class="badge" style="background: #166534; color: #fff; font-size: 0.72rem; font-weight: 800; border-radius: 6px; padding: 0.2rem 0.5rem;">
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
                                    $colWidth = min(36, 280 / max(1, $nDias));
                                    $gap = 6;
                                ?>
                                <?php foreach ($dias as $idx => $dia): ?>
                                    <?php
                                        $hVal = (float)$dia['total_horas'];
                                        $barH = max(4, round(($hVal / $maxHoras) * 65));
                                        $x = 20 + $idx * ($colWidth + $gap);
                                        $y = 75 - $barH;
                                        $dateLabel = substr($dia['fecha'], 5); // MM-DD
                                    ?>
                                    <g>
                                        <rect x="<?= $x ?>" y="<?= $y ?>" width="<?= $colWidth ?>" height="<?= $barH ?>" rx="3" fill="#166534" opacity="0.85">
                                            <title><?= escape(format_date_ar((string)$dia['fecha'])) ?>: <?= $hVal ?> hs (<?= (int)$dia['voluntarios_activos'] ?> voluntarios)</title>
                                        </rect>
                                        <!-- Valor sobre la barra -->
                                        <text x="<?= $x + ($colWidth / 2) ?>" y="<?= $y - 3 ?>" text-anchor="middle" font-size="8.5" font-weight="700" fill="currentColor">
                                            <?= round($hVal, 1) ?>h
                                        </text>
                                        <!-- Fecha abajo -->
                                        <text x="<?= $x + ($colWidth / 2) ?>" y="88" text-anchor="middle" font-size="7.5" font-weight="600" fill="currentColor" opacity="0.7">
                                            <?= escape($dateLabel) ?>
                                        </text>
                                    </g>
                                <?php endforeach; ?>
                            </svg>
                        </div>
                    <?php else: ?>
                        <div style="font-size: 0.8rem; color: var(--text-muted); font-style: italic; padding: 1rem 0;">No se registran jornadas cerradas en el período seleccionado.</div>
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
                                    <span style="font-weight: 800; color: #166534;">
                                        <?= round($totRol, 1) ?> hs (<?= $pctRol ?>%)
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="font-size: 0.8rem; color: var(--text-muted); font-style: italic;">Sin jornadas computadas.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4. Accesos de Supervisión Preventiva -->
<?php if ($role === 'SuperAdmin'): ?>
<section aria-labelledby="monitoring-title" class="sgiel-card" style="padding: 1.15rem 1.35rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.9rem;">
        <h2 id="monitoring-title" style="font-size: 0.98rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 0.5rem; color: var(--primary);">
            <i class="fa-solid fa-shield-halved"></i> Controles Preventivos Activos
        </h2>
        <span class="badge badge-success"><span class="status-dot online"></span> Supervisión activa</span>
    </div>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.85rem;">
        <div class="sgiel-callout sgiel-callout--danger" style="display: flex; flex-direction: column; justify-content: space-between; gap: 0.45rem;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                <strong style="font-size: 0.84rem;"><i class="fa-solid fa-user-shield mr-1"></i> Custodia de Salas</strong>
                <span class="badge badge-danger">Supervisada</span>
            </div>
            <p style="margin: 0; font-size: 0.8rem; opacity: 0.92; line-height: 1.4;">Cobertura de salas obligatoria antes de habilitar asistencia diaria.</p>
            <a href="<?= escape(BASE_PATH) ?>/asignaciones" style="font-size: 0.8rem; font-weight: 700; color: inherit; text-decoration: underline;">Ver Tablero de Custodia y Salas &rarr;</a>
        </div>

        <div class="sgiel-callout sgiel-callout--warning" style="display: flex; flex-direction: column; justify-content: space-between; gap: 0.45rem;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                <strong style="font-size: 0.84rem;"><i class="fa-solid fa-shield-halved mr-1"></i> Pólizas y Seguros EBY</strong>
                <span class="badge badge-success"><?= (int)$kpis['polizas_vigentes'] > 0 ? 'Vigente' : 'Revisión' ?></span>
            </div>
            <p style="margin: 0; font-size: 0.8rem; opacity: 0.92; line-height: 1.4;">Control de vigencias de Edificio, Responsabilidad Civil y Voluntariado.</p>
            <a href="<?= escape(BASE_PATH) ?>/seguros" style="font-size: 0.8rem; font-weight: 700; color: inherit; text-decoration: underline;">Consultar Pólizas Oficiales &rarr;</a>
        </div>

        <?php if (!array_key_exists('can_preview_role', $user) || !empty($user['can_preview_role'])): ?>
        <div class="sgiel-callout sgiel-callout--success" style="display: flex; flex-direction: column; justify-content: space-between; gap: 0.45rem;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                <strong style="font-size: 0.84rem;"><i class="fa-solid fa-utensils mr-1"></i> Comedor y Dietas Especiales</strong>
                <span class="badge badge-success">Controlado</span>
            </div>
            <p style="margin: 0; font-size: 0.8rem; opacity: 0.92; line-height: 1.4;">Cálculo diario de raciones y dietas especiales resguardando privacidad clínica.</p>
            <a href="<?= escape(BASE_PATH) ?>/comedor" style="font-size: 0.8rem; font-weight: 700; color: inherit; text-decoration: underline;">Abrir Tablero de Comedor &rarr;</a>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
