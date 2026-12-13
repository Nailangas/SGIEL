<?php
$pageHeading = 'Bandeja de Alertas Preventivas';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';

$pagination = $pagination ?? ['total' => count($alerts), 'page' => 1, 'per_page' => 20, 'total_pages' => 1];
$priorityCounts = $priorityCounts ?? ['all' => count($alerts), 'Critica' => 0, 'Media' => 0, 'Baja' => 0];

$priorityBadge = static function (string $p): string {
    return match ($p) {
        'Critica' => '<span class="alert-prio-badge alert-prio-badge--critica"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Crítica</span>',
        'Media' => '<span class="alert-prio-badge alert-prio-badge--media"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> Media</span>',
        default => '<span class="alert-prio-badge alert-prio-badge--baja"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Baja</span>',
    };
};

$moduleLink = static function (array $alert): ?array {
    if ($alert['tipo_alerta'] === 'Vencimiento Seguro EBY') {
        $url = '/seguros';
        $msg = (string)($alert['mensaje'] ?? '');
        if (preg_match('/P[óo]liza\s+([^\s(]+)/u', $msg, $m)) {
            $url = '/seguros?q=' . rawurlencode(trim($m[1]));
        }
        return ['url' => $url, 'label' => 'Ir a Seguros EBY', 'icon' => 'fa-shield-halved'];
    }
    if ($alert['tipo_alerta'] === 'Dosis Pendiente') {
        $idInf = (int)($alert['id_infante_apto'] ?? $alert['id_infante'] ?? 0);
        return ['url' => $idInf > 0 ? ('/infantes/medica/' . $idInf) : '/infantes?contexto=medica', 'label' => 'Ficha Médica', 'icon' => 'fa-syringe'];
    }
    if ($alert['tipo_alerta'] === 'Inasistencia Reiterada Infante') {
        $idInf = (int)($alert['id_infante_apto'] ?? $alert['id_infante'] ?? 0);
        return ['url' => $idInf > 0 ? ('/infantes/legajo?id=' . $idInf) : '/infantes', 'label' => 'Legajo', 'icon' => 'fa-child-reaching'];
    }
    if ($alert['tipo_alerta'] === 'Apto Fisico Vencido') {
        $idInf = (int)($alert['id_infante_apto'] ?? $alert['id_infante'] ?? 0);
        return ['url' => $idInf > 0 ? ('/infantes/medica/' . $idInf) : '/infantes?contexto=medica', 'label' => 'Actualizar Apto', 'icon' => 'fa-notes-medical'];
    }
    if ($alert['tipo_alerta'] === 'Carga de asistencia incompleta') {
        $idEsp = (int)($alert['id_espacio_alerta'] ?? 0);
        $turno = (string)($alert['turno_alerta'] ?? '');
        $url = $idEsp > 0
            ? ('/asistencia?id_espacio=' . $idEsp . ($turno !== '' ? '&turno=' . rawurlencode($turno) : ''))
            : '/asistencia';
        return ['url' => $url, 'label' => 'Completar Asistencia', 'icon' => 'fa-clipboard-user'];
    }
    return match ($alert['tipo_alerta']) {
        'Sala Descubierta' => ['url' => '/asignaciones', 'label' => 'Ir a Custodia', 'icon' => 'fa-clipboard-list'],
        'Alergia Comedor' => ['url' => '/comedor', 'label' => 'Ir a Comedor', 'icon' => 'fa-utensils'],
        'Vacante FIFO Expirada' => ['url' => '/infantes/espera', 'label' => 'Ir a Espera FIFO', 'icon' => 'fa-list-ol'],
        'Jornada Inconclusa' => ['url' => '/jornadas/inconclusas', 'label' => 'Ir a Jornadas', 'icon' => 'fa-clock'],
        default => null,
    };
};

$resolveWhatsappUrl = static function (array $a): ?string {
    if (!empty($a['enlace_whatsapp_uri'])) {
        return (string)$a['enlace_whatsapp_uri'];
    }
    $tel = trim((string)($a['tutor_telefono'] ?? ''));
    if ($tel !== '' && class_exists('WhatsAppContact')) {
        $waBase = WhatsAppContact::url($tel);
        if ($waBase) {
            $infFull = trim((string)($a['infante_nombre'] ?? '') . ' ' . (string)($a['infante_apellido'] ?? ''));
            $tutName = trim((string)($a['tutor_nombre'] ?? ''));
            $waMsg = 'Hola' . ($tutName !== '' ? ' ' . $tutName : '')
                . ', te recordamos cordialmente desde el Jardín Maternal "Rayito de Luz" actualizar la documentación preventiva'
                . ($infFull !== '' ? ' de ' . $infFull : '') . '.';
            return $waBase . '?text=' . rawurlencode($waMsg);
        }
    }
    return null;
};

