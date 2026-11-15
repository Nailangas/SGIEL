<?php
declare(strict_types=1);
// Synthetic sessions only; real Usuario/AuthMiddleware, routes, helpers and controller.
$root = dirname(__DIR__, 2);
ini_set('display_errors', '0');
session_save_path($root);
session_start();
define('BASE_PATH', '');
require $root . '/config/helpers.php';
require $root . '/models/Usuario.php';
require $root . '/middleware/AuthMiddleware.php';
require $root . '/models/InsurancePolicy.php';
require $root . '/controllers/InsuranceController.php';
$db = new PDO('sqlite:' . $root . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys=ON');
$actor = (int)($_SERVER['HTTP_X_ACTOR'] ?? 1);
$_SESSION = ['csrf'=>'fixture-csrf'];
if ($actor) {
    $_SESSION['user_id'] = $actor;
    $_SESSION['password_binding'] = hash('sha256', 'synthetic-hash');
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$routes = require $root . '/config/routes.php';
if (!isset($routes[$path])) { http_response_code(404); exit('Página no encontrada.'); }
if (!isset($routes[$path][$_SERVER['REQUEST_METHOD']])) { http_response_code(405); exit('Método no permitido.'); }
try {
    [$action,$roles] = $routes[$path][$_SERVER['REQUEST_METHOD']];
    $user = (new AuthMiddleware(new Usuario($db)))->requireUser($roles);
    $controller = new InsuranceController(new InsurancePolicy($db));
    match ($action) {
        'insuranceList' => $controller->list($user),
        'insuranceSave' => $controller->save($user),
        'insuranceEdit' => $controller->edit($user),
        'insuranceChange' => $controller->change($user),
        default => throw new RuntimeException('Unsupported fixture action.'),
    };
} catch (Throwable) { http_response_code(503); echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.'; }
