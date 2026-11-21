<?php
declare(strict_types=1);

define('BASE_PATH', '');
session_name('SGIELSESSID');
session_start();

require __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/models/DirectorPolicy.php';
require_once __DIR__ . '/models/MedicalRecord.php';
require_once __DIR__ . '/controllers/MedicalController.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scenario = str_starts_with($path, '/auditfail/') ? 'auditfail' : 'fixture';
if ($scenario === 'auditfail') $path = substr($path, strlen('/auditfail'));

$db = new PDO('sqlite:' . __DIR__ . "/$scenario.sqlite", null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

if ($path === '/login') {
    $users = [
        'directora' => ['id_usuario' => 1, 'username' => 'directora', 'role' => 'SuperAdmin'],
        'inactiva' => ['id_usuario' => 2, 'username' => 'inactiva', 'role' => 'SuperAdmin'],
        'admin' => ['id_usuario' => 3, 'username' => 'admin', 'role' => 'SuperAdmin'],
        'auxiliar' => ['id_usuario' => 4, 'username' => 'auxiliar', 'role' => 'Personal Pedagogico'],
    ];
    $role = $_GET['user'] ?? $_POST['user'] ?? 'directora';
    if (!isset($users[$role])) { http_response_code(400); echo 'Usuario desconocido.'; return; }
    $_SESSION['user'] = $users[$role];
    header('X-CSRF-Token: ' . csrfToken());
    echo 'OK ' . $role;
    return;
}

$user = $_SESSION['user'] ?? null;
if (!$user) { http_response_code(401); echo 'No autenticado.'; return; }

$controller = new MedicalController(new MedicalRecord($db));
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($path === '/infantes/medica') {
        if ($method !== 'GET') { http_response_code(405); echo 'Método no permitido.'; return; }
        if (!in_array($user['role'], ['SuperAdmin', 'Personal Pedagogico'], true)) { http_response_code(403); echo 'Acceso denegado.'; return; }
        $controller->show($user);
    } elseif ($path === '/infantes/medica/basica') {
        if ($method !== 'POST') { http_response_code(405); echo 'Método no permitido.'; return; }
        if ($user['role'] !== 'SuperAdmin') { http_response_code(403); echo 'Acceso denegado.'; return; }
        $controller->saveBasic($user);
    } elseif ($path === '/infantes/medica/componente') {
        if ($method !== 'POST') { http_response_code(405); echo 'Método no permitido.'; return; }
        if ($user['role'] !== 'SuperAdmin') { http_response_code(403); echo 'Acceso denegado.'; return; }
        $controller->addComponent($user);
    } else {
        http_response_code(404); echo 'Ruta no encontrada.';
    }
} catch (Throwable) {
    http_response_code(500); echo 'Error del servidor.';
}
