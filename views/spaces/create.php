<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Gestión de Salas y Espacios Formativos';
    $extraStylesheet = '/public/spaces-ui.css';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gestión de Salas y Espacios Formativos — S.G.I.E.L.</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/spaces-ui.css"></head>
<body><main>
<h1>Gestión de Salas y Espacios Formativos</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>

<div class="card spaces-ui" style="background: var(--surface); border: 1.5px solid var(--border); border-top: 4px solid var(--primary); border-radius: var(--radius-lg); padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.75rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <h2 style="color: var(--primary); margin: 0; font-size: 1.25rem;"><i class="fa-solid fa-chalkboard-user mr-1"></i> Salas y Cupos <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre salas y cupos"></i><span class="sgiel-tooltip-content">Administrá capacidad máxima y ratio infantes/auxiliar. La identidad, tipo y turno de una sala son inmutables tras el alta.</span></span></h2>
            <span class="badge" style="background: var(--primary-light); color: var(--primary); font-weight: 700; font-size: 0.85rem;">Total de espacios: <?= count($spaces) ?></span>
        </div>
        <button type="button" id="btn-open-space-create" class="btn btn-accent" style="margin: 0; background-color: #4A235A; color: #ffffff; padding: 0.55rem 1.15rem; font-weight: 700; border-radius: 10px;">
            <i class="fa-solid fa-plus mr-1"></i> + Registrar Sala / Taller
        </button>
    </div>
    <p style="color: var(--text-muted); font-size: 0.88rem; margin: 0 0 1rem;">Dotación recomendada según matrículas vigentes y niños por persona, redondeada hacia arriba. No asigna personal automáticamente.</p>
    <div style="overflow-x:auto">
    <table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Tipo</th>
                <th>Turno</th>
                <th>Cupo máximo</th>
                <th>Cupo disponible</th>
                <th>Vigentes</th>
                <th>Dotación recomendada</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($spaces as $space):
            $spacePayload = escape(json_encode([
                'id' => (int)$space['id_espacio'],
                'nombre' => (string)$space['nombre_espacio'],
                'tipo' => (string)$space['tipo_espacio'],
                'turno' => $space['turno'] === 'Manana' ? 'Mañana' : (string)$space['turno'],
                'cupo' => (int)$space['cupo_maximo'],
                'ratio' => (int)$space['ratio_recomendado_auxiliar'],
                'activo' => (int)$space['activo'] === 1 ? '1' : '0',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        ?>
            <tr>
                <td><strong><?= escape($space['nombre_espacio']) ?></strong></td>
                <td><span class="badge" style="background: var(--surface-alt); border: 1px solid var(--border); font-weight: 600;"><?= escape($space['tipo_espacio']) ?></span></td>
                <td><span class="badge <?= $space['turno'] === 'Manana' ? 'badge-manana' : 'badge-tarde' ?>"><i class="fa-solid <?= $space['turno'] === 'Manana' ? 'fa-sun' : 'fa-cloud-sun' ?> mr-1"></i><?= escape($space['turno'] === 'Manana' ? 'Mañana' : $space['turno']) ?></span></td>
                <td><?= escape((string) $space['cupo_maximo']) ?></td>
                <td><strong style="color: <?= $space['cupo_disponible'] > 0 ? 'var(--success)' : 'var(--danger)' ?>;"><?= escape((string) $space['cupo_disponible']) ?></strong></td>
                <td><?= escape((string) $space['ocupados']) ?></td>
                <td><?= escape((string) $space['personas_recomendadas']) ?> personas<?php if ($space['personas_recomendadas'] > 2): ?> <strong style="color: var(--amber); display: block; font-size: 0.78rem;">Supera 2 personas</strong><?php endif; ?></td>
                <td>
                    <?php if ((int)$space['activo'] === 1): ?>
                        <span class="badge badge-success">Activa</span>
                    <?php else: ?>
                        <span class="badge badge-danger">Inactiva</span>
                    <?php endif; ?>
                </td>
                <td class="spaces-actions-cell">
                    <div class="spaces-actions">
                        <button type="button" class="btn btn-secondary btn-space-edit" data-space="<?= $spacePayload ?>" style="margin: 0; padding: 0.3rem 0.7rem; font-size: 0.82rem;">
                            <i class="fa-solid fa-pen-to-square"></i> Editar
                        </button>
                        <a href="<?= escape(BASE_PATH . '/asignaciones?turno=' . urlencode((string)$space['turno'])) ?>" class="btn btn-secondary" style="margin: 0; padding: 0.3rem 0.6rem; font-size: 0.78rem; text-decoration: none;" title="Ver custodia de este turno"><i class="fa-solid fa-clipboard-list"></i> Custodia</a>
                        <a href="<?= escape(BASE_PATH . '/asistencia?id_espacio=' . (int)$space['id_espacio'] . '&turno=' . urlencode((string)$space['turno'])) ?>" class="btn btn-secondary" style="margin: 0; padding: 0.3rem 0.6rem; font-size: 0.78rem; text-decoration: none;" title="Tomar o ver asistencia"><i class="fa-solid fa-clipboard-user"></i> Asistencia</a>
                        <a href="<?= escape(BASE_PATH . '/infantes/espera?id_espacio=' . (int)$space['id_espacio']) ?>" class="btn btn-secondary" style="margin: 0; padding: 0.3rem 0.6rem; font-size: 0.78rem; text-decoration: none;" title="Ver lista de espera FIFO de esta sala"><i class="fa-solid fa-list-ol"></i> Espera</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0.75rem 0 0;"><em>Nombre, tipo y turno no se modifican al editar. Inactivar no elimina matrículas ni asignaciones.</em></p>
</div>

<template id="space-create-tpl">
    <form id="modal-space-create-form" method="post" action="<?= escape(BASE_PATH) ?>/salas/alta">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="accion" value="crear">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.85rem;">
            <label style="margin: 0; font-weight: 600;">Nombre <input name="nombre" maxlength="80" pattern="[^\x00-\x1F\x7F]+" placeholder="Ej: Salita Rosa" required></label>
            <label style="margin: 0; font-weight: 600;">Tipo
                <select name="tipo" class="form-control" required>
                    <option value="">Seleccionar tipo</option>
                    <option value="Salita Maternal">Salita Maternal</option>
                    <option value="Taller Apoyo Escolar">Apoyo Escolar</option>
                    <option value="Taller Comunitario">Taller Comunitario</option>
                </select>
            </label>
            <label style="margin: 0; font-weight: 600;">Turno
                <select name="turno" class="form-control" required>
                    <option value="">Seleccionar turno</option>
                    <option value="Manana">Mañana</option>
                    <option value="Tarde">Tarde</option>
                </select>
            </label>
            <label style="margin: 0; font-weight: 600;">Cupo máximo <input name="cupo" type="number" min="1" max="2147483647" step="1" placeholder="Ej: 15" required></label>
            <label style="margin: 0; font-weight: 600;">Niños por persona <input name="ratio" type="number" min="1" max="2147483647" step="1" value="10" required></label>
        </div>
    </form>
</template>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var basePath = <?= json_encode(BASE_PATH, JSON_UNESCAPED_SLASHES) ?>;
    var csrfVal = <?= json_encode(csrfToken(), JSON_UNESCAPED_SLASHES) ?>;
    var esc = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(s) {
        return String(s === null || s === undefined ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    };

    var createBtn = document.getElementById('btn-open-space-create');
    var createTpl = document.getElementById('space-create-tpl');
    if (createBtn && createTpl) {
        createBtn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            window.SGIELModal.open({
                title: 'Registrar Sala / Taller',
                subtitle: 'Alta de espacio formativo institucional',
                badge: 'Nueva Sala',
                size: 'lg',
                bodyHtml: createTpl.innerHTML,
                footerHtml: '<button type="submit" form="modal-space-create-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-plus"></i> Registrar Espacio</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
        });
    }

    document.querySelectorAll('.btn-space-edit').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var s;
            try { s = JSON.parse(btn.getAttribute('data-space') || '{}'); } catch (e) { return; }
            var bodyHtml =
                '<form id="modal-space-edit-form" method="post" action="' + esc(basePath) + '/salas">' +
                    '<input type="hidden" name="csrf" value="' + esc(csrfVal) + '">' +
                    '<input type="hidden" name="accion" value="editar">' +
                    '<input type="hidden" name="id" value="' + esc(s.id) + '">' +
                    '<div class="audit-modal-summary" style="margin-bottom:0.9rem;">' +
                        '<div><span class="audit-modal-kv__label">Espacio</span><span class="audit-modal-kv__value">' + esc(s.nombre) + '</span></div>' +
                        '<div><span class="audit-modal-kv__label">Tipo</span><span class="audit-modal-kv__value">' + esc(s.tipo) + '</span></div>' +
                        '<div><span class="audit-modal-kv__label">Turno</span><span class="audit-modal-kv__value">' + esc(s.turno) + '</span></div>' +
                    '</div>' +
                    '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:0.85rem;">' +
                        '<label style="margin:0;font-weight:600;">Cupo máximo <input name="cupo" type="number" min="1" max="2147483647" step="1" value="' + esc(s.cupo) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Niños por persona (dotación) <input name="ratio" type="number" min="1" max="2147483647" step="1" value="' + esc(s.ratio) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Estado <select name="activo" class="form-control"><option value="1"' + (s.activo === '1' ? ' selected' : '') + '>Activa</option><option value="0"' + (s.activo === '0' ? ' selected' : '') + '>Inactiva</option></select></label>' +
                    '</div>' +
                '</form>';
            window.SGIELModal.open({
                title: 'Editar Sala — ' + s.nombre,
                subtitle: 'Configuración de cupos, dotación recomendada y estado',
                badge: s.activo === '1' ? 'Activa' : 'Inactiva',
                size: 'md',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="submit" form="modal-space-edit-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-save"></i> Guardar Cambios</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
        });
    });
});
</script>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
