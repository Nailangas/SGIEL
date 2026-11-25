<?php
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

<?php if($detail): ?>
<div style="margin-bottom: 1.25rem;">
    <a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary"><i class="fa-solid fa-arrow-left mr-1"></i> Volver a la nómina de personal</a>
</div>
<?php endif; ?>

<?php if(!$detail): ?>
<div class="card" style="margin-bottom: 1.5rem; background: var(--surface); padding: 1.25rem 1.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
<h3 style="margin: 0 0 1rem; color: var(--primary); font-size: 1.15rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-filter"></i> Filtros de Búsqueda</h3>
<form method="get" action="<?= escape(BASE_PATH) ?>/personal">
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
<?php foreach(['dni'=>'DNI exacto','nombre'=>'Nombre o apellido'] as $key=>$label): ?>
<label style="font-size: 0.9rem; font-weight: 700; color: var(--text);"><?= $label ?><input type="text" name="<?= $key ?>" value="<?= escape($filters[$key]) ?>" <?= $key === 'dni' ? 'inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos."' : 'maxlength="100" list="personnel-names-list" autocomplete="off"' ?> placeholder="<?= $key === 'dni' ? '8 dígitos' : 'Nombre o apellido' ?>"></label>
<?php endforeach; ?>
<datalist id="personnel-names-list">
    <?php foreach($result['rows'] as $r): ?>
        <option value="<?= escape($r['nombre'] . ' ' . $r['apellido']) ?>"></option>
        <option value="<?= escape($r['apellido'] . ', ' . $r['nombre']) ?>"></option>
        <option value="<?= escape($r['nombre']) ?>"></option>
        <option value="<?= escape($r['apellido']) ?>"></option>
    <?php endforeach; ?>
</datalist>
<?php foreach(['rol'=>array_combine(PersonalVoluntario::ROLES,PersonalVoluntario::ROLES),'turno'=>['Manana'=>'Mañana','Tarde'=>'Tarde'],'estado'=>['1'=>'Activo','0'=>'Inactivo']] as $key=>$options): ?>
<label style="font-size: 0.9rem; font-weight: 700; color: var(--text);"><?= escape(ucfirst($key)) ?><select name="<?= $key ?>"><?php if($key!=='estado'): ?><option value="">Todos</option><?php endif; ?><?php foreach($options as $value=>$label): ?><option value="<?= escape((string)$value) ?>" <?= $filters[$key]===(string)$value?'selected':'' ?>><?= escape($label) ?></option><?php endforeach; ?></select></label>
<?php endforeach; ?>
</div>
<div style="display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
<button type="submit" class="btn btn-primary" style="background-color: var(--primary);"><i class="fa-solid fa-magnifying-glass mr-1"></i> Buscar</button>
<a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary">Limpiar filtros</a>
<a href="<?= escape(BASE_PATH) ?>/personal/alta" class="btn btn-accent" style="margin-left: auto; background-color: var(--accent); color: #ffffff;"><i class="fa-solid fa-user-plus mr-1"></i> + Registrar personal</a>
<a href="<?= escape(BASE_PATH . '/personal/exportar-pdf?' . http_build_query($filters)) ?>" class="btn btn-pdf" style="margin-right: 0.25rem;">📄 Descargar Reporte PDF (A4)</a>
<a href="<?= escape(BASE_PATH . '/personal/exportar?' . http_build_query($filters)) ?>" class="text-muted" style="margin-left: 0.5rem; font-size: 0.85rem;"><i class="fa-solid fa-file-csv mr-1"></i> Exportar CSV</a>
</div>
<p style="margin-top: 0.75rem; margin-bottom: 0; font-size: 0.82rem; color: var(--text-muted); font-weight: 500;"><i class="fa-solid fa-circle-info mr-1"></i> El reporte oficial PDF se emite en formato A4 con membrete institucional de la Fundación y código de auditoría.</p>
</form>
</div>
<?php endif; ?>

