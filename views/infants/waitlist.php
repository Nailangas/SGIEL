<?php
$pageHeading = 'Lista de Espera Dinámica (Política FIFO — CU-22)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>

<div style="margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
    <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn btn-secondary" style="margin: 0;">&larr; Volver al padrón de infantes</a>
    <button type="button" id="btn-open-waitlist-modal" class="btn btn-accent" style="margin: 0; background-color: #4A235A; color: #ffffff; font-weight: 700; border-radius: 10px;">
        <i class="fa-solid fa-user-plus mr-1"></i> + Inscribir Aspirante FIFO
    </button>
</div>

    <?php if ($error !== ''): ?>
        <p role="alert"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success"><?= escape($success) ?></p>
    <?php endif; ?>

    <section class="card" aria-labelledby="aspirant-lookup-heading">
        <h2 id="aspirant-lookup-heading">Buscar aspirante existente</h2>
        <form method="get" action="<?= escape(BASE_PATH) ?>/infantes/espera">
            <label>DNI del infante <input name="aspirant_dni" type="text" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" required></label>
            <button type="submit">Buscar</button>
        </form>
        <?php if (!empty($aspirant)): ?>
            <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/espera/encolar">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <input type="hidden" name="id_infante_aspirante" value="<?= (int)$aspirant['id_infante'] ?>">
                <p>Datos registrados; no se modificarán al encolar.</p>
                <?php foreach (['dni'=>'DNI infante', 'nombre'=>'Nombre infante', 'apellido'=>'Apellido infante', 'fecha_nacimiento'=>'Fecha nacimiento', 'tutor_dni'=>'DNI tutor', 'tutor_nombre'=>'Nombre tutor', 'tutor_apellido'=>'Apellido tutor'] as $key=>$label): ?>
                    <label><?= escape($label) ?> <input value="<?= escape($aspirant[$key]) ?>" readonly></label>
                <?php endforeach; ?>
                <label>Salita solicitada <select name="id_espacio" required><option value="">Seleccione salita...</option>
                    <?php foreach ($spaces as $s): ?><option value="<?= (int)$s['id_espacio'] ?>"><?= escape($s['nombre_espacio']) ?> (Libre: <?= (int)$s['cupo_disponible'] ?>)</option><?php endforeach; ?>
                </select></label>
                <button type="submit">Encolar aspirante</button>
            </form>
        <?php endif; ?>
    </section>

    <div class="card" style="background: var(--surface); border: 1.5px solid var(--border); border-top: 4px solid var(--primary); border-radius: var(--radius-lg); padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm);">
    <h2 style="color: var(--primary); margin: 0 0 0.5rem; font-size: 1.25rem;"><i class="fa-solid fa-bell mr-1"></i> Ofertas de vacante — CU-23</h2>
    <p style="color: var(--text-muted); font-size: 0.88rem; margin: 0 0 1rem;">La Directora registra manualmente la respuesta del tutor. Aceptar reserva el lugar pendiente de matrícula; rechazar promueve automáticamente al siguiente aspirante FIFO elegible.</p>
    <?php if (empty($offers)): ?>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin: 0;"><em>No hay ofertas de vacante activas en este momento.</em></p>
    <?php endif; ?>
    <?php foreach ($offers as $offer): ?>
        <section style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 1rem; margin-bottom: 0.75rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <p style="margin: 0; font-weight: 700; color: var(--text);"><?= escape($offer['apellido'] . ', ' . $offer['nombre'] . ' — ' . $offer['nombre_espacio']) ?>:
                    <span class="badge" style="background: var(--primary-light); color: var(--primary);"><?= escape($offer['estado_espera']) ?></span></p>
                <p style="margin: 0.25rem 0 0; font-size: 0.82rem; color: var(--text-muted);">Vencimiento: <span data-iso="<?= escape($offer['fecha_hora_vencimiento'] ?? '') ?>" title="<?= escape($offer['fecha_hora_vencimiento'] ?? '') ?>"><?= !empty($offer['fecha_hora_vencimiento']) ? escape(format_datetime_ar($offer['fecha_hora_vencimiento'])) : 'Legado: requiere comprobar el plazo' ?></span></p>
            </div>
            <?php if ($offer['estado_espera'] === 'Vacante Notificada'): ?>
                <div style="display: flex; gap: 0.5rem;">
                <?php foreach (['aceptar' => 'Aceptar vacante', 'rechazar' => 'Rechazar vacante'] as $action => $label): ?>
                    <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/espera/<?= escape($action) ?>" style="margin: 0;">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="id_espera" value="<?= (int)$offer['id_espera'] ?>">
                        <input type="hidden" name="id_espacio" value="<?= (int)$offer['id_espacio_solicitado'] ?>">
                        <button type="submit" class="btn <?= $action === 'aceptar' ? 'btn-accent' : 'btn-secondary' ?>" style="margin: 0; <?= $action === 'aceptar' ? 'background-color: #4A235A; color: #fff;' : '' ?> font-size: 0.82rem; padding: 0.35rem 0.75rem;"><?= escape($label) ?></button>
                    </form>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
    </div>

    <h2>Cola de espera actual (Orden estricto de prelación FIFO)</h2>
    <?php if (empty($waitlist)): ?>
        <p><em>No hay aspirantes registrados en espera para las salitas seleccionadas.</em></p>
    <?php else: ?>
        <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th>Orden FIFO</th>
                    <th>Fecha y hora inscripción</th>
                    <th>Salita solicitada</th>
                    <th>Aspirante</th>
                    <th>DNI Infante</th>
                    <th>Tutor Responsable</th>
                    <th>Teléfono</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($waitlist as $item): ?>
                    <tr>
                        <td style="white-space: nowrap;"><strong>#<?= (int)$item['posicion'] ?></strong></td>
                        <td style="white-space: nowrap;" data-iso="<?= escape($item['fecha_hora_inscripcion']) ?>" title="<?= escape($item['fecha_hora_inscripcion']) ?>"><?= escape(format_datetime_ar($item['fecha_hora_inscripcion'])) ?></td>
                        <td style="white-space: nowrap;"><?= escape($item['nombre_espacio']) ?></td>
                        <td><strong><?= escape($item['infante_apellido'] . ', ' . $item['infante_nombre']) ?></strong></td>
                        <td><?= escape($item['infante_dni']) ?></td>
                        <td><?= escape($item['tutor_apellido'] . ', ' . $item['tutor_nombre'] . ' (DNI ' . $item['tutor_dni'] . ')') ?></td>
                        <td><?= escape($item['telefono_whatsapp']) ?></td>
                        <td><span class="badge badge-purple"><?= escape($item['estado_espera']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

<template id="waitlist-enqueue-tpl">
    <form id="modal-waitlist-form" method="post" action="<?= escape(BASE_PATH) ?>/infantes/espera/encolar">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <p style="color: var(--text-muted); font-size: 0.84rem; margin: 0 0 0.85rem;">
            <em>CU-22: Sólo se permite encolar en salitas cuyo cupo disponible se encuentre agotado (0 vacantes).</em>
        </p>
        <div style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.75rem;">
            <label style="margin: 0; font-weight: 600;">DNI Infante <input type="text" name="dni_infante" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" required></label>
            <label style="margin: 0; font-weight: 600;">Nombre Infante <input type="text" name="nombre_infante" required maxlength="80"></label>
            <label style="margin: 0; font-weight: 600;">Apellido Infante <input type="text" name="apellido_infante" required maxlength="80"></label>
            <label style="margin: 0; font-weight: 600;">Fecha Nacimiento <input type="date" name="fecha_nacimiento" max="<?= escape(InfantBirthDate::today()) ?>" required></label>
            <label style="margin: 0; font-weight: 600;">DNI Tutor <input type="text" name="dni_tutor" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" required></label>
            <label style="margin: 0; font-weight: 600;">Nombre Tutor <input type="text" name="tutor_nombre" maxlength="80" placeholder="Nombre"></label>
            <label style="margin: 0; font-weight: 600;">Apellido Tutor <input type="text" name="tutor_apellido" maxlength="80" placeholder="Apellido"></label>
            <label style="margin: 0; font-weight: 600;">WhatsApp Tutor <input type="tel" name="tutor_telefono" maxlength="25" placeholder="+54 9 ..."></label>
            <label style="margin: 0; font-weight: 600;">Salita Solicitada
                <select name="id_espacio" class="form-control" required>
                    <option value="">Seleccione salita...</option>
                    <?php foreach ($spaces as $s): ?>
                        <option value="<?= (int)$s['id_espacio'] ?>"><?= escape($s['nombre_espacio']) ?> (Libre: <?= (int)$s['cupo_disponible'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
    </form>
</template>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var btn = document.getElementById('btn-open-waitlist-modal');
    var tpl = document.getElementById('waitlist-enqueue-tpl');
    if (btn && tpl) {
        btn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            window.SGIELModal.open({
                title: 'Inscribir Aspirante en Cola FIFO (CU-22)',
                subtitle: 'Alta de postulante para salitas sin vacantes disponibles',
                badge: 'Lista FIFO',
                size: 'xl',
                bodyHtml: tpl.innerHTML,
                footerHtml: '<button type="submit" form="modal-waitlist-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-user-plus"></i> Verificar y Encolar Aspirante</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
        });
    }
});
</script>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
