<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terminal de Fichaje — SGIEL</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Keep existing styles intact; opt in to utilities with the tw- prefix.
        tailwind.config = {
            corePlugins: { preflight: false },
            prefix: 'tw-',
            important: false
        };
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/kiosk-ui.css">
    <script src="<?= escape(BASE_PATH) ?>/public/kiosk-ui.js" defer></script>
</head>
<body>
<header class="kiosk-brand">SGIEL <span>Fundación Esperanza de Luz</span></header>
<main class="kiosk-container">
    <section class="kiosk-guide" aria-labelledby="kioskTitle">
        <p class="kiosk-eyebrow">TERMINAL INGRESO A-4</p>
        <h1 id="kioskTitle">Registro Horario del Voluntariado</h1>
        <p class="kiosk-subtitle">Auxiliares de Sala, Cocina y Mantenimiento</p>
        <div class="kiosk-time-panel">
            <p id="kioskDate"><?= date('d/m/Y') ?></p>
            <div class="kiosk-clock" id="kioskClock" aria-label="Hora local"><?= date('H:i:s') ?></div>
            <p id="kioskShift">Turno de referencia: consultá los horarios con la Directora.</p>
            <small>Referencia del reloj local, no una asignación de turno del sistema.</small>
        </div>
        <div class="kiosk-information">
            <p><strong>RN-03:</strong> Entradas sin salida a las 23:59 hs pasan a estado <strong>Inconclusa</strong>.</p>
            <p>Ingresá tu DNI y tu PIN de 4 dígitos. No compartas tu PIN.</p>
            <small>Si no podés fichar o el resultado es desconocido, avisá a la Directora antes de volver a intentar.</small>
        </div>
    </section>
    <section class="kiosk-controls" aria-label="Identificación para fichar">
        <?php if ($error): ?>
            <p class="kiosk-error" role="alert"><?= escape($error) ?></p>
        <?php endif; ?>
        <form id="kioskForm" method="post" action="<?= escape(BASE_PATH) ?>/fichaje" autocomplete="off">
            <div class="kiosk-selectors">
                <div class="kiosk-selector" data-input="kioskDni">
                    <label for="kioskDni">1. NÚMERO DE DNI</label>
                    <input id="kioskDni" type="text" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="Ingresá tu DNI" required autofocus>
                </div>
                <div class="kiosk-selector" data-input="kioskPin">
                    <label for="kioskPin">2. PIN SECRETO (4 DÍGITOS)</label>
                    <input id="kioskPin" type="password" name="pin" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" title="El PIN debe contener exactamente 4 dígitos." placeholder="••••" required>
                </div>
            </div>
            <fieldset id="kioskKeypad" hidden>
                <legend>Teclado numérico · seleccioná DNI o PIN</legend>
                <div class="kiosk-keys">
                    <?php foreach (['1','2','3','4','5','6','7','8','9','limpiar','0','borrar'] as $key): ?>
                        <button type="button" data-key="<?= escape($key) ?>"<?= $key === 'borrar' ? ' aria-label="Borrar último dígito o selección"' : '' ?>><?= $key === 'limpiar' ? 'Limpiar' : ($key === 'borrar' ? '⌫' : escape($key)) ?></button>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <p id="kioskToggleHelp" class="kiosk-toggle-help">Ambos botones envían el mismo fichaje automático: el sistema determina si corresponde entrada o salida según tu jornada actual. El botón elegido no fuerza la acción.</p>
            <div class="kiosk-actions">
                <button type="submit" class="kiosk-submit" aria-describedby="kioskToggleHelp">FICHAR ENTRADA (CU-13)</button>
                <button type="submit" class="kiosk-submit kiosk-submit-exit" aria-describedby="kioskToggleHelp">FICHAR SALIDA (CU-14)</button>
            </div>
            <noscript><p>Usá el teclado para completar DNI y PIN y luego enviá el formulario. El reloj no se actualiza sin JavaScript.</p></noscript>
            <p id="kioskStatus" role="status" aria-live="polite"></p>
        </form>
    </section>
</main>
<?php if ($message): ?>
    <dialog id="kioskConfirmation" class="<?= $message['tipo'] === 'SALIDA' ? 'confirmation-exit' : 'confirmation-entry' ?>" aria-labelledby="confirmationTitle" aria-describedby="confirmationMessage confirmationReset" tabindex="-1" open>
        <p class="kiosk-eyebrow">Fichaje confirmado</p>
        <h2 id="confirmationTitle"><?= escape($message['tipo']) ?> REGISTRADA</h2>
        <p id="confirmationMessage"><?= escape($message['mensaje']) ?></p>
        <p id="confirmationReset" hidden>La pantalla se limpia automáticamente en <span id="confirmationCountdown">3</span> segundos.</p>
        <noscript><p>Para continuar, <a href="<?= escape(BASE_PATH) ?>/fichaje">volver al formulario</a>.</p></noscript>
    </dialog>
<?php endif; ?>
</body>
</html>
