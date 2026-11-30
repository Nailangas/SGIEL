<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Tablero de Asignación de Salas y Custodia (CU-12)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tablero de asignaciones — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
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
$sinCobertura = count(array_filter($salitas, static fn($sala) => !$sala['asignacion'] || $sala['asignacion']['estado_cobertura'] !== 'Activa'));
?>
<link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assignments-ui.css">
<section class="assignments-ui" aria-label="Organización de salas y custodia">
    <?php if ($error !== ''): ?>
        <p class="alert alert-danger" role="alert"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success" role="status"><?= escape($success) ?></p>
    <?php endif; ?>

    <div class="assignment-context">
        <div>
            <h2>Organización de salas · Turno <?= escape($turnoLabel) ?></h2>
            <p><strong>Fecha: <time datetime="<?= escape($fecha) ?>" data-iso="<?= escape($fecha) ?>" title="<?= escape($fecha) ?>"><?= escape(format_date_ar($fecha)) ?></time></strong> · <?= escape($dia_semana ?? 'Fin de semana') ?></p>
            <p>Consulta del contexto seleccionado. Actualización manual, sin seguimiento automático.</p>
        </div>
        <div style="display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
            <form method="get" action="<?= escape(BASE_PATH) ?>/asignaciones" style="margin: 0;">
                <input type="hidden" name="fecha" value="<?= escape($fecha) ?>">
                <input type="hidden" name="turno" value="<?= escape($turno) ?>">
                <button type="submit" class="btn-secondary">Actualizar tablero</button>
            </form>
            <?php
            $pendCount = 0;
            if (class_exists('Database')) {
                try {
                    $pendCount = (int)Database::getConexion()->query("SELECT COUNT(*) FROM aviso_inasistencia WHERE estado = 'Cancelación Pendiente de Revisión'")->fetchColumn();
                } catch (Throwable) {}
            }
            ?>
            <a href="<?= escape(BASE_PATH) ?>/ausencias/revision" class="btn btn-secondary" style="margin: 0; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.5rem 0.95rem; font-size: 0.85rem; font-weight: 700; border-radius: var(--radius); background: var(--surface); border: 1.5px solid var(--border);">
                <i class="fa-solid fa-user-clock text-amber-500"></i> Revisar Solicitudes de Inasistencia
                <?php if ($pendCount > 0): ?>
                    <span class="badge" style="background: #e11d48; color: #fff; font-size: 0.72rem; padding: 0.15rem 0.5rem; border-radius: 999px; font-weight: 800;"><?= $pendCount ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>
    <?php if ($sinCobertura > 0): ?>
        <p class="assignment-alert" role="alert"><strong>Requiere Suplente</strong> · <?= $sinCobertura ?> sala(s) sin cobertura activa para esta fecha y turno. Revisá las asignaciones antes de continuar.</p>
    <?php else: ?>
        <p class="assignment-summary"><?= count($salitas) ?> sala(s) sin pendientes de cobertura en esta consulta.</p>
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
        <button type="submit" class="btn-secondary">Ver tablero</button>
    </form>

    <h2 id="assignmentRooms">Salitas y talleres</h2>
    <p id="assignmentAvailability">La disponibilidad corresponde a la fecha y turno consultados. Las opciones no disponibles se conservan para la asignación forzada explícita.</p>
    <?php if (!$auxiliares): ?><p>No hay auxiliares para seleccionar en esta consulta.</p><?php endif; ?>
    <?php if (!$salitas): ?><p>No hay salas para mostrar en esta consulta.</p><?php endif; ?>
    <div class="assignment-board" aria-labelledby="assignmentRooms">
        <?php foreach ($salitas as $sala): ?>
            <?php $isCovered = $sala['asignacion'] && $sala['asignacion']['estado_cobertura'] === 'Activa'; ?>
            <article class="assignment-room" aria-labelledby="room-<?= (int)$sala['id_espacio'] ?>" style="background: var(--surface); border: 1.5px solid var(--border); border-top: 5px solid <?= $isCovered ? '#1E4D2B' : '#dc2626' ?>; border-radius: 14px; padding: 1.25rem; box-shadow: var(--shadow-sm); display: flex; flex-direction: column; justify-content: space-between; height: 100%;">
                <div>
                    <div class="assignment-room-heading" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                        <h3 id="room-<?= (int)$sala['id_espacio'] ?>" style="margin: 0; color: #1E4D2B; font-weight: 800; font-size: 1.15rem;"><?= escape($sala['nombre_espacio']) ?></h3>
                        <span class="badge" style="background: var(--primary-light); color: var(--primary); font-weight: 700;">Cupo: <?= (int)$sala['cupo_maximo'] ?></span>
                    </div>
                    <p class="assignment-state <?= $isCovered ? 'assignment-covered' : 'assignment-uncovered' ?>" style="margin: 0.75rem 0; padding: 0.4rem 0.65rem; border-radius: 6px; font-weight: 700; font-size: 0.85rem; display: flex; align-items: center; <?= $isCovered ? 'background: #dcfce7; color: #15803d; border-left: 4px solid #16a34a;' : 'background: #fee2e2; color: #b91c1c; border-left: 4px solid #dc2626;' ?>">
                        <span class="status-dot <?= $isCovered ? 'online' : 'alert' ?>" style="margin-right: 0.45rem;"></span>
                        <strong><?= $sala['asignacion'] ? escape($sala['asignacion']['estado_cobertura']) : 'Descubierta · Requiere Suplente' ?></strong>
                    </p>
                    <p style="font-size: 0.88rem; color: var(--text-muted); margin: 0.5rem 0 0.75rem;">Responsable asignado:<br><strong style="font-size: 0.95rem; color: var(--text);"><?= $sala['asignacion'] ? escape($sala['asignacion']['apellido'] . ', ' . $sala['asignacion']['nombre']) : 'Sin asignar' ?></strong></p>
                    <?php
                    $aid = (int)($sala['asignacion']['id_asignacion'] ?? 0);
                    $roomVersions = ($aid > 0 && isset($historyByAssignment[$aid])) ? $historyByAssignment[$aid] : [];
                    ?>
                    <div style="display: flex; gap: 0.4rem; flex-wrap: wrap; margin-bottom: 0.85rem;">
                        <a href="<?= escape(BASE_PATH . '/asistencia?id_espacio=' . (int)$sala['id_espacio'] . '&turno=' . urlencode((string)$turno)) ?>" class="btn btn-secondary" style="margin: 0; padding: 0.28rem 0.65rem; font-size: 0.76rem; font-weight: 700; text-decoration: none;">
                            <i class="fa-solid fa-clipboard-user"></i> Asistencia
                        </a>
                        <?php if ($aid > 0):
                            $histPayload = escape(json_encode([
                                'room' => (string)$sala['nombre_espacio'],
                                'id_asignacion' => $aid,
                                'fecha' => (string)$fecha,
                                'turno' => (string)$turno,
                                'versions' => array_map(static function (array $v): array {
                                    return [
                                        'version' => (int)($v['version'] ?? 0),
                                        'capturado_en' => (string)($v['capturado_en'] ?? ''),
                                        'id_usuario' => (int)($v['id_usuario'] ?? 0),
                                        'origen' => (string)($v['origen_anterior'] ?? ''),
                                        'anterior' => $v['anterior'] ? json_decode((string)$v['anterior'], true) : null,
                                        'posterior' => $v['posterior'] ? json_decode((string)$v['posterior'], true) : null,
                                    ];
                                }, $roomVersions),
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                        ?>
                            <button type="button" class="btn btn-secondary btn-assignment-history" data-assign-history="<?= $histPayload ?>" style="margin: 0; padding: 0.28rem 0.65rem; font-size: 0.76rem; font-weight: 700;" title="Ver historial inmutable de cambios de custodia de esta sala">
                                <i class="fa-solid fa-clock-rotate-left"></i> Historial (<?= count($roomVersions) ?>)
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <form method="post" action="<?= escape(BASE_PATH) ?>/asignaciones/asignar" aria-describedby="assignmentAvailability">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="id_espacio" value="<?= (int)$sala['id_espacio'] ?>">
                    <input type="hidden" name="fecha" value="<?= escape($fecha) ?>">
                    <input type="hidden" name="turno" value="<?= escape($turno) ?>">
                    <label style="font-size: 0.85rem; font-weight: 600; color: var(--text); margin-bottom: 0.35rem;">Asignar / Reubicar auxiliar
                        <select name="id_auxiliar" required style="width: 100%; padding: 0.55rem; border: 1.5px solid var(--border); border-radius: 6px; font-size: 0.88rem; background: var(--surface); color: var(--text); margin-top: 0.25rem;">
                            <option value="">Seleccionar auxiliar...</option>
                            <?php foreach ($auxiliares as $aux): ?>
                                <option value="<?= (int)$aux['id_auxiliar'] ?>">
                                    <?= escape($aux['apellido'] . ', ' . $aux['nombre']) ?>
                                    <?= $aux['disponible'] === 1 ? ' (Disponible)' : ' (No disponible)' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="assignment-force" style="font-size: 0.82rem; color: var(--text-muted); margin: 0.4rem 0 0.75rem;"><input type="checkbox" name="forzar" value="1"> Forzar si no está disponible</label>
                    <button type="submit" style="background-color: #4A235A; color: #ffffff; padding: 0.65rem 1rem; font-weight: 700; font-size: 0.9rem; border: none; border-radius: 8px; cursor: pointer; width: 100%;"><i class="fa-solid fa-user-check mr-1 text-amber-300"></i> Asignar</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<script>
document.addEventListener('DOMContentLoaded', function() {
    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    document.querySelectorAll('.btn-assignment-history').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var d;
            try { d = JSON.parse(btn.getAttribute('data-assign-history') || '{}'); } catch (e) { return; }
            var versions = Array.isArray(d.versions) ? d.versions : [];
            var html = versions.length
                ? versions.map(function(v) {
                    var before = v.anterior ? ('Auxiliar #' + esc(v.anterior.id_auxiliar || '-') + ' · ' + esc(v.anterior.estado_cobertura || '-')) : 'Sin asignación previa';
                    var after = v.posterior ? ('Auxiliar #' + esc(v.posterior.id_auxiliar || '-') + ' · ' + esc(v.posterior.estado_cobertura || '-')) : '-';
                    return '<section style="border:1px solid var(--border);background:var(--surface-alt);border-radius:10px;padding:0.75rem;margin-bottom:0.7rem;">' +
                        '<div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.4rem;margin-bottom:0.4rem;">' +
                            '<strong>Versión ' + esc(v.version) + '</strong>' +
                            '<span style="font-size:0.78rem;color:var(--text-muted);">' + esc(v.capturado_en) + ' · Actor #' + esc(v.id_usuario) + ' (' + esc(v.origen) + ')</span>' +
                        '</div>' +
                        '<div style="font-size:0.84rem;"><strong>Antes:</strong> ' + before + '<br><strong>Después:</strong> ' + after + '</div>' +
                    '</section>';
                }).join('')
                : '<p style="margin:0;color:var(--text-muted);">No hay cambios versionados registrados para esta asignación todavía.</p>';
            window.SGIELModal.open({
                title: 'Historial de Custodia — ' + esc(d.room || 'Sala'),
                subtitle: 'Asignación #' + esc(d.id_asignacion) + ' · ' + esc(d.fecha) + ' · Turno ' + esc(d.turno === 'Manana' ? 'Mañana' : d.turno),
                badge: versions.length + ' versión(es)',
                bodyHtml: html,
                footerHtml: '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
            });
        });
    });
});
</script>
<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main>
</body>
</html>
<?php endif; ?>