$formatAlertMessage = static function (array $a): string {
    $msg = (string)($a['mensaje'] ?? '');
    $colName = trim((string)($a['colaborador_apellido'] ?? '') . ', ' . (string)($a['colaborador_nombre'] ?? ''), ', ');
    if ($colName !== '') {
        $msg = (string)preg_replace('/\b(?:colaborador|voluntario)\s+#?\d+\b/i', $colName, $msg);
    }
    $infName = trim((string)($a['infante_apellido'] ?? '') . ', ' . (string)($a['infante_nombre'] ?? ''), ', ');
    if ($infName !== '' && stripos($msg, $infName) === false) {
        $msg = $infName . ' — ' . $msg;
    }
    $espName = trim((string)($a['espacio_nombre'] ?? ''));
    if ($espName !== '' && stripos($msg, $espName) === false) {
        $msg = $espName . ' — ' . $msg;
    }
    return $msg;
};

$resolveEntityLabel = static function (array $a): string {
    $colName = trim((string)($a['colaborador_apellido'] ?? '') . ', ' . (string)($a['colaborador_nombre'] ?? ''), ', ');
    if ($colName !== '') return 'Colaborador: ' . $colName;
    $infName = trim((string)($a['infante_apellido'] ?? '') . ', ' . (string)($a['infante_nombre'] ?? ''), ', ');
    if ($infName !== '') return 'Infante: ' . $infName;
    $espName = trim((string)($a['espacio_nombre'] ?? ''));
    if ($espName !== '') return 'Salita: ' . $espName;
    return (string)($a['tipo_alerta'] ?? 'Alerta preventiva');
};

$buildTabUrl = static function (string $prio) use ($filters): string {
    $q = ['estado' => $filters['estado']];
    if ($filters['tipo'] !== '') $q['tipo'] = $filters['tipo'];
    if ($prio !== '') $q['prioridad'] = $prio;
    return BASE_PATH . '/alertas?' . http_build_query($q);
};
?>

<?php if ($error !== ''): ?>
    <p role="alert" class="alert alert-danger"><?= escape($error) ?></p>
<?php endif; ?>
<?php if ($success !== ''): ?>
    <p role="status" class="alert alert-success"><?= escape($success) ?></p>
<?php endif; ?>

<section class="sgiel-card sgiel-card--accent-top">
    <div class="alerts-head">
        <h2 class="alerts-title">
            <i class="fa-solid fa-bell" aria-hidden="true"></i> Monitoreo Preventivo
            <span class="sgiel-tooltip-wrapper">
                <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre alertas preventivas"></i>
                <span class="sgiel-tooltip-content">Centraliza alertas no punitivas (seguros EBY, aptos vencidos, vacunas, asistencia incompleta, FIFO y jornadas).</span>
            </span>
        </h2>
        <div class="alerts-head__actions">
            <form method="post" action="<?= escape(BASE_PATH) ?>/alertas/ejecutar">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <button type="submit" class="btn btn-accent" title="Ejecuta ahora los 6 controles preventivos automáticos">
                    <i class="fa-solid fa-rotate" aria-hidden="true"></i> Ejecutar controles ahora
                </button>
            </form>
            <span class="badge <?= $pendingCount > 0 ? 'badge-danger' : 'badge-success' ?>">
                <?= $pendingCount ?> pendiente<?= $pendingCount === 1 ? '' : 's' ?>
            </span>
        </div>
    </div>

    <!-- Pestañas de Urgencia con Conteo Real -->
    <div class="alerts-tabs" role="tablist" aria-label="Filtrar por nivel de urgencia">
        <a href="<?= escape($buildTabUrl('')) ?>" class="alerts-tab<?= $filters['prioridad'] === '' ? ' is-active' : '' ?>">
            Todas (<?= (int)$priorityCounts['all'] ?>)
        </a>
        <a href="<?= escape($buildTabUrl('Critica')) ?>" class="alerts-tab alerts-tab--danger<?= $filters['prioridad'] === 'Critica' ? ' is-active' : '' ?>">
            Críticas (<?= (int)$priorityCounts['Critica'] ?>)
        </a>
        <a href="<?= escape($buildTabUrl('Media')) ?>" class="alerts-tab alerts-tab--warn<?= $filters['prioridad'] === 'Media' ? ' is-active' : '' ?>">
            Medias / Preventivas (<?= (int)$priorityCounts['Media'] ?>)
        </a>
        <a href="<?= escape($buildTabUrl('Baja')) ?>" class="alerts-tab<?= $filters['prioridad'] === 'Baja' ? ' is-active' : '' ?>">
            Bajas / Informativas (<?= (int)$priorityCounts['Baja'] ?>)
        </a>
    </div>

    <!-- Barra de Filtros Compacta en Una Sola Línea -->
    <form method="get" action="<?= escape(BASE_PATH) ?>/alertas" class="sgiel-toolbar-row">
        <?php if ($filters['prioridad'] !== ''): ?>
            <input type="hidden" name="prioridad" value="<?= escape($filters['prioridad']) ?>">
        <?php endif; ?>
        <label>
            Tipo de alerta
            <select name="tipo" class="sgiel-control">
                <option value="">Todos los tipos</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= escape($t) ?>" <?= $filters['tipo'] === $t ? 'selected' : '' ?>><?= escape($t) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Estado
            <select name="estado" class="sgiel-control">
                <option value="pendiente" <?= $filters['estado'] === 'pendiente' ? 'selected' : '' ?>>Pendientes</option>
                <option value="resuelta" <?= $filters['estado'] === 'resuelta' ? 'selected' : '' ?>>Resueltas</option>
                <option value="" <?= $filters['estado'] === '' ? 'selected' : '' ?>>Todas</option>
            </select>
        </label>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter" aria-hidden="true"></i> Filtrar</button>
        <a href="<?= escape(BASE_PATH) ?>/alertas" class="btn btn-secondary">Limpiar</a>
    </form>
