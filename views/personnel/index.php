<?php
require_once __DIR__ . '/availability_pills.php';
require_once dirname(__DIR__, 2) . '/models/PersonnelWebCredentials.php';
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = $detail ? 'Ficha de Personal Voluntario' : 'Nómina y Búsqueda de Personal Voluntario (CU-06)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Personal voluntario — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
<h1>Personal voluntario</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>

<?php if ($detail): ?>
<div style="margin-bottom: 1.25rem;">
    <a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary"><i class="fa-solid fa-arrow-left mr-1"></i> Volver a la nómina de personal</a>
</div>
<?php endif; ?>

<?php
$pdoMeta = null;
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
<div style="display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
<button type="submit" class="btn btn-primary" style="margin: 0; background-color: var(--primary);"><i class="fa-solid fa-magnifying-glass mr-1"></i> Buscar</button>
<a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary" style="margin: 0;">Limpiar filtros</a>
<?php if (($filters['estado'] ?? '1') === '1'): ?>
<a href="<?= escape(BASE_PATH) ?>/personal?estado=0" class="btn btn-secondary" style="margin: 0;"><i class="fa-solid fa-user-clock mr-1"></i> Ver personal inactivo<?= $inactiveCount > 0 ? ' (' . $inactiveCount . ')' : '' ?></a>
<?php else: ?>
<a href="<?= escape(BASE_PATH) ?>/personal?estado=1" class="btn btn-secondary" style="margin: 0;"><i class="fa-solid fa-users mr-1"></i> Ver personal activo</a>
<?php if ($result['total'] > 0): ?>
<button type="button" id="btn-reactivate-all-inactive" class="btn btn-primary" data-inactive-total="<?= (int)($inactiveCount > 0 ? $inactiveCount : $result['total']) ?>" style="margin: 0; background-color: #1E4D2B; color: #ffffff;"><i class="fa-solid fa-user-check mr-1"></i> Reactivar todo el personal inactivo (<?= (int)($inactiveCount > 0 ? $inactiveCount : $result['total']) ?>)</button>
<?php endif; ?>
<?php endif; ?>
<a href="<?= escape(BASE_PATH) ?>/personal/alta" class="btn btn-accent" style="margin: 0; margin-left: auto; background-color: var(--accent); color: #ffffff;"><i class="fa-solid fa-user-plus mr-1"></i> + Registrar personal</a>
<a href="<?= escape(BASE_PATH . '/personal/exportar-pdf?' . http_build_query($filters)) ?>" data-pdf-modal data-pdf-title="Nómina Oficial de Personal Voluntario (CU-06)" class="btn btn-pdf" style="margin: 0;"><i class="fa-solid fa-file-pdf"></i> Reporte PDF (A4)</a>
<a href="<?= escape(BASE_PATH . '/personal/exportar?' . http_build_query($filters)) ?>" class="text-muted" style="margin-left: 0.35rem; font-size: 0.85rem;"><i class="fa-solid fa-file-csv mr-1"></i> Exportar CSV</a>
</div>
<p style="margin-top: 0.75rem; margin-bottom: 0; font-size: 0.82rem; color: var(--text-muted); font-weight: 500;"><i class="fa-solid fa-circle-info mr-1"></i> El reporte oficial PDF se emite en formato A4 con membrete institucional de la Fundación y código de auditoría.</p>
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
    <p style="font-weight: 800; color: var(--primary); margin: 0;"><i class="fa-solid fa-users mr-1"></i> Total: <?= $result['total'] ?></p>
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
            <select id="personnel-page-size" name="per_page" onchange="var f = document.querySelector('form[action$=\'/personal\']'); if(f){ var i = f.querySelector('input[name=per_page]') || document.createElement('input'); i.type='hidden'; i.name='per_page'; i.value=this.value; f.appendChild(i); f.submit(); } else { window.location.href = '<?= escape(BASE_PATH) ?>/personal?per_page=' + this.value; }" style="width: auto; padding: 0.25rem 0.5rem; margin: 0; font-size: 0.82rem; border-radius: 6px; border: 1.5px solid var(--border); background: var(--surface); color: var(--text);">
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
        <a href="<?= escape(BASE_PATH . '/personal/exportar-pdf?' . http_build_query($filters)) ?>" data-pdf-modal data-pdf-title="Nómina Oficial de Personal Voluntario (CU-06)" class="btn btn-secondary" style="margin: 0; font-size: 0.8rem; padding: 0.35rem 0.7rem;"><i class="fa-solid fa-file-pdf mr-1 text-red-600"></i> Reporte PDF</a>
        <button type="button" id="btn-clear-selection" class="btn btn-secondary" style="margin: 0; font-size: 0.8rem; padding: 0.35rem 0.7rem; color: var(--danger);"><i class="fa-solid fa-xmark mr-1"></i> Deseleccionar</button>
    </div>
