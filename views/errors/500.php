<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Servicio temporalmente no disponible — S.G.I.E.L.</title>
    <style>
        body { margin: 0; font-family: system-ui, sans-serif; background: #f3f6f8; color: #182c3a; }
        main { box-sizing: border-box; max-width: 38rem; margin: 10vh auto; padding: 2rem; background: #fff; border-radius: .75rem; box-shadow: 0 2px 12px rgba(24,44,58,.08); }
        h1 { margin-top: 0; font-size: 1.5rem; }
        a { color: #075985; font-weight: 600; }
        a:focus-visible { outline: 3px solid #075985; outline-offset: 4px; }
    </style>
</head>
<body>
<main>
    <h1>Servicio temporalmente no disponible</h1>
    <p>Ocurrió un inconveniente inesperado al procesar la solicitud. Intentá nuevamente más tarde.</p>
    <a href="<?= htmlspecialchars((defined('BASE_PATH') ? BASE_PATH : '') . '/', ENT_QUOTES, 'UTF-8') ?>">Volver al inicio</a>
</main>
</body>
</html>
