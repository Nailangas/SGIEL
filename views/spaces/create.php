<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Gestión de Salas y Espacios Formativos';
    $extraStylesheet = '/public/spaces-ui.css';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gestión de Salas y Espacios Formativos — S.G.I.E.L.</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/spaces-ui.css"></head>
<body><main>
<h1>Gestión de Salas y Espacios Formativos</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php }
$details = $details ?? ['auxiliares' => [], 'habitual' => [], 'today' => [], 'infants' => [], 'waitlist' => []];
$totalSpaces = count($spaces);
$activeSpacesCount = count(array_filter($spaces, static fn(array $s): bool => (int)$s['activo'] === 1));
$inactiveSpacesCount = $totalSpaces - $activeSpacesCount;
?>

<div class="card spaces-ui" style="background: var(--surface); border: 1.5px solid var(--border); border-top: 4px solid var(--primary); border-radius: var(--radius-lg); padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.75rem;">
        <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
            <h2 style="color: var(--primary); margin: 0; font-size: 1.25rem;"><i class="fa-solid fa-chalkboard-user mr-1"></i> Salas y Cupos <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre salas y cupos"></i><span class="sgiel-tooltip-content">Administrá capacidad máxima, perfil del espacio para reportes/IA, personal designado, inscriptos y estado.</span></span></h2>
            <span id="spaces-filtered-counter" class="badge" style="background: var(--primary-light); color: var(--primary); font-weight: 700; font-size: 0.85rem;">Mostrando <?= $activeSpacesCount ?> de <?= $totalSpaces ?> espacios</span>
            <span class="badge badge-success" style="font-size: 0.78rem;"><?= $activeSpacesCount ?> activas</span>
            <?php if ($inactiveSpacesCount > 0): ?>
                <span class="badge badge-danger" style="font-size: 0.78rem;"><?= $inactiveSpacesCount ?> inactivas</span>
            <?php endif; ?>
        </div>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
            <button type="button" id="btn-toggle-inactive-spaces" class="btn btn-secondary" style="margin: 0; padding: 0.5rem 0.95rem; font-weight: 700; border-radius: 10px;">
                <i class="fa-solid fa-eye-slash mr-1"></i> Ver salas inactivas<?= $inactiveSpacesCount > 0 ? ' (' . $inactiveSpacesCount . ')' : '' ?>
            </button>
            <button type="button" id="btn-open-space-create" class="btn btn-accent" style="margin: 0; background-color: #4A235A; color: #ffffff; padding: 0.55rem 1.15rem; font-weight: 700; border-radius: 10px;">
                <i class="fa-solid fa-plus mr-1"></i> Registrar Sala / Taller
            </button>
        </div>
    </div>

    <div class="spaces-rule-banner" role="note">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        <div>
            <strong>Regla institucional:</strong> Nombre, tipo y turno son inmutables tras el alta. Al dar de baja / inactivar una sala, sus infantes inscriptos conservan su historial y ficha médica, pero su matrícula activa se libera y pasan a condición de <strong>"Falta asignar sala"</strong> en el padrón.
        </div>
    </div>

    <?php if (!empty($flash) && is_array($flash)): ?>
        <?php
        $flashType = (string)($flash['type'] ?? 'success');
        $flashClass = $flashType === 'warning' ? 'spaces-flash--warning' : ($flashType === 'danger' ? 'spaces-flash--danger' : 'spaces-flash--success');
        $flashIcon = $flashType === 'warning' ? 'fa-triangle-exclamation' : ($flashType === 'danger' ? 'fa-circle-xmark' : 'fa-circle-check');
        ?>
        <div class="spaces-flash <?= $flashClass ?>" role="status">
            <div>
                <i class="fa-solid <?= $flashIcon ?> mr-1" aria-hidden="true"></i>
                <?= escape((string)($flash['message'] ?? '')) ?>
            </div>
            <?php if ((int)($flash['released'] ?? 0) > 0): ?>
                <a href="<?= escape(BASE_PATH) ?>/infantes?sin_sala=1" class="btn btn-secondary" style="margin: 0; padding: 0.35rem 0.75rem; font-size: 0.8rem; text-decoration: none;">
                    <i class="fa-solid fa-children mr-1"></i> Ver infantes pendientes de sala
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="spaces-toolbar" role="search" aria-label="Filtrar salas y espacios">
        <label>Buscar por nombre o descripción
            <input type="search" id="spaces-filter-search" class="form-control" placeholder="Ej: Salita Rosa, apoyo escolar, primera infancia...">
        </label>
        <label>Tipo
            <select id="spaces-filter-type" class="form-control" style="min-width: 165px;">
                <option value="">Todos los tipos</option>
                <option value="Salita Maternal">Salita Maternal</option>
                <option value="Taller Apoyo Escolar">Taller Apoyo Escolar</option>
                <option value="Taller Comunitario">Taller Comunitario</option>
            </select>
        </label>
        <label>Turno
            <select id="spaces-filter-shift" class="form-control" style="min-width: 165px;">
                <option value="">Todos los turnos</option>
                <option value="Manana">Mañana</option>
                <option value="Tarde">Tarde</option>
            </select>
        </label>
        <label>Estado
            <select id="spaces-filter-status" class="form-control">
                <option value="1" selected>Activas</option>
                <option value="0">Inactivas</option>
                <option value="">Todas</option>
            </select>
        </label>
        <button type="button" id="spaces-filter-reset" class="btn btn-secondary" style="margin: 0; min-height: 38px; padding: 0.4rem 0.85rem;">Limpiar</button>
    </div>

    <form id="spaces-batch-form" method="post" action="<?= escape(BASE_PATH) ?>/salas" class="spaces-batch-bar">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="accion" id="spaces-batch-action" value="">
        <div id="spaces-batch-inputs"></div>
        <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
            <strong id="spaces-batch-count" style="font-size: 0.84rem; color: var(--primary);">0 sala(s) seleccionada(s)</strong>
            <span class="text-muted" style="font-size: 0.78rem;">Seleccioná salas en la tabla para operar en lote</span>
        </div>
        <div class="spaces-batch-actions">
            <button type="button" id="btn-batch-inactivate" class="btn btn-secondary" disabled style="margin: 0; padding: 0.38rem 0.8rem; font-size: 0.8rem; color: #b45309; border-color: #f59e0b;">
                <i class="fa-solid fa-ban mr-1"></i> Dar de baja / Inactivar
            </button>
            <button type="button" id="btn-batch-reactivate" class="btn btn-secondary" disabled style="margin: 0; padding: 0.38rem 0.8rem; font-size: 0.8rem; color: var(--success); border-color: var(--success);">
                <i class="fa-solid fa-rotate-left mr-1"></i> Reactivar
            </button>
            <button type="button" id="btn-batch-delete" class="btn btn-secondary" disabled style="margin: 0; padding: 0.38rem 0.8rem; font-size: 0.8rem; color: var(--danger); border-color: var(--danger);">
                <i class="fa-solid fa-trash mr-1"></i> Borrar
            </button>
        </div>
    </form>

    <div style="overflow-x:auto">
    <table id="spaces-table">
        <thead>
            <tr>
                <th style="width: 36px; text-align: center;">
                    <input type="checkbox" id="spaces-select-all" aria-label="Seleccionar todas las salas visibles">
                </th>
                <th>Espacio y perfil</th>
                <th>Tipo</th>
                <th>Turno</th>
                <th>Vigentes / Cupo</th>
                <th>Dotación recomendada</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($spaces as $space):
            $sid = (int)$space['id_espacio'];
            $ocupados = (int)$space['ocupados'];
            $cupoMax = (int)$space['cupo_maximo'];
            $cupoLibre = max(0, $cupoMax - $ocupados);
            $superaCupo = $ocupados > $cupoMax;
            $pct = $cupoMax > 0 ? min(100, (int)round(($ocupados / $cupoMax) * 100)) : 100;
            $perfil = (string)($space['perfil_espacio'] ?? SpaceRegistry::defaultProfile((string)$space['tipo_espacio'], (string)$space['nombre_espacio']));
            $habitual = $details['habitual'][$sid] ?? null;
            $todayCov = $details['today'][$sid] ?? null;
            $enrolledList = $details['infants'][$sid] ?? [];
            $waitlist = $details['waitlist'][$sid] ?? [];
            $spacePayload = escape(json_encode([
                'id' => $sid,
                'nombre' => (string)$space['nombre_espacio'],
                'descripcion' => (string)($space['descripcion'] ?? ''),
                'perfil' => $perfil,
                'tipo' => (string)$space['tipo_espacio'],
                'turno_raw' => (string)$space['turno'],
                'turno' => $space['turno'] === 'Manana' ? 'Mañana' : (string)$space['turno'],
                'dias_semana' => (string)($space['dias_semana'] ?? ''),
                'horario_inicio' => (string)($space['horario_inicio'] ?? ''),
                'horario_fin' => (string)($space['horario_fin'] ?? ''),
                'duracion_horas' => $space['duracion_horas'] !== null ? (string)$space['duracion_horas'] : '',
                'horario_resumen' => (string)($space['horario_resumen'] ?? ''),
                'cupo' => $cupoMax,
                'ocupados' => $ocupados,
                'ratio' => (int)$space['ratio_recomendado_auxiliar'],
                'activo' => (int)$space['activo'] === 1 ? '1' : '0',
                'habitual' => $habitual,
                'today' => $todayCov,
                'infants' => $enrolledList,
                'waitlist' => $waitlist,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $searchText = mb_strtolower(trim($space['nombre_espacio'] . ' ' . $perfil . ' ' . $space['tipo_espacio']), 'UTF-8');
        ?>
            <tr class="space-row"
                data-search="<?= escape($searchText) ?>"
                data-type="<?= escape((string)$space['tipo_espacio']) ?>"
                data-shift="<?= escape((string)$space['turno']) ?>"
                data-status="<?= (int)$space['activo'] === 1 ? '1' : '0' ?>">
                <td style="text-align: center;">
                    <input type="checkbox"
                           class="space-batch-check"
                           value="<?= $sid ?>"
                           data-active="<?= (int)$space['activo'] === 1 ? '1' : '0' ?>"
                           data-ocupados="<?= $ocupados ?>"
                           data-name="<?= escape((string)$space['nombre_espacio']) ?>"
                           aria-label="Seleccionar <?= escape((string)$space['nombre_espacio']) ?>">
                </td>
                <td>
                    <strong><?= escape($space['nombre_espacio']) ?></strong>
                    <div class="spaces-profile"><?= escape($perfil) ?></div>
                </td>
                <td><span class="badge" style="background: var(--surface-alt); border: 1px solid var(--border); font-weight: 600;"><?= escape($space['tipo_espacio']) ?></span></td>
                <td>
                    <span class="badge <?= $space['turno'] === 'Manana' ? 'badge-manana' : 'badge-tarde' ?>"><i class="fa-solid <?= $space['turno'] === 'Manana' ? 'fa-sun' : 'fa-cloud-sun' ?> mr-1"></i><?= escape($space['turno'] === 'Manana' ? 'Mañana' : $space['turno']) ?></span>
                    <?php if (!empty($space['horario_resumen'])): ?>
                        <div class="text-muted" style="font-size: 0.74rem; margin-top: 0.25rem; line-height: 1.3;"><?= escape((string)$space['horario_resumen']) ?></div>
                    <?php endif; ?>
                </td>
                <td class="spaces-occupancy">
                    <div class="spaces-occupancy-top">
                        <strong><?= $ocupados ?> / <?= $cupoMax ?></strong>
                        <?php if ($superaCupo): ?>
                            <span style="color: var(--danger); font-weight: 700; font-size: 0.76rem;"><i class="fa-solid fa-triangle-exclamation"></i> Supera cupo</span>
                        <?php elseif ($cupoLibre > 0): ?>
                            <span style="color: var(--success); font-weight: 700; font-size: 0.76rem;"><?= $cupoLibre ?> libre(s)</span>
                        <?php else: ?>
                            <span style="color: var(--amber); font-weight: 700; font-size: 0.76rem;">Sin cupo</span>
                        <?php endif; ?>
                    </div>
                    <div class="spaces-occupancy-bar" aria-hidden="true">
                        <div class="spaces-occupancy-fill <?= $superaCupo ? 'is-over' : ($cupoLibre === 0 ? 'is-full' : '') ?>" style="width: <?= $pct ?>%;"></div>
                    </div>
                </td>
                <td>
                    <?= escape((string) $space['personas_recomendadas']) ?> personas
                    <span class="text-muted" style="font-size: 0.75rem; display: block;">(1 cada <?= (int)$space['ratio_recomendado_auxiliar'] ?>)</span>
                    <?php if ($space['personas_recomendadas'] > 2): ?>
                        <strong style="color: var(--amber); display: block; font-size: 0.78rem;">Supera 2 personas</strong>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ((int)$space['activo'] === 1): ?>
                        <span class="badge badge-success">Activa</span>
                    <?php else: ?>
                        <span class="badge badge-danger">Inactiva</span>
                    <?php endif; ?>
                </td>
                <td class="spaces-actions-cell">
                    <div class="spaces-actions">
                        <button type="button" class="btn btn-primary btn-space-detail" data-space="<?= $spacePayload ?>" data-tab="details" style="margin: 0; padding: 0.35rem 0.65rem; font-size: 0.8rem;" title="Ver ficha integral de la sala">
                            <i class="fa-solid fa-eye"></i> Ver ficha
                        </button>
                        <button type="button" class="btn btn-secondary btn-space-edit" data-space="<?= $spacePayload ?>" data-tab="edit" style="margin: 0; padding: 0.35rem 0.65rem; font-size: 0.8rem;">
                            <i class="fa-solid fa-pen-to-square"></i> Editar
                        </button>
                        <div class="spaces-dropdown">
                            <button type="button" class="btn btn-secondary spaces-dropdown-toggle" aria-expanded="false" aria-haspopup="menu" style="margin: 0; padding: 0.35rem 0.6rem; font-size: 0.8rem;">
                                Accesos <i class="fa-solid fa-chevron-down" aria-hidden="true" style="font-size: 0.7rem;"></i>
                            </button>
                            <div class="spaces-dropdown-menu" role="menu" hidden>
                                <a role="menuitem" href="<?= escape(BASE_PATH . '/asignaciones?turno=' . urlencode((string)$space['turno'])) ?>"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i> Custodia del turno</a>
                                <a role="menuitem" href="<?= escape(BASE_PATH . '/asistencia?id_espacio=' . $sid . '&turno=' . urlencode((string)$space['turno'])) ?>"><i class="fa-solid fa-clipboard-user" aria-hidden="true"></i> Tomar / ver asistencia</a>
                                <a role="menuitem" href="<?= escape(BASE_PATH . '/infantes/espera?id_espacio=' . $sid) ?>"><i class="fa-solid fa-list-ol" aria-hidden="true"></i> Lista de espera (<?= count($waitlist) ?>)</a>
                                <a role="menuitem" href="<?= escape(BASE_PATH . '/infantes?id_espacio=' . $sid) ?>"><i class="fa-solid fa-children" aria-hidden="true"></i> Ver alumnos (<?= $ocupados ?>)</a>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <tr id="spaces-empty-row" style="display: none;">
            <td colspan="8" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">
                No hay espacios que coincidan con los filtros aplicados.
            </td>
        </tr>
        </tbody>
    </table>
    </div>
</div>

<template id="space-create-tpl">
    <form id="modal-space-create-form" method="post" action="<?= escape(BASE_PATH) ?>/salas/alta">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="accion" value="crear">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.85rem;">
            <label style="margin: 0; font-weight: 600;">Nombre <input name="nombre" maxlength="80" pattern="[^\x00-\x1F\x7F]+" placeholder="Ej: Salita Rosa" required></label>
            <label style="margin: 0; font-weight: 600;">Tipo
                <select name="tipo" class="form-control" required>
                    <option value="">Seleccionar tipo</option>
                    <option value="Salita Maternal">Salita Maternal</option>
                    <option value="Taller Apoyo Escolar">Apoyo Escolar</option>
                    <option value="Taller Comunitario">Taller Comunitario</option>
                </select>
            </label>
            <label style="margin: 0; font-weight: 600;">Turno
                <select name="turno" class="form-control" required>
                    <option value="">Seleccionar turno</option>
                    <option value="Manana">Mañana</option>
                    <option value="Tarde">Tarde</option>
                </select>
            </label>
            <label style="margin: 0; font-weight: 600;">Cupo máximo <input name="cupo" type="number" min="1" max="2147483647" step="1" placeholder="Ej: 15" required></label>
            <label style="margin: 0; font-weight: 600;">Niños por persona <input name="ratio" type="number" min="1" max="2147483647" step="1" value="10" required></label>
            <label style="margin: 0; font-weight: 600; grid-column: 1 / -1;">Descripción / perfil del espacio (opcional, útil para reportes/IA)
                <textarea name="descripcion" rows="2" maxlength="255" class="form-control" placeholder="Ej: Sala orientada a estimulación temprana (2 a 3 años)"></textarea>
            </label>
        </div>
    </form>
</template>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var basePath = <?= json_encode(BASE_PATH, JSON_UNESCAPED_SLASHES) ?>;
    var csrfVal = <?= json_encode(csrfToken(), JSON_UNESCAPED_SLASHES) ?>;
    var totalSpaces = <?= (int)$totalSpaces ?>;
    var inactiveCount = <?= (int)$inactiveSpacesCount ?>;
    var auxiliaries = <?= json_encode($details['auxiliares'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var esc = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(s) {
        return String(s === null || s === undefined ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    };

    // Filtering & Active/Inactive toggle (Personal pattern)
    var searchInput = document.getElementById('spaces-filter-search');
    var typeSelect = document.getElementById('spaces-filter-type');
    var shiftSelect = document.getElementById('spaces-filter-shift');
    var statusSelect = document.getElementById('spaces-filter-status');
    var resetBtn = document.getElementById('spaces-filter-reset');
    var toggleInactiveBtn = document.getElementById('btn-toggle-inactive-spaces');
    var counterEl = document.getElementById('spaces-filtered-counter');
    var emptyRow = document.getElementById('spaces-empty-row');
    var rows = Array.prototype.slice.call(document.querySelectorAll('#spaces-table tbody tr.space-row'));
    var selectAllCb = document.getElementById('spaces-select-all');
    var batchChecks = Array.prototype.slice.call(document.querySelectorAll('.space-batch-check'));

    function syncToggleButton() {
        if (!toggleInactiveBtn || !statusSelect) return;
        if (statusSelect.value === '0') {
            toggleInactiveBtn.innerHTML = '<i class="fa-solid fa-eye mr-1"></i> Ver salas activas';
        } else {
            toggleInactiveBtn.innerHTML = '<i class="fa-solid fa-eye-slash mr-1"></i> Ver salas inactivas' + (inactiveCount > 0 ? ' (' + inactiveCount + ')' : '');
        }
    }

    function applySpaceFilters() {
        var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
        var t = typeSelect ? typeSelect.value : '';
        var sh = shiftSelect ? shiftSelect.value : '';
        var st = statusSelect ? statusSelect.value : '';
        var visible = 0;

        rows.forEach(function(row) {
            var matchSearch = !q || (row.getAttribute('data-search') || '').indexOf(q) !== -1;
            var matchType = !t || row.getAttribute('data-type') === t;
            var matchShift = !sh || row.getAttribute('data-shift') === sh;
            var matchStatus = !st || row.getAttribute('data-status') === st;
            var show = matchSearch && matchType && matchShift && matchStatus;
            row.style.display = show ? '' : 'none';
            if (!show) {
                var cb = row.querySelector('.space-batch-check');
                if (cb) cb.checked = false;
            }
            if (show) visible++;
        });

        if (counterEl) {
            counterEl.textContent = 'Mostrando ' + visible + ' de ' + totalSpaces + ' espacios';
        }
        if (emptyRow) {
            emptyRow.style.display = (visible === 0 && totalSpaces > 0) ? '' : 'none';
        }
        syncToggleButton();
        updateBatchBar();
    }

    [searchInput, typeSelect, shiftSelect, statusSelect].forEach(function(el) {
        if (!el) return;
        el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', applySpaceFilters);
    });
    if (toggleInactiveBtn && statusSelect) {
        toggleInactiveBtn.addEventListener('click', function() {
            statusSelect.value = statusSelect.value === '0' ? '1' : '0';
            applySpaceFilters();
        });
    }
    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            if (searchInput) searchInput.value = '';
            if (typeSelect) typeSelect.value = '';
            if (shiftSelect) shiftSelect.value = '';
            if (statusSelect) statusSelect.value = '1';
            applySpaceFilters();
        });
    }

    // Batch selection bar
    var batchForm = document.getElementById('spaces-batch-form');
    var batchActionInput = document.getElementById('spaces-batch-action');
    var batchInputsDiv = document.getElementById('spaces-batch-inputs');
    var batchCountEl = document.getElementById('spaces-batch-count');
    var btnBatchInact = document.getElementById('btn-batch-inactivate');
    var btnBatchReact = document.getElementById('btn-batch-reactivate');
    var btnBatchDel = document.getElementById('btn-batch-delete');

    function getSelectedChecks() {
        return batchChecks.filter(function(cb) {
            var tr = cb.closest('tr');
            return cb.checked && tr && tr.style.display !== 'none';
        });
    }

    function updateBatchBar() {
        var sel = getSelectedChecks();
        var hasSel = sel.length > 0;
        var hasActive = sel.some(function(cb) { return cb.getAttribute('data-active') === '1'; });
        var hasInactive = sel.some(function(cb) { return cb.getAttribute('data-active') === '0'; });

        if (batchCountEl) batchCountEl.textContent = sel.length + ' sala(s) seleccionada(s)';
        if (btnBatchInact) btnBatchInact.disabled = !hasActive;
        if (btnBatchReact) btnBatchReact.disabled = !hasInactive;
        if (btnBatchDel) btnBatchDel.disabled = !hasSel;

        if (selectAllCb) {
            var visibleCbs = batchChecks.filter(function(cb) {
                var tr = cb.closest('tr');
                return tr && tr.style.display !== 'none';
            });
            selectAllCb.checked = visibleCbs.length > 0 && visibleCbs.every(function(cb) { return cb.checked; });
        }
    }

    if (selectAllCb) {
        selectAllCb.addEventListener('change', function() {
            batchChecks.forEach(function(cb) {
                var tr = cb.closest('tr');
                if (tr && tr.style.display !== 'none') cb.checked = selectAllCb.checked;
            });
            updateBatchBar();
        });
    }
    batchChecks.forEach(function(cb) {
        cb.addEventListener('change', updateBatchBar);
    });

    function submitBatch(actionName, confirmMsg) {
        var sel = getSelectedChecks();
        if (!sel.length || !batchForm || !batchActionInput || !batchInputsDiv) return;
        if (confirmMsg && !window.confirm(confirmMsg)) return;
        batchActionInput.value = actionName;
        batchInputsDiv.innerHTML = sel.map(function(cb) {
            return '<input type="hidden" name="ids[]" value="' + esc(cb.value) + '">';
        }).join('');
        batchForm.submit();
    }

    if (btnBatchInact) {
        btnBatchInact.addEventListener('click', function() {
            var sel = getSelectedChecks().filter(function(cb) { return cb.getAttribute('data-active') === '1'; });
            var infCount = sel.reduce(function(acc, cb) { return acc + (parseInt(cb.getAttribute('data-ocupados') || '0', 10) || 0); }, 0);
            var msg = '¿Dar de baja / inactivar ' + sel.length + ' sala(s)?';
            if (infCount > 0) {
                msg += '\n\nAtención: ' + infCount + ' infante(s) inscripto(s) pasarán a quedar en condición de "Falta asignar sala" en el padrón (conservando historial y ficha médica).';
            }
            submitBatch('lote_inactivar', msg);
        });
    }
    if (btnBatchReact) {
        btnBatchReact.addEventListener('click', function() {
            var sel = getSelectedChecks().filter(function(cb) { return cb.getAttribute('data-active') === '0'; });
            submitBatch('lote_reactivar', '¿Reactivar ' + sel.length + ' sala(s) seleccionada(s)?');
        });
    }
    if (btnBatchDel) {
        btnBatchDel.addEventListener('click', function() {
            var sel = getSelectedChecks();
            submitBatch('lote_eliminar', '¿Eliminar físicamente ' + sel.length + ' sala(s)?\n\nNota: Solo se eliminan salas sin historial de matrículas, custodia ni lista de espera.');
        });
    }

    // Floating popover dropdown for Accesos (never clipped by overflow-x:auto, closed by default)
    var activeFloatingMenu = null;
    function closeAllDropdowns() {
        document.querySelectorAll('.spaces-dropdown-menu.is-open').forEach(function(menu) {
            menu.classList.remove('is-open');
            menu.setAttribute('hidden', '');
        });
        document.querySelectorAll('.spaces-dropdown-toggle[aria-expanded="true"]').forEach(function(btn) {
            btn.setAttribute('aria-expanded', 'false');
        });
        activeFloatingMenu = null;
    }
    document.querySelectorAll('.spaces-dropdown-toggle').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            var dd = btn.closest('.spaces-dropdown');
            var menu = dd ? dd.querySelector('.spaces-dropdown-menu') : null;
            if (!menu) return;
            var wasOpen = menu.classList.contains('is-open');
            closeAllDropdowns();
            if (!wasOpen) {
                menu.removeAttribute('hidden');
                menu.classList.add('is-open');
                btn.setAttribute('aria-expanded', 'true');
                var rect = btn.getBoundingClientRect();
                var menuW = menu.offsetWidth || 200;
                var menuH = menu.offsetHeight || 160;
                var left = Math.max(8, Math.min(window.innerWidth - menuW - 8, rect.right - menuW));
                var top = (rect.bottom + 4 + menuH > window.innerHeight) ? Math.max(8, rect.top - menuH - 4) : (rect.bottom + 4);
                menu.style.left = left + 'px';
                menu.style.top = top + 'px';
                activeFloatingMenu = menu;
            }
        });
    });
    document.addEventListener('click', function(e) {
        if (activeFloatingMenu && !activeFloatingMenu.contains(e.target)) closeAllDropdowns();
    });
    window.addEventListener('scroll', closeAllDropdowns, true);
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeAllDropdowns();
    });

    // Create modal
    var createBtn = document.getElementById('btn-open-space-create');
    var createTpl = document.getElementById('space-create-tpl');
    if (createBtn && createTpl) {
        createBtn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            window.SGIELModal.open({
                title: 'Registrar Sala / Taller',
                subtitle: 'Alta de espacio formativo institucional',
                badge: 'Nueva Sala',
                size: 'lg',
                bodyHtml: createTpl.innerHTML,
                footerHtml: '<button type="submit" form="modal-space-create-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-plus"></i> Registrar Espacio</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
        });
    }

    // Comprehensive Room Modal (Editar + Ver ficha)
    function openRoomModal(s, initialTab) {
        if (!window.SGIELModal) return;
        var ocupados = parseInt(s.ocupados || 0, 10) || 0;
        var initialDesc = s.descripcion == null ? '' : s.descripcion;
        var hab = s.habitual || null;
        var tod = s.today || null;
        var infs = Array.isArray(s.infants) ? s.infants : [];
        var wait = Array.isArray(s.waitlist) ? s.waitlist : [];

        var auxOptions = '<option value="">Seleccionar auxiliar...</option>' + auxiliaries.map(function(a) {
            var selected = (hab && parseInt(hab.id_auxiliar, 10) === parseInt(a.id_auxiliar, 10)) ? ' selected' : '';
            return '<option value="' + esc(a.id_auxiliar) + '"' + selected + '>' + esc(a.apellido + ', ' + a.nombre + ' (' + a.funcion_operativa + ')') + '</option>';
        }).join('');

        var infantsHtml = infs.length
            ? '<ul class="space-modal-list">' + infs.map(function(inf) {
                var edadTxt = (inf.edad !== null && inf.edad !== undefined) ? (inf.edad + ' años') : '';
                var obsTxt = inf.observacion ? (' · ' + inf.observacion) : '';
                return '<li><div><strong>' + esc(inf.apellido + ', ' + inf.nombre) + '</strong> <span class="text-muted">DNI ' + esc(inf.dni) + (edadTxt ? ' · ' + esc(edadTxt) : '') + '</span>' + (obsTxt ? '<div class="text-muted" style="font-size:0.75rem;">' + esc(obsTxt) + '</div>' : '') + '</div><a href="' + esc(basePath) + '/infantes/legajo?id=' + esc(inf.id_infante) + '" class="btn btn-secondary" style="margin:0;padding:0.22rem 0.55rem;font-size:0.75rem;text-decoration:none;">Legajo</a></li>';
            }).join('') + '</ul>'
            : '<p class="text-muted" style="margin:0.35rem 0 0;font-size:0.84rem;">No hay infantes con matrícula vigente en esta sala.</p>';

        var waitlistHtml = wait.length
            ? '<ul class="space-modal-list">' + wait.map(function(w) {
                return '<li><div><strong>' + esc(w.apellido + ', ' + w.nombre) + '</strong> <span class="text-muted">DNI ' + esc(w.dni) + '</span></div><span class="badge" style="font-size:0.72rem;">' + esc(w.estado) + '</span></li>';
            }).join('') + '</ul>'
            : '<p class="text-muted" style="margin:0.35rem 0 0;font-size:0.84rem;">Sin infantes en lista de espera.</p>';

        var tabEditActive = initialTab !== 'details';
        var bodyHtml =
            '<div class="space-modal-tabs" role="tablist">' +
                '<button type="button" class="space-modal-tab' + (tabEditActive ? ' is-active' : '') + '" data-space-tab="edit" role="tab">Datos y Perfil</button>' +
                '<button type="button" class="space-modal-tab" data-space-tab="staff" role="tab">Personal Designado</button>' +
                '<button type="button" class="space-modal-tab' + (!tabEditActive ? ' is-active' : '') + '" data-space-tab="infants" role="tab">Infantes (' + infs.length + ') y Espera (' + wait.length + ')</button>' +
            '</div>' +

            '<div class="space-modal-panel' + (tabEditActive ? ' is-active' : '') + '" data-space-panel="edit">' +
                '<form id="modal-space-edit-form" method="post" action="' + esc(basePath) + '/salas">' +
                    '<input type="hidden" name="csrf" value="' + esc(csrfVal) + '">' +
                    '<input type="hidden" name="accion" value="editar">' +
                    '<input type="hidden" name="id" value="' + esc(s.id) + '">' +
                    '<div class="audit-modal-summary" style="margin-bottom:0.9rem;">' +
                        '<div><span class="audit-modal-kv__label">Espacio</span><span class="audit-modal-kv__value">' + esc(s.nombre) + '</span></div>' +
                        '<div><span class="audit-modal-kv__label">Tipo</span><span class="audit-modal-kv__value">' + esc(s.tipo) + '</span></div>' +
                        '<div><span class="audit-modal-kv__label">Turno</span><span class="audit-modal-kv__value">' + esc(s.turno) + '</span></div>' +
                        '<div><span class="audit-modal-kv__label">Vigentes actuales</span><span class="audit-modal-kv__value">' + esc(ocupados) + '</span></div>' +
                    '</div>' +
                    '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:0.85rem;">' +
                        '<label style="margin:0;font-weight:600;">Cupo máximo <input name="cupo" type="number" min="' + Math.max(1, ocupados) + '" max="2147483647" step="1" value="' + esc(s.cupo) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Niños por persona (dotación) <input name="ratio" type="number" min="1" max="2147483647" step="1" value="' + esc(s.ratio) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Estado <select id="space-edit-activo" name="activo" class="form-control"><option value="1"' + (s.activo === '1' ? ' selected' : '') + '>Activa</option><option value="0"' + (s.activo === '0' ? ' selected' : '') + '>Inactiva</option></select></label>' +
                        '<label style="margin:0;font-weight:600;">Días de cursado <input name="dias_semana" maxlength="80" value="' + esc(s.dias_semana || '') + '" placeholder="Ej: Martes y Jueves"></label>' +
                        '<label style="margin:0;font-weight:600;">Hora inicio <input name="horario_inicio" type="time" value="' + esc(s.horario_inicio || '') + '"></label>' +
                        '<label style="margin:0;font-weight:600;">Hora fin <input name="horario_fin" type="time" value="' + esc(s.horario_fin || '') + '"></label>' +
                        '<label style="margin:0;font-weight:600;">Duración (horas) <input name="duracion_horas" type="number" step="0.5" min="0.5" max="12" value="' + esc(s.duracion_horas || '') + '" placeholder="Ej: 2"></label>' +
                        '<label style="margin:0;font-weight:600;grid-column:1 / -1;">Descripción / perfil del espacio (útil para reportes e IA)' +
                            '<textarea name="descripcion" rows="3" maxlength="255" class="form-control" placeholder="Contexto pedagógico o perfil de la sala...">' + esc(initialDesc) + '</textarea>' +
                        '</label>' +
                    '</div>' +
                    '<p style="margin:0.65rem 0 0;font-size:0.78rem;color:var(--text-muted);">Espacio, tipo y turno son inmutables. El cupo máximo no puede ser menor a las matrículas vigentes.</p>' +
                    '<div id="space-edit-inactivate-warning" class="space-inactivate-warning" style="display:none;" role="alert"></div>' +
                '</form>' +
            '</div>' +

            '<div class="space-modal-panel" data-space-panel="staff">' +
                '<div class="space-modal-box">' +
                    '<div style="font-size:0.84rem;margin-bottom:0.35rem;"><strong>Auxiliar habitual (' + esc(s.turno) + '):</strong> ' + (hab ? esc(hab.apellido + ', ' + hab.nombre) : '<em class="text-muted">Sin auxiliar habitual designado</em>') + '</div>' +
                    '<div style="font-size:0.84rem;"><strong>Cobertura activa hoy:</strong> ' + (tod ? esc(tod.apellido + ', ' + tod.nombre) + ' <span class="badge badge-success" style="font-size:0.72rem;">Activa hoy</span>' : '<em class="text-muted">Sin cobertura explícita registrada hoy</em>') + '</div>' +
                '</div>' +
                '<form method="post" action="' + esc(basePath) + '/salas" class="space-modal-box" style="margin-bottom:0;">' +
                    '<input type="hidden" name="csrf" value="' + esc(csrfVal) + '">' +
                    '<input type="hidden" name="id_espacio" value="' + esc(s.id) + '">' +
                    '<input type="hidden" name="turno" value="' + esc(s.turno_raw) + '">' +
                    '<label style="margin:0 0 0.65rem;font-weight:600;display:block;">Designar o cambiar auxiliar' +
                        '<select name="id_auxiliar" class="form-control" required style="margin-top:0.25rem;">' + auxOptions + '</select>' +
                    '</label>' +
                    '<label style="display:flex;align-items:center;gap:0.45rem;font-size:0.78rem;color:var(--text-muted);margin:0 0 0.7rem;">' +
                        '<input type="checkbox" name="forzar" value="1" style="width:auto;margin:0;"> Confirmar cobertura hoy aunque figure sin disponibilidad habitual' +
                    '</label>' +
                    '<div style="display:flex;flex-wrap:wrap;gap:0.5rem;">' +
                        '<button type="submit" name="accion" value="designar_habitual" class="btn btn-primary" style="margin:0;font-size:0.82rem;"><i class="fa-solid fa-bookmark mr-1"></i> Guardar como Habitual</button>' +
                        '<button type="submit" name="accion" value="cubrir_hoy" class="btn btn-secondary" style="margin:0;font-size:0.82rem;"><i class="fa-solid fa-calendar-day mr-1"></i> Cubrir solo por hoy</button>' +
                    '</div>' +
                '</form>' +
            '</div>' +

            '<div class="space-modal-panel' + (!tabEditActive ? ' is-active' : '') + '" data-space-panel="infants">' +
                '<div class="space-modal-box">' +
                    '<div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">' +
                        '<strong>Infantes con matrícula vigente (' + infs.length + ')</strong>' +
                        '<div style="display:flex;gap:0.4rem;flex-wrap:wrap;">' +
                            '<a href="' + esc(basePath) + '/infantes/matricular?id_espacio=' + esc(s.id) + '" class="btn btn-primary" style="margin:0;padding:0.28rem 0.65rem;font-size:0.76rem;text-decoration:none;"><i class="fa-solid fa-user-plus mr-1"></i> Matricular infante</a>' +
                            '<a href="' + esc(basePath) + '/infantes?id_espacio=' + esc(s.id) + '" class="btn btn-secondary" style="margin:0;padding:0.28rem 0.65rem;font-size:0.76rem;text-decoration:none;"><i class="fa-solid fa-list mr-1"></i> Ver padrón filtrado</a>' +
                        '</div>' +
                    '</div>' +
                    infantsHtml +
                '</div>' +
                '<div class="space-modal-box" style="margin-bottom:0;">' +
                    '<div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">' +
                        '<strong>Lista de espera (' + wait.length + ')</strong>' +
                        '<a href="' + esc(basePath) + '/infantes/espera?id_espacio=' + esc(s.id) + '" class="btn btn-secondary" style="margin:0;padding:0.25rem 0.6rem;font-size:0.75rem;text-decoration:none;">Gestionar cola FIFO</a>' +
                    '</div>' +
                    waitlistHtml +
                '</div>' +
            '</div>';

        window.SGIELModal.open({
            title: 'Sala — ' + s.nombre,
            subtitle: s.tipo + ' · Turno ' + s.turno,
            badge: s.activo === '1' ? 'Activa' : 'Inactiva',
            size: 'lg',
            bodyHtml: bodyHtml,
            footerHtml: '<button type="submit" form="modal-space-edit-form" id="modal-space-save-btn" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-save"></i> Guardar Datos de Sala</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
        });

        // Tabs switching inside modal
        document.querySelectorAll('.space-modal-tab').forEach(function(tabBtn) {
            tabBtn.addEventListener('click', function() {
                var target = tabBtn.getAttribute('data-space-tab');
                document.querySelectorAll('.space-modal-tab').forEach(function(t) { t.classList.remove('is-active'); });
                document.querySelectorAll('.space-modal-panel').forEach(function(p) { p.classList.remove('is-active'); });
                tabBtn.classList.add('is-active');
                var panel = document.querySelector('.space-modal-panel[data-space-panel="' + target + '"]');
                if (panel) panel.classList.add('is-active');
                var saveBtn = document.getElementById('modal-space-save-btn');
                if (saveBtn) saveBtn.style.display = target === 'edit' ? '' : 'none';
            });
        });
        var saveBtnInit = document.getElementById('modal-space-save-btn');
        if (saveBtnInit && !tabEditActive) saveBtnInit.style.display = 'none';

        var activeSel = document.getElementById('space-edit-activo');
        var warnBox = document.getElementById('space-edit-inactivate-warning');
        function updateInactivateWarning() {
            if (!activeSel || !warnBox) return;
            if (activeSel.value === '0') {
                if (ocupados > 0 && s.activo === '1') {
                    warnBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation mr-1"></i> <strong>Atención:</strong> Al inactivar esta sala, <strong>' + ocupados + ' infante(s)</strong> actualmente inscriptos pasarán a quedar en condición de <strong>"Falta asignar sala"</strong> en el padrón (conservando su historial y ficha médica), se liberará su matrícula activa y se finalizará la custodia vigente de la sala.';
                } else {
                    warnBox.innerHTML = '<i class="fa-solid fa-circle-info mr-1"></i> Al mantener o pasar esta sala a <strong>Inactiva</strong>, no recibirá nuevas inscripciones hasta volver a activarse.';
                }
                warnBox.style.display = 'block';
            } else {
                warnBox.style.display = 'none';
            }
        }
        if (activeSel) {
            activeSel.addEventListener('change', updateInactivateWarning);
            updateInactivateWarning();
        }
    }

    document.querySelectorAll('.btn-space-edit, .btn-space-detail').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var s;
            try { s = JSON.parse(btn.getAttribute('data-space') || '{}'); } catch (e) { return; }
            openRoomModal(s, btn.getAttribute('data-tab') || 'edit');
        });
    });

    // Apply initial active-only filter on load
    applySpaceFilters();
});
</script>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
