<?php
$pageHeading = 'Regularización de Jornadas Inconclusas (RN-03)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>

    <?php if ($error !== ''): ?>
        <p role="alert"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success"><?= escape($success) ?></p>
    <?php endif; ?>

    <div style="background: var(--surface-alt); padding: 1rem 1.25rem; border-radius: var(--radius); margin-bottom: 1.5rem; border: 1.5px solid var(--border);">
        <p style="margin: 0; color: var(--text-muted); font-size: 0.9rem;">
            <i class="fa-solid fa-triangle-exclamation text-amber mr-1"></i>
            Las jornadas sin marca de salida a las 23:59 hs pasan automáticamente a estado <strong>Inconclusa</strong> y bloquean la liquidación semanal del voluntario hasta que sean regularizadas con justificación obligatoria.
        </p>
    </div>

    <form method="get" action="<?= escape(BASE_PATH) ?>/jornadas/inconclusas">
        <label for="jornada-search">Buscar por DNI, nombre o apellido</label>
        <input id="jornada-search" type="search" name="q" value="<?= escape($search) ?>">
        <button type="submit">Buscar</button>
        <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas">Ver todas</a>
        <p>Coincidencia literal parcial. Solo se muestran jornadas inconclusas, incluso de colaboradores inactivos.</p>
    </form>

    <?php if (empty($inconclusas)): ?>
        <p><em><?= $search !== '' ? 'No hay jornadas inconclusas que coincidan con la búsqueda.' : 'No hay jornadas inconclusas pendientes de resolución.' ?></em></p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Colaborador</th>
                    <th>DNI</th>
                    <th>Función</th>
                    <th>Hora Entrada</th>
                    <th>Turno asignado</th>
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
                        <td><?= escape($j['turno_asignado'] ?? 'Desconocido (sin registro histórico vinculado)') ?></td>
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

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
