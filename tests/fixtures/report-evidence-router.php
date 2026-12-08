<?php
declare(strict_types=1);
$root=dirname(__DIR__,2); define('BASE_PATH','');
require $root.'/tests/config/helpers.php';
foreach (['Usuario','DirectorPolicy','AnnualReportAI','ProtectedEvidence','ReportEvidence','ReportAttachment'] as $model) require $root.'/models/'.$model.'.php';
require $root.'/middleware/AuthMiddleware.php';
$db=new PDO('sqlite:'.getenv('REPORT_EVIDENCE_DB'),null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE IF NOT EXISTS report_attachment(id INTEGER PRIMARY KEY AUTOINCREMENT,report_id INTEGER,epoch INTEGER,actor_id INTEGER,filename TEXT,mime TEXT,payload BLOB,created_at TEXT)');
$db->exec('CREATE TABLE IF NOT EXISTS report_attachment_selection(report_id INTEGER,epoch INTEGER,attachment_id INTEGER,PRIMARY KEY(report_id,epoch,attachment_id))');
$_SESSION=['csrf'=>'fixture-csrf','user_id'=>(int)($_SERVER['HTTP_X_ACTOR'] ?? 1),'password_binding'=>hash('sha256','synthetic-hash')];
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if ($path==='/fixture/history') {
    require $root.'/controllers/AnnualReportController.php';
    (new AnnualReportController(new AnnualReportAI($db),$db))->historicalPdf(['id_usuario'=>(int)($_SERVER['HTTP_X_ACTOR'] ?? 1)]);
    exit;
}
$routes=require $root.'/config/routes.php';
if (!isset($routes[$path][$_SERVER['REQUEST_METHOD']])) { http_response_code(404); exit('Página no encontrada.'); }
[$action,$roles]=$routes[$path][$_SERVER['REQUEST_METHOD']];
$user=(new AuthMiddleware(new Usuario($db)))->requireUser($roles);
require $root.'/controllers/ReportEvidenceController.php';
$controller=new ReportEvidenceController(new ReportEvidence($db),new ReportAttachment($db));
match($action) { 'reportEvidenceShow'=>$controller->show($user), 'reportEvidenceSave'=>$controller->save($user) };
