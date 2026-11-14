<?php
declare(strict_types=1);
// Isolated HTTP router: production controllers, middleware and bootstrap helpers.
define('BASE_PATH', '');
session_name('SGIELSESSID');
session_start();
require __DIR__ . '/config/helpers.php';
foreach (['models/Usuario.php', 'models/LogAuditoria.php', 'models/DirectorPolicy.php', 'models/ParametroSistema.php',
    'models/KioskAttendance.php', 'models/KioskTerminal.php', 'middleware/AuthMiddleware.php',
    'controllers/AuthController.php', 'controllers/KioskController.php', 'controllers/JornadaController.php'] as $file) {
    require __DIR__ . '/' . $file;
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scenario = 'fixture';
foreach (['missing', 'auditfail', 'tls', 'two', 'fortyfive'] as $name) {
    if (str_starts_with($path, '/' . $name . '/')) {
        $scenario = $name === 'tls' ? 'fixture' : $name;
        $path = substr($path, strlen($name) + 1);
        if ($name === 'tls') $_SERVER['HTTPS'] = 'on'; // Controlled server variable, not a TLS connection.
        break;
    }
}
$db = new PDO('sqlite:' . __DIR__ . '/' . $scenario . '.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
try {
    $users = new Usuario($db);
    $auth = new AuthController($users, new LogAuditoria($db));
    $attendance = new KioskAttendance($db);
    // Only this isolated router accepts a test clock; production uses time().
    $clock = $scenario === 'two' && isset($_SERVER['HTTP_X_FIXTURE_TIME'])
        ? static fn(): int => (int) $_SERVER['HTTP_X_FIXTURE_TIME'] : null;
    $kiosk = new KioskController($attendance, new KioskTerminal($db, $clock), new DirectorPolicy($db));
    if ($path === '/login') {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') $auth->login();
        else $auth->showLogin();
    } elseif ($path === '/terminal') {
        $user = (new AuthMiddleware($users))->requireUser(['SuperAdmin', 'Personal Pedagogico']);
        $kiosk->manage($user, $_SERVER['REQUEST_METHOD'] === 'POST');
    } elseif ($path === '/fichaje') {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') $kiosk->punch(); else $kiosk->show();
    } elseif ($path === '/jornadas/inconclusas') {
        $user = (new AuthMiddleware($users))->requireUser(['SuperAdmin']);
        (new JornadaController($attendance))->list($user);
    } else { http_response_code(404); echo 'Página no encontrada.'; }
} catch (Throwable $e) {
    http_response_code(503);
    echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.';
}
