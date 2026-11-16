<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modificar tutor — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
</head>
<body>
<main>
    <h1>Modificar tutor responsable</h1>
    <nav><a href="<?= escape(BASE_PATH) ?>/tutores/alta">Tutores</a></nav>
    <form method="post" action="<?= escape(BASE_PATH) ?>/tutores/editar">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= escape((string) $row['id_tutor']) ?>">
        <?php foreach (['dni' => ['DNI', 8], 'nombre' => ['Nombre', 80], 'apellido' => ['Apellido', 80], 'parentesco' => ['Parentesco', 40], 'telefono_whatsapp' => ['WhatsApp', 25], 'domicilio_barrio' => ['Domicilio o barrio', 150]] as $field => [$label, $max]): ?>
            <label><?= escape($label) ?> <input type="text" <?= $field === 'dni' ? 'inputmode="numeric" pattern="[0-9]{8}" minlength="8" title="El DNI debe contener exactamente 8 dígitos."' : '' ?> name="<?= escape($field) ?>" maxlength="<?= $max ?>" value="<?= escape($row[$field]) ?>" required></label>
        <?php endforeach; ?>
        <button>Guardar</button>
    </form>
</main>
</body>
</html>
