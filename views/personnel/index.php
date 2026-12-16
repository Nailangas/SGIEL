<?php
require_once __DIR__ . '/availability_pills.php';
require_once dirname(__DIR__, 2) . '/models/PersonnelWebCredentials.php';
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $isInactiveView = (($filters['estado'] ?? '') === '0');
    $pageHeading = $detail
        ? 'Ficha del Colaborador'
        : ($isInactiveView ? 'Personal Inactivo / Reactivar' : 'Nómina de Personal Voluntario');
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Personal voluntario — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
<h1>Personal voluntario</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>

<?php $pdoMeta = null;
$editHelper = null;
$deactHelper = null;
$reactHelper = null;
$webHelper = null;
$inactiveCount = 0;
try {
    if (class_exists('Database')) {
        $pdoMeta = Database::getConexion();
        if (class_exists('PersonnelEditing')) $editHelper = new PersonnelEditing($pdoMeta);
        if (class_exists('PersonnelDeactivation')) $deactHelper = new PersonnelDeactivation($pdoMeta);
        if (class_exists('PersonnelReactivation')) {
            $reactHelper = new PersonnelReactivation($pdoMeta);
            $inactiveCount = $reactHelper->countInactive();
        }
        if (class_exists('PersonnelWebAccountReset')) $webHelper = new PersonnelWebAccountReset($pdoMeta);
    }
} catch (Throwable) {}
?>
<?php if (!$detail): ?>
<?php
$dayOptions = [
    'Lunes' => 'Lunes',
    'Martes' => 'Martes',
    'Miercoles' => 'Miércoles',
    'Jueves' => 'Jueves',
    'Viernes' => 'Viernes',
    'sin_carga' => 'Sin carga horaria',
];
$selectedDia = (string)($filters['dia'] ?? '');
?>
<div class="card" style="margin-bottom: 1.5rem; background: var(--surface); padding: 1.25rem 1.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
<h3 style="margin: 0 0 1rem; color: var(--primary); font-size: 1.15rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-filter"></i> Filtros de Búsqueda</h3>
<form method="get" action="<?= escape(BASE_PATH) ?>/personal" autocomplete="off">
<?php if (($filters['estado'] ?? '1') === '0'): ?>
<input type="hidden" name="estado" value="0">
<?php endif; ?>
<?php if (($filters['orden'] ?? '') !== ''): ?>
<input type="hidden" name="orden" value="<?= escape($filters['orden']) ?>">
<input type="hidden" name="dir" value="<?= escape(($filters['dir'] ?? '') !== '' ? $filters['dir'] : 'asc') ?>">
<?php endif; ?>
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 0.9rem; margin-bottom: 1rem;">
<?php foreach(['dni'=>'DNI exacto','nombre'=>'Nombre o apellido'] as $key=>$label): ?>
<label style="font-size: 0.88rem; font-weight: 700; color: var(--text); margin: 0;"><?= $label ?><input type="text" name="<?= $key ?>" value="<?= escape($filters[$key] ?? '') ?>" <?= $key === 'dni' ? 'inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos."' : 'maxlength="100"' ?> autocomplete="off" placeholder="<?= $key === 'dni' ? '8 dígitos' : 'Nombre o apellido' ?>"></label>
<?php endforeach; ?>
<?php foreach(['rol'=>array_combine(PersonalVoluntario::ROLES,PersonalVoluntario::ROLES),'turno'=>['Manana'=>'Mañana','Tarde'=>'Tarde']] as $key=>$options): ?>
<label style="font-size: 0.88rem; font-weight: 700; color: var(--text); margin: 0;"><?= escape(ucfirst($key)) ?><select name="<?= $key ?>" class="form-control"><option value="">Todos</option><?php foreach($options as $value=>$label): ?><option value="<?= escape((string)$value) ?>" <?= ($filters[$key] ?? '')===(string)$value?'selected':'' ?>><?= escape($label) ?></option><?php endforeach; ?></select></label>
<?php endforeach; ?>
<label style="font-size: 0.88rem; font-weight: 700; color: var(--text); margin: 0;">Día disponible
    <select name="dia" class="form-control">
        <option value="">Todos</option>
        <?php foreach ($dayOptions as $val => $lbl): ?>
            <option value="<?= escape($val) ?>" <?= $selectedDia === $val ? 'selected' : '' ?>><?= escape($lbl) ?></option>
        <?php endforeach; ?>
    </select>
</label>
<label style="font-size: 0.88rem; font-weight: 700; color: var(--text); margin: 0;">Estado
    <select name="estado" class="form-control">
        <option value="1" <?= ($filters['estado'] ?? '1') === '1' ? 'selected' : '' ?>>Activo</option>
        <option value="0" <?= ($filters['estado'] ?? '1') === '0' ? 'selected' : '' ?>>Inactivo</option>
    </select>
