<?php
declare(strict_types=1);
$root=dirname(__DIR__); $tmp=sys_get_temp_dir().'/report-evidence-'.bin2hex(random_bytes(8)); mkdir($tmp);
$db=new PDO('sqlite:'.$tmp.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
CREATE TABLE memoria_anual_ia(id_memoria INTEGER PRIMARY KEY,estado_documento TEXT,texto_final_editado TEXT); CREATE TABLE annual_report_reopenings(id INTEGER PRIMARY KEY,report_id INTEGER);
CREATE TABLE poliza_seguro(id_poliza INTEGER PRIMARY KEY,numero_poliza TEXT,compania_aseguradora TEXT,tipo_cobertura TEXT);
CREATE TABLE insurance_policy_attachment(id INTEGER PRIMARY KEY,policy_id INTEGER,filename TEXT,mime TEXT,created_at TEXT,payload BLOB);
CREATE TABLE report_evidence(report_id INTEGER,epoch INTEGER,attachment_id INTEGER,PRIMARY KEY(report_id,epoch,attachment_id));
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico'),(3,'Admin'),(4,'Directora'); INSERT INTO usuario VALUES(1,1,1,'synthetic-hash',0),(2,1,1,'synthetic-hash',0),(3,2,1,'synthetic-hash',0),(4,1,0,'synthetic-hash',0),(5,1,1,'synthetic-hash',0),(6,3,1,'synthetic-hash',0),(7,4,1,'synthetic-hash',0); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,5,'Directora',0),(3,7,'Directora',0);
INSERT INTO memoria_anual_ia VALUES(1,'Borrador Preliminar','draft'); INSERT INTO poliza_seguro VALUES(1,'SYNTH','Policy','Test');
INSERT INTO insurance_policy_attachment VALUES(1,1,'evidence.pdf','application/pdf','2026-01-01',X'5041594C4F4144'),(2,1,'other.pdf','application/pdf','2026-01-01',X'5041594C4F4144');");
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); if(!$socket) throw new RuntimeException($error);
$port=(int)substr(strrchr(stream_socket_get_name($socket,false),':'),1); fclose($socket);
$env=getenv(); $env['REPORT_EVIDENCE_DB']=$tmp.'/fixture.sqlite';
$process=proc_open([PHP_BINARY,'-S',"127.0.0.1:$port",$root.'/tests/fixtures/report-evidence-router.php'],[0=>['pipe','r'],1=>['file',$tmp.'/server.log','a'],2=>['file',$tmp.'/server.log','a']],$pipes,$root,$env);
if (!is_resource($process)) throw new RuntimeException('Server failed'); fclose($pipes[0]);
register_shutdown_function(static function() use ($process,$tmp,&$db):void { proc_terminate($process); proc_close($process); $db=null; foreach(glob($tmp.'/*')?:[] as $file) unlink($file); rmdir($tmp); });
function request(string $path,?array $post=null,int $actor=1):array { global $port; $ctx=stream_context_create(['http'=>['method'=>$post===null?'GET':'POST','header'=>"Content-Type: application/x-www-form-urlencoded\r\nX-Actor: $actor",'content'=>$post===null?'':http_build_query($post),'ignore_errors'=>true,'follow_location'=>0,'timeout'=>5]]); $body=@file_get_contents("http://127.0.0.1:$port$path",false,$ctx); $headers=function_exists('http_get_last_response_headers')?http_get_last_response_headers():$http_response_header; if($body===false||empty($headers)) throw new RuntimeException('Server unavailable'); preg_match('~HTTP/\S+ (\d+)~',$headers[0],$m); return [(int)$m[1],$body]; }
function check(bool $ok,string $name):void { if(!$ok) throw new RuntimeException('FAIL '.$name); echo "PASS $name\n"; }
function dataState():array { global $db; $result=[]; foreach(['report_evidence','log_auditoria','sqlite_sequence'] as $table) $result[]=$db->query('SELECT * FROM '.$table)->fetchAll(PDO::FETCH_ASSOC); return $result; }
function rejected(string $path,?array $post,int $actor,int $status,string $label):string { $before=dataState(); [$actual,$html]=request($path,$post,$actor); check($actual===$status && dataState()===$before,$label.' without persisted effects'); return $html; }
function tokens(string $html):array { $out=[]; foreach(['report_token','selection_token'] as $key) { preg_match('/name="'.$key.'" value="([a-f0-9]+)"/',$html,$m); if(empty($m[1])) throw new RuntimeException('Missing '.$key); $out[$key]=$m[1]; } return $out; }
try {
    $response=null; for($i=0;$i<40;$i++) { try {$response=request('/memoria-anual/evidencias?id=1'); break;} catch(RuntimeException) {usleep(50000);} }
    if($response===null) throw new RuntimeException('Server did not start');
    check($response[0]===200,'saved report evidence page');
    foreach ([2=>[404,'Versión histórica no encontrada.'],7=>[404,'Versión histórica no encontrada.'],3=>[403,'Acceso denegado.'],4=>[403,'Acceso denegado.'],6=>[403,'Acceso denegado.']] as $actor=>$expected) {
        $before=dataState(); check(request('/fixture/history?id=bad',null,$actor)===$expected && dataState()===$before,'history guard '.$actor);
    }
    foreach ([2,5,7] as $admin) check(request('/memoria-anual/evidencias?id=1',null,$admin)[0]===200,'active admin without active director personnel '.$admin);
    check(str_contains($response[1],'evidence.pdf') && str_contains($response[1],'SYNTH') && !str_contains($response[1],'PAYLOAD'),'metadata without bytes');
    foreach(['report_token','selection_token'] as $token) { preg_match('/name="'.$token.'" value="([a-f0-9]+)"/',$response[1],$m); if(empty($m[1])) throw new RuntimeException('Missing '.$token); $tokens[$token]=$m[1]; }
    [$badStatus,$badHtml]=request('/memoria-anual/evidencias?id=1',['csrf'=>'fixture-csrf','adjuntos'=>[1,999]]+$tokens);
    check($badStatus===422 && preg_match('/value="1"\s+checked/',$badHtml)===1,'invalid submission preserves valid selection');
    [$status]=request('/memoria-anual/evidencias?id=1',['csrf'=>'fixture-csrf','adjuntos'=>[1]]+$tokens);
    check(in_array($status,[200,303],true) && (int)$db->query('SELECT COUNT(*) FROM report_evidence')->fetchColumn()===1,'save selected reference');
    [$status,$html]=request('/memoria-anual/evidencias?id=1'); check($status===200 && str_contains($html,'checked'),'selected reference shown');
    $fresh=tokens($html); $path='/memoria-anual/evidencias?id=1'; $form=['csrf'=>'fixture-csrf']+$fresh;
    rejected($path,['csrf'=>'bad']+$fresh,1,403,'CSRF');
    rejected('/memoria-anual/evidencias?id=99',null,1,404,'missing report');
    rejected('/memoria-anual/evidencias?id=99',$form,1,404,'missing report POST');
    foreach ([6=>303,3=>403,4=>303] as $actor=>$expected) {
        rejected($path,null,$actor,$expected,'unauthorized GET '.$actor);
        rejected($path,$form,$actor,$expected,'unauthorized POST '.$actor);
    }
    rejected($path,['adjuntos'=>'1']+$form,1,422,'non-array IDs');
    rejected($path,['adjuntos'=>[1,1]]+$form,1,422,'duplicate IDs');
    $invalid=rejected($path,['adjuntos'=>[2,999]]+$form,1,422,'invalid attachment');
    check(preg_match('/value="2"\s+checked/',$invalid)===1 && tokens($invalid)===$fresh,'422 preserves valid choice and refreshes tokens');
    $stale=$fresh;
    [$status]=request($path,['adjuntos'=>[2]]+$form); check($status===303,'another selection saved');
    $conflict=rejected($path,['adjuntos'=>[1]]+['csrf'=>'fixture-csrf']+$stale,1,409,'stale selection');
    check(str_contains($conflict,'Guardado actualmente') && preg_match('/value="1"\s+checked/',$conflict)===1 && str_contains($conflict,'revisá')===false && tokens($conflict)!==$stale,'conflict shows submitted and current with fresh tokens');
    $db->exec("UPDATE memoria_anual_ia SET estado_documento='Aprobado Oficial' WHERE id_memoria=1");
    [$status,$approved]=request($path); check($status===200 && str_contains($approved,'other.pdf') && !str_contains($approved,'evidence.pdf') && !str_contains($approved,'name="adjuntos[]"'),'approved shows only selected metadata');
    rejected($path,['adjuntos'=>[]]+['csrf'=>'fixture-csrf']+tokens($conflict),1,409,'approved POST');
    $db->exec("INSERT INTO annual_report_reopenings VALUES(7,1); UPDATE memoria_anual_ia SET estado_documento='Borrador Preliminar' WHERE id_memoria=1");
    [$status,$reopened]=request($path); check($status===200 && !str_contains($reopened,'checked') && (int)$db->query('SELECT COUNT(*) FROM report_evidence WHERE epoch=0 AND attachment_id=2')->fetchColumn()===1,'seeded reopening empty and previous references retained');
    foreach ([2,7] as $admin) {
        [$status,$page]=request($path,null,$admin); $before=(int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
        [$saved]=request($path,['csrf'=>'fixture-csrf','adjuntos'=>[$admin===2?1:2]]+tokens($page),$admin);
        $selected=$db->query('SELECT attachment_id FROM report_evidence WHERE epoch=7')->fetchColumn();
        $last=$db->query('SELECT id_usuario FROM log_auditoria ORDER BY id_log DESC LIMIT 1')->fetchColumn();
        check($status===200 && $saved===303 && (int)$selected===($admin===2?1:2) && (int)$last===$admin && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===$before+1,'active admin selection '.$admin);
    }
    $index=file_get_contents($root.'/index.php'); foreach(['reportEvidenceShow','reportEvidenceSave'] as $action) check(str_contains($index,"'$action' => (new ReportEvidenceController(new ReportEvidence(\$db)))"),'index wiring '.$action);
} catch(Throwable $e) { fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
