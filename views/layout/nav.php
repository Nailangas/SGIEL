<?php
declare(strict_types=1);
$u = $user ?? (function_exists('currentUser') ? currentUser() : null);
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$bp = BASE_PATH;
if ($bp !== '' && str_starts_with($currentPath, $bp . '/')) {
    $currentPath = substr($currentPath, strlen($bp));
}

$isRouteActive = function(string $route, bool $exact = false) use ($currentPath): bool {
    if ($exact) {
        return $currentPath === $route;
    }
    return $currentPath === $route || ($route !== '/' && str_starts_with($currentPath, $route));
};

$dropdownAttrs = function(string $route, string $extraClass = '', bool $exact = false) use ($isRouteActive): string {
    $active = $isRouteActive($route, $exact);
    $classes = trim('glass-dropdown-item ' . $extraClass . ($active ? ' active' : ''));
    return ' class="' . $classes . '"' . ($active ? ' aria-current="page"' : '');
};

$isActiveGroup = function(array $routes) use ($currentPath): bool {
    foreach ($routes as $route) {
        if ($currentPath === $route || ($route !== '/' && str_starts_with($currentPath, $route))) {
            return true;
        }
    }
    return false;
};

$isAdmin = $u && in_array($u['role'] ?? '', ['SuperAdmin', 'Directora'], true);
$isPedagogico = $u && in_array($u['role'] ?? '', ['Personal Pedagogico', 'Auxiliar de Sala'], true);
require_once __DIR__ . '/../../models/AdminAccessPolicy.php';
$canAccessKitchen = $isAdmin && (int)($u['activo'] ?? 0) === 1 && class_exists('Database')
    && (new AdminAccessPolicy(Database::getConexion()))->actorCanAdmin((int)($u['id_usuario'] ?? 0));

$pendingAbsencesCount = 0;
if ($isAdmin && class_exists('Database')) {
    try {
        $pendingAbsencesCount = (int)Database::getConexion()->query("SELECT COUNT(*) FROM aviso_inasistencia WHERE estado = 'Cancelación Pendiente de Revisión'")->fetchColumn();
    } catch (Throwable) {}
}
?>
</div>
<div class="app-shell">
<details class="site-navigation no-print" open>
    <summary>Menú de navegación</summary>