</label>
</div>
<?php
$isInactiveList = (($filters['estado'] ?? '1') === '0');
$hasPersFilters = ($filters['dni'] ?? '') !== ''
    || ($filters['nombre'] ?? '') !== ''
    || ($filters['rol'] ?? '') !== ''
    || ($filters['dia'] ?? '') !== ''
    || ($filters['turno'] ?? '') !== ''
    || $isInactiveList;
$persPdfScope = $hasPersFilters
    ? 'Exportando nómina según los filtros activos.'
    : 'Sin filtros activos: exportando toda la nómina activa de personal.';
?>
<div style="display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
<button type="submit" class="btn btn-primary" style="margin: 0; background-color: var(--primary);"><i class="fa-solid fa-magnifying-glass mr-1"></i> Buscar</button>
<a href="<?= escape(BASE_PATH) ?>/personal<?= $isInactiveList ? '?estado=0' : '' ?>" class="btn btn-secondary" style="margin: 0;">Limpiar filtros</a>
<?php if (!$isInactiveList): ?>
<a href="<?= escape(BASE_PATH) ?>/personal?estado=0" class="btn btn-secondary" style="margin: 0;"><i class="fa-solid fa-user-clock mr-1"></i> Ver personal inactivo<?= $inactiveCount > 0 ? ' (' . $inactiveCount . ')' : '' ?></a>
<a href="<?= escape(BASE_PATH) ?>/personal/alta" class="btn btn-accent" style="margin: 0; margin-left: auto; background-color: var(--accent); color: #ffffff;"><i class="fa-solid fa-user-plus mr-1"></i> Registrar personal</a>
<a href="<?= escape(BASE_PATH . '/personal/plantilla-pdf') ?>" data-pdf-modal data-pdf-title="Ficha de Inscripción de Personal Voluntario" data-pdf-scope="Plantilla oficial en blanco lista para imprimir y completar." class="btn btn-secondary" style="margin: 0;"><i class="fa-solid fa-file-lines mr-1"></i> Plantilla Inscripción PDF</a>
<a href="<?= escape(BASE_PATH . '/personal/exportar-pdf?' . http_build_query($filters)) ?>" data-pdf-modal data-pdf-title="Nómina Oficial de Personal Voluntario" data-pdf-scope="<?= escape($persPdfScope) ?>" class="btn btn-pdf" style="margin: 0;"><i class="fa-solid fa-file-pdf"></i> Exportar PDF</a>
<?php else: ?>
<a href="<?= escape(BASE_PATH) ?>/personal?estado=1" class="btn btn-secondary" style="margin: 0;"><i class="fa-solid fa-users mr-1"></i> Ver personal activo</a>
<a href="<?= escape(BASE_PATH . '/personal/exportar-pdf?' . http_build_query($filters)) ?>" data-pdf-modal data-pdf-title="Nómina de Personal Inactivo" data-pdf-scope="<?= escape($persPdfScope) ?>" class="btn btn-pdf" style="margin: 0; margin-left: auto;"><i class="fa-solid fa-file-pdf"></i> Exportar PDF</a>
<?php endif; ?>
</div>
<p style="margin-top: 0.75rem; margin-bottom: 0; font-size: 0.82rem; color: var(--text-muted); font-weight: 500;"><i class="fa-solid fa-circle-info mr-1"></i> El reporte oficial PDF y la ficha de inscripción se emiten en formato A4 con membrete institucional de la Fundación.</p>
</form>
</div>
<?php endif; ?>

