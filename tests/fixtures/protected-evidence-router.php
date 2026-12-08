<?php
declare(strict_types=1);
// Loopback-only test fixture; never use as an application entry point.
$root = dirname(__DIR__, 2);
define('BASE_PATH', '');
require $root . '/tests/config/helpers.php';
require $root . '/models/Usuario.php';
require $root . '/middleware/AuthMiddleware.php';
require $root . '/models/ProtectedEvidence.php';
class EvidenceTracePDO extends PDO {
    public function prepare(string $query, array $options = []): PDOStatement|false {
        file_put_contents(getenv('EVIDENCE_FIXTURE_DB') . '.sql', $query . "\n", FILE_APPEND);
        return parent::prepare($query, $options);
    }
}
$db = new EvidenceTracePDO('sqlite:' . getenv('EVIDENCE_FIXTURE_DB'), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys=ON');
$actor = (int)($_SERVER['HTTP_X_ACTOR'] ?? 1);
$_SESSION = ['csrf' => 'fixture-csrf'];
if ($actor) $_SESSION += ['user_id' => $actor, 'password_binding' => hash('sha256', 'synthetic-hash')];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$routes = require $root . '/config/routes.php';
if (!isset($routes[$path])) { http_response_code(404); exit('Página no encontrada.'); }
$method = $_SERVER['REQUEST_METHOD'];
if (!isset($routes[$path][$method])) { http_response_code(405); exit('Método no permitido.'); }
try {
    [$action, $roles] = $routes[$path][$method];
    $user = (new AuthMiddleware(new Usuario($db)))->requireUser($roles);
    $file = $root . '/controllers/ProtectedEvidenceController.php';
    if (!is_file($file)) { http_response_code(404); exit('Controlador no encontrado.'); }
    require $file;
    $controller = new ProtectedEvidenceController(new ProtectedEvidence($db));
    match ($action) {
        'protectedEvidenceList' => $controller->list($user),
        'protectedEvidenceUpload' => $controller->upload($user),
        'protectedEvidenceDownload' => $controller->download($user),
        default => throw new RuntimeException('Unsupported fixture action.'),
    };
} catch (Throwable) { http_response_code(503); echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.'; }
