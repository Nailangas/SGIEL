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
        <p role="alert" class="alert alert-danger"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p role="status" class="alert alert-success"><?= escape($success) ?></p>
    <?php endif; ?>

    <section class="card" aria-labelledby="aspirant-lookup-heading">
        <h2 id="aspirant-lookup-heading">Buscar aspirante existente</h2>
        <form method="get" action="<?= escape(BASE_PATH) ?>/infantes/espera" style="display: flex; gap: 0.5rem; align-items: flex-end; flex-wrap: wrap;">
            <label style="margin: 0;">DNI del infante <input name="aspirant_dni" type="text" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" value="<?= escape((string)($_GET['aspirant_dni'] ?? '')) ?>" required></label>
            <button type="submit" style="margin: 0;">Buscar</button>
            <?php if (!empty($_GET['aspirant_dni']) || !empty($idEspacio)): ?>
                <a href="<?= escape(BASE_PATH) ?>/infantes/espera" class="btn btn-secondary" style="margin: 0;">Limpiar búsqueda</a>
            <?php endif; ?>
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
    <?php foreach ($offers as $offer):
        $offerTutorId = (int)($offer['id_tutor'] ?? 0);
        $offerTutorName = trim((string)($offer['tutor_apellido'] ?? '') . ', ' . (string)($offer['tutor_nombre'] ?? ''), ', ');
        $offerTutorTel = (string)($offer['tutor_telefono'] ?? '');
        $offerTutorEmail = (string)($offer['tutor_email'] ?? '');
        $offerVencAr = !empty($offer['fecha_hora_vencimiento']) ? format_datetime_ar($offer['fecha_hora_vencimiento']) : '';
        $offerWaBase = ($offerTutorTel !== '' && class_exists('WhatsAppContact')) ? WhatsAppContact::url($offerTutorTel) : null;
        $offerWaMsg = 'Hola' . (!empty($offer['tutor_nombre']) ? ' ' . trim((string)$offer['tutor_nombre']) : '')
            . ', te escribimos desde el Jardín Maternal "Rayito de Luz" (Fundación Esperanza de Luz). '
            . ($offer['estado_espera'] === 'Vacante Notificada'
                ? 'Se liberó una vacante en ' . $offer['nombre_espacio'] . ' para ' . $offer['nombre'] . ' ' . $offer['apellido'] . '.'
                    . ($offerVencAr !== '' ? ' Por favor confirmanos antes del ' . $offerVencAr . ' para reservar el lugar.' : '')
                : 'Te recordamos que la vacante en ' . $offer['nombre_espacio'] . ' para ' . $offer['nombre'] . ' ' . $offer['apellido'] . ' está confirmada y pendiente de matriculación.');
        $offerWaUrl = $offerWaBase ? ($offerWaBase . '?text=' . rawurlencode($offerWaMsg)) : null;
        $offerReturnTo = '/infantes/espera' . ($idEspacio ? ('?id_espacio=' . (int)$idEspacio) : '');
        $offerEmailPayload = [
            'id_tutor' => $offerTutorId,
            'id_infante' => (int)($offer['id_infante'] ?? 0),
            'id_espera' => (int)$offer['id_espera'],
            'is_notified_offer' => $offer['estado_espera'] === 'Vacante Notificada',
            'tutor_nombre' => $offerTutorName !== '' ? $offerTutorName : 'Tutor Responsable',
            'tutor_email' => $offerTutorEmail,
            'asunto' => 'Confirmación de vacante en ' . $offer['nombre_espacio'] . ' — SGIEL',
            'mensaje' => "Nos comunicamos desde el Jardín Maternal \"Rayito de Luz\" (Fundación Esperanza de Luz) respecto a la postulación de {$offer['nombre']} {$offer['apellido']} en {$offer['nombre_espacio']}.\n\n"
                . ($offer['estado_espera'] === 'Vacante Notificada'
                    ? 'Informamos que se ha asignado una vacante disponible.' . ($offerVencAr !== '' ? " El plazo para confirmar vence el {$offerVencAr}." : '') . "\nUsá los botones de abajo para aceptar o rechazar la vacante."
                    : 'Confirmamos la reserva de vacante. Por favor acercate a Dirección para completar la matriculación definitiva.'),
            'return_to' => $offerReturnTo,
        ];
    ?>
        <section style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 1rem; margin-bottom: 0.75rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <p style="margin: 0; font-weight: 700; color: var(--text);"><?= escape($offer['apellido'] . ', ' . $offer['nombre'] . ' — ' . $offer['nombre_espacio']) ?>:
                    <span class="badge" style="background: var(--primary-light); color: var(--primary);"><?= escape($offer['estado_espera']) ?></span></p>
                <p style="margin: 0.25rem 0 0; font-size: 0.82rem; color: var(--text-muted);">Vencimiento: <span data-iso="<?= escape($offer['fecha_hora_vencimiento'] ?? '') ?>" title="<?= escape($offer['fecha_hora_vencimiento'] ?? '') ?>"><?= !empty($offer['fecha_hora_vencimiento']) ? escape(format_datetime_ar($offer['fecha_hora_vencimiento'])) : 'Legado: requiere comprobar el plazo' ?></span></p>
                <?php if ($offerTutorName !== '' || $offerTutorEmail !== ''): ?>
                <p style="margin: 0.25rem 0 0; font-size: 0.82rem; color: var(--text-muted);">
                    Tutor: <strong><?= escape($offerTutorName !== '' ? $offerTutorName : 'Responsable') ?></strong>
                    <?= $offerTutorEmail !== '' ? '· <i class="fa-regular fa-envelope"></i> ' . escape($offerTutorEmail) : '· <em>Sin correo guardado</em>' ?>
                </p>
                <?php endif; ?>
            </div>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
                <?php if ($offerWaUrl): ?>
                    <a href="<?= escape($offerWaUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn" style="margin: 0; background-color: #25D366; color: #ffffff; font-weight: 700; font-size: 0.82rem; padding: 0.35rem 0.75rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;">
                        <i class="fa-brands fa-whatsapp"></i> WhatsApp
                    </a>
                <?php endif; ?>
                <?php if ($offerTutorId > 0): ?>
                    <button type="button" class="btn btn-primary btn-tutor-email" data-tutor-email-payload="<?= escape(json_encode($offerEmailPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" style="margin: 0; background-color: #1E4D2B; color: #ffffff; font-weight: 700; font-size: 0.82rem; padding: 0.35rem 0.75rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                        <i class="fa-solid fa-envelope"></i> Enviar correo
                    </button>
                <?php endif; ?>
            <?php if ($offer['estado_espera'] === 'Confirmada' && !empty($offer['id_infante'])): ?>
                <a href="<?= escape(BASE_PATH) ?>/infantes/matricular?id_infante=<?= (int)$offer['id_infante'] ?>" class="btn btn-accent" style="margin: 0; background-color: #4A235A; color: #ffffff; font-weight: 700; font-size: 0.82rem; padding: 0.35rem 0.78rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;">
                    <i class="fa-solid fa-id-card"></i> Matricular ahora
                </a>
            <?php endif; ?>
            <?php if (!empty($offer['id_infante'])): ?>
                <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int)$offer['id_infante'] ?>" class="btn btn-secondary" style="margin: 0; font-size: 0.82rem; padding: 0.35rem 0.7rem; text-decoration: none;">
                    <i class="fa-solid fa-folder-open"></i> Legajo
                </a>
            <?php endif; ?>
            <?php if ($offer['estado_espera'] === 'Vacante Notificada'): ?>
                <?php foreach (['aceptar' => 'Aceptar vacante', 'rechazar' => 'Rechazar vacante'] as $action => $label): ?>
                    <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/espera/<?= escape($action) ?>" style="margin: 0;">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="id_espera" value="<?= (int)$offer['id_espera'] ?>">
                        <input type="hidden" name="id_espacio" value="<?= (int)$offer['id_espacio_solicitado'] ?>">
                        <button type="submit" class="btn <?= $action === 'aceptar' ? 'btn-accent' : 'btn-secondary' ?>" style="margin: 0; <?= $action === 'aceptar' ? 'background-color: #4A235A; color: #fff;' : '' ?> font-size: 0.82rem; padding: 0.35rem 0.75rem;"><?= escape($label) ?></button>
                    </form>
                <?php endforeach; ?>
            <?php endif; ?>
            </div>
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
                    <th>Contacto</th>
                    <th>Estado</th>
                    <th>Notificar</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($waitlist as $item):
                    $waitTutorId = (int)($item['id_tutor'] ?? 0);
                    $waitTutorEmail = (string)($item['tutor_email'] ?? '');
                    $waitWaBase = (!empty($item['telefono_whatsapp']) && class_exists('WhatsAppContact')) ? WhatsAppContact::url((string)$item['telefono_whatsapp']) : null;
                    $waitWaMsg = 'Hola ' . trim((string)$item['tutor_nombre']) . ', te escribimos desde el Jardín Maternal "Rayito de Luz" respecto a la inscripción de '
                        . $item['infante_nombre'] . ' ' . $item['infante_apellido'] . ' en la lista de espera de ' . $item['nombre_espacio']
                        . ' (posición actual #' . (int)$item['posicion'] . ').';
                    $waitWaUrl = $waitWaBase ? ($waitWaBase . '?text=' . rawurlencode($waitWaMsg)) : null;
                    $waitReturnTo = '/infantes/espera' . ($idEspacio ? ('?id_espacio=' . (int)$idEspacio) : '');
                    $waitEmailPayload = [
                        'id_tutor' => $waitTutorId,
                        'id_infante' => (int)$item['id_infante'],
                        'id_espera' => (int)$item['id_espera'],
                        'tutor_nombre' => trim((string)$item['tutor_apellido'] . ', ' . (string)$item['tutor_nombre']),
                        'tutor_email' => $waitTutorEmail,
                        'asunto' => 'Estado en Lista de Espera (' . $item['nombre_espacio'] . ') — SGIEL',
                        'mensaje' => "Nos comunicamos desde el Jardín Maternal \"Rayito de Luz\" (Fundación Esperanza de Luz) respecto a la solicitud de {$item['infante_nombre']} {$item['infante_apellido']} en {$item['nombre_espacio']}.\n\nActualmente se encuentra en la posición #" . (int)$item['posicion'] . " de la lista de espera FIFO.",
                        'return_to' => $waitReturnTo,
                    ];
                ?>
                    <tr>
                        <td style="white-space: nowrap;"><strong>#<?= (int)$item['posicion'] ?></strong></td>
                        <td style="white-space: nowrap;" data-iso="<?= escape($item['fecha_hora_inscripcion']) ?>" title="<?= escape($item['fecha_hora_inscripcion']) ?>"><?= escape(format_datetime_ar($item['fecha_hora_inscripcion'])) ?></td>
                        <td style="white-space: nowrap;"><?= escape($item['nombre_espacio']) ?></td>
                        <td><strong><?= escape($item['infante_apellido'] . ', ' . $item['infante_nombre']) ?></strong></td>
                        <td><?= escape($item['infante_dni']) ?></td>
                        <td><?= escape($item['tutor_apellido'] . ', ' . $item['tutor_nombre'] . ' (DNI ' . $item['tutor_dni'] . ')') ?></td>
                        <td style="font-size: 0.84rem;">
                            <?php if ($waitWaUrl): ?>
                                <a href="<?= escape($waitWaUrl) ?>" target="_blank" rel="noopener noreferrer" style="color: #15803d; font-weight: 700; text-decoration: none; white-space: nowrap;"><i class="fa-brands fa-whatsapp"></i> <?= escape($item['telefono_whatsapp']) ?></a>
                            <?php else: ?>
                                <?= escape($item['telefono_whatsapp']) ?>
                            <?php endif; ?>
                            <?php if ($waitTutorEmail !== ''): ?>
                                <div style="color: var(--text-muted); font-size: 0.78rem;"><i class="fa-regular fa-envelope"></i> <?= escape($waitTutorEmail) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-purple"><?= escape($item['estado_espera']) ?></span></td>
                        <td style="white-space: nowrap;">
                            <div style="display: inline-flex; gap: 0.3rem; align-items: center;">
                                <?php if (!empty($item['id_infante'])): ?>
                                    <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int)$item['id_infante'] ?>" class="btn btn-secondary" style="margin: 0; padding: 0.28rem 0.58rem; font-size: 0.78rem; text-decoration: none;">
                                        <i class="fa-solid fa-folder-open"></i> Legajo
                                    </a>
                                <?php endif; ?>
                                <?php if ($waitTutorId > 0): ?>
                                    <button type="button" class="btn btn-secondary btn-tutor-email" data-tutor-email-payload="<?= escape(json_encode($waitEmailPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" style="margin: 0; padding: 0.28rem 0.6rem; font-size: 0.78rem; color: #1E4D2B; border-color: #bbf7d0; background: #f0fdf4;">
                                        <i class="fa-solid fa-envelope"></i> Correo
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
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
    var basePath = <?= json_encode(BASE_PATH, JSON_UNESCAPED_SLASHES) ?>;
    var csrfVal = <?= json_encode(csrfToken(), JSON_UNESCAPED_SLASHES) ?>;
    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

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

    document.querySelectorAll('.btn-tutor-email').forEach(function(emailBtn) {
        emailBtn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var p;
            try { p = JSON.parse(emailBtn.getAttribute('data-tutor-email-payload') || '{}'); } catch (e) { return; }
            var offerInfo = p.is_notified_offer
                ? '<div style="background:var(--surface-alt);border:1px solid var(--border);border-left:4px solid #1E4D2B;border-radius:10px;padding:0.75rem 0.95rem;margin-bottom:0.85rem;font-size:0.84rem;">El correo incluirá automáticamente botones de <strong>Aceptar Vacante</strong> y <strong>Rechazar Vacante</strong> (respuesta al correo de la Fundación y enlace directo en SGIEL).</div>'
                : '';
            var bodyHtml =
                offerInfo +
                '<form id="modal-tutor-email-form" method="post" action="' + esc(basePath) + '/tutores/notificar-correo">' +
                    '<input type="hidden" name="csrf" value="' + esc(csrfVal) + '">' +
                    '<input type="hidden" name="id_tutor" value="' + esc(p.id_tutor) + '">' +
                    '<input type="hidden" name="id_infante" value="' + esc(p.id_infante || '') + '">' +
                    '<input type="hidden" name="id_espera" value="' + esc(p.id_espera || '') + '">' +
                    '<input type="hidden" name="return_to" value="' + esc(p.return_to || '/infantes/espera') + '">' +
                    '<label style="font-weight:600;">Correo electrónico del tutor:' +
                        '<input type="email" name="destinatario" maxlength="120" value="' + esc(p.tutor_email || '') + '" placeholder="tutor@correo.com" required>' +
                    '</label>' +
                    '<label style="display:flex;align-items:center;gap:0.5rem;font-size:0.86rem;margin-bottom:0.85rem;cursor:pointer;">' +
                        '<input type="checkbox" name="guardar_email" value="1" ' + (p.tutor_email ? '' : 'checked') + '> Guardar/actualizar este correo en la ficha del tutor' +
                    '</label>' +
                    '<label style="font-weight:600;">Asunto:' +
                        '<input type="text" name="asunto" maxlength="150" value="' + esc(p.asunto || '') + '" required>' +
                    '</label>' +
                    '<label style="font-weight:600;">Mensaje:' +
                        '<textarea name="mensaje" rows="6" maxlength="2000" required style="width:100%;padding:0.55rem 0.75rem;border:1.5px solid var(--border);border-radius:var(--radius);font-family:inherit;font-size:0.92rem;">' + esc(p.mensaje || '') + '</textarea>' +
                    '</label>' +
                '</form>';
            window.SGIELModal.open({
                title: 'Enviar Correo al Tutor — ' + (p.tutor_nombre || 'Responsable'),
                subtitle: 'Notificación institucional vía SMTP (SGIEL)',
                badge: 'Correo SMTP',
                size: 'md',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="submit" form="modal-tutor-email-form" class="btn btn-primary" style="margin:0;background:#1E4D2B;color:#fff;"><i class="fa-solid fa-paper-plane"></i> Enviar Correo</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
        });
    });
});
</script>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