<?php if($detail && isset($_SESSION['personnel_deactivated']) && (int)($_GET['id']??0)===(int)$_SESSION['personnel_deactivated']): unset($_SESSION['personnel_deactivated']); ?>
<p role="status" class="alert alert-success"><i class="fa-solid fa-circle-check mr-1"></i> El colaborador ha sido dado de baja correctamente conservando su historial</p>
<?php endif; ?>
<?php if($detail && isset($_SESSION['personnel_reactivated']) && (int)($_GET['id']??0)===(int)$_SESSION['personnel_reactivated']): unset($_SESSION['personnel_reactivated']); ?>
<p role="status" class="alert alert-success"><i class="fa-solid fa-circle-check mr-1"></i> El colaborador ha sido reactivado correctamente conservando su historial</p>
<?php endif; ?>
<?php if(!$detail && isset($_SESSION['personnel_batch_reactivated'])): $batchReactCount = (int)$_SESSION['personnel_batch_reactivated']; unset($_SESSION['personnel_batch_reactivated']); ?>
<p role="status" class="alert alert-success"><i class="fa-solid fa-circle-check mr-1"></i> <?= $batchReactCount === 1 ? 'Se reactivó 1 colaborador correctamente.' : 'Se reactivaron ' . $batchReactCount . ' colaboradores correctamente.' ?></p>
<?php endif; ?>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin: 1rem 0 0.5rem;">
    <p style="font-weight: 800; color: var(--primary); margin: 0;"><i class="fa-solid fa-users mr-1"></i> Total: <?= $result['total'] ?> <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre padrón de personal"></i><span class="sgiel-tooltip-content">Padrón de voluntarios y colaboradores. Podés filtrar por día/turno, abrir la ficha rápida, exportar a PDF o seleccionar varios para reactivar o copiar DNIs.</span></span></p>
    <?php if (!$detail): ?>
    <nav class="personnel-day-filters" aria-label="Filtrar por día">
    <?php foreach ([''=>'Todos'] + array_slice($dayOptions, 0, 5, true) as $value => $label):
        $dayQuery = $_GET; unset($dayQuery['dia'], $dayQuery['pagina'], $dayQuery['page']);
        if ($value !== '') $dayQuery['dia'] = $value;
        $dayUrl = BASE_PATH . '/personal' . ($dayQuery ? '?' . http_build_query($dayQuery) : ''); ?>
        <a class="personnel-day-filter<?= $selectedDia === $value ? ' is-active' : '' ?>" href="<?= escape($dayUrl) ?>"<?= $selectedDia === $value ? ' aria-current="page"' : '' ?>><?= escape($label) ?></a>
    <?php endforeach; ?>
    </nav>
    <div style="display: flex; align-items: center; gap: 0.6rem; font-size: 0.85rem; color: var(--text-muted); flex-wrap: wrap;">
        <label for="personnel-page-size" style="margin: 0; font-size: 0.84rem; font-weight: 700; color: var(--text); display: inline-flex; align-items: center; gap: 0.35rem;">
            <i class="fa-solid fa-list-ol text-purple-600"></i> Filas por página:
            <select id="personnel-page-size" name="per_page" onchange="var f = document.querySelector('form[action$=\'/personal\']'); if(f){ var i = f.querySelector('input[name=per_page]') || document.createElement('input'); i.type='hidden'; i.name='per_page'; i.value=this.value; f.appendChild(i); f.submit(); } else { window.location.href = '<?= escape(BASE_PATH) ?>/personal?per_page=' + this.value; }" style="width: auto; padding: 0.25rem 0.5rem; margin: 0; font-size: 0.82rem; border-radius: 6px; border: 1.5px solid var(--border); background-color: var(--surface); color: var(--text);">
                <?php if ($result['limit'] > 0 && !in_array($result['limit'], [10, 20, 25, 50, 100], true)): ?>
                <option value="<?= (int)$result['limit'] ?>" selected><?= (int)$result['limit'] ?></option>
                <?php endif; ?>
                <?php foreach ([10, 20, 25, 50, 100] as $size): ?>
                <option value="<?= $size ?>" <?= $result['limit'] === $size ? 'selected' : '' ?>><?= $size ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <span style="font-size: 0.8rem;">(Predeterminado en <a href="<?= escape(BASE_PATH) ?>/configuracion" style="color: var(--primary); font-weight: 600; text-decoration: underline;">Configuración</a>)</span>
    </div>
    <?php endif; ?>
</div>

<?php if (!$detail): ?>
<div id="personnel-batch-bar" style="display: none; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; background: linear-gradient(135deg, rgba(74, 35, 90, 0.08) 0%, rgba(30, 77, 43, 0.08) 100%); border: 1.5px solid var(--accent); padding: 0.75rem 1.15rem; border-radius: var(--radius); margin-bottom: 1rem;">
    <div style="display: flex; align-items: center; gap: 0.5rem;">
        <i class="fa-solid fa-square-check text-purple-700" style="font-size: 1.1rem;"></i>
        <span style="font-weight: 700; color: var(--accent); font-size: 0.92rem;"><span id="selected-personnel-count">0</span> colaboradores seleccionados</span>
    </div>
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
        <?php if (($filters['estado'] ?? '1') === '0'): ?>
        <button type="button" id="btn-reactivate-selected" class="btn btn-primary" style="margin: 0; font-size: 0.8rem; padding: 0.35rem 0.75rem; background-color: #1E4D2B; color: #ffffff;"><i class="fa-solid fa-user-check mr-1"></i> Reactivar seleccionados</button>
        <?php endif; ?>
        <button type="button" id="btn-copy-selected-dnis" class="btn btn-secondary" style="margin: 0; font-size: 0.8rem; padding: 0.35rem 0.7rem;"><i class="fa-regular fa-copy mr-1"></i> Copiar DNIs</button>
        <a href="<?= escape(BASE_PATH . '/personal/exportar-pdf?' . http_build_query($filters)) ?>" data-pdf-modal data-pdf-title="Nómina Oficial de Personal Voluntario" data-pdf-scope="<?= escape($persPdfScope) ?>" class="btn btn-secondary" style="margin: 0; font-size: 0.8rem; padding: 0.35rem 0.7rem;"><i class="fa-solid fa-file-pdf mr-1 text-red-600"></i> Exportar PDF</a>
        <button type="button" id="btn-clear-selection" class="btn btn-secondary" style="margin: 0; font-size: 0.8rem; padding: 0.35rem 0.7rem; color: var(--danger);"><i class="fa-solid fa-xmark mr-1"></i> Deseleccionar</button>
    </div>
</div>
<?php endif; ?>

