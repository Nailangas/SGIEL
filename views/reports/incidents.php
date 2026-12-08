<?php $pageHeading='Incidencias del informe'; require dirname(__DIR__).'/layout/header.php'; require dirname(__DIR__).'/layout/nav.php'; ?>
<main>
<h1>Incidencias del informe #<?= (int)$id ?></h1>
<p>Sugerencia de revisión, no obligación legal. La selección es manual; también podés elegir incidencias fuera del período. No se envía a IA.</p>
<p>El título puede contener datos personales y se muestra únicamente para revisión interna.</p>
<p><a href="<?= escape(BASE_PATH) ?>/memoria-anual">Volver a informes</a></p>
<?php $editable=$snapshot['status']==='Borrador Preliminar'; if (!$editable): ?><p>Informe no editable: solo lectura.</p><?php endif; ?>
<?php if ($error==='invalid'): ?><p>Selección inválida; revisá las opciones y volvé a guardar.</p><?php elseif ($error==='conflict'): ?><p>El informe o la selección cambió. Revisá lo enviado y lo guardado actualmente; volvé a guardar explícitamente.</p><?php endif; ?>
<?php if ($editable): ?><form method="post" action="<?= escape(BASE_PATH) ?>/memoria-anual/incidencias?id=<?= (int)$id ?>">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="report_token" value="<?= escape($snapshot['report_token']) ?>"><input type="hidden" name="selection_token" value="<?= escape($snapshot['selection_token']) ?>"><?php endif; ?>
<ul>
<?php foreach ($incidents as $row): $idIncident=(int)$row['id']; $stored=in_array($idIncident,$snapshot['selected'],true); $chosen=$submitted!==null ? in_array($idIncident,$submittedIds,true) : $stored; $date=$row['event_date']; $match=$snapshot['period_year']!==null && $snapshot['period_month']!==null && preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/D',$date,$parts) && checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1]) && (int)$parts[1]===$snapshot['period_year'] && ($snapshot['period_month']===0 || (int)$parts[2]===$snapshot['period_month']); ?>
<li><?php if ($editable): ?><label><input type="checkbox" name="incidencias[]" value="<?= $idIncident ?>"<?= $chosen ? ' checked' : '' ?>> Seleccionar</label> — <?php endif; ?>#<?= $idIncident ?> — <?= escape($row['tipo_cobertura']) ?> — <?= escape($date) ?> — <?= escape($row['kind']) ?> — <?= escape($row['title']) ?><?php if ($match): ?> — Para revisar: incidencia del período<?php else: ?> — Fuera del período o período no disponible; revisar antes de incluir<?php endif; ?><?php if ($error==='conflict'): ?> — Enviado: <?= in_array($idIncident,$submittedIds,true) ? 'sí' : 'no' ?> — Guardado actualmente: <?= $stored ? 'sí' : 'no' ?><?php endif; ?></li>
<?php endforeach; ?></ul>
<?php if ($editable): ?><button type="submit">Guardar selección</button></form><?php endif; ?>
<h2>Resumen institucional guardado</h2><p>Copiá y revisá este texto manualmente en el editor del informe; no se incorpora ni envía automáticamente.</p>
<textarea readonly rows="8" style="width:100%" aria-label="Resumen institucional"><?= escape(implode("\n\n",array_column($snapshot['items'],'institutional_summary'))) ?></textarea>
</main>
<?php require dirname(__DIR__).'/layout/footer.php'; ?>
