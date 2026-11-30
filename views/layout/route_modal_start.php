<?php
declare(strict_types=1);
$modalTitle = (string)($modalTitle ?? 'Detalle');
$modalPageTitle = (string)($modalPageTitle ?? ($modalTitle . ' — SGIEL'));
$modalHeading = (string)($modalHeading ?? $modalTitle);
$modalSubtitle = (string)($modalSubtitle ?? '');
$modalBadge = (string)($modalBadge ?? '');
$modalSize = in_array($modalSize ?? 'md', ['md', 'lg', 'xl'], true) ? (string)$modalSize : 'md';
$modalCloseUrl = isset($modalCloseUrl) ? (string)$modalCloseUrl : (BASE_PATH . '/');
$modalVariantClass = !empty($modalDanger) ? ' glass-modal--danger' : '';
$modalHideNav = !empty($modalHideNav);

$hasRouteLayout = !$modalHideNav
    && is_file(__DIR__ . '/header.php')
    && is_file(__DIR__ . '/nav.php')
    && is_file(__DIR__ . '/footer.php')
    && function_exists('currentUser')
    && (bool)currentUser();

if ($hasRouteLayout) {
    $pageHeading = $modalHeading;
    $title = $modalPageTitle;
    require __DIR__ . '/header.php';
    require __DIR__ . '/nav.php';
} else {
    ?><!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($modalPageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='30' fill='%23eaf2eb' stroke='%231E4D2B' stroke-width='3'/%3E%3Cpath d='M32 50V26' stroke='%231E4D2B' stroke-width='4.5' stroke-linecap='round'/%3E%3Cpath d='M32 33C20 33 14 24 14 15c10 0 18 7 18 18z' fill='%231E4D2B'/%3E%3Cpath d='M32 27c12 0 18-9 18-18-10 0-18 7-18 18z' fill='%232E7D32'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script>
</head>
<body class="operational-shell sgiel-modal-open">
<?php if (is_file(__DIR__ . '/particles.php')) require __DIR__ . '/particles.php'; ?>
<main id="main-content" style="position: relative; z-index: 10;">
<?php } ?>
<div class="glass-modal-backdrop is-open js-route-modal-backdrop" role="presentation" aria-hidden="false"<?= $modalCloseUrl !== '' ? ' data-close-url="' . escape($modalCloseUrl) . '"' : '' ?>>
    <div class="glass-modal glass-modal--<?= escape($modalSize) . $modalVariantClass ?>" role="dialog" aria-modal="true" aria-labelledby="sgiel-route-modal-title" tabindex="-1">
        <header class="glass-modal__header">
            <div class="glass-modal__heading">
                <div class="glass-modal__title-row">
                    <h1 id="sgiel-route-modal-title" class="glass-modal__title"><?= escape($modalTitle) ?></h1>
                    <?php if ($modalBadge !== ''): ?>
                        <span class="glass-modal__badge"><?= escape($modalBadge) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($modalSubtitle !== ''): ?>
                    <p class="glass-modal__subtitle"><?= escape($modalSubtitle) ?></p>
                <?php endif; ?>
            </div>
            <?php if ($modalCloseUrl !== ''): ?>
                <a href="<?= escape($modalCloseUrl) ?>" class="glass-modal__close" style="text-decoration: none;" aria-label="Cerrar ventana modal">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </header>
        <div class="glass-modal__body">
