<?php
declare(strict_types=1);
// Isolated HTTP router: production controllers, middleware and bootstrap helpers.
define('BASE_PATH', '');
session_name('SGIELSESSID');
session_start();
require __DIR__ . '/config/helpers.php';
$projectRoot = dirname(__DIR__);
$runtimeRoot = is_dir(__DIR__ . '/models') ? __DIR__ : $projectRoot;
foreach (['models/Usuario.php', 'models/LogAuditoria.php', 'models/DirectorPolicy.php', 'models/ParametroSistema.php',
    'models/KioskAttendance.php', 'models/KioskTerminal.php', 'middleware/AuthMiddleware.php',
    'controllers/AuthController.php', 'controllers/KioskController.php', 'controllers/JornadaController.php'] as $file) {
    require $runtimeRoot . '/' . $file;
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scenario = 'fixture';
foreach (['missing', 'auditfail', 'tls', 'two', 'fortyfive', 'closed', 'regularized', 'annulled', 'open', 'inconclusive', 'midnight', 'nextday', 'equal'] as $name) {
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
    // Fixed clocks are exclusive to synthetic attendance scenarios.
    $times = ['closed'=>'2026-11-16 13:00:00', 'regularized'=>'2026-11-16 13:00:00',
        'annulled'=>'2026-11-16 13:00:00', 'open'=>'2026-11-16 12:30:00',
        'inconclusive'=>'2026-11-16 13:00:00', 'midnight'=>'2026-11-17 00:00:00',
        'nextday'=>'2026-11-17 08:00:00', 'equal'=>'2026-11-16 08:00:00'];
    if ($path === '/snapshot') {
        $state = [];
        foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
            $state[$table] = $db->query('SELECT rowid AS fixture_rowid, * FROM "' . str_replace('"', '""', $table) . '" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
        }
        header('Content-Type: application/json');
        echo json_encode($state, JSON_THROW_ON_ERROR); return;
    }
    if ($path === '/fixture-session') {
        $actor = $_POST['actor'] ?? '';
        if (!in_array($actor, ['admin', 'inactiva'], true)) { http_response_code(400); return; }
        $user = $users->byUsername($actor);
        $_SESSION = ['user_id' => (int)$user['id_usuario'], 'password_binding' => hash('sha256', $user['password_hash'])];
        return;
    }
    $clock = isset($times[$scenario])
        ? fn() => new DateTimeImmutable($times[$scenario], new DateTimeZone('America/Argentina/Buenos_Aires')) : null;
    $attendance = new KioskAttendance($db, $clock);
    $kiosk = new KioskController($attendance, new KioskTerminal($db), new DirectorPolicy($db), admins: new AdminAccessPolicy($db));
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
