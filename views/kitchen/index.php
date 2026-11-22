<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Tablero de Raciones y Alertas de Comedor (CU-36)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tablero de Comedor y Raciones — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <style>
        .k-metrics { display: flex; gap: 20px; margin-bottom: 30px; }
        .k-card { flex: 1; padding: 20px; border-radius: 8px; text-align: center; color: white; }
        .k-num { font-size: 2.5em; font-weight: bold; margin: 5px 0; }
        .card-green { background: #1E4D2B; }
        .card-blue { background: #2C3E50; }
        .card-orange { background: #4A235A; }
        .allergy-alert { border-left: 6px solid #4A235A; background: #fadbd8; padding: 12px; margin-bottom: 10px; border-radius: 4px; }
    </style>
</head>
<body>
<main>
    <h1>Tablero de Raciones y Alertas de Comedor (CU-36)</h1>
    <nav>
        <a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/asistencia">Toma de Asistencia</a>
    </nav>
<?php } ?>

<style>
    .k-diet-alert { background: #fff; color: #222; border: 2px solid #444; border-left-width: 6px; padding: 16px; margin-bottom: 12px; border-radius: 4px; overflow-wrap: anywhere; }
    .k-diet-alert .k-diet-person { display: block; font-size: 1.1rem; margin-bottom: 10px; }
    .k-diet-alert .k-diet-label { display: block; font-weight: bold; }
    .k-diet-alert .k-diet-restriction { display: block; font-size: 1.35rem; line-height: 1.4; margin: 4px 0 10px; }
    .k-diet-alert .k-diet-substitute { display: block; font-weight: bold; margin-bottom: 8px; }
    .k-diet-alert .k-diet-severity { display: block; font-size: 0.9rem; }
    @media print {
        .k-diet-alert { background: #fff; color: #000; border-color: #000; break-inside: avoid; page-break-inside: avoid; }
    }
</style>

<div style="display: flex; justify-content: flex-end; margin-bottom: 1rem;">
    <button type="button" onclick="window.print()" class="btn btn-secondary no-print" style="margin: 0; padding: 0.4rem 0.9rem; font-size: 0.85rem;"><i class="fa-solid fa-print mr-1"></i> Imprimir / Guardar en PDF A4</button>
</div>

    <?php if (!empty($error)): ?>
        <div style="padding: 10px; margin-bottom: 15px; background: #fadbd8; color: #78281f; border-left: 5px solid #e74c3c; border-radius: 4px;">
            <?= escape($error) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div style="padding: 10px; margin-bottom: 15px; background: #d4efdf; color: #145a32; border-left: 5px solid #1E4D2B; border-radius: 4px;">
            <?= escape($success) ?>
        </div>
    <?php endif; ?>

    <div class="card" style="background: var(--surface); border: 1px solid var(--border); border-top: 5px solid #1E4D2B; border-radius: var(--radius-lg); padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow);">
        <form method="get" action="<?= escape(BASE_PATH) ?>/comedor" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap; margin-bottom: 1rem;">
            <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 700; font-size: 0.88rem; color: var(--text);">Fecha:
                <input type="date" name="fecha" value="<?= escape($date) ?>" required style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: 10px; font-size: 0.95rem; background: var(--surface); color: var(--text);">
            </label>
            <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 700; font-size: 0.88rem; color: var(--text);">Turno:
                <select name="turno" style="padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: 10px; font-size: 0.95rem; background: var(--surface); color: var(--text);">
                    <option value="Manana" <?= $shift === 'Manana' ? 'selected' : '' ?>>Mañana</option>
                    <option value="Tarde" <?= $shift === 'Tarde' ? 'selected' : '' ?>>Tarde</option>
                </select>
            </label>
            <button type="submit" class="btn btn-primary" style="background-color: #1E4D2B; color: #ffffff; padding: 0.65rem 1.35rem; border: none; border-radius: 12px; font-weight: 700; cursor: pointer;"><i class="fa-solid fa-magnifying-glass mr-1"></i> Consultar Raciones</button>
        </form>

        <form method="post" action="<?= escape(BASE_PATH) ?>/comedor/emitir" style="margin: 0;">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <input type="hidden" name="fecha" value="<?= escape($date) ?>">
            <input type="hidden" name="turno" value="<?= escape($shift) ?>">
            <button type="submit" class="btn btn-accent" style="background-color: #4A235A; color: #ffffff; padding: 0.65rem 1.5rem; border: none; border-radius: 12px; font-weight: 700; cursor: pointer;"><i class="fa-solid fa-utensils mr-1"></i> Emitir Orden de Comedor</button>
        </form>
    </div>

    <div style="background: var(--surface-alt); border: 1px solid var(--border); border-left: 5px solid #1E4D2B; padding: 0.85rem 1.25rem; border-radius: var(--radius-lg); margin-bottom: 1.5rem; font-size: 0.88rem; color: var(--text-muted); box-shadow: var(--shadow);">
        <p style="margin: 0;"><em><i class="fa-solid fa-shield-halved mr-1" style="color: #1E4D2B;"></i> En cumplimiento de la Ley N° 25.326 de Protección de Datos Personales, el personal de cocina visualiza únicamente las restricciones alimentarias y la dieta sustituta, sin acceso al historial clínico del menor.</em></p>
    </div>

    <div class="k-metrics">
        <div class="k-card card-green">
            <div style="font-weight: 700; font-size: 0.82rem; letter-spacing: 0.05em; text-transform: uppercase;">TOTAL INFANTES PRESENTES</div>
            <div class="k-num"><?= (int)$orden['total_presentes'] ?></div>
            <div style="font-size: 0.8rem; opacity: 0.9;">asistencias relevadas</div>
        </div>
        <div class="k-card card-blue">
            <div style="font-weight: 700; font-size: 0.82rem; letter-spacing: 0.05em; text-transform: uppercase;">MENÚS ESTÁNDAR / COMUNES</div>
            <div class="k-num"><?= (int)$orden['raciones_estandar'] ?></div>
            <div style="font-size: 0.8rem; opacity: 0.9;">raciones generales</div>
        </div>
        <div class="k-card card-orange">
            <div style="font-weight: 700; font-size: 0.82rem; letter-spacing: 0.05em; text-transform: uppercase;">MENÚS ESPECIALES</div>
            <div class="k-num"><?= (int)$orden['raciones_especiales'] ?></div>
            <div style="font-size: 0.8rem; opacity: 0.9;">dietas sustitutas requeridas</div>
        </div>
    </div>

    <div class="card" style="background: var(--surface); border: 1px solid var(--border); border-top: 5px solid #4A235A; border-radius: var(--radius-lg); padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow);">
        <h2 style="font-weight: 800; font-size: 1.35rem; margin-top: 0; color: #4A235A;"><i class="fa-solid fa-triangle-exclamation mr-1 text-amber-500"></i> Restricciones alimentarias y dietas indicadas</h2>

    <?php if (empty($orden['alertas_dieta'])): ?>
        <p style="color: var(--text-muted); margin: 0;"><em>No se registran infantes con requerimientos dietarios especiales entre los presentes del turno.</em></p>
    <?php else: ?>
        <?php foreach ($orden['alertas_dieta'] as $al): ?>
            <div class="allergy-alert k-diet-alert">
                <span class="k-diet-person"><strong><?= escape($al['infante']) ?></strong> (<?= escape($al['salita']) ?>)</span>
                <span class="k-diet-label">RESTRICCIÓN ALIMENTARIA REGISTRADA</span>
                <strong class="k-diet-restriction"><?= escape($al['alergeno']) ?></strong>
                <span class="k-diet-substitute">DIETA SUSTITUTA: <?= escape($al['dieta_sustituta']) ?></span>
                <span class="k-diet-severity">[Severidad: <?= escape($al['gravedad']) ?>]</span>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    </div>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main>
</body>
</html>
<?php endif; ?>
