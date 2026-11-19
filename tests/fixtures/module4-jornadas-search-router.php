<?php
declare(strict_types=1);
// Isolated synthetic server; no environment bootstrap or live database.
define('BASE_PATH', '');
session_name('MODULE4SEARCH');
session_start();
$root = require __DIR__ . '/root.php';
require __DIR__ . '/helpers.php';
foreach (['models/Usuario.php', 'models/LogAuditoria.php', 'models/KioskAttendance.php',
    'middleware/AuthMiddleware.php', 'controllers/AuthController.php', 'controllers/JornadaController.php'] as $file) require_once $root . '/' . $file;
function renderView(string $view, array $data = []): void
{
    global $root;
    if ($view === 'jornadas/inconclusas' && isset($_GET['html'])) {
        extract($data, EXTR_SKIP);
        require $root . '/views/jornadas/inconclusas.php';
    } else {
        header('Content-Type: application/json');
        echo json_encode(['view'=>$view, 'csrf'=>csrfToken(), 'data'=>$data], JSON_THROW_ON_ERROR);
    }
}
$db = new PDO('sqlite:' . __DIR__ . '/state.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/snapshot') {
    $state = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $state[$table] = $db->query('SELECT * FROM "' . str_replace('"', '""', $table) . '" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    header('Content-Type: application/json'); echo json_encode($state, JSON_THROW_ON_ERROR); return;
}
$users = new Usuario($db);
if ($path === '/login') {
    $auth = new AuthController($users, new LogAuditoria($db));
    if ($_SERVER['REQUEST_METHOD'] === 'POST') $auth->login(); else $auth->showLogin();
    return;
}
$routes = require $root . '/config/routes.php';
$route = $routes[$path][$_SERVER['REQUEST_METHOD']] ?? null;
if (!$route || $route[0] !== 'jornadasInconclusas') { http_response_code(404); return; }
$user = (new AuthMiddleware($users))->requireUser($route[1]);
(new JornadaController(new KioskAttendance($db)))->list($user);