<?php if ($detail && isset($result['rows'][0])):
    $dRow = $result['rows'][0];
    $dId = (int)$dRow['id_voluntario'];
    $dActive = (int)$dRow['activo'] === 1;
    $dWebEligible = PersonnelWebCredentials::eligible($dRow['funcion_operativa']);
    $dWaUrl = class_exists('WhatsAppContact') ? WhatsAppContact::url((string)($dRow['telefono_whatsapp'] ?? '')) : null;
    $dWebUsername = $dRow['web_username'] ?? null;
    $dWebEmail = $dRow['web_email'] ?? null;
    $dWebActivo = isset($dRow['web_activo']) && $dRow['web_activo'] !== null ? (int)$dRow['web_activo'] : null;
    $dWebDebeCambiar = isset($dRow['web_debe_cambiar']) && $dRow['web_debe_cambiar'] !== null ? (int)$dRow['web_debe_cambiar'] : 0;
    if (!$dWebEligible) {
        $dWebStatusHtml = '<span class="text-muted">No requiere cuenta web</span>';
    } elseif (!$dWebUsername) {
        $suggested = PersonnelWebCredentials::defaultUsername((string)$dRow['nombre'], (string)$dRow['apellido']);
        $dWebStatusHtml = '<span class="badge badge-warning">FALTAN DATOS · Sin cuenta web</span> <small class="text-muted">(usuario sugerido: @' . escape($suggested) . ')</small>';
    } elseif ($dWebActivo === 0) {
        $dWebStatusHtml = '<strong>@' . escape((string)$dWebUsername) . '</strong> <span class="badge badge-danger">Cuenta inactiva</span>';
    } elseif (trim((string)$dWebEmail) === '' || !filter_var(trim((string)$dWebEmail), FILTER_VALIDATE_EMAIL)) {
        $dWebStatusHtml = '<strong>@' . escape((string)$dWebUsername) . '</strong> <span class="badge badge-warning">FALTAN DATOS · Correo inválido o faltante</span>';
    } elseif ($dWebDebeCambiar === 1) {
        $dWebStatusHtml = '<strong>@' . escape((string)$dWebUsername) . '</strong> <span class="badge badge-warning">Pendiente de cambio de clave</span>';
    } else {
        $dWebStatusHtml = '<strong>@' . escape((string)$dWebUsername) . '</strong> <span class="badge badge-success">Cuenta activa</span>';
    }
    $dDobRaw = trim((string)($dRow['fecha_nacimiento'] ?? ''));
    $dIngRaw = trim((string)($dRow['fecha_ingreso'] ?? ''));
    $dDobAr = ($dDobRaw !== '' && function_exists('format_date_ar')) ? format_date_ar($dDobRaw) : ($dDobRaw !== '' ? $dDobRaw : 'No registrada');
    $dIngAr = ($dIngRaw !== '' && function_exists('format_date_ar')) ? format_date_ar($dIngRaw) : ($dIngRaw !== '' ? $dIngRaw : 'No registrada');
    $dValorHora = isset($dRow['valor_hora']) && $dRow['valor_hora'] !== null ? '$ ' . number_format((float)$dRow['valor_hora'], 2, ',', '.') : 'No definido';
?>
<div style="margin-bottom: 1rem;">
    <a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary" style="margin: 0;"><i class="fa-solid fa-arrow-left mr-1"></i> Volver al padrón de personal</a>