<nav class="op-navigation op-nav-system nav-subsystems-bar w-full flex items-center justify-between no-print" aria-label="Navegación principal">
    <!-- Inicio -->
    <div class="nav-item nav-item--home<?= $currentPath === '/' ? ' active' : '' ?>">
        <a href="<?= escape(BASE_PATH) ?>/" class="nav-item-btn nav-item-btn--home nav-subsystem-pill<?= $currentPath === '/' ? ' active' : '' ?>"<?= $currentPath === '/' ? ' aria-current="page"' : '' ?> title="Ir al Inicio" aria-label="Inicio">
            <i class="fa-solid fa-house nav-home-icon" aria-hidden="true"></i>
            <span class="nav-home-label">Inicio</span>
        </a>
    </div>

    <?php if ($isAdmin): ?>
        <!-- Seguridad y Configuración -->
        <?php $secRoutes = ['/configuracion', '/auditoria', '/cambiar-contrasena']; ?>
        <div class="nav-item<?= $isActiveGroup($secRoutes) ? ' active' : '' ?>">
            <button type="button" class="nav-item-btn nav-subsystem-pill<?= $isActiveGroup($secRoutes) ? ' active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <i class="fa-solid fa-sliders"></i> Configuración <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="nav-dropdown-content glass-dropdown">
                <a href="<?= escape(BASE_PATH) ?>/configuracion"<?= $dropdownAttrs('/configuracion') ?>><i class="fa-solid fa-sliders"></i> Parámetros del Sistema</a>
                <a href="<?= escape(BASE_PATH) ?>/auditoria"<?= $dropdownAttrs('/auditoria') ?>><i class="fa-solid fa-list-check"></i> Auditoría del Sistema</a>
                <a href="<?= escape(BASE_PATH) ?>/cambiar-contrasena"<?= $dropdownAttrs('/cambiar-contrasena') ?>><i class="fa-solid fa-key"></i> Cambiar Contraseña</a>
            </div>
        </div>

        <!-- Personal y Fichaje -->
        <?php $persRoutes = ['/personal', '/asignaciones', '/terminal', '/fichaje', '/liquidacion', '/jornadas', '/ausencias', '/presencias']; ?>
        <div class="nav-item<?= $isActiveGroup($persRoutes) ? ' active' : '' ?>">
            <button type="button" class="nav-item-btn nav-subsystem-pill<?= $isActiveGroup($persRoutes) ? ' active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <i class="fa-solid fa-users-gear"></i> Personal y Fichaje <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="nav-dropdown-content glass-dropdown">
                <a href="<?= escape(BASE_PATH) ?>/personal"<?= $dropdownAttrs('/personal', '', true) ?>><i class="fa-solid fa-users"></i> Padrón de Personal</a>
                <a href="<?= escape(BASE_PATH) ?>/personal?estado=0" class="glass-dropdown-item<?= ($currentPath === '/personal' && ($_GET['estado'] ?? '') === '0') ? ' active' : '' ?>"><i class="fa-solid fa-user-check"></i> Personal Inactivo / Reactivar</a>
                <a href="<?= escape(BASE_PATH) ?>/asignaciones"<?= $dropdownAttrs('/asignaciones') ?>><i class="fa-solid fa-clipboard-list"></i> Custodia y Salas</a>
                <a href="<?= escape(BASE_PATH) ?>/ausencias/revision"<?= $dropdownAttrs('/ausencias/revision') ?>><i class="fa-solid fa-user-clock"></i> Revisar Inasistencias<?php if ($pendingAbsencesCount > 0): ?> <span class="badge nav-count-badge"><?= $pendingAbsencesCount ?></span><?php endif; ?></a>
                <a href="<?= escape(BASE_PATH) ?>/liquidacion"<?= $dropdownAttrs('/liquidacion') ?>><i class="fa-solid fa-file-invoice-dollar"></i> Liquidación y Recibos</a>
                <?php require_once __DIR__ . '/../../models/AdminAccessPolicy.php'; if ($isAdmin && (int)($u['activo'] ?? 0) === 1 && class_exists('Database') && (new AdminAccessPolicy(Database::getConexion()))->actorCanAdmin((int)($u['id_usuario'] ?? 0))): ?><a href="<?= escape(BASE_PATH) ?>/jornadas/historial"<?= $dropdownAttrs('/jornadas/historial') ?>>Historial de jornadas</a>
                <a href="<?= escape(BASE_PATH) ?>/presencias"<?= $dropdownAttrs('/presencias') ?>>Asistencias registradas</a><?php endif; ?>
                <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas"<?= $dropdownAttrs('/jornadas/inconclusas') ?>><i class="fa-solid fa-triangle-exclamation"></i> Jornadas Inconclusas</a>
            </div>
        </div>

        <!-- Infantes y Salas -->
        <?php $infRoutes = ['/infantes', '/salas', '/asistencia', '/tutores']; ?>
        <div class="nav-item<?= $isActiveGroup($infRoutes) ? ' active' : '' ?>">
            <button type="button" class="nav-item-btn nav-subsystem-pill<?= $isActiveGroup($infRoutes) ? ' active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <i class="fa-solid fa-children"></i> Infantes y Salas <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="nav-dropdown-content glass-dropdown">
                <a href="<?= escape(BASE_PATH) ?>/infantes"<?= $dropdownAttrs('/infantes', '', true) ?>><i class="fa-solid fa-child-reaching"></i> Nómina de Infantes</a>
                <a href="<?= escape(BASE_PATH) ?>/infantes/lote"<?= $dropdownAttrs('/infantes/lote') ?>><i class="fa-solid fa-layer-group"></i> Gestión en Lote</a>
                <?php if ($canAccessKitchen): ?>
                <a href="<?= escape(BASE_PATH) ?>/tutores/alta"<?= $dropdownAttrs('/tutores') ?>><i class="fa-solid fa-user-group"></i> Tutores Responsables</a>
                <a href="<?= escape(BASE_PATH) ?>/salas"<?= $dropdownAttrs('/salas') ?>><i class="fa-solid fa-chalkboard"></i> Salas y Cupos</a>
                <a href="<?= escape(BASE_PATH) ?>/infantes/espera"<?= $dropdownAttrs('/infantes/espera') ?>><i class="fa-solid fa-list-ol"></i> Lista de Espera FIFO</a>
                <?php endif; ?>
                <a href="<?= escape(BASE_PATH) ?>/asistencia"<?= $dropdownAttrs('/asistencia') ?>><i class="fa-solid fa-clipboard-user"></i> Asistencia Diaria</a>
            </div>
        </div>

        <!-- Salud y Comedor -->
        <?php $medRoutes = ['/comedor', '/infantes/medica']; ?>
        <div class="nav-item<?= $isActiveGroup($medRoutes) ? ' active' : '' ?>">
            <button type="button" class="nav-item-btn nav-subsystem-pill<?= $isActiveGroup($medRoutes) ? ' active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <i class="fa-solid fa-heart-pulse"></i> Salud y Comedor <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="nav-dropdown-content glass-dropdown">
                <?php if ($canAccessKitchen): ?><a href="<?= escape(BASE_PATH) ?>/comedor"<?= $dropdownAttrs('/comedor') ?>><i class="fa-solid fa-utensils"></i> Tablero de Comedor</a><?php endif; ?>
                <a href="<?= escape(BASE_PATH) ?>/infantes?contexto=medica"<?= $dropdownAttrs('/infantes/medica') ?> title="Seleccione un infante del padrón para abrir su ficha médica"><i class="fa-solid fa-notes-medical"></i> Fichas Médicas</a>
            </div>
        </div>

        <!-- Seguros -->
        <div class="nav-item<?= str_starts_with($currentPath, '/seguros') ? ' active' : '' ?>">
            <a href="<?= escape(BASE_PATH) ?>/seguros" class="nav-item-btn nav-subsystem-pill<?= str_starts_with($currentPath, '/seguros') ? ' active' : '' ?>"<?= str_starts_with($currentPath, '/seguros') ? ' aria-current="page"' : '' ?>>
                <i class="fa-solid fa-shield-halved"></i> Seguros EBY
            </a>
        </div>

        <!-- Alertas y Memoria -->
        <?php $aiRoutes = ['/alertas', '/redactor-asistente', '/secretario-redactor', '/memoria-anual']; ?>
        <div class="nav-item<?= $isActiveGroup($aiRoutes) ? ' active' : '' ?>">
            <button type="button" class="nav-item-btn nav-subsystem-pill<?= $isActiveGroup($aiRoutes) ? ' active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <i class="fa-solid fa-bell"></i> Alertas y Asistencia Inteligente <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="nav-dropdown-content glass-dropdown">
                <a href="<?= escape(BASE_PATH) ?>/alertas"<?= $dropdownAttrs('/alertas', '', true) ?>><i class="fa-solid fa-triangle-exclamation"></i> Bandeja de Alertas</a>
                <a href="<?= escape(BASE_PATH) ?>/alertas/aptos-vencidos"<?= $dropdownAttrs('/alertas/aptos-vencidos') ?>><i class="fa-solid fa-file-medical"></i> Aptos Médicos Vencidos</a>
                <a href="<?= escape(BASE_PATH) ?>/alertas/asistencia-incompleta"<?= $dropdownAttrs('/alertas/asistencia-incompleta') ?>><i class="fa-solid fa-clipboard-question"></i> Asistencia Incompleta</a>
                <a href="<?= escape(BASE_PATH) ?>/redactor-asistente"<?= $dropdownAttrs('/redactor-asistente') ?>><i class="fa-solid fa-book-open"></i> Redactor Asistente</a>
                <?php if ($showConsultant): ?><button type="button" class="glass-dropdown-item" data-consultant-open aria-controls="consultant-panel" aria-expanded="false">Consultor Asistente</button><?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isPedagogico): ?>
        <div class="nav-item<?= str_starts_with($currentPath, '/asistencia') ? ' active' : '' ?>">
            <a href="<?= escape(BASE_PATH) ?>/asistencia" class="nav-item-btn nav-subsystem-pill<?= str_starts_with($currentPath, '/asistencia') ? ' active' : '' ?>"<?= str_starts_with($currentPath, '/asistencia') ? ' aria-current="page"' : '' ?>>
                <i class="fa-solid fa-clipboard-user"></i> Asistencia Diaria
            </a>
        </div>
        <div class="nav-item<?= str_starts_with($currentPath, '/infantes') ? ' active' : '' ?>">
            <a href="<?= escape(BASE_PATH) ?>/infantes" class="nav-item-btn nav-subsystem-pill<?= str_starts_with($currentPath, '/infantes') ? ' active' : '' ?>"<?= str_starts_with($currentPath, '/infantes') ? ' aria-current="page"' : '' ?>>
                <i class="fa-solid fa-children"></i> Legajos de Infantes
            </a>
        </div>
        <div class="nav-item<?= str_starts_with($currentPath, '/salud-preventiva') ? ' active' : '' ?>">
            <a href="<?= escape(BASE_PATH) ?>/salud-preventiva" class="nav-item-btn nav-subsystem-pill<?= str_starts_with($currentPath, '/salud-preventiva') ? ' active' : '' ?>"<?= str_starts_with($currentPath, '/salud-preventiva') ? ' aria-current="page"' : '' ?>>
                <i class="fa-solid fa-heart-pulse"></i> Salud preventiva
            </a>
        </div>
        <div class="nav-item<?= str_starts_with($currentPath, '/disponibilidad') ? ' active' : '' ?>">
            <a href="<?= escape(BASE_PATH) ?>/disponibilidad" class="nav-item-btn nav-subsystem-pill<?= str_starts_with($currentPath, '/disponibilidad') ? ' active' : '' ?>"<?= str_starts_with($currentPath, '/disponibilidad') ? ' aria-current="page"' : '' ?>>
                <i class="fa-solid fa-calendar-check"></i> Mi Disponibilidad
            </a>
        </div>
        <div class="nav-item<?= str_starts_with($currentPath, '/ausencias') ? ' active' : '' ?>">
            <a href="<?= escape(BASE_PATH) ?>/ausencias" class="nav-item-btn nav-subsystem-pill<?= str_starts_with($currentPath, '/ausencias') ? ' active' : '' ?>"<?= str_starts_with($currentPath, '/ausencias') ? ' aria-current="page"' : '' ?>>
                <i class="fa-solid fa-bell"></i> Avisos de Inasistencia
            </a>
        </div>
        <div class="nav-item<?= str_starts_with($currentPath, '/cambiar-contrasena') ? ' active' : '' ?>">
            <a href="<?= escape(BASE_PATH) ?>/cambiar-contrasena" class="nav-item-btn nav-subsystem-pill<?= str_starts_with($currentPath, '/cambiar-contrasena') ? ' active' : '' ?>"<?= str_starts_with($currentPath, '/cambiar-contrasena') ? ' aria-current="page"' : '' ?>>
                <i class="fa-solid fa-key"></i> Cambiar contraseña
            </a>
        </div>
    <?php endif; ?>
</nav>
</details>
<script>
(function () {
    var menu = document.querySelector('.site-navigation');
    if (!menu) return;
    var desktop = window.matchMedia('(min-width: 901px)');
    function syncLayout() { menu.open = desktop.matches; }
    syncLayout();
    if (desktop.addEventListener) desktop.addEventListener('change', syncLayout);
    else if (desktop.addListener) desktop.addListener(syncLayout);
    menu.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && menu.open && !desktop.matches) {
            if (menu.querySelector('.nav-item.is-open')) return;
            event.preventDefault();
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
})();
</script>
<?php if ($showConsultant): require __DIR__ . '/consultant.php'; endif; ?>
<main id="main-content" style="position: relative; z-index: 10;">