<?php if($detail && isset($_SESSION['personnel_deactivated']) && (int)($_GET['id']??0)===(int)$_SESSION['personnel_deactivated']): unset($_SESSION['personnel_deactivated']); ?>
<p role="status" class="alert alert-success"><i class="fa-solid fa-circle-check mr-1"></i> El colaborador ha sido dado de baja correctamente conservando su historial</p>
<?php endif; ?>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin: 1rem 0 0.5rem;">
    <p style="font-weight: 800; color: var(--primary); margin: 0;"><i class="fa-solid fa-users mr-1"></i> Total: <?= $result['total'] ?></p>
    <?php if (!$detail): ?>
    <div style="display: flex; align-items: center; gap: 0.6rem; font-size: 0.85rem; color: var(--text-muted); flex-wrap: wrap;">
        <label for="personnel-page-size" style="margin: 0; font-size: 0.84rem; font-weight: 700; color: var(--text); display: inline-flex; align-items: center; gap: 0.35rem;">
            <i class="fa-solid fa-list-ol text-purple-600"></i> Filas por página:
            <select id="personnel-page-size" name="per_page" onchange="var f = document.querySelector('form[action$=\'/personal\']'); if(f){ var i = f.querySelector('input[name=per_page]') || document.createElement('input'); i.type='hidden'; i.name='per_page'; i.value=this.value; f.appendChild(i); f.submit(); } else { window.location.href = '<?= escape(BASE_PATH) ?>/personal?per_page=' + this.value; }" style="width: auto; padding: 0.25rem 0.5rem; margin: 0; font-size: 0.82rem; border-radius: 6px; border: 1.5px solid var(--border); background: var(--surface); color: var(--text);">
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
<!-- Barra de acciones por lote cuando hay colaboradores seleccionados -->
<div id="personnel-batch-bar" style="display: none; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; background: linear-gradient(135deg, rgba(74, 35, 90, 0.08) 0%, rgba(30, 77, 43, 0.08) 100%); border: 1.5px solid var(--accent); padding: 0.75rem 1.15rem; border-radius: var(--radius); margin-bottom: 1rem;">
    <div style="display: flex; align-items: center; gap: 0.5rem;">
        <i class="fa-solid fa-square-check text-purple-700" style="font-size: 1.1rem;"></i>
        <span style="font-weight: 700; color: var(--accent); font-size: 0.92rem;"><span id="selected-personnel-count">0</span> colaboradores seleccionados</span>
    </div>
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
        <button type="button" id="btn-copy-selected-dnis" class="btn btn-secondary" style="font-size: 0.8rem; padding: 0.35rem 0.7rem;"><i class="fa-regular fa-copy mr-1"></i> Copiar DNIs</button>
        <a href="<?= escape(BASE_PATH . '/personal/exportar-pdf?' . http_build_query($filters)) ?>" class="btn btn-secondary" style="font-size: 0.8rem; padding: 0.35rem 0.7rem;"><i class="fa-solid fa-file-pdf mr-1 text-red-600"></i> Reporte PDF</a>
        <button type="button" id="btn-clear-selection" class="btn btn-secondary" style="font-size: 0.8rem; padding: 0.35rem 0.7rem; color: var(--danger);"><i class="fa-solid fa-xmark mr-1"></i> Deseleccionar</button>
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
<th style="padding: 0.75rem 0.85rem; text-align: left; font-size: 0.82rem; font-weight: 700; color: #ffffff;">Ficha y acciones</th>
</tr>
</thead>
<tbody>
<?php foreach($result['rows'] as $row): ?><tr data-personnel-row>
<?php if(!$detail): ?>
<td style="width: 40px; padding: 0.65rem 0.5rem; text-align: center;">
    <input type="checkbox" class="personnel-select-check" value="<?= (int)$row['id_voluntario'] ?>" data-dni="<?= escape($row['dni']) ?>" data-name="<?= escape($row['nombre'] . ' ' . $row['apellido']) ?>" data-phone="<?= escape($row['telefono_whatsapp']) ?>" aria-label="Seleccionar <?= escape($row['nombre']) ?>">
