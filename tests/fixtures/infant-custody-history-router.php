<?php
declare(strict_types=1);
// Synthetic transport only; business model, middleware, controller, routes and view are real.
require __DIR__ . '/models/Usuario.php';
require __DIR__ . '/middleware/AuthMiddleware.php';
require __DIR__ . '/models/InfantCustody.php';
require_once __DIR__ . '/models/AssignmentHistory.php';
require __DIR__ . '/controllers/InfantCustodyController.php';
define('BASE_PATH', '');
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function renderView(string $view, array $data = []): void { extract($data, EXTR_SKIP); require __DIR__ . '/views/' . $view . '.php'; }
function redirectTo(string $path): never { header('Location: ' . $path, true, 303); exit; }
function destroyWebSession(): void { $_SESSION = []; }
$db = new PDO('sqlite:' . __DIR__ . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/__state') {
    $state = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $state[$table] = $db->query('SELECT * FROM "' . str_replace('"', '""', $table) . '" ORDER BY rowid')->fetchAll();
    }
    header('Content-Type: application/json'); echo json_encode($state, JSON_THROW_ON_ERROR); return;
}
if ($path === '/__model') {
    header('Content-Type: application/json');
    echo json_encode((new InfantCustody($db))->consult(1, '2024-05-01', 'Manana', 1), JSON_THROW_ON_ERROR); return;
}
// Session identities are synthetic, not a replacement login implementation.
$_SESSION = [];
if (isset($_GET['fixture_user'])) {
    $user = (new Usuario($db))->byId((int)$_GET['fixture_user']);
    if ($user) $_SESSION = ['user_id'=>(int)$user['id_usuario'], 'password_binding'=>hash('sha256', $user['password_hash'])];
}
$routes = require __DIR__ . '/config/routes.php';
if ($path !== '/infantes/custodia') { http_response_code(404); return; }
$user = (new AuthMiddleware(new Usuario($db)))->requireUser($routes[$path]['GET'][1]);
(new InfantCustodyController(new InfantCustody($db)))->show($user);
