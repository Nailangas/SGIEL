<?php
declare(strict_types=1);
$root=dirname(__DIR__,2);
foreach (['models/Usuario.php','middleware/AuthMiddleware.php','models/KioskAttendance.php','models/KioskTerminal.php','models/ParametroSistema.php','models/DirectorPolicy.php','models/AdminAccessPolicy.php','controllers/KioskController.php'] as $file) require_once "$root/$file";
const BASE_PATH='';
function redirectTo(string $path): never { header('Location: '.$path,true,303); exit; }
function destroyWebSession(): void { $_SESSION=[]; }
function validCsrf(): bool { return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'],$_POST['csrf']); }
function renderView(string $view,array $data=[]): void { echo json_encode(['view'=>$view]); }
$db=new PDO('sqlite:'.getenv('PARITY_FIXTURE_DB'),null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$_SESSION=['user_id'=>(int)($_SERVER['HTTP_X_ACTOR'] ?? 0),'password_binding'=>hash('sha256','fixture'),'csrf'=>'fixture-csrf'];
$routes=require "$root/config/routes.php";
[$action,$roles]=$routes['/terminal'][$_SERVER['REQUEST_METHOD']] ?? [null,null];
if ($action===null) { http_response_code(404); exit; }
$user=(new AuthMiddleware(new Usuario($db)))->requireUser($roles);
(new KioskController(new KioskAttendance($db),new KioskTerminal($db),new DirectorPolicy($db),admins: new AdminAccessPolicy($db)))->manage($user,$action==='terminalEnable');
