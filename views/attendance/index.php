<?php
$pageHeading = 'Control y Toma de Asistencia Diaria (CU-30)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>

    <?php if ($error !== ''): ?>
        <p role="alert"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success"><?= escape($success) ?></p>
    <?php endif; ?>

    <?php if (!empty($spacesOverview) && ($userRole ?? '') === 'SuperAdmin'): ?>
    <section style="margin-bottom: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
            <h2 style="margin: 0;"><i class="fa-solid fa-chalkboard-user mr-1"></i> Tablero General de Salitas y Custodia (Hoy)</h2>
            <span class="badge badge-purple"><i class="fa-solid fa-crown mr-1"></i> Modo Dirección General</span>
        </div>
        <p style="color: var(--text-muted); font-size: 0.88rem; margin: 0 0 1rem;">
            Seleccione un turno y una salita para ver su matrícula. Guardar asistencia requiere una custodia activa previamente asignada por Dirección.
        </p>

        <form method="get" action="<?= escape(BASE_PATH) ?>/asistencia" style="margin-bottom: 1rem;">
            <label for="attendance-shift">Turno</label>
            <select id="attendance-shift" name="turno" onchange="this.form.elements.id_espacio.disabled = true; this.form.submit();">
                <?php foreach (['Manana' => 'Mañana', 'Tarde' => 'Tarde'] as $value => $label): ?>
                    <option value="<?= escape($value) ?>" <?= ($selectedShift ?? null) === $value ? 'selected' : '' ?>><?= escape($label) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="attendance-space">Salita</label>
            <select id="attendance-space" name="id_espacio" onchange="this.form.submit();">
                <option value="">Seleccione una salita</option>
                <?php foreach ($spacesOverview as $space): ?>
                    <?php if ($space['turno'] !== ($selectedShift ?? null)) continue; ?>
                    <option value="<?= (int)$space['id_espacio'] ?>" <?= ($selectedSpaceId ?? null) === (int)$space['id_espacio'] ? 'selected' : '' ?>><?= escape($space['nombre_espacio']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary">Ver grilla</button>
        </form>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
            <?php foreach ($spacesOverview as $sp): ?>
                <?php $isSelected = ($selectedSpaceId ?? null) === (int)$sp['id_espacio']; ?>
                <div style="background: var(--surface); border: 2px solid <?= $isSelected ? 'var(--primary)' : 'var(--border)' ?>; border-radius: var(--radius); padding: 1.25rem; box-shadow: <?= $isSelected ? 'var(--shadow)' : 'var(--shadow-sm)' ?>; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                            <span class="badge" style="background: var(--primary-light); color: var(--primary); font-weight: 700;">
                                Turno <?= escape($sp['turno'] === 'Manana' ? 'Mañana' : $sp['turno']) ?>
                            </span>
                            <?php if ($sp['asignacion']): ?>
                                <span class="badge badge-success"><i class="fa-solid fa-check mr-1"></i> Custodia Activa</span>
                            <?php else: ?>
                                <span class="badge-alert animate-pulse"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Descubierta</span>
                            <?php endif; ?>
                        </div>

                        <h3 style="margin: 0.35rem 0 0.5rem; font-size: 1.15rem; color: var(--primary);"><?= escape($sp['nombre_espacio']) ?></h3>

                        <p style="margin: 0 0 0.4rem; font-size: 0.85rem; color: var(--text);">
                            <strong>Auxiliar a cargo:</strong>
                            <?php if ($sp['asignacion']): ?>
                                <?= escape($sp['asignacion']['apellido'] . ', ' . $sp['asignacion']['nombre']) ?>
                            <?php else: ?>
                                <em class="text-muted">Sin auxiliar asignado</em>
                            <?php endif; ?>
                        </p>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin: 0.75rem 0; font-size: 0.82rem; background: var(--surface-alt); padding: 0.5rem 0.75rem; border-radius: var(--radius-sm);">
                            <div>Matrícula: <strong><?= $sp['total_matriculados'] ?></strong></div>
                            <div>Presentes: <strong style="color: var(--success);"><?= $sp['presentes'] ?></strong></div>
                            <div>Ausentes: <strong style="color: var(--danger);"><?= $sp['ausentes'] ?></strong></div>
                            <?php if ($sp['alergicos'] > 0): ?>
                                <div style="color: var(--danger); font-weight: 700;"><i class="fa-solid fa-shield-virus mr-1"></i> Alergias: <?= $sp['alergicos'] ?></div>
                            <?php else: ?>
                                <div class="text-muted">Sin alergias</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="margin-top: 0.75rem;">
                        <a href="<?= escape(BASE_PATH) ?>/asistencia?id_espacio=<?= (int)$sp['id_espacio'] ?>&amp;turno=<?= escape($sp['turno']) ?>" class="btn <?= $isSelected ? 'btn-accent' : 'btn-secondary' ?>" style="width: 100%; text-decoration: none; padding: 0.5rem 0.75rem; font-size: 0.85rem;">
                            <?= $isSelected ? '✓ Sala en Vista de Lista' : '📋 Tomar / Ver Asistencia' ?>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($rosterSpace): ?>
    <div style="background: var(--surface-alt); padding: 1.25rem; border-radius: var(--radius); margin-bottom: 1.5rem; border: 1.5px solid var(--border);">
        <h2 style="margin: 0 0 0.4rem; color: var(--accent);"><i class="fa-solid fa-clipboard-user mr-1"></i> Planilla de Asistencia: <?= escape($rosterSpace['nombre_espacio']) ?> (Turno <?= escape($rosterSpace['turno'] === 'Manana' ? 'Mañana' : $rosterSpace['turno']) ?>)</h2>
        <p style="margin: 0; color: var(--text-muted); font-size: 0.9rem;"><strong>Fecha:</strong> <?= date('Y-m-d') ?>
            <?php if ($custody): ?>
                &bull; <strong>Cadena de Custodia:</strong> Asignación directiva Nº <?= (int)$custody['id_asignacion'] ?>
            <?php else: ?>
                &bull; Solo consulta: aún no hay custodia activa para esta salita y turno. Dirección debe asignar una custodia antes de guardar asistencia.
            <?php endif; ?>
        </p>
    </div>
    <?php endif; ?>

    <?php if (!$rosterSpace): ?>
        <p><em>No hay salitas activas disponibles para el turno seleccionado.</em></p>
    <?php elseif (empty($infants)): ?>
        <p><em>No hay infantes matriculados con estado activo en esta salita.</em></p>
    <?php else: ?>
        <?php if ($custody): ?>
        <form method="post" action="<?= escape(BASE_PATH) ?>/asistencia/guardar">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <input type="hidden" name="id_asignacion" value="<?= (int)$custody['id_asignacion'] ?>">
        <?php endif; ?>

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
                                <?php if (!$custody): ?>
                                    <?= escape($inf['estado_presentismo'] ?? 'Sin registrar') ?>
                                <?php else: ?>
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
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php if ($custody): ?>
            <button type="submit" class="btn btn-accent" style="padding: 12px 24px; font-size: 1.05rem; margin-top: 15px; background-color: #4A235A; color: #ffffff; font-weight: 700; border: none; border-radius: var(--radius); cursor: pointer;">
                <i class="fa-solid fa-check-double mr-1"></i> Guardar Asistencia y Sincronizar Comedor (CU-36)
            </button>
        </form>
        <?php endif; ?>
    <?php endif; ?>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
