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
$pageTitle = $title ?? (isset($pageHeading) && trim((string)$pageHeading) !== ''
    ? trim((string)$pageHeading) . ' — S.G.I.E.L.'
    : 'S.G.I.E.L. — Sistema de Gestión Integral');

$showConsultant = $u && in_array($u['role'] ?? '', ['SuperAdmin', 'Directora'], true) && empty($u['preview_role']);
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
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css?v=<?= (int)(@filemtime(dirname(__DIR__, 2) . '/public/style.css') ?: 1) ?>">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/operational-overview.css?v=<?= (int)(@filemtime(dirname(__DIR__, 2) . '/public/operational-overview.css') ?: 1) ?>">
    <?php if ($showConsultant): ?>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/consultant.css?v=<?= (int)(@filemtime(dirname(__DIR__, 2) . '/public/consultant.css') ?: 1) ?>">
    <script src="<?= escape(BASE_PATH) ?>/public/consultant.js?v=<?= (int)(@filemtime(dirname(__DIR__, 2) . '/public/consultant.js') ?: 1) ?>" defer></script>
    <?php endif; ?>
    <?php if (!empty($extraStylesheet)): ?>
    <link rel="stylesheet" href="<?= escape(BASE_PATH . (string)$extraStylesheet) ?>">
    <?php endif; ?>
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js?v=<?= (int)(@filemtime(dirname(__DIR__, 2) . '/public/sgiel-ui.js') ?: 1) ?>" defer></script>
    <?php if (($pageHeading ?? '') !== 'Tablero de Asignación de Salas y Custodia'): ?>
    <script src="<?= escape(BASE_PATH) ?>/public/assets/vendor/tailwind/tailwind.min.js"></script>
    <?php endif; ?>
</head>
<body class="operational-shell">
<?php require __DIR__ . '/particles.php'; ?>

<a class="op-skip" href="#main-content">Ir al contenido</a>

<!-- Encabezado Maestro Institucional y Navegación Acoplada -->
<div class="header-nav-shell">
<header class="institutional-header institutional-header--sidebar-compact">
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
                        <span class="brand-acronym"><span>S.G.I.E.L.</span></span>
                        <p class="brand-subtitle">Sistema de Gestión Integral para la Fundación Esperanza de Luz</p>
                    </div>
                </div>
            </div>

            <div class="header-utilities no-print">
                <div class="header-utilities__quick">
                    <?php
                    $headerPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
                    if (BASE_PATH !== '' && str_starts_with($headerPath, BASE_PATH . '/')) {
                        $headerPath = substr($headerPath, strlen(BASE_PATH));
                    }
                    $isCalendarActive = str_starts_with($headerPath, '/calendario-infantil');
                    ?>
                    <?php if (in_array($u['role'] ?? '', ['SuperAdmin', 'Personal Pedagogico'], true) && empty($u['preview_role'])): ?>
                    <a class="institutional-header__btn institutional-header__btn--calendar<?= $isCalendarActive ? ' is-active' : '' ?>" href="<?= escape(BASE_PATH) ?>/calendario-infantil"<?= $isCalendarActive ? ' aria-current="page"' : '' ?>><i class="fa-regular fa-calendar-days" aria-hidden="true"></i> Calendario infantil</a>
                    <?php endif; ?>
                    <?php if (($u['role'] ?? '') === 'SuperAdmin' && (!array_key_exists('can_preview_role', $u) || !empty($u['can_preview_role']))): ?>
                    <a href="<?= escape(BASE_PATH) ?>/terminal" id="header-terminal-btn" data-terminal-modal class="institutional-header__btn institutional-header__btn--terminal" title="Abrir terminal de fichaje o gestionar terminales habilitadas">
                        <i class="fa-solid fa-desktop" aria-hidden="true"></i> Terminal
                    </a>
                    <script>
                    (function () {
                        document.addEventListener('click', function (e) {
                            var trigger = e.target && e.target.closest ? e.target.closest('[data-terminal-modal]') : null;
                            if (!trigger) return;
                            if (!window.SGIELModal || typeof window.SGIELModal.open !== 'function') return;
                            e.preventDefault();
                            var bp = <?= json_encode(BASE_PATH, JSON_UNESCAPED_SLASHES) ?>;
                            var bodyHtml =
                                '<div style="display:flex;flex-direction:column;gap:0.75rem;">' +
                                    '<p style="margin:0;font-size:0.86rem;color:var(--text-muted);line-height:1.45;">Elegí cómo operar con la Terminal Única de Fichaje institucional:</p>' +
                                    '<a href="' + bp + '/fichaje" target="_blank" rel="noopener noreferrer" class="btn btn-primary" style="margin:0;background:#1E4D2B;color:#ffffff;justify-content:center;text-decoration:none;padding:0.65rem 1rem;font-weight:700;">' +
                                        '<i class="fa-solid fa-clock mr-1"></i> Abrir Terminal de Fichaje (nueva pestaña)' +
                                    '</a>' +
                                    '<a href="' + bp + '/terminal" class="btn btn-accent" style="margin:0;background:#4A235A;color:#ffffff;justify-content:center;text-decoration:none;padding:0.65rem 1rem;font-weight:700;">' +
                                        '<i class="fa-solid fa-shield-halved mr-1"></i> Habilitar este equipo y cerrar otras terminales' +
                                    '</a>' +
                                '</div>';
                            window.SGIELModal.open({
                                title: 'Gestión de Terminal de Fichaje',
                                subtitle: 'Acceso rápido y control de terminales activas',
                                badge: 'Terminal',
                                bodyHtml: bodyHtml,
                                footerHtml: '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
                            });
                        });
                    })();
                    </script>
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
            </div>
        </div>
    </div>
</header>
