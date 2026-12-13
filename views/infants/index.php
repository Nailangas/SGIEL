<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
$isMedicalContext = (($_GET['contexto'] ?? '') === 'medica');
if ($hasLayout) {
    $pageHeading = $isMedicalContext
        ? 'Acceso Guiado a Fichas Médicas (Ley N° 25.326)'
        : 'Padrón Institucional de Infantes';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Padrón institucional de infantes — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
<h1>Padrón institucional de infantes</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>
<style>
    .infant-missing-room-badge {
        display: inline-flex; align-items: center; gap: 0.3rem;
        padding: 0.22rem 0.55rem; border-radius: 999px;
        background: #fef3c7; color: #92400e; border: 1px solid #f59e0b;
        font-weight: 700; font-size: 0.76rem; white-space: nowrap;
    }
    html.dark .infant-missing-room-badge, html.dark-mode .infant-missing-room-badge,
    body.dark .infant-missing-room-badge, body.dark-mode .infant-missing-room-badge {
        background: #451a03; color: #fde68a; border-color: #d97706;
    }
    .infant-assign-link {
        display: inline-block; margin-left: 0.35rem; font-size: 0.78rem;
        font-weight: 700; color: var(--primary); text-decoration: underline; white-space: nowrap;
    }
    .infant-row-actions {
        display: inline-flex; align-items: center; gap: 0.35rem; flex-wrap: nowrap;
    }
    .infant-row-actions > .btn {
        margin: 0; min-height: 32px; padding: 0.3rem 0.58rem;
        font-size: 0.78rem; border-radius: 8px; flex-shrink: 0;
        display: inline-flex; align-items: center; justify-content: center;
    }
</style>

<?php if ($isMedicalContext): ?>
<div style="background: linear-gradient(120deg, #117A65 0%, #0E6251 100%); color: #ffffff; border-radius: var(--radius-lg); padding: 1rem 1.35rem; margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.85rem; box-shadow: var(--shadow);">
    <div style="display: flex; align-items: center; gap: 0.75rem; min-width: 0;">
        <span style="width: 40px; height: 40px; border-radius: 50%; background: rgba(255,255,255,0.18); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1.15rem;">
            <i class="fa-solid fa-notes-medical"></i>
        </span>
        <div>
            <div style="font-weight: 800; font-size: 1rem;">Acceso Directo a Ficha Médica</div>
            <div style="font-size: 0.85rem; opacity: 0.94;">Buscá al infante por apellido o DNI y hacé clic en <strong>Abrir Ficha Médica</strong>.</div>
        </div>
    </div>
</div>
<?php else: ?>
<!-- Barra superior única -->
<div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; margin-bottom: 1.25rem; flex-wrap: wrap;">
    <div style="display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
        <?php if ($canManageInfants ?? false): ?>
            <a href="<?= escape(BASE_PATH) ?>/infantes/espera" class="btn btn-secondary" style="margin: 0; padding: 0.55rem 1.1rem; font-size: 0.85rem; font-weight: 700; border-radius: 12px;"><i class="fa-solid fa-list-ol mr-1 text-purple-600"></i> Lista de Espera FIFO</a>
            <a href="<?= escape(BASE_PATH) ?>/tutores/alta" class="btn btn-secondary" style="margin: 0; padding: 0.55rem 1.1rem; font-size: 0.85rem; font-weight: 700; border-radius: 12px;"><i class="fa-solid fa-user-group mr-1 text-emerald-600"></i> Tutores Responsables</a>
        <?php else: ?>
            <span class="badge" style="background: var(--surface-alt); border: 1px solid var(--border); color: var(--primary); font-weight: 700; padding: 0.4rem 0.85rem; border-radius: 999px;"><i class="fa-solid fa-eye mr-1"></i> Consulta de Solo Lectura (Auxiliar de Sala)</span>
        <?php endif; ?>
        <a href="<?= escape(BASE_PATH) ?>/infantes/plantilla-pdf" data-pdf-modal data-pdf-title="Ficha de Inscripción de Infantes y Tutores" data-pdf-scope="Plantilla oficial en blanco lista para imprimir y completar." class="btn btn-secondary" style="margin: 0; padding: 0.55rem 1.05rem; font-size: 0.85rem; font-weight: 700; border-radius: 12px;"><i class="fa-solid fa-file-lines mr-1"></i> Plantilla Inscripción PDF</a>
        <?php if ($canManageInfants ?? false): ?>
            <?php
            $hasInfantFilters = ($filters['dni'] ?? '') !== '' || ($filters['nombre'] ?? '') !== '' || ($filters['dni_tutor'] ?? '') !== '' || ($filters['apellido_tutor'] ?? '') !== '' || ($filters['id_espacio'] ?? '') !== '' || ($filters['turno'] ?? '') !== '' || ($filters['estado'] ?? '') !== '';
            $infPdfScope = $hasInfantFilters ? 'Exportando nómina según los filtros activos.' : 'Sin filtros activos: exportando toda la nómina de infantes.';
            ?>
            <a href="<?= escape(BASE_PATH . '/infantes/exportar-pdf?' . http_build_query($filters)) ?>" data-pdf-modal data-pdf-title="Nómina Oficial de Infantes" data-pdf-scope="<?= escape($infPdfScope) ?>" class="btn btn-pdf" style="margin: 0; padding: 0.55rem 1.05rem; font-size: 0.85rem; font-weight: 700; border-radius: 12px;"><i class="fa-solid fa-file-pdf mr-1"></i> Exportar PDF</a>
        <?php endif; ?>
    </div>
    <?php if ($canManageInfants ?? false): ?>
        <a href="<?= escape(BASE_PATH) ?>/infantes/alta" class="btn btn-accent" style="margin: 0; padding: 0.58rem 1.2rem; font-size: 0.86rem; font-weight: 700; background-color: #4A235A; color: #ffffff; border-radius: 12px;"><i class="fa-solid fa-child-reaching mr-1 text-amber-300"></i> Registrar Nuevo Infante</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php
$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);
?>
<?php if (is_string($flashSuccess) && $flashSuccess !== ''): ?>
    <p role="status" class="alert alert-success" style="font-weight: 700;"><?= escape($flashSuccess) ?></p>