</td>
<?php endif; ?>
<?php foreach (['dni','apellido','funcion_operativa','telefono_whatsapp','asignaciones','disponibilidad'] as $key): ?>
    <?php $contactUrl = $key === 'telefono_whatsapp' ? WhatsAppContact::url((string)$row[$key]) : null; ?>
    <td style="padding: 0.65rem 0.85rem; font-size: 0.85rem;">
    <?php if ($contactUrl !== null): ?>
        <a href="<?= escape($contactUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Abrir WhatsApp" style="color: #25D366; font-weight: 700; text-decoration: none;"><i class="fa-brands fa-whatsapp mr-1"></i> <?= escape((string)$row[$key]) ?></a>
    <?php elseif ($key === 'asignaciones' && trim((string)$row[$key]) === ''): ?>
        <span class="badge" style="background: rgba(245, 238, 248, 0.9); color: #4A235A; font-size: 0.75rem; padding: 0.25rem 0.55rem; border-radius: 9999px; border: 1.5px dashed #d8b4fe; font-weight: 800;"><i class="fa-solid fa-clock-rotate-left mr-1 text-amber-500"></i> Sin asignar</span>
    <?php elseif ($key === 'disponibilidad' && trim((string)$row[$key]) === ''): ?>
        <span class="badge" style="background: rgba(254, 242, 242, 0.9); color: #991b1b; font-size: 0.75rem; padding: 0.25rem 0.55rem; border-radius: 9999px; border: 1.5px dashed #fca5a5; font-weight: 800;"><i class="fa-regular fa-calendar-xmark mr-1"></i> No cargada</span>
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
    $waUrl = class_exists('WhatsAppContact') ? WhatsAppContact::url((string)($row['telefono_whatsapp'] ?? '')) : null;
    $quickPayload = [
        'id' => (int)$row['id_voluntario'],
        'dni' => (string)$row['dni'],
        'nombre_completo' => trim((string)$row['apellido'] . ', ' . (string)$row['nombre']),
        'rol' => (string)$row['funcion_operativa'],
        'telefono' => (string)($row['telefono_whatsapp'] ?? ''),
        'wa_url' => $waUrl,
        'valor_hora' => isset($row['valor_hora']) && $row['valor_hora'] !== null ? number_format((float)$row['valor_hora'], 2, ',', '.') : null,
        'estado' => (int)$row['activo'] === 1 ? 'Activo' : 'Inactivo',
        'activo' => (int)$row['activo'] === 1,
        'disponibilidad' => trim((string)($row['disponibilidad'] ?? '')),
        'asignaciones' => trim((string)($row['asignaciones'] ?? '')),
        'edit_url' => BASE_PATH . '/personal/editar?id=' . (int)$row['id_voluntario'],
        'ficha_url' => BASE_PATH . '/personal/ficha?id=' . (int)$row['id_voluntario'],
    ];
    ?>
    <button type="button" class="btn btn-primary btn-personnel-quick" data-quick-personnel="<?= escape(json_encode($quickPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" style="padding: 0.35rem 0.6rem; font-size: 0.78rem; font-weight: 700; border-radius: 8px; margin-right: 0.25rem; background-color: #1E4D2B; color: #ffffff;"><i class="fa-solid fa-eye mr-1"></i> Ver ficha rápida</button>
    <a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-secondary" style="padding: 0.35rem 0.6rem; font-size: 0.78rem; font-weight: 700; text-decoration: none; border-radius: 8px;"><i class="fa-solid fa-id-card mr-1 text-purple-600"></i> Ver ficha</a>
    <a href="<?= escape(BASE_PATH) ?>/personal/editar?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-secondary" style="padding: 0.35rem 0.6rem; font-size: 0.78rem; font-weight: 700; margin-left: 0.25rem; text-decoration: none; border-radius: 8px;" title="Editar colaborador"><i class="fa-solid fa-pen-to-square mr-1 text-blue-600"></i> Editar</a>
    <?php if ((int)$row['activo'] === 1): ?>
        <a href="<?= escape(BASE_PATH) ?>/personal/baja?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-secondary" style="padding: 0.35rem 0.6rem; font-size: 0.78rem; font-weight: 700; margin-left: 0.25rem; text-decoration: none; border-radius: 8px; color: var(--danger);" title="Dar de baja"><i class="fa-solid fa-user-xmark mr-1"></i> Dar de baja</a>
    <?php endif; ?>
    <a href="<?= escape(BASE_PATH) ?>/personal/pin?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-secondary" style="padding: 0.35rem 0.6rem; font-size: 0.78rem; font-weight: 700; margin-left: 0.25rem; text-decoration: none; border-radius: 8px;"><i class="fa-solid fa-key mr-1 text-amber-500"></i> Reset PIN (CU-45)</a>
    <a href="<?= escape(BASE_PATH) ?>/personal/restablecer-cuenta?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-accent" style="padding: 0.35rem 0.6rem; font-size: 0.78rem; font-weight: 700; margin-left: 0.25rem; background-color: #4A235A; color: #ffffff; text-decoration: none; border-radius: 8px;"><i class="fa-solid fa-user-shield mr-1 text-amber-300"></i> Reset Cuenta Web (CU-56)</a>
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
<a href="<?= escape(BASE_PATH) ?>/personal/restablecer-cuenta?id=<?= (int)$result['rows'][0]['id_voluntario'] ?>" class="btn btn-accent" style="background-color: var(--accent); color: #ffffff;"><i class="fa-solid fa-user-shield mr-1"></i> Restablecer cuenta web</a>
</div>
<?php endif; ?>

