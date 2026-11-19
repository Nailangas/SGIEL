<?php
declare(strict_types=1);
// Owned temporary working directory supplied by the CLI; never HTTP-controlled.
require_once __DIR__ . '/module4-mysql-native-worker.php';
$cap = json_decode((string)file_get_contents(getcwd() . '/capability.json'), true, 512, JSON_THROW_ON_ERROR);
$db = m4Connection($cap);
define('BASE_PATH', '');
session_name('M4MYSQL');
session_start();
require getcwd() . '/helpers.php';
$repo = dirname(__DIR__, 2);
foreach (['models/Usuario.php','models/LogAuditoria.php','models/KioskAttendance.php','models/KioskTerminal.php',
    'middleware/AuthMiddleware.php','controllers/AuthController.php','controllers/KioskController.php','controllers/JornadaController.php'] as $file) require_once $repo . '/' . $file;
// Presentation seam, as in the existing public M4 runner; no bootstrap/index execution.
function renderView(string $view, array $data = []): void
{
    header('Content-Type: application/json');
    echo json_encode(['view'=>$view,'csrf'=>csrfToken(),'data'=>$data], JSON_THROW_ON_ERROR);
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
try {
    if ($path === '/_fixture/state') {
        header('Content-Type: application/json');
        echo json_encode(m4State($db), JSON_THROW_ON_ERROR); return;
    }
    $routes = require $repo . '/config/routes.php';
    $route = $routes[$path][$_SERVER['REQUEST_METHOD']] ?? null;
    $allowed = ['loginForm','login','kioskShow','kioskPunch','jornadasInconclusas','jornadasRegularize'];
    if (!$route || !in_array($route[0], $allowed, true)) { http_response_code(404); return; }
    [$action,$roles] = $route;
    $users = new Usuario($db);
    $auth = new AuthController($users, new LogAuditoria($db));
    $user = $roles ? (new AuthMiddleware($users))->requireUser($roles) : null;
    $clock = static fn() => new DateTimeImmutable('2030-01-15 ' . trim((string)file_get_contents(getcwd() . '/clock')), new DateTimeZone('America/Argentina/Buenos_Aires'));
    $model = new KioskAttendance($db, $clock);
    $kiosk = new KioskController($model, new KioskTerminal($db), new DirectorPolicy($db));
    $jornadas = new JornadaController($model);
    match ($action) {
        'loginForm'=>$auth->showLogin(), 'login'=>$auth->login(),
        'kioskShow'=>$kiosk->show(), 'kioskPunch'=>$kiosk->punch(),
        'jornadasInconclusas'=>$jornadas->list($user), 'jornadasRegularize'=>$jornadas->regularize($user),
    };
} catch (Throwable) {
    http_response_code(503);
    echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.';
}
