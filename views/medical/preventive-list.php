<?php
$pageHeading = 'Consulta sanitaria preventiva';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>
<section class="card" style="background: var(--surface); border: 1px solid var(--border); border-top: 4px solid var(--primary); border-radius: var(--radius-lg); padding: 1.5rem; box-shadow: var(--shadow-sm);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.65rem; margin-bottom: 0.85rem;">
        <div>
            <h2 style="margin: 0; color: var(--primary);">Información preventiva acotada <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre salud preventiva"></i><span class="sgiel-tooltip-content">Muestra únicamente alergias alimentarias, dietas sustitutas y alertas de vacunación indispensables para el cuidado en sala, reservando diagnósticos a Dirección.</span></span></h2>
            <p style="margin: 0.25rem 0 0; color: var(--text-muted); font-size: 0.88rem;">Esta consulta no incluye diagnósticos ni historia clínica.</p>
        </div>
        <div style="display: flex; gap: 0.45rem; flex-wrap: wrap;">
            <a href="<?= escape(BASE_PATH) ?>/asistencia" class="btn btn-primary" style="margin: 0; background-color: #1E4D2B; color: #ffffff; font-size: 0.84rem; padding: 0.42rem 0.85rem; text-decoration: none;"><i class="fa-solid fa-clipboard-user mr-1"></i> Ir a Asistencia</a>
            <a href="<?= escape(BASE_PATH) ?>/" class="btn btn-secondary" style="margin: 0; font-size: 0.84rem; padding: 0.42rem 0.85rem; text-decoration: none;">&larr; Volver al inicio</a>
        </div>
    </div>
    <?php if (!$detail): ?>
        <ul><?php foreach ($infants as $infant): ?><li><a href="<?= escape(BASE_PATH) ?>/salud-preventiva?id=<?= (int)$infant['id_infante'] ?>"><?= escape($infant['apellido'] . ', ' . $infant['nombre']) ?></a></li><?php endforeach; ?></ul>
    <?php else: ?>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.85rem;">
            <a href="<?= escape(BASE_PATH) ?>/salud-preventiva" class="btn btn-secondary" style="margin: 0; font-size: 0.82rem; padding: 0.35rem 0.75rem; text-decoration: none;">&larr; Volver a la lista</a>
            <?php if (!empty($infants[0]['id_infante'])): ?>
                <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int)$infants[0]['id_infante'] ?>" class="btn btn-secondary" style="margin: 0; font-size: 0.82rem; padding: 0.35rem 0.75rem; text-decoration: none;"><i class="fa-solid fa-folder-open mr-1"></i> Ver Legajo</a>
            <?php endif; ?>
        </div>
        <h3><?= escape($infants[0]['apellido'] . ', ' . $infants[0]['nombre']) ?></h3>
        <?php if (!$record): ?><p>Sin ficha preventiva registrada.</p><?php else: ?>
        <p>Grupo sanguíneo: <?= escape((string)($record['grupo_sanguineo'] ?? 'No registrado')) ?> <?= escape((string)($record['factor_rh'] ?? '')) ?></p>
        <h4>Alergias activas</h4>
        <?php if (!$record['alergias']): ?><p>Sin alergias activas registradas.</p><?php else: ?><ul><?php foreach ($record['alergias'] as $a): ?><li><?= escape($a['alergeno']) ?> — <?= escape($a['severidad']) ?> — <?= escape($a['menu_sustituto_indicado']) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <h4>Alertas preventivas</h4>
        <?php if (!$record['alertas']): ?><p>Sin alertas preventivas vinculadas.</p><?php else: ?><ul><?php foreach ($record['alertas'] as $alert): ?><li><?= escape($alert['tipo_alerta']) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <p>Vencimiento del último apto: <?= escape((string)($record['apto_vencimiento'] ?? 'No registrado')) ?></p>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
