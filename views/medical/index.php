<?php
// Preventive records have no ficha/history fields and never render clinical forms.
if (!empty($r['preventivo'])) {
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Prevención — SGIEL</title><main>';
    echo '<h1>Información preventiva</h1><h2>' . escape($r['infante']['apellido'] . ', ' . $r['infante']['nombre']) . '</h2>';
    echo '<h3>Alergias activas</h3>';
    if ($r['alergias']) {
        echo '<ul>';
        foreach ($r['alergias'] as $allergy) {
            echo '<li>' . escape($allergy['alergeno_prohibido']) . ' | ' . escape($allergy['dieta_sustituta']) . ' | ' . escape($allergy['nivel_gravedad']) . '</li>';
        }
        echo '</ul>';
    } else {
        echo '<p>Sin alergias activas registradas.</p>';
    }
    echo '<h3>Alertas preventivas vinculadas</h3>';
    if (!empty($r['alertas_no_disponibles'])) {
        echo '<p>Alertas preventivas no disponibles.</p>';
    } elseif ($r['alertas']) {
        echo '<ul>';
        foreach ($r['alertas'] as $alert) echo '<li>' . escape($alert['tipo_alerta']) . '</li>';
        echo '</ul>';
    } else {
        echo '<p>Sin alertas preventivas vinculadas.</p>';
    }
    echo '</main></html>';
    return;
}
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Ficha Médica Infantil';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ficha Médica 3FN — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
</head>
<body>
<main>
    <h1>Ficha Médica Infantil <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre ficha médica"></i><span class="sgiel-tooltip-content">Legajo clínico confidencial exclusivo de Dirección (Ley N° 25.326 y 26.529): datos básicos, vacunas, alergias alimentarias, apto físico y cardiograma.</span></span></h1>
    <nav>
        <a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int)$r['infante']['id_infante'] ?>">Ver Legajo</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes">Padrón de Infantes</a>
    </nav>
<?php } ?>

<div style="display: flex; gap: 0.5rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
    <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int)$r['infante']['id_infante'] ?>" class="btn btn-secondary" style="margin: 0; padding: 0.4rem 0.85rem; font-size: 0.85rem;"><i class="fa-solid fa-folder-open mr-1"></i> Ver Legajo Completo</a>
    <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn btn-secondary" style="margin: 0; padding: 0.4rem 0.85rem; font-size: 0.85rem;"><i class="fa-solid fa-children mr-1"></i> Padrón de Infantes</a>
</div>

<style>
    .med-section { background: var(--surface); padding: 1.15rem 1.35rem; border: 1.5px solid var(--border); border-top: 4px solid var(--primary); border-radius: var(--radius-lg); margin-bottom: 1rem; box-shadow: var(--shadow-sm); }
    .med-badge { padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 0.86em; }
    .badge-red { background: var(--danger-bg); color: var(--danger-text); border: 1px solid var(--danger); }
    .badge-green { background: var(--success-bg); color: var(--success-text); border: 1px solid var(--success); }
    .med-empty-state { margin: 0; padding: 0.65rem 0.9rem; border-radius: 8px; background: var(--surface-alt); border: 1px dashed var(--border); color: var(--text); font-size: 0.88rem; }
