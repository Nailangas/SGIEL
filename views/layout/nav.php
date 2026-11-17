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
?>
<nav class="op-navigation" aria-label="Navegación principal">
    <a href="<?= escape(BASE_PATH) ?>/"<?= $is('/') ?>><i class="fa-solid fa-house"></i> Inicio</a>
    <?php if ($u && ($u['role'] ?? '') === 'SuperAdmin'): ?>
        <a href="<?= escape(BASE_PATH) ?>/personal"<?= $is('/personal') ?>><i class="fa-solid fa-users"></i> Personal</a>
        <a href="<?= escape(BASE_PATH) ?>/asignaciones"<?= $is('/asignaciones') ?>><i class="fa-solid fa-clipboard-list"></i> Custodia y Salas (CU-12)</a>
        <a href="<?= escape(BASE_PATH) ?>/salas"<?= $is('/salas') ?>><i class="fa-solid fa-chalkboard"></i> Salas y Cupos</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes"<?= $is('/infantes') ?>><i class="fa-solid fa-children"></i> Infantes</a>
        <a href="<?= escape(BASE_PATH) ?>/asistencia"<?= $is('/asistencia') ?>><i class="fa-solid fa-clipboard-user"></i> Asistencia</a>
        <a href="<?= escape(BASE_PATH) ?>/comedor"<?= $is('/comedor') ?>><i class="fa-solid fa-utensils"></i> Comedor (CU-36)</a>
        <a href="<?= escape(BASE_PATH) ?>/alertas/aptos-vencidos"<?= $is('/alertas/aptos-vencidos') ?>><i class="fa-solid fa-bell"></i> Aptos vencidos (Dirección)</a>
        <a href="<?= escape(BASE_PATH) ?>/alertas/asistencia-incompleta"<?= $is('/alertas/asistencia-incompleta') ?>><i class="fa-solid fa-clipboard-question"></i> Asistencia incompleta (Dirección)</a>
        <a href="<?= escape(BASE_PATH) ?>/seguros"<?= $is('/seguros') ?>><i class="fa-solid fa-shield-halved"></i> Seguros EBY</a>
        <a href="<?= escape(BASE_PATH) ?>/memoria-anual"<?= $is('/memoria-anual') ?>><i class="fa-solid fa-robot"></i> Memoria Anual IA</a>
        <a href="<?= escape(BASE_PATH) ?>/liquidacion"<?= $is('/liquidacion') ?>><i class="fa-solid fa-file-invoice-dollar"></i> Liquidación</a>
        <a href="<?= escape(BASE_PATH) ?>/configuracion"<?= $is('/configuracion') ?>><i class="fa-solid fa-sliders"></i> Parámetros</a>
        <a href="<?= escape(BASE_PATH) ?>/auditoria"<?= $is('/auditoria') ?>><i class="fa-solid fa-list-check"></i> Auditoría</a>
        <a href="<?= escape(BASE_PATH) ?>/fichaje" target="_blank" class="btn-amber" style="color: #fff;"><i class="fa-solid fa-clock"></i> Terminal Fichaje ↗</a>
        <a href="<?= escape(BASE_PATH) ?>/prototipo" target="_blank" class="btn-pdf" style="color: #fff;"><i class="fa-solid fa-layer-group"></i> Maquetas UI / PDF (4.5) ↗</a>
    <?php endif; ?>
    <?php if ($u && ($u['role'] ?? '') === 'Personal Pedagogico'): ?>
        <a href="<?= escape(BASE_PATH) ?>/asistencia"<?= $is('/asistencia') ?>><i class="fa-solid fa-clipboard-user"></i> Asistencia</a>
        <a href="<?= escape(BASE_PATH) ?>/disponibilidad"<?= $is('/disponibilidad') ?>><i class="fa-solid fa-calendar-check"></i> Mi disponibilidad</a>
        <a href="<?= escape(BASE_PATH) ?>/ausencias"<?= $is('/ausencias') ?>><i class="fa-solid fa-bell"></i> Avisos de inasistencia</a>
    <?php endif; ?>
</nav>
