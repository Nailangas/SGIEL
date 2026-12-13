<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Gestión y Registro de Tutores Responsables';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gestión y Registro de Tutores Responsables — S.G.I.E.L.</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
<h1>Gestión y Registro de Tutores Responsables</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>

<div style="margin-bottom: 1rem; display: flex; justify-content: space-between; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
    <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn btn-secondary" style="margin: 0;"><i class="fa-solid fa-arrow-left mr-1"></i> Padrón de Infantes</a>
    <a href="<?= escape(BASE_PATH) ?>/infantes/alta" class="btn btn-primary" style="margin: 0; text-decoration: none;"><i class="fa-solid fa-child-reaching mr-1"></i> Registrar Infante</a>
</div>

<?php if (!empty($success)): ?>
<div class="alert alert-success" role="status" style="margin-bottom: 1rem;">
    <i class="fa-solid fa-circle-check mr-1"></i> <?= escape((string)$success) ?>
</div>
<?php endif; ?>

<div class="card" style="background: var(--surface); border: 1.5px solid var(--border); border-top: 4px solid var(--primary); border-radius: var(--radius-lg); padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm);">
    <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; flex-wrap: wrap;">
        <form method="get" action="<?= escape(BASE_PATH) ?>/tutores/alta" style="display: flex; gap: 0.75rem; align-items: flex-end; flex-wrap: wrap; flex: 1; margin: 0;">
            <?php if (($orden ?? 'nombre') !== 'nombre' || ($dir ?? 'asc') !== 'asc'): ?>
                <input type="hidden" name="orden" value="<?= escape($orden ?? 'nombre') ?>">
                <input type="hidden" name="dir" value="<?= escape($dir ?? 'asc') ?>">
            <?php endif; ?>
            <label style="flex: 1; min-width: 220px; max-width: 320px; margin: 0; font-weight: 700; font-size: 0.88rem;">Buscar por DNI
                <input type="text" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." value="<?= escape($dni) ?>" placeholder="8 dígitos sin puntos" style="width: 100%; margin: 0.25rem 0 0;">
            </label>
            <button type="submit" class="btn btn-primary" style="margin: 0; background-color: var(--primary); color: #fff; padding: 0.58rem 1.25rem;"><i class="fa-solid fa-search mr-1"></i> Buscar</button>
            <?php if ($dni !== ''): ?><a href="<?= escape(BASE_PATH) ?>/tutores/alta" class="btn btn-secondary" style="margin: 0; padding: 0.58rem 1rem;">Limpiar</a><?php endif; ?>
        </form>
        <button type="button" id="btn-open-tutor-create" class="btn btn-accent" style="margin: 0; background-color: #4A235A; color: #ffffff; padding: 0.58rem 1.25rem; font-weight: 700; border-radius: 10px;">
            <i class="fa-solid fa-user-plus mr-1"></i> Registrar Tutor
        </button>
    </div>
</div>

