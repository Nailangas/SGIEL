<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Gestión y Registro de Tutores Responsables (CU-19)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gestión y Registro de Tutores Responsables (CU-19) — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
<h1>Gestión y Registro de Tutores Responsables (CU-19)</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>

<div style="margin-bottom: 1rem;">
    <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn btn-secondary">&larr; Padrón de Infantes</a>
</div>

    <form method="get" action="<?= escape(BASE_PATH) ?>/tutores/alta">
        <label>Buscar por DNI <input type="text" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." value="<?= escape($dni) ?>"></label>
        <button type="submit">Buscar</button>
    </form>
    <p>Total de tutores encontrados: <?= count($tutors) ?></p>
    <table>
        <thead>
            <tr><th>DNI</th><th>Nombre</th><th>Parentesco</th><th>WhatsApp</th><th>Domicilio</th><th>Acciones</th></tr>
        </thead>
        <tbody>
        <?php foreach ($tutors as $tutor): ?>
            <tr>
                <td><?= escape($tutor['dni']) ?></td>
                <td><?= escape($tutor['apellido'] . ', ' . $tutor['nombre']) ?></td>
                <td><?= escape($tutor['parentesco']) ?></td>
                <td><?= escape($tutor['telefono_whatsapp']) ?></td>
                <td><?= escape($tutor['domicilio_barrio']) ?></td>
                <td><a href="<?= escape(BASE_PATH) ?>/tutores/editar?id=<?= escape((string) $tutor['id_tutor']) ?>">Modificar</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <h2><i class="fa-solid fa-user-plus mr-1"></i> Registrar tutor responsable</h2>
    <form method="post" action="<?= escape(BASE_PATH) ?>/tutores/alta">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
        <label>DNI <input type="text" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." required></label>
        <label>Nombre <input name="nombre" maxlength="80" required></label>
        <label>Apellido <input name="apellido" maxlength="80" required></label>
        <label>Parentesco <input name="parentesco" maxlength="40" required></label>
        <label>WhatsApp <input name="telefono_whatsapp" maxlength="25" required></label>
        <label>Domicilio o barrio <input name="domicilio_barrio" maxlength="150" required></label>
        </div>
        <button type="submit" class="btn btn-accent"><i class="fa-solid fa-save mr-1"></i> Registrar Tutor</button>
    </form>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
