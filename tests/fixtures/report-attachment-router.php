<?php
declare(strict_types=1);
$root=dirname(__DIR__,2); define('BASE_PATH','');
require $root.'/tests/config/helpers.php';
foreach (['Usuario','DirectorPolicy','AnnualReportAI','ProtectedEvidence','ReportEvidence','ReportAttachment'] as $model) require $root.'/models/'.$model.'.php';
require $root.'/middleware/AuthMiddleware.php';
$db=new PDO('sqlite:'.getenv('REPORT_ATTACHMENT_DB'),null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$_SESSION=['csrf'=>'fixture-csrf','user_id'=>(int)($_SERVER['HTTP_X_ACTOR'] ?? 1),'password_binding'=>hash('sha256','synthetic-hash')];
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH); $routes=require $root.'/config/routes.php';
if (!isset($routes[$path][$_SERVER['REQUEST_METHOD']])) { http_response_code(404); exit('Página no encontrada.'); }
try {
    [$action,$roles]=$routes[$path][$_SERVER['REQUEST_METHOD']];
    $user=(new AuthMiddleware(new Usuario($db)))->requireUser($roles);
    require $root.'/controllers/ReportEvidenceController.php';
    if (is_file($root.'/controllers/ReportAttachmentController.php')) require $root.'/controllers/ReportAttachmentController.php';
    match($action) {
        'reportEvidenceShow'=>(new ReportEvidenceController(new ReportEvidence($db),new ReportAttachment($db)))->show($user),
        'reportAttachmentSelect'=>(new ReportAttachmentController(new ReportAttachment($db),new ReportEvidenceController(new ReportEvidence($db),new ReportAttachment($db))))->select($user),
        'reportAttachmentUpload'=>(new ReportAttachmentController(new ReportAttachment($db)))->upload($user),
        'reportAttachmentDownload'=>(new ReportAttachmentController(new ReportAttachment($db)))->download($user),
        default=>throw new RuntimeException('Unsupported fixture action'),
    };
} catch (Throwable) { http_response_code(503); echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.'; }
