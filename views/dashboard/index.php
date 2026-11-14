<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel de Dirección — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
</head>
<body>
<main>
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
        <h1><?= $admin ? 'Panel de Gestión y Dirección' : 'Bienvenido a SGIEL' ?></h1>
        <p style="margin: 0; color: var(--text-muted); font-size: 0.92rem;">
            Jardín Maternal Rayito de Luz &bull; Barrio A-4, Posadas, Misiones
        </p>
    </div>
    
    <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
        <button type="button" id="theme-toggle-btn" class="theme-toggle" onclick="toggleTheme()" title="Alternar entre modo claro y modo oscuro">
            🌙 Modo Oscuro
        </button>
        <div style="text-align: right; background: var(--surface-alt); padding: 0.65rem 1rem; border-radius: var(--radius); border: 1px solid var(--border);">
            <p style="margin: 0; font-size: 0.8rem; color: var(--text-muted);">Directora en sesión:</p>
            <p style="margin: 0.15rem 0; font-weight: 700; color: var(--primary); font-size: 0.95rem;"><?= escape($user['username']) ?></p>
            <span class="badge badge-purple"><i class="fa-solid fa-user-shield mr-1"></i><?= escape($user['nombre_rol']) ?></span>
        </div>
    </div>
</header>

<nav aria-label="Navegación principal">
    <a href="<?= escape(BASE_PATH) ?>/" class="active"><i class="fa-solid fa-house"></i> Inicio</a>
    <?php if ($user['role'] === 'SuperAdmin'): ?>
        <a href="<?= escape(BASE_PATH) ?>/personal"><i class="fa-solid fa-users"></i> Personal</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes"><i class="fa-solid fa-children"></i> Infantes</a>
        <a href="<?= escape(BASE_PATH) ?>/asistencia"><i class="fa-solid fa-clipboard-user"></i> Asistencia</a>
        <a href="<?= escape(BASE_PATH) ?>/comedor"><i class="fa-solid fa-utensils"></i> Comedor (CU-36)</a>
        <a href="<?= escape(BASE_PATH) ?>/seguros"><i class="fa-solid fa-shield-halved"></i> Seguros EBY</a>
        <a href="<?= escape(BASE_PATH) ?>/memoria-anual"><i class="fa-solid fa-robot"></i> Memoria Anual IA</a>
        <a href="<?= escape(BASE_PATH) ?>/liquidacion"><i class="fa-solid fa-file-invoice-dollar"></i> Liquidación</a>
        <a href="<?= escape(BASE_PATH) ?>/configuracion"><i class="fa-solid fa-sliders"></i> Parámetros</a>
        <a href="<?= escape(BASE_PATH) ?>/auditoria"><i class="fa-solid fa-list-check"></i> Auditoría</a>
        <a href="<?= escape(BASE_PATH) ?>/fichaje" target="_blank" class="btn-amber" style="color: #fff;"><i class="fa-solid fa-clock"></i> Terminal Fichaje ↗</a>
        <a href="<?= escape(BASE_PATH) ?>/prototipo" target="_blank" class="btn-pdf" style="color: #fff;"><i class="fa-solid fa-layer-group"></i> Wireframes 4.5 ↗</a>
    <?php endif; ?>
    <?php if ($user['role'] === 'Personal Pedagogico'): ?>
        <a href="<?= escape(BASE_PATH) ?>/disponibilidad"><i class="fa-solid fa-calendar-check"></i> Mi disponibilidad</a>
        <a href="<?= escape(BASE_PATH) ?>/ausencias"><i class="fa-solid fa-bell"></i> Avisos de inasistencia</a>
    <?php endif; ?>
</nav>

