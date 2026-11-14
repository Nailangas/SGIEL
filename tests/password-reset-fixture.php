<?php
declare(strict_types=1);
define('BASE_PATH', '');
session_name('SGIELSESSID'); session_start();
require __DIR__ . '/config/helpers.php';
foreach (['models/Usuario.php','models/LogAuditoria.php','models/DirectorPolicy.php','models/PersonnelWebAccountReset.php','middleware/AuthMiddleware.php','controllers/AuthController.php','controllers/PersonnelWebAccountResetController.php'] as $file) require __DIR__ . '/' . $file;
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); $scenario = 'fixture';
foreach (['missing','auditfail'] as $name) if (str_starts_with($path, '/'.$name.'/')) { $scenario=$name; $path=substr($path,strlen($name)+1); break; }
$db = new PDO('sqlite:' . __DIR__ . '/'.$scenario.'.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
try {
    $users = new Usuario($db); $auth = new AuthController($users, new LogAuditoria($db));
    $routes = require __DIR__.'/config/routes.php'; $method=$_SERVER['REQUEST_METHOD'];
    if (!isset($routes[$path][$method])) { http_response_code(404); echo 'Página no encontrada.'; return; }
    [$action,$roles]=$routes[$path][$method];
    if ($action === 'loginForm') { $auth->showLogin(); return; }
    $user=$roles ? (new AuthMiddleware($users))->requireUser($roles, in_array($action,['changePassword','changePasswordSave','logout'],true)) : null;
    switch ($action) {
        case 'login': $auth->login(); break;
        case 'logout': $auth->logout($user); break;
        case 'changePassword': $auth->changePassword($user); break;
        case 'changePasswordSave': $auth->changePassword($user,true); break;
        case 'personnelWebReset': (new PersonnelWebAccountResetController(new PersonnelWebAccountReset($db),new DirectorPolicy($db)))->handle($user); break;
        case 'personnelWebResetSave': (new PersonnelWebAccountResetController(new PersonnelWebAccountReset($db),new DirectorPolicy($db)))->handle($user,true); break;
        case 'dashboard': echo 'Inicio'; break;
        default: http_response_code(404); echo 'Página no encontrada.';
    }
} catch (Throwable $e) { http_response_code(503); echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.'; }
