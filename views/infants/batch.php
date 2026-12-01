<?php
$pageHeading = 'Gestión Múltiple de Infantes en Lote';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
$shiftLabel = static fn($shift) => $shift === 'Manana' ? 'Mañana' : $shift;
$shifts = array_values(array_unique(array_column($spaces, 'turno')));
?>
<a class="btn btn-secondary" href="<?= escape(BASE_PATH) ?>/infantes">Volver al padrón</a>
<p>Seleccione una matrícula explícita por infante, hasta 100 infantes. No se procesa parcialmente un lote.</p>
<h2>Filtrar infantes <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre operaciones en lote"></i><span class="sgiel-tooltip-content">Permite trasladar, dar de baja o reactivar matrículas en lote de forma atómica con motivo auditado.</span></span></h2>
<form method="get" action="<?= escape(BASE_PATH) ?>/infantes/lote">
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0 1rem;">
<?php foreach (['dni'=>'DNI infante','nombre'=>'Nombre o apellido','dni_tutor'=>'DNI tutor'] as $key=>$label): ?>
<label><?= escape($label) ?><input name="<?= escape($key) ?>" value="<?= escape($filters[$key]) ?>" maxlength="100"></label>
<?php endforeach; ?>
<label>Salita / Taller
<select name="id_espacio">
<option value="">Todas</option>
<?php foreach ($spaces as $space): ?>
<option value="<?= (int)$space['id_espacio'] ?>" <?= $filters['id_espacio']===(string)$space['id_espacio'] ? 'selected' : '' ?>><?= escape($space['nombre_espacio'] . ' / ' . $shiftLabel($space['turno'])) ?><?= (int)$space['activo'] ? '' : ' (inactiva)' ?></option>
<?php endforeach; ?>
</select></label>
<label>Turno
<select name="turno">
<option value="">Todos</option>
<?php foreach ($shifts as $shift): ?>
<option value="<?= escape($shift) ?>" <?= $filters['turno']===$shift ? 'selected' : '' ?>><?= escape($shiftLabel($shift)) ?></option>
<?php endforeach; ?>
</select></label>
<label>Estado expediente
<select name="estado">
<option value="">Todos</option>
<?php foreach (InfantRegistry::STATES as $state): ?>
<option value="<?= escape($state) ?>" <?= $filters['estado']===$state ? 'selected' : '' ?>><?= escape($state) ?></option>
<?php endforeach; ?>
</select></label>
</div>
<button type="submit">Buscar</button>
<a class="btn btn-secondary" href="<?= escape(BASE_PATH) ?>/infantes/lote">Limpiar filtros</a>
</form>
<h2>Infantes y matrículas disponibles</h2>
<p class="text-muted">Al abrir la pantalla se muestran hasta 100 matrículas vigentes. Use los filtros para acotar la búsqueda o consultar matrículas anteriores para reactivación.</p>
<p>Matrículas mostradas: <strong><?= count($rows) ?></strong>. <span id="selection-count" role="status" aria-live="polite">0 infantes seleccionados (máximo 100).</span></p>
<form method="post" action="<?= escape(BASE_PATH) ?>/infantes/lote" id="batch">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<label><input type="checkbox" id="all"> Seleccionar todos (una matrícula por infante)</label>
<div style="overflow-x: auto;">
<table><thead><tr><th scope="col">Seleccionar</th><th scope="col">Infante</th><th scope="col">Matrícula / ciclo / estado</th><th scope="col">Salita / turno</th></tr></thead><tbody>
<?php if (!$rows): ?>
<tr><td colspan="4">No se encontraron matrículas con los filtros indicados.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $row): ?>
<tr><td><input type="checkbox" name="miembros[]" value="<?= (int)$row['id_infante'] ?>:<?= (int)$row['id_matricula'] ?>" aria-label="<?= escape('Seleccionar a ' . $row['apellido'] . ', ' . $row['nombre'] . ', matrícula ' . $row['id_matricula']) ?>" data-label="<?= escape($row['apellido'] . ', ' . $row['nombre'] . ' (matrícula ' . $row['id_matricula'] . ')') ?>"></td><td><?= escape($row['apellido'] . ', ' . $row['nombre'] . ' — ' . $row['dni']) ?></td><td><?= (int)$row['id_matricula'] ?> / <?= (int)$row['ciclo_lectivo'] ?> / <?= escape($row['estado_matricula']) ?></td><td><?= escape($row['nombre_espacio'] . ' / ' . $shiftLabel($row['turno'])) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</div>
<h2>Acción en bloque</h2>
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0 1rem;">
<label>Acción en Bloque<select name="accion" required><option value="">Seleccione</option><option value="trasladar">Cambiar de Salita/Turno</option><option value="baja">Dar de Baja en Lote</option><option value="reactivar">Reactivar Matrícula en Sala</option></select></label>
<label>Salita destino<select name="id_espacio"><option value="">Seleccione</option><?php foreach ($spaces as $space): if (!(int)$space['activo']) continue; ?><option value="<?= (int)$space['id_espacio'] ?>"><?= escape($space['nombre_espacio'] . ' / ' . $shiftLabel($space['turno'])) ?></option><?php endforeach; ?></select></label>
<label>Turno destino<select name="turno"><option value="">Seleccione</option><option value="Manana">Mañana</option><option value="Tarde">Tarde</option></select></label>
<label>Nuevo ciclo (solo reactivación)<input name="ciclo" type="number" min="1901" max="2155"></label>
</div>
<label>Motivo de baja (obligatorio para baja; sin datos clínicos)<input name="motivo" maxlength="255"></label>
<p class="text-muted">Traslado: inactiva origen y crea matrícula nueva con mismo ciclo. Reactivación: crea matrícula nueva para el ciclo indicado, sin otra vigente (no exige un año futuro). Las matrículas anteriores y su historia se conservan. Reenviar un lote ya procesado se rechaza sin cambios.</p>
<p id="summary" aria-live="polite" style="padding: 1rem; background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); overflow-wrap: anywhere;">Resumen: 0 seleccionados.</p>
<label><input type="checkbox" name="confirmar" value="1" required> Confirmo la selección, acción y destino del resumen.</label><button type="submit" class="btn-accent">Aplicar lote</button>
</form>
<script>
const form = document.getElementById('batch');
const boxes = [...form.querySelectorAll('[name="miembros[]"]')];
document.getElementById('all').addEventListener('change', event => {
    const seen = new Set();
    boxes.forEach(box => { const id = box.value.split(':')[0]; box.checked = event.target.checked && !seen.has(id); if (box.checked) seen.add(id); });
    form.dispatchEvent(new Event('change'));
});
form.addEventListener('change', event => {
    if (event.target && event.target.name === 'miembros[]' && event.target.checked) {
        const infant = event.target.value.split(':')[0];
        boxes.forEach(box => { if (box !== event.target && box.value.split(':')[0] === infant) box.checked = false; });
    }
    const selected = boxes.filter(box => box.checked);
    const action = form.elements.accion;
    const destination = form.elements.id_espacio;
    const shift = form.elements.turno;
    document.getElementById('selection-count').textContent = selected.length + ' infantes seleccionados (máximo 100).';
    const all = document.getElementById('all');
    const infantCount = new Set(boxes.map(box => box.value.split(':')[0])).size;
    all.checked = infantCount > 0 && selected.length === infantCount;
    all.indeterminate = selected.length > 0 && selected.length < infantCount;
    document.getElementById('summary').textContent = 'Resumen: ' + selected.length + ' seleccionados' + (selected.length ? ': ' + selected.map(box => box.dataset.label).join('; ') : '') + '. Acción: ' + action.options[action.selectedIndex].text + '. Destino: ' + destination.options[destination.selectedIndex].text + '. Turno: ' + shift.options[shift.selectedIndex].text + '. Ciclo: ' + form.elements.ciclo.value;
});
</script>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
