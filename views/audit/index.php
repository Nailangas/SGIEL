<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Historial de Auditoría Inmutable';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Auditoría — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main><h1>Historial de auditoría</h1><nav><a href="<?= escape(BASE_PATH) ?>/">Inicio</a></nav>
<?php }

$filterOptions = $filterOptions ?? ['usuarios' => [], 'acciones' => [], 'entidades' => []];
$totalPages = max(1, (int) ceil(($result['total'] ?? 0) / max(1, (int) ($result['limit'] ?? 20))));

$classifyAction = static function (string $action): array {
    $lower = mb_strtolower($action, 'UTF-8');
    if (str_contains($lower, 'custodia') || str_contains($lower, 'consulta')) {
        return ['Consulta Forense', 'audit-badge--forensic', 'fa-magnifying-glass-chart'];
    }
    if (str_contains($lower, 'cronjob') || str_contains($lower, 'lote') || str_contains($lower, 'batch') || str_contains($lower, 'alerta') || str_contains($lower, 'importar') || str_contains($lower, 'generar borrador')) {
        return ['Proceso Batch', 'audit-badge--batch', 'fa-gears'];
    }
    if (str_contains($lower, 'baja') || str_contains($lower, 'descartar') || str_contains($lower, 'regenerar') || str_contains($lower, 'recuperar') || str_contains($lower, 'restablecer') || str_contains($lower, 'cambiar contraseña') || str_contains($lower, 'anular')) {
        return ['Baja / Seguridad', 'audit-badge--security', 'fa-shield-halved'];
    }
    if (str_contains($lower, 'modificar') || str_contains($lower, 'actualizar') || str_contains($lower, 'regularizar') || str_contains($lower, 'regularizacion') || str_contains($lower, 'renovar') || str_contains($lower, 'guardar') || str_contains($lower, 'salida') || str_contains($lower, 'cancelar')) {
        return ['Modificación', 'audit-badge--update', 'fa-pen-to-square'];
    }
    if (str_contains($lower, 'sesion') || str_contains($lower, 'sesión')) {
        return ['Sesión', 'audit-badge--session', 'fa-right-to-bracket'];
    }
    return ['Alta', 'audit-badge--create', 'fa-circle-plus'];
};
?>

