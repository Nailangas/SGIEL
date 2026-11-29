<?php
declare(strict_types=1);
$root=(string)getenv('LIFECYCLE_ROOT'); $nonce=(string)getenv('LIFECYCLE_NONCE'); $real=realpath($root);
if (PHP_SAPI!=='cli-server' || $real===false || is_link($root) || realpath(dirname($real))!==realpath(sys_get_temp_dir())
    || !str_starts_with(basename($real),'sgiel-lifecycle-') || !preg_match('/^[a-f0-9]{48}$/D',$nonce)
    || is_link($real.'/owner') || !is_file($real.'/owner') || !hash_equals($nonce,(string)file_get_contents($real.'/owner'))
    || is_link($real.'/fixture.sqlite') || is_link($real.'/sessions')) { http_response_code(403); exit; }
define('BASE_PATH',''); ini_set('display_errors','0');
session_save_path($real.'/sessions'); session_name('SGIELSESSID');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax']); session_start();
$db=new PDO('sqlite:'.$real.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$repo=dirname(__DIR__,2);
require_once $repo.'/vendor/composer/ClassLoader.php';
$loader=new Composer\Autoload\ClassLoader();
$loader->addPsr4('Symfony\\Polyfill\\Mbstring\\',$repo.'/vendor/symfony/polyfill-mbstring');
$loader->register(); require_once $repo.'/vendor/symfony/polyfill-mbstring/bootstrap.php';
foreach (['Usuario','LogAuditoria','DirectorPolicy','ParametroSistema','InfantRegistry','InfantArchival','InfantBatch'] as $name) require_once $repo.'/models/'.$name.'.php';
foreach (['AuthController','InfantController','InfantArchivalController','InfantBatchController','RolePreviewController'] as $name) require_once $repo.'/controllers/'.$name.'.php';
require_once $repo.'/middleware/RolePreview.php'; require_once $repo.'/middleware/AuthMiddleware.php';
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH); $method=$_SERVER['REQUEST_METHOD'];
if ($method==='GET' && in_array($path,['/public/sgiel-ui.js','/public/theme.js','/public/style.css'],true)) {
    header('Content-Type: '.(str_ends_with($path,'.js') ? 'application/javascript' : 'text/css')); readfile($repo.$path); exit;
}
// The rendered modal obtains available spaces through the application's existing Database API.
class Database { public static function getConexion(): PDO { global $db; return $db; } }
if (!in_array($path,['/login','/','/vista-rol','/infantes','/infantes/baja','/infantes/lote'],true)) { http_response_code(404); exit; }
$routes=require $repo.'/config/routes.php'; if (!isset($routes[$path][$method])) { http_response_code(405); exit; }
[$action,$roles]=$routes[$path][$method]; $users=new Usuario($db); $preview=new RolePreview(new DirectorPolicy($db));
$auth=new AuthController($users,new LogAuditoria($db));
$user=$roles ? (new AuthMiddleware($users,$preview))->requireUser($roles) : null;
if ($user) { $actual=$user; $actual['role']=$user['real_role'] ?? $user['role']; $user['can_preview_role']=$preview->eligible($actual); }
$GLOBALS['sgiel_effective_user']=$user;
match($action) {
    'loginForm'=>$auth->showLogin(), 'login'=>$auth->login(), 'dashboard'=>print('Sesión ficticia iniciada.'),
    'rolePreview'=>(new RolePreviewController($preview))->handle($user),
    'infantSearch'=>(new InfantController(new InfantRegistry($db),$db))->search($user),
    'infantArchive'=>(new InfantArchivalController(new InfantArchival($db),new DirectorPolicy($db)))->handle($user),
    'infantArchiveSave'=>(new InfantArchivalController(new InfantArchival($db),new DirectorPolicy($db)))->handle($user,true),
    'infantBatch'=>(new InfantBatchController(new InfantBatch($db),new DirectorPolicy($db)))->handle($user),
    'infantBatchSave'=>(new InfantBatchController(new InfantBatch($db),new DirectorPolicy($db)))->handle($user,true),
};
function escape(string $v): string { return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function csrfToken(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function validCsrf(): bool { return isset($_SESSION['csrf']) && is_string($_POST['csrf']??null) && hash_equals($_SESSION['csrf'],$_POST['csrf']); }
function redirectTo(string $path): never { header('Location: '.BASE_PATH.$path,true,303); exit; }
function destroyWebSession(): void { $_SESSION=[]; $p=session_get_cookie_params(); setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>$p['path'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Lax']); session_destroy(); }
function currentUser(): ?array { global $db; return isset($_SESSION['user_id']) ? (new Usuario($db))->byId((int)$_SESSION['user_id']) : null; }
function renderView(string $view,array $data=[]): void { extract($data,EXTR_SKIP); require dirname(__DIR__,2).'/views/'.$view.'.php'; }
