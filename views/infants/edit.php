<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Modificar infante — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
    <h1>Modificar datos de infante</h1>
    <a href="<?= escape(BASE_PATH) ?>/infantes">Buscar infante</a>
    <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/editar">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int) $row['id_infante'] ?>">
        <label>DNI <input type="text" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." required value="<?= escape($row['dni']) ?>"></label>
        <label>Nombre <input name="nombre" required maxlength="80" value="<?= escape($row['nombre']) ?>"></label>
        <label>Apellido <input name="apellido" required maxlength="80" value="<?= escape($row['apellido']) ?>"></label>
        <label>Fecha de nacimiento <input type="date" name="fecha_nacimiento" max="<?= escape(InfantBirthDate::today()) ?>" required value="<?= escape($row['fecha_nacimiento']) ?>"></label>
        <label>Escuela contraturno <input name="escuela_contra_turno" maxlength="100" value="<?= escape($row['escuela_contra_turno'] ?? '') ?>"></label>
        <label>Tutor responsable <select name="id_tutor" required>
            <?php foreach ($tutors as $tutor): ?>
                <option value="<?= (int) $tutor['id_tutor'] ?>" <?= (int) $tutor['id_tutor'] === (int) $row['id_tutor'] ? 'selected' : '' ?>><?= escape($tutor['apellido'] . ', ' . $tutor['nombre'] . ' (DNI ' . $tutor['dni'] . ')') ?></option>
            <?php endforeach; ?>
        </select></label>
        <button type="submit">Guardar</button>
    </form>
</main></body></html>
