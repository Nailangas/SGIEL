<?php
$pageHeading = $admin ? 'Panel de Gestión y Dirección — Huerta "Rayito de Luz"' : 'Bienvenido a SGIEL — Huerta "Rayito de Luz"';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
$role = $user['role'] ?? '';
$operationalAccess = in_array($role, ['SuperAdmin', 'Personal Pedagogico'], true);
?>
<style>
    .home-modules {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 0.95rem;
        margin: 1rem 0;
    }
    @media (min-width: 680px) { .home-modules { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1100px) { .home-modules { grid-template-columns: repeat(4, minmax(0, 1fr)); } }

    .home-card {
        display: flex;
        flex-direction: column;
        min-width: 0;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 14px;
        box-shadow: var(--shadow);
        overflow: hidden;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .home-card:hover {
        transform: translateY(-2px);
        border-color: #4A235A;
        box-shadow: 0 8px 20px -2px rgba(74, 35, 90, 0.16);
    }
    .home-card__header {
        padding: 0.65rem 1rem;
        color: #ffffff;
        font-weight: 800;
        font-size: 0.88rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .home-card__header--purple { background: #4A235A; }
    .home-card__header--green { background: #1E4D2B; }
    .home-card__header--ginura { background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); }
    .home-card__header--violet { background: #633078; }

    .home-card__body {
        padding: 0.85rem 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
        flex: 1;
    }
    .home-card__desc {
        font-size: 0.78rem;
        color: var(--text-muted);
        line-height: 1.4;
        margin: 0;
    }
    .home-card__chip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.75rem;
        padding: 0.35rem 0.65rem;
        border-radius: 6px;
        border: 1px solid var(--border);
        background: var(--surface-alt);
        color: var(--text);
        font-weight: 600;
    }
    .home-card__actions {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        padding: 0.85rem 1rem;
        padding-top: 0;
        margin-top: auto;
    }
    .home-card__button {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.45rem 0.85rem;
        border-radius: 8px;
        background: #4A235A;
        color: #ffffff;
        font-weight: 700;
        font-size: 0.8rem;
        text-decoration: none;
        transition: all 0.2s ease;
        border: none;
    }
    .home-card__button:hover {
        background: #633078;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(74, 35, 90, 0.25);
        color: #ffffff;
    }
    .home-card__button--sec {
        background: var(--surface-alt);
        color: var(--text);
        border: 1px solid var(--border);
    }
    .home-card__button--sec:hover {
        background: var(--surface);
        border-color: #633078;
        color: #4A235A;
        box-shadow: 0 4px 10px rgba(74, 35, 90, 0.12);
    }

    .quick-access-bar {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.6rem;
        margin: 0.75rem 0 1.25rem;
    }
    @media (min-width: 640px) { .quick-access-bar { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .quick-access-bar { grid-template-columns: repeat(6, minmax(0, 1fr)); } }

    .quick-btn {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        padding: 0.65rem 0.75rem;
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
        font-size: 0.92rem;
        color: #fff;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
        padding: 0.9rem;
        border-radius: 14px;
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
        box-shadow: 0 8px 20px rgba(74, 35, 90, 0.15);
    }
    .quick-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.5rem;
        font-size: 1.05rem;
        color: #fff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.12);
    }

    html.dark .home-card, body.dark .home-card {
        background: #171424 !important;
        border-color: #32294A !important;
    }
    html.dark .home-card__chip, body.dark .home-card__chip {
        background: #201B33 !important;
        border-color: #32294A !important;
        color: #F1F5F9 !important;
    }
    html.dark .home-card__button--sec, body.dark .home-card__button--sec {
        background: #201B33 !important;
        border-color: #32294A !important;
        color: #F1F5F9 !important;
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
                <i class="fa-solid fa-tablet-screen-button text-amber-300"></i> Terminal de Fichaje (Habilitar Aquí)
            </a>
            <a href="<?= escape(BASE_PATH) ?>/asistencia" class="btn" style="background-color: #1E4D2B; color: #ffffff; padding: 0.55rem 1rem; font-weight: 700; text-decoration: none; border-radius: 10px; display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.84rem;">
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
        <a href="<?= escape(BASE_PATH) ?>/infantes/espera" class="quick-btn">
            <div class="quick-icon" style="background: #633078;"><i class="fa-solid fa-hourglass-half"></i></div>
            <strong style="font-size: 0.82rem; font-weight: 800;">Lista Espera FIFO</strong>
            <small style="color: var(--text-muted); font-size: 0.72rem;">Cupos 72hs</small>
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
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
        <h2 id="sections-title" style="margin: 0; font-size: 1.25rem; color: #1E4D2B; font-weight: 800;">
            <i class="fa-solid fa-seedling mr-1 text-emerald-600"></i> Secciones operativas institucionales
        </h2>
        <span style="font-size: 0.82rem; color: var(--text-muted); font-weight: 500;">Acceso coordinado por perfil directivo y docente</span>
    </div>

    <div class="home-modules">
        <?php if ($role === 'SuperAdmin'): ?>
        <article class="home-card">
            <div class="home-card__header home-card__header--purple">
                <span>1. Semillero y Padrones</span>
                <i class="fa-solid fa-seedling text-amber-300"></i>
            </div>
            <div class="home-card__body">
                <p class="home-card__desc">Consulta 3FN de legajos de niños, hermanos vinculados, cupos y nómina de personal voluntario.</p>
                <div class="home-card__chip">
                    <span>Infantes Registrados:</span>
                    <strong style="color: #4A235A;">Legajos 3FN</strong>
                </div>
                <div class="home-card__chip">
                    <span>Personal Voluntario:</span>
                    <strong style="color: #1E4D2B;">Padrón Activo</strong>
                </div>
            </div>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/infantes"><span><i class="fa-solid fa-children mr-1"></i> Buscar Infante / Tutor</span> <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i></a>
                <a class="home-card__button home-card__button--sec" href="<?= escape(BASE_PATH) ?>/personal"><span><i class="fa-solid fa-users mr-1"></i> Buscar Personal</span> <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i></a>
            </div>
        </article>
        <?php endif; ?>

        <article class="home-card">
            <div class="home-card__header home-card__header--green">
                <span>2. Nutrición, Huerta y Sala</span>
                <i class="fa-solid fa-leaf text-emerald-300"></i>
            </div>
            <div class="home-card__body">
                <p class="home-card__desc">Sincronización en tiempo real entre asistencia móvil en sala y raciones bromatológicas seguras.</p>
                <div class="home-card__chip">
                    <span>Servicio Comedor:</span>
                    <strong style="color: #1E4D2B;">Raciones Seguras</strong>
                </div>
                <div class="home-card__chip">
                    <span>Salas y Talleres:</span>
                    <strong style="color: #4A235A;">Control Asistencia</strong>
                </div>
            </div>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/comedor"><span><i class="fa-solid fa-utensils mr-1"></i> Tablero Comedor (CU-36)</span> <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i></a>
                <a class="home-card__button home-card__button--sec" href="<?= escape(BASE_PATH) ?>/asistencia"><span><i class="fa-solid fa-clipboard-user mr-1"></i> Asistencia Diaria</span> <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i></a>
            </div>
        </article>

        <?php if ($role === 'SuperAdmin'): ?>
        <article class="home-card">
            <div class="home-card__header home-card__header--ginura">
                <span>3. Cuidado y Fichaje</span>
                <i class="fa-solid fa-sun text-amber-300"></i>
            </div>
            <div class="home-card__body">
                <p class="home-card__desc">Terminal única LAN con PIN, custodia ex-ante de salas y liquidación semanal no fiscal (RN-08).</p>
                <div class="home-card__chip">
                    <span>Fichaje PIN LAN:</span>
                    <strong style="color: #4A235A;">Terminal Única</strong>
                </div>
                <div class="home-card__chip">
                    <span>Custodia de Salas:</span>
                    <strong style="color: #1E4D2B;">Cobertura Activa</strong>
                </div>
            </div>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/terminal"><span><i class="fa-solid fa-desktop mr-1"></i> Habilitar Terminal</span> <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i></a>
                <a class="home-card__button home-card__button--sec" href="<?= escape(BASE_PATH) ?>/fichaje"><span><i class="fa-solid fa-clock mr-1"></i> Terminal Fichaje</span> <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i></a>
                <a class="home-card__button home-card__button--sec" href="<?= escape(BASE_PATH) ?>/liquidacion"><span><i class="fa-solid fa-file-invoice-dollar mr-1"></i> Liquidación y Recibos</span> <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i></a>
            </div>
        </article>

        <article class="home-card">
            <div class="home-card__header home-card__header--violet">
                <span>4. Salud, Seguros e IA</span>
                <i class="fa-solid fa-shield-halved text-amber-300"></i>
            </div>
            <div class="home-card__body">
                <p class="home-card__desc">Pólizas de seguro escolar EBY, aptos médicos vigentes y memoria anual formal asistida por IA local.</p>
                <div class="home-card__chip">
                    <span>Seguros EBY:</span>
                    <strong style="color: #4A235A;">Pólizas Oficiales</strong>
                </div>
                <div class="home-card__chip">
                    <span>Auditoría Médica:</span>
                    <strong style="color: #1E4D2B;">Aptos Vigentes</strong>
                </div>
            </div>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/infantes"><span><i class="fa-solid fa-notes-medical mr-1"></i> Expedientes Médicos</span> <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i></a>
                <a class="home-card__button home-card__button--sec" href="<?= escape(BASE_PATH) ?>/seguros"><span><i class="fa-solid fa-file-shield mr-1"></i> Seguros EBY</span> <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i></a>
                <a class="home-card__button home-card__button--sec" href="<?= escape(BASE_PATH) ?>/memoria-anual"><span><i class="fa-solid fa-robot mr-1"></i> Memoria Anual IA</span> <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i></a>
            </div>
        </article>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
