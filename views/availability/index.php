<?php
$pageHeading = 'Mi Disponibilidad Horaria Semanal';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>
<div style="background: var(--surface-alt); padding: 1rem 1.25rem; border-radius: var(--radius); margin-bottom: 1.5rem; border: 1.5px solid var(--border);">
    <p style="margin: 0; font-weight: 600; color: var(--primary);"><i class="fa-solid fa-user-check mr-1"></i> Auxiliar: <?= escape($row['apellido'].', '.$row['nombre']) ?></p>
    <p style="margin: 0.35rem 0 0; color: var(--text-muted); font-size: 0.88rem;"><i class="fa-solid fa-clock mr-1"></i> Anticipación mínima para cambios: <?= (int)$row['policy']['disponibilidad_horas'] ?> horas.</p>
</div>

<?php if($error!==''): ?><p role="alert" class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation mr-1"></i> <?= escape($error) ?></p><?php endif; ?>

<div class="card" style="margin-bottom: 2rem; background: var(--surface); padding: 1.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
    <h3 style="margin-top: 0; margin-bottom: 1rem; color: var(--primary); display: flex; align-items: center; gap: 0.5rem;">
        <i class="fa-solid fa-calendar-days"></i> Matriz de Disponibilidad Semanal
    </h3>
    <form method="post" action="<?= escape(BASE_PATH) ?>/disponibilidad">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="snapshot" value="<?= escape(AuxiliaryAvailability::snapshot($row)) ?>">
        
        <div style="overflow-x: auto; margin-bottom: 1.25rem;">
            <table style="width: 100%; border-collapse: collapse;">
                <caption style="text-align: left; font-weight: 600; margin-bottom: 0.5rem; color: var(--text-muted);">Disponibilidad semanal recurrente</caption>
                <thead>
                    <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
                        <th style="padding: 0.75rem 1rem; text-align: left; width: 30%;">Día</th>
                        <th style="padding: 0.75rem 1rem; text-align: center; width: 35%;">Mañana</th>
                        <th style="padding: 0.75rem 1rem; text-align: center; width: 35%;">Tarde</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach(AuxiliaryAvailability::DAYS as $day): ?>
                    <tr style="border-bottom: 1px solid var(--border);">
                        <th style="padding: 0.75rem 1rem; text-align: left; font-weight: 600;"><?= escape($day==='Miercoles'?'Miércoles':$day) ?></th>
                        <?php foreach(AuxiliaryAvailability::SHIFTS as $shift): $key=$day.'_'.$shift; $dayLabel=$day==='Miercoles'?'Miércoles':$day; $shiftLabel=$shift==='Manana'?'Mañana':$shift; ?>
                        <td style="padding: 0.75rem 1rem; text-align: center;">
                            <label style="cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 500; margin: 0;">
                                <input type="checkbox" name="slots[]" value="<?= escape($key) ?>" <?= in_array($key,$row['slots'],true)?'checked':'' ?> style="width: 1.15rem; height: 1.15rem; accent-color: var(--accent);">
                                <?= escape($dayLabel.' '.$shiftLabel) ?>
                            </label>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="display: flex; justify-content: flex-end;">
            <button type="submit" class="btn btn-accent" style="background-color: var(--accent); color: #ffffff;">
                <i class="fa-solid fa-floppy-disk mr-1"></i> Guardar disponibilidad
            </button>
        </div>
    </form>
</div>

<div class="card" style="background: var(--surface); padding: 1.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
    <h2 style="margin-top: 0; margin-bottom: 0.75rem; font-size: 1.2rem; color: var(--primary); display: flex; align-items: center; gap: 0.5rem;">
        <i class="fa-solid fa-door-open"></i> Salas y turnos asignados
        <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre disponibilidad semanal"></i><span class="sgiel-tooltip-content">Marcá tu disponibilidad horaria por día y turno para que Dirección pueda asignarte salas. Si necesitás ausentarte, usá Aviso de inasistencia.</span></span>
    </h2>
    <ul style="margin: 0; padding-left: 1.25rem;">
        <?php foreach($row['assignments'] as $a): ?>
            <li style="margin-bottom: 0.35rem; font-weight: 500;" data-iso="<?= escape($a['fecha_asignacion']) ?>" title="<?= escape($a['fecha_asignacion']) ?>"><?= escape($a['nombre_espacio'].' — '.format_date_ar($a['fecha_asignacion']).' — '.$a['turno']) ?></li>
        <?php endforeach; ?>
        <?php if(empty($row['assignments'])): ?>
            <li style="color: var(--text-muted); list-style: none; margin-left: -1.25rem;">No registra asignaciones de sala vigentes.</li>
        <?php endif; ?>
    </ul>
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-top: 1rem;">
        <p style="color: var(--text-muted); font-size: 0.88rem; margin: 0;">
            <i class="fa-solid fa-circle-info mr-1" style="color: var(--primary);"></i>
            Dentro de la ventana mínima, informá la inasistencia a Dirección.
        </p>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <a href="<?= escape(BASE_PATH) ?>/ausencias" class="btn btn-accent" style="margin: 0; background-color: #4A235A; color: #ffffff; font-size: 0.84rem; padding: 0.45rem 0.9rem; text-decoration: none;"><i class="fa-solid fa-bell mr-1"></i> Informar Inasistencia</a>
            <a href="<?= escape(BASE_PATH) ?>/" class="btn btn-secondary" style="margin: 0; font-size: 0.84rem; padding: 0.45rem 0.9rem; text-decoration: none;">&larr; Volver al inicio</a>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
