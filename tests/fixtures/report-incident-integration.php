<?php
declare(strict_types=1);
if (PHP_SAPI === 'cli') {
    define('BASE_PATH','');
    function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    function csrfToken(): string { return 'synthetic'; }
    require dirname(__DIR__,2).'/models/AnnualReportAI.php';
    $year=2025; $error=$success=''; $canDiscard=false; $history=[]; $historyError='';
    $metrics=['infantes_matriculados'=>0,'horas_voluntarias'=>0,'raciones_comedor'=>0,'raciones_especiales'=>0];
    $scenario=$argv[1] ?? 'selected';
    $report=['id_memoria'=>1,'estado_documento'=>$scenario==='approved' ? 'Aprobado Oficial' : 'Borrador Preliminar', 'texto_final_editado'=>'Texto humano', 'borrador_generado_ollama'=>'', 'fecha_hora_aprobacion'=>'2025-01-01'];
    $incidentSummaries=$scenario==='empty' ? [] : ['Se registra una novedad administrativa vinculada a la póliza de Responsabilidad Civil con fecha 2025-01-03.'];
    $incidentUnavailable=$scenario==='unavailable';
    require dirname(__DIR__,2).'/views/reports/annual.php'; exit;
}
define('BASE_PATH',''); $root=dirname(__DIR__,2);
require "$root/models/Usuario.php"; require "$root/middleware/AuthMiddleware.php";
function escape($s): string { return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function redirectTo(string $path): never { http_response_code(303); header('Location: '.$path); exit; }
function destroyWebSession(): void { $_SESSION=[]; session_destroy(); }
function validCsrf(): bool { return is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['csrf'],$_POST['csrf']); }
function csrfToken(): string { return $_SESSION['csrf']; }
function renderView(string $view,array $data): void { extract($data); require dirname(__DIR__,2)."/views/$view.php"; }
$db=new PDO('sqlite:'.getenv('INCIDENT_DB'),null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
session_start(); $_SESSION=['user_id'=>(int)($_SERVER['HTTP_X_ACTOR'] ?? 1),'password_binding'=>hash('sha256','synthetic'),'csrf'=>'fixture-csrf'];
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH); $routes=require "$root/config/routes.php"; $method=$_SERVER['REQUEST_METHOD'];
if (!isset($routes[$path][$method])) { http_response_code(404); exit('Página no encontrada.'); }
[$action,$roles]=$routes[$path][$method]; $user=(new AuthMiddleware(new Usuario($db)))->requireUser($roles);
require "$root/models/AnnualReportAI.php"; require "$root/controllers/AnnualReportController.php";
// ParametroSistema deliberately not loaded: no real configuration or Ollama probe.
$c=new AnnualReportController(new AnnualReportAI($db),$db);
match($action) { 'annualReport'=>$c->show($user), 'annualReportSaveDraft'=>$c->saveDraft($user), default=>http_response_code(404) };
