<?php
$pageHeading = 'Bandeja de Alertas Preventivas';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';

$priorityBadge = static function (string $p): string {
    return match ($p) {
        'Critica' => '<span class="badge" style="background: #e11d48; color: #fff; font-weight: 800; border-radius: 999px;"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Crítica</span>',
        'Media' => '<span class="badge" style="background: #f59e0b; color: #fff; font-weight: 800; border-radius: 999px;"><i class="fa-solid fa-circle-exclamation mr-1"></i> Media</span>',
        default => '<span class="badge" style="background: #3b82f6; color: #fff; font-weight: 800; border-radius: 999px;"><i class="fa-solid fa-info mr-1"></i> Baja</span>',
    };
};

$moduleLink = static function (array $alert): ?array {
    if ($alert['tipo_alerta'] === 'Vencimiento Seguro EBY') {
        $url = '/seguros';
        $msg = (string)($alert['mensaje'] ?? '');
        if (preg_match('/P[óo]liza\s+([^\s(]+)/u', $msg, $m)) {
            $url = '/seguros?q=' . rawurlencode(trim($m[1]));
        }
        return ['url' => $url, 'label' => 'Ir a Póliza en Seguros EBY', 'icon' => 'fa-shield-halved'];
    }
    if ($alert['tipo_alerta'] === 'Dosis Pendiente') {
        $idInf = (int)($alert['id_infante'] ?? 0);
        return ['url' => $idInf > 0 ? ('/infantes/medica?id=' . $idInf) : '/infantes?contexto=medica', 'label' => 'Abrir Ficha Médica / Vacunas', 'icon' => 'fa-syringe'];
    }
    if ($alert['tipo_alerta'] === 'Inasistencia Reiterada Infante') {
        $idInf = (int)($alert['id_infante'] ?? 0);
        return ['url' => $idInf > 0 ? ('/infantes/legajo?id=' . $idInf) : '/infantes', 'label' => 'Ver Legajo del Infante', 'icon' => 'fa-child-reaching'];
    }
    return match ($alert['tipo_alerta']) {
        'Sala Descubierta' => ['url' => '/asignaciones', 'label' => 'Ver Custodia y Salas', 'icon' => 'fa-clipboard-list'],
        'Alergia Comedor' => ['url' => '/comedor', 'label' => 'Abrir Tablero Comedor', 'icon' => 'fa-utensils'],
        'Vacante FIFO Expirada' => ['url' => '/infantes/espera', 'label' => 'Ver Lista de Espera FIFO', 'icon' => 'fa-list-ol'],
        'Jornada Inconclusa' => ['url' => '/jornadas/inconclusas', 'label' => 'Regularizar Jornadas', 'icon' => 'fa-clock'],
        'Apto Fisico Vencido' => ['url' => '/alertas/aptos-vencidos', 'label' => 'Ver Aptos Vencidos', 'icon' => 'fa-heart-pulse'],
        'Carga de asistencia incompleta' => ['url' => '/alertas/asistencia-incompleta', 'label' => 'Ver Omisiones de Asistencia', 'icon' => 'fa-clipboard-question'],
        default => null,
    };
};
?>

<?php if ($error !== ''): ?>
    <p role="alert" class="alert alert-danger" style="margin-bottom: 1rem;"><?= escape($error) ?></p>
<?php endif; ?>
<?php if ($success !== ''): ?>
    <p role="status" class="alert alert-success" style="margin-bottom: 1rem; font-weight: 700;"><?= escape($success) ?></p>
<?php endif; ?>

