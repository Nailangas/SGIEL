<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Memoria Anual con IA — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <style>
        .metrics-bar { display: flex; gap: 15px; margin-bottom: 25px; }
        .metric-item { flex: 1; background: #eef2f7; padding: 15px; border-radius: 6px; text-align: center; }
        .metric-val { font-size: 1.8em; font-weight: bold; color: #2c3e50; }
        .report-textarea { width: 100%; min-height: 280px; font-family: monospace; font-size: 1.05em; padding: 12px; box-sizing: border-box; }
        .status-badge { display: inline-block; padding: 4px 10px; border-radius: 4px; font-weight: bold; }
        .badge-draft { background: #fff3cd; color: #856404; }
        .badge-approved { background: #d4edda; color: #155724; }
    </style>
</head>
<body>
<main>
    <h1>Memoria Anual con IA Local (CU-42 y CU-43)</h1>
    <nav>
        <a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/personal">Personal</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes">Infantes</a>
    </nav>

    <?php if ($error !== ''): ?><p role="alert" style="color: red;"><?= escape($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p role="status" style="color: green; font-weight: bold;"><?= escape($success) ?></p><?php endif; ?>

    <form method="get" action="<?= escape(BASE_PATH) ?>/memoria-anual">
        <label>Ejercicio / Año:
            <input type="number" name="anio" value="<?= (int)$year ?>" min="2020" max="2035" required>
        </label>
        <button type="submit">Consultar Ejercicio</button>
    </form>

    <h2>Métricas Cuantitativas del Período <?= (int)$year ?></h2>
    <div class="metrics-bar">
        <div class="metric-item">
            <div>NIÑOS ATENDIDOS</div>
            <div class="metric-val"><?= (int)$metrics['infantes_matriculados'] ?></div>
        </div>
        <div class="metric-item">
            <div>HORAS VOLUNTARIADO</div>
            <div class="metric-val"><?= number_format($metrics['horas_voluntarias'], 1) ?> hs</div>
        </div>
        <div class="metric-item">
            <div>RACIONES COMEDOR</div>
            <div class="metric-val"><?= (int)$metrics['raciones_comedor'] ?></div>
        </div>
        <div class="metric-item">
            <div>DIETAS ESPECIALES</div>
            <div class="metric-val"><?= (int)$metrics['raciones_especiales'] ?></div>
        </div>
    </div>

    <?php if (!$report || $report['estado_documento'] === 'Borrador Preliminar'): ?>
        <h2>Generar Borrador Asistido por IA (CU-42)</h2>
        <form method="post" action="<?= escape(BASE_PATH) ?>/memoria-anual/generar" style="margin-bottom: 20px;">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <input type="hidden" name="anio" value="<?= (int)$year ?>">
            <button type="submit" style="padding: 10px 18px; background: #2980b9; color: white;">
                <?= $report ? 'Regenerar Borrador con Ollama' : 'Generar Borrador Preliminar con Ollama' ?>
            </button>
        </form>
    <?php endif; ?>

    <?php if ($report): ?>
        <h2>Revisión Humana y Aprobación Oficial (Human-in-the-Loop — CU-43)</h2>
        <p>
            Estado del documento:
            <span class="status-badge <?= $report['estado_documento'] === 'Aprobado Oficial' ? 'badge-approved' : 'badge-draft' ?>">
                <?= escape($report['estado_documento']) ?>
            </span>
            <?php if ($report['estado_documento'] === 'Aprobado Oficial'): ?>
                <br><em>Aprobado el <?= escape($report['fecha_hora_aprobacion']) ?> por Dirección.</em>
                <a href="<?= escape(BASE_PATH . '/memoria-anual/pdf?anio=' . (int)$year) ?>" style="margin-left: 15px; font-weight: bold;">
                    📥 Descargar Memoria Oficial en PDF Foliado
                </a>
            <?php endif; ?>
        </p>

        <?php if ($report['estado_documento'] !== 'Aprobado Oficial'): ?>
            <form method="post" action="<?= escape(BASE_PATH) ?>/memoria-anual/aprobar">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <input type="hidden" name="anio" value="<?= (int)$year ?>">
                <label>Texto de la Memoria (Edición y Corrección Manual de la Directora):
                    <textarea name="texto_final" class="report-textarea"><?= escape($report['texto_final_editado'] ?: $report['borrador_generado_ollama']) ?></textarea>
                </label>
                <label style="display: block; margin-top: 12px;">
                    <input type="checkbox" name="declaracion_revision_humana" value="1" required>
                    Declaro bajo juramento que revisé y validé humanamente el contenido de esta memoria antes de aprobar su exportación definitiva a PDF.
                </label>
                <button type="submit" style="padding: 12px 20px; background: #27ae60; color: white; margin-top: 10px; font-weight: bold;">
                    Aprobar Oficialmente y Sellar Memoria Anual
                </button>
            </form>
        <?php else: ?>
            <div style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 6px; white-space: pre-wrap;">
                <?= escape($report['texto_final_editado']) ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