<?php if ($user['role'] === 'SuperAdmin'): ?>
<section style="margin: 2rem 0;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
        <h2 style="margin: 0;">Módulos Operativos Principales</h2>
        <a href="<?= escape(BASE_PATH) ?>/prototipo" target="_blank" class="btn btn-secondary" style="font-size: 0.85rem; padding: 0.35rem 0.85rem;">
            <i class="fa-solid fa-window-restore mr-1"></i> Ver Maquetas Interactivas (UI-01 a UI-05)
        </a>
    </div>

    <div class="k-metrics">
        <div class="k-card card-green" style="text-align: left; padding: 1.25rem 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <h3 style="color: #fff; margin: 0; font-size: 1.25rem;"><i class="fa-solid fa-users"></i> Personal y Voluntariado</h3>
                <span class="badge" style="background: rgba(255,255,255,0.25); color: #fff;">RRHH</span>
            </div>
            <p style="color: #eafaf1; margin: 0 0 1.25rem; font-size: 0.9rem;">Gestión de colaboradores, funciones operativas, asignación de salas y fichaje DNI/PIN.</p>
            <div style="margin-top: auto; display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <a href="<?= escape(BASE_PATH) ?>/personal" class="btn" style="background: #fff; color: #16a34a; text-decoration: none; padding: 0.45rem 0.9rem; font-size: 0.85rem;"><i class="fa-solid fa-magnifying-glass"></i> Buscar Personal</a>
                <a href="<?= escape(BASE_PATH) ?>/personal/alta" class="btn" style="background: rgba(255,255,255,0.2); color: #fff; text-decoration: none; padding: 0.45rem 0.9rem; font-size: 0.85rem;"><i class="fa-solid fa-user-plus"></i> + Alta</a>
            </div>
        </div>

        <div class="k-card card-blue" style="text-align: left; padding: 1.25rem 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <h3 style="color: #fff; margin: 0; font-size: 1.25rem;"><i class="fa-solid fa-utensils"></i> Comedor y Alergias (CU-36)</h3>
                <span class="badge" style="background: rgba(255,255,255,0.25); color: #fff;">Bromatología</span>
            </div>
            <p style="color: #ebf5fb; margin: 0 0 1.25rem; font-size: 0.9rem;">Control de raciones diarias por turno, alertas nominales de alérgenos y menú sustituto.</p>
            <div style="margin-top: auto;">
                <a href="<?= escape(BASE_PATH) ?>/comedor" class="btn" style="background: #fff; color: #0284c7; text-decoration: none; padding: 0.45rem 0.9rem; font-size: 0.85rem;"><i class="fa-solid fa-chart-pie"></i> Ver Tablero y Raciones</a>
            </div>
        </div>

        <div class="k-card card-purple" style="text-align: left; padding: 1.25rem 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <h3 style="color: #fff; margin: 0; font-size: 1.25rem;"><i class="fa-solid fa-children"></i> Infantes y Salud Infantil</h3>
                <span class="badge" style="background: rgba(255,255,255,0.25); color: #fff;">Salud</span>
            </div>
            <p style="color: #f5eef8; margin: 0 0 1.25rem; font-size: 0.9rem;">Legajos médicos, seguimiento de cardiogramas, aptos físicos y carnet digital de vacunas.</p>
            <div style="margin-top: auto;">
                <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn" style="background: #fff; color: var(--accent); text-decoration: none; padding: 0.45rem 0.9rem; font-size: 0.85rem;"><i class="fa-solid fa-notes-medical"></i> Expedientes Médicos</a>
            </div>
        </div>

        <div class="k-card card-orange" style="text-align: left; padding: 1.25rem 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <h3 style="color: #fff; margin: 0; font-size: 1.25rem;"><i class="fa-solid fa-file-signature"></i> Liquidación y Memoria IA</h3>
                <span class="badge" style="background: rgba(255,255,255,0.25); color: #fff;">Dirección</span>
            </div>
            <p style="color: #fef5e7; margin: 0 0 1.25rem; font-size: 0.9rem;">Emisión de recibos A4 de voluntariado y redacción asistida con IA bajo Human-in-the-loop.</p>
            <div style="margin-top: auto; display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <a href="<?= escape(BASE_PATH) ?>/liquidacion" class="btn" style="background: #fff; color: var(--amber); text-decoration: none; padding: 0.45rem 0.9rem; font-size: 0.85rem;"><i class="fa-solid fa-receipt"></i> Recibos</a>
                <a href="<?= escape(BASE_PATH) ?>/memoria-anual" class="btn" style="background: rgba(255,255,255,0.2); color: #fff; text-decoration: none; padding: 0.45rem 0.9rem; font-size: 0.85rem;"><i class="fa-solid fa-brain"></i> Memoria IA</a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<footer style="margin-top: 3rem; padding-top: 1.5rem; border-top: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <form method="post" action="<?= escape(BASE_PATH) ?>/logout" style="margin: 0;">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <button type="submit" class="btn-secondary" style="margin: 0; padding: 0.45rem 1rem;"><i class="fa-solid fa-arrow-right-from-bracket mr-1"></i> Cerrar sesión</button>
    </form>
    <p style="margin: 0; font-size: 0.85rem; color: var(--text-muted);">
        S.G.I.E.L. &bull; Versión 1.0 &bull; Fundación "Esperanza de Luz" (Posadas, Misiones)
    </p>
</footer>
</main>
</body>
</html>
