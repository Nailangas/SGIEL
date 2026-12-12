<?php
$title = $pageHeading = 'Calendario infantil';
require __DIR__.'/../layout/header.php';
require __DIR__.'/../layout/nav.php';
$activities = ['school'=>'Escolar','daycare'=>'Guardería','workshop'=>'Taller'];
$statuses = ['open'=>'Abierto','closed'=>'Cerrado','pending'=>'Pendiente'];
?>
<section class="sgiel-card sgiel-card--accent-top">
    <div class="sgiel-toolbar">
        <div>
            <h2 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: var(--primary); display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                Calendario infantil <span class="badge badge-purple">Provisional</span>
            </h2>
            <p style="margin: 0.35rem 0 0; font-size: 0.86rem; color: var(--text-muted);">
                Planificación de actividades infantiles: períodos escolares, guarderías y talleres. No determina jornadas ni restricciones de trabajo del personal o voluntariado.
            </p>
        </div>
    </div>

    <form method="get" action="<?= escape(BASE_PATH) ?>/calendario-infantil" style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 0.85rem; margin-bottom: 1rem; padding: 0.85rem 1rem; background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius);">
        <label style="margin: 0; display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.82rem; font-weight: 700;">
            Desde
            <input type="date" name="from" value="<?= escape($from) ?>" required style="margin: 0; padding: 0.45rem 0.65rem; border: 1.5px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text);">
        </label>
        <label style="margin: 0; display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.82rem; font-weight: 700;">
            Hasta
            <input type="date" name="to" value="<?= escape($to) ?>" required style="margin: 0; padding: 0.45rem 0.65rem; border: 1.5px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text);">
        </label>
        <button class="btn btn-secondary" style="margin: 0; padding: 0.5rem 1rem;">Consultar</button>
    </form>

    <?php if ($error !== ''): ?><p class="sgiel-callout sgiel-callout--danger" role="alert" style="margin-bottom: 1rem;"><?= escape($error) ?></p><?php endif; ?>

    <div class="sgiel-table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Actividad</th>
                    <th>Estado</th>
                    <th>Descripción</th>
                    <th>Fuente</th>
                    <th>Horario</th>
                    <?php if ($admin): ?><th>Acción</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                <tr>
                    <td style="white-space: nowrap;"><?= escape((string)$row['activity_date']) ?></td>
                    <td style="white-space: nowrap;"><?= escape($activities[$row['activity']] ?? (string)$row['activity']) ?></td>
                    <td style="white-space: nowrap;"><?= escape($statuses[$row['status']] ?? (string)$row['status']) ?></td>
                    <td><?= escape((string)$row['label']) ?> <?php if ($row['provisional']): ?><span class="badge badge-purple">Provisional</span><?php endif; ?></td>
                    <td><?= escape((string)$row['source']) ?></td>
                    <td style="white-space: nowrap;"><?= escape((string)($row['start_time'] ?? '')) ?>–<?= escape((string)($row['end_time'] ?? '')) ?></td>
                    <?php if ($admin): ?><td style="white-space: nowrap;"><a class="btn btn-secondary" style="margin: 0; padding: 0.35rem 0.75rem; font-size: 0.82rem;" href="<?= escape(BASE_PATH.'/calendario-infantil?'.http_build_query(['from'=>$from,'to'=>$to,'edit'=>$row['id']])) ?>">Editar</a></td><?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($admin): ?>
    <div style="margin-top: 1.5rem; padding-top: 1.15rem; border-top: 1px solid var(--border);">
        <h3 style="margin: 0 0 0.85rem; font-size: 1.02rem; font-weight: 800; color: var(--primary);"><?= $editing ? 'Editar actividad' : 'Crear actividad' ?></h3>
        <form method="post" action="<?= escape(BASE_PATH) ?>/calendario-infantil/guardar" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 0.85rem; align-items: end;">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <?php if ($editing): ?><input type="hidden" name="id" value="<?= escape((string)($form['id'] ?? '')) ?>"><input type="hidden" name="revision" value="<?= escape((string)($form['revision'] ?? '')) ?>"><?php endif; ?>
            <label style="margin: 0; display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.82rem; font-weight: 700;">Fecha <input type="date" name="date" required value="<?= escape((string)($form['date'] ?? '')) ?>"></label>
            <label style="margin: 0; display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.82rem; font-weight: 700;">Actividad <select name="activity"><?php foreach ($activities as $key=>$label): ?><option value="<?= escape($key) ?>" <?= ($form['activity'] ?? '') === $key ? 'selected' : '' ?>><?= escape($label) ?></option><?php endforeach; ?></select></label>
            <label style="margin: 0; display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.82rem; font-weight: 700;">Estado <select name="status"><?php foreach ($statuses as $key=>$label): ?><option value="<?= escape($key) ?>" <?= ($form['status'] ?? '') === $key ? 'selected' : '' ?>><?= escape($label) ?></option><?php endforeach; ?></select></label>
            <label style="margin: 0; display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.82rem; font-weight: 700;">Descripción <input name="label" maxlength="150" required value="<?= escape((string)($form['label'] ?? '')) ?>"></label>
            <label style="margin: 0; display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.82rem; font-weight: 700;">Fuente <input name="source" maxlength="150" required value="<?= escape((string)($form['source'] ?? '')) ?>"></label>
            <label style="margin: 0; display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.82rem; font-weight: 700;">Inicio <input type="time" name="start" value="<?= escape((string)($form['start'] ?? '')) ?>"></label>
            <label style="margin: 0; display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.82rem; font-weight: 700;">Fin <input type="time" name="end" value="<?= escape((string)($form['end'] ?? '')) ?>"></label>
            <label style="margin: 0; display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.85rem; font-weight: 700; min-height: 38px;"><input type="checkbox" name="provisional" value="1" <?= ($form['provisional'] ?? true) ? 'checked' : '' ?>> Provisional</label>
            <div><button class="btn btn-primary" style="margin: 0; padding: 0.55rem 1.25rem;">Guardar</button></div>
        </form>
    </div>
    <?php endif; ?>
</section>

<section class="sgiel-card" id="child-activity-preview">
    <h2 style="margin: 0 0 0.35rem; font-size: 1.08rem; font-weight: 800; color: var(--primary);">Vista previa de actividades infantiles</h2>
    <p style="margin: 0 0 1rem; font-size: 0.86rem; color: var(--text-muted);">Esta vista provisional no genera asistencia real ni determina restricciones para personal o voluntariado.</p>
    <div class="sgiel-table-wrap">
        <table>
            <thead><tr><th>Fecha</th><th>Actividad</th><th>Horario</th><th>Fuente</th><th>Revisión</th></tr></thead>
            <tbody>
                <?php foreach ($preview as $entry): ?>
                <tr data-preview-entry="<?= escape((string)$entry['source_id']) ?>">
                    <td style="white-space: nowrap;"><?= escape($entry['date']) ?></td>
                    <td style="white-space: nowrap;"><?= escape($activities[$entry['activity']] ?? $entry['activity']) ?></td>
                    <td style="white-space: nowrap;"><?= escape($entry['start']) ?>–<?= escape($entry['end']) ?></td>
                    <td><?= escape($entry['source']) ?><?php if ($entry['provisional']): ?> <span class="badge badge-purple">Provisional</span><?php endif; ?></td>
                    <td><?= escape((string)$entry['source_revision']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__.'/../layout/footer.php'; ?>
