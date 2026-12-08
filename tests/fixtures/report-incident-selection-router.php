<?php
declare(strict_types=1);
define('BASE_PATH',''); $root=dirname(__DIR__,2);
require "$root/models/Usuario.php"; require "$root/middleware/AuthMiddleware.php";
function escape($s): string { return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function redirectTo(string $path): never { http_response_code(303); header('Location: '.$path); exit; }
function destroyWebSession(): void { $_SESSION=[]; session_destroy(); }
function validCsrf(): bool { return is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['csrf'],$_POST['csrf']); }
function csrfToken(): string { return $_SESSION['csrf']; }
function renderView(string $view,array $data): void { extract($data); require dirname(__DIR__,2)."/views/$view.php"; }
$db=new PDO('sqlite:'.getenv('INCIDENT_DB'),null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); $db->exec('PRAGMA foreign_keys=ON');
session_start(); $_SESSION=['user_id'=>(int)($_SERVER['HTTP_X_ACTOR'] ?? 1),'password_binding'=>hash('sha256','synthetic'),'csrf'=>'fixture-csrf'];
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH); $routes=require "$root/config/routes.php"; $method=$_SERVER['REQUEST_METHOD'];
if (!isset($routes[$path][$method])) { http_response_code(404); exit('Página no encontrada.'); }
[$action,$roles]=$routes[$path][$method]; $user=(new AuthMiddleware(new Usuario($db)))->requireUser($roles);
require "$root/models/AnnualReportAI.php"; require "$root/models/ProtectedEvidence.php"; require "$root/models/ReportIncidentSelection.php"; require "$root/controllers/ReportIncidentController.php";
$c=new ReportIncidentController(new ReportIncidentSelection($db));
match($action) { 'reportIncidentShow'=>$c->show($user), 'reportIncidentSave'=>$c->save($user), default=>null };
