<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php') && function_exists('currentUser') && (bool)currentUser();
if ($hasLayout) {
    $pageHeading = 'Matricular Infante en Salita';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Matricular Infante — SGIEL</title>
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
    <h1 style="color: var(--primary); font-size: 1.4rem; font-weight: 800; margin: 0 0 0.75rem; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-id-card" style="color: var(--primary);"></i> Matricular Infante en Salita <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre matriculación"></i><span class="sgiel-tooltip-content">Asigna una matrícula vigente en una salita con cupo disponible para el ciclo lectivo seleccionado.</span></span></h1>
    <?php if (!$hasLayout): ?>
    <nav style="display: flex; gap: 0.5rem; margin-bottom: 1.5rem;">
        <a href="<?= escape(BASE_PATH) ?>/" class="btn btn-secondary" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;"><i class="fa-solid fa-home mr-1"></i> Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn btn-secondary" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;"><i class="fa-solid fa-child mr-1"></i> Padrón de Infantes</a>
    </nav>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p role="alert" style="background: var(--danger-bg); color: var(--danger-text); padding: 0.75rem 1rem; border-radius: var(--radius); margin-bottom: 1rem; border: 1px solid var(--danger);"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <p role="status" class="alert alert-success" style="margin-bottom: 1rem;"><?= escape((string)$success) ?></p>
    <?php endif; ?>

    <?php if ($infante): ?>
        <h2 style="color: var(--accent); font-size: 1.15rem; margin: 0 0 1rem;">Infante: <?= escape($infante['apellido'] . ', ' . $infante['nombre']) ?> (DNI <?= escape($infante['dni']) ?>)</h2>
        <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/matricular">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <input type="hidden" name="id_infante" value="<?= (int)$infante['id_infante'] ?>">

            <div style="display: flex; flex-direction: column; gap: 1rem; margin-bottom: 1.25rem;">
            <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Ciclo Lectivo:
                <input type="number" name="ciclo_lectivo" value="<?= (int)$currentYear ?>" min="2020" max="2035" required style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background: var(--surface); color: var(--text);">
            </label>

            <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Salita o Taller:
                <select name="id_espacio" required style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background-color: var(--surface); color: var(--text);">
                    <option value="">Seleccione salita...</option>
                    <?php foreach ($spaces as $s): ?>
                        <option value="<?= (int)$s['id_espacio'] ?>" <?= ((int)($selectedSpaceId ?? 0) === (int)$s['id_espacio']) ? 'selected' : '' ?>>
                            <?= escape($s['nombre_espacio']) ?> — <?= escape(match ($s['turno'] ?? null) { 'Manana' => 'Mañana', 'Tarde' => 'Tarde', default => 'Turno no disponible' }) ?> (Vacantes libres: <?= (int)$s['cupo_disponible'] ?> de <?= (int)$s['cupo_maximo'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            </div>

            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                <button type="submit" class="btn btn-accent" style="flex: 1 1 220px; padding: 0.75rem 1rem; font-weight: 700; margin: 0;">
                    Confirmar Matrícula Oficial
                </button>
                <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int)$infante['id_infante'] ?>" class="btn btn-secondary" style="margin: 0; padding: 0.75rem 1rem; display: inline-flex; align-items: center; justify-content: center;">
                    Cancelar
                </a>
            </div>
        </form>
    <?php else: ?>
        <p>Seleccione un menor desde el <a href="<?= escape(BASE_PATH) ?>/infantes">Padrón de Infantes</a> para iniciar la matriculación.</p>
    <?php endif; ?>
</div>
<?php if ($hasLayout): require dirname(__DIR__) . '/layout/footer.php'; else: ?></main></body></html><?php endif; ?>