<div style="background: var(--surface); border: 1.5px solid var(--border); border-top: 4px solid #1E4D2B; border-radius: var(--radius-lg); padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem;">
        <h2 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #1E4D2B; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-bell text-amber-500"></i> Monitoreo Preventivo y Notificaciones
            <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre alertas preventivas"></i><span class="sgiel-tooltip-content">Centraliza alertas no punitivas (seguros EBY, aptos vencidos, vacunas, asistencia incompleta, FIFO y jornadas). Podés ejecutar los controles manualmente o marcar como leídas.</span></span>
        </h2>
        <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
            <form method="post" action="<?= escape(BASE_PATH) ?>/alertas/ejecutar" style="margin: 0;">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <button type="submit" class="btn btn-accent" style="margin: 0; background-color: #4A235A; color: #ffffff; font-size: 0.82rem; font-weight: 700; padding: 0.42rem 0.9rem; border-radius: 10px; display: inline-flex; align-items: center; gap: 0.35rem;" title="Ejecuta ahora los 6 controles preventivos automáticos (seguros, aptos, asistencias, jornadas y FIFO)">
                    <i class="fa-solid fa-rotate"></i> Ejecutar controles preventivos ahora
                </button>
            </form>
            <span class="badge" style="background: <?= $pendingCount > 0 ? '#e11d48' : '#16a34a' ?>; color: #fff; font-size: 0.8rem; font-weight: 800; padding: 0.35rem 0.75rem; border-radius: 999px;">
                <?= $pendingCount ?> alertas pendientes
            </span>
        </div>
    </div>

    <form method="get" action="<?= escape(BASE_PATH) ?>/alertas" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: flex-end; margin: 0;">
        <div style="flex: 1; min-width: 180px;">
            <label style="font-size: 0.82rem; font-weight: 700; margin-bottom: 0.25rem;">Tipo de alerta:</label>
            <select name="tipo" style="width: 100%; border-radius: 10px; padding: 0.45rem;">
                <option value="">Todos los tipos</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= escape($t) ?>" <?= $filters['tipo'] === $t ? 'selected' : '' ?>><?= escape($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="min-width: 140px;">
            <label style="font-size: 0.82rem; font-weight: 700; margin-bottom: 0.25rem;">Estado:</label>
            <select name="estado" style="width: 100%; border-radius: 10px; padding: 0.45rem;">
                <option value="pendiente" <?= $filters['estado'] === 'pendiente' ? 'selected' : '' ?>>Pendientes (no leídas)</option>
                <option value="resuelta" <?= $filters['estado'] === 'resuelta' ? 'selected' : '' ?>>Resueltas</option>
                <option value="" <?= $filters['estado'] === '' ? 'selected' : '' ?>>Todas</option>
            </select>
        </div>

        <div style="min-width: 130px;">
            <label style="font-size: 0.82rem; font-weight: 700; margin-bottom: 0.25rem;">Prioridad:</label>
            <select name="prioridad" style="width: 100%; border-radius: 10px; padding: 0.45rem;">
                <option value="">Todas</option>
                <option value="Critica" <?= $filters['prioridad'] === 'Critica' ? 'selected' : '' ?>>Crítica</option>
                <option value="Media" <?= $filters['prioridad'] === 'Media' ? 'selected' : '' ?>>Media</option>
                <option value="Baja" <?= $filters['prioridad'] === 'Baja' ? 'selected' : '' ?>>Baja</option>
            </select>
        </div>

        <div style="display: flex; gap: 0.5rem;">
            <button type="submit" class="btn btn-primary" style="background-color: #1E4D2B; color: #fff; padding: 0.5rem 1.15rem; border-radius: 10px; margin: 0;">
                <i class="fa-solid fa-filter mr-1"></i> Filtrar
            </button>
            <a href="<?= escape(BASE_PATH) ?>/alertas" class="btn btn-secondary" style="padding: 0.5rem 0.85rem; border-radius: 10px; margin: 0;">Limpiar</a>
        </div>
    </form>
</div>

<?php if (empty($alerts)): ?>
    <div class="card" style="padding: 2.5rem; text-align: center; color: var(--text-muted); background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
        <i class="fa-solid fa-circle-check" style="font-size: 2.5rem; color: #16a34a; margin-bottom: 0.75rem;"></i>
        <p style="margin: 0; font-size: 1rem; font-weight: 600;">No hay alertas en esta vista con los filtros seleccionados.</p>
    </div>
