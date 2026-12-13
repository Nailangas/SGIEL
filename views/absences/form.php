<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Aviso de Inasistencia o Demora de Auxiliar';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Aviso de inasistencia — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
<h1>Aviso de inasistencia o demora</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>

<?php if ($error !== ''): ?><p role="alert" class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation mr-1"></i> <?= escape($error) ?></p><?php endif; ?>
<?php if ($success !== ''): ?><p class="alert alert-success"><i class="fa-solid fa-circle-check mr-1"></i> <?= escape($success) ?></p><?php endif; ?>

<div style="background: var(--surface-alt); padding: 1rem 1.25rem; border-radius: var(--radius); margin-bottom: 1.5rem; border: 1.5px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.65rem;">
    <p style="margin: 0; font-weight: 600; color: var(--primary);"><i class="fa-solid fa-user-clock mr-1"></i> Auxiliar: <?= escape($aux['apellido'] . ', ' . $aux['nombre']) ?></p>
    <a href="<?= escape(BASE_PATH) ?>/disponibilidad" class="btn btn-secondary" style="margin: 0; padding: 0.38rem 0.85rem; font-size: 0.82rem; font-weight: 700; text-decoration: none;"><i class="fa-solid fa-calendar-check mr-1"></i> Mi Disponibilidad</a>
</div>

<div class="card" style="margin-bottom: 2rem; background: var(--surface); padding: 1.5rem; border-radius: var(--radius); border: 1px solid var(--border); box-shadow: var(--shadow-sm);">
    <h3 style="margin-top: 0; margin-bottom: 1rem; color: var(--primary); display: flex; align-items: center; gap: 0.5rem;">
        <i class="fa-solid fa-envelope-open-text"></i> Cargar Notificación de Ausencia o Demora
    </h3>
    <form method="post" action="<?= escape(BASE_PATH) ?>/ausencias">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.75rem; margin-bottom: 1rem;">
            <label style="font-weight: 600; font-size: 0.9rem;">Tipo de novedad
                <select name="tipo_novedad" required>
                    <option value="Inasistencia Total"<?= ($old['tipo_novedad'] ?? '') === 'Inasistencia Total' ? ' selected' : '' ?>>Inasistencia Total</option>
                    <option value="Llegada Tardía"<?= ($old['tipo_novedad'] ?? '') === 'Llegada Tardía' ? ' selected' : '' ?>>Llegada Tardía</option>
                </select>
            </label>
            <label style="font-weight: 600; font-size: 0.9rem;">Fecha
                <input type="date" name="fecha" min="<?= date('Y-m-d') ?>" value="<?= escape($old['fecha'] ?? '') ?>" required>
            </label>
            <label style="font-weight: 600; font-size: 0.9rem;">Turno
                <select name="turno" required>
                    <option value="Manana"<?= ($old['turno'] ?? '') === 'Manana' ? ' selected' : '' ?>>Mañana</option>
                    <option value="Tarde"<?= ($old['turno'] ?? '') === 'Tarde' ? ' selected' : '' ?>>Tarde</option>
                </select>
            </label>
            <label style="font-weight: 600; font-size: 0.9rem;">Motivo
                <select name="motivo" required>
                    <option value="Salud"<?= ($old['motivo'] ?? '') === 'Salud' ? ' selected' : '' ?>>Salud</option>
                    <option value="Estudio"<?= ($old['motivo'] ?? '') === 'Estudio' ? ' selected' : '' ?>>Estudio</option>
                    <option value="Trámite personal"<?= ($old['motivo'] ?? '') === 'Trámite personal' ? ' selected' : '' ?>>Trámite personal</option>
                    <option value="Fuerza mayor"<?= ($old['motivo'] ?? '') === 'Fuerza mayor' ? ' selected' : '' ?>>Fuerza mayor</option>
                </select>
            </label>
        </div>

        <label style="font-weight: 600; font-size: 0.9rem; margin-bottom: 1rem;">Observación breve
            <textarea name="observacion" maxlength="255" rows="2" placeholder="Detalle aclaratorio breve sobre la inasistencia..."><?= escape($old['observacion'] ?? '') ?></textarea>
        </label>

        <div style="margin: 1.25rem 0;">
            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 500;">
                <input type="checkbox" required style="width: 1.15rem; height: 1.15rem; accent-color: var(--accent);"> Confirmo el envío del aviso
            </label>
        </div>

        <div style="display: flex; justify-content: flex-end;">
            <button type="submit" class="btn btn-accent" style="background-color: var(--accent); color: #ffffff;">
                <i class="fa-solid fa-paper-plane mr-1"></i> Enviar aviso
            </button>
        </div>
    </form>
