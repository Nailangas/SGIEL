<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Memoria Anual con IA Local (CU-42 y CU-43)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Memoria Anual con IA Local (CU-42 y CU-43) — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
<h1>Memoria Anual con IA Local (CU-42 y CU-43)</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>

    <?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p class="alert alert-success"><?= escape($success) ?></p><?php endif; ?>

    <form method="get" action="<?= escape(BASE_PATH) ?>/memoria-anual">
        <label>Ejercicio / Año:
            <input type="number" name="anio" value="<?= (int)$year ?>" min="2020" max="2035" required>
        </label>
        <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-calendar-days mr-1"></i> Consultar Ejercicio</button>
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

        <?php if ($report['estado_documento'] === 'Descartado'): ?>
            <p>Descartado el <?= escape((string)$report['fecha_hora_descarte']) ?> por el usuario responsable #<?= (int)$report['descartado_por_directora'] ?>.</p>
            <p>Motivo: <?= escape((string)$report['motivo_descarte']) ?></p>
            <p>El documento se conserva. No puede regenerarse ni aprobarse; una nueva generación requiere una decisión funcional futura.</p>
            <div style="white-space: pre-wrap;"><?= escape($report['texto_final_editado'] ?: $report['borrador_generado_ollama']) ?></div>
        <?php elseif ($report['estado_documento'] !== 'Aprobado Oficial'): ?>
            <?php if ($report['estado_documento'] === 'Borrador Preliminar' && $canDiscard): ?>
                <form method="post" action="<?= escape(BASE_PATH) ?>/memoria-anual/guardar">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="anio" value="<?= (int)$year ?>">
                    <input type="hidden" name="id_memoria" value="<?= (int)$report['id_memoria'] ?>">
                    <input type="hidden" name="snapshot" value="<?= escape(AnnualReportAI::discardSnapshot($report)) ?>">
                    <label>Edición del borrador sin aprobación:
                        <textarea name="texto_final" class="report-textarea watermark-ia" style="min-height: 260px; font-family: monospace;" required><?= escape($report['texto_final_editado'] ?: $report['borrador_generado_ollama']) ?></textarea>
                    </label>
                    <button type="submit" class="btn btn-secondary">Guardar Borrador (CU-53)</button>
                    <p>Guarda sin aprobar y sin declaración jurada. Después de guardar, revisá el texto recargado en el formulario de aprobación independiente.</p>
                </form>
            <?php endif; ?>
            <form method="post" action="<?= escape(BASE_PATH) ?>/memoria-anual/aprobar">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <input type="hidden" name="anio" value="<?= (int)$year ?>">
                <label>Texto de la Memoria (Edición y Corrección Manual de la Directora):
                    <textarea name="texto_final" class="report-textarea watermark-ia" style="min-height: 260px; font-family: monospace;"><?= escape($report['texto_final_editado'] ?: $report['borrador_generado_ollama']) ?></textarea>
                </label>
                <label style="display: block; margin-top: 12px; font-weight: 600; color: var(--accent);">
                    <input type="checkbox" name="declaracion_revision_humana" value="1" required>
                    Declaro bajo juramento que revisé y validé humanamente el contenido de esta memoria antes de aprobar su exportación definitiva a PDF.
                </label>
                <button type="submit" class="btn btn-accent" style="padding: 12px 24px; margin-top: 10px; font-weight: bold;">
                    <i class="fa-solid fa-stamp mr-1"></i> Aprobar Oficialmente y Sellar Memoria Anual
                </button>
            </form>
            <?php if ($report['estado_documento'] === 'Borrador Preliminar' && $canDiscard): ?>
                <form method="post" action="<?= escape(BASE_PATH) ?>/memoria-anual/descartar">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="anio" value="<?= (int)$year ?>">
                    <input type="hidden" name="id_memoria" value="<?= (int)$report['id_memoria'] ?>">
                    <input type="hidden" name="snapshot" value="<?= escape(AnnualReportAI::discardSnapshot($report)) ?>">
                    <label>Motivo del descarte (obligatorio, hasta 255 caracteres):
                        <textarea name="motivo" maxlength="255" required></textarea>
                    </label>
                    <p>Se conserva el contenido almacenado, no las correcciones sin aprobar de este formulario. No podrá regenerarse ni aprobarse el descartado.</p>
                    <button type="submit" class="btn btn-secondary">Descartar Borrador (CU-54)</button>
                </form>
            <?php endif; ?>
        <?php else: ?>
            <div style="background: var(--surface-alt); padding: 20px; border: 1.5px solid var(--border); border-radius: var(--radius); white-space: pre-wrap; font-family: inherit;">
                <?= escape($report['texto_final_editado']) ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
