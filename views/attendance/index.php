<?php
$pageHeading = 'Control y Toma de Asistencia Diaria';
$extraStylesheet = '/public/attendance-ui.css';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>

    <div class="attendance-ui">
    <?php if ($error !== ''): ?>
        <p role="alert"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success"><?= escape($success) ?></p>
    <?php endif; ?>

    <div style="display: flex; justify-content: flex-end; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1rem;">
        <?php if (($userRole ?? '') === 'SuperAdmin'): ?>
            <a href="<?= escape(BASE_PATH) ?>/comedor" class="btn btn-secondary" style="margin: 0; padding: 0.42rem 0.85rem; font-size: 0.82rem; font-weight: 700; text-decoration: none;"><i class="fa-solid fa-utensils mr-1"></i> Tablero de Comedor</a>
            <a href="<?= escape(BASE_PATH) ?>/asignaciones" class="btn btn-secondary" style="margin: 0; padding: 0.42rem 0.85rem; font-size: 0.82rem; font-weight: 700; text-decoration: none;"><i class="fa-solid fa-clipboard-list mr-1"></i> Custodia y Salas</a>
        <?php else: ?>
            <a href="<?= escape(BASE_PATH) ?>/salud-preventiva" class="btn btn-secondary" style="margin: 0; padding: 0.42rem 0.85rem; font-size: 0.82rem; font-weight: 700; text-decoration: none;"><i class="fa-solid fa-heart-pulse mr-1"></i> Salud Preventiva</a>
        <?php endif; ?>
    </div>

    <?php if (!empty($spacesOverview) && ($userRole ?? '') !== 'SuperAdmin'): ?>
    <nav aria-label="Consultar otras salas">
        <?php foreach ($spacesOverview as $space): ?>
            <a href="<?= escape(BASE_PATH) ?>/asistencia?id_espacio=<?= (int)$space['id_espacio'] ?>&amp;turno=<?= escape($space['turno']) ?>"><?= escape($space['nombre_espacio']) ?> — <?= escape($space['turno']) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <?php if (!empty($spacesOverview) && ($userRole ?? '') === 'SuperAdmin'): ?>
    <section style="margin-bottom: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
            <h2 style="margin: 0;"><i class="fa-solid fa-chalkboard-user mr-1"></i> Tablero General de Salitas y Custodia (Hoy) <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre asistencia y retiros"></i><span class="sgiel-tooltip-content">Registrá Presente/Ausente/Justificado con custodia activa ex-ante. También podés registrar retiros anticipados y sincronizar el comedor.</span></span></h2>
            <span class="badge badge-purple"><i class="fa-solid fa-crown mr-1"></i> Modo Dirección General</span>
        </div>
        <p style="color: var(--text-muted); font-size: 0.88rem; margin: 0 0 1rem;">
            Seleccione un turno y una salita para ver su matrícula. Guardar asistencia requiere una custodia activa previamente asignada por Dirección.
        </p>

        <form class="attendance-filters" method="get" action="<?= escape(BASE_PATH) ?>/asistencia" style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; align-items: end; margin-bottom: 1.25rem; background: var(--surface); border: 1px solid var(--border); padding: 1rem 1.25rem; border-radius: var(--radius-lg);">
            <label for="attendance-shift" style="margin: 0; font-weight: 700;">Turno
                <select id="attendance-shift" name="turno" class="form-control" style="margin: 0.3rem 0 0;" onchange="this.form.elements.id_espacio.disabled = true; this.form.submit();">
                    <?php foreach (['Manana' => 'Mañana', 'Tarde' => 'Tarde'] as $value => $label): ?>
                        <option value="<?= escape($value) ?>" <?= ($selectedShift ?? null) === $value ? 'selected' : '' ?>><?= escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label for="attendance-space" style="margin: 0; font-weight: 700;">Salita
                <select id="attendance-space" name="id_espacio" class="form-control" style="margin: 0.3rem 0 0;" onchange="this.form.submit();">
                    <option value="">Seleccione una salita</option>
                    <?php foreach ($spacesOverview as $space): ?>
                        <?php if ($space['turno'] !== ($selectedShift ?? null)) continue; ?>
                        <option value="<?= (int)$space['id_espacio'] ?>" <?= ($selectedSpaceId ?? null) === (int)$space['id_espacio'] ? 'selected' : '' ?>><?= escape($space['nombre_espacio']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn btn-secondary" style="margin: 0; width: 100%; height: 42px;">Ver grilla</button>
        </form>

        <div class="attendance-spaces" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
            <?php foreach ($spacesOverview as $sp): ?>
                <?php $isSelected = ($selectedSpaceId ?? null) === (int)$sp['id_espacio']; ?>
                <div style="background: var(--surface); border: 2px solid <?= $isSelected ? 'var(--primary)' : 'var(--border)' ?>; border-radius: var(--radius-lg); padding: 1.25rem 1.5rem; box-shadow: <?= $isSelected ? 'var(--shadow-lg)' : 'var(--shadow)' ?>; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s ease;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                            <span class="badge" style="background: var(--primary-light); color: var(--primary); font-weight: 800; border-radius: 9999px; border: 1px solid #c7e1ce;">
                                Turno <?= escape($sp['turno'] === 'Manana' ? 'Mañana' : $sp['turno']) ?>
                            </span>
                            <?php if ($sp['asignacion']): ?>
                                <span class="badge badge-success" style="border-radius: 9999px;"><i class="fa-solid fa-check mr-1"></i> Custodia Activa</span>
                            <?php else: ?>
                                <span class="badge-alert animate-pulse" style="border-radius: 9999px;"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Descubierta</span>
                            <?php endif; ?>
                        </div>

                        <h3 style="margin: 0.35rem 0 0.5rem; font-size: 1.2rem; font-weight: 800; color: var(--primary);"><?= escape($sp['nombre_espacio']) ?></h3>

                        <p style="margin: 0 0 0.4rem; font-size: 0.85rem; color: var(--text);">
                            <strong>Auxiliar a cargo:</strong>
                            <?php if ($sp['asignacion']): ?>
                                <?= escape($sp['asignacion']['apellido'] . ', ' . $sp['asignacion']['nombre']) ?>
                            <?php else: ?>
                                <em class="text-muted">Sin auxiliar asignado</em>
                            <?php endif; ?>
                        </p>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin: 0.75rem 0; font-size: 0.82rem; background: var(--surface-alt); padding: 0.6rem 0.85rem; border-radius: 10px; border: 1px solid var(--border);">
                            <div>Matrícula: <strong><?= $sp['total_matriculados'] ?></strong></div>
                            <div>Presentes: <strong style="color: var(--success);"><?= $sp['presentes'] ?></strong></div>
                            <div>Ausentes: <strong style="color: var(--danger);"><?= $sp['ausentes'] ?></strong></div>
                            <div>Justificados: <strong><?= (int)$sp['justificados'] ?></strong></div>
                            <?php if ($sp['alergicos'] > 0): ?>
                                <div style="color: var(--danger); font-weight: 700;"><i class="fa-solid fa-shield-virus mr-1"></i> Alergias: <?= $sp['alergicos'] ?></div>
                            <?php else: ?>
                                <div class="text-muted">Sin alergias</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="margin-top: 0.75rem; display: flex; flex-direction: column; gap: 0.4rem;">
                        <a href="<?= escape(BASE_PATH) ?>/asistencia?id_espacio=<?= (int)$sp['id_espacio'] ?>&amp;turno=<?= escape($sp['turno']) ?>#planilla-asistencia" class="btn <?= $isSelected ? 'btn-accent' : 'btn-secondary' ?>" style="width: 100%; text-decoration: none; padding: 0.55rem 0.85rem; font-size: 0.85rem; font-weight: 700; border-radius: 12px; margin: 0;">
                            <?= $isSelected ? '✓ Sala en Planilla Inferior ↓' : '📋 Tomar / Ver Asistencia' ?>
                        </a>
                        <?php if (!$sp['asignacion']): ?>
                            <a href="<?= escape(BASE_PATH . '/asignaciones?fecha=' . date('Y-m-d') . '&turno=' . urlencode((string)$sp['turno'])) ?>" class="btn btn-secondary" style="width: 100%; text-decoration: none; padding: 0.42rem 0.85rem; font-size: 0.8rem; font-weight: 700; border-radius: 10px; margin: 0; color: #b91c1c; border-color: #fca5a5;">
                                <i class="fa-solid fa-user-plus mr-1"></i> Asignar Auxiliar a esta Sala
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($rosterSpace): ?>
    <div id="planilla-asistencia" class="phone-shell" style="background: var(--surface); padding: 1.5rem; border-radius: 20px; margin-bottom: 1.75rem; border: 2.5px solid #4A235A; position: relative; overflow: hidden; box-shadow: 0 10px 30px -5px rgba(74,35,90,0.18);">
        <!-- Resplandor solar en cabecera orgánica -->
        <div class="phone-sun-glow"></div>
        <div style="position: relative; z-index: 10;">
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem; flex-wrap: wrap;">
                <span class="badge" style="background: #eaf2eb; color: #1E4D2B; font-weight: 800; font-size: 0.78rem; border: 1px solid #c7e1ce; border-radius: 999px;">
                    <i class="fa-solid fa-mobile-screen-button mr-1"></i> Asistencia Móvil UI-03
                </span>
                <span class="badge badge-purple" style="font-size: 0.78rem;">
                    Turno <?= escape($rosterSpace['turno'] === 'Manana' ? 'Mañana' : $rosterSpace['turno']) ?>
                </span>
                <?php if ($custody || !empty($rosterSpace['asignacion'])): ?>
                    <span class="badge badge-success" style="font-size: 0.78rem;"><i class="fa-solid fa-shield-check mr-1"></i> Custodia Cubierta</span>
                <?php else: ?>
                    <span class="badge-alert" style="font-size: 0.78rem;"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Sala Descubierta</span>
                <?php endif; ?>
            </div>
            <h2 style="margin: 0.25rem 0 0.4rem; color: var(--accent); font-weight: 800; font-size: 1.35rem;">
                <i class="fa-solid fa-clipboard-user mr-1"></i> Planilla de Asistencia: <?= escape($rosterSpace['nombre_espacio']) ?>
            </h2>
            <?php
            $custodianName = $custody
                ? trim((string)($custody['auxiliar_apellido'] ?? '') . ', ' . (string)($custody['auxiliar_nombre'] ?? ''), ', ')
                : '';
            ?>
            <p style="margin: 0; color: var(--text-muted); font-size: 0.88rem;"><strong>Fecha:</strong> <time datetime="<?= date('Y-m-d') ?>" data-iso="<?= date('Y-m-d') ?>" title="<?= date('Y-m-d') ?>"><?= date('d/m/Y') ?></time>
                <?php if ($custody): ?>
                    &bull; <strong>Custodia a cargo:</strong> <?= $custodianName !== '' ? escape($custodianName) . ' ' : '' ?>(Asignación Nº <?= (int)$custody['id_asignacion'] ?>)
                <?php elseif (($userRole ?? '') === 'SuperAdmin'): ?>
                    &bull; <strong>Sin custodia asignada (Descubierta)</strong> — Modo Dirección: podés tomar asistencia directamente o
                    <a href="<?= escape(BASE_PATH . '/asignaciones?fecha=' . date('Y-m-d') . '&turno=' . urlencode((string)$rosterSpace['turno'])) ?>" style="font-weight: 700; color: var(--primary); text-decoration: underline;">asignar auxiliar</a>.
                <?php elseif (!empty($rosterSpace['asignacion'])): ?>
                    &bull; <strong>Custodia a cargo:</strong> <?= escape($rosterSpace['asignacion']['apellido'] . ', ' . $rosterSpace['asignacion']['nombre']) ?> — Solo consulta.
                <?php else: ?>
                    &bull; <strong>Sin custodia asignada:</strong> Solo consulta. Dirección debe asignar una custodia antes de guardar asistencia.
                <?php endif; ?>
            </p>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($rosterSpace): ?>
        <?php if (!($departure['available'] ?? false)): ?>
            <p role="status">Retiros no disponibles.</p>
        <?php else: ?>
            <p>Presencia física actual: <strong><?= (int)$departure['count'] ?></strong> (el presentismo diario no cambia).</p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!$rosterSpace): ?>
        <p><em>No hay salitas activas disponibles para el turno seleccionado.</em></p>
    <?php elseif (empty($infants)): ?>
        <p><em>No hay infantes matriculados con estado activo en esta salita.</em></p>
    <?php else: ?>
        <?php $canSubmitAttendance = (bool)$custody || (($userRole ?? '') === 'SuperAdmin'); ?>
        <?php if ($canSubmitAttendance): ?>
        <form method="post" action="<?= escape(BASE_PATH) ?>/asistencia/guardar">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <?php if ($custody): ?>
                <input type="hidden" name="id_asignacion" value="<?= (int)$custody['id_asignacion'] ?>">
            <?php else: ?>
                <input type="hidden" name="id_espacio" value="<?= (int)$rosterSpace['id_espacio'] ?>">
                <input type="hidden" name="turno" value="<?= escape((string)$rosterSpace['turno']) ?>">
            <?php endif; ?>
        <?php endif; ?>

            <div class="sgiel-table-wrap">
            <table class="attendance-roster">
                <thead>
                    <tr>
                        <th>Infante</th>
                        <th>DNI</th>
                        <?php if (empty($readOnlyOtherRoom)): ?><th>Alertas Médicas</th><?php endif; ?>
                        <th>Presentismo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($infants as $inf): ?>
                        <tr>
                            <td data-label="Infante">
                                <strong><?= escape($inf['apellido'] . ', ' . $inf['nombre']) ?></strong>
                                <?php if (!empty($inf['id_infante'])): ?>
                                    <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int)$inf['id_infante'] ?>" style="margin-left: 0.4rem; font-size: 0.76rem; color: var(--primary); font-weight: 700; text-decoration: underline;">Legajo</a>
                                <?php endif; ?>
                            </td>
                            <td data-label="DNI"><?= escape($inf['dni']) ?></td>
                            <?php if (empty($readOnlyOtherRoom)): ?><td data-label="Alertas Médicas">
                                <?php if (!empty($inf['alergias'])): ?>
                                    <?php foreach ($inf['alergias'] as $al): ?>
                                        <span class="badge badge-danger" style="margin: 2px;">
                                            <i class="fa-solid fa-triangle-exclamation"></i> <?= escape($al['alergeno_prohibido']) ?>: Dieta <?= escape($al['dieta_sustituta']) ?>
                                        </span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-size: 0.85em;">Sin restricciones</span>
                                <?php endif; ?>
                            </td><?php endif; ?>
                            <td data-label="Presentismo">
                                <?php if (!$canSubmitAttendance): ?>
                                    <?= escape($inf['estado_presentismo'] ?? 'Sin registrar') ?>
                                <?php else: ?>
                                <?php $actual = $inf['estado_presentismo'] ?? 'Presente'; ?>
                                <label style="margin-right: 12px; display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 700; cursor: pointer;">
                                    <input type="radio" name="asistencia[<?= (int)$inf['id_matricula'] ?>]" value="Presente" <?= $actual === 'Presente' ? 'checked' : '' ?>>
                                    <i class="fa-solid fa-seedling" style="color: #10B981;"></i> Presente
                                </label>
                                <label style="margin-right: 12px; display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 600; cursor: pointer;">
                                    <input type="radio" name="asistencia[<?= (int)$inf['id_matricula'] ?>]" value="Ausente" <?= $actual === 'Ausente' ? 'checked' : '' ?>> Ausente
                                </label>
                                <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 600; cursor: pointer;">
                                    <input type="radio" name="asistencia[<?= (int)$inf['id_matricula'] ?>]" value="Justificado" <?= $actual === 'Justificado' ? 'checked' : '' ?>> Justificado
                                </label>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

        <?php if ($canSubmitAttendance): ?>
            <button type="submit" class="btn btn-accent" style="padding: 0.8rem 1.65rem; font-size: 1rem; margin-top: 1.1rem; font-weight: 800; border-radius: 12px; display: inline-flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-check-double text-amber-300"></i> Guardar Asistencia y Sincronizar Comedor
            </button>
        </form>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (($departure['available'] ?? false) && !empty($departure['rows'])): ?>
    <section aria-label="Retiros y presencia física" class="sgiel-card" style="margin-top: 1.5rem;">
        <h2 style="margin: 0 0 1rem; font-size: 1.1rem; color: var(--primary); display: flex; align-items: center; gap: 0.45rem;">
            <i class="fa-solid fa-person-walking-arrow-right"></i> Retiros y presencia física
        </h2>
        <div style="display: grid; gap: 0.85rem;">
        <?php foreach ($infants as $inf): $id=(int)($inf['id_asistencia'] ?? 0); $row=$departure['rows'][$id] ?? null; if (!$row) continue; ?>
            <div class="sgiel-callout" style="display: flex; flex-direction: column; gap: 0.55rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                    <div>
                        <strong><?= escape($inf['apellido'] . ', ' . $inf['nombre']) ?></strong>:
                        <span class="badge <?= $row['present'] ? 'badge-success' : 'badge-warning' ?>"><?= $row['present'] ? 'Presente físicamente' : 'Retirado' ?></span>
                    </div>
                    <?php if ($row['can_register']): ?>
                    <form method="post" action="<?= escape(BASE_PATH) ?>/asistencia/retiro" style="margin: 0;">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="id_asistencia" value="<?= $id ?>">
                        <input type="hidden" name="id_asignacion" value="<?= (int)$custody['id_asignacion'] ?>">
                        <button type="submit" class="btn btn-secondary" style="margin: 0; padding: 0.35rem 0.8rem; font-size: 0.82rem; font-weight: 700;">Registrar Retiro / Salida anticipada</button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php $fmtTs = static function (?string $ts): string { $v = trim((string)$ts); return preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:\s+(\d{2}:\d{2})(?::\d{2})?)?$/', $v, $m) ? ($m[3].'/'.$m[2].'/'.$m[1].(isset($m[4]) && $m[4] !== '' ? ' '.$m[4] : '')) : $v; }; ?>
                <?php foreach ($row['history'] as $item): ?>
                <p style="margin: 0; font-size: 0.85rem;">Retiro: <?= escape($fmtTs((string)$item['registrado_en'])) ?><?= $item['activo'] === null ? ' (anulado)' : '' ?></p>
                <?php foreach ($item['eventos'] as $event): ?>
                    <p style="margin: 0; font-size: 0.8rem; color: var(--text-muted);"><?= escape((string)$event['tipo']) ?> — <?= escape($fmtTs((string)$event['registrado_en'])) ?> — Actor <?= escape((string)$event['id_usuario']) ?> <?= escape((string)($event['motivo'] ?? '')) ?></p>
                <?php endforeach; ?>
                <?php if ($departure['director'] && $item['activo'] !== null): ?>
                <form method="post" action="<?= escape(BASE_PATH) ?>/asistencia/retiro/anular" style="display: flex; gap: 0.5rem; align-items: flex-end; flex-wrap: wrap; margin: 0.25rem 0 0;">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="id_retiro" value="<?= (int)$item['id_retiro'] ?>">
                    <label style="margin: 0; font-size: 0.82rem; font-weight: 600; flex: 1; min-width: 200px;">Motivo <input name="motivo" required style="margin-top: 0.2rem;"></label>
                    <button type="submit" class="btn btn-danger" style="margin: 0; padding: 0.45rem 0.85rem; font-size: 0.82rem;">Anular retiro</button>
                </form>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