<?php endif; ?>

<?php if (($success ?? '') !== ''): ?>
    <p role="status" class="alert alert-success" style="font-weight: 700;"><?= escape($success) ?></p>
<?php endif; ?>

<div class="card" style="background: var(--surface); border: 1px solid var(--border); border-top: 5px solid #1E4D2B; border-radius: var(--radius-lg); padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow);">
    <p id="infant-filter-help" style="margin: 0 0 1rem; color: var(--text-muted); font-size: 0.88rem; font-weight: 500;"><i class="fa-solid fa-filter mr-1"></i> El padrón se muestra al ingresar. Los filtros se aplican automáticamente al modificarlos; también puede presionar Buscar.</p>
    <form id="infant-filters" method="get" action="<?= escape(BASE_PATH) ?>/infantes" aria-describedby="infant-filter-help" autocomplete="off">
        <?php if ($isMedicalContext): ?>
            <input type="hidden" name="contexto" value="medica">
        <?php endif; ?>
        <?php if (($filters['orden'] ?? '') !== ''): ?>
            <input type="hidden" name="orden" value="<?= escape((string)$filters['orden']) ?>">
            <input type="hidden" name="dir" value="<?= escape(($filters['dir'] ?? '') !== '' ? (string)$filters['dir'] : 'asc') ?>">
        <?php endif; ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 0.75rem; margin-bottom: 1rem;">
        <label style="font-weight: 700; font-size: 0.82rem; margin: 0;">DNI Infante:
            <input type="text" name="dni" value="<?= escape($filters['dni']) ?>" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="8 dígitos" style="width: 100%; margin-top: 0.2rem; border-radius: 10px;">
        </label>
        <label style="font-weight: 700; font-size: 0.82rem; margin: 0;">Nombre o apellido:
            <input type="text" name="nombre" value="<?= escape($filters['nombre']) ?>" maxlength="80" placeholder="Nombre / apellido" style="width: 100%; margin-top: 0.2rem; border-radius: 10px;"<?= $isMedicalContext ? ' autofocus' : '' ?>>
        </label>
        <label style="font-weight: 700; font-size: 0.82rem; margin: 0;">DNI Tutor:
            <input type="text" name="dni_tutor" value="<?= escape($filters['dni_tutor']) ?>" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="8 dígitos" style="width: 100%; margin-top: 0.2rem; border-radius: 10px;">
        </label>
        <label style="font-weight: 700; font-size: 0.82rem; margin: 0;">Apellido del tutor:
            <input type="text" name="apellido_tutor" value="<?= escape($filters['apellido_tutor'] ?? '') ?>" maxlength="80" placeholder="Apellido del tutor" style="width: 100%; margin-top: 0.2rem; border-radius: 10px;">
        </label>
        <label style="font-weight: 700; font-size: 0.82rem; margin: 0;">Salita / Taller:
            <select name="id_espacio" class="form-control" style="width: 100%; margin-top: 0.2rem; border-radius: 10px;">
                <option value="">Todas</option>
                <option value="sin_sala" <?= ($filters['id_espacio'] === 'sin_sala' || ($filters['sin_sala'] ?? '') === '1') ? 'selected' : '' ?>>Falta asignar sala (Sin sala activa)</option>
                <?php foreach ($spaces as $s): ?>
                    <option value="<?= (int)$s['id_espacio'] ?>" <?= $filters['id_espacio'] === (string)$s['id_espacio'] ? 'selected' : '' ?>>
                        <?= escape($s['nombre_espacio']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label style="font-weight: 700; font-size: 0.82rem; margin: 0;">Turno:
            <select name="turno" class="form-control" style="width: 100%; margin-top: 0.2rem; border-radius: 10px;">
                <option value="">Todos</option>
                <option value="Manana" <?= $filters['turno'] === 'Manana' ? 'selected' : '' ?>>Mañana</option>
                <option value="Tarde" <?= $filters['turno'] === 'Tarde' ? 'selected' : '' ?>>Tarde</option>
            </select>
        </label>
        <label style="font-weight: 700; font-size: 0.82rem; margin: 0;">Estado:
            <select name="estado" class="form-control" style="width: 100%; margin-top: 0.2rem; border-radius: 10px;">
                <option value="">Todos</option>
                <?php foreach (InfantRegistry::STATES as $st): ?>
                    <option value="<?= escape($st) ?>" <?= $filters['estado'] === $st ? 'selected' : '' ?>><?= escape($st) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        </div>
        <div style="display: flex; gap: 0.5rem; align-items: center;">
            <button type="submit" class="btn btn-primary" style="margin: 0; background-color: #1E4D2B; color: #fff; padding: 0.55rem 1.35rem; border-radius: 12px;"><i class="fa-solid fa-search mr-1"></i> Buscar</button>
            <a href="<?= escape(BASE_PATH) ?>/infantes<?= $isMedicalContext ? '?contexto=medica' : '' ?>" class="btn btn-secondary" style="margin: 0; padding: 0.55rem 1.15rem; border-radius: 12px;">Limpiar filtros</a>
        </div>
    </form>
</div>

<?php if ($canManageInfants ?? false): ?>
<!-- Barra contextual de gestión en lote cuando hay 1 o más infantes marcados -->
<div id="infant-batch-bar" style="display: none; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; background: linear-gradient(135deg, rgba(74, 35, 90, 0.1) 0%, rgba(30, 77, 43, 0.08) 100%); border: 1.5px solid #4A235A; padding: 0.8rem 1.2rem; border-radius: var(--radius-lg); margin-bottom: 1rem;">
    <div style="display: flex; align-items: center; gap: 0.55rem;">
        <i class="fa-solid fa-layer-group" style="color: var(--accent); font-size: 1.1rem;"></i>
        <span style="font-weight: 800; color: var(--accent);"><span id="infant-batch-count">0</span> infante(s) seleccionado(s)</span>
    </div>
    <div style="display: flex; gap: 0.55rem; align-items: center; flex-wrap: wrap;">
        <button type="button" id="btn-open-infant-batch" class="btn btn-accent" style="margin: 0; background-color: #4A235A; color: #ffffff; padding: 0.48rem 1.1rem; font-size: 0.85rem;">
            <i class="fa-solid fa-sliders"></i> Gestionar Lote Seleccionado (<span id="infant-batch-count-btn">0</span>)
        </button>
        <button type="button" id="btn-clear-infant-batch" class="btn btn-secondary" style="margin: 0; padding: 0.48rem 0.9rem; font-size: 0.85rem;">
            Deseleccionar
        </button>
    </div>
</div>
<?php endif; ?>

<div class="card" style="background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
        <h3 style="margin: 0; color: var(--primary); font-size: 1.15rem; font-weight: 800;"><i class="fa-solid fa-children mr-1"></i> Nómina de Infantes <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre padrón de infantes"></i><span class="sgiel-tooltip-content">Consultá legajos, observaciones o salud. Dirección puede además editar, matricular o ejecutar acciones en lote marcando filas.</span></span></h3>
        <p style="margin: 0; font-size: 0.88rem; color: var(--text-muted); font-weight: 600;">Total de infantes encontrados: <strong><?= (int)$result['total'] ?></strong></p>
    </div>

    <?php if (empty($result['rows'])): ?>
        <p><em>No se encontraron infantes registrados con los criterios ingresados.</em></p>
    <?php else: ?>
        <?php
        $infActiveSort = ($filters['orden'] ?? '') === 'dni' ? 'dni' : 'nombre';
        $infActiveDir = strtolower((string)($filters['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $infBuildSortUrl = static function (string $col) use ($filters, $infActiveSort, $infActiveDir, $isMedicalContext): string {
            $nextDir = ($infActiveSort === $col && $infActiveDir === 'asc') ? 'desc' : 'asc';
            $q = array_filter($filters, static fn($v): bool => $v !== '');
            unset($q['pagina']);
            if ($isMedicalContext) $q['contexto'] = 'medica';
            $q['orden'] = $col;
            $q['dir'] = $nextDir;
            return BASE_PATH . '/infantes?' . http_build_query($q);
        };
        $infSortIcon = static function (string $col) use ($infActiveSort, $infActiveDir): string {
            if ($infActiveSort !== $col) {
                return '<i class="fa-solid fa-sort" style="opacity:0.65;font-size:0.75rem;" aria-hidden="true"></i>';
            }
            return $infActiveDir === 'asc'
                ? '<i class="fa-solid fa-sort-up" style="color:var(--primary);font-size:0.82rem;" aria-hidden="true"></i>'
                : '<i class="fa-solid fa-sort-down" style="color:var(--primary);font-size:0.82rem;" aria-hidden="true"></i>';
        };
        ?>
        <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <?php if (($canManageInfants ?? false) && !$isMedicalContext): ?>
                    <th style="width: 38px; text-align: center;">
                        <input type="checkbox" id="check-all-infants" title="Seleccionar todos" aria-label="Seleccionar todos">
                    </th>
                    <?php endif; ?>
                    <th aria-sort="<?= $infActiveSort === 'dni' ? ($infActiveDir === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
                        <a href="<?= escape($infBuildSortUrl('dni')) ?>" style="color: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;" title="Ordenar por DNI">DNI <?= $infSortIcon('dni') ?></a>
                    </th>
                    <th aria-sort="<?= $infActiveSort === 'nombre' ? ($infActiveDir === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
                        <a href="<?= escape($infBuildSortUrl('nombre')) ?>" style="color: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;" title="Ordenar por Apellido y nombre">Apellido y nombre <?= $infSortIcon('nombre') ?></a>
                    </th>
                    <th>Edad</th>
                    <th>Salita / Turno</th>
                    <th>Tutor Responsable</th>
                    <th>Teléfono Tutor</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['rows'] as $row):
                    $idInf = (int)$row['id_infante'];
                    $idMat = (int)($row['id_matricula_lote'] ?? $row['id_matricula'] ?? 0);
                    $tutorWa = class_exists('WhatsAppContact') ? WhatsAppContact::url((string)($row['tutor_telefono'] ?? '')) : null;
                    $turnoLabel = $row['turno'] === 'Manana' ? 'Mañana' : (string)($row['turno'] ?? '');
                    $infantQuick = [
                        'id' => $idInf,
                        'dni' => (string)$row['dni'],
                        'nombre_completo' => trim((string)$row['apellido'] . ', ' . (string)$row['nombre']),
                        'edad' => (int)$row['edad'] . ' años',
                        'salita' => $row['nombre_espacio']
                            ? ($row['nombre_espacio'] . ' (' . $turnoLabel . ')')
                            : ($row['estado_expediente'] === 'Activo' ? 'Falta asignar sala' : 'Sin salita asignada'),
                        'estado' => (string)$row['estado_expediente'],
                        'tutor_nombre' => trim((string)$row['tutor_apellido'] . ', ' . (string)$row['tutor_nombre']),
                        'tutor_telefono' => (string)($row['tutor_telefono'] ?? ''),
                        'tutor_wa' => $tutorWa,
                        'preventivo' => $row['preventivo'] ?? [],
                        'legajo_url' => BASE_PATH . '/infantes/legajo?id=' . $idInf,
                        'medica_url' => BASE_PATH . '/infantes/medica/' . $idInf,
                        'prevencion_url' => BASE_PATH . '/salud-preventiva?id=' . $idInf,
                        'is_admin' => ($canManageInfants ?? false),
                    ];
                    if ($canManageInfants ?? false) {
                        $infantQuick['matricula'] = $idMat;
                        $infantQuick['tutor_id'] = (int)($row['id_tutor'] ?? 0);
                        $infantQuick['tutor_email'] = (string)($row['tutor_email'] ?? '');
                        $infantQuick['tutor_parentesco'] = (string)($row['tutor_parentesco'] ?? '');
                        $infantQuick['tutor_domicilio'] = (string)($row['tutor_domicilio'] ?? '');
                        $infantQuick['edit_url'] = BASE_PATH . '/infantes/editar?id=' . $idInf;
                        $infantQuick['matricular_url'] = BASE_PATH . '/infantes/matricular?id_infante=' . $idInf;
                    }
                    $medStyle = $isMedicalContext
                        ? 'margin: 0; padding: 0.3rem 0.65rem; font-size: 0.78rem; font-weight: 800; text-decoration: none; border-radius: 8px; background-color: #117A65 !important; color: #ffffff !important; border: none !important;'
                        : 'margin: 0; padding: 0.3rem 0.6rem; font-size: 0.78rem; font-weight: 700; text-decoration: none; border-radius: 8px;';
                ?>
                    <tr>
                        <?php if (($canManageInfants ?? false) && !$isMedicalContext): ?>
                        <td style="text-align: center;">
                            <input type="checkbox"
                                   class="infant-batch-check"
                                   value="<?= $idInf ?>:<?= $idMat ?>"
                                   data-infant-id="<?= $idInf ?>"
                                   data-matricula-id="<?= $idMat ?>"
                                   data-label="<?= escape($row['apellido'] . ', ' . $row['nombre']) ?>"
                                   <?= $idMat <= 0 ? 'disabled title="Sin matrícula asociada para operar en lote"' : '' ?>
                                   aria-label="Seleccionar <?= escape($row['apellido'] . ', ' . $row['nombre']) ?>">
                        </td>
                        <?php endif; ?>
                        <td><?= escape($row['dni']) ?></td>
                        <td><strong><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></strong></td>
                        <td><?= (int)$row['edad'] ?> años</td>
                        <td>
                            <?php if ($row['nombre_espacio']): ?>
                                <?= escape($row['nombre_espacio']) ?> (<span style="font-weight: 600;"><?= escape($turnoLabel) ?></span>)
                            <?php elseif ($row['estado_expediente'] === 'Activo'): ?>
                                <span class="infant-missing-room-badge">
                                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Falta asignar sala
                                </span>
                                <?php if ($canManageInfants ?? false): ?>
                                    <a href="<?= escape(BASE_PATH) ?>/infantes/matricular?id_infante=<?= $idInf ?>" class="infant-assign-link" title="Asignar o matricular en una sala activa">Asignar</a>
                                <?php endif; ?>
                            <?php else: ?>
                                <em style="color: #94a3b8;">Sin salita asignada</em>
                            <?php endif; ?>
                        </td>
                        <td><?= escape($row['tutor_apellido'] . ', ' . $row['tutor_nombre'] . (($canManageInfants ?? false) ? ' (DNI ' . $row['tutor_dni'] . ')' : '')) ?></td>
                        <td><?= escape($row['tutor_telefono'] ?? '-') ?></td>
                        <td><?= escape($row['estado_expediente']) ?></td>
                        <td style="white-space: nowrap;">
                            <div class="infant-row-actions">
                                <?php if ($isMedicalContext): ?>
                                    <a href="<?= escape(BASE_PATH) ?>/infantes/medica/<?= $idInf ?>" class="btn btn-primary" style="<?= $medStyle ?>"><i class="fa-solid fa-notes-medical mr-1" aria-hidden="true"></i> Abrir Ficha Médica</a>
                                <?php else: ?>
                                    <button type="button" class="btn btn-primary btn-infant-quick" title="Ver ficha rápida del infante" aria-label="Ver ficha rápida del infante" data-quick-infant="<?= escape(json_encode($infantQuick, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"><i class="fa-solid fa-eye mr-1" aria-hidden="true"></i> Ficha</button>
                                    <a href="<?= escape(BASE_PATH) ?>/infantes/custodia?id=<?= $idInf ?>" class="btn btn-secondary" title="Consultar historial de custodia" aria-label="Consultar historial de custodia"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></a>
                                    <?php if ($canManageInfants ?? false): ?>
                                        <a href="<?= escape(BASE_PATH) ?>/infantes/medica/<?= $idInf ?>" class="btn btn-secondary" title="Abrir ficha médica infantil" aria-label="Abrir ficha médica infantil"><i class="fa-solid fa-notes-medical" aria-hidden="true"></i></a>
                                        <a href="<?= escape(BASE_PATH) ?>/infantes/editar?id=<?= $idInf ?>" class="btn btn-secondary" title="Editar expediente del infante" aria-label="Editar expediente del infante"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a>
                                        <button type="button" class="btn btn-secondary btn-infant-state" title="<?= $row['estado_expediente'] === 'Baja Logica' ? 'Reactivar expediente' : 'Dar de baja lógica' ?>" aria-label="<?= $row['estado_expediente'] === 'Baja Logica' ? 'Reactivar expediente' : 'Dar de baja lógica' ?>" data-quick-infant="<?= escape(json_encode($infantQuick, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"><i class="fa-solid <?= $row['estado_expediente'] === 'Baja Logica' ? 'fa-rotate-left' : 'fa-ban' ?>" aria-hidden="true"></i></button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <nav class="sgiel-pagination" aria-label="Paginación">
            <?php $totalPages = max(1, (int)ceil($result['total'] / $result['limit'])); $extraPage = $isMedicalContext ? ['contexto' => 'medica'] : []; ?>
            <span style="font-size: 0.85rem; color: var(--text-muted);">Página <strong><?= (int)$page ?></strong> de <strong><?= $totalPages ?></strong> (<?= (int)$result['total'] ?> registros)</span>
            <div class="sgiel-pagination__links">
            <?php if ($page > 1): ?>
                <a class="btn btn-secondary" style="margin: 0; padding: 0.35rem 0.8rem; font-size: 0.84rem;" href="<?= escape(BASE_PATH . '/infantes?' . http_build_query(array_merge($filters, $extraPage, ['pagina' => $page - 1]))) ?>">&larr; Anterior</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a class="btn btn-secondary" style="margin: 0; padding: 0.35rem 0.8rem; font-size: 0.84rem;" href="<?= escape(BASE_PATH . '/infantes?' . http_build_query(array_merge($filters, $extraPage, ['pagina' => $page + 1]))) ?>">Siguiente &rarr;</a>
            <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
</div>

<?php
$activeSpacesForBatch = [];
if ($canManageInfants ?? false) {
    try {
        if (class_exists('Database')) {
            $activeSpacesForBatch = Database::getConexion()->query("SELECT id_espacio, nombre_espacio, turno, cupo_disponible FROM espacio_formativo WHERE activo = 1 ORDER BY id_espacio")->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable) {}
}
$infantQuickJumpList = array_map(static fn($r) => [
    'id' => (int)$r['id_infante'],
    'dni' => (string)$r['dni'],
    'nombre' => trim((string)$r['apellido'] . ', ' . (string)$r['nombre']),
    'salita' => $r['nombre_espacio'] ? (string)$r['nombre_espacio'] : 'Sin salita',
], $result['rows']);
?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var basePath = <?= json_encode(BASE_PATH, JSON_UNESCAPED_SLASHES) ?>;
    var quickList = <?= json_encode($infantQuickJumpList, JSON_UNESCAPED_UNICODE) ?>;

    var esc = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    };

    var filterForm = document.getElementById('infant-filters');
    if (filterForm) {
        filterForm.querySelectorAll('select').forEach(function(sel) {
            sel.addEventListener('change', function() { filterForm.submit(); });
        });
    }

    <?php if ($canManageInfants ?? false): ?>
    var activeSpaces = <?= json_encode($activeSpacesForBatch, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    function openInfantState(d) {
        if (!window.SGIELModal) return;
        var reactivate = d.estado === 'Baja Logica';
        var options = activeSpaces.map(function(s) { return '<option value="' + esc(s.id_espacio) + '" data-turno="' + esc(s.turno) + '">' + esc(s.nombre_espacio) + ' (' + esc(s.turno) + ')</option>'; }).join('');
        var body = '<p><strong>' + esc(d.nombre_completo) + '</strong> · DNI ' + esc(d.dni) + ' · ' + esc(d.salita) + '</p>' +
            '<p>La baja es lógica (no destructiva), conforme a la Ley N° 26.529; conserva el historial clínico y libera el cupo de la salita actual.</p>' +
            '<form id="infant-state-form" method="post" action="' + esc(basePath) + '/infantes/baja">' +
            '<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="individual" value="1"><input type="hidden" name="confirmar" value="1">' +
            '<input type="hidden" name="id_infante" value="' + esc(d.id) + '"><input type="hidden" name="id_matricula" value="' + esc(d.matricula) + '"><input type="hidden" name="accion" value="' + (reactivate ? 'reactivar' : 'baja') + '">' +
            (reactivate ? '<label>Salita destino <select name="id_espacio" id="infant-state-space" required>' + options + '</select></label><label>Turno <select name="turno" required><option value="Manana">Mañana</option><option value="Tarde">Tarde</option></select></label><label>Ciclo <input name="ciclo" type="number" min="1901" max="2155" required value="' + new Date().getFullYear() + '"></label>' : '') +
            '<label>Motivo institucional <input name="motivo" maxlength="255" required placeholder="Egreso / Cambio de domicilio / Solicitud del tutor"></label></form>';
        window.SGIELModal.open({title:'Gestionar Estado / Baja Lógica del Expediente', bodyHtml:body, footerHtml:'<button type="submit" form="infant-state-form" class="btn btn-primary">Confirmar</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close>Cancelar</button>'});
    }
    document.querySelectorAll('.btn-infant-state').forEach(function(btn) { btn.addEventListener('click', function() { try { openInfantState(JSON.parse(btn.getAttribute('data-quick-infant'))); } catch (e) {} }); });
    // 1. Selección múltiple en lote + Modal SGIELModal
    var checkAll = document.getElementById('check-all-infants');
    var batchChecks = document.querySelectorAll('.infant-batch-check:not(:disabled)');
    var batchBar = document.getElementById('infant-batch-bar');
    var countSpan = document.getElementById('infant-batch-count');
    var countBtnSpan = document.getElementById('infant-batch-count-btn');
    var openBatchBtn = document.getElementById('btn-open-infant-batch');
    var clearBatchBtn = document.getElementById('btn-clear-infant-batch');

    function updateInfantBatchBar() {
        var checked = document.querySelectorAll('.infant-batch-check:checked');
        var n = checked.length;
        if (countSpan) countSpan.textContent = n;
        if (countBtnSpan) countBtnSpan.textContent = n;
        if (batchBar) batchBar.style.display = n > 0 ? 'flex' : 'none';
        if (checkAll && batchChecks.length) {
            checkAll.checked = (n > 0 && n === batchChecks.length);
            checkAll.indeterminate = (n > 0 && n < batchChecks.length);
        }
    }

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            batchChecks.forEach(function(chk) { chk.checked = checkAll.checked; });
            updateInfantBatchBar();
        });
    }
    batchChecks.forEach(function(chk) { chk.addEventListener('change', updateInfantBatchBar); });
    if (clearBatchBtn) {
        clearBatchBtn.addEventListener('click', function() {
            batchChecks.forEach(function(chk) { chk.checked = false; });
            if (checkAll) { checkAll.checked = false; checkAll.indeterminate = false; }
            updateInfantBatchBar();
        });
    }

    if (openBatchBtn) {
        openBatchBtn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var selected = [];
            document.querySelectorAll('.infant-batch-check:checked').forEach(function(chk) {
                selected.push({ val: chk.value, label: chk.getAttribute('data-label') || chk.value });
            });
            if (!selected.length) return;

            var hiddenInputs = selected.map(function(item) {
                return '<input type="hidden" name="miembros[]" value="' + esc(item.val) + '">';
            }).join('');
            var spaceOptions = activeSpaces.map(function(sp) {
                var t = sp.turno === 'Manana' ? 'Mañana' : sp.turno;
                return '<option value="' + esc(sp.id_espacio) + '" data-turno="' + esc(sp.turno) + '">' + esc(sp.nombre_espacio) + ' / ' + esc(t) + ' (disp: ' + esc(sp.cupo_disponible) + ')</option>';
            }).join('');

            var bodyHtml =
                '<form id="infant-modal-batch-form" method="post" action="' + esc(basePath) + '/infantes/lote">' +
                    hiddenInputs +
                    '<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">' +
                    '<div id="infant-batch-error" role="alert" style="display:none;margin-bottom:0.85rem;"></div>' +
                    '<div style="background:var(--surface-alt);border:1px solid var(--border);border-radius:10px;padding:0.75rem 0.95rem;margin-bottom:1rem;font-size:0.85rem;">' +
                        '<strong>Infantes seleccionados (' + selected.length + '):</strong> ' + selected.map(function(s) { return esc(s.label); }).join(', ') +
                    '</div>' +
                    '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:0.85rem;">' +
                        '<label style="margin:0;font-weight:700;">Acción en lote' +
                            '<select id="batch-accion" name="accion" class="form-control" required>' +
                                '<option value="trasladar">Trasladar de Salita / Turno</option>' +
                                '<option value="baja">Dar de Baja en Lote</option>' +
                                '<option value="reactivar">Reactivar Matrícula</option>' +
                            '</select>' +
                        '</label>' +
                        '<label id="batch-wrap-espacio" style="margin:0;font-weight:700;">Salita destino' +
                            '<select id="batch-espacio" name="id_espacio" class="form-control"><option value="">Seleccione...</option>' + spaceOptions + '</select>' +
                        '</label>' +
                        '<label id="batch-wrap-turno" style="margin:0;font-weight:700;">Turno destino' +
                            '<select id="batch-turno" name="turno" class="form-control"><option value="Manana">Mañana</option><option value="Tarde">Tarde</option></select>' +
                        '</label>' +
                        '<label id="batch-wrap-ciclo" style="margin:0;font-weight:700;display:none;">Ciclo lectivo (reactivación)' +
                            '<input type="number" name="ciclo" min="1901" max="2155" value="' + (new Date().getFullYear()) + '">' +
                        '</label>' +
                    '</div>' +
                    '<label id="batch-wrap-motivo" style="display:none;margin-top:0.75rem;font-weight:700;">Motivo de baja (obligatorio)' +
                        '<input type="text" name="motivo" maxlength="255" placeholder="Motivo institucional (sin datos clínicos)">' +
                    '</label>' +
                    '<label style="display:flex;align-items:center;gap:0.5rem;margin-top:0.85rem;font-weight:700;color:var(--accent);cursor:pointer;">' +
                        '<input type="checkbox" name="confirmar" value="1" required> Confirmo aplicar la operación al lote seleccionado' +
                    '</label>' +
                '</form>';

            window.SGIELModal.open({
                title: 'Gestión en Lote (' + selected.length + ' infantes)',
                subtitle: 'Traslado de sala/turno, baja o reactivación atómica con auditoría',
                badge: 'Lote',
                size: 'lg',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="submit" form="infant-modal-batch-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-check"></i> Aplicar Lote</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });

            var accionSel = document.getElementById('batch-accion');
            var espSel = document.getElementById('batch-espacio');
            var turSel = document.getElementById('batch-turno');
            var wrapEsp = document.getElementById('batch-wrap-espacio');
            var wrapTur = document.getElementById('batch-wrap-turno');
            var wrapCic = document.getElementById('batch-wrap-ciclo');
            var wrapMot = document.getElementById('batch-wrap-motivo');

            function syncBatchFields() {
                var act = accionSel ? accionSel.value : 'trasladar';
                var isBaja = act === 'baja';
                var isReact = act === 'reactivar';
                if (wrapEsp) wrapEsp.style.display = isBaja ? 'none' : '';
                if (wrapTur) wrapTur.style.display = isBaja ? 'none' : '';
                if (wrapCic) wrapCic.style.display = isReact ? '' : 'none';
                if (wrapMot) wrapMot.style.display = isBaja ? 'block' : 'none';
                if (espSel) espSel.disabled = isBaja;
                if (turSel) turSel.disabled = isBaja;
                var motInput = wrapMot ? wrapMot.querySelector('input, textarea') : null;
                if (motInput) { motInput.disabled = !isBaja; motInput.required = isBaja; }
            }
            if (accionSel) accionSel.addEventListener('change', syncBatchFields);
            if (espSel && turSel) {
                espSel.addEventListener('change', function() {
                    var opt = espSel.options[espSel.selectedIndex];
                    var t = opt ? opt.getAttribute('data-turno') : '';
                    if (t) turSel.value = t;
                });
            }
            syncBatchFields();

            var bForm = document.getElementById('infant-modal-batch-form');
            if (bForm) {
                bForm.addEventListener('submit', function(ev) {
                    var errBox = document.getElementById('infant-batch-error');
                    if (errBox) { errBox.style.display = 'none'; errBox.textContent = ''; }
                    new FormData(document.getElementById('infant-filters')).forEach(function(value, key) {
                        if (['dni', 'nombre', 'dni_tutor', 'apellido_tutor', 'id_espacio', 'turno', 'estado'].indexOf(key) === -1) return;
                        var input = document.createElement('input');
                        input.type = 'hidden'; input.name = 'return_filters[' + key + ']'; input.value = value;
                        bForm.appendChild(input);
                    });
                });
            }
        });
    }
    <?php endif; ?>

    // 2. Buscador rápido de Ficha Médica (contexto=medica)
    var quickMedBtn = document.getElementById('btn-quick-medical-jump');
    if (quickMedBtn) {
        quickMedBtn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var renderRows = function(q) {
                var term = (q || '').trim().toLowerCase();
                var matches = quickList.filter(function(item) {
                    return !term || item.nombre.toLowerCase().indexOf(term) !== -1 || item.dni.indexOf(term) !== -1;
                }).slice(0, 12);
                if (!matches.length) return '<p class="text-muted" style="margin:0.5rem 0;">Sin coincidencias en la página actual.</p>';
                return matches.map(function(item) {
                    return '<a href="' + esc(basePath) + '/infantes/medica/' + esc(item.id) + '" style="display:flex;justify-content:space-between;align-items:center;padding:0.6rem 0.85rem;border:1px solid var(--border);border-radius:10px;text-decoration:none;color:var(--text);background:var(--surface-alt);margin-bottom:0.45rem;">' +
                        '<span><strong>' + esc(item.nombre) + '</strong> <small class="text-muted">(DNI ' + esc(item.dni) + ' · ' + esc(item.salita) + ')</small></span>' +
                        '<span class="badge" style="background:#117A65;color:#fff;">Abrir Ficha →</span>' +
                    '</a>';
                }).join('');
            };

            window.SGIELModal.open({
                title: 'Buscador Rápido de Ficha Médica',
                subtitle: 'Salto directo al expediente clínico del infante (Ley N° 25.326)',
                badge: 'Salud 3FN',
                size: 'md',
                bodyHtml: '<input type="text" id="quick-med-search-input" placeholder="Escribí DNI o apellido del infante..." autocomplete="off"><div id="quick-med-results">' + renderRows('') + '</div>',
                footerHtml: '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
            });
            var inp = document.getElementById('quick-med-search-input');
            var resBox = document.getElementById('quick-med-results');
            if (inp && resBox) {
                inp.focus();
                inp.addEventListener('input', function() { resBox.innerHTML = renderRows(inp.value); });
            }
        });
    }

    // 3. Ficha rápida modal
    document.querySelectorAll('.btn-infant-quick').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var d;
            try { d = JSON.parse(btn.getAttribute('data-quick-infant') || '{}'); } catch (e) { return; }
            var prev = d.preventivo || {};
            var alergias = Array.isArray(prev.alergias_activas) ? prev.alergias_activas : [];
            var alergiaHtml = alergias.length
                ? '<ul style="margin: 0.35rem 0 0; padding-left: 1.15rem; font-size: 0.86rem;">' + alergias.map(function(a) {
                    return '<li><strong>' + esc(a.alergeno) + '</strong> (' + esc(a.severidad) + ') &mdash; Menú sustituto: ' + esc(a.menu_sustituto) + '</li>';
                }).join('') + '</ul>'
                : '<span style="color: var(--text-muted); font-size: 0.86rem;">Sin alergias alimentarias activas registradas.</span>';
            var waBtn = d.tutor_wa
                ? '<a href="' + esc(d.tutor_wa) + '" target="_blank" rel="noopener noreferrer" class="btn" style="margin:0;background: #25D366; color: #ffffff; padding: 0.3rem 0.7rem; border-radius: 8px; font-size: 0.8rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;"><i class="fa-brands fa-whatsapp"></i> ' + esc(d.tutor_telefono) + '</a>'
                : (d.tutor_telefono ? esc(d.tutor_telefono) : '<span style="color: var(--text-muted);">No registrado</span>');
            var bodyHtml =
                '<div class="audit-modal-summary">' +
                    '<div><div class="audit-modal-kv__label">DNI Infante</div><div class="audit-modal-kv__value" style="font-family: monospace;">' + esc(d.dni) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Edad Calculada</div><div class="audit-modal-kv__value">' + esc(d.edad) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Salita / Turno</div><div class="audit-modal-kv__value">' + esc(d.salita) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Estado Expediente</div><div class="audit-modal-kv__value"><span class="badge">' + esc(d.estado) + '</span></div></div>' +
                '</div>' +
                '<div class="audit-modal-section-title"><i class="fa-solid fa-user-check mr-1"></i> Tutor Responsable</div>' +
                '<div class="audit-modal-summary" style="margin-bottom: 1rem;">' +
                    '<div><div class="audit-modal-kv__label">Nombre y Apellido</div><div class="audit-modal-kv__value">' + esc(d.tutor_nombre) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Parentesco</div><div class="audit-modal-kv__value">' + (d.tutor_parentesco ? esc(d.tutor_parentesco) : 'No especificado') + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Domicilio / Barrio</div><div class="audit-modal-kv__value">' + (d.tutor_domicilio ? esc(d.tutor_domicilio) : 'No registrado') + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">WhatsApp</div><div class="audit-modal-kv__value">' + waBtn + '</div></div>' +
                    (d.is_admin ? '<div><div class="audit-modal-kv__label">Correo Electrónico</div><div class="audit-modal-kv__value">' + (d.tutor_email ? esc(d.tutor_email) : '<span style="color: var(--text-muted);">No registrado</span>') + '</div></div>' : '') +
                '</div>' +
                '<div class="audit-modal-section-title"><i class="fa-solid fa-heart-pulse mr-1"></i> Resumen Preventivo Seguro (Ley N° 25.326)</div>' +
                '<div style="padding: 0.75rem 0.9rem; border-radius: 10px; background: var(--surface-alt); border: 1px solid var(--border); display: flex; flex-direction: column; gap: 0.5rem;">' +
                    '<div><strong>Vacunación:</strong> ' + esc(prev.vacunas_estado || 'Sin registros') + '</div>' +
                    '<div><strong>Apto Físico:</strong> ' + esc(prev.apto_estado || 'Sin registrar') + '</div>' +
                    '<div><strong>Cardiograma (ECG):</strong> ' + esc(prev.cardio_estado || 'Sin registrar') + '</div>' +
                    '<div><strong>Alergias alimentarias activas:</strong> ' + alergiaHtml + '</div>' +
                '</div>' +
                '<div class="audit-compliance-seal" style="margin-top:0.75rem;"><i class="fa-solid fa-shield-halved mr-1"></i> Diagnósticos e historial clínico confidencial resguardados conforme Ley N° 25.326.</div>';
            var adminLinks = d.is_admin
                ? '<a href="' + esc(d.edit_url) + '" class="btn btn-secondary" style="margin:0;text-decoration:none;"><i class="fa-solid fa-pen-to-square"></i> Editar</a>' +
                  '<a href="' + esc(d.matricular_url) + '" class="btn btn-secondary" style="margin:0;text-decoration:none;"><i class="fa-solid fa-graduation-cap"></i> Matricular</a>' +
                  (d.tutor_id ? '<button type="button" id="infant-quick-email" class="btn btn-primary" style="margin:0;background:#1E4D2B;color:#fff;"><i class="fa-solid fa-envelope"></i> Enviar correo</button>' : '') +
                  '<button type="button" id="infant-quick-state" class="btn btn-secondary">' + (d.estado === 'Baja Logica' ? 'Reactivar' : 'Baja Lógica') + '</button>'
                : '';
            var secondaryHealthLink = d.is_admin
                ? '<a href="' + esc(d.medica_url) + '" class="btn btn-secondary" style="margin:0;text-decoration: none;"><i class="fa-solid fa-notes-medical mr-1"></i> Ficha Médica</a>'
                : '<a href="' + esc(d.prevencion_url) + '" class="btn btn-secondary" style="margin:0;text-decoration: none;"><i class="fa-solid fa-heart-pulse mr-1"></i> Salud Preventiva</a>';
            var footerHtml =
                '<a href="' + esc(d.legajo_url) + '" class="btn btn-primary" style="margin:0;background-color: #4A235A; color: #fff; text-decoration: none;"><i class="fa-solid fa-folder-open mr-1"></i> Abrir Legajo</a>' +
                secondaryHealthLink +
                adminLinks +
                '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>';
            window.SGIELModal.open({
                title: d.nombre_completo,
                subtitle: 'Ficha preventiva · Padrón de Infantes',
                badge: d.estado,
                size: 'lg',
                bodyHtml: bodyHtml,
                footerHtml: footerHtml
            });
            <?php if ($canManageInfants ?? false): ?>
            var stateButton = document.getElementById('infant-quick-state');
            if (stateButton) stateButton.addEventListener('click', function() { openInfantState(d); });
            var emailButton = document.getElementById('infant-quick-email');
            if (emailButton) emailButton.addEventListener('click', function() {
                if (!window.SgielUI || !window.SgielUI.openTutorEmailModal) return;
                window.SgielUI.openTutorEmailModal({
                    formId: 'infant-modal-tutor-email-form',
                    actionUrl: basePath + '/tutores/notificar-correo',
                    csrf: <?= json_encode(csrfToken(), JSON_UNESCAPED_SLASHES) ?>,
                    idTutor: d.tutor_id,
                    idInfante: d.id,
                    returnTo: '/infantes',
                    tutorName: d.tutor_nombre,
                    tutorEmail: d.tutor_email || '',
                    defaultSubject: 'Comunicación institucional — ' + d.nombre_completo,
                    badge: 'Correo SMTP',
                    rows: 5
                });
            });
            <?php endif; ?>
        });
    });
});
</script>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
