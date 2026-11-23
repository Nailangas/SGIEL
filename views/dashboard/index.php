<?php
$pageHeading = $admin ? 'Panel de Gestión y Dirección — Huerta "Rayito de Luz"' : 'Bienvenido a SGIEL — Huerta "Rayito de Luz"';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
$role = $user['role'] ?? '';
$operationalAccess = in_array($role, ['SuperAdmin', 'Personal Pedagogico'], true);
?>
<style>
    .home-modules { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; margin: 1.5rem 0; }
    .home-modules .home-card { display: flex; flex-direction: column; min-width: 0; min-height: 18rem; padding: 1.5rem; border-radius: 1.25rem; color: #fff; box-shadow: var(--shadow); transition: transform 0.2s ease, box-shadow 0.2s ease; border: 1px solid rgba(255,255,255,0.15); }
    .home-modules .home-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px -3px rgba(0,0,0,0.25); }
    .home-modules .home-card--green { background: #166534; }
    .home-modules .home-card--blue { background: #1e40af; }
    .home-modules .home-card--purple { background: #6b21a8; }
    .home-modules .home-card--orange { background: #9a3412; }
    .home-modules .home-card h3 { margin: 0 0 0.85rem; color: #fff; font-size: 1.25rem; line-height: 1.35; overflow-wrap: anywhere; font-weight: 800; }
    .home-modules .home-card .card-pill { font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; background: rgba(0,0,0,0.22); padding: 0.25rem 0.65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: 0.35rem; margin-bottom: 0.65rem; width: fit-content; border: 1px solid rgba(255,255,255,0.25); }
    .home-modules .home-card .card-desc { font-size: 0.82rem; line-height: 1.45; color: rgba(255,255,255,0.92); margin: 0 0 1rem; }
    .home-modules .home-card .card-metrics-box { display: flex; flex-direction: column; gap: 0.45rem; margin-bottom: 1.25rem; }
    .home-modules .home-card .card-metric-row { display: flex; justify-content: space-between; align-items: center; background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.2); padding: 0.4rem 0.65rem; border-radius: 8px; font-size: 0.78rem; }
    .home-modules .home-card .card-metric-label { color: rgba(255,255,255,0.85); font-weight: 500; }
    .home-modules .home-card .card-metric-val { font-weight: 800; color: #ffffff; }
    .home-modules .home-card__actions { display: flex; flex-direction: column; gap: 0.75rem; margin-top: auto; }
    .home-modules .home-card__button { display: flex; justify-content: space-between; align-items: center; padding: 0.8rem 1rem; border: 2px solid #fff; border-radius: 0.8rem; background: #fff; color: #172033; font-weight: 700; line-height: 1.4; text-align: left; text-decoration: none; overflow-wrap: anywhere; transition: all 0.15s ease; }
    .home-modules .home-card__button:hover { background: #f1f5f9; color: #172033; transform: translateY(-1px); box-shadow: 0 4px 10px rgba(0,0,0,0.15); }
    .home-modules .home-card__button:hover i { transform: translateX(3px); }
    .home-modules .home-card__button i { font-size: 0.82rem; opacity: 0.85; transition: transform 0.15s ease; }
    .home-modules .home-card__button:focus-visible { outline: 3px solid #fff; outline-offset: 4px; }
    @media (min-width: 768px) { .home-modules { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .home-modules { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
</style>

<!-- Grilla Horizontal de 4 Tarjetas Institucionales (Fotosíntesis) -->
<?php if ($operationalAccess): ?>
<section aria-labelledby="sections-title">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
        <h2 id="sections-title" style="margin: 0; font-size: 1.25rem; color: #1E4D2B; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-seedling text-emerald-600"></i> Secciones operativas
        </h2>
        <span style="font-size: 0.8rem; color: var(--text-muted); font-weight: 600;">Fundación Esperanza de Luz &bull; Jardín Maternal Rayito de Luz</span>
    </div>

    <div class="home-modules grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4">
        <?php if ($role === 'SuperAdmin'): ?>
        <article class="home-card home-card--green">
            <div class="card-pill">
                <i class="fa-solid fa-seedling text-amber-300"></i> 1. Semillero y Padrones
            </div>
            <h3>Búsquedas</h3>
            <p class="card-desc">Consulta unificada de legajos de niños, grupos familiares, cupos FIFO y padrón activo de personal.</p>
            <div class="card-metrics-box">
                <div class="card-metric-row">
                    <span class="card-metric-label">Infantes Activos:</span>
                    <span class="card-metric-val">40 niños (3 salas)</span>
                </div>
                <div class="card-metric-row">
                    <span class="card-metric-label">Equipo Educativo:</span>
                    <span class="card-metric-val">12 activos</span>
                </div>
            </div>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/infantes"><span>Buscar Infante / Tutor</span> <i class="fa-solid fa-arrow-right"></i></a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/personal"><span>Buscar Personal</span> <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </article>
        <?php endif; ?>

        <article class="home-card home-card--blue">
            <div class="card-pill">
                <i class="fa-solid fa-leaf text-emerald-300"></i> 2. Nutrición, Huerta y Sala
            </div>
            <h3>Comedor y Sala</h3>
            <p class="card-desc">Sincronización en tiempo real entre asistencia móvil en sala y raciones bromatológicas saludables.</p>
            <div class="card-metrics-box">
                <div class="card-metric-row">
                    <span class="card-metric-label">Presentes Hoy:</span>
                    <span class="card-metric-val">36 raciones</span>
                </div>
                <div class="card-metric-row">
                    <span class="card-metric-label">Dietas Especiales:</span>
                    <span class="card-metric-val">5 alertas activas</span>
                </div>
            </div>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/comedor"><span>Tablero Comedor (CU-36)</span> <i class="fa-solid fa-arrow-right"></i></a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/asistencia"><span>Asistencia Diaria</span> <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </article>

        <?php if ($role === 'SuperAdmin'): ?>
        <article class="home-card home-card--purple">
            <div class="card-pill">
                <i class="fa-solid fa-clock text-amber-300"></i> 3. Cuidado y Fichaje
            </div>
            <h3>Control Horario y Pagos</h3>
            <p class="card-desc">Turnos, cobertura de salas, fichaje biométrico en terminal única y liquidación de haberes docentes.</p>
            <div class="card-metrics-box">
                <div class="card-metric-row">
                    <span class="card-metric-label">Salas Cubiertas:</span>
                    <span class="card-metric-val">100%</span>
                </div>
                <div class="card-metric-row">
                    <span class="card-metric-label">Jornadas Inconclusas:</span>
                    <span class="card-metric-val">0 pendientes</span>
                </div>
            </div>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/fichaje"><span>Terminal Fichaje</span> <i class="fa-solid fa-arrow-right"></i></a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/liquidacion"><span>Liquidación y Recibos</span> <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </article>

        <article class="home-card home-card--orange">
            <div class="card-pill">
                <i class="fa-solid fa-shield-heart text-amber-300"></i> 4. Salud, Seguros e IA
            </div>
            <h3>Gestión Periódica y Documental</h3>
            <p class="card-desc">Expediente clínico 3FN (Ley 25.326), pólizas obligatorias convenio EBY y Memoria Anual con IA local.</p>
            <div class="card-metrics-box">
                <div class="card-metric-row">
                    <span class="card-metric-label">Póliza Acc. Personales:</span>
                    <span class="card-metric-val">Vigente</span>
                </div>
                <div class="card-metric-row">
                    <span class="card-metric-label">Motor IA Local:</span>
                    <span class="card-metric-val">Ollama Activo</span>
                </div>
            </div>
            <div class="home-card__actions">
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/infantes"><span>Expedientes Médicos</span> <i class="fa-solid fa-arrow-right"></i></a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/seguros"><span>Seguros EBY</span> <i class="fa-solid fa-arrow-right"></i></a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/memoria-anual"><span>Memoria Anual IA</span> <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </article>
        <?php endif; ?>
    </div>
</section>

<!-- Monitoreo Preventivo en Tiempo Real (Reglas de Negocio Activas) -->
<section aria-labelledby="monitoring-title" style="margin-top: 2rem; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow); overflow: hidden;">
    <div style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff; padding: 0.85rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
        <h2 id="monitoring-title" style="font-size: 0.95rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 0.5rem; color: #ffffff;">
            <i class="fa-solid fa-traffic-light text-amber-300"></i> Monitoreo Preventivo en Tiempo Real (Reglas de Negocio Activas)
        </h2>
        <span style="font-size: 0.75rem; color: #fde047; font-weight: 700; display: inline-flex; align-items: center; gap: 0.35rem;">
            <span class="status-dot online"></span> Reglas Activas en Memoria
        </span>
    </div>
    <div style="padding: 1.25rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
        <!-- Tarjeta 1: Custodia Ex-Ante -->
        <div style="padding: 1.15rem; border-radius: 12px; border: 1.5px solid rgba(225, 29, 72, 0.25); background: rgba(254, 242, 242, 0.5); display: flex; gap: 0.85rem; align-items: flex-start;">
            <div style="width: 38px; height: 38px; border-radius: 10px; background: #e11d48; color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px; box-shadow: 0 2px 6px rgba(225,29,72,0.3);">
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <div style="flex: 1; min-width: 0;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.35rem;">
                    <span style="font-size: 0.82rem; font-weight: 800; text-transform: uppercase; color: #9f1239;">Custodia Ex-Ante (RN-02 / RN-03)</span>
                    <span class="badge" style="background: #e11d48; color: #ffffff; font-size: 0.7rem; font-weight: 800; border-radius: 999px; padding: 0.15rem 0.5rem;">Supervisada</span>
                </div>
                <p style="margin: 0 0 0.65rem; font-size: 0.8rem; color: var(--text); line-height: 1.45;">Cobertura de salas obligatoria antes de habilitar asistencia infantil. Valida ratio docente/infante y titulación docente.</p>
                <a href="<?= escape(BASE_PATH) ?>/asignaciones" style="font-size: 0.8rem; font-weight: 700; color: #9f1239; text-decoration: underline; display: inline-flex; align-items: center; gap: 0.25rem;">Ver Tablero de Custodia y Salas &rarr;</a>
            </div>
        </div>

        <!-- Tarjeta 2: Convenio EBY y Pólizas -->
        <div style="padding: 1.15rem; border-radius: 12px; border: 1.5px solid rgba(245, 158, 11, 0.3); background: rgba(254, 243, 199, 0.45); display: flex; gap: 0.85rem; align-items: flex-start;">
            <div style="width: 38px; height: 38px; border-radius: 10px; background: #d97706; color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px; box-shadow: 0 2px 6px rgba(217,119,6,0.3);">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div style="flex: 1; min-width: 0;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.35rem;">
                    <span style="font-size: 0.82rem; font-weight: 800; text-transform: uppercase; color: #92400e;">Convenio EBY y Pólizas (RN-05)</span>
                    <span class="badge" style="background: #16a34a; color: #ffffff; font-size: 0.7rem; font-weight: 800; border-radius: 999px; padding: 0.15rem 0.5rem;">Vigente</span>
                </div>
                <p style="margin: 0 0 0.65rem; font-size: 0.8rem; color: var(--text); line-height: 1.45;">Póliza de Responsabilidad Civil y Accidentes Personales vigente para todas las salas del Jardín y Huerta.</p>
                <a href="<?= escape(BASE_PATH) ?>/seguros" style="font-size: 0.8rem; font-weight: 700; color: #92400e; text-decoration: underline; display: inline-flex; align-items: center; gap: 0.25rem;">Consultar Pólizas Oficiales &rarr;</a>
            </div>
        </div>

        <!-- Tarjeta 3: Bromatología y Alérgenos -->
        <div style="padding: 1.15rem; border-radius: 12px; border: 1.5px solid rgba(16, 185, 129, 0.3); background: rgba(236, 253, 245, 0.45); display: flex; gap: 0.85rem; align-items: flex-start;">
            <div style="width: 38px; height: 38px; border-radius: 10px; background: #059669; color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px; box-shadow: 0 2px 6px rgba(5,150,105,0.3);">
                <i class="fa-solid fa-utensils"></i>
            </div>
            <div style="flex: 1; min-width: 0;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.35rem;">
                    <span style="font-size: 0.82rem; font-weight: 800; text-transform: uppercase; color: #065f46;">Bromatología y Alérgenos (RN-07)</span>
                    <span class="badge" style="background: #059669; color: #ffffff; font-size: 0.7rem; font-weight: 800; border-radius: 999px; padding: 0.15rem 0.5rem;">Controlado</span>
                </div>
                <p style="margin: 0 0 0.65rem; font-size: 0.8rem; color: var(--text); line-height: 1.45;">Cálculo estricto de raciones según presentes y dietas especiales sin exponer alérgenos ni datos de salud reservados.</p>
                <a href="<?= escape(BASE_PATH) ?>/comedor" style="font-size: 0.8rem; font-weight: 700; color: #065f46; text-decoration: underline; display: inline-flex; align-items: center; gap: 0.25rem;">Abrir Tablero de Comedor &rarr;</a>
            </div>
        </div>
    </div>
    <?php if ($role === 'SuperAdmin'): ?>
    <div style="padding: 0.75rem 1.25rem; background: var(--surface-alt); border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
        <span style="font-size: 0.78rem; color: var(--text-muted); font-weight: 500;">Referencia Estética y Prototipo Oficial Fotosíntesis</span>
        <a href="<?= escape(BASE_PATH) ?>/prototipo" class="btn btn-secondary" style="font-size: 0.78rem; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;">
            <i class="fa-solid fa-palette text-purple-600"></i> Prototipo Fotosíntesis
        </a>
    </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
