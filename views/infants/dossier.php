<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Legajo Integral de Infante';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Legajo Integral de Infante — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
<h1>Legajo Integral de Infante</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>

<style>
    .dossier-toolbar {
        display: flex; justify-content: space-between; align-items: center;
        flex-wrap: wrap; gap: 0.65rem; margin-bottom: 1.25rem;
    }
    .dossier-btn-group {
        display: inline-flex; flex-wrap: wrap; gap: 0.45rem; align-items: center;
    }
    .dossier-btn-group .btn {
        margin: 0; padding: 0.42rem 0.82rem; font-size: 0.84rem;
    }
    .dossier-box { background: var(--surface); padding: 22px; border: 1.5px solid var(--border); border-top: 4px solid var(--primary); border-radius: var(--radius-lg); margin-bottom: 20px; box-shadow: var(--shadow); }
    .dossier-title { border-bottom: 2px solid var(--border); padding-bottom: 8px; color: var(--accent); font-size: 1.25rem; font-weight: 800; margin-top: 0; }
    .badge-active { background: var(--success-bg); color: var(--success-text); padding: 4px 10px; border-radius: 9999px; font-weight: 800; border: 1px solid var(--success); font-size: 0.8rem; display: inline-flex; align-items: center; }
    .dossier-email-box {
        margin-top: 0.85rem; background: var(--surface-alt); border: 1px solid var(--border);
        border-radius: var(--radius); padding: 0.85rem 1rem;
    }
    .dossier-email-box summary {
        cursor: pointer; font-weight: 700; color: var(--primary);
    }
    .dossier-email-box label {
        color: var(--text); font-weight: 600; font-size: 0.88rem; margin: 0;
    }
    .dossier-email-box input[type="email"],
    .dossier-email-box input[type="text"],
    .dossier-email-box textarea {
        width: 100%; margin-top: 0.3rem; padding: 0.55rem 0.75rem;
        background: var(--surface); color: var(--text);
        border: 1.5px solid var(--border); border-radius: var(--radius);
        font-family: inherit; font-size: 0.92rem;
    }
</style>

