<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Confirmación de Vacante — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
</head>
<body style="background: var(--bg); min-height: 100vh; margin: 0;">
<?php require __DIR__ . '/../layout/particles.php'; ?>
<main style="max-width: 680px; margin: 3rem auto; padding: 0 1rem;">
    <div style="background: var(--surface); border: 1.5px solid var(--border); border-top: 5px solid #1E4D2B; border-radius: var(--radius-lg); padding: 2rem; box-shadow: var(--shadow);">
        <div style="margin-bottom: 1.25rem;">
            <span class="badge" style="background: #eaf2eb; color: #1E4D2B; font-weight: 800; font-size: 0.78rem;">Fundación "Esperanza de Luz" · Jardín Maternal "Rayito de Luz"</span>
            <h1 style="margin: 0.5rem 0 0.25rem; color: #1E4D2B; font-size: 1.45rem; font-weight: 800;">Respuesta de Vacante Disponible (CU-23) <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre respuesta de vacante"></i><span class="sgiel-tooltip-content">Confirmá o rechazá la vacante reservada dentro del plazo vigente. Si se rechaza o vence, pasa al siguiente aspirante FIFO.</span></span></h1>
        </div>

        <?php if ($error !== ''): ?>
            <p role="alert" class="alert alert-danger"><?= escape($error) ?></p>
        <?php endif; ?>

        <?php if ($result !== null): ?>
            <?php $accepted = $result['estado_espera'] === 'Confirmada'; ?>
            <div role="status" class="alert <?= $accepted ? 'alert-success' : 'alert-warning' ?>" style="font-size: 0.96rem; line-height: 1.55;">
                <?php if ($accepted): ?>
                    <strong>¡Vacante confirmada!</strong> Quedó reservado el lugar para <strong><?= escape($offer['infante_apellido'] . ', ' . $offer['infante_nombre']) ?></strong> en <strong><?= escape($offer['nombre_espacio']) ?></strong>. Dirección se pondrá en contacto para completar la matriculación.
                <?php else: ?>
                    <strong>Vacante rechazada.</strong> Registramos tu respuesta para <strong><?= escape($offer['infante_apellido'] . ', ' . $offer['infante_nombre']) ?></strong> en <strong><?= escape($offer['nombre_espacio']) ?></strong> y liberamos el lugar para el siguiente postulante de la lista de espera.
                <?php endif; ?>
            </div>
        <?php elseif (!$offer): ?>
            <p role="alert" class="alert alert-danger">El enlace de confirmación de vacante no es válido o ya no está disponible.</p>
        <?php else: ?>
            <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 1rem 1.2rem; margin-bottom: 1.25rem;">
                <p style="margin: 0 0 0.4rem;"><strong>Aspirante:</strong> <?= escape($offer['infante_apellido'] . ', ' . $offer['infante_nombre']) ?></p>
                <p style="margin: 0 0 0.4rem;"><strong>Salita / Taller:</strong> <?= escape($offer['nombre_espacio']) ?> (<?= escape($offer['turno'] === 'Manana' ? 'Mañana' : (string)$offer['turno']) ?>)</p>
                <p style="margin: 0 0 0.4rem;"><strong>Tutor Responsable:</strong> <?= escape(trim(($offer['tutor_apellido'] ?? '') . ', ' . ($offer['tutor_nombre'] ?? ''), ', ')) ?></p>
                <p style="margin: 0 0 0.4rem;"><strong>Estado actual:</strong> <span class="badge"><?= escape($offer['estado_espera']) ?></span></p>
                <?php if (!empty($offer['fecha_hora_vencimiento'])): ?>
                    <p style="margin: 0;"><strong>Plazo límite:</strong> <?= escape(function_exists('format_datetime_ar') ? format_datetime_ar($offer['fecha_hora_vencimiento']) : $offer['fecha_hora_vencimiento']) ?></p>
                <?php endif; ?>
            </div>

            <?php if (!empty($offer['expired']) || $offer['estado_espera'] === 'Expirada'): ?>
                <p role="alert" class="alert alert-warning">El plazo para confirmar esta vacante ha expirado. Comunicate con Dirección por nuevas disponibilidades.</p>
            <?php elseif ($offer['estado_espera'] !== 'Vacante Notificada'): ?>
                <p role="status" class="alert alert-info">Esta oferta ya se encuentra registrada como <strong><?= escape($offer['estado_espera']) ?></strong>.</p>
            <?php else: ?>
                <?php $preDecision = is_string($preDecision ?? null) ? $preDecision : ''; ?>
                <?php if ($preDecision === 'aceptar' || $preDecision === 'rechazar'): ?>
                    <p role="status" class="alert alert-info" style="font-size: 0.9rem; margin-bottom: 1rem;">
                        Ingresaste desde el enlace para <strong><?= $preDecision === 'aceptar' ? 'aceptar' : 'rechazar' ?></strong> esta vacante. Confirmá tu decisión presionando el botón correspondiente abajo:
                    </p>
                <?php else: ?>
                    <p style="color: var(--text-muted); font-size: 0.92rem; margin-bottom: 1.25rem;">
                        Seleccioná una opción para registrar inmediatamente tu respuesta en el sistema institucional:
                    </p>
                <?php endif; ?>
                <form method="post" action="<?= escape(BASE_PATH) ?>/vacante/responder" style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="token" value="<?= escape($token) ?>">
                    <button type="submit" name="decision" value="aceptar" class="btn btn-primary" style="margin: 0; background-color: #1E4D2B; color: #ffffff; font-weight: 700; padding: 0.7rem 1.35rem;<?= $preDecision === 'aceptar' ? ' box-shadow: 0 0 0 3px rgba(30,77,43,0.35);' : '' ?>">
                        ✓ Aceptar y Confirmar Vacante
                    </button>
                    <button type="submit" name="decision" value="rechazar" class="btn btn-secondary" style="margin: 0; color: var(--danger); border-color: #fca5a5; font-weight: 700; padding: 0.7rem 1.35rem;<?= $preDecision === 'rechazar' ? ' background: #fef2f2; box-shadow: 0 0 0 3px rgba(220,38,38,0.28);' : '' ?>">
                        ✕ Rechazar Vacante
                    </button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
