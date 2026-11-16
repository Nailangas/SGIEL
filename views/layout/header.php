<?php
declare(strict_types=1);
$u = $user ?? (function_exists('currentUser') ? currentUser() : null);
$pageTitle = $title ?? ($pageHeading ?? 'SGIEL — Sistema Integral de Gestión Esperanza de Luz');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($pageTitle) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Keep existing styles intact; opt in to utilities with the tw- prefix.
        tailwind.config = {
            corePlugins: { preflight: false },
            prefix: 'tw-',
            important: false
        };
    </script>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/operational-overview.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
</head>
<body class="operational-shell">
<a class="op-skip" href="#main-content">Ir al contenido</a>
<main id="main-content">
<header style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; border-bottom: 2px solid var(--border-light); padding-bottom: 1.25rem; margin-bottom: 1.25rem;">
    <div>
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 0.5rem;">
            <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: var(--primary-light); color: var(--primary); padding: 0.35rem 0.75rem; border-radius: 999px; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em;">
                <i class="fa-solid fa-seedling"></i> S.G.I.E.L. &bull; Fundación "Esperanza de Luz"
            </div>
            <span class="badge-online">
                <span class="status-dot online"></span> Red LAN Activa
            </span>
        </div>
        <h1 style="margin: 0; font-size: 1.65rem;"><?= escape($pageHeading ?? $pageTitle) ?></h1>
        <p style="margin: 0.2rem 0 0; color: var(--text-muted); font-size: 0.88rem;">
            Jardín Maternal Rayito de Luz &bull; Barrio A-4, Posadas, Misiones
        </p>
    </div>
    
    <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
        <button type="button" id="theme-toggle-btn" class="theme-toggle no-print" onclick="toggleTheme()" title="Alternar entre modo claro y modo oscuro">
            🌙 Modo Oscuro
        </button>
        <?php if ($u): ?>
        <div style="text-align: right; background: var(--surface-alt); padding: 0.5rem 0.85rem; border-radius: var(--radius); border: 1px solid var(--border);">
            <p style="margin: 0; font-size: 0.78rem; color: var(--text-muted);">Usuario en sesión:</p>
            <p style="margin: 0.1rem 0; font-weight: 700; color: var(--primary); font-size: 0.92rem;"><?= escape($u['username'] ?? $u['role'] ?? 'Usuario') ?></p>
            <span class="badge badge-purple" style="font-size: 0.75rem;"><i class="fa-solid fa-user-shield mr-1"></i><?= escape($u['nombre_rol'] ?? $u['role'] ?? 'Usuario') ?></span>
        </div>
        <?php endif; ?>
    </div>
</header>
