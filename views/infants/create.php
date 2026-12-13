<?php
$old = $old ?? [];
$value = static fn(string $field, string $default = ''): string => escape((string)($old[$field] ?? $default));
$pageHeading = 'Registrar Nuevo Infante y Matrícula';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>

<div style="margin-bottom: 1rem;">
    <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn btn-secondary">&larr; Volver al padrón de infantes</a>
</div>

<?php if (!empty($error)): ?>
    <p role="alert"><?= escape($error) ?></p>
<?php endif; ?>

<p id="dni-display-help">El DNI tiene 8 dígitos; los puntos son solo visuales.</p>
<script src="<?= escape(BASE_PATH) ?>/public/js/dni-display.js"></script>
<form method="post" action="<?= escape(BASE_PATH) ?>/infantes/alta" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">

    <!-- 1. DATOS DEL INFANTE -->
    <fieldset style="border: 1.5px solid var(--border); border-radius: var(--radius); padding: 1.25rem; margin-bottom: 1.5rem; background: var(--surface);">
        <legend style="font-weight: 700; color: var(--primary); padding: 0 0.5rem; font-size: 1.05rem;">
            👶 1. Datos del Niño / Niña <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre alta y matrícula de infante"></i><span class="sgiel-tooltip-content">Registra al infante, su tutor responsable y la matrícula inicial (si la salita tiene cupo disponible; caso contrario podés inscribirlo en lista de espera FIFO).</span></span>
        </legend>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
            <label>DNI del Infante:
                <input type="text" name="dni" data-dni-display aria-describedby="dni-display-help" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="Sin puntos" value="<?= $value('dni') ?>" required>
            </label>
            <label>Nombres:
                <input type="text" name="nombre" maxlength="80" placeholder="Ej: Mateo" value="<?= $value('nombre') ?>" required>
            </label>
            <label>Apellidos:
                <input type="text" name="apellido" maxlength="80" placeholder="Ej: González" value="<?= $value('apellido') ?>" required>
            </label>
            <label>Fecha de Nacimiento:
                <input type="date" name="fecha_nacimiento" max="<?= escape(InfantBirthDate::today()) ?>" value="<?= $value('fecha_nacimiento') ?>" required>
            </label>
            <label>Escuela contraturno (opcional):
                <input type="text" name="escuela_contra_turno" maxlength="100" value="<?= $value('escuela_contra_turno') ?>">
            </label>
        </div>
    </fieldset>

    <!-- 2. VINCULACIÓN DE TUTOR RESPONSABLE -->
    <fieldset style="border: 1.5px solid var(--border); border-radius: var(--radius); padding: 1.25rem; margin-bottom: 1.5rem; background: var(--surface);">
        <legend style="font-weight: 700; color: var(--accent); padding: 0 0 0.5rem; font-size: 1.05rem;">
            👥 2. Tutor Responsable
        </legend>
        
        <label>Seleccionar Tutor ya Registrado:
            <select name="id_tutor" id="select-tutor" onchange="toggleTutorNew(this.value)">
                <option value="">-- Cargar un Tutor Nuevo a continuación --</option>
                <?php foreach ($tutors as $t): ?>
                    <option value="<?= (int)$t['id_tutor'] ?>" <?= (string)($old['id_tutor'] ?? '') === (string)$t['id_tutor'] ? 'selected' : '' ?>>
                        <?= escape($t['apellido'] . ', ' . $t['nombre']) ?> (DNI <?= escape($t['dni']) ?> — <?= escape($t['parentesco']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div id="box-new-tutor" style="margin-top: 1rem; padding-top: 1rem; border-top: 1px dashed var(--border);">
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.75rem;">
                <em>Seleccione un tutor por nombre y DNI en la lista superior, o complete todos los siguientes datos para crear uno nuevo:</em>
            </p>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                <label>DNI del Tutor:
                    <input type="text" name="tutor_dni" data-dni-display aria-describedby="dni-display-help" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="DNI del padre/madre" value="<?= $value('tutor_dni') ?>" required>
                </label>
                <label>Nombre del Tutor:
                    <input type="text" name="tutor_nombre" maxlength="80" value="<?= $value('tutor_nombre') ?>" required>
                </label>
                <label>Apellido del Tutor:
                    <input type="text" name="tutor_apellido" maxlength="80" value="<?= $value('tutor_apellido') ?>" required>
                </label>
                <label>Parentesco:
                    <select name="tutor_parentesco">
                        <?php foreach (['Madre', 'Padre', 'Tutor Legal', 'Abuelo/a', 'Tío/a'] as $parentesco): ?>
                            <option value="<?= escape($parentesco) ?>" <?= ($old['tutor_parentesco'] ?? 'Madre') === $parentesco ? 'selected' : '' ?>><?= escape($parentesco) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Teléfono WhatsApp:
                    <input type="tel" name="tutor_telefono" maxlength="25" placeholder="Ej: 3764..." value="<?= $value('tutor_telefono') ?>" required>
                </label>
                <label>Correo electrónico (opcional):
                    <input type="email" name="tutor_email" maxlength="120" placeholder="tutor@correo.com" value="<?= $value('tutor_email') ?>">
                </label>
                <label>Domicilio o Barrio:
                    <input type="text" name="tutor_domicilio" maxlength="150" value="<?= $value('tutor_domicilio', 'Barrio A-4') ?>" required>
                </label>
            </div>
        </div>
    </fieldset>

    <!-- 3. ASIGNACIÓN DE SALITA Y MATRICULACIÓN -->
    <fieldset style="border: 1.5px solid var(--border); border-radius: var(--radius); padding: 1.25rem; margin-bottom: 1.5rem; background: var(--surface);">
        <legend style="font-weight: 700; color: var(--primary); padding: 0 0.5rem; font-size: 1.05rem;">
            🏫 3. Asignación de Sala y Matrícula (Opcional en el alta)
        </legend>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
            <label>Salita o Taller Maternal:
                <select name="id_espacio">
                    <option value="">-- Dejar sin asignar por ahora --</option>
                    <?php foreach ($spaces as $s): ?>
                        <option value="<?= (int)$s['id_espacio'] ?>" <?= (int)$s['cupo_disponible'] < 1 ? 'disabled' : '' ?> <?= (string)($old['id_espacio'] ?? '') === (string)$s['id_espacio'] ? 'selected' : '' ?>>
                            <?= escape($s['nombre_espacio']) ?> (Turno <?= escape($s['turno'] === 'Manana' ? 'Mañana' : (string)$s['turno']) ?> — Vacantes: <?= (int)$s['cupo_disponible'] ?>/<?= (int)$s['cupo_maximo'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Ciclo Lectivo:
                <input type="number" name="ciclo_lectivo" value="<?= $value('ciclo_lectivo', (string)$currentYear) ?>" min="2020" max="2035">
            </label>
        </div>
        <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0.5rem 0 0;">
            Al confirmar el alta, se crea automáticamente la Ficha Médica inicial del menor para el seguimiento de vacunas y controles de salud.
        </p>
    </fieldset>

    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
        <button type="submit" class="btn btn-accent" style="margin: 0; padding: 12px 24px; font-size: 1.05rem;">
            <i class="fa-solid fa-save mr-1"></i> Confirmar Alta del Infante y Expediente
        </button>
        <a href="<?= escape(BASE_PATH) ?>/tutores/alta" class="btn btn-secondary" style="margin: 0; padding: 10px 18px; text-decoration: none;">
            <i class="fa-solid fa-user-plus mr-1"></i> Gestionar Tutores
        </a>
        <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn btn-secondary" style="margin: 0; padding: 10px 18px; text-decoration: none;">
            Cancelar
        </a>
    </div>
</form>

<script>
function toggleTutorNew(val) {
    var box = document.getElementById('box-new-tutor');
    var existing = val !== '';
    box.hidden = existing;
    box.querySelectorAll('input, select').forEach(function (input) {
        input.disabled = existing;
    });
}
toggleTutorNew(document.getElementById('select-tutor').value);
</script>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
