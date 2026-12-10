<?php
declare(strict_types=1);
// Only the transport, database connection and annual controller are synthetic.
if (basename(__DIR__) === 'config') {
    require_once __DIR__ . '/../models/Usuario.php';
    require_once __DIR__ . '/../models/DirectorPolicy.php';
    require_once __DIR__ . '/../models/LogAuditoria.php';
    require_once __DIR__ . '/../models/AnnualReportAI.php';
    require_once __DIR__ . '/../middleware/AuthMiddleware.php';
    require_once __DIR__ . '/../controllers/AuthController.php';
    final class Database { public static function getConexion(): PDO { return new PDO('sqlite:' . dirname(__DIR__) . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]); } }
    final class AnnualReportController {
        public function __construct(AnnualReportAI $model, PDO $db) {}
        public function show(array $user): void { echo 'ANNUAL-SENTINEL'; }
    }
    function isHttpsRequest(): bool { return false; }
    function redirectTo(string $path): never { header('Location: ' . BASE_PATH . $path, true, 303); header('Content-Length: 0'); exit; }
    function validateProtectedGetDestination(string $target, array $routes): ?string { $path = parse_url($target, PHP_URL_PATH); return isset($routes[$path]['GET']) && $routes[$path]['GET'][1] ? $target : null; }
    function destroyWebSession(): void { $_SESSION = []; session_destroy(); }
    function renderView(string $view, array $data = []): void { echo 'LOGIN-SENTINEL'; }
    return;
}
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/__session') {
    session_name('SGIELSESSID'); session_start();
    $_SESSION = ['user_id' => (int)($_GET['id'] ?? 0), 'password_binding' => hash('sha256', 'synthetic-binding')];
    echo 'SESSION-SENTINEL'; return;
}
require __DIR__ . '/index.php';
