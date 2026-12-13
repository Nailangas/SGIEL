<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Tablero de Asignación de Salas y Custodia';
    $extraStylesheet = '/public/assignments-ui.css';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tablero de asignaciones — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assignments-ui.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script>
</head>
<body>
<main>
    <h1>Tablero de asignación de salas y turnos</h1>
    <nav>
        <a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/personal">Personal</a>
    </nav>
<?php }
$turnoLabel = $turno === 'Manana' ? 'Mañana' : 'Tarde';
$sinCobertura = count(array_filter($salitas, static fn($sala) => (!$sala['asignacion'] || $sala['asignacion']['estado_cobertura'] !== 'Activa') && (($sala['estado_tablero'] ?? 'uncovered') === 'uncovered')));
$temporalesHoy = count(array_filter($salitas, static fn($sala) => ($sala['estado_tablero'] ?? '') === 'temporal'));
?>
<section class="assignments-ui" aria-label="Organización de salas y custodia">
    <?php if ($error !== ''): ?>
        <p class="alert alert-danger" role="alert"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success" role="status"><?= escape($success) ?></p>
    <?php endif; ?>

    <div class="assignment-context">
        <div>
            <h2>Organización de salas · Turno <?= escape($turnoLabel) ?> <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre asignación de custodia"></i><span class="sgiel-tooltip-content">Cada sala conserva su asignación habitual. Si falta alguien o necesitás reubicar, usá "Solo por hoy" sin modificar el esquema base.</span></span></h2>
            <p><strong><time datetime="<?= escape($fecha) ?>" data-iso="<?= escape($fecha) ?>" title="<?= escape($fecha) ?>"><?= escape(format_date_ar($fecha)) ?></time></strong> · <?= escape($dia_semana ?? 'Fin de semana') ?></p>
        </div>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
            <?php if (($u['role'] ?? '') === 'SuperAdmin'): ?>
                <a href="<?= escape(BASE_PATH) ?>/salas" class="btn btn-secondary">Gestionar salas y cupos</a>
            <?php endif; ?>
            <form method="get" action="<?= escape(BASE_PATH) ?>/asignaciones" style="margin: 0;">
                <input type="hidden" name="fecha" value="<?= escape($fecha) ?>">
                <input type="hidden" name="turno" value="<?= escape($turno) ?>">
                <button type="submit" class="btn btn-secondary" style="margin: 0;">Actualizar</button>
            </form>
            <?php
            $pendCount = 0;
            if (class_exists('Database')) {
                try {
                    $pendCount = (int)Database::getConexion()->query("SELECT COUNT(*) FROM aviso_inasistencia WHERE estado = 'Cancelación Pendiente de Revisión'")->fetchColumn();
                } catch (Throwable) {}
            }
            ?>
            <a href="<?= escape(BASE_PATH) ?>/ausencias/revision" class="btn btn-secondary" style="margin: 0; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem;">
                <i class="fa-solid fa-user-clock" aria-hidden="true"></i> Inasistencias
                <?php if ($pendCount > 0): ?>
                    <span class="badge" style="background: #e11d48; color: #fff; font-size: 0.72rem; padding: 0.12rem 0.48rem; border-radius: 999px; font-weight: 800;"><?= $pendCount ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <?php if ($sinCobertura > 0): ?>
        <p class="assignment-alert" role="alert"><strong><?= $sinCobertura ?> sala(s) descubierta(s) (Requiere Suplente)</strong> para este turno. Podés cubrirlas <strong>solo por hoy</strong> o fijar una asignación habitual.</p>
    <?php else: ?>
        <p class="assignment-summary">
            <?= count($salitas) ?> sala(s) cubiertas<?= $temporalesHoy > 0 ? " ({$temporalesHoy} con cobertura temporal por hoy)" : ' según esquema habitual' ?>.
        </p>
    <?php endif; ?>

    <form class="assignment-filter" method="get" action="<?= escape(BASE_PATH) ?>/asignaciones">
        <label>Fecha
            <input type="date" name="fecha" value="<?= escape($fecha) ?>" required>
        </label>
        <label>Turno
            <select name="turno">
                <option value="Manana" <?= $turno === 'Manana' ? 'selected' : '' ?>>Mañana</option>
                <option value="Tarde" <?= $turno === 'Tarde' ? 'selected' : '' ?>>Tarde</option>
            </select>
        </label>
        <button type="submit" class="btn btn-secondary">Ver fecha</button>
    </form>

    <div class="assignment-board-header">
        <h2 id="assignmentRooms">Salitas y talleres</h2>
        <p id="assignmentAvailability" class="assignment-board-note">Hereda la asignación habitual del turno y cruza disponibilidad y avisos de ausencia del día.</p>
    </div>

    <?php
    $totalSalitas = count($salitas);
    $cubiertasCount = max(0, $totalSalitas - $sinCobertura);
    ?>
    <?php if ($totalSalitas > 0): ?>
    <div class="assignment-quick-filters" role="group" aria-label="Filtro rápido de cobertura">
        <div class="assignment-quick-pills">
            <button type="button" class="assignment-filter-pill is-active" data-coverage-filter="all">Todas (<?= $totalSalitas ?>)</button>
            <button type="button" class="assignment-filter-pill is-alert" data-coverage-filter="uncovered">Solo descubiertas (<?= $sinCobertura ?>)</button>
            <button type="button" class="assignment-filter-pill" data-coverage-filter="covered">Cubiertas (<?= $cubiertasCount ?>)</button>
        </div>
        <span id="assignment-filter-counter" class="assignment-filter-counter">Mostrando <?= $totalSalitas ?> de <?= $totalSalitas ?> salas</span>
    </div>
    <?php endif; ?>

    <?php if (!$auxiliares): ?><p>No hay auxiliares para seleccionar en esta consulta.</p><?php endif; ?>
    <?php if (!$salitas): ?><p>No hay salas para mostrar en esta consulta.</p><?php endif; ?>

    <div class="assignment-board" aria-labelledby="assignmentRooms">
        <?php foreach ($salitas as $sala):
            $statusKind = (string)($sala['estado_tablero'] ?? (($sala['asignacion'] && $sala['asignacion']['estado_cobertura'] === 'Activa') ? 'habitual' : 'uncovered'));
            $effective = $sala['cobertura_efectiva'] ?? $sala['asignacion'] ?? null;
            $habitual = $sala['habitual'] ?? null;
            $motivoDesc = (string)($sala['motivo_descubierta'] ?? '');
            $roomClass = $statusKind === 'temporal' ? 'assignment-room--temporal' : ($statusKind === 'habitual' ? 'assignment-room--habitual' : 'assignment-room--uncovered');
            $stateClass = $statusKind === 'temporal' ? 'assignment-temporal' : ($statusKind === 'habitual' ? 'assignment-covered' : 'assignment-uncovered');
            $stateLabel = $statusKind === 'temporal' ? 'Solo por hoy (Suplente)' : ($statusKind === 'habitual' ? 'Habitual activa' : 'Descubierta');
            $aid = (int)($sala['asignacion']['id_asignacion'] ?? 0);
            $roomVersions = ($aid > 0 && isset($historyByAssignment[$aid])) ? $historyByAssignment[$aid] : [];
            $coverageFilterVal = $statusKind === 'uncovered' ? 'uncovered' : 'covered';
        ?>
            <article class="assignment-room <?= $roomClass ?>" data-coverage-status="<?= $coverageFilterVal ?>" aria-labelledby="room-<?= (int)$sala['id_espacio'] ?>">
                <div>
                    <div class="assignment-room-heading">
                        <h3 id="room-<?= (int)$sala['id_espacio'] ?>"><?= escape($sala['nombre_espacio']) ?></h3>
                        <span class="assignment-cupo-badge">Cupo: <?= (int)$sala['cupo_maximo'] ?></span>
                    </div>
                    <?php
                    $diasSala = trim((string)($sala['dias_semana'] ?? ''));
                    $iniSala = !empty($sala['horario_inicio']) ? substr((string)$sala['horario_inicio'], 0, 5) : '';
                    $finSala = !empty($sala['horario_fin']) ? substr((string)$sala['horario_fin'], 0, 5) : '';
                    $durSala = isset($sala['duracion_horas']) && $sala['duracion_horas'] !== null ? rtrim(rtrim(number_format((float)$sala['duracion_horas'], 2, '.', ''), '0'), '.') : '';
                    ?>
                    <?php if ($diasSala !== '' || ($iniSala !== '' && $finSala !== '')): ?>
                        <p class="assignment-subnote" style="margin-top: 0.15rem;"><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= escape($diasSala) ?><?= ($iniSala !== '' && $finSala !== '') ? ' · ' . escape($iniSala . '–' . $finSala . ' hs') : '' ?><?= $durSala !== '' ? ' (' . escape($durSala) . ' hs)' : '' ?></p>
                    <?php endif; ?>

                    <p class="assignment-state <?= $stateClass ?>">
                        <span class="status-dot <?= $statusKind === 'uncovered' ? 'alert' : 'online' ?>"></span>
                        <span><?= escape($stateLabel) ?></span>
                    </p>

                    <p class="assignment-person">
                        <?php if ($effective && $statusKind !== 'uncovered'): ?>
                            A cargo hoy: <strong><?= escape($effective['apellido'] . ', ' . $effective['nombre']) ?></strong>
                        <?php else: ?>
                            A cargo hoy: <strong>Sin cobertura</strong>
                        <?php endif; ?>
                    </p>

                    <?php if ($statusKind === 'temporal' && $habitual): ?>
                        <p class="assignment-subnote">Habitual: <?= escape($habitual['apellido'] . ', ' . $habitual['nombre']) ?> (conservada para otros días)</p>
                    <?php elseif ($statusKind === 'uncovered' && $motivoDesc !== ''): ?>
                        <p class="assignment-subnote"><?= escape($motivoDesc) ?></p>
                    <?php endif; ?>

                    <div class="assignment-links">
                        <a href="<?= escape(BASE_PATH . '/asistencia?id_espacio=' . (int)$sala['id_espacio'] . '&turno=' . urlencode((string)$turno)) ?>" class="btn btn-secondary">
                            <i class="fa-solid fa-clipboard-user" aria-hidden="true"></i> Asistencia
                        </a>
                        <?php if ($aid > 0):
                            $auxNamesMap = [];
                            $userNamesMap = [];
                            if (class_exists('Database')) {
                                try {
                                    $pdoHist = Database::getConexion();
                                    foreach ($pdoHist->query('SELECT id_voluntario, apellido, nombre FROM personal_voluntario')->fetchAll(PDO::FETCH_ASSOC) as $pvRow) {
                                        $auxNamesMap[(int)$pvRow['id_voluntario']] = trim((string)$pvRow['apellido'] . ', ' . (string)$pvRow['nombre']);
                                    }
                                    foreach ($pdoHist->query('SELECT id_usuario, username FROM usuario')->fetchAll(PDO::FETCH_ASSOC) as $uRow) {
                                        $userNamesMap[(int)$uRow['id_usuario']] = (string)$uRow['username'];
                                    }
                                } catch (Throwable) {}
                            }
                            $histPayload = escape(json_encode([
                                'room' => (string)$sala['nombre_espacio'],
                                'id_asignacion' => $aid,
                                'fecha' => function_exists('format_date_ar') ? format_date_ar((string)$fecha) : (string)$fecha,
                                'turno' => (string)$turno,
                                'versions' => array_map(static function (array $v) use ($auxNamesMap, $userNamesMap): array {
                                    $ant = $v['anterior'] ? json_decode((string)$v['anterior'], true) : null;
                                    $post = $v['posterior'] ? json_decode((string)$v['posterior'], true) : null;
                                    if (is_array($ant) && !empty($ant['id_auxiliar'])) {
                                        $ant['auxiliar_nombre'] = $auxNamesMap[(int)$ant['id_auxiliar']] ?? ('Auxiliar #' . (int)$ant['id_auxiliar']);
                                    }
                                    if (is_array($post) && !empty($post['id_auxiliar'])) {
                                        $post['auxiliar_nombre'] = $auxNamesMap[(int)$post['id_auxiliar']] ?? ('Auxiliar #' . (int)$post['id_auxiliar']);
                                    }
                                    $uid = (int)($v['id_usuario'] ?? 0);
                                    $cap = (string)($v['capturado_en'] ?? '');
                                    return [
                                        'version' => (int)($v['version'] ?? 0),
                                        'capturado_en' => function_exists('format_datetime_ar') ? format_datetime_ar($cap) : $cap,
                                        'usuario' => $userNamesMap[$uid] ?? ($uid > 0 ? ('Usuario #' . $uid) : 'Sistema'),
                                        'origen' => (string)($v['origen_anterior'] ?? ''),
                                        'anterior' => $ant,
                                        'posterior' => $post,
                                    ];
                                }, $roomVersions),
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                        ?>
                            <button type="button" class="btn btn-secondary btn-assignment-history" data-assign-history="<?= $histPayload ?>" title="Ver historial de cambios de custodia de esta sala">
                                <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Historial (<?= count($roomVersions) ?>)
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <form class="assignment-form" method="post" action="<?= escape(BASE_PATH) ?>/asignaciones/asignar" aria-describedby="assignmentAvailability">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="id_espacio" value="<?= (int)$sala['id_espacio'] ?>">
                    <input type="hidden" name="fecha" value="<?= escape($fecha) ?>">
                    <input type="hidden" name="turno" value="<?= escape($turno) ?>">
                    <label>Elegir auxiliar
                        <select name="id_auxiliar" required>
                            <option value="">Seleccionar auxiliar...</option>
                            <?php foreach ($auxiliares as $aux):
                                $tag = !empty($aux['aviso_ausencia'])
                                    ? ' (Con aviso de ausencia)'
                                    : ($aux['disponible'] === 1 ? ' (Disponible)' : ' (Sin disponibilidad)');
                                $selected = ($effective && (int)($effective['id_auxiliar'] ?? 0) === (int)$aux['id_auxiliar']) ? ' selected' : '';
                            ?>
                                <option value="<?= (int)$aux['id_auxiliar'] ?>"<?= $selected ?>>
                                    <?= escape($aux['apellido'] . ', ' . $aux['nombre'] . $tag) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="assignment-force">
                        <input type="checkbox" name="forzar" value="1"> Confirmar aunque figure sin disponibilidad habitual
                    </label>
                    <div class="assignment-btn-row">
                        <button type="submit" class="assignment-btn-primary">
                            <i class="fa-solid fa-calendar-day" aria-hidden="true"></i> Cubrir solo por hoy
                        </button>
                        <button type="submit" formaction="<?= escape(BASE_PATH) ?>/asignaciones/habitual" class="assignment-btn-habitual">
                            <i class="fa-solid fa-bookmark" aria-hidden="true"></i> Fijar habitual
                        </button>
                    </div>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
    <p id="assignment-filter-empty" style="display: none; text-align: center; padding: 1.25rem; color: var(--text-muted); background: var(--surface); border: 1px dashed var(--border); border-radius: var(--radius); margin-top: 0.75rem;">
        No hay salas en esta categoría de cobertura.
    </p>
</section>
<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main>
</body>
</html>
<?php endif; ?>
