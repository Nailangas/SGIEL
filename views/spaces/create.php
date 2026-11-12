<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Salas y talleres — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
</head>
<body>
<main>
    <h1>Salas y talleres</h1>
    <nav><a href="<?= escape(BASE_PATH) ?>/">Inicio</a></nav>
    <p>Total de espacios: <?= count($spaces) ?></p>
    <table>
        <thead><tr><th>Nombre</th><th>Tipo</th><th>Turno</th><th>Cupo máximo</th><th>Cupo disponible</th></tr></thead>
        <tbody>
        <?php foreach ($spaces as $space): ?>
            <tr>
                <td><?= escape($space['nombre_espacio']) ?></td>
                <td><?= escape($space['tipo_espacio']) ?></td>
                <td><?= escape($space['turno'] === 'Manana' ? 'Mañana' : $space['turno']) ?></td>
                <td><?= escape((string) $space['cupo_maximo']) ?></td>
                <td><?= escape((string) $space['cupo_disponible']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <h2>Registrar sala o taller</h2>
    <form method="post" action="<?= escape(BASE_PATH) ?>/salas/alta">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <label>Nombre <input name="nombre" maxlength="80" pattern="[^\x00-\x1F\x7F]+" required></label>
        <label>Tipo <select name="tipo" required>
            <option value="">Seleccionar</option>
            <option value="Salita Maternal">Salita Maternal</option>
            <option value="Taller Apoyo Escolar">Apoyo Escolar</option>
            <option value="Taller Comunitario">Taller Comunitario</option>
        </select></label>
        <label>Turno <select name="turno" required>
            <option value="">Seleccionar</option><option value="Manana">Mañana</option><option value="Tarde">Tarde</option>
        </select></label>
        <label>Cupo máximo <input name="cupo" type="number" min="1" max="2147483647" step="1" required></label>
        <button>Registrar</button>
    </form>
</main>
</body>
</html>
