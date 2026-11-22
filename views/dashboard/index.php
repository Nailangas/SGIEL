<?php
$pageHeading = $admin ? 'Panel de Gestión y Dirección — Huerta "Rayito de Luz"' : 'Bienvenido a SGIEL — Huerta "Rayito de Luz"';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
$role = $user['role'] ?? '';
$operationalAccess = in_array($role, ['SuperAdmin', 'Personal Pedagogico'], true);
?>
<style>
    .home-modules { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; margin: 1.5rem 0; }
    .home-modules .home-card { display: flex; flex-direction: column; min-width: 0; min-height: 18rem; padding: 1.5rem; border-radius: 1.25rem; color: #fff; box-shadow: 0 4px 12px rgba(0,0,0,0.08); transition: transform 0.2s ease, box-shadow 0.2s ease; }
    .home-modules .home-card:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(0,0,0,0.12); }
    .home-modules .home-card--green { background: linear-gradient(135deg, #1E4D2B 0%, #15391e 100%); border-top: 4px solid #10B981; }
    .home-modules .home-card--blue { background: linear-gradient(135deg, #4A235A 0%, #30173b 100%); border-top: 4px solid #C084FC; }
    .home-modules .home-card--purple { background: linear-gradient(135deg, #4A235A 0%, #2A1536 100%); border-top: 4px solid #FDE047; }
    .home-modules .home-card--orange { background: linear-gradient(135deg, #1E4D2B 0%, #0d2815 100%); border-top: 4px solid #F59E0B; }
    .home-modules .home-card h3 { margin: 0 0 1.25rem; color: #fff; font-size: 1.25rem; line-height: 1.35; overflow-wrap: anywhere; display: flex; align-items: center; justify-content: space-between; }
    .home-modules .home-card__actions { display: flex; flex-direction: column; gap: 0.75rem; margin-top: auto; }
    .home-modules .home-card__button { display: block; padding: 0.75rem 1rem; border: 2px solid rgba(255,255,255,0.8); border-radius: 0.8rem; background: #ffffff; color: #172033; font-weight: 700; line-height: 1.4; text-align: center; text-decoration: none; overflow-wrap: anywhere; transition: all 0.15s ease; font-size: 0.88rem; }
    .home-modules .home-card__button:hover { background: #f8fafc; color: #4A235A; border-color: #fde047; transform: translateY(-1px); }
    .home-modules .home-card__button:focus-visible { outline: 3px solid #fde047; outline-offset: 3px; }
    @media (min-width: 768px) { .home-modules { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1200px) { .home-modules { grid-template-columns: repeat(4, minmax(0, 1fr)); } }

    .quick-access-bar {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.75rem;
        margin: 1.25rem 0 1.75rem;
    }
    @media (min-width: 640px) { .quick-access-bar { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .quick-access-bar { grid-template-columns: repeat(6, minmax(0, 1fr)); } }

    .quick-btn {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        padding: 0.85rem;
        border-radius: 12px;
        background: var(--surface);
        border: 1.5px solid var(--border);
        text-decoration: none;
        color: var(--text);
        transition: all 0.2s ease;
        box-shadow: var(--shadow-sm);
    }
    .quick-btn:hover {
        border-color: #4A235A;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(74, 35, 90, 0.15);
    }
    .quick-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.5rem;
        font-size: 1rem;
        color: #fff;
    }
</style>

<!-- Bienvenida Institucional Fotosíntesis -->
<section class="op-panel op-hero" aria-labelledby="overview-title" style="background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); border-top: 5px solid #1E4D2B; padding: 1.5rem; box-shadow: var(--shadow);">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem; flex-wrap: wrap;">
                <span class="op-eyebrow" style="margin: 0; color: #4A235A; font-weight: 800; font-size: 0.82rem; letter-spacing: 0.05em; text-transform: uppercase;">
                    <i class="fa-solid fa-sun text-amber-500 mr-1"></i> OPERACIÓN DIARIA &bull; CUIDAR ES HACER CRECER
                </span>
                <span class="badge" style="background: #eaf2eb; color: #1E4D2B; font-weight: 700; font-size: 0.75rem; border: 1px solid #c7e1ce;">
                    <span class="status-dot online"></span> Red LAN Posadas
                </span>
            </div>
            <h2 id="overview-title" style="margin: 0.25rem 0 0.5rem; font-size: 1.5rem; color: #1E4D2B; font-weight: 800;">Una mirada a la jornada de la Huerta y Salas</h2>
            <p style="margin: 0; color: var(--text-muted); font-size: 0.9rem;">Como en nuestra huerta educativa, cada niño crece sano cuando recibe luz, nutrición saludable y cuidado afectivo.</p>
        </div>
        <?php if ($role === 'SuperAdmin'): ?>
        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
            <a href="<?= escape(BASE_PATH) ?>/terminal" class="btn btn-accent" style="background-color: #4A235A; color: #ffffff; padding: 0.65rem 1.25rem; font-weight: 800; text-decoration: none; border-radius: 10px; display: inline-flex; align-items: center; gap: 0.5rem; box-shadow: var(--shadow-sm); font-size: 0.88rem;">
                <i class="fa-solid fa-tablet-screen-button text-amber-300"></i> Terminal de Fichaje (Habilitar Aquí)
            </a>
            <a href="<?= escape(BASE_PATH) ?>/asistencia" class="btn" style="background-color: #1E4D2B; color: #ffffff; padding: 0.65rem 1.25rem; font-weight: 700; text-decoration: none; border-radius: 10px; display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.88rem;">
                <i class="fa-solid fa-mobile-screen-button text-emerald-300"></i> Asistencia en Sala (UI-03)
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Barra de Botones de Acceso Rápido Directos (1 clic) -->
<section aria-label="Accesos rápidos directos" style="margin: 1.5rem 0;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
        <span style="font-size: 0.82rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #4A235A; display: flex; align-items: center; gap: 0.4rem;">
            <i class="fa-solid fa-bolt" style="color: #f59e0b;"></i> Accesos Rápidos Directos
        </span>
        <span style="font-size: 0.78rem; color: var(--text-muted);">Navegación inmediata a tareas cotidianas del Jardín</span>
    </div>
    <div class="quick-access-bar">
        <a href="<?= escape(BASE_PATH) ?>/fichaje" target="_blank" class="quick-btn">
            <div class="quick-icon" style="background: #4A235A;"><i class="fa-solid fa-fingerprint text-amber-300"></i></div>
            <strong style="font-size: 0.82rem;">Marcar Fichaje</strong>
            <small style="color: var(--text-muted); font-size: 0.72rem;">Kiosco UI-01 ↗</small>
        </a>
        <a href="<?= escape(BASE_PATH) ?>/asistencia" class="quick-btn">
            <div class="quick-icon" style="background: #1E4D2B;"><i class="fa-solid fa-mobile-screen text-emerald-300"></i></div>
            <strong style="font-size: 0.82rem;">Asistencia Diaria</strong>
            <small style="color: var(--text-muted); font-size: 0.72rem;">Móvil UI-03</small>
        </a>
        <a href="<?= escape(BASE_PATH) ?>/comedor" class="quick-btn">
            <div class="quick-icon" style="background: #e11d48;"><i class="fa-solid fa-utensils"></i></div>
            <strong style="font-size: 0.82rem;">Comedor y Huerta</strong>
            <small style="color: var(--text-muted); font-size: 0.72rem;">Tablero UI-04</small>
        </a>
        <a href="<?= escape(BASE_PATH) ?>/asignaciones" class="quick-btn">
            <div class="quick-icon" style="background: #d97706;"><i class="fa-solid fa-user-shield"></i></div>
            <strong style="font-size: 0.82rem;">Custodia Salas</strong>
            <small style="color: var(--text-muted); font-size: 0.72rem;">Suplencias UI-02</small>
        </a>
        <a href="<?= escape(BASE_PATH) ?>/infantes/espera" class="quick-btn">
            <div class="quick-icon" style="background: #633078;"><i class="fa-solid fa-hourglass-half"></i></div>
            <strong style="font-size: 0.82rem;">Lista Espera FIFO</strong>
            <small style="color: var(--text-muted); font-size: 0.72rem;">Cupos 72hs</small>
        </a>
        <a href="<?= escape(BASE_PATH) ?>/memoria-anual" class="quick-btn">
            <div class="quick-icon" style="background: #334155;"><i class="fa-solid fa-wand-magic-sparkles text-amber-300"></i></div>
            <strong style="font-size: 0.82rem;">Memoria Anual IA</strong>
            <small style="color: var(--text-muted); font-size: 0.72rem;">Ollama UI-05</small>
        </a>
    </div>
</section>

<!-- Grilla Horizontal de 4 Tarjetas Institucionales (Fotosíntesis) -->
<?php if ($operationalAccess): ?>
<section aria-labelledby="sections-title">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
        <h2 id="sections-title" style="margin: 0; font-size: 1.25rem; color: #1E4D2B; font-weight: 800;">
            <i class="fa-solid fa-seedling mr-1 text-emerald-600"></i> Secciones operativas institucionales
        </h2>
        <span style="font-size: 0.82rem; color: var(--text-muted);">Acceso coordinado por perfil directivo y docente</span>
    </div>

    <div class="home-modules grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4">
        <?php if ($role === 'SuperAdmin'): ?>
        <article class="home-card home-card--green">
            <h3><span>1. Semillero y Padrones</span> <i class="fa-solid fa-seedling" style="color: #6ee7b7;"></i></h3>
            <p style="font-size: 0.82rem; color: rgba(255,255,255,0.85); line-height: 1.5; margin: 0 0 1rem;">Consulta 3FN de legajos de niños, hermanos vinculados, cupos y nómina de personal voluntario.</p>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/infantes"><i class="fa-solid fa-children mr-1"></i> Buscar Infante / Tutor</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/personal"><i class="fa-solid fa-users mr-1"></i> Buscar Personal</a>
            </div>
        </article>
        <?php endif; ?>

        <article class="home-card home-card--blue">
            <h3><span>2. Nutrición, Huerta y Sala</span> <i class="fa-solid fa-leaf" style="color: #6ee7b7;"></i></h3>
            <p style="font-size: 0.82rem; color: rgba(255,255,255,0.85); line-height: 1.5; margin: 0 0 1rem;">Sincronización en tiempo real entre asistencia móvil en sala y raciones bromatológicas seguras.</p>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/comedor"><i class="fa-solid fa-utensils mr-1"></i> Tablero Comedor (CU-36)</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/asistencia"><i class="fa-solid fa-clipboard-user mr-1"></i> Asistencia Diaria</a>
            </div>
        </article>

        <?php if ($role === 'SuperAdmin'): ?>
        <article class="home-card home-card--purple">
            <h3><span>3. Cuidado y Fichaje</span> <i class="fa-solid fa-sun" style="color: #fde047;"></i></h3>
            <p style="font-size: 0.82rem; color: rgba(255,255,255,0.85); line-height: 1.5; margin: 0 0 1rem;">Terminal única LAN con PIN, custodia ex-ante de salas y liquidación semanal no fiscal (RN-08).</p>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/terminal"><i class="fa-solid fa-desktop mr-1"></i> Habilitar Terminal</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/fichaje"><i class="fa-solid fa-clock mr-1"></i> Terminal Fichaje</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/liquidacion"><i class="fa-solid fa-file-invoice-dollar mr-1"></i> Liquidación y Recibos</a>
            </div>
        </article>

        <article class="home-card home-card--orange">
            <h3><span>4. Salud, Seguros e IA</span> <i class="fa-solid fa-shield-halved" style="color: #fde047;"></i></h3>
            <p style="font-size: 0.82rem; color: rgba(255,255,255,0.85); line-height: 1.5; margin: 0 0 1rem;">Pólizas de seguro escolar EBY, aptos médicos vigentes y memoria anual formal asistida por IA local.</p>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/infantes"><i class="fa-solid fa-notes-medical mr-1"></i> Expedientes Médicos</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/seguros"><i class="fa-solid fa-file-shield mr-1"></i> Seguros EBY</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/memoria-anual"><i class="fa-solid fa-robot mr-1"></i> Memoria Anual IA</a>
            </div>
        </article>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
