<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Gestión Múltiple de Infantes en Lote</title></head>
<body><main>
<h1>Gestión Múltiple de Infantes en Lote</h1>
<a href="<?= escape(BASE_PATH) ?>/infantes">Volver al padrón</a>
<p>Busque infantes (CU-18). Seleccione una matrícula explícita por infante, hasta 100 infantes. No se procesa parcialmente un lote.</p>
<form method="get" action="<?= escape(BASE_PATH) ?>/infantes/lote">
<?php foreach (['dni'=>'DNI infante','nombre'=>'Nombre o apellido','dni_tutor'=>'DNI tutor','id_espacio'=>'ID salita','turno'=>'Turno (Manana/Tarde)','estado'=>'Estado expediente'] as $key=>$label): ?>
<label><?= escape($label) ?><input name="<?= escape($key) ?>" value="<?= escape($filters[$key]) ?>" maxlength="100"></label>
<?php endforeach; ?><button>Buscar</button>
</form>
<form method="post" action="<?= escape(BASE_PATH) ?>/infantes/lote" id="batch">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<label><input type="checkbox" id="all"> Seleccionar todos</label>
<table><thead><tr><th>Seleccionar</th><th>Infante</th><th>Matrícula / ciclo / estado</th><th>Salita / turno</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?>
<tr><td><input type="checkbox" name="miembros[]" value="<?= (int)$row['id_infante'] ?>:<?= (int)$row['id_matricula'] ?>"></td><td><?= escape($row['apellido'] . ', ' . $row['nombre'] . ' — ' . $row['dni']) ?></td><td><?= (int)$row['id_matricula'] ?> / <?= (int)$row['ciclo_lectivo'] ?> / <?= escape($row['estado_matricula']) ?></td><td><?= escape($row['nombre_espacio'] . ' / ' . $row['turno']) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<label>Acción en Bloque<select name="accion" required><option value="">Seleccione</option><option value="trasladar">Cambiar de Salita/Turno</option><option value="baja">Dar de Baja en Lote</option><option value="reactivar">Reactivar Matrícula en Sala</option></select></label>
<label>Salita destino<select name="id_espacio"><option value="">Seleccione</option><?php foreach ($spaces as $space): if (!(int)$space['activo']) continue; ?><option value="<?= (int)$space['id_espacio'] ?>"><?= escape($space['nombre_espacio'] . ' / ' . $space['turno']) ?></option><?php endforeach; ?></select></label>
<label>Turno destino<select name="turno"><option value="">Seleccione</option><option value="Manana">Mañana</option><option value="Tarde">Tarde</option></select></label>
<label>Nuevo ciclo (solo reactivación)<input name="ciclo" type="number" min="1901" max="2155"></label>
<label>Motivo de baja (obligatorio para baja; sin datos clínicos)<input name="motivo" maxlength="255"></label>
<p>Traslado: inactiva origen y crea matrícula nueva con mismo ciclo. Reactivación: crea matrícula nueva para el ciclo indicado, sin otra vigente (no exige un año futuro). Las matrículas anteriores y su historia se conservan. Reenviar un lote ya procesado se rechaza sin cambios.</p>
<p id="summary" aria-live="polite">Resumen: 0 seleccionados.</p>
<label><input type="checkbox" name="confirmar" value="1" required> Confirmo la selección, acción y destino del resumen.</label><button>Aplicar lote</button>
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
    const selected = boxes.filter(box => box.checked).map(box => box.value);
    const action = form.elements.accion;
    const destination = form.elements.id_espacio;
    document.getElementById('summary').textContent = 'Resumen: ' + selected.length + ' seleccionados [' + selected.join(', ') + ']. Acción: ' + action.options[action.selectedIndex].text + '. Destino: ' + destination.options[destination.selectedIndex].text + '. Turno: ' + form.elements.turno.value + '. Ciclo: ' + form.elements.ciclo.value;
});
</script>
</main></body></html>
