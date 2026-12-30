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
                    Fecha operativa: <strong><?= escape(date('d/m/Y')) ?></strong> &bull; Cobertura validada por Dirección.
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
            <i class="fa-solid fa-table-cells-large"></i> Accesos Operativos de Sala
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