</div>

<div class="card" style="background: var(--surface); padding: 1.5rem; border-radius: var(--radius); border: 1px solid var(--border); box-shadow: var(--shadow-sm); margin-bottom: 1.5rem;">
    <h2 style="margin-top: 0; margin-bottom: 1rem; color: var(--primary); font-size: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
        <i class="fa-solid fa-clock-rotate-left"></i> Mis avisos
        <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre avisos de inasistencia"></i><span class="sgiel-tooltip-content">Podés informar ausencias o demoras y anular un aviso pendiente antes de su fecha. Al anular, Dirección revisa si restaura tu custodia.</span></span>
    </h2>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: var(--primary); color: #ffffff;">
                    <th style="padding: 0.75rem 0.85rem; text-align: left;">Fecha</th>
                    <th style="padding: 0.75rem 0.85rem; text-align: left;">Turno</th>
                    <th style="padding: 0.75rem 0.85rem; text-align: left;">Tipo</th>
                    <th style="padding: 0.75rem 0.85rem; text-align: left;">Motivo</th>
                    <th style="padding: 0.75rem 0.85rem; text-align: left;">Estado</th>
                    <th style="padding: 0.75rem 0.85rem; text-align: left;">Estado de cobertura</th>
                    <th style="padding: 0.75rem 0.85rem; text-align: left;">Alerta</th>
                    <th style="padding: 0.75rem 0.85rem; text-align: left;">Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($notices as $notice): ?>
                <tr data-absence-notice><td data-iso="<?= escape($notice['fecha_ausencia']) ?>" title="<?= escape($notice['fecha_ausencia']) ?>" style="white-space: nowrap;"><?= escape(format_date_ar($notice['fecha_ausencia'])) ?></td><td><?= escape(($notice['turno'] ?? '') === 'Manana' ? 'Mañana' : (string)($notice['turno'] ?? '')) ?></td><td><?= escape($notice['tipo_novedad'] ?? 'Histórico sin tipo') ?></td><td><?= escape($notice['motivo']) ?></td><td><?= escape($notice['estado']) ?></td><td><?= escape($notice['estado_cobertura'] ?? 'Sin asignación') ?></td><td><?= escape($notice['alerta_prioridad'] ?? 'Sin alerta') ?></td><td><?php if ($notice['estado'] === 'Vigente'): ?><form method="post" action="<?= escape(BASE_PATH) ?>/ausencias/anular" style="margin: 0;"><input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="id_aviso" value="<?= (int) $notice['id_aviso'] ?>"><button type="submit" class="btn btn-secondary" style="font-size: 0.8rem; padding: 0.25rem 0.5rem;">Anular y solicitar revisión</button></form><?php endif; ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($notices)): ?>
                <tr>
                    <td colspan="8" style="padding: 1.5rem; text-align: center; color: var(--text-muted);">No registrás avisos de inasistencia cargados.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p style="color: var(--text-muted); font-size: 0.88rem; margin-top: 1rem; margin-bottom: 0;">
        <i class="fa-solid fa-circle-info mr-1" style="color: var(--primary);"></i>
        Una anulación conserva la cobertura y queda pendiente hasta la decisión explícita de la Directora.
    </p>
</div>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
