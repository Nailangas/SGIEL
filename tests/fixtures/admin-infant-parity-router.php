<?php
declare(strict_types=1);
$root=dirname(__DIR__,2);
foreach (['models/Usuario.php','middleware/AuthMiddleware.php','models/AdminAccessPolicy.php','models/DirectorPolicy.php','models/InfantEditing.php','controllers/InfantEditingController.php','models/InfantRegistry.php','models/VacancyReservations.php','models/InfantCustody.php','controllers/InfantController.php','controllers/InfantCustodyController.php'] as $file) require_once "$root/$file";
function redirectTo(string $path): never { header('Location: '.$path,true,303); exit; }
function destroyWebSession(): void { $_SESSION=[]; }
function validCsrf(): bool { return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'],(string)$_POST['csrf']); }
function escape(string $value): string { return htmlspecialchars($value,ENT_QUOTES,'UTF-8'); }
function renderView(string $view,array $data=[]): void { echo json_encode(['view'=>$view,'data'=>$data],JSON_THROW_ON_ERROR); }
$db=new PDO('sqlite:'.getenv('PARITY_FIXTURE_DB'),null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$_SESSION=['user_id'=>(int)($_SERVER['HTTP_X_ACTOR'] ?? 0),'password_binding'=>hash('sha256','fixture'),'csrf'=>'fixture-csrf'];
$routes=require "$root/config/routes.php";
[$action,$roles]=$routes[parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)][$_SERVER['REQUEST_METHOD']] ?? [null,null];
if ($action===null) { http_response_code(404); exit; }
$user=(new AuthMiddleware(new Usuario($db)))->requireUser($roles);
match($action) {
 'infantEdit','infantUpdate'=>(new InfantEditingController(new InfantEditing($db),new AdminAccessPolicy($db)))->handle($user,$action==='infantUpdate'),
 'infantCustody'=>(new InfantCustodyController(new InfantCustody($db)))->show($user),
 'infantEnqueue'=>(new InfantController(new InfantRegistry($db),$db))->enqueue($user),
 'infantOfferAccept','infantOfferReject'=>(new InfantController(new InfantRegistry($db),$db))->respondOffer($user,$action==='infantOfferAccept'),
 default=>throw new RuntimeException('Unexpected action'),
};
