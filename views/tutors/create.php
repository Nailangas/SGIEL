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

<div style="margin-bottom: 1rem; display: flex; gap: 0.5rem; align-items: center;">
    <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn btn-secondary"><i class="fa-solid fa-arrow-left mr-1"></i> Padrón de Infantes</a>
</div>

<div class="card" style="background: var(--surface); border: 1.5px solid var(--border); border-top: 4px solid var(--primary); border-radius: var(--radius-lg); padding: 1.25rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm);">
    <h3 style="margin: 0 0 0.75rem; color: var(--primary); font-size: 1.05rem;"><i class="fa-solid fa-magnifying-glass mr-1"></i> Buscar Tutores Registrados</h3>
    <form method="get" action="<?= escape(BASE_PATH) ?>/tutores/alta" style="display: flex; gap: 0.75rem; align-items: flex-end; flex-wrap: wrap;">
        <label style="flex: 1; min-width: 200px; margin: 0;">Buscar por DNI <input type="text" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." value="<?= escape($dni) ?>" placeholder="8 dígitos sin puntos" style="width: 100%; margin-top: 0.25rem;"></label>
        <button type="submit" class="btn btn-primary" style="background-color: var(--primary); color: #fff; padding: 0.55rem 1.25rem;"><i class="fa-solid fa-search mr-1"></i> Buscar</button>
        <?php if ($dni !== ''): ?><a href="<?= escape(BASE_PATH) ?>/tutores/alta" class="btn btn-secondary" style="padding: 0.55rem 1rem;">Limpiar</a><?php endif; ?>
    </form>
</div>

<div class="card" style="background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius-lg); padding: 1.25rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
        <h3 style="margin: 0; color: var(--primary); font-size: 1.05rem;"><i class="fa-solid fa-users mr-1"></i> Padrón de Tutores</h3>
        <p style="margin: 0; font-size: 0.88rem; color: var(--text-muted);">Total de tutores encontrados: <strong><?= count($tutors) ?></strong></p>
    </div>
    <div style="overflow-x: auto;">
    <table>
        <thead>
            <tr><th>DNI</th><th>Nombre</th><th>Parentesco</th><th>WhatsApp</th><th>Domicilio</th><th>Acciones</th></tr>
        </thead>
        <tbody>
        <?php foreach ($tutors as $tutor): ?>
            <tr>
                <td><strong><?= escape($tutor['dni']) ?></strong></td>
                <td><?= escape($tutor['apellido'] . ', ' . $tutor['nombre']) ?></td>
                <td><span class="badge" style="background: var(--primary-light); color: var(--primary); font-weight: 600;"><?= escape($tutor['parentesco']) ?></span></td>
                <td><?= escape($tutor['telefono_whatsapp']) ?></td>
                <td><?= escape($tutor['domicilio_barrio']) ?></td>
                <td><a href="<?= escape(BASE_PATH) ?>/tutores/editar?id=<?= escape((string) $tutor['id_tutor']) ?>" class="btn btn-secondary" style="padding: 0.25rem 0.6rem; font-size: 0.82rem;"><i class="fa-solid fa-pen-to-square mr-1"></i> Modificar</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($tutors)): ?>
            <tr><td colspan="6" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">No se registraron tutores con el DNI consultado.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<div class="card" style="background: var(--surface); border: 1.5px solid var(--border); border-top: 4px solid var(--accent); border-radius: var(--radius-lg); padding: 1.5rem; box-shadow: var(--shadow-sm);">
    <h2 style="color: var(--accent); margin: 0 0 1rem; font-size: 1.25rem;"><i class="fa-solid fa-user-plus mr-1"></i> Registrar tutor responsable</h2>
    <form method="post" action="<?= escape(BASE_PATH) ?>/tutores/alta">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
        <label>DNI <input type="text" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="8 dígitos numéricos" required style="width: 100%; margin-top: 0.25rem;"></label>
        <label>Nombre <input name="nombre" maxlength="80" placeholder="Ej: María" required style="width: 100%; margin-top: 0.25rem;"></label>
        <label>Apellido <input name="apellido" maxlength="80" placeholder="Ej: González" required style="width: 100%; margin-top: 0.25rem;"></label>
        <label>Parentesco <input name="parentesco" maxlength="40" placeholder="Ej: Madre / Padre / Tutor Legal" required style="width: 100%; margin-top: 0.25rem;"></label>
        <label>WhatsApp <input name="telefono_whatsapp" maxlength="25" placeholder="Ej: +5493764123456" required style="width: 100%; margin-top: 0.25rem;"></label>
        <label>Domicilio o barrio <input name="domicilio_barrio" maxlength="150" placeholder="Ej: Barrio A-4, Manzana 12" required style="width: 100%; margin-top: 0.25rem;"></label>
        </div>
        <button type="submit" class="btn btn-accent" style="background-color: var(--accent); color: #ffffff; padding: 0.65rem 1.5rem; font-weight: 700; border: none; border-radius: var(--radius); cursor: pointer;"><i class="fa-solid fa-save mr-1"></i> Registrar Tutor</button>
    </form>
</div>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
