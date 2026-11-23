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

    <div style="background: var(--surface-alt); padding: 1rem 1.25rem; border-radius: var(--radius-lg); margin-bottom: 1.5rem; border: 1px solid var(--border); box-shadow: var(--shadow);">
        <p style="margin: 0; color: var(--text-muted); font-size: 0.9rem; font-weight: 500;">
            <i class="fa-solid fa-triangle-exclamation text-amber mr-1"></i>
            Las jornadas sin marca de salida a las 23:59 hs pasan automáticamente a estado <strong>Inconclusa</strong> y bloquean la liquidación semanal del voluntario hasta que sean regularizadas con justificación obligatoria.
        </p>
    </div>

    <div class="card" style="margin-bottom: 1.5rem; background: var(--surface); padding: 1.25rem 1.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
        <form method="get" action="<?= escape(BASE_PATH) ?>/jornadas/inconclusas">
            <label for="jornada-search" style="font-weight: 700; font-size: 0.9rem; color: var(--text);">Buscar por DNI, nombre o apellido</label>
            <div style="display: flex; gap: 0.6rem; flex-wrap: wrap; margin-top: 0.35rem; align-items: center;">
                <input id="jornada-search" type="search" name="q" value="<?= escape($search) ?>" placeholder="Ingresá DNI, nombre o apellido..." style="flex: 1; min-width: 220px; margin: 0; border-radius: 10px;">
                <button type="submit" class="btn btn-primary" style="background-color: var(--primary); border-radius: 12px;"><i class="fa-solid fa-magnifying-glass mr-1"></i> Buscar</button>
                <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas" class="btn btn-secondary" style="border-radius: 12px;">Ver todas</a>
            </div>
            <p style="margin-top: 0.5rem; margin-bottom: 0; font-size: 0.82rem; color: var(--text-muted); font-weight: 500;"><i class="fa-solid fa-circle-info mr-1"></i> Coincidencia literal parcial. Solo se muestran jornadas inconclusas, incluso de colaboradores inactivos.</p>
        </form>
    </div>

    <?php if (empty($inconclusas)): ?>
        <div class="card" style="padding: 2rem; text-align: center; color: var(--text-muted); background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
            <p style="margin: 0;"><em><?= $search !== '' ? 'No hay jornadas inconclusas que coincidan con la búsqueda.' : 'No hay jornadas inconclusas pendientes de resolución.' ?></em></p>
        </div>
    <?php else: ?>
        <div class="card" style="padding: 0; overflow-x: auto; background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow); margin-bottom: 1.5rem;">
            <table style="width: 100%; border-collapse: collapse; margin: 0;">
                <thead>
                    <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">Fecha</th>
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">Colaborador</th>
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">DNI</th>
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">Función</th>
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">Hora Entrada</th>
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">Turno asignado</th>
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inconclusas as $j): ?>
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 0.65rem 0.85rem; font-weight: 600; white-space: nowrap;" data-iso="<?= escape($j['fecha']) ?>" title="<?= escape($j['fecha']) ?>"><?= escape(format_date_ar($j['fecha'])) ?></td>
                            <td style="padding: 0.65rem 0.85rem;"><?= escape($j['apellido'] . ', ' . $j['nombre']) ?></td>
                            <td style="padding: 0.65rem 0.85rem; font-family: monospace;"><?= escape($j['dni']) ?></td>
                            <td style="padding: 0.65rem 0.85rem;"><?= escape($j['funcion_operativa']) ?></td>
                            <td style="padding: 0.65rem 0.85rem;"><?= escape(substr($j['hora_entrada'], 0, 5)) ?> hs</td>
                            <td style="padding: 0.65rem 0.85rem;"><?= escape($j['turno_asignado'] ?? 'Desconocido (sin registro histórico vinculado)') ?></td>
                            <td style="padding: 0.65rem 0.85rem;">
                                <form method="post" action="<?= escape(BASE_PATH) ?>/jornadas/regularizar" style="margin: 0; display: flex; flex-direction: column; gap: 0.35rem;">
                                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                                    <input type="hidden" name="id_jornada" value="<?= (int)$j['id_jornada'] ?>">
                                    <label style="display:inline-block; font-size: 0.85em; font-weight: 500; margin: 0;">
                                        Salida real:
                                        <input type="time" name="hora_salida" style="padding: 4px 6px; border-radius: var(--radius-sm); border: 1px solid var(--border);">
                                    </label>
                                    <label style="display:inline-block; font-size: 0.85em; font-weight: 500; margin: 0;">
                                        Justificación:
                                        <input type="text" name="justificacion" placeholder="Motivo de ajuste/anulación" maxlength="255" required style="padding: 4px 6px; border-radius: var(--radius-sm); border: 1px solid var(--border);">
                                    </label>
                                    <button type="submit" class="btn btn-accent" style="padding: 5px 12px; font-size: 0.85rem; background-color: var(--accent); color: #ffffff; align-self: flex-start; margin-top: 0.25rem;">Regularizar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
