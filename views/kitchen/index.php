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

    <form method="get" action="<?= escape(BASE_PATH) ?>/comedor" style="margin-bottom: 20px;">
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
            <div>MENÚS ESPECIALES (ALERGIAS)</div>
            <div class="k-num"><?= (int)$orden['raciones_especiales'] ?></div>
            <div>dietas sustitutas requeridas</div>
        </div>
    </div>

    <h2>Alertas Bromatológicas y Dietas Sustitutas Nominales</h2>

    <?php if (empty($orden['alertas_dieta'])): ?>
        <p><em>No se registran infantes con requerimientos dietarios especiales entre los presentes del turno.</em></p>
    <?php else: ?>
        <?php foreach ($orden['alertas_dieta'] as $al): ?>
            <div class="allergy-alert">
                <strong><?= escape($al['infante']) ?></strong> (<?= escape($al['salita']) ?>) —
                <span style="color: #900; font-weight: bold;">ALÉRGENO PROHIBIDO: <?= escape($al['alergeno']) ?></span> |
                <span style="color: #27ae60; font-weight: bold;">DIETA SUSTITUTA: <?= escape($al['dieta_sustituta']) ?></span>
                <span style="font-size: 0.85em; color: #555;">[Severidad: <?= escape($al['gravedad']) ?>]</span>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