</div>
<div class="card" data-personnel-row style="max-width: 900px; margin: 0 auto 1.5rem; background: var(--surface); border: 1.5px solid var(--border); border-top: 5px solid var(--primary); border-radius: var(--radius-lg); padding: 1.5rem 1.75rem; box-shadow: var(--shadow);">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.75rem; padding-bottom: 1rem; margin-bottom: 1.15rem; border-bottom: 1px solid var(--border-light);">
        <div>
            <h2 style="margin: 0; font-size: 1.35rem; font-weight: 800; color: var(--primary);"><?= escape(trim((string)$dRow['apellido'] . ', ' . (string)$dRow['nombre'])) ?></h2>
            <p style="margin: 0.25rem 0 0; font-size: 0.88rem; color: var(--text-muted); font-weight: 600;">Ficha del Colaborador · <?= escape((string)$dRow['funcion_operativa']) ?></p>
        </div>
        <span class="badge <?= $dActive ? 'badge-success' : 'badge-danger' ?>" style="font-size: 0.82rem; padding: 0.3rem 0.75rem;"><?= $dActive ? 'Activo' : 'Inactivo' ?></span>
    </div>

    <div class="audit-modal-summary">
        <div class="audit-modal-kv"><span class="audit-modal-kv__label">DNI</span><span class="audit-modal-kv__value audit-modal-kv__value--mono"><?= escape((string)$dRow['dni']) ?></span></div>
        <div class="audit-modal-kv"><span class="audit-modal-kv__label">Función Operativa</span><span class="audit-modal-kv__value"><?= escape((string)$dRow['funcion_operativa']) ?></span></div>
        <div class="audit-modal-kv"><span class="audit-modal-kv__label">Valor Hora</span><span class="audit-modal-kv__value"><?= escape($dValorHora) ?></span></div>
        <div class="audit-modal-kv"><span class="audit-modal-kv__label">Correo electrónico</span><span class="audit-modal-kv__value"><?= $dWebEmail ? escape((string)$dWebEmail) : '<em class="text-muted">No registrado</em>' ?></span></div>
        <div class="audit-modal-kv"><span class="audit-modal-kv__label">WhatsApp</span><span class="audit-modal-kv__value"><?php if ($dWaUrl): ?><a href="<?= escape($dWaUrl) ?>" target="_blank" rel="noopener noreferrer" style="color: #25D366; text-decoration: none;"><i class="fa-brands fa-whatsapp mr-1"></i><?= escape((string)$dRow['telefono_whatsapp']) ?></a><?php else: ?><?= escape((string)($dRow['telefono_whatsapp'] ?? '—')) ?><?php endif; ?></span></div>
        <div class="audit-modal-kv"><span class="audit-modal-kv__label">Cuenta Web</span><span class="audit-modal-kv__value"><?= $dWebStatusHtml ?></span></div>
        <div class="audit-modal-kv"><span class="audit-modal-kv__label">Fecha de nacimiento</span><span class="audit-modal-kv__value"><?= escape($dDobAr) ?></span></div>
        <div class="audit-modal-kv"><span class="audit-modal-kv__label">Fecha de ingreso</span><span class="audit-modal-kv__value"><?= escape($dIngAr) ?></span></div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
        <div style="padding: 0.8rem 1rem; border-radius: 10px; background: var(--surface-alt); border: 1px solid var(--border);">
            <div class="audit-modal-section-title" style="margin-top: 0;"><i class="fa-regular fa-calendar-check"></i> Disponibilidad Semanal</div>
            <?= personnelAvailabilityPills((string)($dRow['disponibilidad'] ?? '')) ?>
        </div>
        <div style="padding: 0.8rem 1rem; border-radius: 10px; background: var(--surface-alt); border: 1px solid var(--border);">
            <div class="audit-modal-section-title" style="margin-top: 0;"><i class="fa-solid fa-chalkboard-user"></i> Sala / Turno Asignado Hoy</div>
            <div style="font-size: 0.88rem; font-weight: 600; color: var(--text);"><?= trim((string)($dRow['asignaciones'] ?? '')) !== '' ? escape((string)$dRow['asignaciones']) : '<em class="text-muted">Sin asignación activa para hoy</em>' ?></div>
        </div>
    </div>

    <div style="display: flex; gap: 0.55rem; flex-wrap: wrap; padding-top: 1rem; border-top: 1px solid var(--border-light);">
        <a href="<?= escape(BASE_PATH) ?>/personal/ficha-pdf?id=<?= $dId ?>" data-pdf-modal data-pdf-title="Ficha Individual — <?= escape($dRow['apellido'] . ', ' . $dRow['nombre']) ?>" data-pdf-scope="Ficha oficial completada con los datos registrados del colaborador." class="btn btn-pdf" style="margin: 0;"><i class="fa-solid fa-file-pdf mr-1"></i> Ficha PDF</a>
        <?php if ($dActive): ?>
            <a href="<?= escape(BASE_PATH) ?>/personal/editar?id=<?= $dId ?>" class="btn btn-secondary" style="margin: 0;"><i class="fa-solid fa-pen-to-square mr-1"></i> Editar datos</a>
            <a href="<?= escape(BASE_PATH) ?>/personal/pin?id=<?= $dId ?>" class="btn btn-secondary" style="margin: 0;"><i class="fa-solid fa-key mr-1"></i> Regenerar PIN de fichaje</a>
            <?php if ($dWebEligible): ?>
                <a href="<?= escape(BASE_PATH) ?>/personal/restablecer-cuenta?id=<?= $dId ?>" class="btn btn-accent" style="margin: 0; background-color: var(--accent); color: #ffffff;"><i class="fa-solid fa-user-shield mr-1"></i> <?= $dWebUsername ? 'Gestionar / Restablecer cuenta web' : 'Habilitar cuenta web' ?></a>
            <?php endif; ?>
            <a href="<?= escape(BASE_PATH) ?>/personal/baja?id=<?= $dId ?>" class="btn btn-secondary" style="margin: 0; margin-left: auto; color: var(--danger);"><i class="fa-solid fa-user-xmark mr-1"></i> Dar de Baja</a>
        <?php else: ?>
            <a href="<?= escape(BASE_PATH) ?>/personal/reactivar?id=<?= $dId ?>" class="btn btn-primary" style="margin: 0; background-color: #1E4D2B; color: #ffffff;"><i class="fa-solid fa-user-check mr-1"></i> Reactivar colaborador</a>
        <?php endif; ?>
    </div>
