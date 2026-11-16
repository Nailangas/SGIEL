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
        .card-green { background: #27ae60; }
        .card-blue { background: #2980b9; }
        .card-orange { background: #e67e22; }
        .allergy-alert { border-left: 6px solid #c0392b; background: #fadbd8; padding: 12px; margin-bottom: 10px; border-radius: 4px; }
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
        <div style="padding: 10px; margin-bottom: 15px; background: #d4efdf; color: #145a32; border-left: 5px solid #27ae60; border-radius: 4px;">
            <?= escape($success) ?>
        </div>
    <?php endif; ?>

    <form method="get" action="<?= escape(BASE_PATH) ?>/comedor" style="margin-bottom: 10px;">
        <label>Fecha:
            <input type="date" name="fecha" value="<?= escape($date) ?>" required>
        </label>
        <label>Turno:
            <select name="turno">
                <option value="Manana" <?= $shift === 'Manana' ? 'selected' : '' ?>>Mañana</option>
                <option value="Tarde" <?= $shift === 'Tarde' ? 'selected' : '' ?>>Tarde</option>
            </select>
        </label>
        <button type="submit">Consultar Raciones</button>
    </form>

    <form method="post" action="<?= escape(BASE_PATH) ?>/comedor/emitir" style="margin-bottom: 20px;">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="fecha" value="<?= escape($date) ?>">
        <input type="hidden" name="turno" value="<?= escape($shift) ?>">
        <button type="submit">Emitir Orden de Comedor</button>
    </form>

    <p><em>En cumplimiento de la Ley N° 25.326 de Protección de Datos Personales, el personal de cocina visualiza únicamente las restricciones alimentarias y la dieta sustituta, sin acceso al historial clínico del menor.</em></p>

    <div class="k-metrics">
        <div class="k-card card-green">
            <div>TOTAL INFANTES PRESENTES</div>
            <div class="k-num"><?= (int)$orden['total_presentes'] ?></div>
            <div>asistencias relevadas</div>
        </div>
        <div class="k-card card-blue">
            <div>MENÚS ESTÁNDAR / COMUNES</div>
            <div class="k-num"><?= (int)$orden['raciones_estandar'] ?></div>
            <div>raciones generales</div>
        </div>
        <div class="k-card card-orange">
            <div>MENÚS ESPECIALES</div>
            <div class="k-num"><?= (int)$orden['raciones_especiales'] ?></div>
            <div>dietas sustitutas requeridas</div>
        </div>
    </div>

    <h2>Restricciones alimentarias y dietas indicadas</h2>

    <?php if (empty($orden['alertas_dieta'])): ?>
        <p><em>No se registran infantes con requerimientos dietarios especiales entre los presentes del turno.</em></p>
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

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main>
</body>
</html>
<?php endif; ?>
