<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$file = getenv('CALENDAR_TEST_DB');
if (!$file || !is_file($file) || !str_starts_with(realpath($file), realpath(sys_get_temp_dir()).DIRECTORY_SEPARATOR)) throw new RuntimeException('fixture required');
$db = new PDO('sqlite:'.$file, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
define('BASE_PATH', '');
function escape(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-token'; }
function validCsrf(): bool { return is_string($_POST['csrf'] ?? null) && hash_equals(csrfToken(), $_POST['csrf']); }
function redirectTo(string $path): never { header('Location: '.$path, true, 303); exit; }
function renderView(string $view, array $data = []): void { global $root; extract($data, EXTR_SKIP); require $root.'/views/'.$view.'.php'; }
require_once $root.'/models/ChildActivityCalendar.php';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/fixture/audit') { echo json_encode((new LogAuditoria($db))->history([],1,100)); return; }
$routes = require $root.'/config/routes.php';
$method = $_SERVER['REQUEST_METHOD'];
if (!isset($routes[$path][$method])) { http_response_code(404); exit('Página no encontrada.'); }
[$action,$roles] = $routes[$path][$method];
$id = (int)($_SERVER['HTTP_X_ACTOR'] ?? 0);
if (!$id) redirectTo('/login');
$user = (new Usuario($db))->byId($id);
if (!$user || !(int)$user['activo']) redirectTo('/login');
if (!in_array($user['role'], $roles, true)) { http_response_code(403); exit('Acceso denegado.'); }
require_once $root.'/controllers/ChildActivityCalendarController.php';
$controller = new ChildActivityCalendarController(new ChildActivityCalendar($db));
match ($action) {
    'childCalendar' => $controller->handle($user),
    'childCalendarSave' => $controller->handle($user, true),
    default => throw new RuntimeException('fixture action'),
};
