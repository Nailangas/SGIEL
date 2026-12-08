<?php
declare(strict_types=1);
define('BASE_PATH', '');
$root = dirname(__DIR__, 2);
require "$root/models/Usuario.php";
require "$root/models/DirectorPolicy.php";
require "$root/models/AdminAccessPolicy.php";
require "$root/middleware/AuthMiddleware.php";
function escape($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function destroyWebSession(): void { $_SESSION = []; session_destroy(); }
function redirectTo(string $path): never { http_response_code(302); header('Location: ' . $path); exit; }
function renderView(string $view, array $data): void { extract($data); require dirname(__DIR__, 2) . "/views/$view.php"; }
class HistoryLoggingPDO extends PDO {
    public function prepare(string $query, array $options = []): PDOStatement|false {
        if (str_contains($query, 'FROM jornada j')) file_put_contents(dirname(getenv('HISTORY_TEST_DB')) . '/history-queries', "valid\n", FILE_APPEND);
        if (str_contains($query, 'FROM asistencia_infante a')) file_put_contents(dirname(getenv('HISTORY_TEST_DB')) . '/presence-queries', "valid\n", FILE_APPEND);
        return parent::prepare($query, $options);
    }
}
$db = new HistoryLoggingPDO('sqlite:' . getenv('HISTORY_TEST_DB'), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/login') { echo 'login'; return; }
session_id('history' . preg_replace('/[^0-9]/', '', $_GET['user'] ?? '1'));
session_start();
$_SESSION['user_id'] = (int)($_GET['user'] ?? 1);
$_SESSION['password_binding'] = hash('sha256', 'test');
$routes = require "$root/config/routes.php";
$method = $_SERVER['REQUEST_METHOD'];
if (!isset($routes[$path])) { http_response_code(404); echo 'Página no encontrada.'; return; }
if (!isset($routes[$path][$method])) { http_response_code(405); echo 'Método no permitido.'; return; }
[$action, $roles] = $routes[$path][$method];
$user = (new AuthMiddleware(new Usuario($db)))->requireUser($roles);
if (!in_array($action, ['attendanceHistory', 'dailyPresence'], true)) { http_response_code(404); return; }
require "$root/models/AttendanceHistory.php";
require "$root/controllers/AttendanceHistoryController.php";
$controller = new AttendanceHistoryController(new AttendanceHistory($db), new AdminAccessPolicy($db));
if ($action === 'dailyPresence') $controller->presence($user); else $controller->show($user);
