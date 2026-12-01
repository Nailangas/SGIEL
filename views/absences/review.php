<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Cancelaciones de Inasistencia Pendientes de Revisión Directiva';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Cancelaciones de inasistencia — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
<h1>Cancelaciones de inasistencia pendientes <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre revisión de cancelaciones"></i><span class="sgiel-tooltip-content">Cuando un auxiliar anula un aviso de ausencia, Dirección decide si restaura su asignación original o mantiene al suplente.</span></span></h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>

<div style="display: flex; justify-content: flex-end; margin-bottom: 1rem;">
    <a href="<?= escape(BASE_PATH) ?>/asignaciones" class="btn btn-secondary" style="margin: 0; text-decoration: none;">
        <i class="fa-solid fa-arrow-left"></i> Volver a Asignación de Salas
    </a>
</div>

<?php if (!$notices): ?>
<div class="card" style="padding: 2rem; text-align: center; color: var(--text-muted); background: var(--surface); border-radius: var(--radius); border: 1px solid var(--border);">
    <p style="margin: 0; font-size: 1rem;"><i class="fa-solid fa-circle-check mr-1" style="color: var(--primary);"></i> No hay cancelaciones pendientes de revisión.</p>
</div>
<?php else: ?>
<div class="card" style="padding: 0; overflow-x: auto; background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow); margin-bottom: 1.5rem;">
    <table style="width: 100%; border-collapse: collapse; margin: 0;">
        <thead>
            <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
                <th style="padding: 0.75rem 1rem; text-align: left;">Auxiliar</th>
                <th style="padding: 0.75rem 1rem; text-align: left;">Fecha</th>
                <th style="padding: 0.75rem 1rem; text-align: left;">Turno</th>
                <th style="padding: 0.75rem 1rem; text-align: left;">Estado del aviso</th>
                <th style="padding: 0.75rem 1rem; text-align: left;">Estado de cobertura</th>
                <th style="padding: 0.75rem 1rem; text-align: left;">Decisión</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($notices as $notice): ?>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 0.75rem 1rem; font-weight: 600;"><?= escape($notice['apellido'] . ', ' . $notice['nombre']) ?></td>
                <td style="padding: 0.75rem 1rem; white-space: nowrap;" data-iso="<?= escape($notice['fecha_ausencia']) ?>" title="<?= escape($notice['fecha_ausencia']) ?>"><?= escape(format_date_ar($notice['fecha_ausencia'])) ?></td>
                <td style="padding: 0.75rem 1rem;"><?= escape($notice['turno'] === 'Manana' ? 'Mañana' : (string)$notice['turno']) ?></td>
                <td style="padding: 0.75rem 1rem;"><span class="badge badge-warning animate-pulse"><?= escape($notice['estado']) ?></span></td>
                <td style="padding: 0.75rem 1rem;">
                    <?php if (($notice['estado_cobertura'] ?? '') === 'Requiere Suplente'): ?>
                        <span class="badge badge-danger"><?= escape($notice['estado_cobertura']) ?></span>
                    <?php else: ?>
                        <?= escape($notice['estado_cobertura'] ?? 'Sin asignación') ?>
                    <?php endif; ?>
                </td>
                <td style="padding: 0.75rem 1rem;">
                    <form method="post" action="<?= escape(BASE_PATH) ?>/ausencias/revision/confirmar" style="margin: 0; display: inline-flex; gap: 0.5rem; flex-wrap: wrap;">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="id_aviso" value="<?= (int) $notice['id_aviso'] ?>">
                        <button type="submit" name="decision" value="restaurar" class="btn btn-secondary" style="margin-right: 0.5rem;">Restaurar cobertura original</button>
                        <button type="submit" name="decision" value="continuar" class="btn btn-accent" style="background-color: var(--accent); color: #ffffff;">Continuar con el reemplazo</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
