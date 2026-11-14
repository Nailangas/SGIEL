<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jornadas Inconclusas — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
</head>
<body>
<main>
    <h1>Regularización de Jornadas Inconclusas</h1>
    <nav>
        <a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/personal">Personal</a>
        <a href="<?= escape(BASE_PATH) ?>/asignaciones">Asignaciones</a>
    </nav>

    <?php if ($error !== ''): ?>
        <p role="alert" style="color: red;"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p role="status" style="color: green;"><?= escape($success) ?></p>
    <?php endif; ?>

    <p>Las jornadas sin marca de salida bloquean la liquidación semanal del voluntario hasta que sean regularizadas o anuladas con justificación obligatoria.</p>

    <?php if (empty($inconclusas)): ?>
        <p><em>No hay jornadas inconclusas pendientes de resolución.</em></p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Colaborador</th>
                    <th>DNI</th>
                    <th>Función</th>
                    <th>Hora Entrada</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inconclusas as $j): ?>
                    <tr>
                        <td><?= escape($j['fecha']) ?></td>
                        <td><?= escape($j['apellido'] . ', ' . $j['nombre']) ?></td>
                        <td><?= escape($j['dni']) ?></td>
                        <td><?= escape($j['funcion_operativa']) ?></td>
                        <td><?= escape(substr($j['hora_entrada'], 0, 5)) ?> hs</td>
                        <td>
                            <form method="post" action="<?= escape(BASE_PATH) ?>/jornadas/regularizar">
                                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                                <input type="hidden" name="id_jornada" value="<?= (int)$j['id_jornada'] ?>">
                                <label style="display:inline-block; font-size: 0.9em;">
                                    Salida real:
                                    <input type="time" name="hora_salida" style="padding: 4px;">
                                </label>
                                <label style="display:inline-block; font-size: 0.9em;">
                                    Justificación:
                                    <input type="text" name="justificacion" placeholder="Motivo de ajuste/anulación" maxlength="255" required style="padding: 4px;">
                                </label>
                                <button type="submit" style="padding: 4px 8px;">Regularizar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>
</body>
</html>
