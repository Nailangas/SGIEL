<?php
declare(strict_types=1);
$root=dirname(__DIR__,2); define('BASE_PATH','');
require $root.'/vendor/autoload.php';
require $root.'/tests/config/helpers.php';
foreach (['Usuario','AnnualReportAI','ProtectedEvidence'] as $name) require $root.'/models/'.$name.'.php';
require $root.'/middleware/AuthMiddleware.php';
require $root.'/services/PdfService.php';
require $root.'/controllers/AnnualReportController.php';
$db=new PDO('sqlite:'.getenv('EVIDENCE_PDF_DB'),null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
session_start();
$_SESSION=['user_id'=>(int)($_SERVER['HTTP_X_ACTOR'] ?? 1),'password_binding'=>hash('sha256','synthetic-hash')];
$routes=require $root.'/config/routes.php'; $path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
try {
    if ($path==='/fixture-legacy-pdf') {
        (new AuthMiddleware(new Usuario($db)))->requireUser($routes['/memoria-anual/pdf']['GET'][1]);
        $year=2024; $key='memoria_anual_dgpjrp'; $month=0; $approved='2024-01-01'; $tpl=AnnualReportAI::TEMPLATES[$key];
        PdfService::renderInstitutionalDocument([
            'year'=>$year, 'template_key'=>$key, 'title'=>$tpl['pdf_title'].' — EJERCICIO '.$year,
            'subtitle'=>AnnualReportAI::formatPeriodLabel($year,$key,$month).' • '.$tpl['normativa'],
            'approved_at'=>$approved, 'body'=>'SIN ANEXO', 'historical'=>false,
            'trace_code'=>'AUD-MEM-'.$year.'-'.strtoupper(substr(hash('sha256',$year.'|'.$key.'|'.$month.'|'.$approved),0,8)),
        ],true,'memoria_anual_2024.pdf');
    }
    [$action,$roles]=$routes[$path]['GET'];
    $user=(new AuthMiddleware(new Usuario($db)))->requireUser($roles);
    $controller=new AnnualReportController(new AnnualReportAI($db),$db);
    match($action) { 'annualReportPdf'=>$controller->downloadPdf($user), 'annualReportHistoricalPdf'=>$controller->historicalPdf($user) };
} catch (Throwable) { http_response_code(503); echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.'; }
