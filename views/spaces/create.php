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

<?php $__spCfg = json_encode(['basePath' => BASE_PATH, 'csrfVal' => csrfToken(), 'totalSpaces' => (int)$totalSpaces, 'inactiveCount' => (int)$inactiveSpacesCount, 'auxiliaries' => $details['auxiliares'] ?? []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
<script id="spaces-ui-script" src="<?= escape(BASE_PATH) ?>/public/spaces-ui.js" defer data-config="<?= escape($__spCfg ?: '{}') ?>"></script>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