<section aria-label="Historial de retiros anticipados" class="sgiel-card" style="margin-top: 1.25rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.9rem;">
        <h3 style="margin: 0; font-size: 1rem;"><i class="fa-solid fa-clock-rotate-left mr-1"></i> Historial de Retiros Anticipados</h3>
        <form method="get" action="<?= escape(BASE_PATH) ?>/asistencia" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap; margin: 0;">
            <?php if (!empty($selectedSpaceId)): ?><input type="hidden" name="id_espacio" value="<?= (int)$selectedSpaceId ?>"><?php endif; ?>
            <?php if (!empty($selectedShift)): ?><input type="hidden" name="turno" value="<?= escape((string)$selectedShift) ?>"><?php endif; ?>
            <label style="font-size: 0.85rem; font-weight: 600; margin: 0;">Fecha:
                <input type="date" name="fecha_retiros" value="<?= escape((string)($departureDate ?? '')) ?>" style="margin-left: 0.35rem; width: auto; display: inline-block; padding: 0.35rem 0.6rem;">
            </label>
            <button type="submit" class="btn btn-secondary" style="margin: 0; padding: 0.38rem 0.8rem; font-size: 0.82rem;">Filtrar</button>
            <?php if (!empty($departureDate)): ?>
                <a class="btn btn-secondary" href="<?= escape(BASE_PATH . '/asistencia' . (!empty($selectedSpaceId) ? '?id_espacio=' . (int)$selectedSpaceId : '')) ?>" style="margin: 0; padding: 0.38rem 0.8rem; font-size: 0.82rem;">Ver recientes</a>
            <?php endif; ?>
        </form>
    </div>
    <?php $histDep = $historicalDepartures ?? []; ?>
    <?php if (empty($histDep)): ?>
        <p style="margin: 0; color: var(--text-muted); font-size: 0.88rem;">No hay retiros anticipados registrados<?= !empty($departureDate) ? ' para la fecha seleccionada' : '' ?>.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>Fecha</th><th>Infante</th><th>Sala</th><th>Registrado</th><th>Estado</th><th>Motivo</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($histDep as $hd): ?>
                        <tr>
                            <td><?= escape(format_date_ar((string)$hd['fecha'])) ?></td>
                            <td><strong><?= escape((string)$hd['apellido'] . ', ' . (string)$hd['nombre']) ?></strong></td>
                            <td><?= escape((string)$hd['nombre_espacio']) ?></td>
                            <td><?= escape(format_datetime_ar((string)$hd['registrado_en'])) ?></td>
                            <td><?= $hd['activo'] === null ? 'Anulado' : 'Activo' ?></td>
                            <td><?= escape((string)($hd['motivo'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

</div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
