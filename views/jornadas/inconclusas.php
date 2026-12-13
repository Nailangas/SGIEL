<?php
$pageHeading = 'Regularización de Jornadas Inconclusas';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
$returnTo = $returnTo ?? '';
$returnVolunteerId = (int)($returnVolunteerId ?? 0);
$returnDesde = (string)($returnDesde ?? '');
$returnHasta = (string)($returnHasta ?? '');
$backToLiqUrl = '';
if ($returnTo === 'liquidacion') {
    $liqParams = array_filter([
        'id_voluntario' => $returnVolunteerId > 0 ? $returnVolunteerId : null,
        'desde' => $returnDesde !== '' ? $returnDesde : null,
        'hasta' => $returnHasta !== '' ? $returnHasta : null,
    ], static fn($v) => $v !== null);
    $backToLiqUrl = BASE_PATH . '/liquidacion' . ($liqParams ? '?' . http_build_query($liqParams) : '');
}
?>

    <nav class="sgiel-subnav" aria-label="Navegación de asistencias y jornadas">
        <a href="<?= escape(BASE_PATH) ?>/presencias" class="sgiel-subnav__link"><i class="fa-solid fa-user-check" aria-hidden="true"></i> Asistencias del día</a>
        <a href="<?= escape(BASE_PATH) ?>/jornadas/historial" class="sgiel-subnav__link"><i class="fa-solid fa-business-time" aria-hidden="true"></i> Historial de jornadas</a>
        <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas" class="sgiel-subnav__link is-active" aria-current="page"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Jornadas inconclusas</a>
    </nav>

    <?php if ($returnTo === 'liquidacion'): ?>
        <div style="margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <a href="<?= escape($backToLiqUrl) ?>" class="btn btn-secondary" style="margin: 0; text-decoration: none;">
                <i class="fa-solid fa-arrow-left mr-1"></i> Volver a Liquidación Semanal
            </a>
            <span class="badge badge-purple" style="font-size: 0.8rem;">Retorno automático a Liquidación activo al regularizar</span>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p role="alert" class="alert alert-danger"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success"><?= escape($success) ?></p>
    <?php endif; ?>

    <div style="background: var(--surface-alt); padding: 1rem 1.25rem; border-radius: var(--radius-lg); margin-bottom: 1.5rem; border: 1px solid var(--border); box-shadow: var(--shadow);">
        <p style="margin: 0; color: var(--text-muted); font-size: 0.9rem; font-weight: 500;">
            <i class="fa-solid fa-triangle-exclamation text-amber mr-1"></i>
            Las jornadas sin marca de salida a las 23:59 hs pasan automáticamente a estado <strong>Inconclusa</strong> y bloquean la liquidación semanal del voluntario hasta que sean regularizadas con justificación obligatoria.
        </p>
    </div>

    <div class="card" style="margin-bottom: 1.5rem; background: var(--surface); padding: 1.25rem 1.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
        <form method="get" action="<?= escape(BASE_PATH) ?>/jornadas/inconclusas">
            <?php if ($returnTo === 'liquidacion'): ?>
                <input type="hidden" name="return_to" value="liquidacion">
                <?php if ($returnVolunteerId > 0): ?><input type="hidden" name="voluntario_id" value="<?= $returnVolunteerId ?>"><?php endif; ?>
                <?php if ($returnDesde !== ''): ?><input type="hidden" name="desde" value="<?= escape($returnDesde) ?>"><?php endif; ?>
                <?php if ($returnHasta !== ''): ?><input type="hidden" name="hasta" value="<?= escape($returnHasta) ?>"><?php endif; ?>
            <?php endif; ?>
            <label for="jornada-search" style="font-weight: 700; font-size: 0.9rem; color: var(--text);">Buscar por DNI, nombre o apellido <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre regularización de jornadas"></i><span class="sgiel-tooltip-content">Indicá la hora real de salida para regularizar o anulá la marca si fue un error. Requiere justificación auditada.</span></span></label>
            <div style="display: flex; gap: 0.6rem; flex-wrap: wrap; margin-top: 0.35rem; align-items: center;">
                <input id="jornada-search" type="search" name="q" value="<?= escape($search) ?>" placeholder="Ingresá DNI, nombre o apellido..." style="flex: 1; min-width: 220px; margin: 0; border-radius: 10px;">
                <?php if ($returnTo !== 'liquidacion'): ?>
                    <input type="date" name="desde" value="<?= escape($returnDesde) ?>" aria-label="Desde" title="Fecha desde" style="width: auto; margin: 0; border-radius: 10px;">
                    <input type="date" name="hasta" value="<?= escape($returnHasta) ?>" aria-label="Hasta" title="Fecha hasta" style="width: auto; margin: 0; border-radius: 10px;">
                <?php endif; ?>
                <button type="submit" class="btn btn-primary" style="background-color: var(--primary); border-radius: 12px;"><i class="fa-solid fa-magnifying-glass mr-1"></i> Buscar</button>
                <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas<?= $returnTo === 'liquidacion' ? '?' . escape(http_build_query(array_filter(['return_to' => 'liquidacion', 'voluntario_id' => $returnVolunteerId ?: null, 'desde' => $returnDesde, 'hasta' => $returnHasta], static fn($v) => $v !== null && $v !== ''))) : '' ?>" class="btn btn-secondary" style="border-radius: 12px;">Ver todas</a>
            </div>
            <p style="margin-top: 0.5rem; margin-bottom: 0; font-size: 0.82rem; color: var(--text-muted); font-weight: 500;"><i class="fa-solid fa-circle-info mr-1"></i> Coincidencia literal parcial. Solo se muestran jornadas inconclusas, incluso de colaboradores inactivos.</p>
        </form>
    </div>

    <?php if (empty($inconclusas)): ?>
        <div class="card" style="padding: 2rem; text-align: center; color: var(--text-muted); background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
            <p style="margin: 0;"><em><?= $search !== '' ? 'No hay jornadas inconclusas que coincidan con la búsqueda.' : 'No hay jornadas inconclusas pendientes de resolución.' ?></em></p>
        </div>
    <?php else: ?>
        <div class="card" style="padding: 0; overflow-x: auto; background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow); margin-bottom: 1.5rem;">
            <table style="width: 100%; border-collapse: collapse; margin: 0;">
                <thead>
                    <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">Fecha</th>
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">Colaborador</th>
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">DNI</th>
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">Función</th>
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">Hora Entrada</th>
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">Turno asignado</th>
                        <th style="padding: 0.85rem 0.95rem; text-align: left; font-weight: 700; color: #ffffff;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inconclusas as $j): ?>
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 0.65rem 0.85rem; font-weight: 600; white-space: nowrap;" data-iso="<?= escape($j['fecha']) ?>" title="<?= escape($j['fecha']) ?>"><?= escape(format_date_ar($j['fecha'])) ?></td>
                            <td style="padding: 0.65rem 0.85rem;"><?= escape($j['apellido'] . ', ' . $j['nombre']) ?></td>
                            <td style="padding: 0.65rem 0.85rem; font-family: monospace;"><?= escape($j['dni']) ?></td>
                            <td style="padding: 0.65rem 0.85rem;"><?= escape($j['funcion_operativa']) ?></td>
                            <td style="padding: 0.65rem 0.85rem;"><?= escape(substr($j['hora_entrada'], 0, 5)) ?> hs</td>
                            <td style="padding: 0.65rem 0.85rem;"><?= escape($j['turno_asignado'] ?? 'Desconocido (sin registro histórico vinculado)') ?></td>
                            <td style="padding: 0.65rem 0.85rem;">
                                <?php
                                $resolvePayload = [
                                    'id_jornada' => (int)$j['id_jornada'],
                                    'colaborador' => trim((string)$j['apellido'] . ', ' . (string)$j['nombre']),
                                    'dni' => (string)$j['dni'],
                                    'funcion' => (string)$j['funcion_operativa'],
                                    'fecha_ar' => format_date_ar($j['fecha']),
                                    'hora_entrada' => substr((string)$j['hora_entrada'], 0, 5),
                                    'turno_asignado' => (string)($j['turno_asignado'] ?? 'Desconocido (sin registro histórico vinculado)'),
                                ];
                                ?>
                                <button type="button" class="btn btn-accent btn-resolve-jornada" data-resolve-jornada="<?= escape(json_encode($resolvePayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" style="padding: 0.4rem 0.85rem; font-size: 0.82rem; font-weight: 700; background-color: #4A235A; color: #ffffff; border-radius: 8px; white-space: nowrap;">
                                    <i class="fa-solid fa-gavel mr-1"></i> Resolver jornada
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var csrfToken = <?= json_encode(csrfToken(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    var postUrl = <?= json_encode(BASE_PATH . '/jornadas/regularizar', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    var returnCtx = <?= json_encode([
        'return_to' => $returnTo,
        'voluntario_id' => $returnVolunteerId > 0 ? (string)$returnVolunteerId : '',
        'desde' => $returnDesde,
        'hasta' => $returnHasta,
        'q' => $search,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

    document.querySelectorAll('.btn-resolve-jornada').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var j;
            try { j = JSON.parse(btn.getAttribute('data-resolve-jornada') || '{}'); } catch (e) { return; }
            var esc = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(s) {
                return String(s === null || s === undefined ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            };
            var returnInputs = '';
            if (returnCtx.return_to === 'liquidacion') {
                returnInputs =
                    '<input type="hidden" name="return_to" value="liquidacion">' +
                    (returnCtx.voluntario_id ? '<input type="hidden" name="voluntario_id" value="' + esc(returnCtx.voluntario_id) + '">' : '') +
                    (returnCtx.desde ? '<input type="hidden" name="desde" value="' + esc(returnCtx.desde) + '">' : '') +
                    (returnCtx.hasta ? '<input type="hidden" name="hasta" value="' + esc(returnCtx.hasta) + '">' : '') +
                    (returnCtx.q ? '<input type="hidden" name="q" value="' + esc(returnCtx.q) + '">' : '');
            }
            var bodyHtml = '' +
                '<div class="audit-modal-summary">' +
                    '<div><div class="audit-modal-kv__label">Voluntario</div><div class="audit-modal-kv__value">' + esc(j.colaborador) + ' (' + esc(j.dni) + ')</div></div>' +
                    '<div><div class="audit-modal-kv__label">Fecha</div><div class="audit-modal-kv__value">' + esc(j.fecha_ar) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Entrada Fichada</div><div class="audit-modal-kv__value" style="font-weight: 800; color: #1E4D2B;">' + esc(j.hora_entrada) + ' hs</div></div>' +
                    '<div><div class="audit-modal-kv__label">Sala / Turno</div><div class="audit-modal-kv__value">' + esc(j.turno_asignado) + '</div></div>' +
                '</div>' +
                '<form id="jornada-resolve-form" method="post" action="' + esc(postUrl) + '" style="display: flex; flex-direction: column; gap: 0.9rem;">' +
                    '<input type="hidden" name="csrf" value="' + esc(csrfToken) + '">' +
                    '<input type="hidden" name="id_jornada" value="' + esc(j.id_jornada) + '">' +
                    returnInputs +
                    '<div id="jornada-modal-error" role="alert" style="display: none; padding: 0.65rem 0.85rem; border-radius: 8px; background: var(--danger-bg); color: var(--danger-text); border: 1px solid var(--danger); font-size: 0.86rem; font-weight: 600;"></div>' +
                    '<label style="display: flex; flex-direction: column; gap: 0.35rem; font-weight: 700; font-size: 0.88rem;">Acción directiva a aplicar:' +
                        '<select name="accion_resolucion" id="jornada-accion-select" style="padding: 0.55rem 0.75rem; border-radius: 8px; border: 1.5px solid var(--border); background-color: var(--surface); color: var(--text); font-weight: 600;">' +
                            '<option value="regularizar">Regularizar hora de salida</option>' +
                            '<option value="anular">Anular fichaje por error (computa 0 horas)</option>' +
                        '</select>' +
                    '</label>' +
                    '<label id="jornada-hora-salida-wrap" style="display: flex; flex-direction: column; gap: 0.35rem; font-weight: 700; font-size: 0.88rem;">Hora de salida real (posterior a ' + esc(j.hora_entrada) + ' hs):' +
                        '<input type="time" name="hora_salida" id="jornada-hora-salida" required style="padding: 0.55rem 0.75rem; border-radius: 8px; border: 1.5px solid var(--border); background: var(--surface); color: var(--text);">' +
                    '</label>' +
                    '<label style="display: flex; flex-direction: column; gap: 0.35rem; font-weight: 700; font-size: 0.88rem;">Justificación directiva obligatoria (Auditoría Ley N° 25.326):' +
                        '<textarea name="motivo" id="jornada-motivo" rows="3" maxlength="255" required placeholder="Indicá el motivo de regularización o anulación del fichaje..." style="padding: 0.55rem 0.75rem; border-radius: 8px; border: 1.5px solid var(--border); background: var(--surface); color: var(--text); resize: vertical;"></textarea>' +
                    '</label>' +
                '</form>';

            var footerHtml = '' +
                '<button type="submit" form="jornada-resolve-form" class="btn btn-accent" style="background-color: #4A235A; color: #ffffff;"><i class="fa-solid fa-check mr-1"></i> Confirmar Resolución</button>' +
                '<button type="button" class="btn btn-secondary" data-modal-close>Cancelar</button>';

            window.SGIELModal.open({
                title: 'Resolver Jornada Inconclusa',
                subtitle: 'Regulación directiva con asiento inmutable en log_auditoria',
                badge: 'INCONCLUSA',
                bodyHtml: bodyHtml,
                footerHtml: footerHtml
            });

            var form = document.getElementById('jornada-resolve-form');
            var accionEl = document.getElementById('jornada-accion-select');
            var horaEl = document.getElementById('jornada-hora-salida');
            var horaWrap = document.getElementById('jornada-hora-salida-wrap');
            var motivoEl = document.getElementById('jornada-motivo');
            var errEl = document.getElementById('jornada-modal-error');

            var syncActionState = function() {
                var isAnular = accionEl && accionEl.value === 'anular';
                if (horaEl) {
                    horaEl.disabled = isAnular;
                    horaEl.required = !isAnular;
                    if (isAnular) horaEl.value = '';
                }
                if (horaWrap) {
                    horaWrap.style.opacity = isAnular ? '0.5' : '1';
                }
                if (errEl) errEl.style.display = 'none';
            };
            if (accionEl) accionEl.addEventListener('change', syncActionState);
            syncActionState();

            if (form) {
                form.addEventListener('submit', function(ev) {
                    var isAnular = accionEl && accionEl.value === 'anular';
                    var motivo = motivoEl ? motivoEl.value.trim() : '';
                    var horaSalida = horaEl ? horaEl.value.trim() : '';
                    var msg = '';
                    if (!isAnular) {
                        if (!horaSalida) {
                            msg = 'Debe indicar la hora de salida real.';
                        } else if (horaSalida <= j.hora_entrada) {
                            msg = 'La hora de salida (' + horaSalida + ' hs) debe ser estrictamente posterior a la hora de entrada (' + j.hora_entrada + ' hs).';
                        }
                    }
                    if (!msg && !motivo) {
                        msg = 'La justificación directiva es obligatoria para auditoría.';
                    }
                    if (msg) {
                        ev.preventDefault();
                        if (errEl) {
                            errEl.textContent = msg;
                            errEl.style.display = 'block';
                        }
                        return;
                    }
                    if (window.SGIELModal && typeof window.SGIELModal.close === 'function') {
                        window.SGIELModal.close();
                    }
                });
            }
        });
    });
});
</script>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
