<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel de Dirección — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
<style>
    .home-modules { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; margin: 1.5rem 0; }
    .home-modules .home-card { display: flex; flex-direction: column; min-width: 0; min-height: 18rem; padding: 1.5rem; border-radius: 1.25rem; color: #fff; }
    .home-modules .home-card--green { background: #166534; }
    .home-modules .home-card--blue { background: #1e40af; }
    .home-modules .home-card--purple { background: #6b21a8; }
    .home-modules .home-card--orange { background: #9a3412; }
    .home-modules .home-card h3 { margin: 0 0 1.5rem; color: #fff; font-size: 1.3rem; line-height: 1.35; overflow-wrap: anywhere; }
    .home-modules .home-card__actions { display: flex; flex-direction: column; gap: 0.75rem; margin-top: auto; }
    .home-modules .home-card__button { display: block; padding: 0.8rem 1rem; border: 2px solid #fff; border-radius: 0.8rem; background: #fff; color: #172033; font-weight: 700; line-height: 1.4; text-align: center; text-decoration: none; overflow-wrap: anywhere; }
    .home-modules .home-card__button:hover { background: #f1f5f9; color: #172033; }
    .home-modules .home-card__button:focus-visible { outline: 3px solid #fff; outline-offset: 4px; }
    @media (min-width: 768px) { .home-modules { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .home-modules { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
</style>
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
<h2>Módulos Operativos Principales</h2>
<div class="home-modules grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4">
        <article class="home-card home-card--green">
            <h3>Búsquedas</h3>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/infantes">Buscar Infante / Tutor</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/personal">Buscar Personal</a>
            </div>
        </article>
        <article class="home-card home-card--blue">
            <h3>Comedor y Sala</h3>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/comedor">Tablero Comedor (CU-36)</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/asistencia">Asistencia Diaria</a>
            </div>
        </article>
        <article class="home-card home-card--purple">
            <h3>Control Horario y Pagos</h3>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/fichaje">Terminal Fichaje</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/liquidacion">Liquidación y Recibos</a>
            </div>
        </article>
        <article class="home-card home-card--orange">
            <h3>Gestión Periódica y Documental</h3>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/infantes">Expedientes Médicos</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/seguros">Seguros EBY</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/memoria-anual">Memoria Anual IA</a>
            </div>
        </article>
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
