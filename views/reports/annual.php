<?php
$templateKey = $templateKey ?? AnnualReportAI::normalizeTemplate($report['tipo_plantilla'] ?? null);
$month = $month ?? (int)($report['periodo_mes'] ?? 0);
$templatesCatalog = $templatesCatalog ?? AnnualReportAI::TEMPLATES;
$templateMeta = $templateMeta ?? ($templatesCatalog[$templateKey] ?? $templatesCatalog['memoria_anual_dgpjrp']);
$communityGlossary = $communityGlossary ?? AnnualReportAI::COMMUNITY_GLOSSARY;
$monthNames = $monthNames ?? AnnualReportAI::MONTH_NAMES;
$policiesSummary = $policiesSummary ?? ['policies' => [], 'alert_days' => 15, 'expired_count' => 0, 'expiring_count' => 0, 'missing_coverages' => []];
$complementary = $complementary ?? [];
$checklistWarnings = $checklistWarnings ?? [];
$yearDocuments = $yearDocuments ?? [];
$activeIaModel = $activeIaModel ?? '';
$ollamaStatus = $ollamaStatus ?? ['online' => false, 'installed' => [], 'models' => [], 'error' => ''];
$usedFallbackNotice = $usedFallbackNotice ?? false;
$periodLabel = AnnualReportAI::formatPeriodLabel((int)$year, $templateKey, $month);
$reportRouteBase = str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/redactor-asistente') ? '/redactor-asistente' : (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/secretario-redactor') ? '/secretario-redactor' : '/memoria-anual');

$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Redactor Asistente';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Redactor Asistente — S.G.I.E.L.</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body style="background: #F8F9FA; min-height: 100vh; margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;"><main style="max-width: 1100px; margin: 2rem auto; padding: 0 1rem;">
<h1 style="color: #1E4D2B; font-weight: 800; font-size: 1.6rem; margin-top: 0; margin-bottom: 0.5rem;">Redactor Asistente <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Redactor Asistente"></i><span class="sgiel-tooltip-content">Genera borradores con Ollama local (o fallback offline) usando métricas anonimizadas de toda la base de datos (Ley N° 25.326). Requiere revisión humana antes de exportar PDF oficial.</span></span></h1><a href="<?= escape(BASE_PATH) ?>/" style="color: #4A235A; text-decoration: none; font-weight: 600; font-size: 0.9rem;">&larr; Volver al Inicio</a>
<?php } ?>

<style>
.annual-step-badge {
    display: inline-flex; align-items: center; justify-content: center;
    width: 1.65rem; height: 1.65rem; border-radius: 9999px;
    background: var(--primary); color: #ffffff; font-size: 0.82rem; font-weight: 800; flex-shrink: 0;
}
[data-theme="dark"] .annual-step-badge, body.dark-mode .annual-step-badge {
    background: var(--accent); color: #0f172a;
}
.annual-grid-form {
    display: grid; grid-template-columns: 1fr; gap: 1rem; align-items: end;
}
@media (min-width: 720px) {
    .annual-grid-form { grid-template-columns: 150px 1fr 180px auto; }
    .annual-span-2 { grid-column: span 2; }
}
.annual-voice-box {
    background: var(--surface-alt); border: 1px solid var(--border); border-radius: 8px;
    padding: 0.75rem 0.95rem; margin-bottom: 0.85rem;
}
.annual-voice-row {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;
}
.annual-voice-controls {
    display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-top: 0.6rem;
}
@media print {
    body * { visibility: hidden !important; }
    #sgiel-a4-print-sheet, #sgiel-a4-print-sheet * { visibility: visible !important; }
    #sgiel-a4-print-sheet {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 1.2cm !important;
        background: #ffffff !important;
        color: #111827 !important;
        box-shadow: none !important;
        border: none !important;
    }
}
</style>

