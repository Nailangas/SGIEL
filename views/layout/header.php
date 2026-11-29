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

$realRole = $u['real_role'] ?? ($u['role'] ?? '');
$isAuxPreview = ($u['preview_role'] ?? '') === 'Auxiliar de Sala' && $realRole === 'SuperAdmin';
$isDirectoraReal = $realRole === 'SuperAdmin' && (!empty($u['can_preview_role']) || $isAuxPreview);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='30' fill='%23eaf2eb' stroke='%231E4D2B' stroke-width='3'/%3E%3Cpath d='M32 50V26' stroke='%231E4D2B' stroke-width='4.5' stroke-linecap='round'/%3E%3Cpath d='M32 33C20 33 14 24 14 15c10 0 18 7 18 18z' fill='%231E4D2B'/%3E%3Cpath d='M32 27c12 0 18-9 18-18-10 0-18 7-18 18z' fill='%232E7D32'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,700;9..144,800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap">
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
        <div class="institutional-header__top">
            <div class="institutional-header__identity">
                <div class="institutional-header__brand-row">
                    <!-- Isotipo Sol + Brote -->
                    <div class="institutional-header__logo" aria-hidden="true">
                        <i class="fa-solid fa-sun institutional-header__sun"></i>
                        <i class="fa-solid fa-seedling institutional-header__sprout"></i>
                    </div>
                    <div class="institutional-header__brand-block">
                        <span class="brand-acronym">
                            <svg class="brand-acronym__icon" width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 20V11" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
                                <path d="M12 13.5C7.8 13.5 5 10.6 5 6.8C9.2 6.8 12 9.4 12 13.5Z" fill="#16A34A"/>
                                <path d="M12 11.8C15.8 11.8 18.6 9.1 18.6 5.4C14.8 5.4 12 7.9 12 11.8Z" fill="#34D399"/>
                                <circle cx="17.5" cy="5.5" r="2.1" fill="#F59E0B"/>
                            </svg>
                            <span>S.G.I.E.L.</span>
                        </span>
                        <p class="brand-subtitle">Sistema de Gestión Integral para la Fundación Esperanza de Luz</p>
                    </div>
                </div>
            </div>

            <div class="header-utilities no-print">
                <div class="header-utilities__quick">
                    <a href="<?= escape(BASE_PATH) ?>/" class="institutional-header__btn institutional-header__btn--home" title="Ir a la pantalla de Inicio">
                        <i class="fa-solid fa-house" aria-hidden="true"></i> Inicio
                    </a>
                    <?php if (($u['role'] ?? '') === 'SuperAdmin'): ?>
                    <a href="<?= escape(BASE_PATH) ?>/terminal" class="institutional-header__btn institutional-header__btn--terminal" title="Habilitar Terminal Única de Fichaje">
                        <i class="fa-solid fa-desktop" aria-hidden="true"></i> Terminal
                    </a>
                    <?php endif; ?>
                </div>

                <button type="button" id="theme-toggle-btn" class="btn-theme-toggle" onclick="toggleTheme()" title="Alternar entre modo claro y modo oscuro">
                    <i id="theme-icon" class="fa-solid fa-moon" aria-hidden="true"></i> <span id="theme-label">Modo Oscuro</span>
                </button>

                <?php if ($u): ?>
                <div class="user-role-capsule<?= $isAuxPreview ? ' is-preview-role' : '' ?>" title="<?= $isAuxPreview ? 'Previsualización activa: Auxiliar de Sala' : 'Usuario autenticado en sesión' ?>">
                    <i class="fa-solid fa-circle-user user-role-capsule__icon" aria-hidden="true"></i>
                    <span class="user-role-capsule__name"><?= escape($u['username'] ?? $u['nombre_completo'] ?? $u['role'] ?? 'Usuario') ?></span>
                    <?php if ($isDirectoraReal): ?>
                        <form method="post" action="<?= escape(BASE_PATH) ?>/vista-rol">
                            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                            <select name="role" class="role-capsule-select" aria-label="Cambiar vista de rol" onchange="this.form.submit()">
                                <option value="Directora" <?= !$isAuxPreview ? 'selected' : '' ?>>Directora</option>
                                <option value="Auxiliar de Sala" <?= $isAuxPreview ? 'selected' : '' ?>>Auxiliar de Sala</option>
                            </select>
                        </form>
                        <?php if ($isAuxPreview): ?>
                        <form method="post" action="<?= escape(BASE_PATH) ?>/vista-rol">
                            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                            <button type="submit" name="role" value="Directora">Volver a Directora</button>
                        </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="user-role-capsule__role"><?= escape(($u['funcion_operativa'] ?? '') === 'Auxiliar de Sala' || ($u['role'] ?? '') === 'Personal Pedagogico' || ($u['role'] ?? '') === 'Auxiliar de Sala' ? 'Auxiliar de Sala' : ($u['nombre_rol'] ?? $u['role'] ?? 'Usuario')) ?></span>
                    <?php endif; ?>
                </div>

                <form method="post" action="<?= escape(BASE_PATH) ?>/logout" style="margin: 0;">
                    <input type="hidden" name="csrf" value="<?= escape(function_exists('csrfToken') ? csrfToken() : (string)($_SESSION['csrf'] ?? '')) ?>">
                    <button type="submit" class="institutional-header__btn institutional-header__btn--logout" title="Cerrar sesión de forma segura">
                        <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Salir
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="institutional-header__module-row">
            <h1 class="page-module-title"><?= escape($pageHeading ?? $pageTitle) ?></h1>
            <div class="institutional-header__status">
                <span class="badge-online">
                    <span class="status-dot online"></span> Red LAN Activa
                </span>
                <span class="institutional-header__clock-inline no-print" title="Hora oficial local">
                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                    <span id="live-clock-time"><?= date('H:i:s') ?></span>
                </span>
            </div>
        </div>
    </div>
</header>