</div>
<?php endif; ?>

<div class="card" style="padding: 0; overflow-x: auto; margin-bottom: 1.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
<table style="width: 100%; border-collapse: collapse; margin: 0;">
<thead>
<tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
<?php if(!$detail): ?>
<th style="width: 40px; padding: 0.75rem 0.5rem; text-align: center; color: #ffffff;"><input type="checkbox" id="check-all-personnel" title="Seleccionar todos" aria-label="Seleccionar todos los colaboradores"></th>
<?php endif; ?>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;">DNI</th>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;">Apellido y nombre</th>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;">Función</th>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;">Teléfono</th>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;">Sala/turno hoy</th>
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;">Disponibilidad semanal</th>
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
<?php foreach (['dni','apellido','funcion_operativa','telefono_whatsapp','asignaciones','disponibilidad'] as $key): ?>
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

    $quickPayload = [
        'id' => $idVol,
        'dni' => (string)$row['dni'],
        'nombre' => (string)$row['nombre'],
        'apellido' => (string)$row['apellido'],
        'nombre_completo' => trim((string)$row['apellido'] . ', ' . (string)$row['nombre']),
        'rol' => (string)$row['funcion_operativa'],
        'telefono' => (string)($row['telefono_whatsapp'] ?? ''),
        'wa_url' => $waUrl,
        'valor_hora' => isset($row['valor_hora']) && $row['valor_hora'] !== null ? number_format((float)$row['valor_hora'], 2, ',', '.') : null,
        'valor_hora_raw' => isset($row['valor_hora']) && $row['valor_hora'] !== null ? number_format((float)$row['valor_hora'], 2, '.', '') : '5000.00',
        'estado' => (int)$row['activo'] === 1 ? 'Activo' : 'Inactivo',
        'activo' => (int)$row['activo'] === 1,
        'disponibilidad' => trim((string)($row['disponibilidad'] ?? '')),
        'availability_html' => personnelAvailabilityPills((string)($row['disponibilidad'] ?? '')),
        'asignaciones' => trim((string)($row['asignaciones'] ?? '')),
        'has_web_account' => $hasWebAccount,
        'web_username' => $wRow['username'] ?? null,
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

<?php if($detail && isset($result['rows'][0]) && (int)$result['rows'][0]['activo']===1): ?>
<div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-top: 1.5rem;">
<a href="<?= escape(BASE_PATH) ?>/personal/editar?id=<?= (int)$result['rows'][0]['id_voluntario'] ?>" class="btn btn-secondary"><i class="fa-solid fa-pen-to-square mr-1"></i> Editar datos</a>
<a href="<?= escape(BASE_PATH) ?>/personal/baja?id=<?= (int)$result['rows'][0]['id_voluntario'] ?>" class="btn btn-secondary" style="color: var(--danger);"><i class="fa-solid fa-user-xmark mr-1"></i> Dar de Baja</a>
<a href="<?= escape(BASE_PATH) ?>/personal/pin?id=<?= (int)$result['rows'][0]['id_voluntario'] ?>" class="btn btn-secondary"><i class="fa-solid fa-key mr-1"></i> Regenerar PIN de fichaje</a>
<?php if ($webEligibility[0]): ?>
<a href="<?= escape(BASE_PATH) ?>/personal/restablecer-cuenta?id=<?= (int)$result['rows'][0]['id_voluntario'] ?>" class="btn btn-accent" style="background-color: var(--accent); color: #ffffff;"><i class="fa-solid fa-user-shield mr-1"></i> Restablecer cuenta web</a>
<?php endif; ?>
</div>
<?php elseif($detail && isset($result['rows'][0]) && (int)$result['rows'][0]['activo']===0): ?>
<div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-top: 1.5rem;">
<a href="<?= escape(BASE_PATH) ?>/personal/reactivar?id=<?= (int)$result['rows'][0]['id_voluntario'] ?>" class="btn btn-primary" style="background-color: #1E4D2B; color: #ffffff;"><i class="fa-solid fa-user-check mr-1"></i> Reactivar colaborador</a>
</div>
<?php endif; ?>

<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
    var basePath = <?= json_encode(BASE_PATH, JSON_UNESCAPED_SLASHES) ?>;
    var roles = <?= json_encode(PersonalVoluntario::ROLES, JSON_UNESCAPED_UNICODE) ?>;
    var selectAll = document.getElementById('check-all-personnel');
    var rowChecks = document.querySelectorAll('.personnel-select-check');
    var batchBar = document.getElementById('personnel-batch-bar');
    var countSpan = document.getElementById('selected-personnel-count');
    var clearBtn = document.getElementById('btn-clear-selection');
    var copyDniBtn = document.getElementById('btn-copy-selected-dnis');

    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function updateBatchBar() {
        var checked = document.querySelectorAll('.personnel-select-check:checked');
        var count = checked.length;
        if (countSpan) countSpan.textContent = count;
        if (batchBar) batchBar.style.display = count > 0 ? 'flex' : 'none';
        if (selectAll) {
            selectAll.checked = (count > 0 && count === rowChecks.length);
            selectAll.indeterminate = (count > 0 && count < rowChecks.length);
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            rowChecks.forEach(function(chk) {
                var tr = chk.closest('tr');
                if (tr && tr.style.display !== 'none') chk.checked = selectAll.checked;
            });
            updateBatchBar();
        });
    }
    rowChecks.forEach(function(chk) { chk.addEventListener('change', updateBatchBar); });
    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            rowChecks.forEach(function(chk) { chk.checked = false; });
            if (selectAll) { selectAll.checked = false; selectAll.indeterminate = false; }
            updateBatchBar();
        });
    }
    if (copyDniBtn) {
        copyDniBtn.addEventListener('click', function() {
            var dnis = [];
            document.querySelectorAll('.personnel-select-check:checked').forEach(function(chk) {
                if (chk.dataset.dni) dnis.push(chk.dataset.dni);
            });
            if (dnis.length > 0 && navigator.clipboard) {
                navigator.clipboard.writeText(dnis.join(', ')).then(function() {
                    if (typeof window.showToast === 'function') window.showToast(dnis.length + ' DNIs copiados al portapapeles.', 'success');
                });
            }
        });
    }

    function openPinModal(p) {
        var bodyHtml =
            '<form id="modal-pin-form" method="post" action="' + esc(basePath) + '/personal/pin">' +
                '<input type="hidden" name="id" value="' + esc(p.id) + '">' +
                '<div style="background:var(--surface-alt);border:1px solid var(--border);border-radius:10px;padding:0.9rem 1rem;margin-bottom:1rem;">' +
                    '<div style="font-weight:700;margin-bottom:0.6rem;">Modalidad de asignación de PIN (CU-45):</div>' +
                    '<label style="display:flex;align-items:center;gap:0.5rem;margin:0.35rem 0;cursor:pointer;"><input type="radio" name="modo" value="generar" checked> Generar PIN aleatorio de 4 dígitos</label>' +
                    '<label style="display:flex;align-items:center;gap:0.5rem;margin:0.35rem 0;cursor:pointer;"><input type="radio" name="modo" value="ingresar"> Ingresar PIN manual</label>' +
                '</div>' +
                '<label style="font-weight:600;">PIN manual (4 dígitos, solo si elige ingreso manual):' +
                    '<input type="text" id="modal-pin-input" name="pin" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off" placeholder="••••" disabled>' +
                '</label>' +
                '<label style="display:flex;align-items:center;gap:0.5rem;font-weight:700;color:var(--accent);cursor:pointer;">' +
                    '<input type="checkbox" name="confirmar" value="1" required> Confirmo la regeneración del PIN de fichaje' +
                '</label>' +
            '</form>';
        window.SGIELModal.open({
            title: 'Regenerar PIN — ' + p.nombre_completo,
            subtitle: 'Credenciales de terminal quiosco (CU-45)',
            badge: 'Seguridad',
            size: 'md',
            bodyHtml: bodyHtml,
            footerHtml: '<button type="submit" form="modal-pin-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-key"></i> Confirmar Regeneración</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
        });
        var pinInp = document.getElementById('modal-pin-input');
        document.querySelectorAll('#modal-pin-form input[name="modo"]').forEach(function(rad) {
            rad.addEventListener('change', function() {
                var manual = rad.value === 'ingresar' && rad.checked;
                if (pinInp) {
                    pinInp.disabled = !manual;
                    pinInp.required = manual;
                    if (!manual) pinInp.value = '';
                }
            });
        });
    }

    function openWebResetModal(p) {
        var bodyHtml =
            '<form id="modal-web-reset-form" method="post" action="' + esc(basePath) + '/personal/restablecer-cuenta">' +
                '<input type="hidden" name="id" value="' + esc(p.id) + '">' +
                '<div style="background:var(--surface-alt);border:1px solid var(--border);border-left:4px solid var(--accent);border-radius:10px;padding:0.9rem 1rem;margin-bottom:1rem;">' +
                    '<p style="margin:0;font-size:0.9rem;">Se generará una contraseña temporal de 8 dígitos (válida una sola vez) con cambio obligatorio al iniciar sesión. Las sesiones previas se invalidarán.</p>' +
                '</div>' +
                '<label style="display:flex;align-items:center;gap:0.5rem;font-weight:700;color:var(--accent);cursor:pointer;">' +
                    '<input type="checkbox" name="confirmar" value="1" required> Confirmo el restablecimiento de la cuenta web' +
                '</label>' +
            '</form>';
        window.SGIELModal.open({
            title: 'Restablecer Cuenta Web — ' + p.nombre_completo,
            subtitle: 'Acceso al sistema S.G.I.E.L. (CU-56)',
            badge: 'Cuenta Web',
            size: 'md',
            bodyHtml: bodyHtml,
            footerHtml: '<button type="submit" form="modal-web-reset-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-user-shield"></i> Emitir Contraseña Temporal</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
        });
    }

    document.querySelectorAll('.btn-personnel-ficha').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!window.SGIELModal) return;
            e.preventDefault();
            var p;
            try { p = JSON.parse(btn.getAttribute('data-personnel-payload') || '{}'); } catch (e) { return; }
            var waHtml = p.wa_url
                ? '<a href="' + esc(p.wa_url) + '" target="_blank" rel="noopener noreferrer" style="color:#15803d;font-weight:700;text-decoration:none;"><i class="fa-brands fa-whatsapp"></i> ' + esc(p.telefono) + '</a>'
                : (p.telefono ? esc(p.telefono) : '<span class="text-muted">No registrado</span>');
            var bodyHtml =
                '<div class="audit-modal-summary">' +
                    '<div><span class="audit-modal-kv__label">DNI</span><span class="audit-modal-kv__value" style="font-family:monospace;">' + esc(p.dni) + '</span></div>' +
                    '<div><span class="audit-modal-kv__label">Función Operativa</span><span class="audit-modal-kv__value">' + esc(p.rol) + '</span></div>' +
                    '<div><span class="audit-modal-kv__label">Usuario web</span><span class="audit-modal-kv__value">' + (p.web_username ? '@' + esc(p.web_username) : 'Sin cuenta web') + '</span></div>' +
                    '<div><span class="audit-modal-kv__label">WhatsApp</span><span class="audit-modal-kv__value">' + waHtml + '</span></div>' +
                    '<div><span class="audit-modal-kv__label">Valor Hora</span><span class="audit-modal-kv__value">' + (p.valor_hora ? '$ ' + esc(p.valor_hora) : 'No definido') + '</span></div>' +
                    '<div><span class="audit-modal-kv__label">Estado</span><span class="audit-modal-kv__value"><span class="badge ' + (p.activo ? 'badge-success' : 'badge-danger') + '">' + esc(p.estado) + '</span></span></div>' +
                '</div>' +
                '<div class="audit-modal-section-title"><i class="fa-regular fa-calendar-check"></i> Disponibilidad Semanal</div>' +
                '<div style="padding:0.7rem 0.9rem;border-radius:10px;background:var(--surface-alt);border:1px solid var(--border);margin-bottom:0.9rem;">' +
                    p.availability_html +
                '</div>' +
                '<div class="audit-modal-section-title"><i class="fa-solid fa-chalkboard-user"></i> Sala / Turno Asignado Hoy</div>' +
                '<div style="padding:0.7rem 0.9rem;border-radius:10px;background:var(--surface-alt);border:1px solid var(--border);">' +
                    (p.asignaciones ? esc(p.asignaciones) : '<em class="text-muted">Sin asignación activa para hoy</em>') +
                '</div>';

            var footerButtons = '';
            if (p.activo) {
                footerButtons += '<a class="btn btn-secondary" href="' + esc(basePath) + '/personal/editar?id=' + encodeURIComponent(p.id) + '">Editar datos</a>';
                footerButtons += '<button type="button" id="ficha-btn-pin" class="btn btn-secondary" style="margin:0;"><i class="fa-solid fa-key"></i> Regenerar PIN</button>';
                if (p.web_eligible) {
                    footerButtons += '<a class="btn btn-accent" href="' + esc(basePath) + '/personal/restablecer-cuenta?id=' + encodeURIComponent(p.id) + '"><i class="fa-solid fa-user-shield"></i> Restablecer cuenta web</a>';
                }
            } else {
                footerButtons += '<button type="button" id="ficha-btn-reactivate" class="btn btn-primary" style="margin:0;background:#1E4D2B;color:#fff;"><i class="fa-solid fa-user-check"></i> Reactivar colaborador</button>';
            }
            footerButtons += '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>';

            window.SGIELModal.open({
                title: p.nombre_completo,
                subtitle: 'Ficha del Colaborador · CU-06',
                badge: p.activo ? 'Activo' : 'Inactivo',
                size: 'lg',
                bodyHtml: bodyHtml,
                footerHtml: footerButtons
            });

            var pinBtn = document.getElementById('ficha-btn-pin');
            if (pinBtn) pinBtn.addEventListener('click', function() { openPinModal(p); });
            var webBtn = document.getElementById('ficha-btn-web');
            if (webBtn) webBtn.addEventListener('click', function() { openWebResetModal(p); });
            var reactBtn = document.getElementById('ficha-btn-reactivate');
            if (reactBtn) reactBtn.addEventListener('click', function() { openReactivateModal(p); });
        });
    });

    document.querySelectorAll('.btn-personnel-edit').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!window.SGIELModal) return;
            e.preventDefault();
            var p;
            try { p = JSON.parse(btn.getAttribute('data-personnel-payload') || '{}'); } catch (e) { return; }
            var roleOptions = roles.map(function(r) {
                return '<option value="' + esc(r) + '"' + (p.rol === r ? ' selected' : '') + '>' + esc(r) + '</option>';
            }).join('');
            var bodyHtml =
                '<form id="modal-personnel-edit-form" method="post" action="' + esc(basePath) + '/personal/editar">' +
                    '<input type="hidden" name="id" value="' + esc(p.id) + '">' +
                    '<input type="hidden" name="snapshot" value="' + esc(p.edit_snapshot) + '">' +
                    '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:0.85rem;">' +
                        '<label style="margin:0;font-weight:600;">DNI <input type="text" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" value="' + esc(p.dni) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Apellido <input type="text" name="apellido" maxlength="80" value="' + esc(p.apellido) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Nombre <input type="text" name="nombre" maxlength="80" value="' + esc(p.nombre) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">WhatsApp <input type="text" name="telefono_whatsapp" maxlength="25" value="' + esc(p.telefono) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Función Operativa <select name="funcion_operativa" class="form-control">' + roleOptions + '</select></label>' +
                        '<label style="margin:0;font-weight:600;">Valor Hora ($) <input type="text" name="valor_hora" inputmode="decimal" maxlength="11" value="' + esc(p.valor_hora_raw) + '" required></label>' +
                    '</div>' +
                    '<p style="margin:0.85rem 0 0;font-size:0.82rem;color:var(--text-muted);">No modifica el PIN ni la cuenta web. No permite quitar rol de auxiliar con asignaciones activas.</p>' +
                '</form>';
            window.SGIELModal.open({
                title: 'Editar Colaborador — ' + p.nombre_completo,
                subtitle: 'Actualización de datos filiatorios y operativos',
                badge: 'Edición',
                size: 'lg',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="submit" form="modal-personnel-edit-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-floppy-disk"></i> Guardar Cambios</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
        });
    });

    document.querySelectorAll('.btn-personnel-baja').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!window.SGIELModal) return;
            e.preventDefault();
            var p;
            try { p = JSON.parse(btn.getAttribute('data-personnel-payload') || '{}'); } catch (e) { return; }
            var assignHtml = (p.deact_assignments && p.deact_assignments.length)
                ? '<ul style="margin:0.35rem 0 0;padding-left:1.2rem;">' + p.deact_assignments.map(function(a) { return '<li>' + esc(a) + '</li>'; }).join('') + '</ul>'
                : '<span class="text-muted">Sin salas asignadas pendientes.</span>';
            var jorHtml = p.deact_jornadas
                ? '<div class="alert alert-warning" style="margin:0.75rem 0;"><i class="fa-solid fa-triangle-exclamation"></i> Registra jornadas abiertas o pendientes de liquidación esta semana (las horas trabajadas se conservan).</div>'
                : '';
            var bodyHtml =
                '<form id="modal-personnel-baja-form" method="post" action="' + esc(basePath) + '/personal/baja">' +
                    '<input type="hidden" name="id" value="' + esc(p.id) + '">' +
                    '<input type="hidden" name="snapshot" value="' + esc(p.deact_snapshot) + '">' +
                    '<div style="background:var(--surface-alt);border:1px solid var(--border);border-radius:10px;padding:0.85rem 1rem;margin-bottom:0.85rem;">' +
                        '<div style="font-weight:700;margin-bottom:0.35rem;">Salas y turnos que requerirán suplente:</div>' +
                        assignHtml +
                    '</div>' +
                    jorHtml +
                    '<label style="font-weight:600;">Motivo de la baja lógica (obligatorio):' +
                        '<input type="text" name="motivo" maxlength="500" placeholder="Motivo explícito del cese de actividades..." required>' +
                    '</label>' +
                    '<label style="display:flex;align-items:center;gap:0.5rem;font-weight:700;color:var(--danger);cursor:pointer;">' +
                        '<input type="checkbox" name="confirmar" value="1" required> Confirmo la baja lógica conservando el historial' +
                    '</label>' +
                '</form>';
            window.SGIELModal.open({
                title: 'Dar de Baja — ' + p.nombre_completo,
                subtitle: 'Baja lógica institucional (conserva historial y auditoría)',
                badge: 'Baja Lógica',
                size: 'md',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="submit" form="modal-personnel-baja-form" class="btn btn-primary" style="margin:0;background:var(--danger);border-color:var(--danger);color:#fff;"><i class="fa-solid fa-user-xmark"></i> Confirmar Baja</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
        });
    });

    function openReactivateModal(p) {
        var webNote = p.react_username
            ? ' También se reactivará su cuenta web asociada (<strong>@' + esc(p.react_username) + '</strong>).'
            : '';
        var bodyHtml =
            '<form id="modal-personnel-reactivate-form" method="post" action="' + esc(basePath) + '/personal/reactivar">' +
                '<input type="hidden" name="id" value="' + esc(p.id) + '">' +
                '<input type="hidden" name="snapshot" value="' + esc(p.react_snapshot) + '">' +
                '<div style="background:var(--surface-alt);border:1px solid var(--border);border-left:4px solid #1E4D2B;border-radius:10px;padding:0.85rem 1rem;margin-bottom:0.85rem;">' +
                    '<p style="margin:0;font-size:0.9rem;">El colaborador volverá a estado <strong>Activo</strong> conservando su historial y su PIN de fichaje previo.' + webNote + '</p>' +
                '</div>' +
                '<label style="font-weight:600;">Motivo de la reactivación (obligatorio):' +
                    '<input type="text" name="motivo" maxlength="500" placeholder="Motivo de la reincorporación en nómina..." required>' +
                '</label>' +
                '<label style="display:flex;align-items:center;gap:0.5rem;font-weight:700;color:#1E4D2B;cursor:pointer;">' +
                    '<input type="checkbox" name="confirmar" value="1" required> Confirmo la reactivación lógica del colaborador' +
                '</label>' +
            '</form>';
        window.SGIELModal.open({
            title: 'Reactivar Colaborador — ' + p.nombre_completo,
            subtitle: 'Reincorporación en nómina activa (conserva historial y auditoría)',
            badge: 'Reactivación',
            size: 'md',
            bodyHtml: bodyHtml,
            footerHtml: '<button type="submit" form="modal-personnel-reactivate-form" class="btn btn-primary" style="margin:0;background:#1E4D2B;color:#fff;"><i class="fa-solid fa-user-check"></i> Confirmar Reactivación</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
        });
    }

    document.querySelectorAll('.btn-personnel-reactivate').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!window.SGIELModal) return;
            e.preventDefault();
            var p;
            try { p = JSON.parse(btn.getAttribute('data-personnel-payload') || '{}'); } catch (err) { return; }
            openReactivateModal(p);
        });
    });

    var reactBatchBtn = document.getElementById('btn-reactivate-selected');
    if (reactBatchBtn) {
        reactBatchBtn.addEventListener('click', function() {
            var checked = Array.prototype.slice.call(document.querySelectorAll('.personnel-select-check:checked'));
            if (!checked.length) return;
            if (!window.SGIELModal) return;
            var hiddenIds = checked.map(function(chk) {
                return '<input type="hidden" name="ids[]" value="' + esc(chk.value) + '">';
            }).join('');
            var namesList = checked.map(function(chk) {
                return '<li>' + esc(chk.dataset.name || ('ID ' + chk.value)) + ' (DNI ' + esc(chk.dataset.dni || '') + ')</li>';
            }).join('');
            var bodyHtml =
                '<form id="modal-personnel-reactivate-batch-form" method="post" action="' + esc(basePath) + '/personal/reactivar-lote">' +
                    hiddenIds +
                    '<div style="background:var(--surface-alt);border:1px solid var(--border);border-radius:10px;padding:0.85rem 1rem;margin-bottom:0.85rem;max-height:180px;overflow-y:auto;">' +
                        '<div style="font-weight:700;margin-bottom:0.35rem;">Colaboradores seleccionados (' + checked.length + '):</div>' +
                        '<ul style="margin:0;padding-left:1.2rem;font-size:0.88rem;">' + namesList + '</ul>' +
                    '</div>' +
                    '<label style="font-weight:600;">Motivo de la reactivación (obligatorio):' +
                        '<input type="text" name="motivo" maxlength="500" placeholder="Motivo de la reincorporación en nómina..." required>' +
                    '</label>' +
                    '<label style="display:flex;align-items:center;gap:0.5rem;font-weight:700;color:#1E4D2B;cursor:pointer;">' +
                        '<input type="checkbox" name="confirmar" value="1" required> Confirmo la reactivación de los colaboradores seleccionados' +
                    '</label>' +
                '</form>';
            window.SGIELModal.open({
                title: 'Reactivar Personal Seleccionado',
                subtitle: 'Reactivación en lote (conserva historial, PIN y cuenta web vinculada)',
                badge: 'Lote (' + checked.length + ')',
                size: 'md',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="submit" form="modal-personnel-reactivate-batch-form" class="btn btn-primary" style="margin:0;background:#1E4D2B;color:#fff;"><i class="fa-solid fa-user-check"></i> Confirmar Reactivación</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
        });
    }

    var reactAllBtn = document.getElementById('btn-reactivate-all-inactive');
    if (reactAllBtn) {
        reactAllBtn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var totalInactive = reactAllBtn.getAttribute('data-inactive-total') || '0';
            var bodyHtml =
                '<form id="modal-personnel-reactivate-all-form" method="post" action="' + esc(basePath) + '/personal/reactivar-lote">' +
                    '<input type="hidden" name="todos" value="1">' +
                    '<div style="background:var(--surface-alt);border:1px solid var(--border);border-left:4px solid #1E4D2B;border-radius:10px;padding:0.85rem 1rem;margin-bottom:0.85rem;">' +
                        '<p style="margin:0;font-size:0.9rem;">Se reactivarán los <strong>' + esc(totalInactive) + '</strong> colaboradores actualmente inactivos, conservando su historial, PIN de fichaje previo y reactivando sus cuentas web vinculadas.</p>' +
                    '</div>' +
                    '<label style="font-weight:600;">Motivo de la reactivación (obligatorio):' +
                        '<input type="text" name="motivo" maxlength="500" placeholder="Motivo de la reincorporación general en nómina..." required>' +
                    '</label>' +
                    '<label style="display:flex;align-items:center;gap:0.5rem;font-weight:700;color:#1E4D2B;cursor:pointer;">' +
                        '<input type="checkbox" name="confirmar" value="1" required> Confirmo la reactivación de todo el personal inactivo' +
                    '</label>' +
                '</form>';
            window.SGIELModal.open({
                title: 'Reactivar Todo el Personal Inactivo',
                subtitle: 'Reactivación masiva institucional (conserva historial y auditoría)',
                badge: 'Masiva (' + totalInactive + ')',
                size: 'md',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="submit" form="modal-personnel-reactivate-all-form" class="btn btn-primary" style="margin:0;background:#1E4D2B;color:#fff;"><i class="fa-solid fa-user-check"></i> Confirmar Reactivación</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
        });
    }
});
</script>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
