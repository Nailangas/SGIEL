<?php
declare(strict_types=1);
define('BASE_PATH', '');
$root = dirname(__DIR__, 2);
require "$root/middleware/AuthMiddleware.php";
require "$root/models/DirectorPolicy.php";
class Usuario {
    public function byId(int $id): ?array {
        return ['id_usuario'=>$id, 'role'=>$_GET['role'] ?? 'SuperAdmin', 'activo'=>(int)($_GET['active'] ?? 1), 'password_hash'=>'test'];
    }
}
function destroyWebSession(): void { $_SESSION = []; }
function redirectTo(string $path): never { header('Location: '.$path, true, 302); exit; }
function escape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
class Database {
    public static function getConexion(): PDO { return new PDO('sqlite:' . getenv('PARITY_DB')); }
}
$_SESSION = ['password_binding'=>hash('sha256', 'test')];
if (!isset($_GET['anonymous'])) $_SESSION['user_id'] = (int)($_GET['id'] ?? 1);
$roles = explode(',', $_GET['allow'] ?? 'SuperAdmin');
$user = (new AuthMiddleware(new Usuario()))->requireUser($roles);
if (isset($_GET['nav'])) { require "$root/views/layout/nav.php"; } else { echo 'allowed'; }
