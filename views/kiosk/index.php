<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terminal de Fichaje — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <style>
        .kiosk-container { max-width: 480px; margin: 40px auto; padding: 24px; border: 2px solid #ccc; border-radius: 8px; text-align: center; }
        .kiosk-clock { font-size: 2em; margin-bottom: 20px; font-weight: bold; color: #2c3e50; }
        .kiosk-input { font-size: 1.3em; width: 100%; padding: 12px; margin-bottom: 16px; box-sizing: border-box; text-align: center; letter-spacing: 2px; }
        .kiosk-btn { font-size: 1.3em; width: 100%; padding: 14px; background: #27ae60; color: white; border: none; border-radius: 6px; cursor: pointer; }
        .kiosk-msg-box { padding: 16px; border-radius: 6px; margin-bottom: 20px; font-size: 1.2em; }
        .kiosk-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .kiosk-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
<main class="kiosk-container">
    <h1>Terminal de Fichaje Rápido</h1>
    <div class="kiosk-clock" id="kioskClock"><?= date('H:i:s') ?></div>

    <?php if ($message): ?>
        <div class="kiosk-msg-box kiosk-success" id="autoDismiss">
            <strong><?= escape($message['tipo']) ?> REGISTRADA</strong><br>
            <?= escape($message['mensaje']) ?>
        </div>
        <script>
            setTimeout(function() {
                var el = document.getElementById('autoDismiss');
                if (el) el.style.display = 'none';
            }, 4000);
        </script>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="kiosk-msg-box kiosk-error" id="autoDismissErr">
            <?= escape($error) ?>
        </div>
        <script>
            setTimeout(function() {
                var el = document.getElementById('autoDismissErr');
                if (el) el.style.display = 'none';
            }, 4000);
        </script>
    <?php endif; ?>

    <form method="post" action="<?= escape(BASE_PATH) ?>/fichaje" autocomplete="off">
        <label>
            DNI
            <input type="text" name="dni" inputmode="numeric" pattern="[0-9]{1,15}" maxlength="15" class="kiosk-input" placeholder="Ingresá tu DNI" required autofocus>
        </label>
        <label>
            PIN (4 dígitos)
            <input type="password" name="pin" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" class="kiosk-input" placeholder="****" required>
        </label>
        <button type="submit" class="kiosk-btn">Fichar Entrada / Salida</button>
    </form>
</main>
<script>
    setInterval(function() {
        var d = new Date();
        var h = String(d.getHours()).padStart(2, '0');
        var m = String(d.getMinutes()).padStart(2, '0');
        var s = String(d.getSeconds()).padStart(2, '0');
        var el = document.getElementById('kioskClock');
        if (el) el.textContent = h + ':' + m + ':' + s;
    }, 1000);
</script>
</body>
</html>
