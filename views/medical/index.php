<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ficha Médica 3FN — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <style>
        .med-section { background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 25px; }
        .med-badge { padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 0.9em; }
        .badge-red { background: #fadbd8; color: #78281f; }
        .badge-green { background: #d4edda; color: #155724; }
    </style>
</head>
<body>
<main>
    <h1>Ficha Médica Infantil (CU-31 a CU-35)</h1>
    <nav>
        <a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int)$r['infante']['id_infante'] ?>">Ver Legajo</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes">Padrón de Infantes</a>
    </nav>

    <h2>Infante: <?= escape($r['infante']['apellido'] . ', ' . $r['infante']['nombre']) ?> (DNI <?= escape($r['infante']['dni']) ?>)</h2>

    <?php if ($error !== ''): ?>
        <p role="alert" style="color: red;"><?= escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p role="status" style="color: green; font-weight: bold;"><?= escape($success) ?></p>
    <?php endif; ?>

    <!-- CU-31: Cabecera Ficha Médica Básica -->
    <div class="med-section">
        <h3>1. Datos Clínicos Basales (CU-31)</h3>
        <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/medica/basica">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <input type="hidden" name="id_infante" value="<?= (int)$r['infante']['id_infante'] ?>">
            <label>Grupo Sanguíneo:
                <select name="grupo_sanguineo">
                    <?php foreach (['A', 'B', 'AB', 'O'] as $g): ?>
                        <option value="<?= $g ?>" <?= ($r['ficha']['grupo_sanguineo'] ?? 'O') === $g ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Factor RH:
                <select name="factor_rh">
                    <option value="+" <?= ($r['ficha']['factor_rh'] ?? '+') === '+' ? 'selected' : '' ?>>Positivo (+)</option>
                    <option value="-" <?= ($r['ficha']['factor_rh'] ?? '+') === '-' ? 'selected' : '' ?>>Negativo (-)</option>
                </select>
            </label>
            <label>Peso (kg):
                <input type="number" step="0.1" name="peso_kg" value="<?= (float)($r['ficha']['peso_kg'] ?? 0) ?>" required>
            </label>
            <label>Talla (cm):
                <input type="number" step="0.1" name="talla_cm" value="<?= (float)($r['ficha']['talla_cm'] ?? 0) ?>" required>
            </label>
            <label>
                <input type="checkbox" name="derivacion_caps23" value="1" <?= !empty($r['ficha']['derivacion_caps23']) ? 'checked' : '' ?>> Derivación CAPS Nº 23
            </label>
            <label>Seguimiento Escuela Especial Nº 45:
                <input type="text" name="seguimiento_escuela45" value="<?= escape($r['ficha']['seguimiento_escuela45'] ?? '') ?>">
            </label>
            <button type="submit">Actualizar Datos Basales</button>
        </form>
    </div>

    <?php if ($r['ficha']): ?>
        <!-- CU-32: Carnet de Vacunación -->
        <div class="med-section">
            <h3>2. Carnet de Vacunación Digital (CU-32)</h3>
            <?php if (!empty($r['vacunas'])): ?>
                <ul>
                    <?php foreach ($r['vacunas'] as $v): ?>
                        <li>
                            <strong><?= escape($v['nombre_vacuna']) ?></strong> (<?= escape($v['dosis']) ?>):
                            <span class="med-badge <?= $v['estado_vacunacion'] === 'Aplicada' ? 'badge-green' : 'badge-red' ?>">
                                <?= escape($v['estado_vacunacion']) ?>
                            </span>
                            <?= $v['fecha_aplicacion'] ? ' - Fecha: ' . escape($v['fecha_aplicacion']) : '' ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p><em>Sin vacunas registradas en el carnet digital.</em></p>
            <?php endif; ?>

            <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/medica/componente">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <input type="hidden" name="id_ficha" value="<?= (int)$r['ficha']['id_ficha'] ?>">
                <input type="hidden" name="id_infante" value="<?= (int)$r['infante']['id_infante'] ?>">
                <input type="hidden" name="component_type" value="vacuna">
                <input type="text" name="nombre_vacuna" placeholder="Ej: Triple Viral" required>
                <input type="text" name="dosis" placeholder="Ej: 1ra Dosis" required>
                <select name="estado_vacunacion">
                    <option value="Aplicada">Aplicada</option>
                    <option value="Pendiente">Pendiente</option>
                </select>
                <input type="date" name="fecha_aplicacion" value="<?= date('Y-m-d') ?>">
                <button type="submit">+ Agregar Vacuna</button>
            </form>
        </div>

        <!-- CU-33: Alergias Alimentarias -->
        <div class="med-section">
            <h3>3. Alergias e Intolerancias Alimentarias (CU-33)</h3>
            <p><em>Sincronizado en tiempo real con las alertas de comedor (CU-36).</em></p>
            <?php if (!empty($r['alergias'])): ?>
                <ul>
                    <?php foreach ($r['alergias'] as $al): ?>
                        <li>
                            <strong>Alérgeno:</strong> <?= escape($al['alergeno_prohibido']) ?> |
                            <strong>Dieta sustituta:</strong> <?= escape($al['dieta_sustituta']) ?> |
                            <span class="med-badge badge-red">Severidad: <?= escape($al['nivel_gravedad']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p><em>Sin restricciones alimentarias registradas.</em></p>
            <?php endif; ?>

            <?php if (!empty($canAddApto)): ?>
                <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/medica/componente">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="id_ficha" value="<?= (int)$r['ficha']['id_ficha'] ?>">
                    <input type="hidden" name="id_infante" value="<?= (int)$r['infante']['id_infante'] ?>">
                    <input type="hidden" name="component_type" value="alergia">
                    <input type="text" name="alergeno_prohibido" maxlength="100" placeholder="Alérgeno (ej: APLV, Maní, Celíaco)" required>
                    <input type="text" name="dieta_sustituta" maxlength="255" placeholder="Dieta sustituta obligatoria" required>
                    <select name="nivel_gravedad">
                        <?php foreach (MedicalRecord::NIVELES_ALERGIA as $niv): ?>
                            <option value="<?= escape($niv) ?>" <?= $niv === 'Moderada' ? 'selected' : '' ?>><?= escape($niv) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">+ Registrar Alergia Comedor</button>
                </form>
            <?php endif; ?>
        </div>

        <!-- CU-34: Apto Físico Anual -->
        <div class="med-section">
            <h3>4. Certificados de Apto Físico (CU-34)</h3>
            <?php if (!empty($r['aptos'])): ?>
                <ul>
                    <?php foreach ($r['aptos'] as $ap): ?>
                        <li>
                            <strong>Profesional:</strong> <?= escape($ap['profesional_firmante']) ?> (MP <?= escape($ap['matricula_profesional']) ?>) |
                            <strong>Emisión:</strong> <?= escape($ap['fecha_emision']) ?> |
                            <strong>Vencimiento:</strong> <?= escape($ap['fecha_vencimiento']) ?>
                            <?php if (!empty($ap['observaciones'])): ?>
                                <br><em>Observaciones:</em> <?= escape($ap['observaciones']) ?>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p><em>Sin certificados de apto físico registrados.</em></p>
            <?php endif; ?>

            <?php if (!empty($canAddApto)): ?>
                <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/medica/componente">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="id_ficha" value="<?= (int)$r['ficha']['id_ficha'] ?>">
                    <input type="hidden" name="id_infante" value="<?= (int)$r['infante']['id_infante'] ?>">
                    <input type="hidden" name="component_type" value="apto">
                    <label>Profesional Firmante:
                        <input type="text" name="profesional_firmante" maxlength="100" placeholder="Ej: Dra. Juana Manso" required>
                    </label>
                    <label>Matrícula Profesional:
                        <input type="text" name="matricula_profesional" maxlength="40" placeholder="Ej: MP-7788" required>
                    </label>
                    <label>Fecha de Emisión:
                        <input type="date" name="fecha_emision" required>
                    </label>
                    <label>Fecha de Vencimiento:
                        <input type="date" name="fecha_vencimiento" required>
                    </label>
                    <label>Observaciones Clínicas:
                        <input type="text" name="observaciones" maxlength="255" placeholder="Observaciones opcionales">
                    </label>
                    <button type="submit">+ Registrar Apto Físico</button>
                </form>
            <?php endif; ?>
        </div>

        <!-- CU-35: Estudio de Cardiograma -->
        <div class="med-section">
            <h3>5. Estudio de Cardiograma (ECG Obligatorio — CU-35)</h3>
            <?php if (!empty($r['cardio'])): ?>
                <?php foreach ($r['cardio'] as $c): ?>
                    <p>
                        Fecha: <?= escape($c['fecha_estudio'] ?? '') ?> | Cardiólogo/a: <?= escape($c['cardiologo_firmante'] ?? '') ?> (MP <?= escape($c['matricula_profesional'] ?? '') ?>) |
                        <strong>Resultado:</strong> <span class="med-badge <?= ($c['resultado_diagnostico'] ?? '') === 'Normal' ? 'badge-green' : 'badge-red' ?>"><?= escape($c['resultado_diagnostico'] ?? '') ?></span>
                        <?= !empty($c['indicaciones_cuidado']) ? '<br>Indicaciones: ' . escape($c['indicaciones_cuidado']) : '' ?>
                    </p>
                <?php endforeach; ?>
            <?php else: ?>
                <p><em>Sin estudio cardiológico registrado.</em></p>
            <?php endif; ?>

            <?php if (!empty($canAddApto)): ?>
                <form method="post" action="<?= escape(BASE_PATH) ?>/infantes/medica/componente">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="id_ficha" value="<?= (int)$r['ficha']['id_ficha'] ?>">
                    <input type="hidden" name="id_infante" value="<?= (int)$r['infante']['id_infante'] ?>">
                    <input type="hidden" name="component_type" value="cardio">
                    <label>Fecha de Estudio:
                        <input type="date" name="fecha_estudio" value="<?= date('Y-m-d') ?>" required>
                    </label>
                    <label>Cardiólogo/a Firmante:
                        <input type="text" name="cardiologo_firmante" maxlength="100" placeholder="Médico/a Cardiólogo/a" required>
                    </label>
                    <label>Matrícula Profesional:
                        <input type="text" name="matricula_profesional" maxlength="40" placeholder="Matrícula Profesional" required>
                    </label>
                    <label>Resultado Diagnóstico:
                        <select name="resultado_diagnostico">
                            <?php foreach (MedicalRecord::RESULTADOS_CARDIO as $res): ?>
                                <option value="<?= escape($res) ?>"><?= escape($res) ?><?= $res !== 'Normal' ? ' (Exige indicaciones)' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Indicaciones Médicas de Cuidado:
                        <input type="text" name="indicaciones_cuidado" maxlength="255" placeholder="Indicaciones médicas de cuidado">
                    </label>
                    <button type="submit">+ Registrar Estudio Cardiológico</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
