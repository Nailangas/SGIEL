<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Memoria Anual con IA Local (CU-42 y CU-43)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Memoria Anual con IA Local (CU-42 y CU-43) — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body style="background: #F8F9FA; min-height: 100vh; margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;"><main style="max-width: 1050px; margin: 2rem auto; padding: 0 1rem;">
<h1 style="color: #1E4D2B; font-weight: 800; font-size: 1.6rem; margin-top: 0; margin-bottom: 0.5rem;">Memoria Anual con IA Local (CU-42 y CU-43)</h1><a href="<?= escape(BASE_PATH) ?>/" style="color: #4A235A; text-decoration: none; font-weight: 600; font-size: 0.9rem;">&larr; Volver al Inicio</a>
<?php } ?>

    <?php if ($error !== ''): ?>
        <p role="alert" style="color: #b91c1c; background: #fef2f2; border-left: 4px solid #ef4444; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 600; margin-bottom: 1.25rem;"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="alert alert-success" style="color: #15803d; background: #f0fdf4; border-left: 4px solid #1E4D2B; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 600; margin-bottom: 1.25rem;"><?= escape($success) ?></p>
    <?php endif; ?>

    <!-- Selector de Ciclo / Año Institucional -->
    <div style="background: var(--surface); border-radius: var(--radius-lg); border: 1.5px solid var(--border); border-top: 5px solid #1E4D2B; box-shadow: var(--shadow-sm); padding: 1.25rem 1.75rem; margin-bottom: 1.75rem;">
        <form method="get" action="<?= escape(BASE_PATH) ?>/memoria-anual" style="display: flex; align-items: flex-end; gap: 1rem; flex-wrap: wrap;">
            <label style="margin: 0; display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem; font-weight: 700; color: var(--text);">Ciclo / Año Institucional:
                <input type="number" name="anio" value="<?= (int)$year ?>" min="2020" max="2035" required style="margin: 0; padding: 0.55rem 0.75rem; border: 1.5px solid var(--border); border-radius: 6px; font-size: 0.95rem; width: 150px; background: var(--surface); color: var(--text);">
            </label>
            <button type="submit" class="btn btn-secondary" style="margin: 0; padding: 0.58rem 1.25rem; border-radius: 6px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;">
                <i class="fa-solid fa-calendar-days text-purple-600"></i> Cargar Período
            </button>
        </form>
    </div>

    <!-- Indicadores KPI Horizontales -->
    <div style="margin-bottom: 2rem;">
        <h2 style="color: #1E4D2B; font-size: 1.25rem; font-weight: 800; margin-top: 0; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-chart-line text-emerald-600"></i> Métricas Cuantitativas del Período <?= (int)$year ?></h2>
        <div class="metrics-bar grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem;">
            <div class="metric-item" style="background: var(--surface); border-radius: 12px; border: 1.5px solid var(--border); border-top: 4px solid #1E4D2B; padding: 1.25rem; box-shadow: var(--shadow-sm);">
                <div style="font-size: 0.78rem; font-weight: 800; color: var(--text-muted); letter-spacing: 0.05em; text-transform: uppercase; display: flex; align-items: center; gap: 0.35rem;"><i class="fa-solid fa-children text-green-600"></i> NIÑOS ATENDIDOS</div>
                <div class="metric-val" style="font-size: 1.85rem; font-weight: 900; color: #1E4D2B; margin-top: 0.5rem;"><?= (int)$metrics['infantes_matriculados'] ?></div>
                <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.25rem;">Matrículas del ciclo <?= (int)$year ?></div>
            </div>
            <div class="metric-item" style="background: var(--surface); border-radius: 12px; border: 1.5px solid var(--border); border-top: 4px solid #4A235A; padding: 1.25rem; box-shadow: var(--shadow-sm);">
                <div style="font-size: 0.78rem; font-weight: 800; color: var(--text-muted); letter-spacing: 0.05em; text-transform: uppercase; display: flex; align-items: center; gap: 0.35rem;"><i class="fa-solid fa-clock text-purple-600"></i> HORAS VOLUNTARIADO</div>
                <div class="metric-val" style="font-size: 1.85rem; font-weight: 900; color: #4A235A; margin-top: 0.5rem;"><?= number_format($metrics['horas_voluntarias'], 1) ?> hs</div>
                <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.25rem;">Jornadas computadas</div>
            </div>
            <div class="metric-item" style="background: var(--surface); border-radius: 12px; border: 1.5px solid var(--border); border-top: 4px solid #1E4D2B; padding: 1.25rem; box-shadow: var(--shadow-sm);">
                <div style="font-size: 0.78rem; font-weight: 800; color: var(--text-muted); letter-spacing: 0.05em; text-transform: uppercase; display: flex; align-items: center; gap: 0.35rem;"><i class="fa-solid fa-utensils text-green-600"></i> RACIONES COMEDOR</div>
                <div class="metric-val" style="font-size: 1.85rem; font-weight: 900; color: #1E4D2B; margin-top: 0.5rem;"><?= (int)$metrics['raciones_comedor'] ?></div>
                <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.25rem;">Almuerzos servidos</div>
            </div>
            <div class="metric-item" style="background: var(--surface); border-radius: 12px; border: 1.5px solid var(--border); border-top: 4px solid #d97706; padding: 1.25rem; box-shadow: var(--shadow-sm);">
                <div style="font-size: 0.78rem; font-weight: 800; color: var(--text-muted); letter-spacing: 0.05em; text-transform: uppercase; display: flex; align-items: center; gap: 0.35rem;"><i class="fa-solid fa-wheat-awn-circle-exclamation text-amber-500"></i> DIETAS ESPECIALES</div>
                <div class="metric-val" style="font-size: 1.85rem; font-weight: 900; color: #d97706; margin-top: 0.5rem;"><?= (int)$metrics['raciones_especiales'] ?></div>
                <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.25rem;">Menús adaptados por alergias</div>
            </div>
        </div>
    </div>

    <!-- Generación disponible solamente antes de aprobación oficial. -->
    <?php if (!$report || !in_array($report['estado_documento'], ['Descartado', 'Aprobado Oficial'], true)): ?>
        <div style="background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); border-top: 5px solid #1E4D2B; box-shadow: var(--shadow-sm); padding: 1.5rem 2rem; margin-bottom: 2rem;">
            <h2 style="color: var(--primary); font-size: 1.2rem; font-weight: 700; margin-top: 0; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-wand-magic-sparkles"></i> Generar Borrador Asistido por IA (CU-42)</h2>
            <p style="color: var(--text-muted); font-size: 0.9rem; line-height: 1.5; margin-bottom: 1.25rem;">
                El sistema sintetiza un informe formal basado exclusivamente en las 4 métricas agregadas anónimas vigentes del ciclo <?= (int)$year ?>, sin exponer datos de infantes ni del personal.
            </p>
            <form method="post" action="<?= escape(BASE_PATH) ?>/memoria-anual/generar" style="margin-bottom: 0;">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <input type="hidden" name="anio" value="<?= (int)$year ?>">
                <button type="submit" class="btn btn-primary" style="margin: 0; background-color: #1E4D2B; color: #ffffff; padding: 0.65rem 1.4rem; font-weight: 700; font-size: 0.92rem; border: none; border-radius: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-microchip"></i> <?= $report ? 'Regenerar borrador con métricas actuales' : 'Generar Borrador Preliminar con Ollama' ?>
                </button>
            </form>
        </div>
    <?php endif; ?>

    <!-- Revisión Humana y Aprobación Oficial -->
    <?php if ($report): ?>
        <div style="background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0; border-top: 5px solid #1E4D2B; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.07); padding: 1.5rem 2rem; margin-bottom: 2rem;">
            <h2 style="color: #1E4D2B; font-size: 1.25rem; font-weight: 700; margin-top: 0; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-signature"></i> Revisión Humana y Aprobación Oficial (Human-in-the-Loop — CU-43)</h2>
            <p style="margin-bottom: 1.25rem; font-size: 0.95rem;">
                Estado del documento:
                <span class="status-badge <?= $report['estado_documento'] === 'Aprobado Oficial' ? 'badge-approved' : 'badge-draft' ?>" style="display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.3rem 0.75rem; border-radius: 9999px; font-weight: 700; font-size: 0.85rem; <?= $report['estado_documento'] === 'Aprobado Oficial' ? 'background: #dcfce7; color: #15803d; border: 1px solid #86efac;' : ($report['estado_documento'] === 'Descartado' ? 'background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5;' : 'background: #fef9c3; color: #854d0e; border: 1px solid #fde047;') ?>">
                    <?= escape($report['estado_documento']) ?>
                </span>
                <?php if ($report['estado_documento'] === 'Aprobado Oficial'): ?>
                    <br><em style="color: #15803d; font-weight: 600; display: inline-block; margin-top: 0.5rem;"><i class="fa-solid fa-check-double mr-1"></i> Aprobado el <span data-iso="<?= escape($report['fecha_hora_aprobacion']) ?>" title="<?= escape($report['fecha_hora_aprobacion']) ?>"><?= escape(format_datetime_ar($report['fecha_hora_aprobacion'])) ?></span> por Dirección.</em>
                    <a href="<?= escape(BASE_PATH . '/memoria-anual/pdf?anio=' . (int)$year) ?>" data-pdf-modal data-pdf-title="Memoria Anual Institucional <?= (int)$year ?>" style="margin-left: 15px; font-weight: bold; color: var(--accent); text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem; background: var(--surface-alt); border: 1.5px solid var(--border); padding: 0.4rem 0.85rem; border-radius: 6px;">
                        <i class="fa-solid fa-file-pdf" style="color: #dc2626;"></i> Opciones PDF Oficial (A4 Foliado)
                    </a>
                <?php endif; ?>
            </p>

            <?php if ($report['estado_documento'] === 'Descartado'): ?>
                <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; padding: 1.25rem; margin-bottom: 1.5rem; color: #991b1b;">
                    <p style="margin-top: 0; font-weight: 700;">Descartado el <span data-iso="<?= escape((string)$report['fecha_hora_descarte']) ?>" title="<?= escape((string)$report['fecha_hora_descarte']) ?>"><?= escape(format_datetime_ar((string)$report['fecha_hora_descarte'])) ?></span> por el usuario responsable #<?= (int)$report['descartado_por_directora'] ?>.</p>
                    <p style="margin-bottom: 0.5rem;"><strong>Motivo:</strong> <?= escape((string)$report['motivo_descarte']) ?></p>
                    <p style="font-size: 0.85rem; color: #b91c1c; margin-bottom: 0;">El documento se conserva. No puede regenerarse ni aprobarse; una nueva generación requiere una decisión funcional futura.</p>
                </div>
                <!-- Vista previa tipo hoja de documento descartado -->
                <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 2rem; box-shadow: 0 4px 10px rgba(0,0,0,0.05); font-family: Georgia, serif; line-height: 1.7; white-space: pre-wrap; color: #334155;">
                    <?= escape($report['texto_final_editado'] ?: $report['borrador_generado_ollama']) ?>
                </div>

            <?php elseif ($report['estado_documento'] !== 'Aprobado Oficial'): ?>
                <!-- Guardar Borrador (CU-53) -->
                <?php if ($report['estado_documento'] === 'Borrador Preliminar' && $canDiscard): ?>
                    <form method="post" action="<?= escape(BASE_PATH) ?>/memoria-anual/guardar" style="margin-bottom: 2rem; background: var(--surface-alt); border: 1.5px solid var(--border); border-radius: var(--radius); padding: 1.25rem;">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="anio" value="<?= (int)$year ?>">
                        <input type="hidden" name="id_memoria" value="<?= (int)$report['id_memoria'] ?>">
                        <input type="hidden" name="snapshot" value="<?= escape(AnnualReportAI::discardSnapshot($report)) ?>">
                        <label style="display: block; font-weight: 700; color: var(--primary); margin-bottom: 0.5rem;">Edición del borrador sin aprobación:
                            <textarea name="texto_final" class="report-textarea watermark-ia" style="width: 100%; min-height: 260px; font-family: monospace; font-size: 0.95rem; line-height: 1.5; padding: 0.85rem; border: 1.5px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text);" required><?= escape($report['texto_final_editado'] ?: $report['borrador_generado_ollama']) ?></textarea>
                        </label>
                        <div style="margin-top: 0.75rem;">
                            <button type="submit" class="btn btn-secondary" style="background: var(--primary); color: #ffffff; border: none; padding: 0.6rem 1.3rem; border-radius: 6px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;">
                                <i class="fa-solid fa-floppy-disk"></i> Guardar Borrador (CU-53)
                            </button>
                        </div>
                        <p style="font-size: 0.83rem; color: var(--text-muted); margin-top: 0.5rem; margin-bottom: 0;">Guarda sin aprobar y sin declaración jurada. Después de guardar, revisá el texto recargado en el formulario de aprobación independiente.</p>
                    </form>
                <?php endif; ?>

                <!-- Formulario de Aprobación Oficial (CU-43) -->
                <form method="post" action="<?= escape(BASE_PATH) ?>/memoria-anual/aprobar" style="margin-bottom: 2rem;">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="anio" value="<?= (int)$year ?>">
                    <label style="display: block; font-weight: 700; color: var(--primary); margin-bottom: 0.5rem;">Texto de la Memoria (Edición y Corrección Manual de la Directora):
                        <textarea name="texto_final" class="report-textarea watermark-ia" style="width: 100%; min-height: 260px; font-family: monospace; font-size: 0.95rem; line-height: 1.5; padding: 0.85rem; border: 1.5px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text);"><?= escape($report['texto_final_editado'] ?: $report['borrador_generado_ollama']) ?></textarea>
                    </label>
                    <label style="display: flex; align-items: flex-start; gap: 0.6rem; margin-top: 1rem; font-weight: 700; color: var(--accent); background: var(--surface-alt); border: 1.5px solid var(--border); border-radius: 8px; padding: 0.95rem 1.15rem; cursor: pointer;">
                        <input type="checkbox" id="chk-human-declaration" name="declaracion_revision_humana" value="1" required style="margin-top: 0.2rem; cursor: pointer;" onchange="var btn = document.getElementById('btn-approve-pdf'); if (btn) { btn.disabled = !this.checked; btn.style.opacity = this.checked ? '1' : '0.5'; btn.style.cursor = this.checked ? 'pointer' : 'not-allowed'; }">
                        <span>Declaro bajo juramento que revisé y validé humanamente el contenido de esta memoria antes de aprobar su exportación definitiva a PDF.</span>
                    </label>
                    <button type="submit" id="btn-approve-pdf" class="btn btn-accent" style="background-color: var(--accent); color: #ffffff; padding: 0.75rem 1.6rem; font-weight: 700; font-size: 1rem; border: none; border-radius: 8px; cursor: not-allowed; display: inline-flex; align-items: center; gap: 0.5rem; margin-top: 1rem; opacity: 0.5;" disabled>
                        <i class="fa-solid fa-stamp mr-1 text-amber-300"></i> Aprobar y Descargar PDF (CU-43)
                    </button>
                </form>

                <!-- Descartar Borrador (CU-54) -->
                <?php if ($report['estado_documento'] === 'Borrador Preliminar' && $canDiscard): ?>
                    <div style="background: var(--surface-alt); border: 1.5px solid var(--border); border-top: 3px solid var(--border); border-radius: 6px; padding: 1.25rem;">
                        <form method="post" action="<?= escape(BASE_PATH) ?>/memoria-anual/descartar">
                            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                            <input type="hidden" name="anio" value="<?= (int)$year ?>">
                            <input type="hidden" name="id_memoria" value="<?= (int)$report['id_memoria'] ?>">
                            <input type="hidden" name="snapshot" value="<?= escape(AnnualReportAI::discardSnapshot($report)) ?>">
                            <label style="display: block; font-weight: 600; color: var(--text); margin-bottom: 0.5rem;">Motivo del descarte (obligatorio, hasta 255 caracteres):
                                <textarea name="motivo" maxlength="255" required style="width: 100%; min-height: 80px; padding: 0.55rem; border: 1.5px solid var(--border); border-radius: 6px; font-size: 0.9rem; background: var(--surface); color: var(--text);"></textarea>
                            </label>
                            <p style="font-size: 0.82rem; color: var(--text-muted); margin: 0.4rem 0 0.75rem;">Se conserva el contenido almacenado, no las correcciones sin aprobar de este formulario. No podrá regenerarse ni aprobarse el descartado.</p>
                            <button type="submit" class="btn btn-secondary" style="background: var(--surface); color: var(--danger); border: 1.5px solid var(--danger); padding: 0.5rem 1rem; border-radius: 6px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;">
                                <i class="fa-solid fa-trash-can"></i> Descartar Borrador (CU-54)
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Vista Previa Tipo Hoja Institucional (Aprobado Oficial) -->
                <div style="background: var(--surface); border: 1.5px solid var(--border); border-radius: 8px; padding: 2.5rem 3rem; box-shadow: var(--shadow-sm); max-width: 850px; margin: 1.5rem auto; font-family: Georgia, 'Times New Roman', serif;">
                    <div style="text-align: center; border-bottom: 2px solid var(--primary); padding-bottom: 1.25rem; margin-bottom: 1.75rem;">
                        <div style="font-size: 0.85rem; font-weight: 700; color: var(--primary); letter-spacing: 0.1em; text-transform: uppercase;">Fundación "Esperanza de Luz" · Posadas, Misiones</div>
                        <h3 style="margin: 0.5rem 0 0.25rem; font-size: 1.35rem; color: var(--text); font-family: inherit;">MEMORIA ANUAL INSTITUCIONAL</h3>
                        <div style="font-size: 0.95rem; color: var(--text-muted); font-style: italic;">Ejercicio <?= (int)$year ?> · Folio Oficial</div>
                    </div>
                    <div style="white-space: pre-wrap; font-size: 1rem; line-height: 1.8; color: var(--text); text-align: justify;">
                        <?= escape($report['texto_final_editado']) ?>
                    </div>
                    <div style="margin-top: 2.5rem; pt-4; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem; color: var(--text-muted);">
                        <div>Aprobación verificada con validación humana obligatoria</div>
                        <div style="font-weight: 700; color: var(--primary);"><i class="fa-solid fa-stamp mr-1"></i> Documento Institucional Foliado</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($canDiscard): ?>
        <section>
            <h2>Copias oficiales anteriores</h2>
            <?php if (($historyError ?? '') !== ''): ?><p role="alert"><?= escape($historyError) ?></p>
            <?php elseif (empty($history)): ?><p>No hay copias oficiales anteriores.</p>
            <?php else: ?><ul><?php foreach ($history as $version): ?>
                <li>Versión <?= (int)$version['version'] ?> — reapertura <?= escape($version['reopened_at']) ?> por usuario #<?= (int)$version['actor_id'] ?>. Motivo: <?= escape($version['reason']) ?>
                    <a href="<?= escape(BASE_PATH . '/memoria-anual/version/pdf?id=' . (int)$version['id']) ?>">Descargar copia oficial anterior PDF</a>
                </li>
            <?php endforeach; ?></ul><?php endif; ?>
            <?php if ($report && $report['estado_documento'] === 'Aprobado Oficial' && ($historyError ?? '') === ''): ?>
                <form method="post" action="<?= escape(BASE_PATH) ?>/memoria-anual/reabrir">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="anio" value="<?= (int)$year ?>">
                    <input type="hidden" name="id_memoria" value="<?= (int)$report['id_memoria'] ?>">
                    <input type="hidden" name="snapshot" value="<?= escape(AnnualReportAI::discardSnapshot($report)) ?>">
                    <p>Se conservará una copia oficial anterior y el informe volverá a borrador para nueva revisión.</p>
                    <label>Motivo de reapertura <textarea name="motivo" maxlength="255" required></textarea></label>
                    <label><input type="checkbox" name="confirmar" value="1" required> Confirmo la reapertura auditada.</label>
                    <button type="submit">Reabrir memoria</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- Secretaría Inteligente S.G.I.E.L. (Módulos en Planificación / TO-DO) -->
    <div style="background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); overflow: hidden; margin-top: 2rem; margin-bottom: 2rem;">
        <div style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff; padding: 0.85rem 1.35rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            <div style="display: flex; align-items: center; gap: 0.6rem;">
                <i class="fa-solid fa-wand-magic-sparkles text-amber-300" style="font-size: 1.15rem;"></i>
                <div>
                    <h3 style="margin: 0; font-size: 1.05rem; color: #ffffff; font-weight: 800;">Secretaría Inteligente S.G.I.E.L. (Módulos en Planificación / TO-DO)</h3>
                    <p style="margin: 0.1rem 0 0; font-size: 0.78rem; color: rgba(245,238,248,0.85);">Ecosistema IA institucional en desarrollo para futuras versiones ampliadas</p>
                </div>
            </div>
            <span class="badge" style="background: rgba(253,224,71,0.25); color: #fde047; border: 1px solid rgba(253,224,71,0.4); font-size: 0.74rem; font-weight: 800; border-radius: 9999px; padding: 0.25rem 0.65rem;">
                <i class="fa-solid fa-compass mr-1"></i> Hoja de Ruta
            </span>
        </div>
        <div style="padding: 1.35rem;">
            <p style="font-size: 0.86rem; color: var(--text-muted); margin-top: 0; margin-bottom: 1.15rem; line-height: 1.5;">
                Las siguientes herramientas de asistencia analítica y secretaría automática forman parte de la planificación institucional para optimizar el acompañamiento pedagógico, nutricional y social:
            </p>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
                <!-- 1. Plantillas Oficiales (Convenios / Notas EBY) -->
                <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 12px; padding: 1rem; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem;">
                            <strong style="color: var(--primary); font-size: 0.88rem;"><i class="fa-solid fa-file-contract mr-1 text-emerald-600"></i> Plantillas Oficiales</strong>
                            <span class="badge" style="font-size: 0.7rem; background: #eaf2eb; color: #1E4D2B;">Planificado</span>
                        </div>
                        <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.4; margin: 0 0 0.85rem;">Convenios formales, notas de elevación EBY y actas acuerdo institucionales estandarizadas.</p>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="showToast('Función planificada para próxima iteración: Plantillas Oficiales (Convenios / Notas EBY)', 'info')" style="width: 100%; padding: 0.45rem 0.75rem; font-size: 0.8rem; font-weight: 700; border-radius: 8px; margin: 0;">
                        <i class="fa-solid fa-file-lines mr-1 text-emerald-600"></i> Plantillas Oficiales (Convenios / Notas EBY)
                    </button>
                </div>

                <!-- 2. Informes Semanales y Mensuales IA -->
                <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 12px; padding: 1rem; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem;">
                            <strong style="color: var(--accent); font-size: 0.88rem;"><i class="fa-solid fa-calendar-check mr-1 text-purple-600"></i> Informes Periódicos IA</strong>
                            <span class="badge" style="font-size: 0.7rem; background: #f3e8ff; color: #4A235A;">Planificado</span>
                        </div>
                        <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.4; margin: 0 0 0.85rem;">Generación sintética con Ollama de evolución de salas, raciones servidas e hitos de la huerta.</p>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="showToast('Función planificada para próxima iteración: Informes Semanales y Mensuales IA', 'info')" style="width: 100%; padding: 0.45rem 0.75rem; font-size: 0.8rem; font-weight: 700; border-radius: 8px; margin: 0;">
                        <i class="fa-solid fa-robot mr-1 text-purple-600"></i> Informes Semanales y Mensuales IA
                    </button>
                </div>

                <!-- 3. Subir Fotografías de Actividades -->
                <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 12px; padding: 1rem; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem;">
                            <strong style="color: #0284c7; font-size: 0.88rem;"><i class="fa-solid fa-camera mr-1 text-sky-600"></i> Álbum de Actividades</strong>
                            <span class="badge" style="font-size: 0.7rem; background: #e0f2fe; color: #0284c7;">Planificado</span>
                        </div>
                        <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.4; margin: 0 0 0.85rem;">Resguardo multimedia seguro de talleres de huerta, EFI y festejos comunitarios (Ley 25.326).</p>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="showToast('Función planificada para próxima iteración: Subir Fotografías de Actividades', 'info')" style="width: 100%; padding: 0.45rem 0.75rem; font-size: 0.8rem; font-weight: 700; border-radius: 8px; margin: 0;">
                        <i class="fa-solid fa-cloud-arrow-up mr-1 text-sky-600"></i> Subir Fotografías de Actividades
                    </button>
                </div>

                <!-- 4. Cargar Tickets y Boletas de Compra -->
                <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 12px; padding: 1rem; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem;">
                            <strong style="color: #b45309; font-size: 0.88rem;"><i class="fa-solid fa-receipt mr-1 text-amber-700"></i> Rendición de Compras</strong>
                            <span class="badge" style="font-size: 0.7rem; background: #fef3c7; color: #b45309;">Planificado</span>
                        </div>
                        <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.4; margin: 0 0 0.85rem;">Digitalización y balance de comprobantes de insumos frescos, semillas e insumos de comedor.</p>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="showToast('Función planificada para próxima iteración: Cargar Tickets y Boletas de Compra', 'info')" style="width: 100%; padding: 0.45rem 0.75rem; font-size: 0.8rem; font-weight: 700; border-radius: 8px; margin: 0;">
                        <i class="fa-solid fa-receipt mr-1 text-amber-700"></i> Cargar Tickets y Boletas de Compra
                    </button>
                </div>

                <!-- 5. Consultar Métricas de BD con Ollama -->
                <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 12px; padding: 1rem; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem;">
                            <strong style="color: #1E4D2B; font-size: 0.88rem;"><i class="fa-solid fa-chart-line mr-1 text-emerald-700"></i> Analítica NL con Ollama</strong>
                            <span class="badge" style="font-size: 0.7rem; background: #eaf2eb; color: #1E4D2B;">Planificado</span>
                        </div>
                        <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.4; margin: 0 0 0.85rem;">Consultas en lenguaje natural sobre series temporales de asistencia, raciones y horas de voluntariado.</p>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="showToast('Función planificada para próxima iteración: Consultar Métricas de BD con Ollama', 'info')" style="width: 100%; padding: 0.45rem 0.75rem; font-size: 0.8rem; font-weight: 700; border-radius: 8px; margin: 0;">
                        <i class="fa-solid fa-brain mr-1 text-purple-600"></i> Consultar Métricas de BD con Ollama
                    </button>
                </div>
            </div>
        </div>
    </div>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
