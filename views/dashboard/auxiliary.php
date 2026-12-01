<?php
declare(strict_types=1);

$pageHeading = 'Inicio — Auxiliar de Sala';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';

$custodiasHoy = $custodiasHoy ?? [];
$horariosTurno = $horariosTurno ?? [
    'Manana' => '08:00 a 12:00 hs',
    'Tarde' => '13:30 a 17:30 hs',
];
$isPreview = $isPreview ?? !empty($user['preview_role']);
?>

<style>
    .aux-dashboard {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }
    .aux-custody-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-top: 5px solid #1E4D2B;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow);
        padding: 1.5rem;
    }
    .aux-custody-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    .aux-custody-title {
        margin: 0 0 0.25rem;
        font-size: 1.2rem;
        font-weight: 800;
        color: var(--primary);
        display: flex;
        align-items: center;
        gap: 0.55rem;
    }
    .aux-custody-sub {
        margin: 0;
        font-size: 0.9rem;
        color: var(--text-muted);
    }
    .aux-custody-list {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 1rem;
    }
    .aux-custody-slot {
        background: var(--surface-alt);
        border: 1.5px solid var(--border);
        border-radius: var(--radius);
        padding: 1.1rem 1.25rem;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        justify-content: space-between;
    }
    .aux-slot-badges {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    .aux-slot-room {
        margin: 0;
        font-size: 1.12rem;
        font-weight: 800;
        color: var(--text);
    }
    .aux-slot-time {
        margin: 0;
        font-size: 0.86rem;
        font-weight: 600;
        color: var(--text-muted);
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    .aux-empty-custody {
        background: var(--surface-alt);
        border: 1.5px dashed var(--border);
        border-radius: var(--radius);
        padding: 1.25rem;
        display: flex;
        align-items: flex-start;
        gap: 0.9rem;
        color: var(--text);
    }
    .aux-empty-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: rgba(74, 35, 90, 0.12);
        color: var(--accent);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1.1rem;
    }
    .aux-actions-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1.15rem;
    }
    @media (min-width: 768px) {
        .aux-actions-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    .aux-action-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 1.35rem;
        box-shadow: var(--shadow-sm);
        text-decoration: none;
        color: inherit;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 0.9rem;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    }
    .aux-action-card:hover,
    .aux-action-card:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 10px 22px -6px rgba(30, 77, 43, 0.18);
        border-color: var(--primary);
        outline: none;
    }
    .aux-action-card--purple:hover,
    .aux-action-card--purple:focus-visible {
        border-color: var(--accent);
        box-shadow: 0 10px 22px -6px rgba(74, 35, 90, 0.22);
    }
    .aux-action-top {
        display: flex;
        align-items: center;
        gap: 0.85rem;
    }
    .aux-action-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
    .aux-action-icon--green { background: #DCFCE7; color: #166534; }
    .aux-action-icon--teal { background: #CCFBF1; color: #0F766E; }
    .aux-action-icon--purple { background: #F3E8FF; color: #6B21A8; }
    .aux-action-icon--amber { background: #FEF3C7; color: #B45309; }
    .aux-action-title {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--text);
    }
    .aux-action-desc {
        margin: 0;
        font-size: 0.86rem;
        line-height: 1.48;
        color: var(--text-muted);
    }
    .aux-action-cta {
        font-size: 0.84rem;
        font-weight: 700;
        color: var(--primary);
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }
    .aux-action-card--purple .aux-action-cta {
        color: var(--accent);
    }
    html.dark .aux-custody-card,
    body.dark .aux-custody-card {
        border-top-color: #34D399;
    }
    html.dark .aux-empty-icon,
    body.dark .aux-empty-icon {
        background: rgba(168, 85, 247, 0.2);
        color: #E9D5FF;
    }
    html.dark .aux-action-icon--green, body.dark .aux-action-icon--green { background: rgba(22, 101, 52, 0.45); color: #86EFAC; }
    html.dark .aux-action-icon--teal, body.dark .aux-action-icon--teal { background: rgba(15, 118, 110, 0.45); color: #5EEAD4; }
    html.dark .aux-action-icon--purple, body.dark .aux-action-icon--purple { background: rgba(107, 33, 168, 0.45); color: #E9D5FF; }
    html.dark .aux-action-icon--amber, body.dark .aux-action-icon--amber { background: rgba(180, 83, 9, 0.45); color: #FCD34D; }
    html.dark .aux-action-cta, body.dark .aux-action-cta { color: #6EE7B7; }
    html.dark .aux-action-card--purple .aux-action-cta, body.dark .aux-action-card--purple .aux-action-cta { color: #D8B4FE; }
</style>

<div class="aux-dashboard">
    <!-- 1. Tarjeta Principal — Mi Custodia y Sala Asignada Hoy -->
    <section aria-labelledby="aux-custody-heading" class="aux-custody-card">
        <div class="aux-custody-header">
            <div>
                <h2 id="aux-custody-heading" class="aux-custody-title">
                    <i class="fa-solid fa-chalkboard-user"></i> Mi Custodia y Sala Asignada Hoy
                    <span class="sgiel-tooltip-wrapper">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre custodia asignada"></i>
                        <span class="sgiel-tooltip-content">Muestra las salas y turnos asignados por Dirección para hoy. Necesitás custodia activa para tomar asistencia y registrar retiros.</span>
                    </span>
                </h2>
                <p class="aux-custody-sub">
                    Fecha operativa: <strong><?= escape(date('d/m/Y')) ?></strong> &bull; Cobertura validada ex-ante por Dirección (RN-02).
                </p>
            </div>
            <?php if (!empty($custodiasHoy)): ?>
                <span class="badge badge-success" style="font-size: 0.78rem; padding: 0.3rem 0.75rem; border-radius: 999px;">
                    <i class="fa-solid fa-circle-check mr-1"></i> Custodia Activa
                </span>
            <?php else: ?>
                <span class="badge" style="background: var(--surface-alt); border: 1px solid var(--border); color: var(--text-muted); font-size: 0.78rem; padding: 0.3rem 0.75rem; border-radius: 999px;">
                    <i class="fa-regular fa-clock mr-1"></i> Sin asignación activa hoy
                </span>
            <?php endif; ?>
        </div>

        <?php if (!empty($custodiasHoy)): ?>
            <div class="aux-custody-list">
                <?php foreach ($custodiasHoy as $c):
                    $turno = (string)($c['turno'] ?? 'Manana');
                    $turnoLabel = $turno === 'Manana' ? 'Turno Mañana' : 'Turno Tarde';
                    $horario = $horariosTurno[$turno] ?? 'Horario institucional';
                    $attUrl = BASE_PATH . '/asistencia?id_espacio=' . (int)$c['id_espacio'] . '&turno=' . urlencode($turno);
                ?>
                    <article class="aux-custody-slot">
                        <div>
                            <div class="aux-slot-badges">
                                <span class="badge" style="background: <?= $turno === 'Manana' ? '#FEF3C7' : '#E0E7FF' ?>; color: <?= $turno === 'Manana' ? '#92400E' : '#3730A3' ?>; font-weight: 800; font-size: 0.74rem; padding: 0.2rem 0.55rem; border-radius: 6px;">
                                    <?= escape($turnoLabel) ?>
                                </span>
                                <span class="badge badge-success" style="font-size: 0.72rem;"><?= escape((string)($c['estado_cobertura'] ?? 'Activa')) ?></span>
                            </div>
                            <h3 class="aux-slot-room" style="margin-top: 0.65rem;"><?= escape((string)$c['nombre_espacio']) ?></h3>
                            <p class="aux-slot-time" style="margin-top: 0.3rem;">
                                <i class="fa-regular fa-clock"></i> Horario del turno: <?= escape($horario) ?>
                            </p>
                        </div>
                        <a href="<?= escape($attUrl) ?>" class="btn btn-primary" style="margin: 0; justify-content: center; background-color: #1E4D2B; color: #ffffff; text-decoration: none; font-weight: 800;">
                            <i class="fa-solid fa-clipboard-check mr-1"></i> Tomar Asistencia Diaria
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="aux-empty-custody" role="status">
                <span class="aux-empty-icon" aria-hidden="true">
                    <i class="fa-solid fa-user-clock"></i>
                </span>
                <div>
                    <p style="margin: 0 0 0.35rem; font-weight: 800; font-size: 0.96rem;">
                        <?= $isPreview ? 'Previsualización activa del rol Auxiliar de Sala' : 'Aguardando asignación de Dirección para la jornada de hoy' ?>
                    </p>
                    <p style="margin: 0; font-size: 0.86rem; color: var(--text-muted); line-height: 1.5;">
                        <?= $isPreview
                            ? 'En la sesión real de una Auxiliar de Sala, aquí se muestran sus salitas asignadas para el día con acceso directo a la toma de asistencia.'
                            : 'Actualmente no registrás una salita con custodia activa asignada para hoy. Ante una necesidad operativa, aguardá confirmación de Dirección o consultá tu disponibilidad y avisos abajo.' ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <!-- 2. Grilla de 4 Tarjetas de Acceso Operativo (2x2 en escritorio) -->
    <section aria-labelledby="aux-modules-heading">
        <h2 id="aux-modules-heading" style="margin: 0 0 0.85rem; font-size: 1.08rem; font-weight: 800; color: var(--primary); display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-grid-2"></i> Accesos Operativos de Sala
        </h2>
        <div class="aux-actions-grid">
            <a href="<?= escape(BASE_PATH) ?>/asistencia" class="aux-action-card">
                <div>
                    <div class="aux-action-top">
                        <span class="aux-action-icon aux-action-icon--green" aria-hidden="true"><i class="fa-solid fa-clipboard-user"></i></span>
                        <h3 class="aux-action-title">Asistencia Diaria</h3>
                    </div>
                    <p class="aux-action-desc" style="margin-top: 0.65rem;">Registro de presentismo infantil de la sala asignada y actualización automática de raciones para comedor.</p>
                </div>
                <span class="aux-action-cta">Abrir asistencia de sala <i class="fa-solid fa-arrow-right"></i></span>
            </a>

            <a href="<?= escape(BASE_PATH) ?>/salud-preventiva" class="aux-action-card">
                <div>
                    <div class="aux-action-top">
                        <span class="aux-action-icon aux-action-icon--teal" aria-hidden="true"><i class="fa-solid fa-heart-pulse"></i></span>
                        <h3 class="aux-action-title">Salud Preventiva</h3>
                    </div>
                    <p class="aux-action-desc" style="margin-top: 0.65rem;">Consulta en solo lectura de alergias alimentarias y cuidados áulicos vigentes (Ley N° 25.326).</p>
                </div>
                <span class="aux-action-cta">Consultar salud preventiva <i class="fa-solid fa-arrow-right"></i></span>
            </a>

            <a href="<?= escape(BASE_PATH) ?>/disponibilidad" class="aux-action-card aux-action-card--purple">
                <div>
                    <div class="aux-action-top">
                        <span class="aux-action-icon aux-action-icon--purple" aria-hidden="true"><i class="fa-solid fa-calendar-check"></i></span>
                        <h3 class="aux-action-title">Mi Disponibilidad Semanal</h3>
                    </div>
                    <p class="aux-action-desc" style="margin-top: 0.65rem;">Declaración y actualización de franjas horarias disponibles (con regla de 12 hs de antelación).</p>
                </div>
                <span class="aux-action-cta">Gestionar disponibilidad <i class="fa-solid fa-arrow-right"></i></span>
            </a>

            <a href="<?= escape(BASE_PATH) ?>/ausencias" class="aux-action-card aux-action-card--purple">
                <div>
                    <div class="aux-action-top">
                        <span class="aux-action-icon aux-action-icon--amber" aria-hidden="true"><i class="fa-solid fa-bell"></i></span>
                        <h3 class="aux-action-title">Avisos de Inasistencia</h3>
                    </div>
                    <p class="aux-action-desc" style="margin-top: 0.65rem;">Notificación preventiva de ausencia o solicitud de cancelación a Dirección.</p>
                </div>
                <span class="aux-action-cta">Informar o revisar avisos <i class="fa-solid fa-arrow-right"></i></span>
            </a>

            <a href="<?= escape(BASE_PATH) ?>/infantes" class="aux-action-card">
                <div>
                    <div class="aux-action-top">
                        <span class="aux-action-icon aux-action-icon--green" aria-hidden="true"><i class="fa-solid fa-children"></i></span>
                        <h3 class="aux-action-title">Legajos de Infantes</h3>
                    </div>
                    <p class="aux-action-desc" style="margin-top: 0.65rem;">Consulta de legajos, tutores de contacto y observaciones pedagógicas de la salita.</p>
                </div>
                <span class="aux-action-cta">Ver legajos de infantes <i class="fa-solid fa-arrow-right"></i></span>
            </a>

            <a href="<?= escape(BASE_PATH) ?>/cambiar-contrasena" class="aux-action-card aux-action-card--purple">
                <div>
                    <div class="aux-action-top">
                        <span class="aux-action-icon aux-action-icon--purple" aria-hidden="true"><i class="fa-solid fa-key"></i></span>
                        <h3 class="aux-action-title">Seguridad de mi Cuenta</h3>
                    </div>
                    <p class="aux-action-desc" style="margin-top: 0.65rem;">Actualizá tu contraseña de acceso web personal cuando lo necesites.</p>
                </div>
                <span class="aux-action-cta">Cambiar contraseña <i class="fa-solid fa-arrow-right"></i></span>
            </a>
        </div>
    </section>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
