<?php
$pageHeading = 'Asistencia de sala incompleta';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>
<div id="contenido">
    <div class="card" style="background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); border-top: 5px solid var(--primary); box-shadow: var(--shadow); padding: 2rem;">
        <h2 style="color: var(--primary); font-size: 1.4rem; font-weight: 800; margin-top: 0; margin-bottom: 0.75rem;">Asistencia de sala incompleta <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre omisión de asistencia"></i><span class="sgiel-tooltip-content">Detecta salas con custodia activa donde aún no se registró la asistencia del turno. No genera asistencias automáticas ni sanciones.</span></span></h2>
        <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 1.5rem; line-height: 1.5; font-weight: 500;">Dirección: la carga de asistencia no está completa al finalizar el turno. No se generaron ausencias automáticamente.</p>
        <?php if (!$rows): ?>
            <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 10px; padding: 1rem; color: var(--text-muted); font-size: 0.95rem;">
                <p style="margin: 0;">No hay alertas pendientes.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 1.5rem; border-radius: var(--radius-lg); overflow: hidden;">
                    <caption style="text-align: left; font-weight: 800; color: var(--primary); margin-bottom: 0.75rem; font-size: 1rem;">Alertas pendientes</caption>
                    <thead>
                        <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
                            <th scope="col" style="padding: 0.85rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Salita / Taller</th>
                            <th scope="col" style="padding: 0.85rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Fecha</th>
                            <th scope="col" style="padding: 0.85rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Turno</th>
                            <th scope="col" style="padding: 0.85rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Mensaje</th>
                            <th scope="col" style="padding: 0.85rem 1rem; text-align: right; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row):
                        $idEsp = (int)$row['id_espacio_alerta'];
                        $roomName = trim((string)($row['nombre_espacio'] ?? ''));
                        if ($roomName === '') $roomName = 'Salita #' . $idEsp;
                        $turno = (string)$row['turno_alerta'];
                        $turnoLabel = $turno === 'Manana' ? 'Mañana' : $turno;
                    ?>
                        <tr>
                            <td style="white-space: nowrap; font-weight: 700;"><?= escape($roomName) ?></td>
                            <td style="white-space: nowrap;" data-iso="<?= escape($row['fecha_alerta']) ?>" title="<?= escape($row['fecha_alerta']) ?>"><?= escape(format_date_ar($row['fecha_alerta'])) ?></td>
                            <td style="white-space: nowrap;"><?= escape($turnoLabel) ?></td>
                            <td><?= escape($row['mensaje']) ?></td>
                            <td style="white-space: nowrap; text-align: right;">
                                <div style="display: inline-flex; gap: 0.35rem; align-items: center; flex-wrap: wrap; justify-content: flex-end;">
                                    <a href="<?= escape(BASE_PATH) ?>/asistencia?id_espacio=<?= $idEsp ?>&amp;turno=<?= escape($turno) ?>" class="btn btn-primary" style="margin: 0; padding: 0.35rem 0.78rem; font-size: 0.8rem; background-color: #1E4D2B; color: #ffffff; text-decoration: none; border-radius: 8px;">
                                        <i class="fa-solid fa-clipboard-user"></i> Completar Asistencia
                                    </a>
                                    <a href="<?= escape(BASE_PATH) ?>/asignaciones?fecha=<?= escape($row['fecha_alerta']) ?>&amp;turno=<?= escape($turno) ?>" class="btn btn-secondary" style="margin: 0; padding: 0.35rem 0.72rem; font-size: 0.8rem; text-decoration: none; border-radius: 8px;">
                                        <i class="fa-solid fa-clipboard-list"></i> Custodia
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <div style="display: flex; gap: 0.75rem; margin-top: 1.5rem; flex-wrap: wrap;">
            <a href="<?= escape(BASE_PATH) ?>/alertas" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.65rem 1.2rem; font-weight: 700; font-size: 0.9rem; border-radius: 12px; text-decoration: none;"><i class="fa-solid fa-bell"></i> Volver a Bandeja de Alertas</a>
            <a href="<?= escape(BASE_PATH) ?>/" class="btn btn-accent" style="display: inline-flex; align-items: center; justify-content: center; background: var(--accent); color: #ffffff; padding: 0.65rem 1.35rem; font-weight: 700; font-size: 0.9rem; border-radius: 12px; text-decoration: none;">Volver al inicio</a>
        </div>
    </div>
</div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
