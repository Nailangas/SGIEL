<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tablero de asignaciones — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
</head>
<body>
<main>
    <h1>Tablero de asignación de salas y turnos</h1>
    <nav>
        <a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/personal">Personal</a>
    </nav>

    <?php if ($error !== ''): ?>
        <p role="alert" style="color: red;"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p role="status" style="color: green;"><?= escape($success) ?></p>
    <?php endif; ?>

    <form method="get" action="<?= escape(BASE_PATH) ?>/asignaciones">
        <label>Fecha:
            <input type="date" name="fecha" value="<?= escape($fecha) ?>" required>
        </label>
        <label>Turno:
            <select name="turno">
                <option value="Manana" <?= $turno === 'Manana' ? 'selected' : '' ?>>Mañana</option>
                <option value="Tarde" <?= $turno === 'Tarde' ? 'selected' : '' ?>>Tarde</option>
            </select>
        </label>
        <button type="submit">Ver tablero</button>
    </form>

    <h2>Salitas y talleres (<?= escape($dia_semana ?? 'Fin de semana') ?>, Turno <?= escape($turno) ?>)</h2>

    <table>
        <thead>
            <tr>
                <th>Salita</th>
                <th>Cupo</th>
                <th>Estado de cobertura</th>
                <th>Responsable asignado</th>
                <th>Asignar / Reubicar</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($salitas as $sala): ?>
                <tr>
                    <td><strong><?= escape($sala['nombre_espacio']) ?></strong></td>
                    <td><?= (int)$sala['cupo_maximo'] ?></td>
                    <td>
                        <?php if ($sala['asignacion']): ?>
                            <span style="<?= $sala['asignacion']['estado_cobertura'] === 'Activa' ? 'color: green;' : 'color: orange;' ?>">
                                <?= escape($sala['asignacion']['estado_cobertura']) ?>
                            </span>
                        <?php else: ?>
                            <span style="color: red;">Descubierta</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($sala['asignacion']): ?>
                            <?= escape($sala['asignacion']['apellido'] . ', ' . $sala['asignacion']['nombre']) ?>
                        <?php else: ?>
                            <em>Sin asignar</em>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" action="<?= escape(BASE_PATH) ?>/asignaciones/asignar" style="display:inline;">
                            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                            <input type="hidden" name="id_espacio" value="<?= (int)$sala['id_espacio'] ?>">
                            <input type="hidden" name="fecha" value="<?= escape($fecha) ?>">
                            <input type="hidden" name="turno" value="<?= escape($turno) ?>">
                            <select name="id_auxiliar" required>
                                <option value="">Seleccionar auxiliar...</option>
                                <?php foreach ($auxiliares as $aux): ?>
                                    <option value="<?= (int)$aux['id_auxiliar'] ?>">
                                        <?= escape($aux['apellido'] . ', ' . $aux['nombre']) ?>
                                        <?= $aux['disponible'] === 1 ? ' (Disponible)' : ' (No disponible)' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label style="font-size: 0.85em;">
                                <input type="checkbox" name="forzar" value="1"> Forzar si no está disponible
                            </label>
                            <button type="submit">Asignar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>
</body>
</html>