<div id="sgiel-m12-root">
    <!-- Indicador de Motor IA y Arquitectura Nivel 1/2 -->
    <div class="" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; background: linear-gradient(120deg, #1E4D2B 0%, #3b1c47 100%); color: #ffffff; border-radius: 10px; padding: 0.85rem 1.25rem; margin-bottom: 1.25rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08);">
        <div style="display: flex; align-items: center; gap: 0.65rem;">
            <i class="fa-solid fa-shield-halved text-amber-300" style="color: #fde047; font-size: 1.15rem;"></i>
            <div>
                <div style="font-weight: 800; font-size: 0.95rem;">Redactor Asistente — Nivel 1 Activo</div>
                <div class="" style="font-size: 0.78rem; color: rgba(255,255,255,0.88);">Informes EBY, Memorias Anuales, Actas y Circulares DGPJRP · Privacidad estricta Ley N° 25.326 (sin PII)</div>
            </div>
        </div>
        <div style="display: flex; flex-wrap: wrap; gap: 0.45rem; align-items: center;">
            <?php if ($activeIaModel !== ''): ?>
                <span class="annual-badge" style="display: inline-flex; align-items: center; gap: 0.35rem; background: rgba(134,239,172,0.16); border: 1px solid rgba(134,239,172,0.45); border-radius: 9999px; padding: 0.3rem 0.75rem; font-size: 0.78rem; font-weight: 800; color: #dcfce7;">
                    <i class="fa-solid fa-robot"></i> Modelo activo: <?= escape($activeIaModel) ?>
                </span>
            <?php endif; ?>
            <?php if (!empty($ollamaStatus['online'])): ?>
                <span class="annual-badge" style="display: inline-flex; align-items: center; gap: 0.4rem; background: rgba(22,163,74,0.28); border: 1px solid rgba(134,239,172,0.6); border-radius: 9999px; padding: 0.3rem 0.85rem; font-size: 0.78rem; font-weight: 800; color: #dcfce7;">
                    <i class="fa-solid fa-circle-check" style="color: #86efac;"></i> Ollama Local Activo (<?= count($ollamaStatus['installed']) ?> modelo<?= count($ollamaStatus['installed']) === 1 ? '' : 's' ?>)
                </span>
            <?php else: ?>
                <span class="annual-badge" style="display: inline-flex; align-items: center; gap: 0.4rem; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.28); border-radius: 9999px; padding: 0.3rem 0.85rem; font-size: 0.78rem; font-weight: 700;">
                    <i class="fa-solid fa-microchip" style="color: #86efac;"></i> Motor IA: Ollama Local (Offline) | Arquitectura Multi-Proveedor lista (Fase 2)
                </span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($error !== ''): ?>
        <p class="alert alert-danger" role="alert" style="margin-bottom: 1.25rem;"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert <?= $usedFallbackNotice ? 'alert-warning annual-warning' : 'alert-success' ?>" role="status" style="margin-bottom: 1.25rem;"><?= escape($success) ?></p>
    <?php endif; ?>

    <!-- Paso 1: Selector de Ciclo, Plantilla Legal y Período -->
    <div class="sgiel-card" style="border-top: 5px solid var(--primary); margin-bottom: 1.5rem;">
        <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.9rem;">
            <span class="annual-step-badge">1</span>
            <h2 class="annual-main" style="margin: 0; font-size: 1.08rem; font-weight: 800; color: var(--primary);">Elegí el Período y Plantilla Institucional</h2>
        </div>
        <form method="get" action="<?= escape(BASE_PATH . $reportRouteBase) ?>" class="annual-grid-form">
            <label class="annual-main" style="margin: 0; display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.85rem; font-weight: 700; color: var(--text);">
                Ciclo / Año:
                <input type="number" name="anio" value="<?= (int)$year ?>" min="2020" max="2035" required style="margin: 0; padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: 6px; font-size: 0.92rem; background: var(--surface); color: var(--text);">
            </label>
            <label class="annual-main" style="margin: 0; display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.85rem; font-weight: 700; color: var(--text);">
                Plantilla Legal Oficial (6 Tipos):
                <select id="sel-plantilla-nav" name="plantilla" onchange="window.toggleMonthSelector(this)" style="margin: 0; padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: 6px; font-size: 0.92rem; background-color: var(--surface); color: var(--text); max-width: 100%;">
                    <?php foreach ($templatesCatalog as $tplKey => $tplInfo): ?>
                        <option value="<?= escape($tplKey) ?>"
                                data-periodicidad="<?= escape($tplInfo['periodicidad']) ?>"
                                data-desc="<?= escape((string)($tplInfo['descripcion'] ?? '')) ?>"
                                data-dest="<?= escape($tplInfo['destinatario']) ?>"
                                data-norm="<?= escape($tplInfo['normativa']) ?>"
                                <?= $templateKey === $tplKey ? 'selected' : '' ?>>
                            [<?= escape($tplInfo['periodicidad']) ?>] <?= escape($tplInfo['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="annual-main" id="wrap-mes-nav" style="margin: 0; display: <?= $templateMeta['periodicidad'] === 'Mensual' ? 'flex' : 'none' ?>; flex-direction: column; gap: 0.35rem; font-size: 0.85rem; font-weight: 700; color: var(--text);">
                Mes (Informes EBY):
                <select id="sel-mes-nav" name="mes" style="margin: 0; padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: 6px; font-size: 0.92rem; background-color: var(--surface); color: var(--text);">
                    <?php foreach ($monthNames as $mNum => $mLabel): ?>
                        <option value="<?= (int)$mNum ?>" <?= ($month > 0 ? $month : (int)date('n')) === $mNum ? 'selected' : '' ?>><?= escape($mLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn btn-secondary" style="margin: 0; padding: 0.6rem 1.25rem; border-radius: 6px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 0.45rem;">
                <i class="fa-solid fa-folder-open text-purple-600"></i> Cargar Período y Plantilla
            </button>
        </form>

        <div id="tpl-purpose-box" style="margin-top: 0.9rem; padding: 0.7rem 0.95rem; border-radius: 8px; background: var(--surface-alt); border: 1px solid var(--border); border-left: 4px solid var(--accent); font-size: 0.85rem; color: var(--text); line-height: 1.45;">
            <div><strong>¿Para qué sirve esta plantilla?</strong> <span id="tpl-purpose-desc"><?= escape((string)($templateMeta['descripcion'] ?? '')) ?></span></div>
            <div style="margin-top: 0.25rem; font-size: 0.8rem; color: var(--text-muted);">
                <strong>Destinatario:</strong> <span id="tpl-purpose-dest"><?= escape($templateMeta['destinatario']) ?></span> &bull;
                <strong>Normativa:</strong> <span id="tpl-purpose-norm"><?= escape($templateMeta['normativa']) ?></span>
            </div>
        </div>

        <details style="margin-top: 0.65rem; font-size: 0.82rem;">
            <summary style="cursor: pointer; font-weight: 700; color: var(--primary);">Ver guía rápida de las 6 plantillas</summary>
            <ul style="margin: 0.5rem 0 0; padding-left: 1.25rem; display: flex; flex-direction: column; gap: 0.35rem; color: var(--text);">
                <?php foreach ($templatesCatalog as $tplInfo): ?>
                    <li><strong>[<?= escape($tplInfo['periodicidad']) ?>] <?= escape($tplInfo['short_label']) ?>:</strong> <?= escape((string)($tplInfo['descripcion'] ?? '')) ?></li>
                <?php endforeach; ?>
            </ul>
        </details>

        <?php if (!empty($yearDocuments)): ?>
        <div class="annual-help" style="margin-top: 0.85rem; padding-top: 0.75rem; border-top: 1px dashed var(--border); display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; justify-content: space-between; font-size: 0.82rem; color: var(--text-muted);">
            <div style="display: flex; flex-wrap: wrap; gap: 0.35rem; align-items: center;">
                <strong class="annual-main" style="color: var(--text);">Documentos <?= (int)$year ?>:</strong>
                <?php foreach ($yearDocuments as $yd):
                    $ydKey = AnnualReportAI::normalizeTemplate($yd['tipo_plantilla'] ?? null);
                    $ydMonth = (int)($yd['periodo_mes'] ?? 0);
                    $ydShort = $templatesCatalog[$ydKey]['short_label'] ?? $ydKey;
                    if ($ydMonth > 0 && isset($monthNames[$ydMonth])) {
                        $ydShort .= ' (' . $monthNames[$ydMonth] . ')';
                    }
                    $ydUrl = BASE_PATH . $reportRouteBase . '?anio=' . (int)$year . '&plantilla=' . urlencode($ydKey) . '&mes=' . $ydMonth;
                    $isCurrent = ($ydKey === $templateKey && $ydMonth === $month);
                ?>
                    <a class="annual-badge" href="<?= escape($ydUrl) ?>" style="text-decoration: none; padding: 0.2rem 0.55rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; border: 1px solid <?= $isCurrent ? '#1E4D2B' : 'var(--border)' ?>; background: <?= $isCurrent ? '#dcfce7' : 'var(--surface-alt)' ?>; color: <?= $isCurrent ? '#14532d' : 'var(--text)' ?>;">
                        <?= escape($ydShort) ?> &middot; <?= escape((string)$yd['estado_documento']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Indicadores KPI Horizontales -->
    <div style="margin-bottom: 1.5rem;">
        <h2 class="annual-main" style="color: var(--primary); font-size: 1.12rem; font-weight: 800; margin-top: 0; margin-bottom: 0.85rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-chart-line text-emerald-600"></i> Métricas Cuantitativas Anónimas (<?= escape($periodLabel) ?>)
        </h2>
        <div class="metrics-bar grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem;">
            <div class="metric-item" style="background: var(--surface); border-radius: 12px; border: 1.5px solid var(--border); border-top: 4px solid var(--primary); padding: 1.1rem; box-shadow: var(--shadow-sm);">
                <div style="font-size: 0.76rem; font-weight: 800; color: var(--text-muted); letter-spacing: 0.05em; text-transform: uppercase;"><i class="annual-help fa-solid fa-children text-green-600"></i> NIÑOS ATENDIDOS</div>
                <div class="annual-main metric-val" style="font-size: 1.75rem; font-weight: 900; color: var(--primary); margin-top: 0.4rem;"><?= (int)$metrics['infantes_matriculados'] ?></div>
                <div class="annual-help" style="font-size: 0.76rem; color: var(--text-muted); margin-top: 0.2rem;">Matrículas del ciclo <?= (int)$year ?></div>
            </div>
            <div class="metric-item" style="background: var(--surface); border-radius: 12px; border: 1.5px solid var(--border); border-top: 4px solid var(--accent); padding: 1.1rem; box-shadow: var(--shadow-sm);">
                <div style="font-size: 0.76rem; font-weight: 800; color: var(--text-muted); letter-spacing: 0.05em; text-transform: uppercase;"><i class="annual-help fa-solid fa-clock text-purple-600"></i> HORAS VOLUNTARIADO</div>
                <div class="annual-main metric-val" style="font-size: 1.75rem; font-weight: 900; color: var(--accent); margin-top: 0.4rem;"><?= number_format((float)$metrics['horas_voluntarias'], 1) ?> hs</div>
                <div class="annual-help" style="font-size: 0.76rem; color: var(--text-muted); margin-top: 0.2rem;">Jornadas computadas en el período</div>
            </div>
            <div class="metric-item" style="background: var(--surface); border-radius: 12px; border: 1.5px solid var(--border); border-top: 4px solid var(--primary); padding: 1.1rem; box-shadow: var(--shadow-sm);">
                <div style="font-size: 0.76rem; font-weight: 800; color: var(--text-muted); letter-spacing: 0.05em; text-transform: uppercase;"><i class="annual-help fa-solid fa-utensils text-green-600"></i> RACIONES COMEDOR</div>
                <div class="annual-main metric-val" style="font-size: 1.75rem; font-weight: 900; color: var(--primary); margin-top: 0.4rem;"><?= (int)$metrics['raciones_comedor'] ?></div>
                <div class="annual-help" style="font-size: 0.76rem; color: var(--text-muted); margin-top: 0.2rem;">Almuerzos servidos</div>
            </div>
            <div class="metric-item" style="background: var(--surface); border-radius: 12px; border: 1.5px solid var(--border); border-top: 4px solid #d97706; padding: 1.1rem; box-shadow: var(--shadow-sm);">
                <div style="font-size: 0.76rem; font-weight: 800; color: var(--text-muted); letter-spacing: 0.05em; text-transform: uppercase;"><i class="annual-help fa-solid fa-wheat-awn-circle-exclamation text-amber-500"></i> DIETAS ESPECIALES</div>
                <div class="annual-main metric-val" style="font-size: 1.75rem; font-weight: 900; color: #d97706; margin-top: 0.4rem;"><?= (int)$metrics['raciones_especiales'] ?></div>
                <div class="annual-help" style="font-size: 0.76rem; color: var(--text-muted); margin-top: 0.2rem;">Menús adaptados por alergias</div>
            </div>
        </div>

        <details style="margin-top: 1rem; background: var(--surface-alt); border: 1px solid var(--border); border-radius: 8px; padding: 0.65rem 0.9rem;">
            <summary style="cursor: pointer; font-weight: 700; font-size: 0.85rem; color: var(--primary);">
                <i class="fa-solid fa-database mr-1"></i> Ver indicadores completos de la base de datos disponibles para la redacción (anonimizados)
            </summary>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.65rem; margin-top: 0.75rem; font-size: 0.82rem; color: var(--text);">
                <div style="padding: 0.55rem 0.7rem; background: var(--surface); border: 1px solid var(--border); border-radius: 6px;">
                    <strong>Salas y Cupos:</strong> <?= (int)($metrics['espacios_activos'] ?? 0) ?> activas (<?= (int)($metrics['cupo_total_activo'] ?? 0) ?> cupos)<br>
                    <span style="color: var(--text-muted);">Sin sala: <?= (int)($metrics['infantes_sin_sala'] ?? 0) ?> · Espera FIFO: <?= (int)($metrics['lista_espera_pendiente'] ?? 0) ?></span>
                </div>
                <div style="padding: 0.55rem 0.7rem; background: var(--surface); border: 1px solid var(--border); border-radius: 6px;">
                    <strong>Asistencia en período:</strong> <?= escape((string)($metrics['presentismo_pct'] ?? 0)) ?>% presentismo<br>
                    <span style="color: var(--text-muted);"><?= (int)($metrics['asistencias_presentes'] ?? 0) ?>/<?= (int)($metrics['asistencias_totales'] ?? 0) ?> presentes · <?= (int)($metrics['retiros_anticipados'] ?? 0) ?> retiros</span>
                </div>
                <div style="padding: 0.55rem 0.7rem; background: var(--surface); border: 1px solid var(--border); border-radius: 6px;">
                    <strong>Salud Preventiva:</strong> <?= (int)($metrics['fichas_medicas'] ?? 0) ?> fichas · <?= (int)($metrics['derivaciones_caps23'] ?? 0) ?> CAPS 23<br>
                    <span style="color: var(--text-muted);">Vacunas: <?= (int)($metrics['vacunas_aplicadas'] ?? 0) ?> apl. / <?= (int)($metrics['vacunas_pendientes'] ?? 0) ?> pend. · Aptos: <?= (int)($metrics['aptos_vigentes'] ?? 0) ?> vig. / <?= (int)($metrics['aptos_vencidos'] ?? 0) ?> venc.</span>
                </div>
                <div style="padding: 0.55rem 0.7rem; background: var(--surface); border: 1px solid var(--border); border-radius: 6px;">
                    <strong>Equipo y Gestión:</strong> <?= (int)($metrics['voluntarios_activos'] ?? 0) ?> voluntarios · <?= (int)($metrics['coberturas_turno'] ?? 0) ?> coberturas<br>
                    <span style="color: var(--text-muted);">Obs. pedagógicas: <?= (int)($metrics['observaciones_pedagogicas'] ?? 0) ?> · Liquidaciones: <?= (int)($metrics['liquidaciones_emitidas'] ?? 0) ?></span>
                </div>
            </div>
        </details>
    </div>

    <!-- Checklist Legal Preventivo (No bloqueante) -->
    <?php if (!empty($checklistWarnings)): ?>
        <div class="annual-warning" style="background: rgba(245, 158, 11, 0.12); border: 1.5px solid rgba(245, 158, 11, 0.45); border-left: 5px solid #d97706; border-radius: 10px; padding: 1rem 1.25rem; margin-bottom: 1.5rem;">
            <div class="annual-main" style="font-weight: 800; font-size: 0.95rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.45rem;">
                <i class="fa-solid fa-triangle-exclamation"></i> Checklist Legal Preventivo (Verificaciones Previas No Bloqueantes)
            </div>
            <ul class="annual-help" style="margin: 0; padding-left: 1.25rem; font-size: 0.86rem; display: flex; flex-direction: column; gap: 0.35rem;">
                <?php foreach ($checklistWarnings as $warn): ?>
                    <li><strong><?= escape($warn['title']) ?>:</strong> <?= escape($warn['message']) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Generación disponible solamente antes de aprobación oficial o descarte -->
    <?php if (!$report || !in_array($report['estado_documento'], ['Descartado', 'Aprobado Oficial'], true)):
        $savedNotes = (string)($report['notas_crudas'] ?? '');
        $checkedDdjj = $report !== null && array_key_exists('incluir_ddjj_polizas', $report)
            ? ((int)$report['incluir_ddjj_polizas'] === 1)
            : (bool)$templateMeta['default_ddjj'];
        $checkedMetrics = $report !== null && array_key_exists('incluir_cuadros_estadisticos', $report)
            ? ((int)$report['incluir_cuadros_estadisticos'] === 1)
            : false;
    ?>
        <div style="background: var(--surface); border-radius: var(--radius-lg); border: 1.5px solid var(--border); border-top: 5px solid var(--primary); box-shadow: var(--shadow-sm); padding: 1.5rem 1.75rem; margin-bottom: 1.75rem;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
                <h2 class="annual-main" style="color: var(--primary); font-size: 1.15rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 0.6rem;">
                    <span class="annual-step-badge">2</span>
                    <span>Redacción Asistida con IA Local — <?= escape($templateMeta['short_label']) ?></span>
                </h2>
                <span class="annual-badge" style="font-size: 0.78rem; font-weight: 700; color: #4A235A; background: #f3e8ff; border: 1px solid #d8b4fe; padding: 0.22rem 0.65rem; border-radius: 9999px;">
                    Período: <?= escape($periodLabel) ?>
                </span>
            </div>

            <form method="post" action="<?= escape(BASE_PATH . $reportRouteBase) ?>/generar" style="margin-bottom: 0;">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <input type="hidden" name="anio" value="<?= (int)$year ?>">
                <input type="hidden" name="tipo_plantilla" value="<?= escape($templateKey) ?>">
                <input type="hidden" name="periodo_mes" value="<?= (int)$month ?>">

                <?php if ($templateMeta['needs_meeting']): ?>
                    <div style="background: var(--surface-alt); border: 1.5px solid var(--border); border-radius: 8px; padding: 1rem 1.25rem; margin-bottom: 1.15rem;">
                        <div class="annual-main" style="font-weight: 800; color: var(--accent); font-size: 0.9rem; margin-bottom: 0.65rem;">
                            <i class="fa-solid fa-gavel"></i> Datos Normativos de Reunión DGPJRP Misiones (Art. 9°, Disposición N° 25/2025)
                        </div>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.85rem; margin-bottom: 0.85rem;">
                            <label style="margin: 0; display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.82rem; font-weight: 700;">
                                Fecha de Reunión:
                                <input type="date" name="reunion_fecha" value="<?= escape((string)($complementary['reunion_fecha'] ?? '')) ?>" style="padding: 0.45rem 0.65rem; border: 1.5px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text);">
                            </label>
                            <label style="margin: 0; display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.82rem; font-weight: 700;">
                                Horario:
                                <input type="time" name="reunion_hora" value="<?= escape((string)($complementary['reunion_hora'] ?? '18:00')) ?>" style="padding: 0.45rem 0.65rem; border: 1.5px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text);">
                            </label>
                            <label class="annual-span-2" style="margin: 0; display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.82rem; font-weight: 700;">
                                Sede / Lugar / Modalidad:
                                <input type="text" name="reunion_lugar" value="<?= escape((string)($complementary['reunion_lugar'] ?? 'Sede Social Barrio A-4, Posadas, Misiones')) ?>" style="padding: 0.45rem 0.65rem; border: 1.5px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text);">
                            </label>
                        </div>
                        <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.65rem;">
                            Orden del Día:
                            <textarea name="orden_dia" rows="3" placeholder="1. Lectura de acta anterior...&#10;2. Aprobación Memoria Anual y Balance..." style="width: 100%; margin-top: 0.25rem; padding: 0.55rem; border: 1.5px solid var(--border); border-radius: 6px; font-size: 0.86rem; background: var(--surface); color: var(--text);"><?= escape((string)($complementary['orden_dia'] ?? '')) ?></textarea>
                        </label>
                        <?php if ($templateMeta['needs_attendees']): ?>
                            <label style="display: block; font-size: 0.82rem; font-weight: 700;">
                                Nómina de Asistentes / Cargos del Consejo de Administración (para Libro Rubricado):
                                <textarea name="nomina_asistentes" rows="2" placeholder="Presidencia, Secretaría, Tesorería, Vocales Titulares (evitar DNI personal en prompt IA)..." style="width: 100%; margin-top: 0.25rem; padding: 0.55rem; border: 1.5px solid var(--border); border-radius: 6px; font-size: 0.86rem; background: var(--surface); color: var(--text);"><?= escape((string)($complementary['nomina_asistentes'] ?? '')) ?></textarea>
                            </label>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="annual-voice-box">
                    <div class="annual-voice-row">
                        <label class="annual-main" for="txt-notas-crudas" style="font-weight: 800; font-size: 0.92rem; color: var(--text); margin: 0;">
                            Notas Crudas / Relato Libre del Período
                        </label>
                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <span id="voice-status" role="status" aria-live="polite" class="annual-help" style="font-size: 0.78rem; color: var(--text-muted);">Dictado inactivo.</span>
                            <button id="btn-voice-dictation" class="btn btn-secondary" type="button" onclick="window.toggleVoiceDictation()" style="margin: 0; display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.4rem 0.85rem; font-size: 0.8rem; font-weight: 700; border-radius: 6px; cursor: pointer;">
                                <i class="fa-solid fa-microphone" style="color: var(--accent);"></i> <span id="voice-btn-label">Dictar por voz (Micrófono)</span>
                                <span id="voice-btn-badge" class="annual-badge" style="background: #ede9fe; color: #5b21b6; font-size: 0.68rem; padding: 0.1rem 0.4rem; border-radius: 9999px;">es-AR</span>
                            </button>
                        </div>
                    </div>
                    <p id="voice-interim" aria-live="polite" style="margin: 0.35rem 0 0; font-size: 0.8rem; color: var(--accent); font-style: italic;"></p>
                    <details style="margin-top: 0.55rem; font-size: 0.8rem; color: var(--text-muted);">
                        <summary style="cursor: pointer; font-weight: 700; color: var(--primary);">Opciones de dictado por voz y diagnóstico</summary>
                        <div class="annual-voice-controls">
                            <label style="margin: 0; display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 600; color: var(--text);">
                                Modo:
                                <select id="voice-mode" style="margin: 0; padding: 0.32rem 0.55rem; border: 1.5px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text); font-size: 0.8rem;">
                                    <option value="browser">Dictado del navegador</option>
                                    <option value="local">Dictado local (en este equipo)</option>
                                </select>
                            </label>
                            <button type="button" id="voice-local-check" class="btn btn-secondary" style="margin: 0; padding: 0.35rem 0.7rem; font-size: 0.78rem; border-radius: 6px;">Comprobar español local</button>
                            <button type="button" id="voice-local-install" class="btn btn-secondary" style="margin: 0; padding: 0.35rem 0.7rem; font-size: 0.78rem; border-radius: 6px;" hidden>Solicitar descarga del modelo</button>
                        </div>
                        <p id="voice-local-status" role="status" style="margin: 0.45rem 0 0.25rem; font-size: 0.78rem;">Para usar dictado local, comprobá primero el español disponible.</p>
                        <p style="margin: 0.2rem 0; font-size: 0.76rem;">El dictado del navegador puede enviar audio o transcripciones al proveedor del navegador. También podés escribir o pegar notas.</p>
                        <p id="voice-diagnostic" style="margin: 0.2rem 0 0.45rem; font-size: 0.76rem;"></p>
                        <details id="voice-trace-details" style="margin-top: 0.35rem;">
                            <summary style="cursor: pointer; font-weight: 600;">Diagnóstico técnico del dictado</summary>
                            <p style="margin: 0.3rem 0; font-size: 0.74rem;">Solo eventos y códigos, sin audio ni palabras. El servicio de reconocimiento y su ubicación son desconocidos.</p>
                            <textarea id="voice-trace" readonly rows="6" style="width: 100%; padding: 0.5rem; border: 1px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text); font-family: monospace; font-size: 0.76rem;" aria-label="Diagnóstico del dictado"></textarea>
                            <button type="button" id="voice-copy" class="btn btn-secondary" style="margin-top: 0.35rem; padding: 0.3rem 0.65rem; font-size: 0.76rem; border-radius: 6px;">Copiar diagnóstico</button>
                            <span id="voice-copy-status" role="status" style="font-size: 0.76rem; margin-left: 0.35rem;"></span>
                        </details>
                    </details>
                </div>
                <textarea id="txt-notas-crudas" name="notas_crudas" rows="5" placeholder="Pegá o escribí aquí tu relato libre en notas sueltas sobre actividades de Semana 1 a 5, articulaciones con CAPS N° 23, INTA, NENI 2007, Escuela N° 809, tareas de desmalezamiento o resoluciones del período. Evitá ingresar nombres propios o DNI de infantes o tutores." style="width: 100%; padding: 0.75rem; border: 1.5px solid var(--border); border-radius: 8px; font-size: 0.9rem; line-height: 1.5; background: var(--surface); color: var(--text); margin-bottom: 1rem;"><?= escape($savedNotes) ?></textarea>

                <!-- Switches de Bloques Opcionales -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.75rem; margin-bottom: 1.15rem;">
                    <label style="display: flex; align-items: flex-start; gap: 0.55rem; padding: 0.75rem 0.9rem; border-radius: 8px; border: 1.5px solid var(--border); background: var(--surface-alt); cursor: pointer; font-size: 0.85rem; font-weight: 700;">
                        <input type="checkbox" name="incluir_ddjj_polizas" value="1" <?= $checkedDdjj ? 'checked' : '' ?> style="margin-top: 0.15rem;">
                        <span>Incluir DDJJ de Indemnidad y estado real de las 3 pólizas EBY (M10)</span>
                    </label>
                    <label style="display: flex; align-items: flex-start; gap: 0.55rem; padding: 0.75rem 0.9rem; border-radius: 8px; border: 1.5px solid var(--border); background: var(--surface-alt); cursor: pointer; font-size: 0.85rem; font-weight: 700;">
                        <input type="checkbox" name="incluir_cuadros_estadisticos" value="1" <?= $checkedMetrics ? 'checked' : '' ?> style="margin-top: 0.15rem;">
                        <span>Incluir Cuadros Estadísticos Operativos (Opcional)</span>
                    </label>
                </div>

                <!-- Referencia de Glosario Comunitario + Hook Evidencia EXIF (Colapsable para mantener el editor limpio) -->
                <details class="sgiel-callout" style="margin-bottom: 1.15rem;">
                    <summary style="cursor: pointer; font-weight: 700; font-size: 0.84rem; color: var(--primary); list-style: revert;">
                        <i class="fa-solid fa-book-open mr-1"></i> Ver Glosario Comunitario Barrio A-4 y opciones de Fase 2
                    </summary>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.9rem; margin-top: 0.85rem;">
                        <div style="border: 1px solid var(--border); border-radius: 8px; padding: 0.8rem 0.95rem; background: var(--surface);">
                            <div class="annual-main" style="font-size: 0.8rem; font-weight: 800; color: var(--primary); margin-bottom: 0.4rem;">
                                <i class="fa-solid fa-book-open mr-1"></i> Glosario Comunitario Barrio A-4
                            </div>
                            <ul class="annual-help" style="margin: 0; padding-left: 1rem; font-size: 0.76rem; color: var(--text-muted); line-height: 1.45;">
                                <?php foreach ($communityGlossary as $term => $desc): ?>
                                    <li><strong><?= escape($term) ?>:</strong> <?= escape($desc) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <div class="annual-surface" style="border: 1px dashed var(--border); border-radius: 8px; padding: 0.8rem 0.95rem; background: var(--surface);">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.4rem; margin-bottom: 0.4rem; flex-wrap: wrap;">
                                <span class="annual-main" style="font-size: 0.8rem; font-weight: 800; color: var(--text);">
                                    <i class="fa-solid fa-images text-sky-600 mr-1"></i> Evidencia Fotográfica Semanal (Auto-agrupamiento por Fecha EXIF)
                                </span>
                                <span class="badge badge-success">Activo (Semanas 1–5)</span>
                            </div>
                            <p class="annual-help" style="margin: 0; font-size: 0.76rem; color: var(--text-muted); line-height: 1.45;">
                                Clasifica automáticamente imágenes adjuntas por fecha EXIF <code>DateTimeOriginal</code> o fecha de carga (Semanas 1 a 5).
                                <?php if ($report && !empty($report['id_memoria'])): ?>
                                    <a href="<?= escape(BASE_PATH . $reportRouteBase) ?>/evidencias?id=<?= (int)$report['id_memoria'] ?>" style="font-weight: 700; color: var(--primary); text-decoration: underline;">Abrir Galería Semanal EXIF</a>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </details>

                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
                    <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 0.65rem;">
                        <button type="submit" class="btn btn-primary" style="margin: 0; padding: 0.7rem 1.45rem; font-weight: 700; font-size: 0.92rem; display: inline-flex; align-items: center; gap: 0.5rem;">
                            <i class="fa-solid fa-microchip"></i> <?= $report ? 'Regenerar Borrador con IA Local' : 'Generar Borrador Preliminar con IA Local' ?>
                        </button>
                        <?php if (!empty($ollamaStatus['online']) && !empty($ollamaStatus['installed'])): ?>
                            <label style="margin: 0; display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.82rem; font-weight: 700; color: var(--text);">
                                Modelo Ollama:
                                <select name="ia_modelo_override" style="margin: 0; padding: 0.45rem 0.65rem; border: 1.5px solid var(--border); border-radius: 6px; font-size: 0.84rem; background-color: var(--surface); color: var(--text);">
                                    <?php foreach ($ollamaStatus['installed'] as $inst):
                                        $mName = (string)$inst['name'];
                                    ?>
                                        <option value="<?= escape($mName) ?>" <?= $activeIaModel === $mName ? 'selected' : '' ?>><?= escape($mName) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        <?php endif; ?>
                    </div>
                    <span class="annual-help" style="font-size: 0.78rem; color: var(--text-muted);">
                        <?php if (!empty($ollamaStatus['online']) && empty($ollamaStatus['installed'])): ?>
                            Ollama está encendido pero sin modelos descargados (ejecutá <code>ollama pull llama3.2:3b</code>).
                        <?php elseif (empty($ollamaStatus['online'])): ?>
                            Si Ollama está apagado o excede el timeout parametrizado, se genera borrador determinístico offline sin error.
                        <?php else: ?>
                            Ollama listo en <code>127.0.0.1:11434</code>. Si el modelo tarda demasiado, genera borrador determinístico offline.
                        <?php endif; ?>
                    </span>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Revisión Humana, Barra Unificada de Salida y Aprobación Oficial -->
    <?php if ($report):
        $draftTextValue = $report['texto_final_editado'] ?: $report['borrador_generado_ollama'];
        $pdfDownloadUrl = BASE_PATH . $reportRouteBase . '/pdf?id=' . (int)$report['id_memoria'] . '&anio=' . (int)$year . '&plantilla=' . urlencode($templateKey) . '&mes=' . (int)$month;
    ?>
    <?php if ((int)($report['id_memoria'] ?? 0) > 0): ?>
        <div style="display: flex; flex-wrap: wrap; gap: 0.6rem; align-items: center; margin-bottom: 1rem;">
            <a href="<?= escape(BASE_PATH . $reportRouteBase) ?>/evidencias?id=<?= (int)$report['id_memoria'] ?>" class="btn btn-secondary" style="margin: 0; text-decoration: none; padding: 0.5rem 0.9rem; border-radius: 8px; font-size: 0.85rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem;">
                <i class="fa-solid fa-images text-sky-600"></i> Evidencias y Adjuntos
            </a>
            <a href="<?= escape(BASE_PATH . $reportRouteBase) ?>/incidencias?id=<?= (int)$report['id_memoria'] ?>" class="btn btn-secondary" style="margin: 0; text-decoration: none; padding: 0.5rem 0.9rem; border-radius: 8px; font-size: 0.85rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem;">
                <i class="fa-solid fa-shield-halved text-purple-600"></i> Incidencias de seguros
            </a>
        </div>
    <?php endif; ?>
        <?php if (in_array($report['estado_documento'], ['Borrador Preliminar', 'Aprobado Oficial'], true)): ?>
        <section aria-label="Incidencias seleccionadas" class="sgiel-card annual-surface" style="margin-bottom: 1.25rem; padding: 1rem 1.25rem;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.6rem; margin-bottom: 0.45rem;">
                <h2 class="annual-main" style="margin: 0; font-size: 0.98rem; font-weight: 800; color: var(--primary); display: flex; align-items: center; gap: 0.45rem;">
                    <i class="fa-solid fa-file-shield"></i> Incidencias seleccionadas
                </h2>
                <?php if ($report['estado_documento'] === 'Borrador Preliminar' && empty($incidentUnavailable)): ?>
                    <button id="incident-insert" type="button" class="btn btn-secondary" onclick="window.insertSelectedIncidents()" style="margin: 0; padding: 0.42rem 0.85rem; font-size: 0.8rem; font-weight: 700; border-radius: 6px; cursor: pointer;">
                        <i class="fa-solid fa-plus"></i> Incorporar incidencias seleccionadas
                    </button>
                <?php endif; ?>
            </div>
            <div id="incident-summaries" class="annual-main" style="white-space: pre-wrap; font-size: 0.86rem; color: var(--text);"><?= escape(implode("\n", $incidentSummaries ?? [])) ?></div>
            <p id="incident-status" role="status" class="annual-help" style="margin: 0.35rem 0 0; font-size: 0.8rem; color: var(--text-muted);"><?= !empty($incidentUnavailable) ? 'Incidencias no disponibles' : (empty($incidentSummaries) ? 'No hay incidencias seleccionadas' : '') ?></p>
        </section>
        <?php endif; ?>
        <div class="sgiel-card annual-surface" style="border-top: 5px solid var(--primary); margin-bottom: 1.75rem;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem;">
                <h2 class="annual-main" style="color: var(--primary); font-size: 1.15rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 0.6rem;">
                    <span class="annual-step-badge">3</span>
                    <span>Documento Institucional y Revisión Humana</span>
                </h2>
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <?php if ((int)($report['generado_fallback'] ?? 0) === 1): ?>
                        <span class="annual-badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700;">Fallback Offline</span>
                    <?php endif; ?>
                    <span class="annual-badge status-badge <?= $report['estado_documento'] === 'Aprobado Oficial' ? 'badge-approved' : 'badge-draft' ?>" style="display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.3rem 0.75rem; border-radius: 9999px; font-weight: 700; font-size: 0.85rem; <?= $report['estado_documento'] === 'Aprobado Oficial' ? 'background: #dcfce7; color: #15803d; border: 1px solid #86efac;' : ($report['estado_documento'] === 'Descartado' ? 'background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5;' : 'background: #fef9c3; color: #854d0e; border: 1px solid #fde047;') ?>">
                        <?= escape($report['estado_documento']) ?>
                    </span>
                </div>
            </div>

            <?php if ($report['estado_documento'] === 'Descartado'): ?>
                <div class="alert alert-danger" style="padding: 1.25rem; margin-bottom: 1.5rem;">
                    <p style="margin-top: 0; font-weight: 700;">Descartado el <span data-iso="<?= escape((string)$report['fecha_hora_descarte']) ?>" title="<?= escape((string)$report['fecha_hora_descarte']) ?>"><?= escape(format_datetime_ar((string)$report['fecha_hora_descarte'])) ?></span> por el usuario responsable #<?= (int)$report['descartado_por_directora'] ?>.</p>
                    <p style="margin-bottom: 0.5rem;"><strong>Motivo:</strong> <?= escape((string)$report['motivo_descarte']) ?></p>
                    <p style="font-size: 0.85rem; margin-bottom: 0;">El documento se conserva como registro histórico. No puede regenerarse ni aprobarse.</p>
                </div>
                <div class="annual-main annual-surface" style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 8px; padding: 1.75rem; font-family: Georgia, serif; line-height: 1.7; white-space: pre-wrap; color: var(--text);"><?= escape($draftTextValue) ?></div>

            <?php elseif ($report['estado_documento'] !== 'Aprobado Oficial'): ?>
                <!-- Formulario auxiliar sincronizado para Guardar Borrador sin duplicar el editor -->
                <?php if ($report['estado_documento'] === 'Borrador Preliminar' && $canDiscard): ?>
                    <form id="form-save-draft" method="post" action="<?= escape(BASE_PATH . $reportRouteBase) ?>/guardar" style="display: none;">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="anio" value="<?= (int)$year ?>">
                        <input type="hidden" name="id_memoria" value="<?= (int)$report['id_memoria'] ?>">
                        <input type="hidden" name="tipo_plantilla" value="<?= escape($templateKey) ?>">
                        <input type="hidden" name="periodo_mes" value="<?= (int)$month ?>">
                        <input type="hidden" name="snapshot" value="<?= escape(AnnualReportAI::discardSnapshot($report)) ?>">
                        <input type="hidden" id="txt-save-draft" name="texto_final" value="<?= escape($draftTextValue) ?>">
                    </form>
                <?php endif; ?>

                <!-- Editor Único de Revisión Humana y Barra de Salida Unificada -->
                <form id="form-approve-report" method="post" action="<?= escape(BASE_PATH . $reportRouteBase) ?>/aprobar" style="margin-bottom: 1.5rem;">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="anio" value="<?= (int)$year ?>">
                    <input type="hidden" name="id_memoria" value="<?= (int)$report['id_memoria'] ?>">
                    <input type="hidden" name="tipo_plantilla" value="<?= escape($templateKey) ?>">
                    <input type="hidden" name="periodo_mes" value="<?= (int)$month ?>">
                    <label class="annual-main" style="display: block; font-weight: 700; color: var(--primary); margin-bottom: 0.5rem;">Editor del Documento (Borrador y Versión Final A4):
                        <textarea id="txt-approve-final" name="texto_final" class="report-textarea watermark-ia" style="width: 100%; min-height: 290px; font-family: monospace; font-size: 0.94rem; line-height: 1.55; padding: 0.9rem; border: 1.5px solid var(--border); border-radius: 8px; background-color: var(--surface); color: var(--text);" oninput="window.syncReportDraftText(this.value, 'txt-save-draft')" required><?= escape($draftTextValue) ?></textarea>
                    </label>
                    <p class="annual-help" style="font-size: 0.8rem; color: var(--text-muted); margin: 0.35rem 0 0.85rem;">Podés editar libremente y usar <strong>Guardar Borrador</strong> las veces que necesites. Para emitir el PDF oficial tildá la declaración de revisión humana.</p>
                    <label class="annual-main" style="display: flex; align-items: flex-start; gap: 0.6rem; margin-top: 0.75rem; font-weight: 700; color: var(--accent); background: var(--surface-alt); border: 1.5px solid var(--border); border-radius: 8px; padding: 0.9rem 1.1rem; cursor: pointer;">
                        <input type="checkbox" id="chk-human-declaration" name="declaracion_revision_humana" value="1" required style="margin-top: 0.2rem; cursor: pointer;" onchange="var btn = document.getElementById('btn-approve-pdf'); if (btn) { btn.disabled = !this.checked; btn.style.opacity = this.checked ? '1' : '0.5'; btn.style.cursor = this.checked ? 'pointer' : 'not-allowed'; }">
                        <span>Declaro bajo juramento que revisé y validé humanamente el contenido de este documento institucional antes de aprobar su exportación definitiva a PDF.</span>
                    </label>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.65rem; align-items: center; margin-top: 1rem; padding-top: 0.85rem; border-top: 1px solid var(--border);">
                        <?php if ($report['estado_documento'] === 'Borrador Preliminar' && $canDiscard): ?>
                            <button type="submit" form="form-save-draft" onclick="var s=document.getElementById('txt-approve-final'); if(s) window.syncReportDraftText(s.value,'txt-save-draft');" class="btn btn-primary" style="margin: 0; padding: 0.68rem 1.2rem; font-weight: 700; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.4rem;">
                                <i class="fa-solid fa-floppy-disk"></i> Guardar Borrador
                            </button>
                        <?php endif; ?>
                        <button type="button" class="btn btn-secondary" onclick="window.previewDraftInModal()" style="margin: 0; padding: 0.68rem 1.15rem; font-weight: 700; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.4rem;">
                            <i class="fa-solid fa-eye text-purple-600"></i> Ver en Modal
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="window.printCurrentDraftA4()" style="margin: 0; padding: 0.68rem 1.15rem; font-weight: 700; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.4rem;">
                            <i class="fa-solid fa-print text-emerald-700"></i> Imprimir A4
                        </button>
                        <button type="submit" id="btn-approve-pdf" class="btn btn-accent" style="margin: 0; padding: 0.72rem 1.45rem; font-weight: 700; font-size: 0.96rem; border-radius: 8px; cursor: not-allowed; display: inline-flex; align-items: center; gap: 0.5rem; opacity: 0.5;" disabled>
                            <i class="fa-solid fa-stamp text-amber-300"></i> Aprobar y Descargar PDF
                        </button>
                    </div>
                </form>

                <!-- Descartar Borrador (CU-54) -->
                <?php if ($report['estado_documento'] === 'Borrador Preliminar' && $canDiscard): ?>
                    <details style="background: var(--surface-alt); border: 1.5px solid var(--border); border-radius: 8px; padding: 0.85rem 1.15rem;">
                        <summary class="annual-main" style="cursor: pointer; font-weight: 700; font-size: 0.86rem; color: var(--danger);">
                            <i class="fa-solid fa-trash-can"></i> Opciones de descarte del borrador
                        </summary>
                        <form method="post" action="<?= escape(BASE_PATH . $reportRouteBase) ?>/descartar" style="margin-top: 0.85rem;">
                            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                            <input type="hidden" name="anio" value="<?= (int)$year ?>">
                            <input type="hidden" name="id_memoria" value="<?= (int)$report['id_memoria'] ?>">
                            <input type="hidden" name="tipo_plantilla" value="<?= escape($templateKey) ?>">
                            <input type="hidden" name="periodo_mes" value="<?= (int)$month ?>">
                            <input type="hidden" name="snapshot" value="<?= escape(AnnualReportAI::discardSnapshot($report)) ?>">
                            <label class="annual-main" style="display: block; font-weight: 600; color: var(--text); margin-bottom: 0.5rem;">Motivo del descarte (obligatorio, hasta 255 caracteres):
                                <textarea name="motivo" maxlength="255" required style="width: 100%; min-height: 75px; padding: 0.55rem; border: 1.5px solid var(--border); border-radius: 6px; font-size: 0.9rem; background: var(--surface); color: var(--text);"></textarea>
                            </label>
                            <p class="annual-help" style="font-size: 0.82rem; color: var(--text-muted); margin: 0.4rem 0 0.75rem;">Se conserva el contenido almacenado. No podrá regenerarse ni aprobarse el descartado.</p>
                            <button type="submit" class="btn btn-danger" style="background: var(--surface); color: var(--danger); border: 1.5px solid var(--danger); padding: 0.5rem 1rem; border-radius: 6px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;">
                                <i class="fa-solid fa-trash-can"></i> Descartar Borrador
                            </button>
                        </form>
                    </details>
                <?php endif; ?>

            <?php else: ?>
                <!-- Estado Aprobado Oficial: Bloquea edición directa y habilita salida oficial + Reabrir documento aprobado -->
                <div class="alert alert-success annual-surface" style="margin-bottom: 1.25rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.85rem;">
                    <div class="annual-main" style="font-size: 0.9rem; font-weight: 600;">
                        <i class="fa-solid fa-check-double"></i> Aprobado oficialmente el
                        <span data-iso="<?= escape((string)$report['fecha_hora_aprobacion']) ?>" title="<?= escape((string)$report['fecha_hora_aprobacion']) ?>"><?= escape(format_datetime_ar((string)$report['fecha_hora_aprobacion'])) ?></span>
                        con revisión humana declarada. La edición directa está bloqueada hasta reapertura auditada.
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.55rem; align-items: center;">
                        <a href="<?= escape($pdfDownloadUrl) ?>" data-pdf-modal data-pdf-title="<?= escape($templateMeta['short_label'] . ' ' . $year) ?>" class="btn btn-secondary" style="margin: 0; text-decoration: none; padding: 0.55rem 0.95rem; border-radius: 6px; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem;">
                            <i class="fa-solid fa-eye text-purple-600"></i> Ver en Modal
                        </a>
                        <button type="button" class="btn btn-secondary" onclick="window.printCurrentDraftA4()" style="margin: 0; padding: 0.55rem 0.95rem; border-radius: 6px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;">
                            <i class="fa-solid fa-print text-emerald-700"></i> Imprimir A4
                        </button>
                        <a href="<?= escape($pdfDownloadUrl . '&download=1') ?>" class="btn btn-accent" style="margin: 0; text-decoration: none; background: #4A235A; color: #ffffff; padding: 0.55rem 1rem; border-radius: 6px; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem;">
                            <i class="fa-solid fa-file-pdf"></i> Descargar PDF Oficial
                        </a>
                        <?php if ($canDiscard && ($historyError ?? '') === ''): ?>
                            <button type="button"
                                    id="btn-reopen-approved"
                                    class="btn btn-secondary"
                                    style="margin: 0; background: #fffbeb; color: #92400e; border: 1.5px solid #d97706; padding: 0.55rem 1rem; border-radius: 6px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;"
                                    data-id="<?= (int)$report['id_memoria'] ?>"
                                    data-anio="<?= (int)$year ?>"
                                    data-plantilla="<?= escape($templateKey) ?>"
                                    data-mes="<?= (int)$month ?>"
                                    data-snapshot="<?= escape(AnnualReportAI::discardSnapshot($report)) ?>"
                                    data-title="<?= escape($templateMeta['short_label'] . ' — ' . $periodLabel) ?>"
                                    onclick="window.openReopenApprovedModal(this)">
                                <i class="fa-solid fa-rotate-left"></i> Reabrir documento aprobado
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Vista Previa Tipo Hoja Institucional A4 -->
                <div id="sgiel-a4-print-sheet" style="background: var(--surface); border: 1.5px solid var(--border); border-radius: 8px; padding: 2.25rem 2.75rem; box-shadow: var(--shadow-sm); max-width: 850px; margin: 1.25rem auto; font-family: Georgia, 'Times New Roman', serif;">
                    <div style="text-align: center; border-bottom: 2px solid var(--primary); padding-bottom: 1.15rem; margin-bottom: 1.5rem;">
                        <div class="annual-main" style="font-size: 0.85rem; font-weight: 700; color: var(--primary); letter-spacing: 0.08em; text-transform: uppercase;">Fundación "Esperanza de Luz" &middot; Jardín Maternal "Rayito de Luz" &middot; Barrio A-4, Posadas, Misiones &middot; Personería Jurídica A-3288</div>
                        <h3 class="annual-main" style="margin: 0.5rem 0 0.25rem; font-size: 1.25rem; color: var(--text); font-family: inherit;"><?= escape(mb_strtoupper($templateMeta['pdf_title'], 'UTF-8')) ?></h3>
                        <div class="annual-help" style="font-size: 0.92rem; color: var(--text-muted); font-style: italic;"><?= escape($periodLabel) ?> &middot; Folio Oficial</div>
                    </div>
                    <div class="annual-main" style="white-space: pre-wrap; font-size: 0.98rem; line-height: 1.75; color: var(--text); text-align: justify;"><?= escape($report['texto_final_editado']) ?></div>
                    <div class="annual-help" style="margin-top: 2.25rem; padding-top: 0.85rem; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; color: var(--text-muted);">
                        <div>Resguardado bajo confidencialidad Ley Nacional N° 25.326 &middot; Revisión humana obligatoria verificada</div>
                        <div style="font-weight: 700; color: var(--primary);"><i class="fa-solid fa-stamp"></i> Documento Institucional Foliado</div>

[55 more lines in file. Use offset=451 to continue.]
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Printable Draft Mirror when in Borrador Preliminar -->
    <?php if ($report && $report['estado_documento'] !== 'Aprobado Oficial'): ?>
        <div id="sgiel-a4-print-sheet" style="display: none;">
            <div style="text-align: center; border-bottom: 2px solid #1E4D2B; padding-bottom: 12px; margin-bottom: 18px;">
                <div class="" style="font-size: 11px; font-weight: bold; color: #1E4D2B;">FUNDACIÓN "ESPERANZA DE LUZ" · JARDÍN MATERNAL "RAYITO DE LUZ" · BARRIO A-4, POSADAS, MISIONES · PERSONERÍA JURÍDICA A-3288</div>
                <h2 class="" style="margin: 8px 0 4px; font-size: 16px; color: #111827;"><?= escape(mb_strtoupper($templateMeta['pdf_title'], 'UTF-8')) ?></h2>
                <div class="" style="font-size: 12px; color: #475569;"><?= escape($periodLabel) ?> · BORRADOR PRELIMINAR PARA REVISIÓN HUMANA</div>
            </div>
            <div id="sgiel-print-draft-body" style="white-space: pre-wrap; font-family: Georgia, serif; font-size: 12pt; line-height: 1.65;"><?= escape($report['texto_final_editado'] ?: $report['borrador_generado_ollama']) ?></div>
            <div class="" style="margin-top: 24px; padding-top: 8px; border-top: 1px solid #cbd5e1; font-size: 10px; color: #475569;">Documento sujeto a validación humana obligatoria · Confidencialidad Ley Nacional N° 25.326</div>
        </div>
    <?php endif; ?>

    <?php if ($canDiscard): ?>
        <section style="background: var(--surface); border: 1.5px solid var(--border); border-radius: 10px; padding: 1.25rem 1.5rem; margin-bottom: 1.75rem;">
            <h2 class="annual-main" style="margin-top: 0; font-size: 1.1rem; color: var(--primary); font-weight: 800;">Copias oficiales anteriores</h2>
            <?php if (($historyError ?? '') !== ''): ?>
                <p role="alert"><?= escape($historyError) ?></p>
            <?php elseif (empty($history)): ?>
                <p class="annual-help" style="margin-bottom: 0; color: var(--text-muted); font-size: 0.9rem;">No hay copias oficiales anteriores.</p>
            <?php else: ?>
                <ul style="margin-bottom: 0; padding-left: 1.25rem; font-size: 0.88rem; display: flex; flex-direction: column; gap: 0.4rem;">
                    <?php foreach ($history as $version): ?>
                        <li>Versión <?= (int)$version['version'] ?> — reapertura <?= escape($version['reopened_at']) ?> por usuario #<?= (int)$version['actor_id'] ?>. Motivo: <?= escape($version['reason']) ?>
                            <a href="<?= escape(BASE_PATH . $reportRouteBase . '/version/pdf?id=' . (int)$version['id']) ?>" data-pdf-modal data-pdf-title="Copia Oficial Anterior PDF (<?= escape((string)$version['year']) ?>)" style="margin-left: 0.35rem; font-weight: 700;">Descargar copia oficial anterior PDF</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- Escalabilidad Nivel 2: Colapsado por defecto para mantener la vista despejada -->
    <details class="sgiel-card" style="margin-bottom: 1.5rem;">
        <summary style="cursor: pointer; font-weight: 800; font-size: 0.9rem; color: var(--primary); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            <span><i class="fa-solid fa-layer-group mr-1"></i> Extensiones preparadas para Fase 2</span>
            <span class="badge badge-purple">Arquitectura Modular</span>
        </summary>
        <div class="annual-help" style="padding-top: 0.9rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 0.85rem; font-size: 0.82rem; color: var(--text-muted);">
            <div style="border: 1px solid var(--border); border-radius: 8px; padding: 0.75rem;">
                <strong style="color: var(--text); display: block; margin-bottom: 0.25rem;"><i class="fa-solid fa-microphone text-purple-600 mr-1"></i> Dictado por Voz es-AR (Activo)</strong>
                Web Speech API conectado directamente al campo Notas Crudas.
            </div>
            <div style="border: 1px solid var(--border); border-radius: 8px; padding: 0.75rem;">
                <strong style="color: var(--text); display: block; margin-bottom: 0.25rem;"><i class="fa-solid fa-camera text-sky-600 mr-1"></i> Galería Semanal EXIF (Activo)</strong>
                Auto-agrupamiento de evidencia fotográfica por Semana 1–5 según metadato EXIF en Evidencias.
            </div>
            <div style="border: 1px solid var(--border); border-radius: 8px; padding: 0.75rem;">
                <strong style="color: var(--text); display: block; margin-bottom: 0.25rem;"><i class="fa-solid fa-network-wired text-emerald-700 mr-1"></i> Proveedor IA Híbrido</strong>
                Motor actual Ollama Local offline con capa desacoplada lista para multimodelos autorizados.
            </div>
        </div>
    </details>
</div>

<script>
window.insertSelectedIncidents = function() {
    var editor = document.getElementById('txt-approve-final');
    var summariesEl = document.getElementById('incident-summaries');
    var status = document.getElementById('incident-status');
    if (!editor || !summariesEl || !status) return;
    var summaries = summariesEl.textContent;
    var start = '--- INICIO INCIDENCIAS SELECCIONADAS ---';
    var end = '--- FIN INCIDENCIAS SELECCIONADAS ---';
    if (editor.value.includes(start) || editor.value.includes(end)) {
        status.textContent = 'Ya hay una sección de incidencias; revisala en el borrador';
    } else if (!summaries.trim()) {
        status.textContent = 'No hay incidencias seleccionadas';
    } else {
        editor.value += (editor.value ? '\n\n' : '') + start + '\n' + summaries + '\n' + end;
        window.syncReportDraftText(editor.value, 'txt-save-draft');
        status.textContent = 'Incidencias agregadas al borrador; revisá y guardá los cambios.';
    }
};
window.toggleMonthSelector = function(sel) {
    var opt = sel && sel.options ? sel.options[sel.selectedIndex] : null;
    if (!opt) return;
    var wrap = document.getElementById('wrap-mes-nav');
    if (wrap) {
        wrap.style.display = (opt.getAttribute('data-periodicidad') === 'Mensual') ? 'flex' : 'none';
    }
    var descEl = document.getElementById('tpl-purpose-desc');
    var destEl = document.getElementById('tpl-purpose-dest');
    var normEl = document.getElementById('tpl-purpose-norm');
    if (descEl) descEl.textContent = opt.getAttribute('data-desc') || '';
    if (destEl) destEl.textContent = opt.getAttribute('data-dest') || '';
    if (normEl) normEl.textContent = opt.getAttribute('data-norm') || '';
};

window.syncReportDraftText = function(val, targetId) {
    var target = document.getElementById(targetId);
    if (target && target.value !== val) {
        target.value = val;
    }
    var printMirror = document.getElementById('sgiel-print-draft-body');
    if (printMirror) {
        printMirror.textContent = val;
    }
};

window._sgielVoiceRec = null;
window._sgielVoiceActive = false;
(function() {
    var output = document.getElementById('voice-trace'), details = document.getElementById('voice-trace-details'), copyBtn = document.getElementById('voice-copy');
    if (!output || !details || !copyBtn) return;
    copyBtn.addEventListener('click', async function() {
        try {
            if (!navigator.clipboard || !navigator.clipboard.writeText) throw new Error();
            await navigator.clipboard.writeText(output.value);
            document.getElementById('voice-copy-status').textContent = ' Copiado.';
        } catch (e) {
            output.focus(); output.select();
            document.getElementById('voice-copy-status').textContent = ' Seleccionado: copiá el texto manualmente.';
        }
    });
})();
(function() {
    var mode = document.getElementById('voice-mode'), check = document.getElementById('voice-local-check');
    var install = document.getElementById('voice-local-install'), info = document.getElementById('voice-local-status');
    window._sgielLocalLanguage = '';
    if (!mode || !check || !install || !info) return;
    var candidate = '', generation = 0;
    function clear() { window._sgielLocalLanguage = ''; candidate = ''; install.hidden = true; }
    mode.addEventListener('change', function() {
        generation++; clear();
        if (window._sgielVoiceActive) window.toggleVoiceDictation();
        info.textContent = mode.value === 'local' ? 'Comprobá español local antes de iniciar.' : 'Dictado del navegador seleccionado.';
    });
    check.addEventListener('click', async function() {
        var id = ++generation, SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        clear();
        if (window._sgielVoiceActive) window.toggleVoiceDictation();
        mode.value = 'local';
        var instance;
        try { if (SR) instance = new SR(); } catch (e) {}
        var hasLocal = !!instance && 'processLocally' in instance;
        var hasAvailable = !!SR && typeof SR.available === 'function';
        var hasInstall = !!SR && typeof SR.install === 'function';
        var diagnostic = ' available: ' + (hasAvailable ? 'sí' : 'no') + ', install: ' + (hasInstall ? 'sí' : 'no') + ', processLocally: ' + (hasLocal ? 'sí' : 'no') + '. Podés informar estas capacidades y la versión de tu navegador (por ejemplo Brave).';
        if (!hasLocal || !hasAvailable) { info.textContent = 'El navegador no ofrece la comprobación de dictado local. Podés escribir manualmente.' + diagnostic; return; }
        info.textContent = 'Comprobando español local…';
        try {
            var languages = ['es-AR', 'es-ES', 'es-US'], pending = '';
            for (var i = 0; i < languages.length; i++) {
                var lang = languages[i], result = await SR.available({langs:[lang], processLocally:true});
                if (id !== generation) return;
                if (result === 'available') { window._sgielLocalLanguage = lang; info.textContent = 'Dictado local preparado. Idioma: ' + lang + '. Iniciá con el botón de micrófono.'; return; }
                if (!pending && (result === 'downloadable' || result === 'downloading')) pending = lang + ':' + result;
            }
            if (pending) {
                var parts = pending.split(':'); candidate = parts[0];
                info.textContent = 'Idioma ' + candidate + ': ' + (parts[1] === 'downloading' ? 'el modelo se está descargando; comprobá de nuevo al finalizar.' : 'necesita un modelo grande; el navegador puede solicitar consentimiento. La descarga puede rondar 700 MB, pero varía según navegador y modelo.') + (hasInstall ? '' : ' Este navegador no ofrece instalación mediante esta API.') + diagnostic;
                install.hidden = parts[1] !== 'downloadable' || !hasInstall;
            } else info.textContent = 'No hay modelo español local disponible. Podés escribir manualmente.' + diagnostic;
        } catch (e) { if (id === generation) info.textContent = 'No se pudo comprobar español local. Reintentá o escribí manualmente.' + diagnostic; }
    });
    install.addEventListener('click', function() {
        var SR = window.SpeechRecognition || window.webkitSpeechRecognition, lang = candidate, id = ++generation;
        install.hidden = true; window._sgielLocalLanguage = '';
        if (!lang || !SR || typeof SR.install !== 'function') return;
        info.textContent = 'Solicitud enviada al navegador; esperá su diálogo y la descarga.';
        try {
            Promise.resolve(SR.install({langs:[lang], processLocally:true})).then(function(ok) {
                if (id !== generation) return;
                info.textContent = ok ? 'Solicitud completada. Comprobá español local nuevamente antes de iniciar.' : 'El modelo no se instaló. Podés reintentar la comprobación o escribir.';
            }, function() { if (id === generation) info.textContent = 'Falló la solicitud del modelo. Podés reintentar la comprobación o escribir.'; });
        } catch (e) { info.textContent = 'Falló la solicitud del modelo. Podés reintentar la comprobación o escribir.'; }
    });
})();
window.toggleVoiceDictation = function() {
    var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
    var textarea = document.getElementById('txt-notas-crudas');
    var btn = document.getElementById('btn-voice-dictation');
    var label = document.getElementById('voice-btn-label');
    var badge = document.getElementById('voice-btn-badge');

    document.getElementById('voice-diagnostic').textContent = 'Reconocimiento ' + (SpeechRec ? 'disponible' : 'no disponible') + '. Contexto seguro: ' + (window.isSecureContext ? 'sí' : 'no') + '. Origen: ' + window.location.origin;
    if (!SpeechRec) {
        var unavailable = document.getElementById('voice-trace');
        unavailable.value = 'API disponible: no\nContexto seguro: ' + (window.isSecureContext ? 'sí' : 'no');
        document.getElementById('voice-trace-details').open = true;
        document.getElementById('voice-status').textContent = 'Reconocimiento no disponible en este navegador. Podés escribir o pegar notas.';
        window.openVoiceHookModal();
        return;
    }

    var status = document.getElementById('voice-status'), interim = document.getElementById('voice-interim');
    if (window._sgielVoiceActive && window._sgielVoiceRec) {
        var previous = window._sgielVoiceRec;
        window._sgielVoiceRec = null; window._sgielVoiceActive = false;
        label.textContent = 'Dictar por voz (Micrófono)'; badge.textContent = 'es-AR';
        interim.textContent = ''; status.textContent = 'Dictado detenido. Podés reintentar o escribir.';
        try { previous.abort ? previous.abort() : previous.stop(); } catch (e) {}
        return;
    }
    var localMode = document.getElementById('voice-mode').value === 'local';
    if (localMode && !window._sgielLocalLanguage) { status.textContent = 'Comprobá español local antes de iniciar; podés escribir manualmente.'; return; }
    var rec = new SpeechRec(), finalIndexes = {}, gotFinal = false, timer;
    if (localMode) {
        try { if (!('processLocally' in rec)) throw new Error(); rec.processLocally = true; if (rec.processLocally !== true) throw new Error(); }
        catch (e) { window._sgielLocalLanguage = ''; status.textContent = 'No se pudo activar el dictado local. Comprobá de nuevo o escribí.'; return; }
    }
    rec.lang = localMode ? window._sgielLocalLanguage : 'es-AR'; rec.continuous = true; rec.interimResults = true;
    var traceOutput = document.getElementById('voice-trace'), traceDetails = document.getElementById('voice-trace-details');
    var traceStart = Date.now(), events = [], permission = 'desconocido', sawResult = false;
    window._sgielVoiceTrace = rec;
    var local = 'processLocally' in rec ? String(rec.processLocally) : 'no soportado';
    function renderTrace() {
        traceOutput.value = 'API disponible: sí\nContexto seguro: ' + (window.isSecureContext ? 'sí' : 'no') +
            '\nIdioma: ' + rec.lang + '\nprocessLocally efectivo: ' + local + '\nPermiso micrófono: ' + permission +
            '\nServicio de reconocimiento: desconocido\n' + events.join('\n');
    }
    function trace(name, extra) {
        if (window._sgielVoiceTrace !== rec) return;
        events.push(new Date().toISOString() + ' +' + (Date.now() - traceStart) + 'ms ' + name + (extra ? ' ' + extra : ''));
        if (events.length > 60) events.shift();
        renderTrace();
    }
    if (navigator.permissions && navigator.permissions.query) {
        try { navigator.permissions.query({name:'microphone'}).then(function(p) {
            if (window._sgielVoiceTrace === rec) { permission = p.state; renderTrace(); }
        }).catch(function() {}); } catch (e) {}
    }
    window._sgielVoiceRec = rec; window._sgielVoiceActive = true;
    label.textContent = 'Detener dictado'; badge.textContent = 'Iniciando';
    status.textContent = 'Iniciando dictado; esperando al navegador o permiso de micrófono.';
    interim.textContent = '';
    function current() { return window._sgielVoiceRec === rec; }
    renderTrace();
    function finish(message, abort) {
        if (!current()) return;
        clearTimeout(timer); window._sgielVoiceRec = null; window._sgielVoiceActive = false;
        label.textContent = 'Dictar por voz (Micrófono)'; badge.textContent = 'es-AR';
        interim.textContent = ''; status.textContent = message;
        if (abort) { try { rec.abort ? rec.abort() : rec.stop(); } catch (e) {} }
    }
    rec.onstart = function() { trace('start'); if (current()) { clearTimeout(timer); badge.textContent = 'Grabando'; status.textContent = 'Escuchando; hablá cerca del micrófono.'; } };
    rec.onaudiostart = function() { trace('audiostart'); if (current()) status.textContent = 'Audio iniciado; esperando voz.'; };
    rec.onaudioend = function() { trace('audioend'); };
    rec.onsoundstart = function() { trace('soundstart'); };
    rec.onsoundend = function() { trace('soundend'); };
    rec.onspeechstart = function() { trace('speechstart'); if (current()) status.textContent = 'Voz detectada; escuchando.'; };
    rec.onspeechend = function() { trace('speechend'); if (current()) status.textContent = 'Procesando reconocimiento.'; };
    rec.onnomatch = function() { trace('nomatch'); };
    rec.onresult = function(ev) {
        if (!current() || !textarea) return;
        sawResult = true;
        var flags = []; for (var j = 0; j < ev.results.length; j++) flags.push(!!ev.results[j].isFinal);
        trace('result', 'count=' + ev.results.length + ' final=' + flags.join(','));
        var preview = '';
        for (var i = ev.resultIndex; i < ev.results.length; i++) {
            var result = ev.results[i], text = result[0].transcript;
            if (result.isFinal && !finalIndexes[i]) {
                finalIndexes[i] = true; gotFinal = true;
                textarea.value = textarea.value ? textarea.value.replace(/\s+$/, '') + ' ' + text.trim() : text.trim();
            } else if (!result.isFinal) preview += text;
        }
        interim.textContent = preview ? 'Vista previa: ' + preview : '';
    };
    rec.onerror = function(ev) {
        var code = ev && ev.error || 'desconocido';
        trace('error', 'code=' + code); if (current()) traceDetails.open = true;
        var message = localMode ? 'Falló el dictado local (' + code + '). Podés comprobar de nuevo o escribir; no se cambió al dictado del navegador.' : code === 'network' ? 'Servicio de reconocimiento no disponible por red. Revisá la conexión o probá Chrome o Edge; podés escribir o reintentar.' :
            (code === 'not-allowed' || code === 'service-not-allowed') ? 'Permiso de micrófono o servicio denegado. Revisá los permisos del sitio en el navegador o escribí tus notas.' :
            code === 'no-speech' ? 'No se detectó voz. Podés reintentar o escribir.' : 'Error de reconocimiento (' + code + '). Podés reintentar o escribir.';
        finish(message, true);
    };
    rec.onend = function() { trace('end'); if (window._sgielVoiceTrace === rec && !sawResult) traceDetails.open = true; finish(gotFinal ? 'Dictado finalizado. Podés reintentar o escribir.' : 'Dictado finalizado sin texto reconocido. Podés reintentar o escribir.', false); };
    timer = setTimeout(function() { trace('timeout'); traceDetails.open = true; finish('No inició el reconocimiento. Revisá el permiso o reintentá; también podés escribir.', true); }, 10000);
    trace('startattempt');
    try { rec.start(); } catch (e) { trace('start-exception'); traceDetails.open = true; finish('No se pudo iniciar el reconocimiento. Podés reintentar o escribir.', true); }
};

window.openVoiceHookModal = function() {
    if (window.SGIELModal && typeof window.SGIELModal.open === 'function') {
        window.SGIELModal.open({
            title: 'Dictado por voz (Micrófono) — es-AR',
            subtitle: 'Secretario Administrativo Institucional S.G.I.E.L. · Web Speech API',
            badge: 'es-AR',
            size: 'md',
            bodyHtml: '<p style="margin-top:0;line-height:1.55;">Tu navegador actual no expone <code>SpeechRecognition</code>. En Chrome o Edge podés usar el dictado <code>es-AR</code> directamente dentro de <strong>Notas Crudas / Relato Libre del Período</strong>.</p><p style="margin-bottom:0;font-size:0.85rem;color:var(--text-muted);">También podés escribir o pegar tus notas directamente en el cuadro de texto.</p>',
            footerHtml: '<button type="button" class="btn btn-primary" data-sgiel-modal-close style="margin:0;background:#1E4D2B;color:#ffffff;padding:0.5rem 1rem;">Entendido</button>'
        });
    } else if (typeof window.showToast === 'function') {
        window.showToast('Tu navegador no soporta Web Speech API (es-AR).', 'info');
    }
};

window.previewDraftInModal = function() {
    var esc = function(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    };
    var textarea = document.getElementById('txt-approve-final') || document.getElementById('txt-save-draft');
    var content = textarea ? textarea.value : '';
    var escaped = esc(content);
    var periodTxt = esc(<?= json_encode($periodLabel, JSON_UNESCAPED_UNICODE) ?>);
    var tplTitle = esc(<?= json_encode(mb_strtoupper($templateMeta['pdf_title'], 'UTF-8'), JSON_UNESCAPED_UNICODE) ?>);

    if (window.SGIELModal && typeof window.SGIELModal.open === 'function') {
        window.SGIELModal.open({
            title: 'Vista Previa Institucional (Borrador A4)',
            subtitle: 'Fundación "Esperanza de Luz" · Barrio A-4, Posadas, Misiones · Personería Jurídica A-3288',
            badge: 'Borrador Preliminar',
            size: 'xl',
            bodyHtml:
                '<div class="annual-preview-surface" style="border:1px solid #cbd5e1;border-radius:8px;padding:1.75rem 2rem;font-family:Georgia,serif;max-height:62vh;overflow:auto;">' +
                    '<div style="text-align:center;border-bottom:2px solid #1E4D2B;padding-bottom:0.75rem;margin-bottom:1.15rem;">' +
                        '<div class="annual-preview-heading" style="font-size:0.78rem;font-weight:700;letter-spacing:0.06em;">FUNDACIÓN "ESPERANZA DE LUZ" · JARDÍN MATERNAL "RAYITO DE LUZ" · PERSONERÍA JURÍDICA A-3288</div>' +
                        '<h3 style="margin:0.45rem 0 0.2rem;font-size:1.15rem;">' + tplTitle + '</h3>' +
                        '<div class="annual-preview-help" style="font-size:0.85rem;">' + periodTxt + ' · Sujeto a validación humana obligatoria</div>' +
                    '</div>' +
                    '<div style="white-space:pre-wrap;font-size:0.96rem;line-height:1.68;">' + escaped + '</div>' +
                '</div>',
            footerHtml:
                '<button type="button" class="btn btn-secondary" onclick="window.printCurrentDraftA4()" style="margin:0;padding:0.5rem 0.95rem;"><i class="fa-solid fa-print"></i> Imprimir A4</button>' +
                '<button type="button" class="btn btn-primary" data-sgiel-modal-close style="margin:0;background:#1E4D2B;color:#ffffff;padding:0.5rem 1rem;">Cerrar</button>'
        });
    }
};

window.printCurrentDraftA4 = function() {
    var textarea = document.getElementById('txt-approve-final') || document.getElementById('txt-save-draft');
    var printMirror = document.getElementById('sgiel-print-draft-body');
    if (textarea && printMirror) {
        printMirror.textContent = textarea.value;
    }
    var sheet = document.getElementById('sgiel-a4-print-sheet');
    var restoreHidden = false;
    if (sheet && sheet.style.display === 'none') {
        sheet.style.display = 'block';
        restoreHidden = true;
    }
    window.print();
    if (restoreHidden && sheet) {
        setTimeout(function() { sheet.style.display = 'none'; }, 350);
    }
};

window.openReopenApprovedModal = function(btn) {
    if (!btn || !window.SGIELModal || typeof window.SGIELModal.open !== 'function') return;
    var id = btn.getAttribute('data-id') || '';
    var anio = btn.getAttribute('data-anio') || '';
    var tpl = btn.getAttribute('data-plantilla') || 'memoria_anual_dgpjrp';
    var mes = btn.getAttribute('data-mes') || '0';
    var snapshot = btn.getAttribute('data-snapshot') || '';
    var docTitle = btn.getAttribute('data-title') || '';
    var csrf = <?= json_encode(csrfToken(), JSON_UNESCAPED_UNICODE) ?>;
    var actionUrl = <?= json_encode(BASE_PATH . $reportRouteBase . '/reabrir', JSON_UNESCAPED_UNICODE) ?>;

    var esc = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(s) {
        return String(s === null || s === undefined ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    };
    var safeTitle = esc(docTitle);

    var formHtml =
        '<form id="sgiel-reopen-modal-form" method="post" action="' + esc(actionUrl) + '" style="display:flex;flex-direction:column;gap:0.85rem;">' +
            '<input type="hidden" name="csrf" value="' + esc(csrf) + '">' +
            '<input type="hidden" name="anio" value="' + esc(anio) + '">' +
            '<input type="hidden" name="id_memoria" value="' + esc(id) + '">' +
            '<input type="hidden" name="tipo_plantilla" value="' + esc(tpl) + '">' +
            '<input type="hidden" name="periodo_mes" value="' + esc(mes) + '">' +
            '<input type="hidden" name="snapshot" value="' + esc(snapshot) + '">' +
            '<div class="sgiel-callout sgiel-callout--warning" style="font-size:0.85rem;">' +
                'Al confirmar, se resguardará automáticamente una copia oficial inmutable en el historial auditado y el documento <strong>' + safeTitle + '</strong> volverá a estado <em>Borrador Preliminar</em>.' +
            '</div>' +
            '<label style="display:block;font-weight:700;font-size:0.86rem;">Motivo obligatorio de reapertura (1 a 255 caracteres):' +
                '<textarea name="motivo" maxlength="255" required rows="3" placeholder="Ej.: Corrección de fecha de cierre solicitada por Dirección / DGPJRP..." style="width:100%;margin-top:0.35rem;padding:0.6rem;border:1.5px solid var(--border);border-radius:6px;font-size:0.9rem;"></textarea>' +
            '</label>' +
            '<label style="display:flex;align-items:flex-start;gap:0.5rem;font-size:0.85rem;font-weight:700;cursor:pointer;">' +
                '<input type="checkbox" name="confirmar" value="1" required style="margin-top:0.15rem;">' +
                '<span>Confirmo explícitamente la reapertura auditada de este documento aprobado oficial.</span>' +
            '</label>' +
        '</form>';

    window.SGIELModal.open({
        title: 'Reabrir documento aprobado',
        subtitle: 'Reapertura auditada — Fundación "Esperanza de Luz"',
        badge: 'Auditoría',
        size: 'md',
        bodyHtml: formHtml,
        footerHtml:
            '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;padding:0.5rem 0.95rem;">Cancelar</button>' +
            '<button type="submit" form="sgiel-reopen-modal-form" class="btn btn-primary" style="margin:0;background:#b45309;color:#ffffff;border:none;padding:0.52rem 1.15rem;font-weight:700;"><i class="fa-solid fa-rotate-left"></i> Confirmar Reapertura</button>'
    });
};
</script>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
