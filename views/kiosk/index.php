<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terminal de Fichaje — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/kiosk-ui.css">
    <script src="<?= escape(BASE_PATH) ?>/public/kiosk-ui.js" defer></script>
</head>
<body>
<header class="kiosk-brand">SGIEL <span>Fundación Esperanza de Luz</span></header>
<main class="kiosk-container">
    <section class="kiosk-guide" aria-labelledby="kioskTitle">
        <p class="kiosk-eyebrow">Registro horario del voluntariado</p>
        <h1 id="kioskTitle">Terminal de Fichaje Rápido</h1>
        <div class="kiosk-clock" id="kioskClock" aria-label="Hora local"><?= date('H:i:s') ?></div>
        <p>Ingresá tu DNI y tu PIN de 4 dígitos.</p>
        <p>El sistema registra entrada o salida según tu jornada actual.</p>
        <small>Si no podés fichar o el resultado es desconocido, avisá a la Directora antes de volver a intentar. No compartas tu PIN.</small>
    </section>
    <section class="kiosk-controls" aria-label="Identificación para fichar">
        <?php if ($error): ?>
            <p class="kiosk-error" role="alert"><?= escape($error) ?></p>
        <?php endif; ?>
        <form id="kioskForm" method="post" action="<?= escape(BASE_PATH) ?>/fichaje" autocomplete="off">
            <label for="kioskDni">DNI</label>
            <input id="kioskDni" type="text" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="Ingresá tu DNI" required autofocus>
            <label for="kioskPin">PIN (4 dígitos)</label>
            <input id="kioskPin" type="password" name="pin" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="••••" required>
            <fieldset id="kioskKeypad" hidden>
                <legend>Teclado numérico · seleccioná DNI o PIN</legend>
                <div class="kiosk-keys">
                    <?php foreach (['1','2','3','4','5','6','7','8','9','limpiar','0','borrar'] as $key): ?>
                        <button type="button" data-key="<?= escape($key) ?>"><?= $key === 'limpiar' ? 'Limpiar' : ($key === 'borrar' ? 'Borrar' : escape($key)) ?></button>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <button type="submit" class="kiosk-submit">Fichar Entrada / Salida</button>
            <p id="kioskStatus" role="status" aria-live="polite"></p>
        </form>
    </section>
</main>
<?php if ($message): ?>
    <dialog id="kioskConfirmation" class="<?= $message['tipo'] === 'SALIDA' ? 'confirmation-exit' : 'confirmation-entry' ?>" aria-labelledby="confirmationTitle" aria-describedby="confirmationMessage confirmationReset" tabindex="-1" open>
        <p class="kiosk-eyebrow">Fichaje confirmado</p>
        <h2 id="confirmationTitle"><?= escape($message['tipo']) ?> REGISTRADA</h2>
        <p id="confirmationMessage"><?= escape($message['mensaje']) ?></p>
        <p id="confirmationReset">La pantalla se limpia automáticamente en 3 segundos.</p>
        <noscript><p>Para continuar, <a href="<?= escape(BASE_PATH) ?>/fichaje">volver al formulario</a>.</p></noscript>
    </dialog>
<?php endif; ?>
</body>
</html>