<?php else: ?>
    <?php $hasPendingInView = false; foreach ($alerts as $alCheck) { if ((int)$alCheck['leida'] === 0) { $hasPendingInView = true; break; } } ?>
    <?php if ($hasPendingInView): ?>
        <form id="alerts-batch-form" method="post" action="<?= escape(BASE_PATH) ?>/alertas/resolver-lote" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 0.9rem; padding: 0.75rem 1rem; border-radius: var(--radius-lg); border: 1px solid var(--border); background: var(--surface);">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <label style="display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.86rem; font-weight: 600; color: var(--text); cursor: pointer;">
                <input type="checkbox" id="alerts-select-all"> Seleccionar todas las pendientes visibles
            </label>
            <button type="submit" class="btn btn-secondary" style="margin: 0; font-size: 0.82rem; padding: 0.42rem 0.9rem; color: #16a34a; font-weight: 700;">
                <i class="fa-solid fa-check-double mr-1"></i> Marcar seleccionadas como leídas
            </button>
        </form>
        <script>
        (function () {
            var master = document.getElementById('alerts-select-all');
            if (!master) return;
            master.addEventListener('change', function () {
                document.querySelectorAll('.alert-batch-check').forEach(function (cb) { cb.checked = master.checked; });
            });
        })();
        </script>
    <?php endif; ?>
    <div style="display: flex; flex-direction: column; gap: 0.85rem;">
        <?php foreach ($alerts as $a): ?>
            <?php
            $isResolved = (int)$a['leida'] === 1;
            $link = $moduleLink($a);
            ?>
            <div style="background: var(--surface); border: 1.5px solid <?= $isResolved ? 'var(--border)' : 'rgba(225,29,72,0.3)' ?>; border-left: 5px solid <?= $a['prioridad'] === 'Critica' ? '#e11d48' : ($a['prioridad'] === 'Media' ? '#f59e0b' : '#3b82f6') ?>; border-radius: var(--radius-lg); padding: 1.15rem 1.35rem; box-shadow: var(--shadow); opacity: <?= $isResolved ? '0.75' : '1' ?>; transition: all 0.2s ease;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                        <?php if (!$isResolved): ?>
                            <input type="checkbox" class="alert-batch-check" form="alerts-batch-form" name="alert_ids[]" value="<?= (int)$a['id_alerta'] ?>" aria-label="Seleccionar alerta #<?= (int)$a['id_alerta'] ?>">
                        <?php endif; ?>
                        <?= $priorityBadge($a['prioridad']) ?>
                        <strong style="font-size: 0.95rem; color: var(--text);"><?= escape($a['tipo_alerta']) ?></strong>
                        <?php if ($isResolved): ?>
                            <span class="badge" style="background: #e2e8f0; color: #475569; font-size: 0.72rem; font-weight: 700; border-radius: 999px;">Resuelta</span>
                        <?php endif; ?>
                    </div>
                    <span style="font-size: 0.8rem; color: var(--text-muted);" title="<?= escape($a['fecha_creacion']) ?>">
                        <i class="fa-regular fa-clock mr-1"></i> <?= escape(format_datetime_ar($a['fecha_creacion'])) ?>
                    </span>
                </div>

                <p style="margin: 0 0 0.85rem; font-size: 0.92rem; color: var(--text); line-height: 1.45;">
                    <?= escape($a['mensaje']) ?>
                </p>

                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.6rem; border-top: 1px solid var(--border); padding-top: 0.75rem;">
                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
                        <?php
                        $recommendedAction = match ($a['tipo_alerta']) {
                            'Sala Descubierta' => 'Asignar un auxiliar con disponibilidad compatible desde Custodia y Salas para asegurar la cobertura de la salita.',
                            'Alergia Comedor' => 'Verificar menú sustituto seguro en el Tablero de Cocina y Comedor antes de la entrega del servicio.',
                            'Vencimiento Seguro EBY' => 'Gestionar la renovación o actualización de cobertura en Pólizas EBY.',
                            'Vacante FIFO Expirada' => 'Confirmar asignación o liberación de la vacante al siguiente aspirante en Lista de Espera FIFO.',
                            'Jornada Inconclusa' => 'Regularizar hora de salida o anular fichaje con justificación directiva en Jornadas Inconclusas.',
                            'Apto Fisico Vencido' => 'Solicitar al tutor responsable la actualización del certificado de apto físico anual mediante notificación preventiva.',
                            'Carga de asistencia incompleta' => 'Coordinar el registro de asistencia del turno con la auxiliar asignada sin medidas punitivas.',
                            'Dosis Pendiente' => 'Recordar cordialmente al tutor responsable completar la dosis pendiente del carnet nacional de vacunación.',
                            default => 'Revisar la novedad operativa en el módulo correspondiente y registrar la resolución cuando corresponda.',
                        };
                        $alertPayload = [
                            'id_alerta' => (int)$a['id_alerta'],
                            'tipo' => (string)$a['tipo_alerta'],
                            'prioridad' => (string)$a['prioridad'],
                            'fecha_ar' => format_datetime_ar($a['fecha_creacion']),
                            'mensaje' => (string)$a['mensaje'],
                            'resuelta' => $isResolved,
                            'entidad' => !empty($a['id_jornada']) ? ('Jornada #' . (int)$a['id_jornada'])
                                : (!empty($a['id_asignacion']) ? ('Asignación #' . (int)$a['id_asignacion'])
                                : (!empty($a['id_infante']) ? ('Infante #' . (int)$a['id_infante'])
                                : ('Alerta #' . (int)$a['id_alerta']))),
                            'accion_recomendada' => $recommendedAction,
                            'wa_url' => !empty($a['enlace_whatsapp_uri']) ? (string)$a['enlace_whatsapp_uri'] : null,
                            'module_url' => $link ? (BASE_PATH . $link['url']) : null,
                            'module_label' => $link ? $link['label'] : null,
                        ];
                        ?>
                        <button type="button" class="btn btn-primary btn-alert-detail" data-alert-detail="<?= escape(json_encode($alertPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" style="background-color: #1E4D2B; color: #ffffff; font-size: 0.82rem; padding: 0.4rem 0.85rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 700;">
                            <i class="fa-solid fa-eye"></i> Ver detalle
                        </button>

                        <?php if (!empty($a['enlace_whatsapp_uri'])): ?>
                            <a href="<?= escape($a['enlace_whatsapp_uri']) ?>" target="_blank" rel="noopener noreferrer" class="btn" style="background-color: #25D366; color: #ffffff; font-weight: 700; font-size: 0.82rem; padding: 0.4rem 0.85rem; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;">
                                <i class="fa-brands fa-whatsapp" style="font-size: 1rem;"></i> Notificar por WhatsApp
                            </a>
                        <?php endif; ?>

                        <?php if ($link): ?>
                            <a href="<?= escape(BASE_PATH) . $link['url'] ?>" class="btn btn-secondary" style="font-size: 0.82rem; padding: 0.4rem 0.8rem; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;">
                                <i class="fa-solid <?= $link['icon'] ?> text-purple-600"></i> <?= escape($link['label']) ?>
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if (!$isResolved): ?>
                        <form method="post" action="<?= escape(BASE_PATH) ?>/alertas/resolver" style="margin: 0;">
                            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                            <input type="hidden" name="id_alerta" value="<?= (int)$a['id_alerta'] ?>">
                            <button type="submit" class="btn btn-secondary" style="font-size: 0.8rem; padding: 0.35rem 0.75rem; border-radius: 8px; margin: 0; color: #16a34a;">
                                <i class="fa-solid fa-check mr-1"></i> Marcar como Resuelta
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var csrfToken = <?= json_encode(csrfToken(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    var resolveUrl = <?= json_encode(BASE_PATH . '/alertas/resolver', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

    document.querySelectorAll('.btn-alert-detail').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var a;
            try { a = JSON.parse(btn.getAttribute('data-alert-detail') || '{}'); } catch (e) { return; }
            var esc = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(s) {
                return String(s === null || s === undefined ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            };
            var bodyHtml = '' +
                '<div class="audit-modal-summary">' +
                    '<div><div class="audit-modal-kv__label">Tipo de Alerta</div><div class="audit-modal-kv__value">' + esc(a.tipo) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Prioridad</div><div class="audit-modal-kv__value">' + esc(a.prioridad) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Fecha de Creación</div><div class="audit-modal-kv__value">' + esc(a.fecha_ar) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Entidad Involucrada</div><div class="audit-modal-kv__value">' + esc(a.entidad) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Estado</div><div class="audit-modal-kv__value">' + (a.resuelta ? 'Resuelta' : 'Pendiente') + '</div></div>' +
                '</div>' +
                '<div class="audit-modal-section-title"><i class="fa-solid fa-bell mr-1"></i> Detalle Completo de la Alerta</div>' +
                '<div style="padding: 0.75rem 0.9rem; border-radius: 10px; background: var(--surface-alt); border: 1px solid var(--border); font-size: 0.92rem; line-height: 1.5; margin-bottom: 1rem;">' + esc(a.mensaje) + '</div>' +
                '<div class="audit-modal-section-title"><i class="fa-solid fa-hand-holding-heart mr-1"></i> Acción Recomendada (Enfoque Preventivo)</div>' +
                '<div style="padding: 0.75rem 0.9rem; border-radius: 10px; background: var(--surface-alt); border: 1px solid var(--border); font-size: 0.88rem; line-height: 1.45;">' + esc(a.accion_recomendada) + '</div>';

            var footerParts = [];
            if (!a.resuelta) {
                footerParts.push(
                    '<form method="post" action="' + esc(resolveUrl) + '" style="display:inline; margin:0;">' +
                        '<input type="hidden" name="csrf" value="' + esc(csrfToken) + '">' +
                        '<input type="hidden" name="id_alerta" value="' + esc(a.id_alerta) + '">' +
                        '<button type="submit" class="btn btn-primary" style="background-color: #16a34a; color: #fff;"><i class="fa-solid fa-check mr-1"></i> Marcar como Resuelta</button>' +
                    '</form>'
                );
            }
            if (a.wa_url) {
                footerParts.push('<a href="' + esc(a.wa_url) + '" target="_blank" rel="noopener noreferrer" class="btn" style="background-color: #25D366; color: #fff; text-decoration: none;"><i class="fa-brands fa-whatsapp mr-1"></i> Notificar por WhatsApp</a>');
            }
            if (a.module_url) {
                footerParts.push('<a href="' + esc(a.module_url) + '" class="btn btn-accent" style="background-color: #4A235A; color: #fff; text-decoration: none;">' + esc(a.module_label || 'Ir al módulo') + '</a>');
            }
            footerParts.push('<button type="button" class="btn btn-secondary" data-modal-close>Cerrar</button>');

            window.SGIELModal.open({
                title: a.tipo || 'Detalle de Alerta',
                subtitle: 'Detalle de alerta preventiva',
                badge: a.prioridad,
                bodyHtml: bodyHtml,
                footerHtml: footerParts.join('')
            });
        });
    });
});
</script>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
