<?php
declare(strict_types=1);

define('BASE_PATH', '');
session_name('SGIELSESSID');
session_start();

require __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/models/DirectorPolicy.php';
require_once __DIR__ . '/models/InfantAttendance.php';
require_once __DIR__ . '/controllers/AttendanceController.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scenario = str_starts_with($path, '/auditfail/') ? 'auditfail' : 'fixture';
if ($scenario === 'auditfail') {
    $path = substr($path, strlen('/auditfail'));
}

$db = new PDO('sqlite:' . __DIR__ . "/$scenario.sqlite", null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

if ($path === '/login') {
    $users = [
        'directora' => ['id_usuario' => 1, 'username' => 'directora', 'role' => 'SuperAdmin', 'activo' => 1],
        'auxiliar' => ['id_usuario' => 2, 'username' => 'auxiliar', 'role' => 'Personal Pedagogico', 'activo' => 1],
        'inactiva' => ['id_usuario' => 3, 'username' => 'inactiva', 'role' => 'SuperAdmin', 'activo' => 1],
        'admin' => ['id_usuario' => 4, 'username' => 'admin', 'role' => 'SuperAdmin', 'activo' => 1],
        'super' => ['id_usuario' => 7, 'username' => 'super', 'role' => 'SuperAdmin', 'activo' => 1],
        'raw_directora' => ['id_usuario' => 8, 'username' => 'raw_directora', 'role' => 'SuperAdmin', 'activo' => 1],
        'aux_inactiva' => ['id_usuario' => 5, 'username' => 'aux_inactiva', 'role' => 'Personal Pedagogico', 'activo' => 1],
    ];
    $userKey = $_GET['user'] ?? $_POST['user'] ?? 'directora';
    if (!isset($users[$userKey])) {
        http_response_code(400);
        echo 'Usuario desconocido.';
        return;
    }
    $_SESSION['user'] = $users[$userKey];
    echo 'OK ' . $userKey . ' ' . csrfToken();
    return;
}

$user = $_SESSION['user'] ?? null;
if (!$user) {
    http_response_code(401);
    echo 'No autenticado.';
    return;
}

$model = new InfantAttendance($db);
$controller = new AttendanceController($model, $db);
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($path === '/comedor') {
        if ($method !== 'GET') {
            http_response_code(405);
            echo 'Método no permitido.';
            return;
        }
        if (!in_array($user['role'], ['SuperAdmin', 'Personal Pedagogico'], true)) {
            http_response_code(403);
            echo 'Acceso denegado.';
            return;
        }
        $controller->kitchen($user);
    } elseif ($path === '/comedor/emitir') {
        if ($method !== 'POST') {
            http_response_code(405);
            echo 'Método no permitido.';
            return;
        }
        if (!in_array($user['role'], ['SuperAdmin', 'Personal Pedagogico'], true)) {
            http_response_code(403);
            echo 'Acceso denegado.';
            return;
        }
        if (!method_exists($controller, 'emit')) {
            http_response_code(404);
            echo 'Ruta no encontrada.';
            return;
        }
        $controller->emit($user);
    } else {
        http_response_code(404);
        echo 'Ruta no encontrada.';
    }
} catch (DomainException $e) {
    http_response_code(409);
    echo escape($e->getMessage());
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Error del servidor.';
}