<div class="card" style="background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius-lg); padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
        <h3 style="margin: 0; color: var(--primary); font-size: 1.05rem;"><i class="fa-solid fa-users mr-1"></i> Padrón de Tutores <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre tutores responsables"></i><span class="sgiel-tooltip-content">Un tutor puede tener múltiples infantes a cargo (1:N). Podés editar datos, enviar correo o abrir WhatsApp directo desde la nómina.</span></span></h3>
        <p style="margin: 0; font-size: 0.88rem; color: var(--text-muted);">Total de tutores encontrados: <strong><?= count($tutors) ?></strong></p>
    </div>
    <?php
    $tutActiveSort = ($orden ?? 'nombre') === 'dni' ? 'dni' : 'nombre';
    $tutActiveDir = strtolower((string)($dir ?? 'asc')) === 'desc' ? 'desc' : 'asc';
    $tutBuildSortUrl = static function (string $col) use ($dni, $tutActiveSort, $tutActiveDir): string {
        $nextDir = ($tutActiveSort === $col && $tutActiveDir === 'asc') ? 'desc' : 'asc';
        $q = [];
        if ($dni !== '') $q['dni'] = $dni;
        $q['orden'] = $col;
        $q['dir'] = $nextDir;
        return BASE_PATH . '/tutores/alta?' . http_build_query($q);
    };
    $tutSortIcon = static function (string $col) use ($tutActiveSort, $tutActiveDir): string {
        if ($tutActiveSort !== $col) {
            return '<i class="fa-solid fa-sort" style="opacity:0.65;font-size:0.75rem;" aria-hidden="true"></i>';
        }
        return $tutActiveDir === 'asc'
            ? '<i class="fa-solid fa-sort-up" style="color:var(--primary);font-size:0.82rem;" aria-hidden="true"></i>'
            : '<i class="fa-solid fa-sort-down" style="color:var(--primary);font-size:0.82rem;" aria-hidden="true"></i>';
    };
    ?>
    <div style="overflow-x: auto;">
    <table>
        <thead>
            <tr>
                <th aria-sort="<?= $tutActiveSort === 'dni' ? ($tutActiveDir === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
                    <a href="<?= escape($tutBuildSortUrl('dni')) ?>" style="color: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;" title="Ordenar por DNI">DNI <?= $tutSortIcon('dni') ?></a>
                </th>
                <th aria-sort="<?= $tutActiveSort === 'nombre' ? ($tutActiveDir === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
                    <a href="<?= escape($tutBuildSortUrl('nombre')) ?>" style="color: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;" title="Ordenar por Nombre">Nombre <?= $tutSortIcon('nombre') ?></a>
                </th>
                <th>Parentesco</th><th>WhatsApp</th><th>Correo</th><th>Domicilio</th><th>Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $tutorsMap = [];
        foreach ($tutors as $tutor):
            $tid = (int)$tutor['id_tutor'];
            $tutorsMap[$tid] = [
                'id' => $tid,
                'dni' => (string)$tutor['dni'],
                'nombre' => (string)$tutor['nombre'],
                'apellido' => (string)$tutor['apellido'],
                'parentesco' => (string)$tutor['parentesco'],
                'telefono_whatsapp' => (string)$tutor['telefono_whatsapp'],
                'email' => (string)($tutor['email'] ?? ''),
                'domicilio_barrio' => (string)$tutor['domicilio_barrio'],
            ];
        ?>
            <tr>
                <td><strong><?= escape($tutor['dni']) ?></strong></td>
                <td><?= escape($tutor['apellido'] . ', ' . $tutor['nombre']) ?></td>
                <td><span class="badge" style="background: var(--primary-light); color: var(--primary); font-weight: 600;"><?= escape($tutor['parentesco']) ?></span></td>
                <td><?= escape($tutor['telefono_whatsapp']) ?></td>
                <td><?= !empty($tutor['email']) ? escape((string)$tutor['email']) : '<span class="text-muted">—</span>' ?></td>
                <td><?= escape($tutor['domicilio_barrio']) ?></td>
                <td style="white-space: nowrap;">
                    <div style="display: inline-flex; gap: 0.3rem; align-items: center;">
                        <button type="button" class="btn btn-secondary btn-tutor-edit" data-tutor-id="<?= $tid ?>" style="margin: 0; padding: 0.3rem 0.65rem; font-size: 0.82rem;"><i class="fa-solid fa-pen-to-square mr-1"></i> Modificar</button>
                        <?php $waUrl = (!empty($tutor['telefono_whatsapp']) && class_exists('WhatsAppContact')) ? WhatsAppContact::url((string)$tutor['telefono_whatsapp']) : null; ?>
                        <?php if ($waUrl): ?>
                            <a href="<?= escape($waUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn" style="margin: 0; padding: 0.3rem 0.6rem; font-size: 0.8rem; background-color: #25D366; color: #ffffff; text-decoration: none; font-weight: 700;" title="Contactar por WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-secondary btn-tutor-mail" data-tutor-id="<?= $tid ?>" style="margin: 0; padding: 0.3rem 0.6rem; font-size: 0.8rem; color: #1E4D2B; border-color: #bbf7d0; background: #f0fdf4;" title="Enviar correo al tutor"><i class="fa-solid fa-envelope"></i></button>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($tutors)): ?>
            <tr><td colspan="7" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">No se registraron tutores con el DNI consultado.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<p id="dni-display-help">El DNI tiene 8 dígitos; los puntos son solo visuales.</p>
<script src="<?= escape(BASE_PATH) ?>/public/js/dni-display.js"></script>
<template id="tutor-create-tpl">
    <form id="modal-tutor-create-form" method="post" action="<?= escape(BASE_PATH) ?>/tutores/alta" data-reopen-create="<?= !empty($createError) ? '1' : '0' ?>">
        <?php if (!empty($createError)): ?><div class="alert alert-danger" role="alert"><?= escape($createError) ?></div><?php endif; ?>
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.85rem;">
            <label style="margin: 0; font-weight: 600;">DNI <input type="text" name="dni" data-dni-display aria-describedby="dni-display-help" value="<?= escape($createValues['dni'] ?? '') ?>" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="8 dígitos numéricos" required></label>
            <label style="margin: 0; font-weight: 600;">Nombre <input name="nombre" value="<?= escape($createValues['nombre'] ?? '') ?>" maxlength="80" placeholder="Ej: María" required></label>
            <label style="margin: 0; font-weight: 600;">Apellido <input name="apellido" value="<?= escape($createValues['apellido'] ?? '') ?>" maxlength="80" placeholder="Ej: González" required></label>
            <label style="margin: 0; font-weight: 600;">Parentesco <input name="parentesco" value="<?= escape($createValues['parentesco'] ?? '') ?>" maxlength="40" placeholder="Ej: Madre / Padre / Tutor Legal" required></label>
            <?php $phoneRegion = $createValues['telefono_region'] ?? 'AR'; $phoneHelpId = 'tutor-create-phone-help'; require dirname(__DIR__) . '/personnel/phone-country.php'; ?>
            <label style="margin: 0; font-weight: 600;">WhatsApp <input name="telefono_whatsapp" aria-describedby="tutor-create-phone-help" value="<?= escape($createValues['telefono_whatsapp'] ?? '') ?>" maxlength="25" required></label>
            <label style="margin: 0; font-weight: 600;">Correo electrónico (opcional) <input type="email" name="email" value="<?= escape($createValues['email'] ?? '') ?>" maxlength="120" placeholder="Ej: tutor@correo.com"></label>
            <label style="margin: 0; font-weight: 600;">Domicilio o barrio <input name="domicilio_barrio" value="<?= escape($createValues['domicilio_barrio'] ?? '') ?>" maxlength="150" placeholder="Ej: Barrio A-4, Manzana 12" required></label>
        </div>
    </form>
