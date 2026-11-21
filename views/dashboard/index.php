<?php
$pageHeading = $admin ? 'Panel de Gestión y Dirección' : 'Bienvenido a SGIEL';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
$role = $user['role'] ?? '';
$operationalAccess = in_array($role, ['SuperAdmin', 'Personal Pedagogico'], true);
?>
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
<section class="op-panel op-hero" aria-labelledby="overview-title">
    <p class="op-eyebrow">OPERACIÓN DIARIA · RESUMEN</p>
    <h2 id="overview-title">Una mirada a la jornada</h2>
    <p>Acceda a cada sección para consultar la información disponible de su sala y turno.</p>
</section>
<?php if ($operationalAccess): ?>
<section aria-labelledby="sections-title">
    <h2 id="sections-title">Secciones operativas</h2>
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
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/terminal"><i class="fa-solid fa-desktop mr-1"></i> Habilitar Terminal</a>
                <a class="home-card__button" href="<?= escape(BASE_PATH) ?>/fichaje"><i class="fa-solid fa-clock mr-1"></i> Terminal Fichaje</a>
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