<div class="sgiel-settings-card" style="background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow); padding: 1.35rem; margin-bottom: 1.25rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.9rem;">
        <h3 style="margin: 0; font-size: 1.1rem; color: var(--primary); font-weight: 800; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-filter"></i> Criterios de Búsqueda y Filtrado
            <span class="sgiel-tooltip-wrapper">
                <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre el historial de auditoría"></i>
                <span class="sgiel-tooltip-content">Registro inmutable (solo lectura) de acciones críticas del sistema. Podés filtrar por usuario, acción, entidad o rango de fechas y exportar a PDF.</span>
            </span>
        </h3>
        <span class="audit-compliance-seal">
            <i class="fa-solid fa-lock"></i> Append-Only · MySQL Inmutable (Ley N° 25.326)
        </span>
    </div>

    <form id="audit-filters" method="get" action="<?= escape(BASE_PATH) ?>/auditoria">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 0.85rem; align-items: end;">
            <label style="font-weight: 700; font-size: 0.84rem; color: var(--text); display: flex; flex-direction: column; gap: 0.3rem; margin: 0;">
                Usuario exacto
                <?php
                $selectedUser = (string)($filters['usuario'] ?? '');
                $userOptions = $filterOptions['usuarios'] ?? [];
                if ($selectedUser !== '' && !in_array($selectedUser, $userOptions, true)) {
                    $userOptions[] = $selectedUser;
                }
                ?>
                <select name="usuario" class="form-control" style="margin: 0;">
                    <option value="">Todos los usuarios</option>
                    <?php foreach ($userOptions as $uOpt): ?>
                    <option value="<?= escape((string)$uOpt) ?>" <?= $selectedUser === (string)$uOpt ? 'selected' : '' ?>><?= escape((string)$uOpt) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label style="font-weight: 700; font-size: 0.84rem; color: var(--text); display: flex; flex-direction: column; gap: 0.3rem; margin: 0;">
                Acción exacta
                <?php
                $selectedAction = (string)($filters['accion'] ?? '');
                $actionOptions = $filterOptions['acciones'] ?? [];
                if ($selectedAction !== '' && !in_array($selectedAction, $actionOptions, true)) {
                    $actionOptions[] = $selectedAction;
                }
                ?>
                <select name="accion" class="form-control" style="margin: 0;">
                    <option value="">Todas las acciones</option>
                    <?php foreach ($actionOptions as $aOpt): ?>
                    <option value="<?= escape((string)$aOpt) ?>" <?= $selectedAction === (string)$aOpt ? 'selected' : '' ?>><?= escape((string)$aOpt) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label style="font-weight: 700; font-size: 0.84rem; color: var(--text); display: flex; flex-direction: column; gap: 0.3rem; margin: 0;">
                Entidad afectada
                <?php
                $selectedEntity = (string)($filters['entidad'] ?? '');
                $entityOptions = $filterOptions['entidades'] ?? [];
                if ($selectedEntity !== '' && !in_array($selectedEntity, $entityOptions, true)) {
                    $entityOptions[] = $selectedEntity;
                }
                ?>
                <select name="entidad" class="form-control" style="margin: 0;">
                    <option value="">Todas las entidades</option>
                    <?php foreach ($entityOptions as $entityName): ?>
                    <option value="<?= escape((string)$entityName) ?>" <?= $selectedEntity === (string)$entityName ? 'selected' : '' ?>><?= escape((string)$entityName) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label style="font-weight: 700; font-size: 0.84rem; color: var(--text); display: flex; flex-direction: column; gap: 0.3rem; margin: 0;">
                Categoría
                <?php
                $selectedCat = (string)($filters['categoria'] ?? '');
                $categoryOptions = [
                    'sesion' => 'Sesión',
                    'alta' => 'Alta',
                    'modificacion' => 'Modificación',
                    'seguridad' => 'Baja / Seguridad',
                    'batch' => 'Proceso Batch',
                    'forense' => 'Consulta Forense',
                ];
                ?>
                <select name="categoria" class="form-control" style="margin: 0;">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categoryOptions as $cKey => $cLabel): ?>
                    <option value="<?= escape($cKey) ?>" <?= $selectedCat === $cKey ? 'selected' : '' ?>><?= escape($cLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label style="font-weight: 700; font-size: 0.84rem; color: var(--text); display: flex; flex-direction: column; gap: 0.3rem; margin: 0;">
                Período rápido
                <?php $selectedPeriod = (string)($filters['periodo'] ?? ''); ?>
                <select id="audit-period-preset" name="periodo" class="form-control" style="margin: 0;">
                    <option value="">Personalizado / Todos</option>
                    <option value="hoy" <?= $selectedPeriod === 'hoy' ? 'selected' : '' ?>>Hoy</option>
                    <option value="7d" <?= $selectedPeriod === '7d' ? 'selected' : '' ?>>Últimos 7 días</option>
                    <option value="mes" <?= $selectedPeriod === 'mes' ? 'selected' : '' ?>>Este mes</option>
                </select>
            </label>

            <label style="font-weight: 700; font-size: 0.84rem; color: var(--text); display: flex; flex-direction: column; gap: 0.3rem; margin: 0;">
                Desde
                <input type="date" id="audit-desde" name="desde" value="<?= escape($filters['desde'] ?? '') ?>" class="form-control" style="margin: 0;">
            </label>

            <label style="font-weight: 700; font-size: 0.84rem; color: var(--text); display: flex; flex-direction: column; gap: 0.3rem; margin: 0;">
                Hasta
                <input type="date" id="audit-hasta" name="hasta" value="<?= escape($filters['hasta'] ?? '') ?>" class="form-control" style="margin: 0;">
            </label>

            <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                <button type="submit" class="btn btn-accent" style="background-color: #4A235A; color: #ffffff; padding: 0.58rem 1.1rem; font-weight: 700; border-radius: 10px; margin: 0;">
                    <i class="fa-solid fa-magnifying-glass"></i> Filtrar
                </button>
                <a href="<?= escape(BASE_PATH . '/auditoria?per_page=' . $result['limit']) ?>" class="btn btn-secondary" style="padding: 0.58rem 0.9rem; font-weight: 700; border-radius: 10px; text-decoration: none; margin: 0;">Limpiar</a>
            </div>
        </div>
    </form>
</div>

<?php
$hasAuditFilters = ($filters['usuario'] ?? '') !== ''
    || ($filters['accion'] ?? '') !== ''
    || ($filters['entidad'] ?? '') !== ''
    || ($filters['categoria'] ?? '') !== ''
    || ($filters['periodo'] ?? '') !== ''
    || ($filters['desde'] ?? '') !== ''
    || ($filters['hasta'] ?? '') !== '';
$auditPdfScope = $hasAuditFilters
    ? 'Exportando asientos según los filtros activos.'
    : 'Sin filtros activos: exportando todos los asientos disponibles (hasta 300 registros).';
?>
<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.85rem;">
    <div style="display: inline-flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
        <span class="badge" style="background: #eaf2eb; color: #1E4D2B; font-weight: 800; padding: 0.35rem 0.8rem; border: 1px solid #c7e1ce; border-radius: 9999px;">
            Total: <?= (int)$result['total'] ?> · Página <?= (int)$page ?>
        </span>
        <label style="margin: 0; font-size: 0.82rem; font-weight: 700; color: var(--text); display: inline-flex; align-items: center; gap: 0.4rem;">
            <i class="fa-solid fa-list-ol"></i> Filas por página:
            <select id="audit-page-size" name="per_page" form="audit-filters" class="form-control" style="width: auto; min-width: 72px; padding: 0.28rem 2rem 0.28rem 0.6rem; margin: 0; font-size: 0.82rem; border-radius: 8px;">
                <?php
                $pageSizes = class_exists('LogAuditoria') ? LogAuditoria::PAGE_SIZES : [10, 20, 25, 50, 100];
                foreach ($pageSizes as $size):
                ?>
                <option value="<?= $size ?>" <?= $result['limit'] === $size ? 'selected' : '' ?>><?= $size ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <div style="display: inline-flex; align-items: center; gap: 0.85rem; flex-wrap: wrap;">
        <p id="audit-scroll-hint" style="margin: 0; font-size: 0.82rem; color: var(--text-muted); font-weight: 500;">
            <i class="fa-regular fa-eye"></i> Hacé clic en <strong>Ver detalle</strong> para inspeccionar el asiento técnico completo.
        </p>
        <a class="btn btn-secondary" href="<?= escape(BASE_PATH . '/auditoria/pdf?' . http_build_query($filters)) ?>" data-pdf-modal data-pdf-title="Historial de Auditoría Inmutable" data-pdf-scope="<?= escape($auditPdfScope) ?>" style="padding: 0.46rem 0.9rem; font-weight: 700; border-radius: 9px; margin: 0; display: inline-flex; align-items: center; gap: 0.4rem; text-decoration: none;">
            <i class="fa-solid fa-file-pdf text-red-600" aria-hidden="true"></i> Exportar PDF
        </a>
    </div>
</div>

<div class="op-table-scroll" tabindex="0" role="region" aria-label="Historial de auditoría" aria-describedby="audit-scroll-hint" style="border-radius: var(--radius-lg); box-shadow: var(--shadow); overflow-x: auto; border: 1px solid var(--border); background: var(--surface);">
<table style="width: 100%; min-width: 820px; margin: 0; border-collapse: collapse;">
<thead>
    <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
        <th style="white-space: nowrap; padding: 0.82rem 0.95rem; font-weight: 700; color: #ffffff;">ID / Fecha y Hora</th>
        <th style="padding: 0.82rem 0.95rem; font-weight: 700; color: #ffffff;">Usuario y Rol</th>
        <th style="padding: 0.82rem 0.95rem; font-weight: 700; color: #ffffff;">Acción Realizada</th>
        <th style="padding: 0.82rem 0.95rem; font-weight: 700; color: #ffffff;">Entidad Afectada</th>
        <th style="white-space: nowrap; padding: 0.82rem 0.95rem; font-weight: 700; color: #ffffff;">Dirección IP</th>
        <th style="white-space: nowrap; text-align: right; padding: 0.82rem 0.95rem; font-weight: 700; color: #ffffff;">Acción</th>
    </tr>
</thead>
<tbody>
<?php foreach ($result['rows'] as $row):
    $idLog = (int)($row['id_log'] ?? 0);
    $rawDt = (string)($row['fecha_hora'] ?? '');
    $formattedDt = format_datetime_ar($rawDt);
    $username = trim((string)($row['username'] ?? ''));
    $userDisplay = $username !== '' ? $username : 'Sistema / Terminal';
    $roleDisplay = trim((string)($row['nombre_rol'] ?? ''));
    if ($roleDisplay === '') {
        $roleDisplay = $username !== '' ? 'Usuario Interno' : 'Proceso Automático';
    }
    $actionName = (string)($row['accion'] ?? '—');
    [$categoryLabel, $badgeClass, $badgeIcon] = $classifyAction($actionName);
    $entityTable = (string)($row['tabla_afectada'] ?? '—');
    $recordId = $row['id_registro_afectado'] !== null && $row['id_registro_afectado'] !== '' ? (string)$row['id_registro_afectado'] : '—';
    $entitySummary = $recordId !== '—' ? "{$entityTable} #{$recordId}" : $entityTable;
    $ipOrigin = (string)($row['ip_origen'] ?? '—');
    $rawDetail = (string)($row['detalle_cambio'] ?? '');

    $modalPayload = json_encode([
        'id_log' => $idLog,
        'fecha_hora_ar' => $formattedDt,
        'fecha_hora_iso' => $rawDt,
        'usuario' => $userDisplay,
        'rol' => $roleDisplay,
        'accion' => $actionName,
        'categoria' => $categoryLabel,
        'badge_class' => $badgeClass,
        'tabla_afectada' => $entityTable,
        'id_registro_afectado' => $recordId,
        'entidad' => $entitySummary,
        'ip_origen' => $ipOrigin,
        'detalle_cambio' => $rawDetail,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<tr data-audit-row style="border-bottom: 1px solid var(--border); height: 54px;">
    <td style="white-space: nowrap; font-size: 0.84rem; padding: 0.6rem 0.95rem; color: var(--text);" data-iso="<?= escape($rawDt) ?>" title="<?= escape($rawDt) ?>">
        <span style="display: inline-block; font-family: monospace; font-weight: 800; color: var(--accent); margin-right: 0.35rem;">#<?= $idLog ?></span>
        <span style="font-weight: 600;"><?= escape($formattedDt) ?></span>
    </td>
    <td style="white-space: nowrap; font-size: 0.84rem; padding: 0.6rem 0.95rem;">
        <div style="font-weight: 700; color: var(--primary); line-height: 1.2;"><?= escape($userDisplay) ?></div>
        <div style="font-size: 0.74rem; font-weight: 600; color: var(--text-muted); line-height: 1.2;"><?= escape($roleDisplay) ?></div>
    </td>
    <td style="padding: 0.6rem 0.95rem;">
        <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: nowrap;">
            <span class="audit-badge <?= escape($badgeClass) ?>">
                <i class="fa-solid <?= escape($badgeIcon) ?>" aria-hidden="true"></i>
                <?= escape($categoryLabel) ?>
            </span>
            <span style="font-size: 0.84rem; font-weight: 700; color: var(--text); white-space: nowrap;"><?= escape($actionName) ?></span>
        </div>
    </td>
    <td style="white-space: nowrap; font-size: 0.84rem; padding: 0.6rem 0.95rem; color: var(--text-muted); font-weight: 600;">
        <code style="font-size: 0.8rem; font-weight: 700; color: var(--text);"><?= escape($entityTable) ?></code>
        <?php if ($recordId !== '—'): ?>
            <span style="font-size: 0.76rem; font-weight: 700; color: var(--accent); margin-left: 0.25rem;">#<?= escape($recordId) ?></span>
        <?php endif; ?>
    </td>
    <td style="white-space: nowrap; font-size: 0.84rem; padding: 0.6rem 0.95rem; color: var(--text); font-family: monospace; font-weight: 600;"><?= escape($ipOrigin) ?></td>
    <td style="white-space: nowrap; text-align: right; padding: 0.6rem 0.95rem;">
        <button type="button"
                class="btn btn-secondary js-audit-inspect"
                data-audit-detail="<?= escape((string)$modalPayload) ?>"
                style="margin: 0; padding: 0.36rem 0.78rem; font-size: 0.8rem; font-weight: 700; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.38rem; white-space: nowrap;">
            <i class="fa-regular fa-eye" aria-hidden="true"></i> Ver detalle
        </button>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<?php if (!$result['rows']): ?>
<p style="margin-top: 1rem; padding: 1rem; background: var(--surface-alt); border-radius: var(--radius); text-align: center; color: var(--text-muted);">No hay registros para estos filtros.</p>
<?php endif; ?>

<nav aria-label="Paginación" style="margin-top: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <?php foreach (['Anterior' => $page - 1, 'Siguiente' => $page + 1] as $label => $target): ?>
            <?php if ($target >= 1 && $target <= $totalPages): ?>
                <a href="<?= escape(BASE_PATH . '/auditoria?' . http_build_query(array_merge($filters, ['pagina' => $target]))) ?>" class="btn btn-secondary" style="margin: 0; text-decoration: none;"><?= $label ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <span style="font-size: 0.82rem; font-weight: 600; color: var(--text-muted);">
        Mostrando hasta <?= (int)$result['limit'] ?> asientos por página
    </span>
</nav>

<script type="text/javascript">
(function() {
    var auditForm = document.getElementById('audit-filters');
    var pageSizeSelect = document.getElementById('audit-page-size');
    if (pageSizeSelect) {
        pageSizeSelect.addEventListener('change', function() {
            if (auditForm) auditForm.submit();
        });
    }
    var periodSel = document.getElementById('audit-period-preset');
    var desdeIn = document.getElementById('audit-desde');
    var hastaIn = document.getElementById('audit-hasta');
    function fmtIso(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    if (periodSel && desdeIn && hastaIn) {
        periodSel.addEventListener('change', function() {
            var v = periodSel.value;
            var now = new Date();
            if (v === 'hoy') {
                desdeIn.value = fmtIso(now);
                hastaIn.value = fmtIso(now);
            } else if (v === '7d') {
                var d7 = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6);
                desdeIn.value = fmtIso(d7);
                hastaIn.value = fmtIso(now);
            } else if (v === 'mes') {
                var m1 = new Date(now.getFullYear(), now.getMonth(), 1);
                desdeIn.value = fmtIso(m1);
                hastaIn.value = fmtIso(now);
            } else {
                desdeIn.value = '';
                hastaIn.value = '';
            }
            if (auditForm) auditForm.submit();
        });
        [desdeIn, hastaIn].forEach(function(inp) {
            inp.addEventListener('change', function() { periodSel.value = ''; });
        });
    }

    var escapeHtml = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(val) {
        return String(val === null || val === undefined ? '' : val)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    };

    var PARAM_LABELS = {
        vacante_horas: 'Confirmación de vacantes (hs)',
        disponibilidad_horas: 'Anticipación de disponibilidad (hs)',
        manana_inicio: 'Turno mañana (inicio)',
        manana_fin: 'Turno mañana (fin)',
        tarde_inicio: 'Turno tarde (inicio)',
        tarde_fin: 'Turno tarde (fin)',
        faltas_limite: 'Faltas para alerta',
        tarifa_hora: 'Tarifa horaria ($)',
        alerta_seguro_dias: 'Alerta de seguro (días)',
        comedor_corte_turno_hora: 'Comedor: corte turno tarde',
        kiosco_token_dias: 'Vigencia de terminal (días)',
        ia_modelo: 'Asistente IA local',
        ia_timeout_segundos: 'Tiempo de espera IA (seg)',
        paginacion_filas: 'Filas por página'
    };

    function buildReadableSummary(entry, parsedJson) {
        var who = entry.usuario + ' (' + entry.rol + ')';
        var base = who + ' ejecutó "' + entry.accion + '" sobre ' + entry.entidad + '.';
        if (parsedJson && typeof parsedJson === 'object' && !Array.isArray(parsedJson)) {
            if (parsedJson.origen === 'sincronizacion_historica') {
                return base + ' Asiento reconstruido históricamente a partir del registro original en base de datos.';
            }
            if (parsedJson.antes && parsedJson.despues && typeof parsedJson.antes === 'object' && typeof parsedJson.despues === 'object') {
                var diffs = [];
                Object.keys(parsedJson.despues).forEach(function(k) {
                    var prev = parsedJson.antes[k];
                    var next = parsedJson.despues[k];
                    var prevStr = (prev === null || prev === undefined || prev === '') ? 'Sin definir' : String(prev);
                    var nextStr = (next === null || next === undefined || next === '') ? 'Sin definir' : String(next);
                    if (prevStr !== nextStr) {
                        diffs.push((PARAM_LABELS[k] || k) + ': ' + prevStr + ' → ' + nextStr);
                    }
                });
                if (diffs.length) {
                    return base + ' Cambios aplicados: ' + diffs.join(' | ') + '.';
                }
                return base + ' Sin cambios efectivos respecto a los valores previos.';
            }
            var parts = [];
            Object.keys(parsedJson).slice(0, 4).forEach(function(k) {
                var v = parsedJson[k];
                if (v !== null && v !== undefined && typeof v !== 'object') {
                    parts.push((PARAM_LABELS[k] || k) + ': ' + v);
                }
            });
            if (parts.length) {
                return base + ' Datos clave: ' + parts.join(' | ') + '.';
            }
        } else if (entry.detalle_cambio) {
            return base + ' ' + entry.detalle_cambio;
        }
        return base;
    }

    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.js-audit-inspect');
        if (!btn) return;
        if (!window.SGIELModal || typeof window.SGIELModal.open !== 'function') return;

        var rawPayload = btn.getAttribute('data-audit-detail');
        if (!rawPayload) return;

        var entry;
        try {
            entry = JSON.parse(rawPayload);
        } catch (err) {
            return;
        }

        var parsedJson = null;
        var rawDetail = (entry.detalle_cambio || '').trim();
        var formattedTechnical = '';
        try {
            if (rawDetail && (rawDetail.charAt(0) === '{' || rawDetail.charAt(0) === '[')) {
                parsedJson = JSON.parse(rawDetail);
                formattedTechnical = JSON.stringify(parsedJson, null, 2);
            }
        } catch (errJson) {
            parsedJson = null;
        }

        var hasStructuredTechnical = parsedJson !== null && formattedTechnical !== '';
        var readable = buildReadableSummary(entry, parsedJson);
        var localTimestamp = entry.fecha_hora_ar || entry.fecha_hora_iso || '—';
        var isoTimestamp = entry.fecha_hora_iso || '';

        var timestampHtml = '<span class="audit-modal-kv__date">' + escapeHtml(localTimestamp) + '</span>';

        var technicalHtml = hasStructuredTechnical
            ? '<pre class="audit-modal-json">' + escapeHtml(formattedTechnical) + '</pre>'
            : '<div class="audit-modal-empty"><i class="fa-regular fa-circle-check" aria-hidden="true"></i> Sin parámetros técnicos adicionales.</div>';

        var bodyHtml =
            '<div class="audit-modal-summary">' +
                '<div class="audit-modal-kv"><span class="audit-modal-kv__label">ID de Log</span><span class="audit-modal-kv__value">#' + escapeHtml(entry.id_log) + '</span></div>' +
                '<div class="audit-modal-kv"><span class="audit-modal-kv__label">Fecha y Hora Exacta</span><span class="audit-modal-kv__value">' + timestampHtml + '</span></div>' +
                '<div class="audit-modal-kv"><span class="audit-modal-kv__label">Usuario Responsable</span><span class="audit-modal-kv__value">' + escapeHtml(entry.usuario) + '</span></div>' +
                '<div class="audit-modal-kv"><span class="audit-modal-kv__label">Rol</span><span class="audit-modal-kv__value">' + escapeHtml(entry.rol) + '</span></div>' +
                '<div class="audit-modal-kv"><span class="audit-modal-kv__label">Dirección IP Origen</span><span class="audit-modal-kv__value audit-modal-kv__value--mono">' + escapeHtml(entry.ip_origen) + '</span></div>' +
                '<div class="audit-modal-kv"><span class="audit-modal-kv__label">Entidad Afectada</span><span class="audit-modal-kv__value">' + escapeHtml(entry.entidad) + '</span></div>' +
            '</div>' +
            '<h3 class="audit-modal-section-title"><i class="fa-solid fa-file-lines" aria-hidden="true"></i> Detalle Legible de la Operación</h3>' +
            '<div class="audit-modal-readable">' + escapeHtml(readable) + '</div>' +
            '<h3 class="audit-modal-section-title"><i class="fa-solid fa-code" aria-hidden="true"></i> Carga Técnica / Parámetros del Cambio</h3>' +
            technicalHtml;

        var footerHtml =
            '<span class="audit-compliance-seal">' +
                '<i class="fa-solid fa-shield-halved" aria-hidden="true"></i>' +
                'Registro inmutable protegido por motor MySQL (Append-Only — Ley N° 25.326)' +
            '</span>' +
            '<div class="audit-modal-actions">' +
                '<button type="button" id="audit-copy-detail-btn" class="btn btn-secondary audit-modal-btn-copy">' +
                    '<i class="fa-regular fa-copy" aria-hidden="true"></i> Copiar detalle' +
                '</button>' +
                '<button type="button" class="btn btn-accent audit-modal-btn-close" data-sgiel-modal-close>' +
                    'Cerrar' +
                '</button>' +
            '</div>';

        window.SGIELModal.open({
            title: 'Asiento de Auditoría #' + entry.id_log + ' — ' + entry.accion,
            subtitle: entry.entidad + ' · ' + entry.usuario + ' (' + entry.rol + ')',
            badge: {
                text: entry.categoria,
                className: 'audit-badge ' + entry.badge_class
            },
            bodyHtml: bodyHtml,
            footerHtml: footerHtml
        });

        var copyBtn = document.getElementById('audit-copy-detail-btn');
        if (copyBtn) {
            copyBtn.addEventListener('click', function() {
                var copyLines = [
                    'S.G.I.E.L. — Asiento de Auditoría #' + entry.id_log,
                    'Acción: ' + entry.accion + ' [' + entry.categoria + ']',
                    'Fecha y Hora: ' + localTimestamp + (isoTimestamp ? ' (' + isoTimestamp + ')' : ''),
                    'Usuario y Rol: ' + entry.usuario + ' (' + entry.rol + ')',
                    'Entidad Afectada: ' + entry.entidad,
                    'Dirección IP: ' + entry.ip_origen,
                    'Resumen: ' + readable
                ];
                if (hasStructuredTechnical) {
                    copyLines.push('Parámetros del cambio:', formattedTechnical);
                }
                var copyText = copyLines.join('\n');

                var markCopied = function() {
                    copyBtn.innerHTML = '<i class="fa-solid fa-check"></i> Copiado';
                    if (typeof window.showToast === 'function') {
                        window.showToast('Detalle de auditoría copiado al portapapeles.', 'success');
                    }
                };
                if (window.SgielUI && window.SgielUI.copyText) {
                    window.SgielUI.copyText(copyText, markCopied);
                } else if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                    navigator.clipboard.writeText(copyText).then(markCopied).catch(function(){});
                }
            });
        }
    });
})();
</script>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