<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
    var selectAll = document.getElementById('check-all-personnel');
    var rowChecks = document.querySelectorAll('.personnel-select-check');
    var batchBar = document.getElementById('personnel-batch-bar');
    var countSpan = document.getElementById('selected-personnel-count');
    var clearBtn = document.getElementById('btn-clear-selection');
    var copyDniBtn = document.getElementById('btn-copy-selected-dnis');

    function updateBatchBar() {
        var checked = document.querySelectorAll('.personnel-select-check:checked');
        var count = checked.length;
        if (countSpan) countSpan.textContent = count;
        if (batchBar) {
            batchBar.style.display = count > 0 ? 'flex' : 'none';
        }
        if (selectAll) {
            selectAll.checked = (count > 0 && count === rowChecks.length);
            selectAll.indeterminate = (count > 0 && count < rowChecks.length);
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            rowChecks.forEach(function(chk) {
                var tr = chk.closest('tr');
                if (tr && tr.style.display !== 'none') {
                    chk.checked = selectAll.checked;
                }
            });
            updateBatchBar();
        });
    }

    rowChecks.forEach(function(chk) {
        chk.addEventListener('change', updateBatchBar);
    });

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
                var d = chk.dataset.dni;
                if (d) dnis.push(d);
            });
            if (dnis.length > 0 && navigator.clipboard) {
                navigator.clipboard.writeText(dnis.join(', ')).then(function() {
                    var orig = copyDniBtn.innerHTML;
                    copyDniBtn.innerHTML = '<i class="fa-solid fa-check mr-1"></i> ¡DNI Copiados!';
                    setTimeout(function() { copyDniBtn.innerHTML = orig; }, 2000);
                });
            }
        });
    }

    document.querySelectorAll('.btn-personnel-quick').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var p;
            try { p = JSON.parse(btn.getAttribute('data-quick-personnel') || '{}'); } catch (e) { return; }
            var esc = function(s) {
                return String(s === null || s === undefined ? '' : s)
                    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            };
            var waHtml = p.wa_url
                ? '<a href="' + esc(p.wa_url) + '" target="_blank" rel="noopener noreferrer" style="color: #15803d; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;"><i class="fa-brands fa-whatsapp"></i> ' + esc(p.telefono) + '</a>'
                : (p.telefono ? esc(p.telefono) : '<span class="text-muted">No registrado</span>');
            var bodyHtml = '' +
                '<div class="audit-modal-summary">' +
                    '<div><div class="audit-modal-kv__label">DNI</div><div class="audit-modal-kv__value" style="font-family: monospace;">' + esc(p.dni) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Rol / Función</div><div class="audit-modal-kv__value">' + esc(p.rol) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">WhatsApp Directo</div><div class="audit-modal-kv__value">' + waHtml + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Valor Hora Vigente</div><div class="audit-modal-kv__value">' + (p.valor_hora ? '$ ' + esc(p.valor_hora) : 'No definido') + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Estado Operativo</div><div class="audit-modal-kv__value">' +
                        '<span class="badge ' + (p.activo ? 'badge-success' : 'badge-danger') + '">' + esc(p.estado) + '</span>' +
                    '</div></div>' +
                '</div>' +
                '<div class="audit-modal-section-title"><i class="fa-regular fa-calendar-check mr-1"></i> Disponibilidad Semanal Declarada</div>' +
                '<div style="padding: 0.7rem 0.9rem; border-radius: 10px; background: var(--surface-alt); border: 1px solid var(--border); font-size: 0.9rem; margin-bottom: 1rem;">' +
                    (p.disponibilidad ? esc(p.disponibilidad) : '<em style="color: var(--text-muted);">Sin disponibilidad semanal cargada</em>') +
                '</div>' +
                '<div class="audit-modal-section-title"><i class="fa-solid fa-chalkboard-user mr-1"></i> Salita / Turno Asignado Hoy</div>' +
                '<div style="padding: 0.7rem 0.9rem; border-radius: 10px; background: var(--surface-alt); border: 1px solid var(--border); font-size: 0.9rem;">' +
                    (p.asignaciones ? esc(p.asignaciones) : '<em style="color: var(--text-muted);">Sin asignación de custodia activa para hoy</em>') +
                '</div>';
            var footerHtml = '' +
                '<a href="' + esc(p.edit_url) + '" class="btn btn-primary" style="background-color: #1E4D2B; color: #fff; text-decoration: none;"><i class="fa-solid fa-pen-to-square mr-1"></i> Editar ficha completa</a>' +
                '<a href="' + esc(p.ficha_url) + '" class="btn btn-secondary" style="text-decoration: none;"><i class="fa-solid fa-id-card mr-1"></i> Ver legajo</a>' +
                '<button type="button" class="btn btn-secondary" data-modal-close>Cerrar</button>';
            window.SGIELModal.open({
                title: esc(p.nombre_completo),
                subtitle: 'Ficha rápida de personal voluntario · CU-06',
                badge: p.activo ? 'Voluntario Activo' : 'Baja / Inactivo',
                bodyHtml: bodyHtml,
                footerHtml: footerHtml
            });
        });
    });

});
</script>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
