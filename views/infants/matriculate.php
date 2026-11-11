<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Matricular Infante — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
</head>
<body>
<main>
    <h1>Matricular Infante en Salita (CU-24)</h1>
    <nav>
        <a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes">Padrón de Infantes</a>
    </nav>

    <?php if ($error !== ''): ?>
        <p role="alert" style="color: red;"><?= escape($error) ?></p>
    <?php endif; ?>

    <?php if ($infante): ?>
        <h2>Infante: <?= escape($infante['apellido'] . ', ' . $infante['nombre']) ?> (DNI <?= escape($infante['dni']) ?>)</h2>
        <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/matricular">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <input type="hidden" name="id_infante" value="<?= (int)$infante['id_infante'] ?>">

            <label>Ciclo Lectivo:
                <input type="number" name="ciclo_lectivo" value="<?= (int)$currentYear ?>" min="2020" max="2035" required>
            </label>

            <label>Salita o Taller:
                <select name="id_espacio" required>
                    <option value="">Seleccione salita...</option>
                    <?php foreach ($spaces as $s): ?>
                        <option value="<?= (int)$s['id_espacio'] ?>">
                            <?= escape($s['nombre_espacio']) ?> (Vacantes libres: <?= (int)$s['cupo_disponible'] ?> de <?= (int)$s['cupo_maximo'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <button type="submit" style="padding: 10px 16px; background: #27ae60; color: white; margin-top: 10px;">
                Confirmar Matrícula Oficial
            </button>
        </form>
    <?php else: ?>
        <p>Seleccione un menor desde el <a href="<?= escape(BASE_PATH) ?>/infantes">Padrón de Infantes</a> para iniciar la matriculación.</p>
    <?php endif; ?>
</main>
</body>
</html>