</style>

    <h2 style="color: var(--primary); font-weight: 800; margin-bottom: 1.25rem;"><i class="fa-solid fa-notes-medical mr-1"></i> Infante: <?= escape($r['infante']['apellido'] . ', ' . $r['infante']['nombre']) ?> (DNI <?= escape($r['infante']['dni']) ?>)</h2>

    <?php if ($error !== ''): ?>
        <p role="alert" style="color: var(--danger-text); font-weight: 600; padding: 0.75rem 1rem; background: var(--danger-bg); border-left: 4px solid var(--danger); border-radius: var(--radius);"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p role="status" style="color: var(--success-text); font-weight: bold; padding: 0.75rem 1rem; background: var(--success-bg); border-left: 4px solid var(--success); border-radius: var(--radius);"><?= escape($success) ?></p>
    <?php endif; ?>

    <!-- CU-31: Cabecera Ficha Médica Básica -->
    <div class="med-section">
        <h3 style="color: var(--primary); margin-top: 0; margin-bottom: 1rem; font-size: 1.15rem; font-weight: 700;">1. Datos Clínicos Basales</h3>
        <form id="med-basic-form" method="post" action="<?= escape(BASE_PATH) ?>/infantes/medica/basica" style="display: flex; flex-direction: column; gap: 0.85rem;">
            <div role="alert" hidden tabindex="-1" style="padding: 0.6rem 0.8rem; border-radius: 8px; background: var(--danger-bg); color: var(--danger-text); border: 1px solid var(--danger);"></div>
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <input type="hidden" name="id_infante" value="<?= (int)$r['infante']['id_infante'] ?>">
            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
            <label style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Grupo Sanguíneo:
                <select name="grupo_sanguineo" style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background-color: var(--surface); color: var(--text);">
                    <?php foreach (['A', 'B', 'AB', 'O'] as $g): ?>
                        <option value="<?= $g ?>" <?= ($r['ficha']['grupo_sanguineo'] ?? 'O') === $g ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Factor RH:
                <select name="factor_rh" style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background-color: var(--surface); color: var(--text);">
                    <option value="+" <?= ($r['ficha']['factor_rh'] ?? '+') === '+' ? 'selected' : '' ?>>Positivo (+)</option>
                    <option value="-" <?= ($r['ficha']['factor_rh'] ?? '+') === '-' ? 'selected' : '' ?>>Negativo (-)</option>
                </select>
            </label>
            <label style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Peso (kg):
                <input type="number" step="0.1" name="peso_kg" value="<?= (float)($r['ficha']['peso_kg'] ?? 0) ?>" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background: var(--surface); color: var(--text);">
            </label>
            <label style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Talla (cm):
                <input type="number" step="0.1" name="talla_cm" value="<?= (float)($r['ficha']['talla_cm'] ?? 0) ?>" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background: var(--surface); color: var(--text);">
            </label>
            </div>
            <label style="font-weight: 600; font-size: 0.88rem; color: var(--text); display: flex; align-items: center; gap: 0.5rem;">
                <input type="checkbox" name="derivacion_caps23" value="1" <?= !empty($r['ficha']['derivacion_caps23']) ? 'checked' : '' ?>> Derivación CAPS Nº 23
            </label>
            <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem; color: var(--text);">Seguimiento Escuela Especial Nº 45:
                <input type="text" name="seguimiento_escuela45" value="<?= escape($r['ficha']['seguimiento_escuela45'] ?? '') ?>" style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; background: var(--surface); color: var(--text);">
            </label>
            <button type="submit" class="btn btn-accent" style="align-self: flex-start; background-color: #4A235A; color: #ffffff; padding: 0.65rem 1.25rem; font-weight: 700; border: none; border-radius: var(--radius); cursor: pointer;"><i class="fa-solid fa-floppy-disk mr-1"></i> Actualizar Datos Basales</button>
        </form>
    </div>

    <?php if ($r['ficha']): ?>
        <!-- CU-32: Carnet de Vacunación -->
        <div class="med-section">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 1rem;">
                <h3 style="color: var(--primary); margin: 0; font-size: 1.15rem; font-weight: 700;">2. Carnet de Vacunación Digital</h3>
                <?php if (!empty($canAddApto) || !empty($canAddVaccine)): ?>
                    <button type="button" class="btn btn-accent btn-med-modal" data-med-modal="vacuna" style="background-color: #4A235A; color: #ffffff; padding: 0.5rem 1rem; font-weight: 700; border: none; border-radius: var(--radius); cursor: pointer; font-size: 0.85rem;"><i class="fa-solid fa-syringe mr-1"></i> + Registrar Vacuna</button>
                <?php endif; ?>
            </div>
            <?php if (!empty($r['vacunas'])): ?>
                <ul style="list-style: none; padding-left: 0; display: flex; flex-direction: column; gap: 0.5rem; margin: 0;">
                    <?php foreach ($r['vacunas'] as $v): ?>
                        <li style="padding: 0.5rem 0.75rem; background: var(--surface-alt); border: 1px solid var(--border); border-radius: 6px;">
                            <strong><?= escape($v['nombre_vacuna']) ?></strong> (<?= escape($v['dosis']) ?>):
                            <span class="med-badge <?= ($v['estado_vacunacion'] ?? $v['estado_dosis'] ?? '') === 'Aplicada' ? 'badge-green' : 'badge-red' ?>">
                                <?= escape($v['estado_vacunacion'] ?? $v['estado_dosis'] ?? '') ?>
                            </span>
                            <?= !empty($v['fecha_aplicacion']) ? ' - Fecha: <span data-iso="' . escape($v['fecha_aplicacion']) . '" title="' . escape($v['fecha_aplicacion']) . '">' . escape(format_date_ar($v['fecha_aplicacion'])) . '</span>' : '' ?>
                            <?= !empty($v['lote']) ? ' - Lote: ' . escape($v['lote']) : '' ?>
                            <?= !empty($v['centro_salud_efector']) ? ' - Centro: ' . escape($v['centro_salud_efector']) : (!empty($v['centro_salud']) ? ' - Centro: ' . escape($v['centro_salud']) : '') ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="med-empty-state"><em>Sin vacunas registradas en el carnet digital.</em></p>
            <?php endif; ?>

            <?php if (!empty($canAddApto) || !empty($canAddVaccine)): ?>
                <datalist id="vaccine-names">
                    <?php // Local, editable suggestions; never a clinical schedule or an input allowlist.
                    foreach (['Neumococo conjugada', 'Poliomielitis (IPV o Salk)', 'Quíntuple (o pentavalente)', 'Rotavirus', 'Meningococo', 'Antigripal', 'Hepatitis A', 'Triple viral'] as $name): ?>
                        <option value="<?= escape($name) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
                <datalist id="vaccine-doses">
                    <?php foreach (['1ra', '2da', '3ra', 'Refuerzo', 'Única'] as $dose): ?>
                        <option value="<?= escape($dose) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
                <template id="med-tpl-vacuna">
                    <form id="med-modal-form-vacuna" method="post" action="<?= escape(BASE_PATH) ?>/infantes/medica/componente" style="display: flex; flex-direction: column; gap: 0.85rem;">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="id_ficha" value="<?= (int)$r['ficha']['id_ficha'] ?>">
                        <input type="hidden" name="id_infante" value="<?= (int)$r['infante']['id_infante'] ?>">
                        <input type="hidden" name="component_type" value="vacuna">
                        <div class="med-modal-error" role="alert" style="display: none; padding: 0.6rem 0.8rem; border-radius: 8px; background: var(--danger-bg); color: var(--danger-text); border: 1px solid var(--danger); font-size: 0.85rem; font-weight: 600;"></div>
                        <label style="display: flex; flex-direction: column; gap: 0.3rem; font-weight: 600; font-size: 0.88rem;">Vacuna (Calendario Nacional):
                            <input type="text" name="nombre_vacuna" list="vaccine-names" maxlength="100" placeholder="Ej: Triple Viral" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                        </label>
                        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <label style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 0.3rem; font-weight: 600; font-size: 0.88rem;">Dosis:
                                <input type="text" name="dosis" list="vaccine-doses" maxlength="50" placeholder="Ej: 1ra" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                            </label>
                            <label style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 0.3rem; font-weight: 600; font-size: 0.88rem;">Estado:
                                <select name="estado_vacunacion" id="vac-estado-select" style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                                    <option value="Aplicada">Aplicada</option>
                                    <option value="Pendiente">Pendiente</option>
                                </select>
                            </label>
                        </div>
                        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <label style="flex: 1; min-width: 150px; display: flex; flex-direction: column; gap: 0.3rem; font-weight: 600; font-size: 0.88rem;">Fecha de aplicación:
                                <input type="date" name="fecha_aplicacion" id="vac-fecha-input" style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                            </label>
                            <label style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 0.3rem; font-weight: 600; font-size: 0.88rem;">Lote (opcional):
                                <input type="text" name="lote" maxlength="40" placeholder="Nro de lote" style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                            </label>
                        </div>
                        <label style="display: flex; flex-direction: column; gap: 0.3rem; font-weight: 600; font-size: 0.88rem;">Centro de salud efector (opcional):
                            <input type="text" name="centro_salud_efector" maxlength="100" placeholder="Ej: CAPS N° 23" style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                        </label>
                        <p style="font-size: 0.82rem; color: var(--text-muted); margin: 0;">Referencia: <a href="https://www.argentina.gob.ar/salud/vacunas/vacunacion-lactantes" target="_blank" rel="noopener">Ministerio de Salud — Calendario Nacional</a>. Estas sugerencias son referenciales y no reemplazan la indicación del equipo de salud.</p>
                    </form>
                </template>
            <?php endif; ?>
        </div>

        <!-- CU-33: Alergias Alimentarias -->
        <div class="med-section">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 0.5rem;">
                <h3 style="color: var(--primary); margin: 0; font-size: 1.15rem; font-weight: 700;">3. Alergias e Intolerancias Alimentarias</h3>
                <?php if (!empty($canAddApto)): ?>
                    <button type="button" class="btn btn-accent btn-med-modal" data-med-modal="alergia" style="background-color: #4A235A; color: #ffffff; padding: 0.5rem 1rem; font-weight: 700; border: none; border-radius: var(--radius); cursor: pointer; font-size: 0.85rem;"><i class="fa-solid fa-utensils mr-1"></i> + Registrar Alergia Alimentaria</button>
                <?php endif; ?>
            </div>
            <p style="font-size: 0.88rem; color: var(--text-muted); margin-top: 0;"><em>Sincronizado en tiempo real con las alertas de comedor.</em></p>
            <?php if (!empty($r['alergias'])): ?>
                <ul style="list-style: none; padding-left: 0; display: flex; flex-direction: column; gap: 0.5rem; margin: 0;">
                    <?php foreach ($r['alergias'] as $al): ?>
                        <li style="padding: 0.5rem 0.75rem; background: var(--surface-alt); border: 1px solid var(--border); border-radius: 6px;">
                            <strong>Alérgeno:</strong> <?= escape($al['alergeno_prohibido']) ?> |
                            <strong>Dieta sustituta:</strong> <?= escape($al['dieta_sustituta']) ?> |
                            <span class="med-badge badge-red">Severidad: <?= escape($al['nivel_gravedad']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="med-empty-state"><em>Sin restricciones alimentarias registradas.</em></p>
            <?php endif; ?>

            <?php if (!empty($canAddApto)): ?>
                <template id="med-tpl-alergia">
                    <form id="med-modal-form-alergia" method="post" action="<?= escape(BASE_PATH) ?>/infantes/medica/componente" style="display: flex; flex-direction: column; gap: 0.85rem;">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="id_ficha" value="<?= (int)$r['ficha']['id_ficha'] ?>">
                        <input type="hidden" name="id_infante" value="<?= (int)$r['infante']['id_infante'] ?>">
                        <input type="hidden" name="component_type" value="alergia">
                        <div class="med-modal-error" role="alert" style="display: none; padding: 0.6rem 0.8rem; border-radius: 8px; background: var(--danger-bg); color: var(--danger-text); border: 1px solid var(--danger); font-size: 0.85rem; font-weight: 600;"></div>
                        <label style="display: flex; flex-direction: column; gap: 0.3rem; font-weight: 600; font-size: 0.88rem;">Alérgeno Prohibido:
                            <input type="text" name="alergeno_prohibido" maxlength="100" placeholder="Ej: APLV, Maní, Gluten / TACC" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                        </label>
                        <label style="display: flex; flex-direction: column; gap: 0.3rem; font-weight: 600; font-size: 0.88rem;">Severidad:
                            <select name="nivel_gravedad" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                                <?php foreach (MedicalRecord::NIVELES_ALERGIA as $niv): ?>
                                    <option value="<?= escape($niv) ?>" <?= $niv === 'Moderada' ? 'selected' : '' ?>><?= escape($niv) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label style="display: flex; flex-direction: column; gap: 0.3rem; font-weight: 600; font-size: 0.88rem;">Menú / Dieta Sustituta Obligatoria:
                            <input type="text" name="dieta_sustituta" maxlength="255" placeholder="Ej: Menú sin TACC / leche de soja" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                        </label>
                    </form>
                </template>
            <?php endif; ?>
        </div>

        <!-- CU-34: Apto Físico Anual -->
        <div class="med-section">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 1rem;">
                <h3 style="color: var(--primary); margin: 0; font-size: 1.15rem; font-weight: 700;">4. Certificados de Apto Físico</h3>
                <?php if (!empty($canAddApto)): ?>
                    <button type="button" class="btn btn-accent btn-med-modal" data-med-modal="apto" style="background-color: #4A235A; color: #ffffff; padding: 0.5rem 1rem; font-weight: 700; border: none; border-radius: var(--radius); cursor: pointer; font-size: 0.85rem;"><i class="fa-solid fa-file-medical mr-1"></i> + Registrar Apto Físico</button>
                <?php endif; ?>
            </div>
            <?php if (!empty($r['aptos'])): ?>
                <ul style="list-style: none; padding-left: 0; display: flex; flex-direction: column; gap: 0.5rem; margin: 0;">
                    <?php foreach ($r['aptos'] as $ap): ?>
                        <li style="padding: 0.5rem 0.75rem; background: var(--surface-alt); border: 1px solid var(--border); border-radius: 6px;">
                            <strong>Profesional:</strong> <?= escape($ap['profesional_firmante']) ?> (MP <?= escape($ap['matricula_profesional']) ?>) |
                            <strong>Emisión:</strong> <span data-iso="<?= escape($ap['fecha_emision']) ?>" title="<?= escape($ap['fecha_emision']) ?>"><?= escape(format_date_ar($ap['fecha_emision'])) ?></span> |
                            <strong>Vencimiento:</strong> <span data-iso="<?= escape($ap['fecha_vencimiento']) ?>" title="<?= escape($ap['fecha_vencimiento']) ?>"><?= escape(format_date_ar($ap['fecha_vencimiento'])) ?></span>
                            <?php if (!empty($ap['observaciones'])): ?>
                                <br><em style="color: var(--text-muted);">Observaciones:</em> <?= escape($ap['observaciones']) ?>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="med-empty-state"><em>Sin certificados de apto físico registrados.</em></p>
            <?php endif; ?>

            <?php if (!empty($canAddApto)): ?>
                <template id="med-tpl-apto">
                    <form id="med-modal-form-apto" method="post" action="<?= escape(BASE_PATH) ?>/infantes/medica/componente" style="display: flex; flex-direction: column; gap: 0.85rem;">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="id_ficha" value="<?= (int)$r['ficha']['id_ficha'] ?>">
                        <input type="hidden" name="id_infante" value="<?= (int)$r['infante']['id_infante'] ?>">
                        <input type="hidden" name="component_type" value="apto">
                        <div class="med-modal-error" role="alert" style="display: none; padding: 0.6rem 0.8rem; border-radius: 8px; background: var(--danger-bg); color: var(--danger-text); border: 1px solid var(--danger); font-size: 0.85rem; font-weight: 600;"></div>
                        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <label style="flex: 2; min-width: 180px; display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem;">Profesional Firmante:
                                <input type="text" name="profesional_firmante" maxlength="100" placeholder="Ej: Dra. Juana Manso" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                            </label>
                            <label style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem;">Matrícula Profesional:
                                <input type="text" name="matricula_profesional" maxlength="40" placeholder="Ej: MP-7788" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                            </label>
                        </div>
                        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <label style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem;">Fecha de Emisión:
                                <input type="date" name="fecha_emision" id="apto-fecha-emision" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                            </label>
                            <label style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem;">Fecha de Vencimiento:
                                <input type="date" name="fecha_vencimiento" id="apto-fecha-vencimiento" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                            </label>
                        </div>
                        <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem;">Observaciones Clínicas:
                            <input type="text" name="observaciones" maxlength="255" placeholder="Observaciones opcionales" style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                        </label>
                    </form>
                </template>
            <?php endif; ?>
        </div>

        <!-- CU-35: Estudio de Cardiograma -->
        <div class="med-section">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 1rem;">
                <h3 style="color: var(--primary); margin: 0; font-size: 1.15rem; font-weight: 700;">5. Estudio de Cardiograma (ECG Obligatorio)</h3>
                <?php if (!empty($canAddApto)): ?>
                    <button type="button" class="btn btn-accent btn-med-modal" data-med-modal="cardio" style="background-color: #4A235A; color: #ffffff; padding: 0.5rem 1rem; font-weight: 700; border: none; border-radius: var(--radius); cursor: pointer; font-size: 0.85rem;"><i class="fa-solid fa-heart-pulse mr-1"></i> + Registrar Cardiograma / ECG</button>
                <?php endif; ?>
            </div>
            <?php if (!empty($r['cardio'])): ?>
                <?php foreach ($r['cardio'] as $c): ?>
                    <p style="padding: 0.5rem 0.75rem; background: var(--surface-alt); border: 1px solid var(--border); border-radius: 6px; margin-bottom: 0.5rem;">
                        Fecha: <span data-iso="<?= escape($c['fecha_estudio'] ?? '') ?>" title="<?= escape($c['fecha_estudio'] ?? '') ?>"><?= escape(format_date_ar($c['fecha_estudio'] ?? '')) ?></span> | Cardiólogo/a: <?= escape($c['cardiologo_firmante'] ?? '') ?> (MP <?= escape($c['matricula_profesional'] ?? '') ?>) |
                        <strong>Resultado:</strong> <span class="med-badge <?= ($c['resultado_diagnostico'] ?? '') === 'Normal' ? 'badge-green' : 'badge-red' ?>"><?= escape($c['resultado_diagnostico'] ?? '') ?></span>
                        <?= !empty($c['indicaciones_cuidado']) ? '<br><em style="color: var(--text-muted);">Indicaciones:</em> ' . escape($c['indicaciones_cuidado']) : '' ?>
                    </p>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="med-empty-state"><em>Sin estudio cardiológico registrado.</em></p>
            <?php endif; ?>

            <?php if (!empty($canAddApto)): ?>
                <template id="med-tpl-cardio">
                    <form id="med-modal-form-cardio" method="post" action="<?= escape(BASE_PATH) ?>/infantes/medica/componente" style="display: flex; flex-direction: column; gap: 0.85rem;">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="id_ficha" value="<?= (int)$r['ficha']['id_ficha'] ?>">
                        <input type="hidden" name="id_infante" value="<?= (int)$r['infante']['id_infante'] ?>">
                        <input type="hidden" name="component_type" value="cardio">
                        <div class="med-modal-error" role="alert" style="display: none; padding: 0.6rem 0.8rem; border-radius: 8px; background: var(--danger-bg); color: var(--danger-text); border: 1px solid var(--danger); font-size: 0.85rem; font-weight: 600;"></div>
                        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <label style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem;">Fecha de Estudio:
                                <input type="date" name="fecha_estudio" value="<?= date('Y-m-d') ?>" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                            </label>
                            <label style="flex: 2; min-width: 180px; display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem;">Cardiólogo/a Firmante:
                                <input type="text" name="cardiologo_firmante" maxlength="100" placeholder="Médico/a Cardiólogo/a" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                            </label>
                        </div>
                        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <label style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem;">Matrícula Profesional:
                                <input type="text" name="matricula_profesional" maxlength="40" placeholder="Matrícula Profesional" required style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                            </label>
                            <label style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem;">Resultado Diagnóstico:
                                <select name="resultado_diagnostico" id="cardio-resultado-select" style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                                    <?php foreach (MedicalRecord::RESULTADOS_CARDIO as $res): ?>
                                        <option value="<?= escape($res) ?>"><?= escape($res) ?><?= $res !== 'Normal' ? ' (Exige indicaciones)' : '' ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        </div>
                        <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 600; font-size: 0.88rem;">Indicaciones Médicas de Cuidado <span id="cardio-indicaciones-tag" style="color: var(--text-muted); font-weight: 500;">(opcional si es Normal)</span>:
                            <input type="text" name="indicaciones_cuidado" id="cardio-indicaciones-input" maxlength="255" placeholder="Indicaciones médicas de cuidado" style="padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem;">
                        </label>
                    </form>
                </template>
            <?php endif; ?>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var basicForm = document.getElementById('med-basic-form');
            if (basicForm) {
                var basicPending = false, basicAlert = basicForm.querySelector('[role="alert"]');
                basicForm.addEventListener('submit', async function(ev) {
                    ev.preventDefault();
                    if (basicPending) return;
                    basicPending = true;
                    var button = basicForm.querySelector('button[type="submit"]');
                    if (button) button.disabled = true;
                    basicAlert.hidden = true;
                    var message = 'No se pudieron guardar los datos basales. Intentá nuevamente.';
                    try {
                        var response = await fetch(basicForm.action, { method: 'POST', body: new FormData(basicForm), credentials: 'same-origin' });
                        if (response.ok && response.redirected && new URL(response.url).origin === location.origin) {
                            location.href = response.url;
                            return;
                        }
                        if (response.status === 400) message = await response.text() || message;
                    } catch (error) {
                        // The server outcome is unknown; never retry automatically.
                    }
                    basicAlert.textContent = message;
                    basicAlert.hidden = false;
                    basicAlert.focus();
                    if (button) button.disabled = false;
                    basicPending = false;
                });
            }
            var meta = {
                vacuna: { title: 'Registrar Vacuna', subtitle: 'Carnet Nacional Digital', badge: 'Vacunación', formId: 'med-modal-form-vacuna', submitLabel: 'Guardar Vacuna' },
                alergia: { title: 'Registrar Alergia Alimentaria', subtitle: 'Sincronización automática con Comedor', badge: 'Comedor', formId: 'med-modal-form-alergia', submitLabel: 'Guardar Alergia' },
                apto: { title: 'Registrar Apto Físico', subtitle: 'Certificado médico anual habilitante', badge: 'Apto Físico', formId: 'med-modal-form-apto', submitLabel: 'Guardar Apto Físico' },
                cardio: { title: 'Registrar Cardiograma / ECG', subtitle: 'Estudio cardiológico', badge: 'Cardiología', formId: 'med-modal-form-cardio', submitLabel: 'Guardar Cardiograma' }
            };
            document.querySelectorAll('.btn-med-modal').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    if (!window.SGIELModal) return;
                    var key = btn.getAttribute('data-med-modal');
                    var tpl = document.getElementById('med-tpl-' + key);
                    var cfg = meta[key];
                    if (!tpl || !cfg) return;
                    window.SGIELModal.open({
                        title: cfg.title,
                        subtitle: cfg.subtitle,
                        badge: cfg.badge,
                        bodyHtml: tpl.innerHTML,
                        footerHtml: '<button type="submit" form="' + cfg.formId + '" class="btn btn-accent" style="background-color: #4A235A; color: #fff;"><i class="fa-solid fa-floppy-disk mr-1"></i> ' + cfg.submitLabel + '</button><button type="button" class="btn btn-secondary" data-modal-close>Cancelar</button>'
                    });

                    var form = document.getElementById(cfg.formId);
                    if (!form) return;
                    var errEl = form.querySelector('.med-modal-error');
                    var showErr = function(msg) {
                        if (errEl) { errEl.textContent = msg; errEl.style.display = 'block'; }
                    };

                    if (key === 'alergia') {
                        var pending = false;
                        form.addEventListener('submit', async function(ev) {
                            ev.preventDefault();
                            if (pending) return;
                            pending = true;
                            var submit = document.querySelector('button[form="' + cfg.formId + '"]');
                            if (submit) submit.disabled = true;
                            var message = 'No se pudo guardar la alergia. Intentá nuevamente.';
                            try {
                                var response = await fetch(form.action, {
                                    method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { Accept: 'application/json' }
                                });
                                if (response.status === 200 && !response.redirected && /^application\/json(?:\s*;|\s*$)/i.test(response.headers.get('content-type') || '')) {
                                    var result = await response.json();
                                    if (result && typeof result === 'object' && !Array.isArray(result) && typeof result.redirect === 'string' && result.redirect.trim()) {
                                        var target = new URL(result.redirect, location.href);
                                        if (target.origin === location.origin) { location.assign(target.href); return; }
                                    }
                                }
                                if (response.status === 409) message = await response.text();
                            } catch (error) {
                                // The server outcome is unknown; never retry automatically.
                            }
                            if (form.isConnected) {
                                showErr(message);
                                if (errEl) { errEl.tabIndex = -1; errEl.focus(); }
                                if (submit) submit.disabled = false;
                            }
                            pending = false;
                        });
                    }

                    if (key === 'vacuna') {
                        var est = document.getElementById('vac-estado-select');
                        var fec = document.getElementById('vac-fecha-input');
                        var syncVac = function() {
                            var pend = est && est.value === 'Pendiente';
                            if (fec) {
                                fec.disabled = pend;
                                fec.required = !pend;
                                if (pend) fec.value = '';
                            }
                        };
                        if (est) est.addEventListener('change', syncVac);
                        syncVac();
                        var vaccinePending = false;
                        form.addEventListener('submit', async function(ev) {
                            ev.preventDefault();
                            if (vaccinePending) return;
                            vaccinePending = true;
                            var submit = document.querySelector('button[form="' + cfg.formId + '"]');
                            if (submit) submit.disabled = true;
                            var message = 'No se pudo guardar la vacuna. Intentá nuevamente.';
                            try {
                                var response = await fetch(form.action, {
                                    method: 'POST', body: new FormData(form), credentials: 'same-origin'
                                });
                                if (response.ok && response.redirected && new URL(response.url).origin === location.origin) {
                                    location.assign(response.url);
                                    return;
                                }
                                if (response.status === 409) message = await response.text();
                            } catch (error) {
                                // The server outcome is unknown; never retry automatically.
                            }
                            if (form.isConnected) {
                                showErr(message);
                                if (errEl) { errEl.tabIndex = -1; errEl.focus(); }
                                if (submit) submit.disabled = false;
                            }
                            vaccinePending = false;
                        });
                    }

                    if (key === 'apto') {
                        form.addEventListener('submit', function(ev) {
                            var em = document.getElementById('apto-fecha-emision');
                            var ve = document.getElementById('apto-fecha-vencimiento');
                            if (em && ve && em.value && ve.value && ve.value <= em.value) {
                                ev.preventDefault();
                                showErr('La fecha de vencimiento debe ser posterior a la fecha de emisión.');
                            }
                        });
                    }

                    if (key === 'cardio') {
                        var resSel = document.getElementById('cardio-resultado-select');
                        var indInp = document.getElementById('cardio-indicaciones-input');
                        var indTag = document.getElementById('cardio-indicaciones-tag');
                        var syncCardio = function() {
                            var nonNormal = resSel && resSel.value !== 'Normal';
                            if (indInp) indInp.required = !!nonNormal;
                            if (indTag) {
                                indTag.textContent = nonNormal ? '(Obligatorio para este resultado)' : '(opcional si es Normal)';
                                indTag.style.color = nonNormal ? 'var(--danger-text)' : 'var(--text-muted)';
                            }
                        };
                        if (resSel) resSel.addEventListener('change', syncCardio);
                        syncCardio();
                        form.addEventListener('submit', function(ev) {
                            if (resSel && resSel.value !== 'Normal' && indInp && !indInp.value.trim()) {
                                ev.preventDefault();
                                showErr('Ante un resultado no normal es obligatorio ingresar indicaciones médicas de cuidado.');
                            }
                        });
                    }
                });
            });
        });
        </script>
    <?php endif; ?>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main>
</body>
</html>
<?php endif; ?>
