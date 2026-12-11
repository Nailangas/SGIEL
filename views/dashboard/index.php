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

<style>
    /* Estilos Generales de Dashboards M12 */
    .dash-filter-bar {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 0.9rem 1.25rem;
        margin-bottom: 1.1rem;
        box-shadow: var(--shadow);
        display: flex;
        flex-wrap: wrap;
        gap: 0.85rem;
        align-items: flex-end;
        justify-content: space-between;
    }
    .dash-filter-title {
        font-weight: 800;
        font-size: 1.02rem;
        color: var(--primary);
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }
    .dash-filter-form {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        align-items: flex-end;
    }
    .dash-input-group {
        display: flex;
        flex-direction: column;
        gap: 0.2rem;
    }
    .dash-input-group label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--text-muted);
        letter-spacing: 0.04em;
    }
    .dash-input {
        padding: 0.42rem 0.7rem;
        border: 1.5px solid var(--border);
        border-radius: 8px;
        background-color: var(--surface);
        color: var(--text);
        font-size: 0.86rem;
        font-weight: 600;
    }
    .dash-input:focus {
        border-color: var(--primary);
        outline: none;
        box-shadow: 0 0 0 3px rgba(30, 77, 43, 0.15);
    }

    /* KPI Cards Grid */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 0.85rem;
        margin-bottom: 1.1rem;
    }
    .kpi-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 0.95rem 1.1rem;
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
    .kpi-card-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 0.45rem;
    }
    .kpi-card-title {
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--text-muted);
    }
    .kpi-card-icon {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.92rem;
    }
    .kpi-val {
        font-size: 1.85rem;
        font-weight: 800;
        line-height: 1.1;
        color: var(--text);
        margin-bottom: 0.25rem;
    }
    .kpi-val--ok { color: #166534; }
    .kpi-val--alert { color: #e11d48; }
    .kpi-sub {
        font-size: 0.76rem;
        color: var(--text-muted);
        font-weight: 500;
    }
    .kpi-card--green .kpi-card-icon { background: #dcfce7; color: #166534; }
    .kpi-card--blue .kpi-card-icon { background: #dbeafe; color: #1e40af; }
    .kpi-card--purple .kpi-card-icon { background: #f3e8ff; color: #6b21a8; }
    .kpi-card--orange .kpi-card-icon { background: #ffedd5; color: #9a3412; }
    .kpi-card--rose .kpi-card-icon { background: #ffe4e6; color: #be123c; }

    /* Franja compacta de Controles Preventivos + Accesos Dirección */
    .dash-preventive-strip {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 0.8rem 1.1rem;
        margin-bottom: 1.15rem;
        box-shadow: var(--shadow-sm);
    }
    .dash-preventive-strip__head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 0.65rem;
    }
    .dash-preventive-strip__title {
        font-size: 0.84rem;
        font-weight: 800;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.45rem;
        color: var(--primary);
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .dash-preventive-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        gap: 0.65rem;
    }
    .dash-preventive-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        min-height: 48px;
        padding: 0.6rem 0.9rem;
        border-radius: 10px;
        border: 1px solid var(--border);
        background: var(--surface-alt);
        color: var(--text);
        text-decoration: none;
        transition: border-color 0.16s ease, transform 0.16s ease, background-color 0.16s ease;
    }
    .dash-preventive-item:hover,
    .dash-preventive-item:focus-visible {
        border-color: var(--accent);
        transform: translateY(-1px);
        outline: none;
    }
    .dash-preventive-item__left {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        min-width: 0;
    }
    .dash-preventive-item__icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        flex-shrink: 0;
    }
    .dash-preventive-item--danger .dash-preventive-item__icon { background: var(--danger-bg); color: var(--danger-text); }
    .dash-preventive-item--warning .dash-preventive-item__icon { background: #fef3c7; color: #92400e; }
    .dash-preventive-item--success .dash-preventive-item__icon { background: var(--success-bg); color: var(--success-text); }
    .dash-preventive-item__name {
        font-size: 0.84rem;
        font-weight: 700;
        color: var(--text);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .dash-preventive-item__right {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        flex-shrink: 0;
    }

    /* Barra de pestañas y accesos rápidos de Dirección */
    .dash-tabs-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.65rem;
        margin-bottom: 1rem;
    }
    .dash-tablist {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 0.28rem;
        box-shadow: var(--shadow-sm);
    }
    .dash-tab-btn {
        border: none;
        background: transparent;
        color: var(--text-muted);
        font-size: 0.84rem;
        font-weight: 700;
        padding: 0.48rem 0.9rem;
        border-radius: 9px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        transition: background-color 0.16s ease, color 0.16s ease;
        margin: 0;
    }
    .dash-tab-btn:hover,
    .dash-tab-btn:focus-visible {
        color: var(--text);
        background: var(--surface-alt);
        outline: none;
    }
    .dash-tab-btn.is-active {
        background: var(--primary);
        color: #ffffff;
    }
    .dash-quick-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        align-items: center;
    }
    .dash-quick-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.4rem 0.72rem;
        border-radius: 999px;
        border: 1px solid var(--border);
        background: var(--surface);
        color: var(--text);
        font-size: 0.78rem;
        font-weight: 700;
        text-decoration: none;
        transition: border-color 0.16s ease, color 0.16s ease;
    }
    .dash-quick-pill:hover,
    .dash-quick-pill:focus-visible {
        border-color: var(--accent);
        color: var(--accent);
        outline: none;
    }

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
        padding: 0.85rem 1.25rem;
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
        font-size: 1.02rem;
        font-weight: 800;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #ffffff;
    }
    .dash-body {
        padding: 1.2rem;
    }
    .dash-col-card {
        background: var(--surface-alt);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 1.15rem;
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    .dash-d2-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 1.25rem;
        align-items: stretch;
    }
    .dash-allergen-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.6rem;
        font-size: 0.78rem;
        background: var(--surface);
        padding: 0.4rem 0.65rem;
        border-radius: 7px;
        border: 1px solid var(--border);
    }
    .dash-allergen-name {
        font-weight: 600;
        color: var(--text);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        min-width: 0;
        flex: 1;
    }
    .dash-col-title {
        font-size: 0.98rem;
        font-weight: 800;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }
    .dash-col-title--purple { color: #4A235A; }
    .dash-col-title--green { color: #1E4D2B; }
    .dash-badge--purple { background: #4A235A; color: #fff; font-size: 0.72rem; font-weight: 800; border-radius: 6px; padding: 0.2rem 0.5rem; }
    .dash-badge--green { background: #166534; color: #fff; font-size: 0.72rem; font-weight: 800; border-radius: 6px; padding: 0.2rem 0.5rem; }
    .dash-allergen-badge {
        background: #fef3c7;
        color: #92400e;
        font-weight: 800;
        border-radius: 999px;
        padding: 0.1rem 0.45rem;
        font-size: 0.7rem;
    }
    .dash-role-hours {
        font-weight: 800;
        color: #166534;
    }
    .dash-donut-track {
        stroke: #e2e8f0;
    }
    .dash-empty-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.32rem 0.65rem;
        border-radius: 8px;
        background: var(--surface);
        border: 1px dashed var(--border);
        color: var(--text-muted);
        font-size: 0.76rem;
        font-weight: 600;
    }
    .dash-empty-box {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.7rem 0.85rem;
        border-radius: 8px;
        background: var(--surface);
        border: 1px dashed var(--border);
        color: var(--text-muted);
        font-size: 0.8rem;
        font-weight: 500;
    }
    .dash-cal-card {
        background: linear-gradient(135deg, rgba(254, 249, 195, 0.28) 0%, var(--surface) 45%, rgba(236, 253, 245, 0.32) 100%);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 0.72rem 1rem;
        margin-bottom: 1rem;
        box-shadow: var(--shadow-sm);
        min-width: 0;
        max-width: 100%;
        overflow: hidden;
    }
    .dash-cal-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 0.55rem;
    }
    .dash-cal-title {
        font-size: 0.84rem;
        font-weight: 800;
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        color: var(--primary);
    }
    .dash-cal-legend {
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--text-muted);
    }
    .dash-cal-legend__item {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }
    .dash-cal-legend__dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
    }
    .dash-cal-legend__dot--bday { background: #ec4899; }
    .dash-cal-legend__dot--exp { background: #f59e0b; }
    .dash-cal-legend__dot--today { background: #16a34a; }
    .dash-cal-strip-wrap {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        min-width: 0;
        max-width: 100%;
    }
    .dash-cal-arrow {
        width: 30px;
        height: 58px;
        flex-shrink: 0;
        border-radius: 10px;
        border: 1px solid var(--border);
        background: var(--surface);
        color: var(--text);
        font-size: 1.05rem;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin: 0;
        padding: 0;
        transition: border-color 0.16s ease, background-color 0.16s ease, color 0.16s ease;
    }
    .dash-cal-arrow:hover,
    .dash-cal-arrow:focus-visible {
        border-color: var(--primary);
        color: var(--primary);
        background: var(--surface-alt);
        outline: none;
    }
    .dash-cal-track {
        display: flex;
        align-items: stretch;
        gap: 0.42rem;
        overflow-x: auto;
        scroll-behavior: smooth;
        scrollbar-width: none;
        -ms-overflow-style: none;
        flex: 1;
        min-width: 0;
        padding: 2px 1px;
    }
    .dash-cal-track::-webkit-scrollbar {
        display: none;
    }
    .dash-cal-day {
        flex: 0 0 68px;
        min-height: 62px;
        border-radius: 11px;
        border: 1px solid var(--border);
        background: var(--surface);
        padding: 0.38rem 0.32rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.18rem;
        color: var(--text);
        margin: 0;
        position: relative;
        transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    }
    button.dash-cal-day {
        cursor: pointer;
    }
    button.dash-cal-day:hover,
    button.dash-cal-day:focus-visible {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.1);
        outline: none;
    }
    .dash-cal-day.is-today {
        border: 2px solid #16a34a;
        background: rgba(220, 252, 231, 0.55);
    }
    .dash-cal-day.has-bday {
        background: rgba(253, 242, 248, 0.88);
        border-color: rgba(236, 72, 153, 0.45);
    }
    .dash-cal-day.has-exp {
        background: rgba(255, 251, 235, 0.92);
        border-color: rgba(245, 158, 11, 0.5);
    }
    .dash-cal-day.has-bday.has-exp {
        background: linear-gradient(135deg, rgba(253, 242, 248, 0.9) 0%, rgba(255, 251, 235, 0.92) 100%);
        border-color: rgba(168, 85, 247, 0.45);
    }
    .dash-cal-day__dow {
        font-size: 0.66rem;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--text-muted);
        line-height: 1;
    }
    .dash-cal-day__num {
        font-size: 0.96rem;
        font-weight: 800;
        line-height: 1.1;
        color: var(--text);
    }
    .dash-cal-day__icons {
        display: inline-flex;
        align-items: center;
        gap: 0.28rem;
        min-height: 15px;
        font-size: 0.8rem;
    }
    .dash-cal-ico--bday { color: #be185d; }
    .dash-cal-ico--exp { color: #b45309; }
    .dash-cal-today-dot {
        font-size: 0.58rem;
        font-weight: 800;
        text-transform: uppercase;
        color: #15803d;
        letter-spacing: 0.03em;
    }

    /* Popover flotante anti-recorte */
    .dash-cal-popover {
        position: fixed;
        z-index: 1500;
        width: 310px;
        max-width: calc(100vw - 24px);
        background: var(--surface);
        color: var(--text);
        border: 1.5px solid var(--border);
        border-radius: 12px;
        box-shadow: 0 14px 36px rgba(15, 23, 42, 0.22);
        padding: 0.8rem 0.9rem;
    }
    .dash-cal-popover__head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
        padding-bottom: 0.45rem;
        margin-bottom: 0.55rem;
        border-bottom: 1px solid var(--border-light);
    }
    .dash-cal-popover__title {
        font-size: 0.84rem;
        font-weight: 800;
        color: var(--primary);
        margin: 0;
    }
    .dash-cal-popover__close {
        background: transparent;
        border: none;
        color: var(--text-muted);
        font-size: 1.1rem;
        line-height: 1;
        padding: 0.1rem 0.35rem;
        border-radius: 6px;
        cursor: pointer;
        margin: 0;
    }
    .dash-cal-popover__close:hover,
    .dash-cal-popover__close:focus-visible {
        background: var(--surface-alt);
        color: var(--text);
        outline: none;
    }
    .dash-cal-popover__list {
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
        max-height: 240px;
        overflow-y: auto;
    }
    .dash-cal-popover__item {
        display: flex;
        align-items: flex-start;
        gap: 0.5rem;
        padding: 0.42rem 0.55rem;
        border-radius: 8px;
        background: var(--surface-alt);
        border: 1px solid var(--border);
        font-size: 0.79rem;
        text-decoration: none;
        color: var(--text);
    }
    .dash-cal-popover__item-title {
        font-weight: 700;
        line-height: 1.25;
    }
    .dash-cal-popover__item-sub {
        font-size: 0.72rem;
        color: var(--text-muted);
        line-height: 1.25;
    }

    /* Grillas y Barras de Progreso SVG/HTML */
    .space-progress-bar {
        height: 10px;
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
        grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
        gap: 1rem;
        margin-bottom: 1.15rem;
    }
    .space-stat-card {
        background: var(--surface-alt);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 0.95rem 1.05rem;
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

    /* Modo Oscuro coherente para todo el Tablero de Dirección */
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .kpi-card-link { color: #6EE7B7; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .kpi-val--ok { color: #6EE7B7; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .kpi-val--alert { color: #FDA4AF; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .kpi-card--green .kpi-card-icon { background: rgba(16, 185, 129, 0.18); color: #6EE7B7; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .kpi-card--blue .kpi-card-icon { background: rgba(59, 130, 246, 0.18); color: #93C5FD; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .kpi-card--purple .kpi-card-icon { background: rgba(168, 85, 247, 0.2); color: #D8B4FE; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .kpi-card--orange .kpi-card-icon { background: rgba(245, 158, 11, 0.18); color: #FCD34D; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .kpi-card--rose .kpi-card-icon { background: rgba(244, 63, 94, 0.18); color: #FDA4AF; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-preventive-item--warning .dash-preventive-item__icon { background: rgba(245, 158, 11, 0.18); color: #FDE68A; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-tab-btn.is-active { background: var(--accent); color: #ffffff; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-col-title--purple { color: #D8B4FE; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-col-title--green { color: #6EE7B7; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-badge--purple { background: #7e22ce; color: #faf5ff; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-badge--green { background: #047857; color: #ecfdf5; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-allergen-badge { background: rgba(245, 158, 11, 0.2); color: #FDE68A; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-role-hours { color: #6EE7B7; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-donut-track { stroke: rgba(255, 255, 255, 0.14); }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .space-progress-bar { background: rgba(255, 255, 255, 0.12); }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .space-badge--manana { background: rgba(16, 185, 129, 0.18); color: #6EE7B7; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .space-badge--tarde { background: rgba(245, 158, 11, 0.18); color: #FDE68A; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-cal-card { background: linear-gradient(135deg, rgba(74, 35, 90, 0.25) 0%, var(--surface) 55%, rgba(30, 77, 43, 0.24) 100%); }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-cal-day.is-today { border-color: #34d399; background: rgba(16, 185, 129, 0.18); }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-cal-day.has-bday { background: rgba(219, 39, 119, 0.16); border-color: rgba(244, 114, 182, 0.45); }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-cal-day.has-exp { background: rgba(217, 119, 6, 0.16); border-color: rgba(251, 191, 36, 0.45); }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-cal-day.has-bday.has-exp { background: linear-gradient(135deg, rgba(219, 39, 119, 0.18) 0%, rgba(217, 119, 6, 0.18) 100%); border-color: rgba(192, 132, 252, 0.5); }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-cal-ico--bday { color: #F472B6; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-cal-ico--exp { color: #FBBF24; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-cal-today-dot { color: #6EE7B7; }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-cal-popover { box-shadow: 0 18px 42px rgba(0, 0, 0, 0.65); border-color: rgba(168, 85, 247, 0.35); }
    :is(html.dark, body.dark-mode, [data-theme="dark"]) .dash-cal-popover__title { color: #6EE7B7; }
</style>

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

<!-- 1B. Franja compacta de Controles Preventivos Activos (Dirección / Supervisión) -->
<?php if ($admin || in_array($role, ['SuperAdmin', 'Directora'], true)): ?>
<section aria-labelledby="monitoring-title" class="dash-preventive-strip">
    <div class="dash-preventive-strip__head">
        <h2 id="monitoring-title" class="dash-preventive-strip__title">
            <i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Controles Preventivos Activos
        </h2>
        <span class="badge badge-success"><span class="status-dot online"></span> Supervisión activa</span>
    </div>
    <div class="dash-preventive-grid">
        <a href="<?= escape(BASE_PATH) ?>/asignaciones" class="dash-preventive-item dash-preventive-item--danger" title="Cobertura de salas obligatoria antes de habilitar asistencia diaria">
            <span class="dash-preventive-item__left">
                <span class="dash-preventive-item__icon"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span>
                <span class="dash-preventive-item__name">Custodia de Salas</span>
            </span>
            <span class="dash-preventive-item__right">
                <span class="badge badge-danger">Supervisada</span>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </span>
        </a>

        <a href="<?= escape(BASE_PATH) ?>/seguros" class="dash-preventive-item dash-preventive-item--warning" title="Control de vigencias de Edificio, Responsabilidad Civil y Voluntariado">
            <span class="dash-preventive-item__left">
                <span class="dash-preventive-item__icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>
                <span class="dash-preventive-item__name">Pólizas y Seguros EBY</span>
            </span>
            <span class="dash-preventive-item__right">
                <span class="badge badge-success"><?= (int)$kpis['polizas_vigentes'] > 0 ? 'Vigente' : 'Revisión' ?></span>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </span>
        </a>

        <?php if (!array_key_exists('can_preview_role', $user) || !empty($user['can_preview_role'])): ?>
        <a href="<?= escape(BASE_PATH) ?>/comedor" class="dash-preventive-item dash-preventive-item--success" title="Cálculo diario de raciones y dietas especiales resguardando privacidad clínica">
            <span class="dash-preventive-item__left">
                <span class="dash-preventive-item__icon"><i class="fa-solid fa-utensils" aria-hidden="true"></i></span>
                <span class="dash-preventive-item__name">Comedor y Dietas Especiales</span>
            </span>
            <span class="dash-preventive-item__right">
                <span class="badge badge-success">Controlado</span>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </span>
        </a>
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
        <div id="dash-cal-track" class="dash-cal-track" role="region" aria-label="Tira de días">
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
        <button type="button" class="dash-tab-btn is-active" id="dash-tab-d1" role="tab" aria-selected="true" aria-controls="dash-panel-d1" data-dash-tab="d1">
            <i class="fa-solid fa-school" aria-hidden="true"></i> Ocupación y Salas
        </button>
        <button type="button" class="dash-tab-btn" id="dash-tab-d2" role="tab" aria-selected="false" aria-controls="dash-panel-d2" data-dash-tab="d2">
            <i class="fa-solid fa-utensils" aria-hidden="true"></i> Comedor y Voluntariado
        </button>
        <button type="button" class="dash-tab-btn" id="dash-tab-all" role="tab" aria-selected="false" aria-controls="dash-panel-d1 dash-panel-d2" data-dash-tab="all">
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
            <svg viewBox="0 0 800 <?= max(220, count($dashboard1['espacios']) * 36 + 40) ?>" width="100%" style="height: auto; overflow: visible; font-family: system-ui, sans-serif; margin-top: 0.85rem;">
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
<section id="dash-panel-d2" role="tabpanel" aria-labelledby="d2-heading" class="dashboard-section" hidden>
    <div class="dash-header dash-header--purple">
        <h2 id="d2-heading" class="dash-title">
            <i class="fa-solid fa-utensils text-amber-300"></i> Dashboard 2: Distribución Bromatológica y Horas de Voluntariado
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
                        <?php if ($totRac === 0): ?><span class="dash-empty-pill"><i class="fa-regular fa-circle-info" aria-hidden="true"></i> Sin raciones registradas</span><?php endif; ?>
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

<script>
(function () {
    var tabs = document.querySelectorAll('[data-dash-tab]');
    var panelD1 = document.getElementById('dash-panel-d1');
    var panelD2 = document.getElementById('dash-panel-d2');
    if (!tabs.length || !panelD1 || !panelD2) return;

    function activateTab(key, persist) {
        tabs.forEach(function (tab) {
            var active = tab.getAttribute('data-dash-tab') === key;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panelD1.hidden = (key === 'd2');
        panelD2.hidden = (key === 'd1');
        if (persist) {
            try { sessionStorage.setItem('sgiel_dash_tab', key); } catch (e) {}
        }
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            activateTab(tab.getAttribute('data-dash-tab'), true);
        });
    });

    try {
        var saved = sessionStorage.getItem('sgiel_dash_tab');
        if (saved === 'd1' || saved === 'd2' || saved === 'all') {
            activateTab(saved, false);
        }
    } catch (e) {}
})();

(function () {
    var track = document.getElementById('dash-cal-track');
    var prevBtn = document.getElementById('dash-cal-prev');
    var nextBtn = document.getElementById('dash-cal-next');
    if (!track) return;

    var basePath = <?= json_encode(BASE_PATH, JSON_UNESCAPED_SLASHES) ?>;
    var todayEl = track.querySelector('.is-today');
    if (todayEl) {
        var targetLeft = Math.max(0, todayEl.offsetLeft - track.offsetLeft - 76);
        track.scrollLeft = targetLeft;
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            track.scrollBy({ left: -240, behavior: 'smooth' });
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            track.scrollBy({ left: 240, behavior: 'smooth' });
        });
    }

    var popover = null;
    var activeTrigger = null;

    function escHtml(val) {
        return String(val === null || val === undefined ? '' : val)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function closePopover(restoreFocus) {
        if (popover && popover.parentNode) {
            popover.parentNode.removeChild(popover);
        }
        popover = null;
        if (activeTrigger) {
            activeTrigger.setAttribute('aria-expanded', 'false');
            if (restoreFocus && typeof activeTrigger.focus === 'function') {
                activeTrigger.focus();
            }
        }
        activeTrigger = null;
    }

    function positionPopover(triggerEl, popEl) {
        var margin = 12;
        var rect = triggerEl.getBoundingClientRect();
        popEl.style.visibility = 'hidden';
        popEl.style.left = '0px';
        popEl.style.top = '0px';

        var popW = popEl.offsetWidth || 300;
        var popH = popEl.offsetHeight || 160;
        var vw = window.innerWidth;
        var vh = window.innerHeight;

        var left = rect.left + (rect.width / 2) - (popW / 2);
        left = Math.max(margin, Math.min(left, vw - popW - margin));

        var top;
        if (rect.bottom + 8 + popH <= vh - margin) {
            top = rect.bottom + 8;
        } else if (rect.top - 8 - popH >= margin) {
            top = rect.top - 8 - popH;
        } else {
            top = Math.max(margin, Math.min(rect.bottom + 8, vh - popH - margin));
        }

        popEl.style.left = Math.round(left) + 'px';
        popEl.style.top = Math.round(top) + 'px';
        popEl.style.visibility = 'visible';
    }

    function openPopover(triggerEl) {
        var raw = triggerEl.getAttribute('data-cal-payload');
        if (!raw) return;
        var data;
        try { data = JSON.parse(raw); } catch (err) { return; }

        if (activeTrigger === triggerEl && popover) {
            closePopover(false);
            return;
        }
        closePopover(false);

        var itemsHtml = '';
        (data.birthdays || []).forEach(function (b) {
            itemsHtml +=
                '<div class="dash-cal-popover__item">' +
                    '<i class="fa-solid fa-cake-candles dash-cal-ico--bday" style="margin-top:2px;" aria-hidden="true"></i>' +
                    '<div>' +
                        '<div class="dash-cal-popover__item-title">' + escHtml(b.title) + '</div>' +
                        '<div class="dash-cal-popover__item-sub">Cumpleaños · ' + escHtml(b.detail) + '</div>' +
                    '</div>' +
                '</div>';
        });
        (data.expiries || []).forEach(function (ex) {
            var href = ex.url ? (basePath + ex.url) : '';
            var tagOpen = href ? '<a href="' + escHtml(href) + '" class="dash-cal-popover__item">' : '<div class="dash-cal-popover__item">';
            var tagClose = href ? '</a>' : '</div>';
            itemsHtml +=
                tagOpen +
                    '<i class="fa-solid fa-triangle-exclamation dash-cal-ico--exp" style="margin-top:2px;" aria-hidden="true"></i>' +
                    '<div>' +
                        '<div class="dash-cal-popover__item-title">' + escHtml(ex.title) + '</div>' +
                        '<div class="dash-cal-popover__item-sub">' + escHtml(ex.detail) + (href ? ' · Ver →' : '') + '</div>' +
                    '</div>' +
                tagClose;
        });

        popover = document.createElement('div');
        popover.className = 'dash-cal-popover';
        popover.setAttribute('role', 'dialog');
        popover.setAttribute('aria-label', 'Detalle del día ' + (data.date_ar || ''));
        popover.innerHTML =
            '<div class="dash-cal-popover__head">' +
                '<h3 class="dash-cal-popover__title">' + escHtml((data.day_name || '') + ' ' + (data.date_ar || '')) + (data.is_today ? ' (Hoy)' : '') + '</h3>' +
                '<button type="button" class="dash-cal-popover__close" aria-label="Cerrar detalle">&times;</button>' +
            '</div>' +
            '<div class="dash-cal-popover__list">' + itemsHtml + '</div>';

        document.body.appendChild(popover);
        activeTrigger = triggerEl;
        triggerEl.setAttribute('aria-expanded', 'true');
        positionPopover(triggerEl, popover);

        var closeBtn = popover.querySelector('.dash-cal-popover__close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                closePopover(true);
            });
        }
    }

    track.addEventListener('click', function (e) {
        var btn = e.target.closest('button.dash-cal-day[data-cal-payload]');
        if (!btn) return;
        e.stopPropagation();
        openPopover(btn);
    });

    document.addEventListener('click', function (e) {
        if (!popover) return;
        if (popover.contains(e.target) || e.target.closest('button.dash-cal-day[data-cal-payload]')) return;
        closePopover(false);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && popover) {
            closePopover(true);
        }
    });

    window.addEventListener('resize', function () {
        if (popover && activeTrigger) {
            positionPopover(activeTrigger, popover);
        }
    });

    track.addEventListener('scroll', function () {
        if (popover) closePopover(false);
    });
})();
</script>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
