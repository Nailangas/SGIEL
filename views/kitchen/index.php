<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Tablero de Raciones y Alertas de Comedor';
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
        .card-emerald { background: #117A65; }
        .card-orange { background: #4A235A; }
        .allergy-alert { border-left: 6px solid #4A235A; background: #fadbd8; padding: 12px; margin-bottom: 10px; border-radius: 4px; }
    </style>
</head>
<body>
<main>
    <h1>Tablero de Raciones y Alertas de Comedor <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre comedor bromatológico"></i><span class="sgiel-tooltip-content">Calcula raciones estándar y especiales por alergias alimentarias sin exponer diagnósticos clínicos (Ley N° 25.326). Podés emitir la orden y descargar el PDF.</span></span></h1>
    <nav>
        <a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/asistencia">Toma de Asistencia</a>
    </nav>
<?php } ?>

<style>
    .k-diet-alert { background: #fff; color: #222; border: 2px solid #444; border-left-width: 6px; padding: 16px; margin-bottom: 12px; border-radius: 8px; overflow-wrap: anywhere; }
    .k-diet-alert .k-diet-person { display: block; font-size: 1.1rem; margin-bottom: 10px; }
    .k-diet-alert .k-diet-label { display: block; font-weight: bold; }
    .k-diet-alert .k-diet-restriction { display: block; font-size: 1.35rem; line-height: 1.4; margin: 4px 0 10px; }
    .k-diet-alert .k-diet-substitute { display: block; font-weight: bold; margin-bottom: 8px; }
    .k-diet-alert .k-diet-severity { display: block; font-size: 0.9rem; }
    .k-card__badge { display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 999px; background: rgba(255, 255, 255, 0.16); border: 1px solid rgba(255, 255, 255, 0.28); margin: 0 auto 0.55rem; font-size: 1.05rem; }
    @media print {
        .k-diet-alert { break-inside: avoid; page-break-inside: avoid; border-color: #000; }
    }
</style>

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

    <?php $kitchenPdfUrl = BASE_PATH . '/comedor/pdf?' . http_build_query(['fecha' => $date, 'turno' => $shift]); ?>
    <div class="card" style="background: var(--surface); border: 1px solid var(--border); border-top: 5px solid #1E4D2B; border-radius: var(--radius-lg); padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow);">
        <div style="display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
            <form method="get" action="<?= escape(BASE_PATH) ?>/comedor" style="display: flex; gap: 0.85rem; align-items: flex-end; flex-wrap: wrap; margin: 0;">
                <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 700; font-size: 0.86rem; color: var(--text); margin: 0;">Fecha:
                    <input type="date" name="fecha" value="<?= escape($date) ?>" required style="margin: 0; padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: 10px; font-size: 0.92rem; background: var(--surface); color: var(--text);">
                </label>
                <label style="display: flex; flex-direction: column; gap: 0.25rem; font-weight: 700; font-size: 0.86rem; color: var(--text); margin: 0;">Turno:
                    <select name="turno" style="margin: 0; padding: 0.5rem 0.75rem; border: 1.5px solid var(--border); border-radius: 10px; font-size: 0.92rem; background-color: var(--surface); color: var(--text);">
                        <option value="Manana" <?= $shift === 'Manana' ? 'selected' : '' ?>>Mañana</option>
                        <option value="Tarde" <?= $shift === 'Tarde' ? 'selected' : '' ?>>Tarde</option>
                    </select>
                </label>
                <button type="submit" class="btn btn-primary" style="margin: 0; background-color: #1E4D2B; color: #ffffff; padding: 0.58rem 1.15rem; border: none; border-radius: 10px; font-weight: 700; cursor: pointer;"><i class="fa-solid fa-magnifying-glass"></i> Consultar Raciones</button>
            </form>

            <div style="display: flex; gap: 0.65rem; align-items: center; flex-wrap: wrap;">
                <form method="post" action="<?= escape(BASE_PATH) ?>/comedor/emitir" style="margin: 0;">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="fecha" value="<?= escape($date) ?>">
                    <input type="hidden" name="turno" value="<?= escape($shift) ?>">
                    <button type="submit" class="btn btn-accent" style="margin: 0; background-color: #4A235A; color: #ffffff; padding: 0.58rem 1.25rem; border: none; border-radius: 10px; font-weight: 700; cursor: pointer;"><i class="fa-solid fa-utensils"></i> Emitir Orden de Comedor</button>
                </form>
                <a href="<?= escape($kitchenPdfUrl) ?>" data-pdf-modal data-pdf-title="Instructivo Operativo de Cocina" class="btn btn-secondary" style="margin: 0; padding: 0.58rem 1.15rem; font-size: 0.88rem; border-radius: 10px; text-decoration: none;"><i class="fa-solid fa-file-pdf" style="color: #dc2626;"></i> Instructivo Operativo PDF (A4)</a>
            </div>
        </div>
    </div>

    <div style="background: var(--surface-alt); border: 1px solid var(--border); border-left: 5px solid #1E4D2B; padding: 0.85rem 1.25rem; border-radius: var(--radius-lg); margin-bottom: 1.5rem; font-size: 0.88rem; color: var(--text-muted); box-shadow: var(--shadow);">
        <p style="margin: 0;"><em><i class="fa-solid fa-shield-halved mr-1" style="color: #1E4D2B;"></i> En cumplimiento de la Ley N° 25.326 de Protección de Datos Personales, el personal de cocina visualiza únicamente las restricciones alimentarias y la dieta sustituta, sin acceso al historial clínico del menor.</em></p>
    </div>

    <div class="k-metrics">
        <div class="k-card card-green">
            <div class="k-card__badge"><i class="fa-solid fa-children"></i></div>
            <div style="font-weight: 700; font-size: 0.82rem; letter-spacing: 0.05em; text-transform: uppercase;">TOTAL INFANTES PRESENTES</div>
            <div class="k-num"><?= (int)$orden['total_presentes'] ?></div>
            <div style="font-size: 0.8rem; opacity: 0.9;">asistencias relevadas</div>
        </div>
        <div class="k-card card-emerald" style="background: linear-gradient(135deg, #117A65 0%, #0E6251 100%);">
            <div class="k-card__badge"><i class="fa-solid fa-utensils"></i></div>
            <div style="font-weight: 700; font-size: 0.82rem; letter-spacing: 0.05em; text-transform: uppercase;">MENÚS ESTÁNDAR / COMUNES</div>
            <div class="k-num"><?= (int)$orden['raciones_estandar'] ?></div>
            <div style="font-size: 0.8rem; opacity: 0.9;">raciones generales</div>
        </div>
        <div class="k-card card-orange">
            <div class="k-card__badge"><i class="fa-solid fa-triangle-exclamation"></i></div>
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

    <section class="card" aria-labelledby="k-roster-heading" style="padding: 1.5rem; margin-bottom: 1.5rem;">
        <h2 id="k-roster-heading">Listado de presentes</h2>
        <p>Fecha: <?= escape($date) ?> · Turno: <?= escape($shift === 'Manana' ? 'Mañana' : $shift) ?></p>
        <?php if (empty($roster)): ?>
            <p>No hay infantes presentes para la fecha y el turno seleccionados.</p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead><tr><th scope="col">Apellido y nombre</th><th scope="col">Sala</th><th scope="col">Menú</th></tr></thead>
                    <tbody>
                    <?php foreach ($roster as $person): ?>
                        <tr><td><?= escape($person['apellido'] . ', ' . $person['nombre']) ?></td><td><?= escape($person['nombre_espacio']) ?></td><td><?= !empty($person['especial']) ? 'Especial' : 'Común' ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- Historial de Órdenes de Comedor Emitidas (orden_comedor) -->
    <?php if (!empty($recentOrders)): ?>
    <div class="card" style="background: var(--surface); border: 1px solid var(--border); border-top: 4px solid #1E4D2B; border-radius: var(--radius-lg); padding: 1.35rem 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm);">
        <h2 style="font-weight: 800; font-size: 1.15rem; margin: 0 0 0.75rem; color: #1E4D2B;">
            <i class="fa-solid fa-clock-rotate-left mr-1"></i> Historial de Órdenes Emitidas
        </h2>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; margin: 0; font-size: 0.85rem;">
                <thead>
                    <tr style="border-bottom: 2px solid var(--border); text-align: left;">
                        <th style="padding: 0.5rem 0.7rem;">Fecha</th>
                        <th style="padding: 0.5rem 0.7rem;">Turno</th>
                        <th style="padding: 0.5rem 0.7rem; text-align: right;">Presentes</th>
                        <th style="padding: 0.5rem 0.7rem; text-align: right;">Estándar</th>
                        <th style="padding: 0.5rem 0.7rem; text-align: right;">Especiales</th>
                        <th style="padding: 0.5rem 0.7rem;">Emitida</th>
                        <th style="padding: 0.5rem 0.7rem; text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $ro):
                        $roFecha = (string)$ro['fecha'];
                        $roTurno = (string)$ro['turno'];
                    ?>
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 0.5rem 0.7rem; font-weight: 700; white-space: nowrap;"><?= escape(function_exists('format_date_ar') ? format_date_ar($roFecha) : $roFecha) ?></td>
                            <td style="padding: 0.5rem 0.7rem;"><?= escape($roTurno === 'Manana' ? 'Mañana' : $roTurno) ?></td>
                            <td style="padding: 0.5rem 0.7rem; text-align: right; font-weight: 700;"><?= (int)$ro['total_presentes'] ?></td>
                            <td style="padding: 0.5rem 0.7rem; text-align: right;"><?= (int)$ro['raciones_estandar'] ?></td>
                            <td style="padding: 0.5rem 0.7rem; text-align: right; color: #4A235A; font-weight: 700;"><?= (int)$ro['raciones_especiales_alergia'] ?></td>
                            <td style="padding: 0.5rem 0.7rem; white-space: nowrap; color: var(--text-muted); font-size: 0.8rem;"><?= escape(function_exists('format_datetime_ar') ? format_datetime_ar((string)$ro['generado_en']) : (string)$ro['generado_en']) ?></td>
                            <td style="padding: 0.5rem 0.7rem; text-align: right; white-space: nowrap;">
                                <a href="<?= escape(BASE_PATH . '/comedor?' . http_build_query(['fecha' => $roFecha, 'turno' => $roTurno])) ?>" class="btn btn-secondary" style="margin: 0; padding: 0.28rem 0.6rem; font-size: 0.76rem; text-decoration: none;">Ver</a>
                                <a href="<?= escape(BASE_PATH . '/comedor/pdf?' . http_build_query(['fecha' => $roFecha, 'turno' => $roTurno])) ?>" data-pdf-modal data-pdf-title="Instructivo Cocina <?= escape($roFecha) ?>" class="btn btn-pdf" style="margin: 0 0 0 0.25rem; padding: 0.28rem 0.6rem; font-size: 0.76rem; text-decoration: none;">PDF</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main>
</body>
</html>
<?php endif; ?>
