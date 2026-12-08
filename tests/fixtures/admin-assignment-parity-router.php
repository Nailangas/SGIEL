<?php
declare(strict_types=1);
$root=dirname(__DIR__,2);
foreach (['models/Usuario.php','middleware/AuthMiddleware.php','models/KioskAttendance.php','models/RoomShiftAssignment.php','controllers/JornadaController.php','controllers/AssignmentController.php'] as $file) require_once "$root/$file";
function redirectTo(string $path): never { header('Location: '.$path,true,303); exit; }
function destroyWebSession(): void { $_SESSION=[]; }
function validCsrf(): bool { return isset($_POST['csrf']) && is_string($_POST['csrf']) && hash_equals($_SESSION['csrf'],$_POST['csrf']); }
function escape($value): string { return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); }
function renderView(string $view,array $data=[]): void { echo json_encode(['view'=>$view,'data'=>$data],JSON_THROW_ON_ERROR); }
$db=new PDO('sqlite:'.getenv('PARITY_FIXTURE_DB'),null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$_SESSION=['user_id'=>(int)($_SERVER['HTTP_X_ACTOR'] ?? 0),'password_binding'=>hash('sha256','fixture'),'csrf'=>'fixture-csrf'];
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH); $routes=require "$root/config/routes.php";
[$action,$roles]=$routes[$path][$_SERVER['REQUEST_METHOD']] ?? [null,null];
if ($action===null) { http_response_code(404); exit; }
$user=(new AuthMiddleware(new Usuario($db)))->requireUser($roles);
match($action) {
 'jornadasInconclusas'=>(new JornadaController(new KioskAttendance($db)))->list($user),
 'jornadasRegularize'=>(new JornadaController(new KioskAttendance($db)))->regularize($user),
 'assignmentBoard'=>(new AssignmentController(new RoomShiftAssignment($db)))->board($user),
 'assignmentSave'=>(new AssignmentController(new RoomShiftAssignment($db)))->assign($user),
 'assignmentHabitualSave'=>(new AssignmentController(new RoomShiftAssignment($db)))->assignHabitual($user),
 default=>throw new RuntimeException('Unexpected action'),
};
