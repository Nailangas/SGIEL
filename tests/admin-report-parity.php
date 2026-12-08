<?php
declare(strict_types=1);
require dirname(__DIR__).'/models/AnnualReportAI.php';
require dirname(__DIR__).'/models/Usuario.php';
require dirname(__DIR__).'/models/DirectorPolicy.php';
require_once dirname(__DIR__).'/models/AdminAccessPolicy.php';
require dirname(__DIR__).'/models/ProtectedEvidence.php';
require dirname(__DIR__).'/models/ReportEvidence.php';
require dirname(__DIR__).'/models/LogAuditoria.php';
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
CREATE TABLE memoria_anual_ia(id_memoria INTEGER PRIMARY KEY,estado_documento TEXT,texto_final_editado TEXT);
CREATE TABLE annual_report_reopenings(id INTEGER PRIMARY KEY,report_id INTEGER);
CREATE TABLE poliza_seguro(id_poliza INTEGER PRIMARY KEY);
CREATE TABLE insurance_policy_attachment(id INTEGER PRIMARY KEY,policy_id INTEGER,filename TEXT,mime TEXT,created_at TEXT,payload BLOB);
CREATE TABLE report_evidence(report_id INTEGER,epoch INTEGER,attachment_id INTEGER);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Directora'),(3,'Admin'),(4,'Auxiliar'),(5,'Pedagogico');
INSERT INTO usuario VALUES(1,1,1),(2,2,1),(3,3,1),(4,4,1),(5,5,1),(6,1,0);
INSERT INTO personal_voluntario VALUES(1,1,'Auxiliar de Sala',1),(2,2,'Directora',0),(3,6,'Directora',1);
INSERT INTO memoria_anual_ia VALUES(1,'Borrador Preliminar','draft'); INSERT INTO poliza_seguro VALUES(1);");
$report=new ReportEvidence($db); $protected=new ProtectedEvidence($db);
foreach ([1,2] as $actor) {
    if ($report->snapshot(1,$actor)['selected']!==[] || $protected->listMetadata(1,$actor)!==[]) throw new RuntimeException('admin denied '.$actor);
    echo "PASS active admin $actor\n";
}
foreach ([3,4,5,6,99] as $actor) {
    $before=[$db->query('SELECT * FROM report_evidence')->fetchAll(),$db->query('SELECT * FROM log_auditoria')->fetchAll(),$db->query('SELECT * FROM sqlite_sequence')->fetchAll()];
    foreach ([fn()=>$report->snapshot(1,$actor),fn()=>$protected->listMetadata(1,$actor)] as $call) {
        try { $call(); throw new RuntimeException('actor allowed '.$actor); } catch (UnexpectedValueException $e) { if ($e->getMessage()!=='Acceso denegado.') throw $e; }
    }
    $after=[$db->query('SELECT * FROM report_evidence')->fetchAll(),$db->query('SELECT * FROM log_auditoria')->fetchAll(),$db->query('SELECT * FROM sqlite_sequence')->fetchAll()];
    if ($before!==$after) throw new RuntimeException('state changed '.$actor);
    echo "PASS rejected actor $actor\n";
}

function lifecycleDb(): PDO {
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
    CREATE TABLE memoria_anual_ia(id_memoria INTEGER PRIMARY KEY,anio_ejercicio INTEGER,prompt_metricas_anonimas TEXT,borrador_generado_ollama TEXT,texto_final_editado TEXT,estado_documento TEXT,declaracion_revision_humana INTEGER,aprobado_por_directora INTEGER,fecha_hora_aprobacion TEXT,ruta_memoria_pdf TEXT,fecha_hora_descarte TEXT,descartado_por_directora INTEGER,motivo_descarte TEXT);
    CREATE TABLE annual_report_reopenings(id INTEGER PRIMARY KEY AUTOINCREMENT,report_id INTEGER,year INTEGER,version INTEGER,report_json TEXT,reason TEXT,actor_id INTEGER,reopened_at TEXT);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
    INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Directora'),(3,'Admin'),(4,'Personal Pedagogico');
    INSERT INTO usuario VALUES(1,1,1),(2,2,1),(3,3,1),(4,4,1),(5,1,0);
    INSERT INTO personal_voluntario VALUES(1,2,'Directora',0),(2,5,'Directora',1);
    INSERT INTO memoria_anual_ia VALUES(7,2026,'prompt','generated','old','Borrador Preliminar',0,NULL,NULL,NULL,NULL,NULL,NULL)");
    return $db;
}
function lifecycleState(PDO $db): array {
    $result=[]; foreach (['rol','usuario','personal_voluntario','memoria_anual_ia','annual_report_reopenings','log_auditoria','sqlite_sequence'] as $table) $result[$table]=$db->query("SELECT * FROM $table ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
    return $result;
}
function lifecycleCall(AnnualReportAI $m, string $op, int $actor): void {
    $token=AnnualReportAI::discardSnapshot($m->getReport(2026));
    match($op) {
        'save'=> $m->saveDraft(7,2026,'edited',$token,$actor),
        'approve'=> $m->approve(2026,'official',$actor,true),
        'discard'=> $m->discard(7,2026,$actor,'reason',$token),
        'reopen'=> $m->reopen(7,2026,$actor,true,'reason',$token),
    };
}
foreach (['save','approve','discard','reopen'] as $op) {
    foreach ([1,2,3,4,5] as $actor) {
        $db=lifecycleDb(); if ($op==='reopen') $db->exec("UPDATE memoria_anual_ia SET estado_documento='Aprobado Oficial',declaracion_revision_humana=1,aprobado_por_directora=1");
        $m=new AnnualReportAI($db); $before=lifecycleState($db);
        if ($actor<=2) {
            lifecycleCall($m,$op,$actor); $after=lifecycleState($db); $row=$after['memoria_anual_ia'][0];
            $expected=match($op) {'save'=>'Borrador Preliminar','approve'=>'Aprobado Oficial','discard'=>'Descartado','reopen'=>'Borrador Preliminar'};
            if ($row['estado_documento']!==$expected || count($after['log_auditoria'])!==1 || (int)$after['log_auditoria'][0]['id_usuario']!==$actor || ($op==='save' && $row['texto_final_editado']!=='edited') || ($op==='approve' && (int)$row['aprobado_por_directora']!==$actor) || ($op==='discard' && (int)$row['descartado_por_directora']!==$actor) || ($op==='reopen' && (count($after['annual_report_reopenings'])!==1 || (int)$after['annual_report_reopenings'][0]['actor_id']!==$actor))) throw new RuntimeException("bad $op actor $actor");
        } else {
            $message=match($op) {'save'=>'Solo Dirección activa puede guardar borradores.','approve'=>'Solo Dirección activa puede aprobar memorias.','discard'=>'Solo Dirección activa puede descartar borradores.','reopen'=>'Solo Dirección activa puede reabrir memorias.'};
            try { lifecycleCall($m,$op,$actor); throw new RuntimeException("unauthorized $op actor $actor"); }
            catch (DomainException $e) { if ($e->getMessage()!==$message || lifecycleState($db)!==$before || $db->inTransaction()) throw $e; }
        }
        echo "PASS lifecycle $op actor $actor\n";
    }
}
