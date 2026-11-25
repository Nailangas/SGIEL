<?php
$pageHeading = 'Consulta sanitaria preventiva';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>
<section>
    <h2>Información preventiva acotada</h2>
    <p>Esta consulta no incluye diagnósticos ni historia clínica.</p>
    <?php if (!$detail): ?>
        <ul><?php foreach ($infants as $infant): ?><li><a href="<?= escape(BASE_PATH) ?>/salud-preventiva?id=<?= (int)$infant['id_infante'] ?>"><?= escape($infant['apellido'] . ', ' . $infant['nombre']) ?></a></li><?php endforeach; ?></ul>
    <?php else: ?>
        <p><a href="<?= escape(BASE_PATH) ?>/salud-preventiva">Volver a la lista</a></p>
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
