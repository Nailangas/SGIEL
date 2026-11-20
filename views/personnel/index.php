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
<?php if(!$detail): ?><form method="get" action="<?= escape(BASE_PATH) ?>/personal">
<?php foreach(['dni'=>'DNI exacto','nombre'=>'Nombre o apellido'] as $key=>$label): ?><label><?= $label ?><input type="text" name="<?= $key ?>" value="<?= escape($filters[$key]) ?>" <?= $key === 'dni' ? 'inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos."' : 'maxlength="100"' ?>></label><?php endforeach; ?>
<?php foreach(['rol'=>array_combine(PersonalVoluntario::ROLES,PersonalVoluntario::ROLES),'turno'=>['Manana'=>'Mañana','Tarde'=>'Tarde'],'estado'=>['1'=>'Activo','0'=>'Inactivo']] as $key=>$options): ?><label><?= escape(ucfirst($key)) ?><select name="<?= $key ?>"><?php if($key!=='estado'): ?><option value="">Todos</option><?php endif; ?><?php foreach($options as $value=>$label): ?><option value="<?= escape((string)$value) ?>" <?= $filters[$key]===(string)$value?'selected':'' ?>><?= escape($label) ?></option><?php endforeach; ?></select></label><?php endforeach; ?>
<a href="<?= escape(BASE_PATH) ?>/personal/alta" class="btn btn-accent" style="margin-right: 0.5rem;">+ Registrar personal</a>
<button type="submit">Buscar</button> <a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary" style="margin-right: 0.5rem;">Limpiar filtros</a>
<a href="<?= escape(BASE_PATH . '/personal/exportar-pdf?' . http_build_query($filters)) ?>" class="btn btn-pdf" style="margin-right: 0.5rem;">📄 Descargar Reporte PDF (A4)</a>
<a href="<?= escape(BASE_PATH . '/personal/exportar?' . http_build_query($filters)) ?>" class="text-muted" style="margin-left: 0.5rem; font-size: 0.85rem;">Exportar CSV</a>
<p style="margin-top: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">El reporte oficial PDF se emite en formato A4 con membrete institucional de la Fundación y código de auditoría.</p></form><?php endif; ?>
<?php if($detail && isset($_SESSION['personnel_deactivated']) && (int)($_GET['id']??0)===(int)$_SESSION['personnel_deactivated']): unset($_SESSION['personnel_deactivated']); ?><p role="status">El colaborador ha sido dado de baja correctamente conservando su historial</p><?php endif; ?>
<p>Total: <?= $result['total'] ?></p><table><thead><tr><th>DNI</th><th>Apellido y nombre</th><th>Función</th><th>Teléfono</th><th>Sala/turno hoy</th><th>Disponibilidad semanal</th><th>Estado</th><th>Ficha y acciones</th></tr></thead><tbody>
<?php foreach($result['rows'] as $row): ?><tr data-personnel-row>
<?php foreach (['dni','apellido','funcion_operativa','telefono_whatsapp','asignaciones','disponibilidad'] as $key): ?>
    <?php $contactUrl = $key === 'telefono_whatsapp' ? WhatsAppContact::url((string)$row[$key]) : null; ?>
    <td>
    <?php if ($contactUrl !== null): ?>
        <a href="<?= escape($contactUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Abrir WhatsApp"><?= escape((string)$row[$key]) ?></a>
    <?php else: ?>
        <?= escape((string)$row[$key] . ($key === 'apellido' ? ', ' . $row['nombre'] : '')) ?>
    <?php endif; ?>
    </td>
<?php endforeach; ?>
<td><?= (int)$row['activo']===1?'Activo':'Inactivo' ?></td><td><a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-secondary" style="padding: 0.2rem 0.55rem; font-size: 0.8rem; text-decoration: none;">Ver ficha</a> <a href="<?= escape(BASE_PATH) ?>/personal/pin?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-secondary" style="padding: 0.2rem 0.55rem; font-size: 0.8rem; margin-left: 0.35rem; text-decoration: none;"><i class="fa-solid fa-key mr-1"></i> Restablecer PIN (CU-45)</a> <a href="<?= escape(BASE_PATH) ?>/personal/restablecer-cuenta?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-accent" style="padding: 0.2rem 0.55rem; font-size: 0.8rem; margin-left: 0.35rem; background-color: #4A235A; color: #ffffff; text-decoration: none;"><i class="fa-solid fa-user-shield mr-1"></i> Reset Cuenta Web (CU-56)</a></td></tr><?php endforeach; ?></tbody></table>
<?php if(!$result['rows']): ?><p>No se encontraron voluntarios con los criterios especificados</p><?php endif; ?>
<?php if(!$detail): ?><nav aria-label="Paginación"><?php foreach(['Anterior'=>$page-1,'Siguiente'=>$page+1] as $label=>$target): if($target<1||$target>ceil($result['total']/$result['limit']))continue; ?><a href="<?= escape(BASE_PATH.'/personal?'.http_build_query(array_merge($filters,['pagina'=>$target]))) ?>"><?= $label ?></a><?php endforeach; ?></nav><?php endif; ?>
<?php if($detail && isset($result['rows'][0]) && (int)$result['rows'][0]['activo']===1): ?><div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-top: 1.5rem;"><a href="<?= escape(BASE_PATH) ?>/personal/editar?id=<?= (int)$result['rows'][0]['id_voluntario'] ?>" class="btn btn-secondary"><i class="fa-solid fa-pen-to-square mr-1"></i> Editar datos</a> <a href="<?= escape(BASE_PATH) ?>/personal/baja?id=<?= (int)$result['rows'][0]['id_voluntario'] ?>" class="btn btn-secondary" style="color: var(--danger);"><i class="fa-solid fa-user-xmark mr-1"></i> Dar de Baja</a> <a href="<?= escape(BASE_PATH) ?>/personal/pin?id=<?= (int)$result['rows'][0]['id_voluntario'] ?>" class="btn btn-secondary"><i class="fa-solid fa-key mr-1"></i> Regenerar PIN de fichaje</a> <a href="<?= escape(BASE_PATH) ?>/personal/restablecer-cuenta?id=<?= (int)$result['rows'][0]['id_voluntario'] ?>" class="btn btn-accent" style="background-color: #4A235A; color: #ffffff;"><i class="fa-solid fa-user-shield mr-1"></i> Restablecer cuenta web</a></div><?php endif; ?>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
