<?php
declare(strict_types=1);
$u = $user ?? (function_exists('currentUser') ? currentUser() : null);
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$bp = BASE_PATH;
if ($bp !== '' && str_starts_with($currentPath, $bp . '/')) {
    $currentPath = substr($currentPath, strlen($bp));
}

$is = function(string $route) use ($currentPath): string {
    return ($currentPath === $route || ($route !== '/' && str_starts_with($currentPath, $route))) ? ' class="active" aria-current="page"' : '';
};

$isActiveGroup = function(array $routes) use ($currentPath): bool {
    foreach ($routes as $route) {
        if ($currentPath === $route || ($route !== '/' && str_starts_with($currentPath, $route))) {
            return true;
        }
    }
    return false;
};

$vistaSimulada = (($u['username'] ?? '') === 'naila.lesiw') ? ($_SESSION['sgiel_simulada'] ?? null) : null;
if ($vistaSimulada === 'Auxiliar') {
    $isAdmin = false;
    $isPedagogico = true;
} elseif ($vistaSimulada === 'Directora') {
    $isAdmin = true;
    $isPedagogico = false;
} else {
    $isAdmin = $u && in_array($u['role'] ?? '', ['SuperAdmin', 'Directora'], true);
    $isPedagogico = $u && in_array($u['role'] ?? '', ['Personal Pedagogico', 'Auxiliar de Sala'], true);
}
?>
<nav class="op-navigation op-nav-system w-full flex flex-nowrap items-center justify-between" aria-label="Navegación principal">
    <!-- 0. Inicio (Solo Ícono) -->
    <div class="nav-item<?= $currentPath === '/' ? ' active' : '' ?>">
        <a href="<?= escape(BASE_PATH) ?>/" class="nav-item-btn nav-item-btn--home<?= $currentPath === '/' ? ' active' : '' ?>"<?= $is('/') ?> title="Inicio" aria-label="Inicio">
            <i class="fa-solid fa-house text-[#FDE047] drop-shadow-[0_0_6px_rgba(253,224,71,0.6)]" style="color: #FDE047; font-size: 1.05rem; filter: drop-shadow(0 0 6px rgba(253,224,71,0.6));"></i>
        </a>
    </div>

    <?php if ($isAdmin): ?>
        <!-- 1. Seguridad (M1) -->
        <?php $secRoutes = ['/configuracion', '/auditoria', '/cambiar-contrasena']; ?>
        <div class="nav-item<?= $isActiveGroup($secRoutes) ? ' active' : '' ?>">
            <button type="button" class="nav-item-btn<?= $isActiveGroup($secRoutes) ? ' active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <i class="fa-solid fa-lock text-purple-300"></i> 1. Seguridad (M1) <i class="fa-solid fa-chevron-down" style="font-size: 0.65rem; margin-left: 0.2rem;"></i>
            </button>
            <div class="nav-dropdown-content">
                <a href="<?= escape(BASE_PATH) ?>/configuracion"<?= $is('/configuracion') ?>><i class="fa-solid fa-sliders mr-1"></i> Parámetros del Sistema</a>
                <a href="<?= escape(BASE_PATH) ?>/auditoria"<?= $is('/auditoria') ?>><i class="fa-solid fa-list-check mr-1"></i> Auditoría Inmutable (RN-09)</a>
                <a href="<?= escape(BASE_PATH) ?>/cambiar-contrasena"<?= $is('/cambiar-contrasena') ?>><i class="fa-solid fa-key mr-1"></i> Cambiar Contraseña</a>
            </div>
        </div>

        <!-- 2. Personal y Fichaje (M2–M5) -->
        <?php $persRoutes = ['/personal', '/asignaciones', '/terminal', '/fichaje', '/liquidacion', '/jornadas']; ?>
        <div class="nav-item<?= $isActiveGroup($persRoutes) ? ' active' : '' ?>">
            <button type="button" class="nav-item-btn<?= $isActiveGroup($persRoutes) ? ' active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <i class="fa-solid fa-users-gear text-purple-300"></i> 2. Personal y Fichaje (M2–M5) <i class="fa-solid fa-chevron-down" style="font-size: 0.65rem; margin-left: 0.2rem;"></i>
            </button>
            <div class="nav-dropdown-content">
                <a href="<?= escape(BASE_PATH) ?>/personal"<?= $is('/personal') ?>><i class="fa-solid fa-users mr-1"></i> Padrón de Personal (CU-06)</a>
                <a href="<?= escape(BASE_PATH) ?>/asignaciones"<?= $is('/asignaciones') ?>><i class="fa-solid fa-clipboard-list mr-1"></i> Custodia y Salas UI-02</a>
                <a href="<?= escape(BASE_PATH) ?>/terminal"<?= $is('/terminal') ?>><i class="fa-solid fa-desktop mr-1"></i> Habilitar Terminal Única</a>
                <a href="<?= escape(BASE_PATH) ?>/fichaje" target="_blank" style="color: #fde047;"><i class="fa-solid fa-clock mr-1"></i> Terminal Fichaje UI-01 ↗</a>
                <a href="<?= escape(BASE_PATH) ?>/liquidacion"<?= $is('/liquidacion') ?>><i class="fa-solid fa-file-invoice-dollar mr-1"></i> Liquidación y Recibos</a>
                <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas"<?= $is('/jornadas/inconclusas') ?>><i class="fa-solid fa-triangle-exclamation mr-1"></i> Jornadas Inconclusas</a>
            </div>
        </div>

        <!-- 3. Infantes y Sala (M6–M7) -->
        <?php $infRoutes = ['/infantes', '/salas', '/asistencia', '/tutores']; ?>
        <div class="nav-item<?= $isActiveGroup($infRoutes) ? ' active' : '' ?>">
            <button type="button" class="nav-item-btn<?= $isActiveGroup($infRoutes) ? ' active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <i class="fa-solid fa-children text-purple-300"></i> 3. Infantes y Sala (M6–M7) <i class="fa-solid fa-chevron-down" style="font-size: 0.65rem; margin-left: 0.2rem;"></i>
            </button>
            <div class="nav-dropdown-content">
                <a href="<?= escape(BASE_PATH) ?>/infantes"<?= $is('/infantes') ?>><i class="fa-solid fa-child-reaching mr-1"></i> Nómina de Infantes (CU-18)</a>
                <a href="<?= escape(BASE_PATH) ?>/infantes/lote"<?= $is('/infantes/lote') ?>><i class="fa-solid fa-layer-group mr-1"></i> Gestión Múltiple en Lote</a>
                <a href="<?= escape(BASE_PATH) ?>/tutores/alta"<?= $is('/tutores') ?>><i class="fa-solid fa-user-group mr-1"></i> Tutores Responsables</a>
                <a href="<?= escape(BASE_PATH) ?>/salas"<?= $is('/salas') ?>><i class="fa-solid fa-chalkboard mr-1"></i> Salas y Cupos</a>
                <a href="<?= escape(BASE_PATH) ?>/salas#espera"<?= $is('/salas') ?>><i class="fa-solid fa-list-ol mr-1"></i> Lista de Espera FIFO</a>
                <a href="<?= escape(BASE_PATH) ?>/asistencia"<?= $is('/asistencia') ?>><i class="fa-solid fa-clipboard-user mr-1"></i> Asistencia Móvil UI-03</a>
            </div>
        </div>

        <!-- 4. Salud y Comedor (M8–M9) -->
        <?php $medRoutes = ['/comedor', '/infantes/medica']; ?>
        <div class="nav-item<?= $isActiveGroup($medRoutes) ? ' active' : '' ?>">
            <button type="button" class="nav-item-btn<?= $isActiveGroup($medRoutes) ? ' active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <i class="fa-solid fa-heart-pulse text-purple-300"></i> 4. Salud y Comedor (M8–M9) <i class="fa-solid fa-chevron-down" style="font-size: 0.65rem; margin-left: 0.2rem;"></i>
            </button>
            <div class="nav-dropdown-content">
                <a href="<?= escape(BASE_PATH) ?>/comedor"<?= $is('/comedor') ?>><i class="fa-solid fa-utensils mr-1"></i> Tablero Comedor UI-04</a>
                <a href="<?= escape(BASE_PATH) ?>/infantes"<?= $is('/infantes') ?>><i class="fa-solid fa-notes-medical mr-1"></i> Fichas Médicas 3FN</a>
            </div>
        </div>

        <!-- 5. Seguros EBY (M10) -->
        <div class="nav-item<?= str_starts_with($currentPath, '/seguros') ? ' active' : '' ?>">
            <a href="<?= escape(BASE_PATH) ?>/seguros" class="nav-item-btn<?= str_starts_with($currentPath, '/seguros') ? ' active' : '' ?>"<?= $is('/seguros') ?>>
                <i class="fa-solid fa-shield-halved text-purple-300"></i> 5. Seguros EBY (M10)
            </a>
        </div>

        <!-- 6. Alertas e IA (M11–M12) -->
        <?php $aiRoutes = ['/alertas', '/memoria-anual']; ?>
        <div class="nav-item<?= $isActiveGroup($aiRoutes) ? ' active' : '' ?>">
            <button type="button" class="nav-item-btn<?= $isActiveGroup($aiRoutes) ? ' active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                <i class="fa-solid fa-brain text-purple-300"></i> 6. Alertas e IA (M11–M12) <i class="fa-solid fa-chevron-down" style="font-size: 0.65rem; margin-left: 0.2rem;"></i>
            </button>
            <div class="nav-dropdown-content">
                <a href="<?= escape(BASE_PATH) ?>/alertas/aptos-vencidos"<?= $is('/alertas/aptos-vencidos') ?>><i class="fa-solid fa-bell mr-1"></i> Aptos Médicos Vencidos</a>
                <a href="<?= escape(BASE_PATH) ?>/alertas/asistencia-incompleta"<?= $is('/alertas/asistencia-incompleta') ?>><i class="fa-solid fa-clipboard-question mr-1"></i> Asistencia Incompleta</a>
                <a href="<?= escape(BASE_PATH) ?>/memoria-anual"<?= $is('/memoria-anual') ?>><i class="fa-solid fa-robot mr-1"></i> Memoria Anual IA UI-05</a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isPedagogico): ?>
        <div class="nav-item<?= str_starts_with($currentPath, '/asistencia') ? ' active' : '' ?>">
            <a href="<?= escape(BASE_PATH) ?>/asistencia" class="nav-item-btn<?= str_starts_with($currentPath, '/asistencia') ? ' active' : '' ?>"<?= $is('/asistencia') ?>>
                <i class="fa-solid fa-clipboard-user text-amber-300"></i> Asistencia Diaria
            </a>
        </div>
        <div class="nav-item<?= str_starts_with($currentPath, '/comedor') ? ' active' : '' ?>">
            <a href="<?= escape(BASE_PATH) ?>/comedor" class="nav-item-btn<?= str_starts_with($currentPath, '/comedor') ? ' active' : '' ?>"<?= $is('/comedor') ?>>
                <i class="fa-solid fa-utensils text-amber-300"></i> Comedor
            </a>
        </div>
        <div class="nav-item<?= str_starts_with($currentPath, '/disponibilidad') ? ' active' : '' ?>">
            <a href="<?= escape(BASE_PATH) ?>/disponibilidad" class="nav-item-btn<?= str_starts_with($currentPath, '/disponibilidad') ? ' active' : '' ?>"<?= $is('/disponibilidad') ?>>
                <i class="fa-solid fa-calendar-check text-amber-300"></i> Mi Disponibilidad
            </a>
        </div>
        <div class="nav-item<?= str_starts_with($currentPath, '/ausencias') ? ' active' : '' ?>">
            <a href="<?= escape(BASE_PATH) ?>/ausencias" class="nav-item-btn<?= str_starts_with($currentPath, '/ausencias') ? ' active' : '' ?>"<?= $is('/ausencias') ?>>
                <i class="fa-solid fa-bell text-amber-300"></i> Avisos de Inasistencia
            </a>
        </div>
    <?php endif; ?>
</nav>
