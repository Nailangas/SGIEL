<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tutores responsables — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
</head>
<body>
<main>
    <h1>Tutores responsables</h1>
    <nav><a href="<?= escape(BASE_PATH) ?>/infantes">Infantes</a></nav>
    <form method="get" action="<?= escape(BASE_PATH) ?>/tutores/alta">
        <label>Buscar por DNI <input name="dni" maxlength="15" value="<?= escape($dni) ?>"></label>
        <button>Buscar</button>
    </form>
    <p>Total de tutores encontrados: <?= count($tutors) ?></p>
    <table>
        <thead>
            <tr><th>DNI</th><th>Nombre</th><th>Parentesco</th><th>WhatsApp</th><th>Domicilio</th></tr>
        </thead>
        <tbody>
        <?php foreach ($tutors as $tutor): ?>
            <tr>
                <td><?= escape($tutor['dni']) ?></td>
                <td><?= escape($tutor['apellido'] . ', ' . $tutor['nombre']) ?></td>
                <td><?= escape($tutor['parentesco']) ?></td>
                <td><?= escape($tutor['telefono_whatsapp']) ?></td>
                <td><?= escape($tutor['domicilio_barrio']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <h2>Registrar tutor responsable</h2>
    <form method="post" action="<?= escape(BASE_PATH) ?>/tutores/alta">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <label>DNI <input name="dni" maxlength="15" required></label>
        <label>Nombre <input name="nombre" maxlength="80" required></label>
        <label>Apellido <input name="apellido" maxlength="80" required></label>
        <label>Parentesco <input name="parentesco" maxlength="40" required></label>
        <label>WhatsApp <input name="telefono_whatsapp" maxlength="25" required></label>
        <label>Domicilio o barrio <input name="domicilio_barrio" maxlength="150" required></label>
        <button>Registrar</button>
    </form>
</main>
</body>
</html>
