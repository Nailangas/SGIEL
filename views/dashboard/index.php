<?php
$pageHeading = $admin ? 'Panel de Gestión y Dirección — Huerta "Rayito de Luz"' : 'Bienvenido a SGIEL — Huerta "Rayito de Luz"';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
$role = $user['role'] ?? '';
$operationalAccess = in_array($role, ['SuperAdmin', 'Personal Pedagogico'], true);
?>
<style>
    .home-modules { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; margin: 1.5rem 0; }
    .home-modules .home-card { display: flex; flex-direction: column; min-width: 0; min-height: 18rem; padding: 1.5rem; border-radius: 1.25rem; color: #fff; box-shadow: var(--shadow); transition: transform 0.2s ease, box-shadow 0.2s ease; }
    .home-modules .home-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px -3px rgba(0,0,0,0.25); }
    .home-modules .home-card--green { background: #166534; }
    .home-modules .home-card--blue { background: #1e40af; }
    .home-modules .home-card--purple { background: #6b21a8; }
    .home-modules .home-card--orange { background: #9a3412; }
    .home-modules .home-card h3 { margin: 0 0 1.5rem; color: #fff; font-size: 1.3rem; line-height: 1.35; overflow-wrap: anywhere; font-weight: 800; }
    .home-modules .home-card__actions { display: flex; flex-direction: column; gap: 0.75rem; margin-top: auto; }
    .home-modules .home-card__button { display: block; padding: 0.8rem 1rem; border: 2px solid #fff; border-radius: 0.8rem; background: #fff; color: #172033; font-weight: 700; line-height: 1.4; text-align: center; text-decoration: none; overflow-wrap: anywhere; transition: all 0.15s ease; }
    .home-modules .home-card__button:hover { background: #f1f5f9; color: #172033; transform: translateY(-1px); box-shadow: 0 4px 10px rgba(0,0,0,0.15); }
    .home-modules .home-card__button:focus-visible { outline: 3px solid #fff; outline-offset: 4px; }
    @media (min-width: 768px) { .home-modules { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .home-modules { grid-template-columns: repeat(4, minmax(0, 1fr)); } }

    .quick-access-bar {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.6rem;
        margin: 0.75rem 0 1rem;
    }
    @media (min-width: 640px) { .quick-access-bar { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .quick-access-bar { grid-template-columns: repeat(6, minmax(0, 1fr)); } }

    .quick-btn {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        padding: 0.65rem 0.85rem;
        border-radius: 12px;
        background: var(--surface);
        border: 1px solid var(--border);
        text-decoration: none;
        color: var(--text);
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: var(--shadow-sm);
    }
    .quick-btn:hover {
        border-color: #4A235A;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(74, 35, 90, 0.15);
    }
    .quick-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.35rem;
        font-size: 0.95rem;
        color: #fff;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    html.dark .quick-btn, body.dark .quick-btn {
        background: #171424 !important;
        border-color: #32294A !important;
    }
</style>

<!-- Bienvenida Institucional Fotosíntesis -->
<section class="op-panel op-hero" aria-labelledby="overview-title" style="background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); border-top: 5px solid #1E4D2B; padding: 1.15rem 1.35rem; box-shadow: var(--shadow);">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.85rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem; flex-wrap: wrap;">
                <span class="badge" style="background: #f3e8ff; color: #4A235A; font-weight: 800; font-size: 0.76rem; border: 1px solid #d8b4fe; border-radius: 9999px;">
                    <i class="fa-solid fa-sun text-amber-500 mr-1"></i> OPERACIÓN DIARIA &bull; CUIDAR ES HACER CRECER
                </span>
                <span class="badge" style="background: #eaf2eb; color: #1E4D2B; font-weight: 700; font-size: 0.74rem; border: 1px solid #c7e1ce; border-radius: 9999px;">
                    <span class="status-dot online"></span> Red LAN Posadas
                </span>
            </div>
            <h2 id="overview-title" style="margin: 0.2rem 0 0.35rem; font-size: 1.35rem; color: #1E4D2B; font-weight: 800;">Una mirada a la jornada de la Huerta y Salas</h2>
            <p style="margin: 0; color: var(--text-muted); font-size: 0.86rem; font-weight: 500;">Como en nuestra huerta educativa, cada niño crece sano cuando recibe luz, nutrición saludable y cuidado afectivo.</p>
        </div>
        <?php if ($role === 'SuperAdmin'): ?>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <a href="<?= escape(BASE_PATH) ?>/terminal" class="btn btn-accent" style="background-color: #4A235A; color: #ffffff; padding: 0.55rem 1rem; font-weight: 800; text-decoration: none; border-radius: 10px; display: inline-flex; align-items: center; gap: 0.45rem; box-shadow: var(--shadow-sm); font-size: 0.84rem;">
                <i class="fa-solid fa-tablet-screen-button text-amber-300"></i> Terminal de Fichaje
            </a>
            <a href="<?= escape(BASE_PATH) ?>/prototipo" class="btn btn-secondary" style="background: var(--surface-alt); color: var(--accent); border: 1.5px solid var(--border); padding: 0.55rem 1rem; font-weight: 700; text-decoration: none; border-radius: 10px; display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.84rem;">
                <i class="fa-solid fa-palette text-purple-600"></i> Prototipo Fotosíntesis
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Barra de Botones de Acceso Rápido Directos -->
<section aria-label="Accesos rápidos directos" style="margin: 1.25rem 0;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem;">
        <span style="font-size: 0.82rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #4A235A; display: flex; align-items: center; gap: 0.4rem;">
            <i class="fa-solid fa-bolt" style="color: #f59e0b;"></i> Accesos Rápidos Directos
        </span>
        <span style="font-size: 0.78rem; color: var(--text-muted); font-weight: 500;">Navegación inmediata a tareas cotidianas del Jardín</span>
    </div>
    <div class="quick-access-bar">
        <a href="<?= escape(BASE_PATH) ?>/fichaje" target="_blank" class="quick-btn">
            <div class="quick-icon" style="background: #4A235A;"><i class="fa-solid fa-fingerprint text-amber-300"></i></div>
            <strong style="font-size: 0.82rem; font-weight: 800;">Marcar Fichaje</strong>
            <small style="color: var(--text-muted); font-size: 0.72rem;">Kiosco UI-01 ↗</small>
        </a>
        <a href="<?= escape(BASE_PATH) ?>/asistencia" class="quick-btn">
            <div class="quick-icon" style="background: #1E4D2B;"><i class="fa-solid fa-mobile-screen text-emerald-300"></i></div>
            <strong style="font-size: 0.82rem; font-weight: 800;">Asistencia Diaria</strong>
            <small style="color: var(--text-muted); font-size: 0.72rem;">Móvil UI-03</small>
        </a>
        <a href="<?= escape(BASE_PATH) ?>/comedor" class="quick-btn">
            <div class="quick-icon" style="background: #e11d48;"><i class="fa-solid fa-utensils"></i></div>
            <strong style="font-size: 0.82rem; font-weight: 800;">Comedor y Huerta</strong>
            <small style="color: var(--text-muted); font-size: 0.72rem;">Tablero UI-04</small>
        </a>
        <a href="<?= escape(BASE_PATH) ?>/asignaciones" class="quick-btn">
            <div class="quick-icon" style="background: #d97706;"><i class="fa-solid fa-user-shield"></i></div>
            <strong style="font-size: 0.82rem; font-weight: 800;">Custodia Salas</strong>
            <small style="color: var(--text-muted); font-size: 0.72rem;">Suplencias UI-02</small>
        </a>
        <a href="<?= escape(BASE_PATH) ?>/terminal" class="quick-btn">
            <div class="quick-icon" style="background: #633078;"><i class="fa-solid fa-desktop text-amber-300"></i></div>
            <strong style="font-size: 0.82rem; font-weight: 800;">Terminal Única</strong>
            <small style="color: var(--text-muted); font-size: 0.72rem;">Habilitar Terminal</small>
        </a>
        <a href="<?= escape(BASE_PATH) ?>/memoria-anual" class="quick-btn">
            <div class="quick-icon" style="background: #334155;"><i class="fa-solid fa-wand-magic-sparkles text-amber-300"></i></div>
            <strong style="font-size: 0.82rem; font-weight: 800;">Memoria Anual IA</strong>
            <small style="color: var(--text-muted); font-size: 0.72rem;">Ollama UI-05</small>
        </a>
    </div>
</section>

<!-- Grilla Horizontal de 4 Tarjetas Institucionales (Fotosíntesis) -->
<?php if ($operationalAccess): ?>
<section aria-labelledby="sections-title">
    <h2 id="sections-title" style="margin: 0 0 0.5rem; font-size: 1.25rem; color: #1E4D2B; font-weight: 800;">
        <i class="fa-solid fa-seedling mr-1 text-emerald-600"></i> Secciones operativas
    </h2>

    <div class="home-modules grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4">
        <?php if ($role === 'SuperAdmin'): ?>
        <article class="home-card home-card--green">
            <h3>Búsquedas</h3>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/infantes">Buscar Infante / Tutor</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/personal">Buscar Personal</a>
            </div>
        </article>
        <?php endif; ?>

        <article class="home-card home-card--blue">
            <h3>Comedor y Sala</h3>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/comedor">Tablero Comedor (CU-36)</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/asistencia">Asistencia Diaria</a>
            </div>
        </article>

        <?php if ($role === 'SuperAdmin'): ?>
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
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
