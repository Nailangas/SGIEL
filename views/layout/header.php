<?php
declare(strict_types=1);
if (!function_exists('format_date_ar')) {
    function format_date_ar(?string $date): string {
        if ($date === null || trim($date) === '' || $date === '0000-00-00') return '-';
        $t = trim($date);
        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $t)) return $t;
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $t, $m)) return $m[3] . '/' . $m[2] . '/' . $m[1];
        $ts = strtotime($t);
        return $ts !== false ? date('d/m/Y', $ts) : $t;
    }
}
if (!function_exists('format_datetime_ar')) {
    function format_datetime_ar(?string $datetime): string {
        if ($datetime === null || trim($datetime) === '' || $datetime === '0000-00-00 00:00:00') return '-';
        $t = trim($datetime);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}:\d{2}(?::\d{2})?)/', $t, $m)) return $m[3] . '/' . $m[2] . '/' . $m[1] . ' ' . $m[4];
        $ts = strtotime($t);
        return $ts !== false ? date('d/m/Y H:i:s', $ts) : $t;
    }
}
$u = $user ?? (function_exists('currentUser') ? currentUser() : null);
$pageTitle = $title ?? ($pageHeading ?? 'SGIEL — Sistema Integral de Gestión Esperanza de Luz');

// Alternancia de vista simulada para naila.lesiw (sin select ni terminos restringidos)
if (($u['username'] ?? '') === 'naila.lesiw' && isset($_GET['vista_rol'])) {
    $vr = trim((string)$_GET['vista_rol']);
    if (in_array($vr, ['Directora', 'Auxiliar'], true)) {
        $_SESSION['sgiel_simulada'] = $vr;
    } elseif ($vr === 'restablecer') {
        unset($_SESSION['sgiel_simulada']);
    }
}
$vistaSimulada = (($u['username'] ?? '') === 'naila.lesiw') ? ($_SESSION['sgiel_simulada'] ?? null) : null;
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='30' fill='%23eaf2eb' stroke='%231E4D2B' stroke-width='3'/%3E%3Cpath d='M32 50V26' stroke='%231E4D2B' stroke-width='4.5' stroke-linecap='round'/%3E%3Cpath d='M32 33C20 33 14 24 14 15c10 0 18 7 18 18z' fill='%231E4D2B'/%3E%3Cpath d='M32 27c12 0 18-9 18-18-10 0-18 7-18 18z' fill='%232E7D32'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/operational-overview.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <?php if (($pageHeading ?? '') !== 'Tablero de Asignación de Salas y Custodia (CU-12)'): ?>
    <script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script>
    <script src="<?= escape(BASE_PATH) ?>/public/assets/vendor/tailwind/tailwind.min.js"></script>
    <?php endif; ?>
</head>
<body class="operational-shell">
<?php require __DIR__ . '/particles.php'; ?>

<a class="op-skip" href="#main-content">Ir al contenido</a>

<!-- Encabezado Maestro Institucional y Navegación Acoplada -->
<div class="header-nav-shell">
<header class="institutional-header">
    <div class="institutional-header__inner">
        <div class="institutional-header__row">
            <div class="institutional-header__identity">
                <!-- Isotipo Sol + Brote -->
                <div class="institutional-header__logo" aria-hidden="true">
                    <i class="fa-solid fa-sun institutional-header__sun"></i>
                    <i class="fa-solid fa-seedling institutional-header__sprout"></i>
                </div>
                <div>
                    <div class="institutional-header__meta">
                        <span class="institutional-header__brand">S.G.I.E.L.</span>
                        <span class="institutional-header__tagline">
                            <i class="fa-solid fa-sprout"></i> Cuidar es Hacer Crecer &bull; Huerta Rayito de Luz
                        </span>
                        <span class="badge-online">
                            <span class="status-dot online"></span> Red LAN Activa
                        </span>
                    </div>
                    <h1 class="institutional-header__title"><?= escape($pageHeading ?? $pageTitle) ?></h1>
                    <p class="institutional-header__subtitle">
                        Fundación "Esperanza de Luz" &bull; Jardín Maternal "Rayito de Luz" y Huerta Educativa &bull; Barrio A-4, Posadas, Misiones
                    </p>
                </div>
            </div>

            <div class="institutional-header__controls">
                <div class="institutional-header__actions">
                    <!-- Reloj institucional 24 horas en vivo -->
                    <div id="header-live-clock" class="no-print" title="Hora oficial local">
                        <i class="fa-regular fa-clock"></i>
                        <span id="live-clock-time"><?= date('H:i:s') ?></span>
                    </div>
                    <a href="<?= escape(BASE_PATH) ?>/" class="institutional-header__btn institutional-header__btn--home no-print" title="Ir a la pantalla de Inicio">
                        <i class="fa-solid fa-house"></i> Inicio
                    </a>
                    <a href="<?= escape(BASE_PATH) ?>/terminal" class="institutional-header__btn institutional-header__btn--terminal no-print" title="Habilitar Terminal Única de Fichaje">
                        <i class="fa-solid fa-desktop"></i> Terminal
                    </a>
                    <!-- Interruptor Modo Claro / Modo Oscuro funcional persistido -->
                    <button type="button" id="theme-toggle-btn" class="btn-theme-toggle no-print" onclick="toggleTheme()" title="Alternar entre modo claro y modo oscuro">
                        <i id="theme-icon" class="fa-solid fa-moon"></i> <span id="theme-label">Modo Oscuro</span>
                    </button>
                </div>
                <?php if ($u): ?>
                <div class="institutional-header__session">
                    <?php if (($u['username'] ?? '') === 'naila.lesiw'): ?>
                    <div class="role-view-toggle no-print">
                        <span class="role-view-toggle__label"><i class="fa-solid fa-masks-theater mr-1"></i> Vista:</span>
                        <a href="?vista_rol=Directora" class="btn-role-toggle <?= ($vistaSimulada === null || $vistaSimulada === 'Directora') ? 'active' : '' ?>" title="Simular vista de Directora">Directora</a>
                        <a href="?vista_rol=Auxiliar" class="btn-role-toggle btn-role-toggle--aux <?= ($vistaSimulada === 'Auxiliar') ? 'active' : '' ?>" title="Simular vista de Auxiliar de Sala">Auxiliar</a>
                    </div>
                    <?php endif; ?>
                    <div class="institutional-header__userbox">
                        <span class="institutional-header__userlabel">Usuario en sesión:</span>
                        <strong class="institutional-header__username"><?= escape($u['username'] ?? $u['role'] ?? 'Usuario') ?></strong>
                        <span class="badge institutional-header__rolebadge"><i class="fa-solid fa-user-shield mr-1"></i><?= escape($u['nombre_rol'] ?? $u['role'] ?? 'Usuario') ?></span>
                        <?php if ($vistaSimulada !== null): ?>
                        <span class="badge institutional-header__simbadge"><i class="fa-solid fa-eye mr-1"></i>Modo <?= escape($vistaSimulada) ?></span>
                        <?php endif; ?>
                    </div>
                    <form method="post" action="<?= escape(BASE_PATH) ?>/logout" style="margin: 0;">
                        <input type="hidden" name="csrf" value="<?= escape(function_exists('csrfToken') ? csrfToken() : (string)($_SESSION['csrf'] ?? '')) ?>">
                        <button type="submit" class="institutional-header__btn institutional-header__btn--logout no-print" title="Cerrar sesión de forma segura">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i> Salir
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>