</section>

<?php if (empty($alerts)): ?>
    <div class="sgiel-card">
        <p class="sgiel-callout"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> No hay alertas en esta vista con los filtros seleccionados.</p>
    </div>
<?php else: ?>
    <?php
    $hasPendingInView = false;
    foreach ($alerts as $alCheck) {
        if ((int)$alCheck['leida'] === 0) { $hasPendingInView = true; break; }
    }
    ?>
    <?php if ($hasPendingInView): ?>
        <form id="alerts-batch-form" method="post" action="<?= escape(BASE_PATH) ?>/alertas/resolver-lote" class="alerts-batch-bar">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <label class="alerts-batch-bar__label">
                <input type="checkbox" id="alerts-select-all"> Seleccionar todas de esta página
            </label>
            <button type="submit" id="alerts-batch-submit" class="btn btn-primary" disabled>
                <i class="fa-solid fa-check-double" aria-hidden="true"></i> Marcar seleccionadas como resueltas (<span id="alerts-batch-count">0</span>)
            </button>
        </form>
    <?php endif; ?>

    <div class="alerts-list">
        <?php foreach ($alerts as $a):
            $isResolved = (int)$a['leida'] === 1;
            $link = $moduleLink($a);
            $waUrl = $resolveWhatsappUrl($a);
            $idInfApto = (int)($a['id_infante_apto'] ?? $a['id_infante'] ?? 0);
            $displayMsg = $formatAlertMessage($a);
            $prioClass = $a['prioridad'] === 'Critica' ? 'critica' : ($a['prioridad'] === 'Media' ? 'media' : 'baja');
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
                'mensaje' => $displayMsg,
                'resuelta' => $isResolved,
                'entidad' => $resolveEntityLabel($a),
                'accion_recomendada' => $recommendedAction,
                'wa_url' => $waUrl,
                'module_url' => $link ? (BASE_PATH . $link['url']) : null,
                'module_label' => $link ? $link['label'] : null,
            ];
        ?>
            <article class="alert-row alert-row--<?= $prioClass ?><?= $isResolved ? ' alert-row--resolved' : '' ?>">
                <div class="alert-row__main">
                    <?php if (!$isResolved): ?>
                        <input type="checkbox" class="alert-batch-check" form="alerts-batch-form" name="alert_ids[]" value="<?= (int)$a['id_alerta'] ?>" aria-label="Seleccionar alerta">
                    <?php endif; ?>
                    <div class="alert-row__content">
                        <div class="alert-row__top">
                            <?= $priorityBadge($a['prioridad']) ?>
                            <span class="alert-row__title"><?= escape($a['tipo_alerta']) ?></span>
                            <?php if ($isResolved): ?><span class="badge">Resuelta</span><?php endif; ?>
                            <span class="alert-row__date" title="<?= escape($a['fecha_creacion']) ?>">
                                <i class="fa-regular fa-clock" aria-hidden="true"></i> <?= escape(format_datetime_ar($a['fecha_creacion'])) ?>
                            </span>
                        </div>
                        <p class="alert-row__msg" title="<?= escape($displayMsg) ?>"><?= escape($displayMsg) ?></p>
                    </div>
                </div>

                <div class="alert-row__actions">
                    <?php if ($link): ?>
                        <a href="<?= escape(BASE_PATH) . $link['url'] ?>" class="btn btn-secondary">
                            <i class="fa-solid <?= escape($link['icon']) ?>" aria-hidden="true"></i> <?= escape($link['label']) ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($a['tipo_alerta'] === 'Apto Fisico Vencido' && $idInfApto > 0): ?>
                        <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= $idInfApto ?>" class="btn btn-secondary">
                            <i class="fa-solid fa-folder-open" aria-hidden="true"></i> Legajo
                        </a>
                    <?php endif; ?>
                    <?php if ($waUrl): ?>
                        <a href="<?= escape($waUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp">
                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-secondary btn-alert-detail" data-alert-detail="<?= escape(json_encode($alertPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
                        <i class="fa-solid fa-eye" aria-hidden="true"></i> Detalle
                    </button>
                    <?php if (!$isResolved): ?>
                        <form method="post" action="<?= escape(BASE_PATH) ?>/alertas/resolver">
                            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                            <input type="hidden" name="id_alerta" value="<?= (int)$a['id_alerta'] ?>">
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> Resolver</button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ((int)$pagination['total_pages'] > 1): ?>
        <nav class="sgiel-pagination" aria-label="Paginación de alertas">
            <span>Página <strong><?= (int)$pagination['page'] ?></strong> de <strong><?= (int)$pagination['total_pages'] ?></strong> (<?= (int)$pagination['total'] ?> alertas)</span>
            <div class="sgiel-pagination__links">
                <?php
                $curPage = (int)$pagination['page'];
                $totPages = (int)$pagination['total_pages'];
                $baseParams = array_filter([
                    'tipo' => $filters['tipo'],
                    'estado' => $filters['estado'],
                    'prioridad' => $filters['prioridad'],
                ], static fn($v) => $v !== '');
                if ($curPage > 1):
                    $prevUrl = BASE_PATH . '/alertas?' . http_build_query(array_merge($baseParams, ['pagina' => $curPage - 1]));
                ?>
                    <a class="btn btn-secondary" href="<?= escape($prevUrl) ?>">&larr; Anterior</a>
                <?php endif; ?>
                <?php if ($curPage < $totPages):
                    $nextUrl = BASE_PATH . '/alertas?' . http_build_query(array_merge($baseParams, ['pagina' => $curPage + 1]));
                ?>
                    <a class="btn btn-secondary" href="<?= escape($nextUrl) ?>">Siguiente &rarr;</a>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var csrfToken = <?= json_encode(csrfToken(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    var resolveUrl = <?= json_encode(BASE_PATH . '/alertas/resolver', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

    var master = document.getElementById('alerts-select-all');
    var batchChecks = document.querySelectorAll('.alert-batch-check');
    var batchBtn = document.getElementById('alerts-batch-submit');
    var batchCount = document.getElementById('alerts-batch-count');

    function syncBatchState() {
        var checked = document.querySelectorAll('.alert-batch-check:checked').length;
        if (batchCount) batchCount.textContent = String(checked);
        if (batchBtn) batchBtn.disabled = checked === 0;
        if (master && batchChecks.length) {
            master.checked = checked > 0 && checked === batchChecks.length;
            master.indeterminate = checked > 0 && checked < batchChecks.length;
        }
    }

    if (master) {
        master.addEventListener('change', function() {
            batchChecks.forEach(function(cb) { cb.checked = master.checked; });
            syncBatchState();
        });
    }
    batchChecks.forEach(function(cb) { cb.addEventListener('change', syncBatchState); });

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
                '<div class="audit-modal-section-title"><i class="fa-solid fa-bell"></i> Detalle Completo de la Alerta</div>' +
                '<div class="sgiel-callout">' + esc(a.mensaje) + '</div>' +
                '<div class="audit-modal-section-title"><i class="fa-solid fa-hand-holding-heart"></i> Acción Recomendada</div>' +
                '<div class="sgiel-callout">' + esc(a.accion_recomendada) + '</div>';

            var footerParts = [];
            if (a.wa_url) {
                footerParts.push('<a href="' + esc(a.wa_url) + '" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp"><i class="fa-brands fa-whatsapp"></i> Notificar por WhatsApp</a>');
            }
            if (a.module_url) {
                footerParts.push('<a href="' + esc(a.module_url) + '" class="btn btn-accent">' + esc(a.module_label || 'Ir al módulo') + '</a>');
            }
            if (!a.resuelta) {
                footerParts.push(
                    '<form method="post" action="' + esc(resolveUrl) + '">' +
                        '<input type="hidden" name="csrf" value="' + esc(csrfToken) + '">' +
                        '<input type="hidden" name="id_alerta" value="' + esc(a.id_alerta) + '">' +
                        '<button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Marcar como Resuelta</button>' +
                    '</form>'
                );
            }
            footerParts.push('<button type="button" class="btn btn-secondary" data-sgiel-modal-close>Cerrar</button>');

            window.SGIELModal.open({
                title: 'Detalle de Alerta Preventiva',
                subtitle: a.tipo + ' · ' + a.fecha_ar,
                badge: a.prioridad,
                size: 'md',
                bodyHtml: bodyHtml,
                footerHtml: footerParts.join('')
            });
        });
    });
});
</script>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
