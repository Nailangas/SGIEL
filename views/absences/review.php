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
<h1>Cancelaciones de inasistencia pendientes</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>
<?php if (!$notices): ?><p>No hay cancelaciones pendientes de revisión.</p><?php else: ?><table><thead><tr><th>Auxiliar</th><th>Fecha</th><th>Turno</th><th>Estado del aviso</th><th>Estado de cobertura</th><th>Decisión</th></tr></thead><tbody>
<?php foreach ($notices as $notice): ?><tr><td><?= escape($notice['apellido'] . ', ' . $notice['nombre']) ?></td><td><?= escape($notice['fecha_ausencia']) ?></td><td><?= escape($notice['turno']) ?></td><td><span class="badge badge-warning animate-pulse"><?= escape($notice['estado']) ?></span></td><td><?= escape($notice['estado_cobertura'] ?? 'Sin asignación') ?></td><td><form method="post" action="<?= escape(BASE_PATH) ?>/ausencias/revision/confirmar"><input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="id_aviso" value="<?= (int) $notice['id_aviso'] ?>"><button name="decision" value="restaurar" class="btn btn-secondary" style="margin-right: 0.5rem;">Restaurar cobertura original</button><button name="decision" value="continuar" class="btn btn-accent">Continuar con el reemplazo</button></form></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?>
<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
