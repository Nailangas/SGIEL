<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Aviso de Inasistencia o Demora de Auxiliar (CU-11)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Aviso de inasistencia — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
<h1>Aviso de inasistencia o demora</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>
<?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
<?php if ($success !== ''): ?><p class="alert alert-success"><?= escape($success) ?></p><?php endif; ?>
<div style="background: var(--surface-alt); padding: 1rem 1.25rem; border-radius: var(--radius); margin-bottom: 1.5rem; border: 1.5px solid var(--border);">
    <p style="margin: 0; font-weight: 600; color: var(--primary);"><i class="fa-solid fa-user-clock mr-1"></i> Auxiliar: <?= escape($aux['apellido'] . ', ' . $aux['nombre']) ?></p>
</div>
<form method="post" action="<?= escape(BASE_PATH) ?>/ausencias">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<label>Tipo de novedad<select name="tipo_novedad" required><option value="Inasistencia Total">Inasistencia Total</option><option value="Llegada Tardía">Llegada Tardía</option></select></label>
<label>Fecha<input type="date" name="fecha" min="<?= date('Y-m-d') ?>" required></label>
<label>Turno<select name="turno" required><option value="Manana">Mañana</option><option value="Tarde">Tarde</option></select></label>
<label>Motivo<select name="motivo" required><option value="Salud">Salud</option><option value="Estudio">Estudio</option><option value="Trámite personal">Trámite personal</option><option value="Fuerza mayor">Fuerza mayor</option></select></label>
<label>Observación breve<textarea name="observacion" maxlength="255"></textarea></label>
<label><input type="checkbox" required> Confirmo el envío del aviso</label><button>Enviar aviso</button>
</form>
<h2>Mis avisos</h2><table><thead><tr><th>Fecha</th><th>Turno</th><th>Tipo</th><th>Motivo</th><th>Estado</th><th>Estado de cobertura</th><th>Alerta</th><th>Acción</th></tr></thead><tbody>
<?php foreach ($notices as $notice): ?><tr data-absence-notice><td><?= escape($notice['fecha_ausencia']) ?></td><td><?= escape($notice['turno']) ?></td><td><?= escape($notice['tipo_novedad'] ?? 'Histórico sin tipo') ?></td><td><?= escape($notice['motivo']) ?></td><td><?= escape($notice['estado']) ?></td><td><?= escape($notice['estado_cobertura'] ?? 'Sin asignación') ?></td><td><?= escape($notice['alerta_prioridad'] ?? 'Sin alerta') ?></td><td><?php if ($notice['estado'] === 'Vigente'): ?><form method="post" action="<?= escape(BASE_PATH) ?>/ausencias/anular"><input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="id_aviso" value="<?= (int) $notice['id_aviso'] ?>"><button>Anular y solicitar revisión</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table>
<p style="color: var(--text-muted); font-size: 0.88rem; margin-top: 1rem;">Una anulación conserva la cobertura y queda pendiente hasta la decisión explícita de la Directora.</p>
<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
