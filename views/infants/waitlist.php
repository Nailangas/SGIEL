<?php
$pageHeading = 'Lista de Espera Dinámica (Política FIFO — CU-22)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>

<div style="margin-bottom: 1rem;">
    <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn btn-secondary">&larr; Volver al padrón de infantes</a>
</div>

    <?php if ($error !== ''): ?>
        <p role="alert"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success"><?= escape($success) ?></p>
    <?php endif; ?>

    <div style="background: var(--surface-alt); padding: 1.25rem; border-radius: var(--radius); margin-bottom: 1.5rem; border: 1.5px solid var(--border);">
    <h2 style="margin: 0 0 0.5rem;"><i class="fa-solid fa-user-plus mr-1"></i> Inscribir nuevo aspirante en cola de espera</h2>
    <p style="color: var(--text-muted); font-size: 0.88rem; margin: 0 0 1rem;"><em>Requisito de negocio (CU-22): Sólo se permite encolar en salitas cuyo cupo disponible se encuentre completamente agotado (0 vacantes).</em></p>

    <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/espera/encolar">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">

        <fieldset>
            <legend>Datos del Infante Postulante</legend>
            <label>DNI Infante:
                <input type="text" name="dni_infante" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." required>
            </label>
            <label>Nombre:
                <input type="text" name="nombre_infante" required maxlength="80">
            </label>
            <label>Apellido:
                <input type="text" name="apellido_infante" required maxlength="80">
            </label>
            <label>Fecha de Nacimiento:
                <input type="date" name="fecha_nacimiento" max="<?= escape(InfantBirthDate::today()) ?>" required>
            </label>
        </fieldset>

        <fieldset>
            <legend>Tutor Responsable</legend>
            <label>DNI Tutor:
                <input type="text" name="dni_tutor" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." required>
            </label>
            <label>Nombre Tutor:
                <input type="text" name="tutor_nombre" placeholder="Nombre completo" maxlength="80">
            </label>
            <label>Apellido Tutor:
                <input type="text" name="tutor_apellido" placeholder="Apellido" maxlength="80">
            </label>
            <label>Teléfono WhatsApp:
                <input type="tel" name="tutor_telefono" placeholder="+54 9 ..." maxlength="25">
            </label>
        </fieldset>

        <fieldset>
            <legend>Salita o Taller Solicitado</legend>
            <label>Salita:
                <select name="id_espacio" required>
                    <option value="">Seleccione salita...</option>
                    <?php foreach ($spaces as $s): ?>
                        <option value="<?= (int)$s['id_espacio'] ?>">
                            <?= escape($s['nombre_espacio']) ?> (Cupo libre: <?= (int)$s['cupo_disponible'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </fieldset>

        <button type="submit" style="background: #27ae60; color: white; padding: 10px 16px; margin-top: 10px;">
            Verificar y Encolar Aspirante
        </button>
    </form>

    <h2>Ofertas de vacante — CU-23</h2>
    <p>La Directora registra manualmente la respuesta del tutor. Aceptar reserva el lugar pendiente de matrícula; no matricula ni descuenta el cupo físico. Rechazar promueve automáticamente al siguiente aspirante FIFO elegible. El vencimiento de cada oferta no cambia al modificar el plazo general.</p>
    <?php foreach ($offers as $offer): ?>
        <section>
            <p><?= escape($offer['apellido'] . ', ' . $offer['nombre'] . ' — ' . $offer['nombre_espacio']) ?>:
                <?= escape($offer['estado_espera']) ?>. Vencimiento: <?= escape($offer['fecha_hora_vencimiento'] ?? 'Legado: requiere comprobar el plazo') ?></p>
            <?php if ($offer['estado_espera'] === 'Vacante Notificada'): ?>
                <?php foreach (['aceptar' => 'Aceptar vacante', 'rechazar' => 'Rechazar vacante'] as $action => $label): ?>
                    <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/espera/<?= escape($action) ?>">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="id_espera" value="<?= (int)$offer['id_espera'] ?>">
                        <input type="hidden" name="id_espacio" value="<?= (int)$offer['id_espacio_solicitado'] ?>">
                        <button type="submit"><?= escape($label) ?></button>
                    </form>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <h2>Cola de espera actual (Orden estricto de prelación FIFO)</h2>
    <?php if (empty($waitlist)): ?>
        <p><em>No hay aspirantes registrados en espera para las salitas seleccionadas.</em></p>
    <?php else: ?>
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
                        <td><strong>#<?= (int)$item['posicion'] ?></strong></td>
                        <td><?= escape($item['fecha_hora_inscripcion']) ?></td>
                        <td><?= escape($item['nombre_espacio']) ?></td>
                        <td><strong><?= escape($item['infante_apellido'] . ', ' . $item['infante_nombre']) ?></strong></td>
                        <td><?= escape($item['infante_dni']) ?></td>
                        <td><?= escape($item['tutor_apellido'] . ', ' . $item['tutor_nombre'] . ' (DNI ' . $item['tutor_dni'] . ')') ?></td>
                        <td><?= escape($item['telefono_whatsapp']) ?></td>
                        <td><span class="badge badge-purple"><?= escape($item['estado_espera']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
