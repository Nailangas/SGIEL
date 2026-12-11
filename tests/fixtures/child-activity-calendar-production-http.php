<?php
declare(strict_types=1);
// Copied only into a disposable application; never loaded by production.
if (basename(__DIR__) === 'config') {
    foreach (['models/Usuario.php','models/DirectorPolicy.php','models/LogAuditoria.php','middleware/AuthMiddleware.php','controllers/AuthController.php'] as $f) require_once dirname(__DIR__).'/'.$f;
    final class Database { public static function getConexion(): PDO { return new PDO('sqlite:'.dirname(__DIR__).'/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); } }
    function isHttpsRequest(): bool { return false; }
    function redirectTo(string $path): never { header('Location: '.BASE_PATH.$path,true,303); header('Content-Length: 0'); exit; }
    function validateProtectedGetDestination(string $target,array $routes): ?string { $path=parse_url($target,PHP_URL_PATH); return isset($routes[$path]['GET']) && $routes[$path]['GET'][1] ? $target : null; }
    function destroyWebSession(): void { $_SESSION=[]; session_destroy(); }
    function escape(string $value): string { return htmlspecialchars($value,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8'); }
    function csrfToken(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
    function validCsrf(): bool { return isset($_SESSION['csrf']) && is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['csrf'],$_POST['csrf']); }
    function renderView(string $view,array $data=[]): void { extract($data,EXTR_SKIP); require dirname(__DIR__).'/views/'.$view.'.php'; }
    return;
}
if (parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)==='/__session') {
    session_name('SGIELSESSID'); session_start();
    $id=(int)($_GET['id'] ?? 0); $binding=hash('sha256','synthetic-binding');
    $_SESSION=['user_id'=>$id,'password_binding'=>$binding];
    if (isset($_GET['preview'])) $_SESSION['role_preview']=['id'=>$id,'binding'=>$binding];
    echo 'SESSION-SENTINEL'; return;
}
require __DIR__.'/index.php';
