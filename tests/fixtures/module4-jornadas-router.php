<?php
declare(strict_types=1);
// Only launched by module4-jornadas-contract.php in its fresh system temporary directory.
define('BASE_PATH', '');
session_name('MODULE4');
session_start();
require __DIR__ . '/helpers.php';
$root = require __DIR__ . '/root.php';
foreach (['models/Usuario.php', 'models/LogAuditoria.php', 'models/DirectorPolicy.php',
    'models/KioskAttendance.php', 'models/KioskTerminal.php', 'middleware/AuthMiddleware.php',
    'controllers/AuthController.php', 'controllers/KioskController.php', 'controllers/JornadaController.php'] as $file) {
    require_once $root . '/' . $file;
}
// Presentation seam only: controllers, middleware, sessions and helpers remain real.
function renderView(string $view, array $data = []): void
{
    header('Content-Type: application/json');
    echo json_encode(['view' => $view, 'csrf' => csrfToken(), 'data' => $data], JSON_THROW_ON_ERROR);
}
$parts = explode('/', trim((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'), 2);
$scenario = $parts[0];
$path = '/' . ($parts[1] ?? '');
if (!in_array($scenario, ['main', 'rollback', 'entry', 'exit', 'regularized'], true)) {
    http_response_code(404); return;
}
$db = new PDO('sqlite:' . __DIR__ . '/' . $scenario . '.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
try {
    if ($path === '/snapshot') {
        $state = [];
        foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
            $state[$table] = $db->query('SELECT * FROM "' . str_replace('"', '""', $table) . '" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
        }
        header('Content-Type: application/json');
        echo json_encode($state, JSON_THROW_ON_ERROR); return;
    }
    $users = new Usuario($db);
    if ($path === '/login') {
        $auth = new AuthController($users, new LogAuditoria($db));
        if ($_SERVER['REQUEST_METHOD'] === 'POST') $auth->login(); else $auth->showLogin();
        return;
    }
    $clock = fn() => new DateTimeImmutable('2026-11-16 ' . ($scenario === 'exit' ? '12:30:00' : '08:00:00'), new DateTimeZone('America/Argentina/Buenos_Aires'));
    $model = new KioskAttendance($db, $clock);
    if ($path === '/fichaje') {
        $kiosk = new KioskController($model, new KioskTerminal($db), new DirectorPolicy($db));
        if ($_SERVER['REQUEST_METHOD'] === 'POST') $kiosk->punch(); else $kiosk->show();
        return;
    }
    $routes = require $root . '/config/routes.php';
    $route = $routes[$path][$_SERVER['REQUEST_METHOD']] ?? null;
    if (!$route || !in_array($route[0], ['jornadasInconclusas', 'jornadasRegularize'], true)) {
        http_response_code(404); return;
    }
    $user = (new AuthMiddleware($users))->requireUser($route[1]);
    $controller = new JornadaController($model);
    if ($route[0] === 'jornadasRegularize') $controller->regularize($user); else $controller->list($user);
} catch (Throwable) {
    http_response_code(503);
    echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.';
}
