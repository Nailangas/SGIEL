<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Toma de Asistencia Diaria — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
</head>
<body>
<main>
    <h1>Toma de Asistencia Diaria en Salita (CU-30)</h1>
    <nav>
        <a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes">Padrón de Infantes</a>
        <a href="<?= escape(BASE_PATH) ?>/comedor">Tablero de Comedor</a>
    </nav>

    <?php if ($error !== ''): ?>
        <p role="alert" style="color: red;"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p role="status" style="color: green; font-weight: bold;"><?= escape($success) ?></p>
    <?php endif; ?>

    <div style="background: #eef2f7; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
        <h2>Salita Asignada: <?= escape($custody['nombre_espacio']) ?> (Turno <?= escape($custody['turno']) ?>)</h2>
        <p><strong>Fecha:</strong> <?= date('Y-m-d') ?> | <strong>Cadena de Custodia:</strong> Asignación directiva Nº <?= (int)$custody['id_asignacion'] ?></p>
    </div>

    <?php if (empty($infants)): ?>
        <p><em>No hay infantes matriculados con estado activo en esta salita.</em></p>
    <?php else: ?>
        <form method="post" action="<?= escape(BASE_PATH) ?>/asistencia/guardar">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <input type="hidden" name="id_asignacion" value="<?= (int)$custody['id_asignacion'] ?>">

            <table>
                <thead>
                    <tr>
                        <th>Infante</th>
                        <th>DNI</th>
                        <th>Alertas Médicas</th>
                        <th>Presentismo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($infants as $inf): ?>
                        <tr>
                            <td><strong><?= escape($inf['apellido'] . ', ' . $inf['nombre']) ?></strong></td>
                            <td><?= escape($inf['dni']) ?></td>
                            <td>
                                <?php if (!empty($inf['alergias'])): ?>
                                    <?php foreach ($inf['alergias'] as $al): ?>
                                        <span style="background: #ffcccc; color: #900; padding: 2px 6px; border-radius: 3px; font-size: 0.85em; font-weight: bold; display: inline-block; margin: 2px;">
                                            ⚠ <?= escape($al['alergeno_prohibido']) ?>: Dieta <?= escape($al['dieta_sustituta']) ?>
                                        </span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span style="color: #666; font-size: 0.85em;">Sin restricciones</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php $actual = $inf['estado_presentismo'] ?? 'Presente'; ?>
                                <label style="margin-right: 10px;">
                                    <input type="radio" name="asistencia[<?= (int)$inf['id_matricula'] ?>]" value="Presente" <?= $actual === 'Presente' ? 'checked' : '' ?>> Presente
                                </label>
                                <label style="margin-right: 10px;">
                                    <input type="radio" name="asistencia[<?= (int)$inf['id_matricula'] ?>]" value="Ausente" <?= $actual === 'Ausente' ? 'checked' : '' ?>> Ausente
                                </label>
                                <label>
                                    <input type="radio" name="asistencia[<?= (int)$inf['id_matricula'] ?>]" value="Justificado" <?= $actual === 'Justificado' ? 'checked' : '' ?>> Justificado
                                </label>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <button type="submit" style="padding: 12px 20px; font-size: 1.1em; background: #27ae60; color: white; margin-top: 15px; cursor: pointer;">
                Guardar Asistencia y Sincronizar Comedor (CU-36)
            </button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
