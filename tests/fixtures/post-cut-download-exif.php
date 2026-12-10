<?php
declare(strict_types=1);
// Only an owned temporary SQLite database supplied by the test; never an application entry point.
$root=dirname(__DIR__,2); $file=getenv('POST_CUT_FIXTURE_DB');
if (!$file || !str_starts_with(realpath(dirname($file)) ?: '', realpath(sys_get_temp_dir()) ?: 'NO_TEMP')) throw new RuntimeException('Temporary fixture required');
$db=new PDO('sqlite:'.$file,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if (PHP_SAPI==='cli') {
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER); CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); CREATE TABLE memoria_anual_ia(id_memoria INTEGER PRIMARY KEY,estado_documento TEXT,texto_final_editado TEXT); CREATE TABLE annual_report_reopenings(id INTEGER PRIMARY KEY,report_id INTEGER); CREATE TABLE report_evidence(report_id INTEGER,epoch INTEGER,attachment_id INTEGER); CREATE TABLE report_attachment(id INTEGER PRIMARY KEY,report_id INTEGER,epoch INTEGER,actor_id INTEGER,filename TEXT,mime TEXT,payload BLOB,created_at TEXT); CREATE TABLE report_attachment_selection(report_id INTEGER,epoch INTEGER,attachment_id INTEGER); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY,id_usuario INTEGER,accion TEXT); INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Directora'),(3,'Personal Pedagogico'); INSERT INTO usuario VALUES(1,1,1,'synthetic-hash',0),(2,2,1,'synthetic-hash',0),(3,3,1,'synthetic-hash',0); INSERT INTO memoria_anual_ia VALUES(42,'Borrador Preliminar','synthetic');");
    $q=$db->prepare('INSERT INTO report_attachment VALUES(?,42,0,1,?,\'image/jpeg\',?,\'2026-01-03 12:00:00\')');
    for($i=1;$i<=4;$i++) { $q->bindValue(1,$i,PDO::PARAM_INT); $q->bindValue(2,$i===4?'<img src=x onerror=alert(1)>.jpg':"foto$i.jpg"); $q->bindValue(3,file_get_contents(dirname($file)."/$i.jpg"),PDO::PARAM_LOB); $q->execute(); }
    exit;
}
define('BASE_PATH','');
require $root.'/tests/config/helpers.php';
foreach (['Usuario','AnnualReportAI','ReportAttachment'] as $model) require $root.'/models/'.$model.'.php';
require $root.'/middleware/AuthMiddleware.php';
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if ($path==='/fixture/state') { $out=[]; foreach(['rol','usuario','personal_voluntario','memoria_anual_ia','annual_report_reopenings','report_evidence','report_attachment','report_attachment_selection','log_auditoria'] as $t) $out[$t]=$db->query("SELECT * FROM $t")->fetchAll(PDO::FETCH_ASSOC); header('Content-Type: text/plain'); echo hash('sha256',serialize($out)); exit; }
if ($path==='/fixture/gallery') {
    $id=42; $snapshot=['status'=>'Borrador Preliminar','report_token'=>'r','selection_token'=>'s','selected'=>[]]; $directSnapshot=['report_token'=>'r','selection_token'=>'s','selected'=>[]]; $directSubmitted=null; $directSubmittedIds=[]; $submitted=null; $submittedIds=[]; $attachments=[];
    $directAttachments=$db->query('SELECT id,filename,mime,length(payload) AS size,created_at FROM report_attachment ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    require $root.'/views/reports/evidence.php'; exit;
}
$routes=require $root.'/config/routes.php';
if ($path!=='/memoria-anual/evidencias/descargar' || !isset($routes[$path][$_SERVER['REQUEST_METHOD']])) { http_response_code(404); exit; }
$actor=(int)($_SERVER['HTTP_X_ACTOR'] ?? 1); $_SESSION=['csrf'=>'fixture-csrf']; if ($actor) $_SESSION+=['user_id'=>$actor,'password_binding'=>hash('sha256','synthetic-hash')];
[$action,$roles]=$routes[$path][$_SERVER['REQUEST_METHOD']];
if ($action!=='reportAttachmentDownload') throw new RuntimeException('Unexpected route');
$user=(new AuthMiddleware(new Usuario($db)))->requireUser($roles);
require $root.'/controllers/ReportAttachmentController.php';
(new ReportAttachmentController(new ReportAttachment($db)))->download($user);
