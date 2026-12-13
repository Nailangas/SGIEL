<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php') && function_exists('currentUser') && (bool)currentUser();
if ($hasLayout) {
    $pageHeading = 'Modificar Tutor Responsable';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modificar tutor — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script>
</head>
<body class="operational-shell">
<?php if (is_file(__DIR__ . '/../layout/particles.php')) require __DIR__ . '/../layout/particles.php'; ?>
<main>
<?php } ?>
<div class="card" style="max-width: 600px; margin: 1.25rem auto; border: 1.5px solid var(--border); border-top: 5px solid var(--primary); border-radius: var(--radius-lg); padding: 2rem 2.25rem; box-shadow: var(--shadow); background: var(--surface);">
    <h1 style="color: var(--primary); font-size: 1.45rem; font-weight: 800; margin-top: 0;">Modificar tutor responsable <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre edición de tutor"></i><span class="sgiel-tooltip-content">Los cambios se reflejan en todos los infantes vinculados a este tutor y quedan registrados en auditoría.</span></span></h1>
    <nav style="margin-bottom: 1.5rem;"><a href="<?= escape(BASE_PATH) ?>/tutores/alta" class="btn btn-secondary" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;"><i class="fa-solid fa-arrow-left mr-1"></i> Tutores</a></nav>
    <?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?= escape($error) ?></div><?php endif; ?>
    <p id="dni-display-help">El DNI tiene 8 dígitos; los puntos son solo visuales.</p>
    <script src="<?= escape(BASE_PATH) ?>/public/js/dni-display.js"></script>
    <form method="post" action="<?= escape(BASE_PATH) ?>/tutores/editar">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= escape((string) $row['id_tutor']) ?>">
        <div style="display: flex; flex-direction: column; gap: 1rem; margin-bottom: 1.5rem;">
        <?php $phoneRegion = $formData['telefono_region'] ?? 'AR'; $phoneHelpId = 'tutor-edit-phone-help'; require dirname(__DIR__) . '/personnel/phone-country.php'; ?>
        <?php foreach (['dni' => ['DNI', 8], 'nombre' => ['Nombre', 80], 'apellido' => ['Apellido', 80], 'parentesco' => ['Parentesco', 40], 'telefono_whatsapp' => ['WhatsApp', 25], 'domicilio_barrio' => ['Domicilio o barrio', 150]] as $field => [$label, $max]): ?>
            <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);"><?= escape($label) ?> <input type="text" <?= $field === 'dni' ? 'data-dni-display aria-describedby="dni-display-help" inputmode="numeric" pattern="[0-9]{8}" minlength="8" title="El DNI debe contener exactamente 8 dígitos."' : '' ?> name="<?= escape($field) ?>" <?= $field === 'telefono_whatsapp' ? 'aria-describedby="tutor-edit-phone-help"' : '' ?> maxlength="<?= $max ?>" value="<?= escape(isset($formData) ? $formData[$field] : $row[$field]) ?>" required style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background-color: var(--surface); color: var(--text);"></label>
        <?php endforeach; ?>
        <?php if (array_key_exists('email', $row)): ?>
            <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Correo electrónico (opcional) <input type="email" name="email" maxlength="120" value="<?= escape(isset($formData) ? $formData['email'] : (string)($row['email'] ?? '')) ?>" placeholder="tutor@correo.com" style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background-color: var(--surface); color: var(--text);"></label>
        <?php endif; ?>
        </div>
        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
            <button class="btn btn-accent" style="flex: 1 1 200px; padding: 0.75rem; font-size: 1rem; font-weight: 700; margin: 0;">Guardar</button>
            <a href="<?= escape(BASE_PATH) ?>/tutores/alta" class="btn btn-secondary" style="margin: 0; padding: 0.75rem 1.2rem; display: inline-flex; align-items: center; justify-content: center;">Cancelar</a>
        </div>
    </form>
</div>
<?php if ($hasLayout): require dirname(__DIR__) . '/layout/footer.php'; else: ?></main></body></html><?php endif; ?>