<div class="dossier-toolbar">
    <div class="dossier-btn-group">
        <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn btn-secondary">&larr; Padrón de Infantes</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes/ficha-pdf?id=<?= (int)$d['id_infante'] ?>" data-pdf-modal data-pdf-title="Ficha Individual — <?= escape($d['apellido'] . ', ' . $d['nombre']) ?>" data-pdf-scope="Ficha oficial completada con los datos del infante y su tutor responsable." class="btn btn-pdf"><i class="fa-solid fa-file-pdf mr-1"></i> Ficha PDF</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes/observaciones?id=<?= (int)$d['id_infante'] ?>" class="btn btn-secondary"><i class="fa-solid fa-book-open mr-1"></i> Observaciones pedagógicas</a>
        <?php if ($userRole === 'SuperAdmin'): ?>
            <a href="<?= escape(BASE_PATH) ?>/infantes/medica?id=<?= (int)$d['id_infante'] ?>" class="btn btn-accent"><i class="fa-solid fa-notes-medical mr-1"></i> Ficha Médica y Vacunas</a>
        <?php else: ?>
            <a href="<?= escape(BASE_PATH) ?>/salud-preventiva?id=<?= (int)$d['id_infante'] ?>" class="btn btn-accent"><i class="fa-solid fa-heart-pulse mr-1"></i> Salud preventiva</a>
        <?php endif; ?>
    </div>
    <?php if ($userRole === 'SuperAdmin' || ($canArchive ?? false)): ?>
        <div class="dossier-btn-group">
            <?php if ($userRole === 'SuperAdmin'): ?>
                <a href="<?= escape(BASE_PATH) ?>/infantes/editar?id=<?= (int)$d['id_infante'] ?>" class="btn btn-secondary"><i class="fa-solid fa-pen-to-square mr-1"></i> Editar infante</a>
                <a href="<?= escape(BASE_PATH) ?>/infantes/custodia?id=<?= (int)$d['id_infante'] ?>" class="btn btn-secondary"><i class="fa-solid fa-shield-halved mr-1"></i> Historial de custodia</a>
                <a href="<?= escape(BASE_PATH) ?>/infantes/matricular?id_infante=<?= (int)$d['id_infante'] ?>" class="btn btn-secondary"><i class="fa-solid fa-id-card mr-1"></i> Matricular</a>
                <?php if (($d['estado_expediente'] ?? '') === 'Baja Logica'): ?>
                    <a href="<?= escape(BASE_PATH) ?>/infantes/lote?dni=<?= urlencode((string)$d['dni']) ?>&amp;estado=Baja+Logica" class="btn btn-primary" style="background-color: #1E4D2B; color: #ffffff;"><i class="fa-solid fa-rotate-left mr-1"></i> Reactivar expediente</a>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($canArchive ?? false): ?>
                <a href="<?= escape(BASE_PATH) ?>/infantes/baja?id=<?= (int)$d['id_infante'] ?>" class="btn btn-secondary" style="color: var(--danger); border-color: var(--danger);"><i class="fa-solid fa-user-xmark mr-1"></i> Dar de baja matrícula</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

    <?php if ($success !== ''): ?>
        <div role="status" class="alert alert-success" style="margin-bottom: 1rem;"><i class="fa-solid fa-circle-check mr-1"></i> <?= escape($success) ?></div>
    <?php endif; ?>

    <div class="dossier-box">
        <h2 class="dossier-title">Datos Filiatorios del Infante <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre el legajo integral"></i><span class="sgiel-tooltip-content">Reúne datos filiatorios, tutor, matrícula, custodia de hoy y salud según el perfil del usuario (Ley N° 25.326).</span></span></h2>
        <p><strong>Apellido y Nombre:</strong> <?= escape($d['apellido'] . ', ' . $d['nombre']) ?></p>
        <p><strong>DNI:</strong> <?= escape($d['dni']) ?></p>
        <p><strong>Fecha de Nacimiento:</strong> <span data-iso="<?= escape($d['fecha_nacimiento']) ?>" title="<?= escape($d['fecha_nacimiento']) ?>"><?= escape(format_date_ar($d['fecha_nacimiento'])) ?></span> (<?= (int)$d['edad'] ?> años)</p>
        <?php if (!empty($d['escuela_contra_turno'])): ?>
            <p><strong>Escuela Contraturno:</strong> <?= escape((string)$d['escuela_contra_turno']) ?></p>
        <?php endif; ?>
        <?php if (!empty($d['autorizados_retiro'])): ?>
            <p><strong>Autorizados para Retiro:</strong> <?= escape((string)$d['autorizados_retiro']) ?></p>
        <?php endif; ?>
        <p><strong>Estado del Expediente:</strong> <span class="badge-active"><?= escape($d['estado_expediente']) ?></span></p>
        <?php if (!empty($d['fecha_baja']) || !empty($d['motivo_baja'])): ?>
            <p style="color: var(--danger);"><strong>Registro de Baja:</strong> <?= !empty($d['fecha_baja']) ? escape(format_date_ar((string)$d['fecha_baja'])) : '' ?><?= !empty($d['motivo_baja']) ? ' — ' . escape((string)$d['motivo_baja']) : '' ?></p>
        <?php endif; ?>
    </div>

    <?php $canSeeFullTutor = in_array($userRole, ['SuperAdmin', 'Directora'], true); ?>
    <div class="dossier-box">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; border-bottom: 2px solid var(--border); padding-bottom: 8px; margin-bottom: 0.85rem;">
            <h2 class="dossier-title" style="border-bottom: none; padding-bottom: 0; margin: 0;">Tutor Responsable</h2>
            <?php if ($canSeeFullTutor && !empty($d['id_tutor'])): ?>
                <a href="<?= escape(BASE_PATH) ?>/tutores/editar?id=<?= (int)$d['id_tutor'] ?>" class="btn btn-secondary" style="margin: 0; padding: 0.3rem 0.72rem; font-size: 0.8rem;"><i class="fa-solid fa-pen-to-square mr-1"></i> Editar tutor</a>
            <?php endif; ?>
        </div>
        <p><strong>Nombre completo:</strong> <?= escape($d['tutor_apellido'] . ', ' . $d['tutor_nombre']) ?><?php if ($canSeeFullTutor): ?> (DNI <?= escape($d['tutor_dni']) ?>)<?php endif; ?></p>
        <?php if ($canSeeFullTutor): ?><p><strong>Parentesco:</strong> <?= escape($d['tutor_parentesco'] ?? 'No especificado') ?></p><?php endif; ?>
        <p><strong>Teléfono WhatsApp:</strong>
            <?php if (!empty($d['tutor_telefono'])):
                $wUrl = WhatsAppContact::url((string)$d['tutor_telefono']);
                if ($wUrl): ?>
                    <span><?= escape($d['tutor_telefono']) ?></span>
                    <a href="<?= escape($wUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn" style="margin: 0 0 0 0.45rem; background-color: #25D366; color: #ffffff; font-weight: 700; font-size: 0.78rem; padding: 0.25rem 0.65rem; border-radius: 7px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.3rem;"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                <?php else: ?>
                    <?= escape($d['tutor_telefono']) ?>
                <?php endif;
            else: ?>
                <em>Sin teléfono registrado</em>
            <?php endif; ?>
        </p>
        <?php if ($canSeeFullTutor): ?><p><strong>Domicilio / Barrio:</strong> <?= escape($d['tutor_domicilio'] ?? '-') ?></p><?php endif; ?>
        <?php if ($canSeeFullTutor): ?>
            <p><strong>Correo electrónico:</strong> <?= !empty($d['tutor_email']) ? escape((string)$d['tutor_email']) : '<em>Sin correo registrado</em>' ?></p>
            <?php if (!empty($d['id_tutor'])): ?>
                <details class="dossier-email-box">
                    <summary><i class="fa-solid fa-envelope mr-1"></i> Enviar correo electrónico al tutor</summary>
                    <form method="post" action="<?= escape(BASE_PATH) ?>/tutores/notificar-correo" style="margin-top: 0.85rem; display: flex; flex-direction: column; gap: 0.7rem;">
                        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                        <input type="hidden" name="id_tutor" value="<?= (int)$d['id_tutor'] ?>">
                        <input type="hidden" name="id_infante" value="<?= (int)$d['id_infante'] ?>">
                        <input type="hidden" name="return_to" value="/infantes/legajo?id=<?= (int)$d['id_infante'] ?>">
                        <label>Correo destinatario
                            <input type="email" name="destinatario" maxlength="120" value="<?= escape((string)($d['tutor_email'] ?? '')) ?>" placeholder="tutor@correo.com" required>
                        </label>
                        <label style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.84rem; font-weight: 500; cursor: pointer;">
                            <input type="checkbox" name="guardar_email" value="1" <?= empty($d['tutor_email']) ? 'checked' : '' ?> style="width: auto; margin: 0;"> Guardar/actualizar este correo en la ficha del tutor
                        </label>
                        <label>Asunto
                            <input type="text" name="asunto" maxlength="150" value="Comunicación institucional — <?= escape($d['apellido'] . ', ' . $d['nombre']) ?>" required>
                        </label>
                        <label>Mensaje
                            <textarea name="mensaje" rows="4" maxlength="2000" placeholder="Escribí el mensaje para el tutor responsable..." required></textarea>
                        </label>
                        <div>
                            <button type="submit" class="btn btn-primary" style="background-color: #1E4D2B; color: #ffffff; margin: 0;"><i class="fa-solid fa-paper-plane mr-1"></i> Enviar correo</button>
                        </div>
                    </form>
                </details>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="dossier-box">
        <h2 class="dossier-title">Matrícula y Espacio Formativo</h2>
        <?php if ($d['matricula']): ?>
            <p><strong>Salita actual:</strong> <?= escape($d['matricula']['nombre_espacio']) ?></p>
            <p><strong>Ciclo lectivo:</strong> <?= (int)$d['matricula']['ciclo_lectivo'] ?></p>
            <p><strong>Fecha de alta:</strong> <span data-iso="<?= escape($d['matricula']['fecha_alta']) ?>" title="<?= escape($d['matricula']['fecha_alta']) ?>"><?= escape(format_date_ar($d['matricula']['fecha_alta'])) ?></span></p>
            <p><strong>Estado de matrícula:</strong> <span class="badge-active"><?= escape($d['matricula']['estado_matricula']) ?></span></p>

            <h3>Cadena de Custodia Infantil Ex-Ante (Hoy)</h3>
            <?php if (!empty($d['custodia_hoy'])): ?>
                <ul>
                    <?php foreach ($d['custodia_hoy'] as $c): ?>
                        <li>
                            <strong>Turno <?= escape($c['turno'] === 'Manana' ? 'Mañana' : (string)$c['turno']) ?>:</strong> <?= escape($c['aux_apellido'] . ', ' . $c['aux_nombre']) ?>
                            (Tel: <?= escape($c['aux_telefono']) ?>)
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p><em>No hay auxiliares asignadas a cargo de esta salita en la fecha actual.</em></p>
            <?php endif; ?>
        <?php else: ?>
            <p><em>El menor no registra matrícula activa en el ciclo lectivo vigente.</em></p>
            <?php if ($userRole === 'SuperAdmin'): ?>
                <a href="<?= escape(BASE_PATH) ?>/infantes/matricular?id_infante=<?= (int)$d['id_infante'] ?>" class="btn btn-accent">Iniciar trámite de matriculación</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>

