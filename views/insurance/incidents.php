<section class="container">
    <h1>Incidencias de la póliza #<?= (int)$policy ?></h1>
    <p>Registrar aquí no presenta una denuncia ante la aseguradora.</p>
    <p><a href="<?= escape(BASE_PATH . '/seguros') ?>">Volver a seguros</a></p>
    <?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
    <form method="post" action="<?= escape(BASE_PATH . '/seguros/incidencias?id=' . $policy) ?>">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <label>Fecha del hecho <input type="date" name="event_date" required value="<?= escape($input['event_date'] ?? '') ?>"></label>
        <label>Fecha en que se conoció (opcional) <input type="date" name="known_date" value="<?= escape($input['known_date'] ?? '') ?>"></label>
        <label>Tipo <select name="kind" required><option value="">Seleccionar</option><?php if (($input['kind'] ?? '') !== '' && !in_array($input['kind'], ['incidente','reclamo','administrativo'], true)): ?><option selected value="<?= escape($input['kind']) ?>"><?= escape($input['kind']) ?></option><?php endif; ?><?php foreach (['incidente'=>'Incidente','reclamo'=>'Reclamo','administrativo'=>'Administrativo'] as $value=>$label): ?><option value="<?= escape($value) ?>" <?= ($input['kind'] ?? '')===$value ? 'selected' : '' ?>><?= escape($label) ?></option><?php endforeach; ?></select></label>
        <label>Asunto <input name="title" maxlength="150" required value="<?= escape($input['title'] ?? '') ?>"></label>
        <label>Relato de los hechos <textarea name="description" maxlength="4000" required><?= escape($input['description'] ?? '') ?></textarea></label>
        <label>Referencia externa de reclamo (opcional) <input name="claim_reference" maxlength="100" value="<?= escape($input['claim_reference'] ?? '') ?>"></label>
        <label>Fecha de notificación realizada (opcional) <input type="date" name="notification_date" value="<?= escape($input['notification_date'] ?? '') ?>"></label>
        <button type="submit">Registrar incidencia</button>
    </form>
    <h2>Incidencias registradas</h2>
    <?php foreach ($incidents as $incident): ?>
        <article><h3><?= escape($incident['title']) ?></h3>
            <p><?= escape($incident['event_date']) ?> · <?= escape($incident['kind']) ?> · <?= escape($incident['status']) ?></p>
            <p><?= nl2br(escape($incident['description'])) ?></p>
            <?php foreach (['known_date'=>'Fecha conocida','claim_reference'=>'Referencia externa','notification_date'=>'Fecha de notificación'] as $field=>$label): ?>
                <?php if ($incident[$field] !== null): ?><p><?= escape($label) ?>: <?= escape($incident[$field]) ?></p><?php endif; ?>
            <?php endforeach; ?>
        </article>
    <?php endforeach; ?>
</section>
