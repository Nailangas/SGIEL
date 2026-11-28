<?php
declare(strict_types=1);
$root=dirname(__DIR__,2);
require "$root/vendor/autoload.php";
foreach (['models/Usuario.php','models/DirectorPolicy.php','models/AnnualReportAI.php','models/LogAuditoria.php','models/ParametroSistema.php','middleware/AuthMiddleware.php','controllers/AnnualReportController.php','services/PdfService.php'] as $file) require "$root/$file";
function validCsrf(): bool { return ($_POST['csrf'] ?? '') === 'fixture-token'; }
function csrfToken(): string { return 'fixture-token'; }
function redirectTo(string $path): never { header('Location: '.$path, true, 303); exit; }
function destroyWebSession(): void { $_SESSION=[]; }
function escape($s): string { return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }
function format_datetime_ar($s): string { return (string)$s; }
function renderView(string $view,array $data): void { extract($data); require dirname(__DIR__,2).'/views/'.$view.'.php'; }
define('BASE_PATH','');
$db=new PDO('sqlite:'.getenv('REOPEN_FIXTURE_DB'),null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$actor=(int)($_GET['actor']??1); $_SESSION=['user_id'=>$actor,'password_binding'=>hash('sha256','binding')];
$routes=require "$root/config/routes.php"; $path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH); $route=$routes[$path][$_SERVER['REQUEST_METHOD']]??null;
if (!$route) { http_response_code(404); echo 'Not found'; return; }
$user=(new AuthMiddleware(new Usuario($db)))->requireUser($route[1]);
$controller=new AnnualReportController(new AnnualReportAI($db),$db);
match($route[0]) { 'annualReport'=>$controller->show($user), 'annualReportReopen'=>$controller->reopen($user), 'annualReportHistoricalPdf'=>$controller->historicalPdf($user), 'annualReportPdf'=>$controller->downloadPdf($user), 'annualReportApprove'=>$controller->approve($user), 'annualReportSaveDraft'=>$controller->saveDraft($user), 'annualReportDiscard'=>$controller->discard($user), default=>null };