</template>

<?php $phoneRegion = 'AR'; $phoneHelpId = 'tutor-modal-phone-help'; ob_start(); require dirname(__DIR__) . '/personnel/phone-country.php'; $phoneCountryHtml = ob_get_clean(); ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var basePath = <?= json_encode(BASE_PATH, JSON_UNESCAPED_SLASHES) ?>;
    var csrfVal = <?= json_encode(csrfToken(), JSON_UNESCAPED_SLASHES) ?>;
    var tutorsMap = <?= json_encode($tutorsMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    var createBtn = document.getElementById('btn-open-tutor-create');
    var createTpl = document.getElementById('tutor-create-tpl');
    if (createBtn && createTpl) {
        createBtn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            window.SGIELModal.open({
                title: 'Registrar Tutor Responsable',
                subtitle: 'Alta de representante legal en el padrón',
                badge: 'Nuevo Tutor',
                size: 'lg',
                bodyHtml: createTpl.innerHTML,
                footerHtml: '<button type="submit" form="modal-tutor-create-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-save"></i> Registrar Tutor</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
            document.querySelectorAll('#modal-tutor-create-form [data-dni-display]').forEach(window.DniDisplay.attach);
        });
        if (createTpl.content.querySelector('[data-reopen-create="1"]')) createBtn.click();
    }

    document.querySelectorAll('.btn-tutor-edit').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var tid = btn.getAttribute('data-tutor-id');
            var t = tutorsMap[tid];
            if (!t) return;
            var bodyHtml =
                '<form id="modal-tutor-edit-form" method="post" action="' + esc(basePath) + '/tutores/editar">' +
                    '<input type="hidden" name="csrf" value="' + esc(csrfVal) + '">' +
                    '<input type="hidden" name="id" value="' + esc(t.id) + '">' +
                    '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:0.85rem;">' +
                        '<label style="margin:0;font-weight:600;">DNI <input type="text" name="dni" data-dni-display aria-describedby="dni-display-help" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" value="' + esc(t.dni) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Nombre <input type="text" name="nombre" maxlength="80" value="' + esc(t.nombre) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Apellido <input type="text" name="apellido" maxlength="80" value="' + esc(t.apellido) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Parentesco <input type="text" name="parentesco" maxlength="40" value="' + esc(t.parentesco) + '" required></label>' +
                        <?= json_encode($phoneCountryHtml, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> +
                        '<label style="margin:0;font-weight:600;">WhatsApp <input type="text" name="telefono_whatsapp" aria-describedby="tutor-modal-phone-help" maxlength="25" value="' + esc(t.telefono_whatsapp) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Correo electrónico (opcional) <input type="email" name="email" maxlength="120" value="' + esc(t.email || '') + '" placeholder="tutor@correo.com"></label>' +
                        '<label style="margin:0;font-weight:600;">Domicilio o barrio <input type="text" name="domicilio_barrio" maxlength="150" value="' + esc(t.domicilio_barrio) + '" required></label>' +
                    '</div>' +
                '</form>';
            window.SGIELModal.open({
                title: 'Modificar Tutor — ' + t.apellido + ', ' + t.nombre,
                subtitle: 'Actualización de datos de contacto y domicilio',
                badge: 'Edición',
                size: 'lg',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="submit" form="modal-tutor-edit-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-floppy-disk"></i> Guardar Cambios</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
            document.querySelectorAll('#modal-tutor-edit-form [data-dni-display]').forEach(window.DniDisplay.attach);
        });
    });

    document.querySelectorAll('.btn-tutor-mail').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!window.SgielUI || !window.SgielUI.openTutorEmailModal) return;
            var tid = btn.getAttribute('data-tutor-id');
            var t = tutorsMap[tid];
            if (!t) return;
            window.SgielUI.openTutorEmailModal({
                formId: 'modal-tutor-mail-form',
                actionUrl: basePath + '/tutores/notificar-correo',
                csrf: csrfVal,
                idTutor: t.id,
                returnTo: '/tutores/alta',
                tutorName: t.apellido + ', ' + t.nombre,
                tutorEmail: t.email || '',
                title: 'Enviar Correo — ' + t.apellido + ', ' + t.nombre,
                subtitle: 'Notificación institucional a tutor responsable',
                defaultSubject: 'Comunicación institucional — Jardín Maternal Rayito de Luz',
                rows: 4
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
