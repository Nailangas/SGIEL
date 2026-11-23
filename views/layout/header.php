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
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/operational-overview.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <?php if (($pageHeading ?? '') !== 'Tablero de Asignación de Salas y Custodia (CU-12)'): ?>
    <script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script>
    <script src="<?= escape(BASE_PATH) ?>/public/assets/vendor/tsparticles/tsparticles.slim.bundle.min.js" defer></script>
    <script src="<?= escape(BASE_PATH) ?>/public/assets/vendor/tailwind/tailwind.min.js"></script>
    <?php endif; ?>
</head>
<body class="operational-shell">
<!-- Fondo animado global con fotones/polen flotante -->
<div id="tsparticles-bg"></div>

<a class="op-skip" href="#main-content">Ir al contenido</a>
<main id="main-content" style="position: relative; z-index: 10;">

<!-- Encabezado Maestro Fotosíntesis: "Cuidar es Hacer Crecer • Huerta Rayito de Luz" -->
<header class="photosynthesis-header">
    <!-- Haces de luz solar y partículas de fotosíntesis -->
    <div class="sun-ray-beam"></div>
    <div class="sun-ray-beam-2"></div>
    <span class="photon-dot" style="left: 7%; bottom: 18%; animation-delay: 0s;"></span>
    <span class="photon-dot" style="left: 20%; bottom: 26%; animation-delay: 1.5s;"></span>
    <span class="photon-dot" style="left: 36%; bottom: 14%; animation-delay: 2.8s;"></span>
    <span class="photon-dot" style="left: 72%; bottom: 22%; animation-delay: 0.9s;"></span>

    <!-- Hojas orgánicas flotantes SVG -->
    <svg class="floating-leaf" style="right: 1.5rem; top: 0.5rem; width: 5.5rem; height: 5.5rem; color: rgba(216,180,254,0.28);" viewBox="0 0 64 64" fill="currentColor">
        <path d="M52 12C34 12 18 22 14 42c-1 5 2 9 7 8 20-4 30-20 31-38zM20 44c6-10 15-18 26-24-9 9-17 18-26 24z"/>
    </svg>
    <svg class="floating-leaf" style="right: 14rem; bottom: 0.25rem; width: 3.5rem; height: 3.5rem; color: rgba(253,224,71,0.25); animation-delay: 2.2s;" viewBox="0 0 64 64" fill="currentColor">
        <path d="M12 50C12 32 22 18 42 14c5-1 9 2 8 7-4 20-20 30-38 29z"/>
    </svg>

    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; position: relative; z-index: 10;">
        <div style="display: flex; align-items: flex-start; gap: 0.85rem;">
            <!-- Isotipo Sol + Brote -->
            <div style="position: relative; width: 48px; height: 48px; border-radius: 14px; background: linear-gradient(135deg, rgba(253,224,71,0.35), rgba(168,85,247,0.3), rgba(16,185,129,0.3)); border: 1.5px solid rgba(253,224,71,0.6); display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: inset 0 2px 4px rgba(255,255,255,0.2);">
                <i class="fa-solid fa-sun" style="color: #fde047; font-size: 1.65rem;"></i>
                <i class="fa-solid fa-seedling" style="color: #34d399; font-size: 0.8rem; position: absolute; bottom: -3px; right: -3px; background: #4A235A; padding: 3px; border-radius: 50%; border: 1.5px solid rgba(253,224,71,0.6);"></i>
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.35rem;">
                    <span style="font-weight: 900; font-size: 1.25rem; letter-spacing: -0.02em; color: #ffffff;">S.G.I.E.L.</span>
                    <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; background: rgba(42, 21, 54, 0.8); border: 1px solid rgba(253,224,71,0.4); padding: 0.2rem 0.65rem; border-radius: 999px; color: #fde047; display: inline-flex; align-items: center; gap: 0.35rem;">
                        <i class="fa-solid fa-sprout"></i> Cuidar es Hacer Crecer &bull; Huerta Rayito de Luz
                    </span>
                    <span class="badge-online">
                        <span class="status-dot online"></span> Red LAN Activa
                    </span>
                </div>
                <h1 style="margin: 0; font-size: 1.55rem; color: #ffffff; font-weight: 800; text-shadow: 0 1px 2px rgba(0,0,0,0.3);"><?= escape($pageHeading ?? $pageTitle) ?></h1>
                <p style="margin: 0.25rem 0 0; color: rgba(245,238,248,0.9); font-size: 0.84rem;">
                    Fundación "Esperanza de Luz" &bull; Jardín Maternal "Rayito de Luz" y Huerta Educativa &bull; Barrio A-4, Posadas, Misiones
                </p>
            </div>
        </div>

        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
            <div style="display: flex; gap: 0.4rem; align-items: center; flex-wrap: wrap;">
                <a href="<?= escape(BASE_PATH) ?>/" class="btn-secondary no-print" title="Ir a la pantalla de Inicio" style="background: rgba(74, 35, 90, 0.85); color: #fde047; border: 1.5px solid rgba(253,224,71,0.4); font-weight: 700; padding: 0.35rem 0.75rem; font-size: 0.82rem; border-radius: var(--radius); text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; margin: 0;">
                    <i class="fa-solid fa-house"></i> Inicio
                </a>
                <a href="<?= escape(BASE_PATH) ?>/terminal" class="btn-secondary no-print" title="Habilitar Terminal Única de Fichaje" style="background: rgba(30, 77, 43, 0.85); color: #ffffff; border: 1.5px solid rgba(52, 211, 153, 0.5); font-weight: 700; padding: 0.35rem 0.75rem; font-size: 0.82rem; border-radius: var(--radius); text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; margin: 0;">
                    <i class="fa-solid fa-desktop text-amber-300"></i> Terminal
                </a>
                <!-- Interruptor Modo Claro / Modo Oscuro funcional persistido -->
                <button type="button" id="theme-toggle-btn" class="theme-toggle no-print" onclick="toggleTheme()" title="Alternar entre modo claro y modo oscuro" style="background: rgba(74, 35, 90, 0.85); color: #fde047; border: 1.5px solid rgba(253,224,71,0.4); font-weight: 700; margin: 0;">
                    <i id="theme-icon" class="fa-solid fa-moon"></i> <span id="theme-label">Modo Oscuro</span>
                </button>
            </div>
            <?php if ($u): ?>
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <div style="text-align: right; background: rgba(30, 15, 38, 0.8); padding: 0.35rem 0.75rem; border-radius: 10px; border: 1px solid rgba(216, 180, 254, 0.25); color: #ffffff;">
                    <span style="font-size: 0.74rem; color: rgba(245,238,248,0.75);">Usuario en sesión:</span>
                    <strong style="color: #fde047; font-size: 0.88rem; margin: 0 0.35rem;"><?= escape($u['username'] ?? $u['role'] ?? 'Usuario') ?></strong>
                    <span class="badge" style="background: rgba(107, 33, 168, 0.85); color: #fde047; font-size: 0.72rem; border: 1px solid rgba(253,224,71,0.3);"><i class="fa-solid fa-user-shield mr-1"></i><?= escape($u['nombre_rol'] ?? $u['role'] ?? 'Usuario') ?></span>
                </div>
                <form method="post" action="<?= escape(BASE_PATH) ?>/logout" style="margin: 0;">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <button type="submit" class="btn-secondary no-print" title="Cerrar sesión de forma segura" style="background: rgba(185, 28, 28, 0.85); color: #ffffff; border: 1px solid rgba(248, 113, 113, 0.5); font-weight: 700; padding: 0.35rem 0.75rem; font-size: 0.82rem; border-radius: var(--radius); cursor: pointer; display: inline-flex; align-items: center; gap: 0.35rem; margin: 0;">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i> Salir
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</header>
