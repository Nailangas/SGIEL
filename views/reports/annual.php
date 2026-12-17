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
.ra-header-panel {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 0.9rem 1.15rem;
    margin-bottom: 1rem;
    box-shadow: var(--shadow-sm);
}
.ra-workspace {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 1.15rem;
    align-items: start;
}
@media (min-width: 1024px) {
    .ra-workspace--split {
        grid-template-columns: minmax(340px, 0.9fr) minmax(0, 1.25fr);
    }
}
.ra-panel {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 1.15rem 1.25rem;
    box-shadow: var(--shadow-sm);
}
.ra-accordion {
    background: var(--surface-alt);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 0.6rem 0.85rem;
    margin-top: 0.75rem;
}
.ra-accordion summary {
    cursor: pointer;
    font-weight: 700;
    font-size: 0.82rem;
    color: var(--primary);
}
</style>

<div>
    <?php if ($error !== ''): ?>
        <p class="alert alert-danger" role="alert" style="margin-bottom: 1rem;"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert <?= $usedFallbackNotice ? 'alert-warning annual-warning' : 'alert-success' ?>" role="status" style="margin-bottom: 1rem;"><?= escape($success) ?></p>
    <?php endif; ?>

    <!-- Cabecera única: Período, Plantilla, Estado IA y Documentos del Ciclo -->
    <div class="ra-header-panel">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem; padding-bottom: 0.6rem; border-bottom: 1px solid var(--border);">
            <div style="font-size: 0.84rem; font-weight: 800; color: var(--primary); display: flex; align-items: center; gap: 0.4rem;">
                <i class="fa-solid fa-feather-pointed" aria-hidden="true"></i>
                Redactor Asistente
                <span style="font-weight: 500; color: var(--text-muted); font-size: 0.78rem;">&middot; Datos anonimizados (Ley N° 25.326)</span>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 0.4rem; align-items: center;">
                <?php if ($activeIaModel !== ''): ?>
                    <span class="annual-badge" style="display: inline-flex; align-items: center; gap: 0.3rem; background: var(--surface-alt); border: 1px solid var(--border); border-radius: 9999px; padding: 0.2rem 0.6rem; font-size: 0.74rem; font-weight: 700; color: var(--text);">
                        <i class="fa-solid fa-robot" aria-hidden="true"></i> <?= escape($activeIaModel) ?>
                    </span>
                <?php endif; ?>
                <?php if (!empty($ollamaStatus['online'])): ?>
                    <span class="annual-badge" style="display: inline-flex; align-items: center; gap: 0.3rem; background: var(--status-ok-bg); border: 1px solid var(--status-ok); border-radius: 9999px; padding: 0.2rem 0.65rem; font-size: 0.74rem; font-weight: 800; color: var(--status-ok-text);">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i> Ollama Activo (<?= count($ollamaStatus['installed']) ?>)
                    </span>
                <?php else: ?>
                    <span class="annual-badge" style="display: inline-flex; align-items: center; gap: 0.3rem; background: var(--surface-alt); border: 1px solid var(--border); border-radius: 9999px; padding: 0.2rem 0.65rem; font-size: 0.74rem; font-weight: 700; color: var(--text-muted);">
                        <i class="fa-solid fa-microchip" aria-hidden="true"></i> Modo Offline listo
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <form method="get" action="<?= escape(BASE_PATH . $reportRouteBase) ?>" class="annual-grid-form">
            <label class="annual-main" style="margin: 0; display: flex; flex-direction: column; gap: 0.3rem; font-size: 0.8rem; font-weight: 700; color: var(--text);">
                Ciclo / Año
                <input type="number" name="anio" value="<?= (int)$year ?>" min="2020" max="2035" required onchange="this.form.submit()" style="margin: 0; padding: 0.48rem 0.65rem; border: 1px solid var(--border); border-radius: 6px; font-size: 0.88rem; background: var(--surface); color: var(--text);">
            </label>
            <label class="annual-main" style="margin: 0; display: flex; flex-direction: column; gap: 0.3rem; font-size: 0.8rem; font-weight: 700; color: var(--text);">
                Plantilla Institucional
                <select id="sel-plantilla-nav" name="plantilla" onchange="window.toggleMonthSelector(this); this.form.submit();" style="margin: 0; padding: 0.48rem 0.65rem; border: 1px solid var(--border); border-radius: 6px; font-size: 0.88rem; background-color: var(--surface); color: var(--text); max-width: 100%;">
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
            <label class="annual-main" id="wrap-mes-nav" style="margin: 0; display: <?= $templateMeta['periodicidad'] === 'Mensual' ? 'flex' : 'none' ?>; flex-direction: column; gap: 0.3rem; font-size: 0.8rem; font-weight: 700; color: var(--text);">
                Mes
                <select id="sel-mes-nav" name="mes" onchange="this.form.submit()" style="margin: 0; padding: 0.48rem 0.65rem; border: 1px solid var(--border); border-radius: 6px; font-size: 0.88rem; background-color: var(--surface); color: var(--text);">
                    <?php foreach ($monthNames as $mNum => $mLabel): ?>
                        <option value="<?= (int)$mNum ?>" <?= ($month > 0 ? $month : (int)date('n')) === $mNum ? 'selected' : '' ?>><?= escape($mLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn btn-secondary" style="margin: 0; padding: 0.5rem 1rem; border-radius: 6px; font-weight: 700; font-size: 0.85rem; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;">
                <i class="fa-solid fa-rotate" aria-hidden="true"></i> Cargar
            </button>
        </form>

        <div id="tpl-purpose-box" style="margin-top: 0.65rem; font-size: 0.8rem; color: var(--text-muted); line-height: 1.4; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem;">
            <div>
                <span id="tpl-purpose-desc" style="color: var(--text);"><?= escape((string)($templateMeta['descripcion'] ?? '')) ?></span>
                <span style="margin-left: 0.4rem; font-size: 0.76rem;">
                    &bull; <strong>Dest.:</strong> <span id="tpl-purpose-dest"><?= escape($templateMeta['destinatario']) ?></span>
                    &bull; <strong>Norma:</strong> <span id="tpl-purpose-norm"><?= escape($templateMeta['normativa']) ?></span>
                </span>
            </div>
        </div>

        <?php if (!empty($yearDocuments)): ?>
        <details class="ra-accordion" style="margin-top: 0.65rem;">
            <summary>Documentos guardados en <?= (int)$year ?> (<?= count($yearDocuments) ?>)</summary>
            <div style="display: flex; flex-wrap: wrap; gap: 0.35rem; margin-top: 0.55rem;">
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
                    <a class="annual-badge" href="<?= escape($ydUrl) ?>" style="text-decoration: none; padding: 0.2rem 0.55rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; border: 1px solid <?= $isCurrent ? 'var(--primary)' : 'var(--border)' ?>; background: <?= $isCurrent ? 'var(--status-ok-bg)' : 'var(--surface)' ?>; color: <?= $isCurrent ? 'var(--status-ok-text)' : 'var(--text)' ?>;">
                        <?= escape($ydShort) ?> &middot; <?= escape((string)$yd['estado_documento']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </details>
        <?php endif; ?>
    </div>

    <?php
    $isQuantitativeReport = in_array($templateKey, ['eby_mensual_jardin', 'eby_mensual_cooperacion', 'memoria_anual_dgpjrp'], true);
    $supportsStatsTable = in_array($templateKey, ['eby_mensual_jardin', 'memoria_anual_dgpjrp'], true);
    $supportsEvidence = $isQuantitativeReport || $templateKey === 'acta_reunion_especial_dgpjrp';
    $canGenerateSide = (!$report || !in_array($report['estado_documento'], ['Descartado', 'Aprobado Oficial'], true));
    $splitWorkspace = ($canGenerateSide && $report !== null);
    ?>

    <?php if (!empty($checklistWarnings)): ?>
        <div class="annual-warning" style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.45); border-left: 4px solid #d97706; border-radius: 8px; padding: 0.65rem 1rem; margin-bottom: 1rem; font-size: 0.82rem;">
            <strong style="display: inline-flex; align-items: center; gap: 0.35rem; margin-right: 0.4rem;"><i class="fa-solid fa-triangle-exclamation"></i> Checklist Preventivo:</strong>
            <?php foreach ($checklistWarnings as $wIdx => $warn): ?>
                <?= $wIdx > 0 ? ' &bull; ' : '' ?><span><strong><?= escape($warn['title']) ?>:</strong> <?= escape($warn['message']) ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="ra-workspace <?= $splitWorkspace ? 'ra-workspace--split' : '' ?>">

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
        <div class="ra-panel">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
                <h2 class="annual-main" style="color: var(--primary); font-size: 1.02rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                    <span>Notas y Redacción con IA</span>
                </h2>
                <span class="annual-badge" style="font-size: 0.74rem; font-weight: 700; color: var(--accent); background: var(--accent-light); border: 1px solid var(--border); padding: 0.18rem 0.6rem; border-radius: 9999px;">
                    <?= escape($periodLabel) ?>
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

                <!-- Qué incluir y switches con referencia visual (Obligatorio / Recomendado / Opcional) -->
                <?php
                $templateBlocks = AnnualReportAI::defaultBlocksForTemplate($templateKey);
                $savedBlocks = is_array($complementary['bloques_incluidos'] ?? null) ? $complementary['bloques_incluidos'] : null;
                $savedOverrides = is_array($complementary['metricas_ajustadas'] ?? null) ? $complementary['metricas_ajustadas'] : [];
                $badgeStyle = static function (string $lvl): string {
                    if ($lvl === 'Obligatorio') return 'background: var(--status-ok-bg); color: var(--status-ok-text); border: 1px solid var(--status-ok);';
                    if ($lvl === 'Recomendado') return 'background: #e0f2fe; color: #075985; border: 1px solid #7dd3fc;';
                    return 'background: var(--surface); color: var(--text-muted); border: 1px solid var(--border);';
                };
                ?>
                <?php if ($isQuantitativeReport || $supportsStatsTable): ?>
                <div style="margin-bottom: 1rem; padding: 0.85rem 0.95rem; background: var(--surface-alt); border: 1px solid var(--border); border-radius: 8px;">
                    <div style="font-size: 0.82rem; font-weight: 800; color: var(--primary); margin-bottom: 0.55rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.4rem;">
                        <span><i class="fa-solid fa-list-check" aria-hidden="true"></i> Qué información incluir en el documento</span>
                        <span style="font-size: 0.72rem; font-weight: 500; color: var(--text-muted);">Ya vienen tildados los sugeridos según esta plantilla</span>
                    </div>
                    <?php if (!empty($templateBlocks)): ?>
                        <input type="hidden" name="bloques_presentes" value="1">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.45rem; margin-bottom: 0.55rem;">
                            <?php foreach ($templateBlocks as $blkKey => $blkMeta):
                                $blkChecked = $savedBlocks !== null ? in_array($blkKey, $savedBlocks, true) : (bool)$blkMeta['default'];
                            ?>
                            <label style="display: flex; align-items: center; justify-content: space-between; gap: 0.45rem; padding: 0.45rem 0.65rem; border-radius: 6px; border: 1px solid var(--border); background: var(--surface); cursor: pointer; font-size: 0.8rem; font-weight: 600;">
                                <span style="display: inline-flex; align-items: center; gap: 0.45rem;">
                                    <input type="checkbox" name="bloques_incluidos[]" value="<?= escape($blkKey) ?>" <?= $blkChecked ? 'checked' : '' ?>>
                                    <span><?= escape($blkMeta['label']) ?></span>
                                </span>
                                <span style="font-size: 0.68rem; font-weight: 800; padding: 0.1rem 0.42rem; border-radius: 9999px; <?= $badgeStyle($blkMeta['level']) ?>"><?= escape($blkMeta['level']) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.45rem;">
                        <label style="display: flex; align-items: center; justify-content: space-between; gap: 0.45rem; padding: 0.45rem 0.65rem; border-radius: 6px; border: 1px solid var(--border); background: var(--surface); cursor: pointer; font-size: 0.8rem; font-weight: 600;">
                            <span style="display: inline-flex; align-items: center; gap: 0.45rem;">
                                <input type="checkbox" name="incluir_ddjj_polizas" value="1" <?= $checkedDdjj ? 'checked' : '' ?>>
                                <span>DDJJ Pólizas EBY</span>
                            </span>
                            <?php $ddjjLevel = !empty($templateMeta['default_ddjj']) ? 'Obligatorio' : 'Opcional'; ?>
                            <span style="font-size: 0.68rem; font-weight: 800; padding: 0.1rem 0.42rem; border-radius: 9999px; <?= $badgeStyle($ddjjLevel) ?>"><?= escape($ddjjLevel) ?></span>
                        </label>
                        <?php if ($supportsStatsTable): ?>
                        <label style="display: flex; align-items: center; justify-content: space-between; gap: 0.45rem; padding: 0.45rem 0.65rem; border-radius: 6px; border: 1px solid var(--border); background: var(--surface); cursor: pointer; font-size: 0.8rem; font-weight: 600;">
                            <span style="display: inline-flex; align-items: center; gap: 0.45rem;">
                                <input type="checkbox" name="incluir_cuadros_estadisticos" value="1" <?= $checkedMetrics ? 'checked' : '' ?>>
                                <span>Cuadros Estadísticos</span>
                            </span>
                            <span style="font-size: 0.68rem; font-weight: 800; padding: 0.1rem 0.42rem; border-radius: 9999px; <?= $badgeStyle('Opcional') ?>">Opcional</span>
                        </label>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($isQuantitativeReport):
                    $editableMetricsDef = [
                        ['key' => 'infantes_matriculados', 'label' => 'Infantes matriculados', 'step' => '1', 'show' => $supportsStatsTable],
                        ['key' => 'presentismo_pct', 'label' => 'Presentismo (%)', 'step' => '0.1', 'show' => $supportsStatsTable],
                        ['key' => 'raciones_comedor', 'label' => 'Raciones comedor', 'step' => '1', 'show' => $supportsStatsTable],
                        ['key' => 'raciones_especiales', 'label' => 'Dietas especiales', 'step' => '1', 'show' => $supportsStatsTable],
                        ['key' => 'horas_voluntarias', 'label' => 'Horas voluntarias', 'step' => '0.5', 'show' => true],
                        ['key' => 'voluntarios_activos', 'label' => 'Voluntarios activos', 'step' => '1', 'show' => true],
                    ];
                ?>
                <details class="ra-accordion" style="margin-bottom: 0.9rem;" <?= !empty($savedOverrides) ? 'open' : '' ?>>
                    <summary><i class="fa-solid fa-sliders" aria-hidden="true"></i> Ajustar cifras solo para este informe (sin cambiar la base de datos)</summary>
                    <p style="margin: 0.45rem 0 0.6rem; font-size: 0.76rem; color: var(--text-muted);">
                        Si necesitás que el texto diga otra cifra (ej. 4 o 10 en lugar de 5), editala acá. Debajo queda guardado en gris el dato real de SGIEL.
                    </p>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 0.5rem;">
                        <?php foreach ($editableMetricsDef as $mDef): if (!$mDef['show']) continue;
                            $mKey = $mDef['key'];
                            $realVal = $metrics[$mKey] ?? 0;
                            $hasOverride = array_key_exists($mKey, $savedOverrides);
                            $effVal = $hasOverride ? $savedOverrides[$mKey] : $realVal;
                        ?>
                        <div class="ra-metric-box" style="padding: 0.45rem 0.6rem; background: var(--surface); border: 1px solid var(--border); <?= $hasOverride ? 'border-left: 3px solid var(--accent);' : '' ?> border-radius: 6px;">
                            <label style="display: flex; flex-direction: column; gap: 0.2rem; font-size: 0.76rem; font-weight: 700; color: var(--text);">
                                <?= escape($mDef['label']) ?>
                                <input type="number" step="<?= escape($mDef['step']) ?>" min="0"
                                       name="metricas_ajustadas[<?= escape($mKey) ?>]"
                                       value="<?= escape((string)$effVal) ?>"
                                       data-real="<?= escape((string)$realVal) ?>"
                                       onchange="window.markMetricOverride(this)"
                                       style="padding: 0.32rem 0.45rem; border: 1px solid var(--border); border-radius: 5px; font-size: 0.84rem; background: var(--surface); color: var(--text);">
                            </label>
                            <div style="margin-top: 0.25rem; font-size: 0.71rem; color: var(--text-muted); display: flex; align-items: center; justify-content: space-between; gap: 0.25rem;">
                                <span>Real SGIEL: <strong><?= escape((string)$realVal) ?></strong><?= $hasOverride ? ' (ajustado)' : '' ?></span>
                                <button type="button" onclick="window.restoreMetricOverride(this)" style="border: none; background: none; color: var(--accent); font-size: 0.71rem; font-weight: 700; cursor: pointer; padding: 0; <?= $hasOverride ? '' : 'display:none;' ?>">Restaurar</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </details>
                <?php endif; ?>

                <?php if ($isQuantitativeReport): ?>
                <!-- Referencia de Glosario Comunitario + Hook Evidencia EXIF (solo informes EBY y Memoria) -->
                <details class="sgiel-callout" style="margin-bottom: 1.15rem;">
                    <summary style="cursor: pointer; font-weight: 700; font-size: 0.84rem; color: var(--primary); list-style: revert;">
                        <i class="fa-solid fa-book-open mr-1"></i> Ver Glosario Comunitario Barrio A-4 y Evidencia Fotográfica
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
                            </p>
                        </div>
                    </div>
                </details>
                <?php endif; ?>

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
                            Motor local activo sin modelo configurado; se utilizará redacción automática de respaldo.
                        <?php elseif (empty($ollamaStatus['online'])): ?>
                            Si el motor de IA local no está encendido, se genera un borrador automático de respaldo sin pérdida de datos.
                        <?php else: ?>
                            Asistente local conectado y listo. Si demora, se genera un borrador automático de respaldo.
                        <?php endif; ?>
                    </span>
                </div>
            </form>

            <?php if ($isQuantitativeReport): ?>
            <details class="ra-accordion">
                <summary><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Datos del período (<?= escape($periodLabel) ?> · anonimizados)</summary>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.5rem; margin-top: 0.65rem; font-size: 0.78rem; color: var(--text);">
                    <?php if ($supportsStatsTable): ?>
                    <div style="padding: 0.5rem 0.65rem; background: var(--surface); border: 1px solid var(--border); border-radius: 6px;">
                        <strong>Infantes y Salas:</strong> <?= (int)$metrics['infantes_matriculados'] ?> matriculados<br>
                        <span style="color: var(--text-muted);"><?= (int)($metrics['espacios_activos'] ?? 0) ?> salas (<?= (int)($metrics['cupo_total_activo'] ?? 0) ?> cupos) · Sin sala: <?= (int)($metrics['infantes_sin_sala'] ?? 0) ?> · Espera: <?= (int)($metrics['lista_espera_pendiente'] ?? 0) ?></span>
                    </div>
                    <div style="padding: 0.5rem 0.65rem; background: var(--surface); border: 1px solid var(--border); border-radius: 6px;">
                        <strong>Asistencia y Comedor:</strong> <?= escape((string)($metrics['presentismo_pct'] ?? 0)) ?>%<br>
                        <span style="color: var(--text-muted);"><?= (int)$metrics['raciones_comedor'] ?> raciones · <?= (int)$metrics['raciones_especiales'] ?> dietas · <?= (int)($metrics['retiros_anticipados'] ?? 0) ?> retiros</span>
                    </div>
                    <div style="padding: 0.5rem 0.65rem; background: var(--surface); border: 1px solid var(--border); border-radius: 6px;">
                        <strong>Salud Preventiva:</strong> <?= (int)($metrics['fichas_medicas'] ?? 0) ?> fichas · <?= (int)($metrics['derivaciones_caps23'] ?? 0) ?> CAPS 23<br>
                        <span style="color: var(--text-muted);">Vac.: <?= (int)($metrics['vacunas_aplicadas'] ?? 0) ?>/<?= (int)($metrics['vacunas_pendientes'] ?? 0) ?> · Aptos: <?= (int)($metrics['aptos_vigentes'] ?? 0) ?>/<?= (int)($metrics['aptos_vencidos'] ?? 0) ?></span>
                    </div>
                    <?php endif; ?>
                    <div style="padding: 0.5rem 0.65rem; background: var(--surface); border: 1px solid var(--border); border-radius: 6px;">
                        <strong>Voluntariado:</strong> <?= number_format((float)$metrics['horas_voluntarias'], 1) ?> hs<br>
                        <span style="color: var(--text-muted);"><?= (int)($metrics['voluntarios_activos'] ?? 0) ?> activos · <?= (int)($metrics['coberturas_turno'] ?? 0) ?> coberturas · <?= (int)($metrics['liquidaciones_emitidas'] ?? 0) ?> liq.</span>
                    </div>
                </div>
            </details>
            <?php endif; ?>

            <?php if ($supportsEvidence): ?>
            <div style="margin-top: 0.95rem; padding-top: 0.85rem; border-top: 1px solid var(--border);">
                <div style="font-size: 0.84rem; font-weight: 800; color: var(--primary); margin-bottom: 0.55rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.4rem;">
                    <span><i class="fa-solid fa-images text-sky-600" aria-hidden="true"></i> Imágenes y Evidencias del Documento</span>
                    <?php if ($report && (int)($report['id_memoria'] ?? 0) > 0): ?>
                    <span style="display: inline-flex; gap: 0.4rem;">
                        <a href="<?= escape(BASE_PATH . $reportRouteBase) ?>/evidencias?id=<?= (int)$report['id_memoria'] ?>" style="font-size: 0.75rem; font-weight: 700; color: var(--accent); text-decoration: none;">Gestor completo &rarr;</a>
                        <a href="<?= escape(BASE_PATH . $reportRouteBase) ?>/incidencias?id=<?= (int)$report['id_memoria'] ?>" style="font-size: 0.75rem; font-weight: 700; color: var(--primary); text-decoration: none;">Incidencias de seguros &rarr;</a>
                    </span>
                    <?php endif; ?>
                </div>

                <?php if ($report && (int)($report['id_memoria'] ?? 0) > 0 && ($attachmentReportToken ?? '') !== ''): ?>
                    <form method="post" action="<?= escape(BASE_PATH . $reportRouteBase) ?>/evidencias/adjuntar?id=<?= (int)$report['id_memoria'] ?>" enctype="multipart/form-data" style="padding: 0.65rem 0.75rem; background: var(--surface-alt); border: 1px dashed var(--border); border-radius: 8px; margin-bottom: 0.65rem;">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="report_token" value="<?= escape((string)$attachmentReportToken) ?>">
                        <input type="hidden" name="return_to" value="redactor">
                        <input type="hidden" name="anio" value="<?= (int)$year ?>">
                        <input type="hidden" name="tipo_plantilla" value="<?= escape($templateKey) ?>">
                        <input type="hidden" name="periodo_mes" value="<?= (int)$month ?>">
                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                            <input id="ra-file-input" type="file" name="archivo" accept="image/jpeg,image/png,image/webp,application/pdf" required onchange="window.previewLocalEvidenceFile(this)" style="font-size: 0.78rem; max-width: 100%; flex: 1 1 190px;">
                            <button type="submit" class="btn btn-secondary" style="margin: 0; padding: 0.38rem 0.75rem; font-size: 0.78rem; font-weight: 700; border-radius: 6px; cursor: pointer;">
                                <i class="fa-solid fa-upload"></i> Subir imagen / archivo
                            </button>
                        </div>
                        <div id="ra-local-preview" style="display: none; margin-top: 0.5rem; align-items: center; gap: 0.6rem;">
                            <img id="ra-local-preview-img" src="" alt="Vista previa" style="width: 56px; height: 56px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border); display: none;">
                            <span id="ra-local-preview-name" style="font-size: 0.76rem; color: var(--text-muted);"></span>
                        </div>
                    </form>

                    <?php if (!empty($attachments)): ?>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(115px, 1fr)); gap: 0.5rem; margin-bottom: 0.65rem;">
                            <?php foreach ($attachments as $att):
                                $attId = (int)$att['id'];
                                $attUrl = BASE_PATH . $reportRouteBase . '/evidencias/descargar?id=' . (int)$report['id_memoria'] . '&adjunto=' . $attId;
                                $isImg = str_starts_with((string)($att['mime'] ?? ''), 'image/');
                            ?>
                            <a href="<?= escape($attUrl) ?>" target="_blank" rel="noopener" style="display: flex; flex-direction: column; gap: 0.25rem; padding: 0.4rem; background: var(--surface-alt); border: 1px solid var(--border); border-radius: 8px; text-decoration: none; color: var(--text);">
                                <?php if ($isImg): ?>
                                    <img src="<?= escape($attUrl . '&inline=1') ?>" alt="<?= escape((string)$att['filename']) ?>" style="width: 100%; height: 68px; object-fit: cover; border-radius: 5px; background: var(--surface);">
                                <?php else: ?>
                                    <div style="width: 100%; height: 68px; display: flex; align-items: center; justify-content: center; border-radius: 5px; background: var(--surface); color: var(--danger); font-size: 1.4rem;">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </div>
                                <?php endif; ?>
                                <span style="font-size: 0.7rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= escape((string)$att['filename']) ?>"><?= escape((string)$att['filename']) ?></span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="margin: 0 0 0.5rem; font-size: 0.76rem; color: var(--text-muted);">Todavía no subiste imágenes ni archivos a este borrador.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <p style="margin: 0; font-size: 0.76rem; color: var(--text-muted);">Generá primero el borrador para subir imágenes y ver su vista previa acá.</p>
                <?php endif; ?>

                <?php if ($report && in_array($report['estado_documento'], ['Borrador Preliminar', 'Aprobado Oficial'], true)): ?>
                <section aria-label="Incidencias seleccionadas" style="margin-top: 0.6rem; padding: 0.55rem 0.75rem; background: var(--surface-alt); border: 1px solid var(--border); border-radius: 8px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.45rem;">
                        <strong style="font-size: 0.8rem; color: var(--primary);"><i class="fa-solid fa-file-shield"></i> Incidencias seleccionadas</strong>
                        <?php if ($report['estado_documento'] === 'Borrador Preliminar' && empty($incidentUnavailable)): ?>
                            <button id="incident-insert" type="button" class="btn btn-secondary" onclick="window.insertSelectedIncidents()" style="margin: 0; padding: 0.28rem 0.6rem; font-size: 0.74rem; font-weight: 700; border-radius: 6px; cursor: pointer;">
                                <i class="fa-solid fa-plus"></i> Incorporar al texto
                            </button>
                        <?php endif; ?>
                    </div>
                    <div id="incident-summaries" class="annual-main" style="white-space: pre-wrap; font-size: 0.78rem; color: var(--text); margin-top: 0.3rem;"><?= escape(implode("\n", $incidentSummaries ?? [])) ?></div>
                    <p id="incident-status" role="status" class="annual-help" style="margin: 0.2rem 0 0; font-size: 0.74rem; color: var(--text-muted);"><?= !empty($incidentUnavailable) ? 'Incidencias no disponibles' : (empty($incidentSummaries) ? 'Ninguna seleccionada aún' : '') ?></p>
                </section>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Revisión Humana, Barra Unificada de Salida y Aprobación Oficial -->
    <?php if ($report):
        $draftTextValue = $report['texto_final_editado'] ?: $report['borrador_generado_ollama'];
        $pdfDownloadUrl = BASE_PATH . $reportRouteBase . '/pdf?id=' . (int)$report['id_memoria'] . '&anio=' . (int)$year . '&plantilla=' . urlencode($templateKey) . '&mes=' . (int)$month;
    ?>
        <div class="ra-panel annual-surface">
            <div class="sgiel-toolbar" style="margin-bottom: 0.85rem;">
                <h2 class="annual-main" style="color: var(--primary); font-size: 1.02rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                    <span>Documento Institucional y Revisión</span>
                </h2>
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <?php if ((int)($report['generado_fallback'] ?? 0) === 1): ?>
                        <span class="annual-badge" style="background: var(--status-warn-bg); color: var(--status-warn-text); border: 1px solid var(--status-warn); padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700;">Borrador Automático</span>
                    <?php endif; ?>
                    <span class="annual-badge status-badge <?= $report['estado_documento'] === 'Aprobado Oficial' ? 'badge-approved' : 'badge-draft' ?>" style="display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.3rem 0.75rem; border-radius: 9999px; font-weight: 700; font-size: 0.85rem; <?= $report['estado_documento'] === 'Aprobado Oficial' ? 'background: var(--status-ok-bg); color: var(--status-ok-text); border: 1px solid var(--status-ok);' : ($report['estado_documento'] === 'Descartado' ? 'background: var(--status-danger-bg); color: var(--status-danger-text); border: 1px solid var(--status-danger);' : 'background: var(--status-warn-bg); color: var(--status-warn-text); border: 1px solid var(--status-warn);') ?>">
                        <?= escape($report['estado_documento']) ?>
                    </span>
                </div>
            </div>

            <?php
            $annualUsersMap = [];
            if (class_exists('Database')) {
                try {
                    foreach (Database::getConexion()->query('SELECT id_usuario, username FROM usuario')->fetchAll(PDO::FETCH_ASSOC) as $uRow) {
                        $annualUsersMap[(int)$uRow['id_usuario']] = (string)$uRow['username'];
                    }
                } catch (Throwable) {}
            }
            ?>
            <?php if ($report['estado_documento'] === 'Descartado'):
                $discardUid = (int)$report['descartado_por_directora'];
                $discardActor = $annualUsersMap[$discardUid] ?? ('Usuario #' . $discardUid);
            ?>
                <div class="alert alert-danger" style="padding: 1.25rem; margin-bottom: 1.5rem;">
                    <p style="margin-top: 0; font-weight: 700;">Descartado el <span data-iso="<?= escape((string)$report['fecha_hora_descarte']) ?>" title="<?= escape((string)$report['fecha_hora_descarte']) ?>"><?= escape(format_datetime_ar((string)$report['fecha_hora_descarte'])) ?></span> por <?= escape($discardActor) ?>.</p>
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
                        <textarea id="txt-approve-final" name="texto_final" class="report-textarea watermark-ia" style="width: 100%; min-height: 360px; font-family: monospace; font-size: 0.9rem; line-height: 1.55; padding: 0.85rem; border: 1px solid var(--border); border-radius: 8px; background-color: var(--surface); color: var(--text);" oninput="window.syncReportDraftText(this.value, 'txt-save-draft')" required><?= escape($draftTextValue) ?></textarea>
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
                                    style="margin: 0; background: var(--status-warn-bg); color: var(--status-warn-text); border: 1.5px solid var(--status-warn); padding: 0.55rem 1rem; border-radius: 6px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;"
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
    </div><!-- /.ra-workspace -->

    <?php if ($canDiscard): ?>
        <details class="ra-accordion" style="margin-top: 1rem; margin-bottom: 1.25rem; background: var(--surface);" <?= (!empty($history) || ($historyError ?? '') !== '') ? 'open' : '' ?>>
            <summary style="font-size: 0.88rem;"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Copias oficiales anteriores (<?= count($history ?? []) ?>)</summary>
            <div style="margin-top: 0.65rem;">
                <?php if (($historyError ?? '') !== ''): ?>
                    <p role="alert" class="alert alert-danger" style="margin: 0;"><?= escape($historyError) ?></p>
                <?php elseif (empty($history)): ?>
                    <p class="annual-help" style="margin: 0; color: var(--text-muted); font-size: 0.84rem;">No hay copias oficiales anteriores.</p>
                <?php else: ?>
                    <ul style="margin: 0; padding-left: 1.25rem; font-size: 0.84rem; display: flex; flex-direction: column; gap: 0.35rem;">
                        <?php foreach ($history as $version):
                            $histUid = (int)$version['actor_id'];
                            $histActor = $annualUsersMap[$histUid] ?? ('Usuario #' . $histUid);
                            $histAt = function_exists('format_datetime_ar') ? format_datetime_ar((string)$version['reopened_at']) : (string)$version['reopened_at'];
                        ?>
                            <li>Versión <?= (int)$version['version'] ?> — reapertura <?= escape($histAt) ?> por <?= escape($histActor) ?>. Motivo: <?= escape($version['reason']) ?>
                                <a href="<?= escape(BASE_PATH . $reportRouteBase . '/version/pdf?id=' . (int)$version['id']) ?>" data-pdf-modal data-pdf-title="Copia Oficial Anterior PDF (<?= escape((string)$version['year']) ?>)" style="margin-left: 0.35rem; font-weight: 700;">Descargar copia oficial anterior PDF</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </details>
    <?php endif; ?>
</div>

<?php $__annCfg = json_encode(['periodLabel' => $periodLabel, 'tplTitle' => mb_strtoupper($templateMeta['pdf_title'], 'UTF-8'), 'csrf' => csrfToken(), 'reopenUrl' => BASE_PATH . $reportRouteBase . '/reabrir'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
<script id="annual-ui-script" src="<?= escape(BASE_PATH) ?>/public/annual-report-ui.js" defer data-config="<?= escape($__annCfg ?: '{}') ?>"></script>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
