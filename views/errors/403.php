<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso denegado — S.G.I.E.L.</title>
    <style>
        body { margin: 0; font-family: system-ui, sans-serif; background: #f3f6f8; color: #182c3a; }
        main { box-sizing: border-box; max-width: 38rem; margin: 10vh auto; padding: 2rem; background: #fff; border-radius: .75rem; }
        a { color: #075985; font-weight: 600; }
        a:focus-visible { outline: 3px solid #075985; outline-offset: 4px; }
    </style>
</head>
<body>
<main>
    <h1>Acceso denegado.</h1>
    <p><?= htmlspecialchars($message ?? 'Acceso denegado.', ENT_QUOTES, 'UTF-8') ?></p>
    <p>No tenés permiso para acceder a esta página.</p>
    <a href="<?= htmlspecialchars((defined('BASE_PATH') ? BASE_PATH : '') . '/', ENT_QUOTES, 'UTF-8') ?>">Inicio</a>
</main>
</body>
</html>
