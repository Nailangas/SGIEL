<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php') && function_exists('currentUser') && currentUser();
$heading = $statusHeading ?? 'Estado de Terminal de Fichaje';
$messageText = $statusMessage ?? 'Terminal no habilitada.';
$detailText = $statusDetail ?? 'Solicitá a la Dirección habilitar este dispositivo desde una conexión segura o entorno local autorizado.';
$iconClass = $statusIcon ?? 'fa-solid fa-triangle-exclamation';

if ($hasLayout) {
    $pageHeading = $heading;
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($heading) ?> — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
</head>
<body class="operational-shell">
<?php require dirname(__DIR__) . '/layout/particles.php'; ?>
<main id="main-content" style="max-width: 660px; margin: 8vh auto 2rem; flex: 0 0 auto;">
<?php } ?>

<div style="max-width: 620px; margin: 1.5rem auto;">
    <div class="card" style="background: var(--surface); padding: 2rem; border: 1.5px solid var(--border); border-top: 5px solid #4A235A; border-radius: var(--radius-lg); box-shadow: var(--shadow); text-align: center;">
        <div style="width: 60px; height: 60px; margin: 0 auto 1rem; border-radius: 50%; background: #FEE2E2; color: #991B1B; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; border: 1.5px solid #FCA5A5;">
            <i class="<?= escape($iconClass) ?>" aria-hidden="true"></i>
        </div>
        <h2 style="margin: 0 0 0.5rem; color: var(--primary); font-size: 1.35rem; font-weight: 800;"><?= escape($messageText) ?></h2>
        <p style="margin: 0 0 1.5rem; color: var(--text-muted); font-size: 0.94rem; line-height: 1.55;">
            <?= escape($detailText) ?>
        </p>
        <div style="display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap;">
<?php if (!empty($statusPunchReturn)): ?>
            <a href="<?= escape(BASE_PATH) ?>/fichaje" class="btn btn-accent" style="margin: 0; background-color: #4A235A; color: #ffffff; text-decoration: none;">
                <i class="fa-solid fa-arrow-left"></i> Volver al fichaje
            </a>
<?php else: ?>
            <a href="<?= escape(BASE_PATH) ?>/" class="btn btn-accent" style="margin: 0; background-color: #4A235A; color: #ffffff; text-decoration: none;">
                <i class="fa-solid fa-house"></i> Volver al inicio
            </a>
<?php endif; ?>
            <?php if ($hasLayout): ?>
            <a href="<?= escape(BASE_PATH) ?>/terminal" class="btn btn-secondary" style="margin: 0; text-decoration: none;">
                <i class="fa-solid fa-desktop"></i> Ir a Habilitar Terminal
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main>
</body>
</html>
<?php endif; ?>