<?php $clinical = $d['clinica'] ?? ['nivel' => 'ninguno']; ?>
<?php if ($clinical['nivel'] !== 'ninguno'): ?>
    <section class="dossier-box" aria-label="Resumen clínico">
        <h2 class="dossier-title"><?= $clinical['nivel'] === 'completo' ? 'Resumen médico' : 'Información preventiva' ?></h2>
        <?php if ($clinical['nivel'] === 'no_disponible'): ?>
            <p role="status">Resumen clínico no disponible: esquema incompleto.</p>
        <?php else: ?>
            <?php if ($clinical['nivel'] === 'completo'): ?>
                <?php if ($clinical['ficha']): $f = $clinical['ficha']; ?>
                    <p><strong>Grupo sanguíneo:</strong> <?= escape($f['grupo_sanguineo'] . $f['factor_rh']) ?></p>
                    <p><strong>Peso / talla:</strong> <?= escape((string)$f['peso_kg']) ?> kg / <?= escape((string)$f['talla_cm']) ?> cm</p>
                    <p><strong>Derivación CAPS 23:</strong> <?= (int)$f['derivacion_caps23'] === 1 ? 'Sí' : 'No' ?></p>
                    <p><strong>Seguimiento Escuela 45:</strong> <?= escape($f['seguimiento_escuela45'] ?? 'Sin registro') ?></p>
                    <p><strong>Última actualización:</strong> <?= escape(function_exists('format_date_ar') ? format_date_ar((string)$f['ultima_actualizacion']) : (string)$f['ultima_actualizacion']) ?></p>
                <?php else: ?>
                    <p>Sin ficha médica registrada. No hay historia clínica disponible.</p>
                <?php endif; ?>
            <?php endif; ?>
            <h3>Alergias y dieta sustituta</h3>
            <?php if (!$clinical['alergias']): ?><p>No hay alergias registradas para esta proyección.</p><?php endif; ?>
            <ul>
                <?php foreach ($clinical['alergias'] as $allergy): ?>
                    <li><?= escape($allergy['alergeno_prohibido']) ?> — <?= escape($allergy['nivel_gravedad']) ?>.
                        Dieta sustituta: <?= escape($allergy['dieta_sustituta']) ?>
                        <?php if (isset($allergy['activa'])): ?> (<?= (int)$allergy['activa'] === 1 ? 'Activa' : 'Inactiva' ?>)<?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <h3>Alertas preventivas vigentes</h3>
            <?php if (!empty($clinical['alertas_no_disponibles'])): ?>
                <p role="status">Resumen de alertas no disponible por permisos de consulta</p>
            <?php else: ?>
                <?php if (!$clinical['alertas']): ?><p>No hay alertas preventivas vinculadas pendientes.</p><?php endif; ?>
                <ul><?php foreach ($clinical['alertas'] as $alert): ?><li><?= escape($alert['tipo_alerta']) ?></li><?php endforeach; ?></ul>
            <?php endif; ?>
            <?php if ($clinical['nivel'] === 'completo' && $clinical['ficha']): ?>
                <?php foreach ([
                    'vacunas' => ['Vacunas', ['nombre_vacuna'=>'Vacuna','dosis'=>'Dosis','estado_vacunacion'=>'Estado','fecha_aplicacion'=>'Aplicación','lote'=>'Lote','centro_salud_efector'=>'Centro de salud']],
                    'aptos' => ['Aptos físicos', ['profesional_firmante'=>'Profesional','matricula_profesional'=>'Matrícula','fecha_emision'=>'Emisión','fecha_vencimiento'=>'Vencimiento','observaciones'=>'Observaciones']],
                    'cardio' => ['Cardiogramas', ['fecha_estudio'=>'Fecha','cardiologo_firmante'=>'Cardiólogo','matricula_profesional'=>'Matrícula','resultado_diagnostico'=>'Resultado','indicaciones_cuidado'=>'Indicaciones']],
                ] as $key => [$heading, $labels]): ?>
                    <h3><?= escape($heading) ?></h3>
                    <?php if (!$clinical[$key]): ?><p>Sin registros disponibles.</p><?php endif; ?>
                    <?php foreach ($clinical[$key] as $entry): ?>
                        <dl><?php foreach ($labels as $field => $label): ?><dt><?= escape($label) ?></dt><dd><?= escape((string)($entry[$field] ?? 'Sin registro')) ?></dd><?php endforeach; ?></dl>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
