<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
require_once $root . '/models/Usuario.php';
require_once $root . '/models/DirectorPolicy.php';
require_once (getenv('PREVIEW_BASELINE') ?: $root . '/middleware/AuthMiddleware.php');
if (is_file($root . '/middleware/RolePreview.php')) require_once $root . '/middleware/RolePreview.php';
if (is_file($root . '/controllers/RolePreviewController.php')) require_once $root . '/controllers/RolePreviewController.php';
define('BASE_PATH', '');
function redirectTo(string $path): never { header('Location: ' . $path, true, 303); exit; }
function destroyWebSession(): void { $_SESSION = []; session_destroy(); }
function validCsrf(): bool { return is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']); }
session_save_path(getenv('PREVIEW_TMP'));
session_id($_SERVER['HTTP_X_SESSION'] ?? 'fixture');
session_start();
$db = new PDO('sqlite:' . getenv('PREVIEW_TMP') . '/fixture.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/fixture-login') {
    $id = (int)($_GET['id'] ?? 1);
    $_SESSION = ['user_id' => $id, 'password_binding' => hash('sha256', 'hash' . $id), 'csrf' => 'fixture'];
    echo 'ok'; return;
}
if ($path === '/fixture-state') { echo json_encode($_SESSION); return; }
if ($path === '/fixture-forge') {
    if (isset($_GET['id'])) $_SESSION['role_preview'] = ['id' => (int)$_GET['id'], 'binding' => (string)($_GET['binding'] ?? '')];
    if (isset($_GET['password'])) $_SESSION['password_binding'] = 'invalid';
    echo 'ok'; return;
}
if ($path === '/fixture-attendance-submit') {
    require_once $root . '/models/InfantAttendance.php';
    require_once $root . '/controllers/AttendanceController.php';
    function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
    $actor = (int)($_SESSION['fixture_actor'] ?? 0);
    $role = $actor === 1 ? 'SuperAdmin' : 'Personal Pedagogico';
    (new AttendanceController(new InfantAttendance($db), $db))->submit(['id_usuario'=>$actor, 'role'=>$role]);
    return;
}
if ($path === '/fixture-attendance-login') { $_SESSION['fixture_actor'] = (int)($_GET['actor'] ?? 0); $_SESSION['csrf'] = 'fixture'; echo 'ok'; return; }
$routes = require $root . '/config/routes.php';
$method = $_SERVER['REQUEST_METHOD'];
if (!isset($routes[$path][$method])) { http_response_code(isset($routes[$path]) ? 405 : 404); exit; }
[$action, $roles] = $routes[$path][$method];
$preview = class_exists('RolePreview') ? new RolePreview(new DirectorPolicy($db)) : null;
$user = (new AuthMiddleware(new Usuario($db), $preview))->requireUser($roles);
if ($action === 'rolePreview') { (new RolePreviewController($preview))->handle($user); return; }
echo json_encode(['id' => $user['id_usuario'], 'role' => $user['role']]);