</div>
<?php else: ?>
<?php
$activeSort = ($filters['orden'] ?? '') === 'dni' ? 'dni' : 'nombre';
$activeDir = strtolower((string)($filters['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
$buildSortUrl = static function (string $col) use ($filters, $activeSort, $activeDir, $per_page): string {
    $nextDir = ($activeSort === $col && $activeDir === 'asc') ? 'desc' : 'asc';
    $q = array_filter($filters, static fn($v): bool => $v !== '');
    unset($q['pagina']);
    $q['orden'] = $col;
    $q['dir'] = $nextDir;
    if (!empty($per_page)) $q['per_page'] = $per_page;
    return BASE_PATH . '/personal?' . http_build_query($q);
};
$sortIcon = static function (string $col) use ($activeSort, $activeDir): string {
    if ($activeSort !== $col) {
        return '<i class="fa-solid fa-sort" style="opacity:0.65;font-size:0.75rem;" aria-hidden="true"></i>';
    }
    return $activeDir === 'asc'
        ? '<i class="fa-solid fa-sort-up" style="color:#d1fae5;font-size:0.82rem;" aria-hidden="true"></i>'
        : '<i class="fa-solid fa-sort-down" style="color:#d1fae5;font-size:0.82rem;" aria-hidden="true"></i>';
};
?>
<div class="card" style="padding: 0; overflow-x: auto; margin-bottom: 1.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
<table style="width: 100%; border-collapse: collapse; margin: 0;">
<thead>
<tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
<?php if(!$detail): ?>
<th style="width: 40px; padding: 0.75rem 0.5rem; text-align: center; color: #ffffff;"><input type="checkbox" id="check-all-personnel" title="Seleccionar todos" aria-label="Seleccionar todos los colaboradores"></th>
<?php endif; ?>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;" aria-sort="<?= $activeSort === 'dni' ? ($activeDir === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
    <a href="<?= escape($buildSortUrl('dni')) ?>" style="color: #ffffff; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;" title="Ordenar por DNI">DNI <?= $sortIcon('dni') ?></a>
</th>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;" aria-sort="<?= $activeSort === 'nombre' ? ($activeDir === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
    <a href="<?= escape($buildSortUrl('nombre')) ?>" style="color: #ffffff; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;" title="Ordenar por Apellido y nombre">Apellido y nombre <?= $sortIcon('nombre') ?></a>
</th>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;">Función</th>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;">Teléfono</th>
<?php if (empty($isInactiveList)): ?>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;">Sala/turno hoy</th>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;">Disponibilidad semanal</th>
<?php endif; ?>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;">Estado</th>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;">Acciones</th>
</tr>
</thead>
<tbody>
<?php foreach($result['rows'] as $rowIndex => $row): $webEligibility[$rowIndex] = PersonnelWebCredentials::eligible($row['funcion_operativa']); ?><tr data-personnel-row>
<?php if(!$detail): ?>
<td style="width: 40px; padding: 0.65rem 0.5rem; text-align: center;">
    <input type="checkbox" class="personnel-select-check" value="<?= (int)$row['id_voluntario'] ?>" data-dni="<?= escape($row['dni']) ?>" data-name="<?= escape($row['nombre'] . ' ' . $row['apellido']) ?>" data-phone="<?= escape($row['telefono_whatsapp']) ?>" aria-label="Seleccionar <?= escape($row['nombre']) ?>">
</td>
<?php endif; ?>
<?php
$persCols = !empty($isInactiveList) ? ['dni','apellido','funcion_operativa','telefono_whatsapp'] : ['dni','apellido','funcion_operativa','telefono_whatsapp','asignaciones','disponibilidad'];
foreach ($persCols as $key): ?>
    <?php $contactUrl = $key === 'telefono_whatsapp' ? WhatsAppContact::url((string)$row[$key]) : null; ?>
    <td style="padding: 0.65rem 0.85rem; font-size: 0.85rem;">
    <?php if ($contactUrl !== null): ?>
        <a href="<?= escape($contactUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Abrir WhatsApp" style="color: #25D366; font-weight: 700; text-decoration: none; white-space: nowrap;"><i class="fa-brands fa-whatsapp mr-1"></i> <?= escape((string)$row[$key]) ?></a>
    <?php elseif ($key === 'asignaciones' && trim((string)$row[$key]) === ''): ?>
        <span class="badge" style="background: rgba(245, 238, 248, 0.9); color: #4A235A; font-size: 0.75rem; padding: 0.25rem 0.55rem; border-radius: 9999px; border: 1.5px dashed #d8b4fe; font-weight: 800;"><i class="fa-solid fa-clock-rotate-left mr-1 text-amber-500"></i> Sin asignar</span>
    <?php elseif ($key === 'disponibilidad'): ?>
        <?= personnelAvailabilityPills((string)$row[$key]) ?>
    <?php else: ?>
        <?= escape((string)$row[$key] . ($key === 'apellido' ? ', ' . $row['nombre'] : '')) ?>
    <?php endif; ?>
    </td>
<?php endforeach; ?>
<td style="padding: 0.65rem 0.85rem; font-size: 0.85rem;">
    <?php if ((int)$row['activo'] === 1): ?>
        <span class="badge badge-success" style="font-size: 0.78rem; padding: 0.25rem 0.65rem; border-radius: 9999px;"><i class="fa-solid fa-circle-check mr-1"></i> Activo</span>
    <?php else: ?>
        <span class="badge badge-danger" style="font-size: 0.78rem; padding: 0.25rem 0.65rem; border-radius: 9999px;"><i class="fa-solid fa-circle-xmark mr-1"></i> Inactivo</span>
    <?php endif; ?>
</td>
<td style="padding: 0.55rem 0.65rem; white-space: nowrap;">
    <?php
    $idVol = (int)$row['id_voluntario'];
    $waUrl = class_exists('WhatsAppContact') ? WhatsAppContact::url((string)($row['telefono_whatsapp'] ?? '')) : null;
    $editSnap = '';
    $deactSnap = '';
    $reactSnap = '';
    $reactUsername = null;
    $hasWebAccount = false;
    $wRow = null;
    $deactWarnings = [];
    $deactJornadas = false;
    try {
        if ($editHelper) {
            $eRow = $editHelper->find($idVol);
            if ($eRow) $editSnap = PersonnelEditing::fingerprint($eRow);
        }
        if ($deactHelper && (int)$row['activo'] === 1) {
            $dRow = $deactHelper->preview($idVol);
            if ($dRow) {
                $deactSnap = PersonnelDeactivation::snapshot($dRow);
                $deactWarnings = $dRow['assignments'] ?? [];
                $deactJornadas = !empty($dRow['jornadas']);
            }
        }
        if ($reactHelper && (int)$row['activo'] === 0) {
            $rRow = $reactHelper->preview($idVol);
            if ($rRow) {
                $reactSnap = PersonnelReactivation::snapshot($rRow);
                $reactUsername = !empty($rRow['id_usuario']) ? ($rRow['username'] ?? null) : null;
            }
        }
        if ($webHelper) {
            $wRow = $webHelper->find($idVol);
            $hasWebAccount = $wRow && (int)($wRow['activo'] ?? 0) === 1 && !empty($wRow['id_usuario']) && (int)($wRow['usuario_activo'] ?? 0) === 1;
        }
    } catch (Throwable) {}

    $webUsername = $wRow['username'] ?? ($row['web_username'] ?? null);
    $webEmail = $wRow['email'] ?? ($row['web_email'] ?? null);
    $webActivo = isset($wRow['usuario_activo']) ? (int)$wRow['usuario_activo'] : (isset($row['web_activo']) && $row['web_activo'] !== null ? (int)$row['web_activo'] : null);
    $webDebeCambiar = isset($wRow['debe_cambiar_password']) ? (int)$wRow['debe_cambiar_password'] : (isset($row['web_debe_cambiar']) && $row['web_debe_cambiar'] !== null ? (int)$row['web_debe_cambiar'] : 0);
    if (!$webUsername) {
        $webStatusLabel = 'Sin cuenta asignada';
        $webStatusBadge = 'badge-secondary';
    } elseif ($webActivo === 0) {
        $webStatusLabel = 'Cuenta inactiva';
        $webStatusBadge = 'badge-danger';
    } elseif ($webDebeCambiar === 1) {
        $webStatusLabel = 'Pendiente de cambio de clave';
        $webStatusBadge = 'badge-warning';
    } else {
        $webStatusLabel = 'Cuenta activa';
        $webStatusBadge = 'badge-success';
    }

    $dobRaw = trim((string)($row['fecha_nacimiento'] ?? ''));
    $ingRaw = trim((string)($row['fecha_ingreso'] ?? ''));
    $dobAr = ($dobRaw !== '' && function_exists('format_date_ar')) ? format_date_ar($dobRaw) : ($dobRaw !== '' ? $dobRaw : 'No registrada');
    $ingAr = ($ingRaw !== '' && function_exists('format_date_ar')) ? format_date_ar($ingRaw) : ($ingRaw !== '' ? $ingRaw : 'No registrada');

    $quickPayload = [
        'id' => $idVol,
        'dni' => (string)$row['dni'],
        'nombre' => (string)$row['nombre'],
        'apellido' => (string)$row['apellido'],
        'nombre_completo' => trim((string)$row['apellido'] . ', ' . (string)$row['nombre']),
        'rol' => (string)$row['funcion_operativa'],
        'telefono' => (string)($row['telefono_whatsapp'] ?? ''),
        'wa_url' => $waUrl,
        'email' => $webEmail ? (string)$webEmail : null,
        'fecha_nacimiento_raw' => $dobRaw,
        'fecha_ingreso_raw' => $ingRaw,
        'fecha_nacimiento_ar' => $dobAr,
        'fecha_ingreso_ar' => $ingAr,
        'valor_hora' => isset($row['valor_hora']) && $row['valor_hora'] !== null ? number_format((float)$row['valor_hora'], 2, ',', '.') : null,
        'valor_hora_raw' => isset($row['valor_hora']) && $row['valor_hora'] !== null ? number_format((float)$row['valor_hora'], 2, '.', '') : '5000.00',
        'estado' => (int)$row['activo'] === 1 ? 'Activo' : 'Inactivo',
        'activo' => (int)$row['activo'] === 1,
        'disponibilidad' => trim((string)($row['disponibilidad'] ?? '')),
        'availability_html' => personnelAvailabilityPills((string)($row['disponibilidad'] ?? '')),
        'asignaciones' => trim((string)($row['asignaciones'] ?? '')),
        'has_web_account' => $hasWebAccount,
        'web_username' => $webUsername,
        'web_status_label' => $webStatusLabel,
        'web_status_badge' => $webStatusBadge,
        'web_eligible' => $webEligibility[$rowIndex],
        'edit_snapshot' => $editSnap,
        'deact_snapshot' => $deactSnap,
        'react_snapshot' => $reactSnap,
        'react_username' => $reactUsername,
        'deact_assignments' => array_map(static fn($a) => ($a['nombre_espacio'] ?? '') . ' (' . ($a['fecha_asignacion'] ?? '') . ' ' . ($a['turno'] ?? '') . ')', $deactWarnings),
        'deact_jornadas' => $deactJornadas,
    ];
    $payloadAttr = escape(json_encode($quickPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    ?>
    <div class="personnel-actions">
        <a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= $idVol ?>" class="btn btn-primary btn-personnel-ficha" data-personnel-payload="<?= $payloadAttr ?>" style="margin: 0; padding: 0.32rem 0.62rem; font-size: 0.78rem; font-weight: 700; border-radius: 8px; background-color: #1E4D2B; color: #ffffff; text-decoration: none;"><i class="fa-solid fa-eye"></i> Ver ficha</a>
        <?php if ((int)$row['activo'] === 1): ?>
            <a href="<?= escape(BASE_PATH) ?>/personal/editar?id=<?= $idVol ?>" class="btn btn-secondary btn-personnel-edit personnel-action-icon" title="Editar datos" aria-label="Editar datos" data-personnel-payload="<?= $payloadAttr ?>"><i class="fa-solid fa-pen-to-square"></i></a>
            <a href="<?= escape(BASE_PATH) ?>/personal/baja?id=<?= $idVol ?>" class="btn btn-secondary btn-personnel-baja personnel-action-icon" title="Dar de baja" aria-label="Dar de baja" data-personnel-payload="<?= $payloadAttr ?>"><i class="fa-solid fa-user-minus"></i></a>
        <?php else: ?>
            <a href="<?= escape(BASE_PATH) ?>/personal/reactivar?id=<?= $idVol ?>" class="btn btn-primary btn-personnel-reactivate" title="Reactivar colaborador" aria-label="Reactivar colaborador" data-personnel-payload="<?= $payloadAttr ?>" style="margin: 0; padding: 0.32rem 0.62rem; font-size: 0.78rem; font-weight: 700; border-radius: 8px; background-color: #1E4D2B; color: #ffffff; text-decoration: none;"><i class="fa-solid fa-user-check"></i> Reactivar</a>
        <?php endif; ?>
    </div>
</td>
</tr><?php endforeach; ?>
</tbody>
</table>
</div>

<?php if(!$result['rows']): ?>
<div class="card" style="padding: 2rem; text-align: center; color: var(--text-muted); margin-bottom: 1.5rem;">
<p style="margin: 0;">No se encontraron voluntarios con los criterios especificados</p>
</div>
<?php endif; ?>

<?php if(!$detail): ?>
<nav aria-label="Paginación" style="display: flex; gap: 0.5rem; justify-content: center; margin-top: 1.5rem;">
<?php foreach(['Anterior'=>$page-1,'Siguiente'=>$page+1] as $label=>$target): if($target<1||$target>ceil($result['total']/$result['limit']))continue; ?>
<?php $paginationQuery = array_merge($filters, ['pagina'=>$target], (isset($per_page) && $per_page) ? ['per_page'=>$per_page] : []); ?>
<a href="<?= escape(BASE_PATH.'/personal?'.http_build_query($paginationQuery)) ?>" class="btn btn-secondary"><?= $label ?></a>
<?php endforeach; ?>
</nav>
<?php endif; ?>
<?php endif; ?>

<?php $phoneRegion = 'AR'; $phoneHelpId = 'personnel-modal-phone-help'; ob_start(); require __DIR__ . '/phone-country.php'; $phoneCountryHtml = ob_get_clean(); ?>
<?php $__perCfg = json_encode(['basePath' => BASE_PATH, 'roles' => PersonalVoluntario::ROLES, 'csrfVal' => csrfToken(), 'phoneCountryHtml' => $phoneCountryHtml], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
<script id="personnel-ui-script" src="<?= escape(BASE_PATH) ?>/public/personnel-ui.js" defer data-config="<?= escape($__perCfg ?: '{}') ?>"></script>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
