<?php
declare(strict_types=1);
$root=dirname(__DIR__); $tmp=sys_get_temp_dir().'/report-attachment-http-'.bin2hex(random_bytes(8)); mkdir($tmp);
$db=new PDO('sqlite:'.$tmp.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
CREATE TABLE memoria_anual_ia(id_memoria INTEGER PRIMARY KEY,estado_documento TEXT,texto_final_editado TEXT); CREATE TABLE annual_report_reopenings(id INTEGER PRIMARY KEY,report_id INTEGER);
CREATE TABLE poliza_seguro(id_poliza INTEGER PRIMARY KEY,numero_poliza TEXT,compania_aseguradora TEXT,tipo_cobertura TEXT);
CREATE TABLE insurance_policy_attachment(id INTEGER PRIMARY KEY,policy_id INTEGER,filename TEXT,mime TEXT,created_at TEXT,payload BLOB);
CREATE TABLE report_evidence(report_id INTEGER,epoch INTEGER,attachment_id INTEGER,PRIMARY KEY(report_id,epoch,attachment_id));
CREATE TABLE report_attachment(id INTEGER PRIMARY KEY AUTOINCREMENT,report_id INTEGER,epoch INTEGER,actor_id INTEGER,filename TEXT,mime TEXT,payload BLOB,created_at TEXT);
CREATE TABLE report_attachment_selection(report_id INTEGER,epoch INTEGER,attachment_id INTEGER,PRIMARY KEY(report_id,epoch,attachment_id));
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico'),(3,'Admin'),(4,'Directora'); INSERT INTO usuario VALUES(1,1,1,'synthetic-hash',0),(2,1,1,'synthetic-hash',0),(3,2,1,'synthetic-hash',0),(4,1,0,'synthetic-hash',0),(5,3,1,'synthetic-hash',0),(6,4,1,'synthetic-hash',0); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,6,'Directora',0);
INSERT INTO memoria_anual_ia VALUES(1,'Borrador Preliminar','draft'),(2,'Borrador Preliminar','other');");
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); if(!$socket) throw new RuntimeException($error);
$port=(int)substr(strrchr(stream_socket_get_name($socket,false),':'),1); fclose($socket);
$env=getenv(); $env['REPORT_ATTACHMENT_DB']=$tmp.'/fixture.sqlite';
$process=proc_open([PHP_BINARY,'-d','upload_max_filesize=8M','-d','post_max_size=9M','-S',"127.0.0.1:$port",$root.'/tests/fixtures/report-attachment-router.php'],[0=>['pipe','r'],1=>['file',$tmp.'/server.log','a'],2=>['file',$tmp.'/server.log','a']],$pipes,$root,$env);
if(!is_resource($process)) throw new RuntimeException('Server failed'); fclose($pipes[0]);
register_shutdown_function(static function() use (&$process,$tmp,&$db):void { proc_terminate($process); proc_close($process); $db=null; foreach(glob($tmp.'/*')?:[] as $file) unlink($file); rmdir($tmp); });
function request(string $path,?string $body=null,int $actor=1):array { global $port; $ctx=stream_context_create(['http'=>['method'=>$body===null?'GET':'POST','header'=>"X-Actor: $actor\r\n".($body===null?'':"Content-Type: multipart/form-data; boundary=test-boundary\r\n"),'content'=>$body??'','ignore_errors'=>true,'follow_location'=>0,'timeout'=>5]]); $response=@file_get_contents("http://127.0.0.1:$port$path",false,$ctx); $headers=function_exists('http_get_last_response_headers')?http_get_last_response_headers():$http_response_header; if($response===false||empty($headers)) throw new RuntimeException('Server unavailable'); preg_match('~HTTP/\S+ (\d+)~',$headers[0],$m); $h=[]; foreach(array_slice($headers,1) as $line) if(str_contains($line,':')) {[$k,$v]=explode(':',$line,2); $h[strtolower($k)]=trim($v);} return [(int)$m[1],$h,$response]; }
function check(bool $ok,string $name):void { if(!$ok) throw new RuntimeException('FAIL '.$name); echo "PASS $name\n"; }
function state():array { global $db; $s=[]; $tables=$db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN); foreach($tables as $table) $s[$table]=$db->query('SELECT * FROM "'.str_replace('"','""',$table).'"')->fetchAll(PDO::FETCH_ASSOC); return $s; }
function reject(callable $call,int $expected,string $name):string { $before=state(); [$status,,$body]=$call(); check($status===$expected && state()===$before,$name.' status='.$status.' no effects'); return $body; }
function selectionForm(string $report,string $selection,array $fields=[],string $csrf='fixture-csrf'):string { $parts=['csrf'=>$csrf,'direct_report_token'=>$report,'direct_selection_token'=>$selection]; $body=''; foreach($parts as $key=>$value) $body.="--test-boundary\r\nContent-Disposition: form-data; name=\"$key\"\r\n\r\n$value\r\n"; foreach($fields as [$key,$value]) $body.="--test-boundary\r\nContent-Disposition: form-data; name=\"$key\"\r\n\r\n$value\r\n"; return $body."--test-boundary--\r\n"; }
function selectionTokens(string $html):array { preg_match('/name="direct_report_token" value="([a-f0-9]+)"/',$html,$r); preg_match('/name="direct_selection_token" value="([a-f0-9]+)"/',$html,$s); return [$r[1]??'', $s[1]??'']; }
function form(string $token,string $filename,string $bytes,string $csrf='fixture-csrf',string $field='archivo'):string { return "--test-boundary\r\nContent-Disposition: form-data; name=\"csrf\"\r\n\r\n$csrf\r\n--test-boundary\r\nContent-Disposition: form-data; name=\"report_token\"\r\n\r\n$token\r\n--test-boundary\r\nContent-Disposition: form-data; name=\"$field\"; filename=\"$filename\"\r\nContent-Type: application/pdf\r\n\r\n$bytes\r\n--test-boundary--\r\n"; }
try {
    $response=null; for($i=0;$i<40;$i++) { try {$response=request('/memoria-anual/evidencias?id=1'); break;} catch(RuntimeException) {usleep(50000);} }
    if($response===null) throw new RuntimeException('Server did not start');
    $before=state(); [$routeStatus]=request('/memoria-anual/evidencias/adjuntar?id=1','');
    check($routeStatus!==404 && state()===$before,'direct upload route exists; got '.$routeStatus);
    [$selectionRoute]=request('/memoria-anual/adjuntos/seleccionar?id=1','');
    check($selectionRoute!==404,'direct selection route exists; got '.$selectionRoute);
    check($response[0]===200 && str_contains($response[2],'multipart/form-data'),'report page offers direct upload without policy');
    foreach ([2,6] as $actor) check(request('/memoria-anual/evidencias?id=1',null,$actor)[0]===200,'active admin without active director personnel '.$actor);
    preg_match('/name="report_token" value="([a-f0-9]+)"/',$response[2],$m); check(!empty($m[1]),'report token present'); $token=$m[1];
    $pdf="%PDF-1.4\nSynthetic exact bytes\n%%EOF";
    $body="--test-boundary\r\nContent-Disposition: form-data; name=\"csrf\"\r\n\r\nfixture-csrf\r\n--test-boundary\r\nContent-Disposition: form-data; name=\"report_token\"\r\n\r\n$token\r\n--test-boundary\r\nContent-Disposition: form-data; name=\"archivo\"; filename=\"directo.pdf\"\r\nContent-Type: application/pdf\r\n\r\n$pdf\r\n--test-boundary--\r\n";
    [$status,,$uploadResponse]=request('/memoria-anual/evidencias/adjuntar?id=1',$body);
    check($status===303 && (int)$db->query('SELECT COUNT(*) FROM report_attachment')->fetchColumn()===1 && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===1,'multipart route uploads and audits: '.$status.' '.$uploadResponse);
    $id=(int)$db->query('SELECT id FROM report_attachment')->fetchColumn();
    [$status,$headers,$bytes]=request('/memoria-anual/evidencias/descargar?id=1&adjunto='.$id);
    check($status===200 && $bytes===$pdf && ($headers['content-type']??'')==='application/pdf' && (int)($headers['content-length']??0)===strlen($pdf),'protected download exact bytes and MIME');
    check(($headers['x-content-type-options']??'')==='nosniff' && str_contains($headers['content-disposition']??'',"filename*=UTF-8''directo.pdf"),'download safe headers');
    [$status,,$html]=request('/memoria-anual/evidencias?id=1');
    check($status===200 && str_contains($html,'directo.pdf') && !str_contains($html,$pdf) && str_contains($html,'no incluido'),'metadata only and not included');
    check((int)$db->query('SELECT COUNT(*) FROM report_evidence')->fetchColumn()===0,'upload does not select');
    $select='/memoria-anual/adjuntos/seleccionar?id=1'; [$rt,$st]=selectionTokens($html); check($rt!=='' && $st!=='' && str_contains($html,'Seleccionar para anexo') && !preg_match('/name="direct_adjuntos\[\]"[^>]*checked/',$html),'direct form initially unchecked');
    $choice=[['direct_adjuntos[]',(string)$id]]; $post=selectionForm($rt,$st,$choice);
    foreach ([['direct_adjuntos','1'],['direct_adjuntos[]','999']] as $field) reject(fn()=>request($select,selectionForm($rt,$st,[$field])),422,'invalid selection '. $field[0]);
    reject(fn()=>request($select,selectionForm($rt,$st,[$choice[0],$choice[0]])),422,'duplicate selection');
    reject(fn()=>request($select,selectionForm($rt,$st,$choice,'bad')),403,'selection csrf');
    foreach([5=>303,3=>403,4=>303] as $actor=>$expected) reject(fn()=>request($select,$post,$actor),$expected,'selection unauthorized '.$actor);
    [$status]=request($select,$post); check($status===303 && (int)$db->query('SELECT COUNT(*) FROM report_attachment_selection')->fetchColumn()===1 && (int)$db->query('SELECT COUNT(*) FROM report_evidence')->fetchColumn()===0,'selection saved independently');
    $conflict=reject(fn()=>request($select,selectionForm($rt,$st,[])),409,'stale direct selection');
    check(str_contains($conflict,'Guardado actualmente: sí') && str_contains($conflict,'guardar explícitamente de nuevo') && selectionTokens($conflict)[1]!==$st,'conflict shows current and fresh tokens');
    [$rt2,$st2]=selectionTokens($conflict); $invalid=reject(fn()=>request($select,selectionForm($rt2,$st2,[$choice[0],['direct_adjuntos[]','999']])),422,'invalid preserves valid selection');
    check((bool)preg_match('/name="direct_adjuntos\[\]" value="'.$id.'"\s+checked/',$invalid),'422 retains valid choice');
    [$status]=request($select,selectionForm($rt2,$st2,[])); check($status===303 && (int)$db->query('SELECT COUNT(*) FROM report_attachment_selection')->fetchColumn()===0,'explicit none clears selection');
    [$status,,$fresh]=request('/memoria-anual/evidencias?id=1'); [$rt3,$st3]=selectionTokens($fresh);
    $db->exec("INSERT INTO report_attachment(report_id,epoch,actor_id,filename,mime,payload,created_at) VALUES(2,0,1,'other.pdf','application/pdf','synthetic','2025-01-01')"); $foreign=(int)$db->lastInsertId();
    reject(fn()=>request($select,selectionForm($rt3,$st3,[['direct_adjuntos[]',(string)$foreign]])),422,'cross-report selection');
    preg_match('/name="selection_token" value="([a-f0-9]+)"/',$fresh,$policy); reject(fn()=>request($select,selectionForm($rt3,$policy[1],$choice)),409,'policy token cannot select direct files');
    $db->exec("UPDATE memoria_anual_ia SET texto_final_editado='stale selection report' WHERE id_memoria=1");
    $stale=reject(fn()=>request($select,selectionForm($rt3,$st3,$choice)),409,'stale direct report'); check(str_contains($stale,'Guardar selección de archivos') && str_contains($stale,'checked'),'stale report retains choice and offers resubmit');
    $db->exec("UPDATE memoria_anual_ia SET texto_final_editado='changed' WHERE id_memoria=1");
    $conflict=reject(fn()=>request('/memoria-anual/evidencias/adjuntar?id=1',$body),409,'stale report');
    check(str_contains($conflict,'directo.pdf') && str_contains($conflict,'seleccionar'),'stale report preserves filename and requests reselection');
    // Filename validation precedes stale-token checking and its allowlist excludes HTML metacharacters.
    $adversarial='<script>alert(1)</script>.pdf';
    $invalid=reject(fn()=>request('/memoria-anual/evidencias/adjuntar?id=1',form($token,$adversarial,$pdf)),422,'stale adversarial filename');
    check(!str_contains($invalid,'<script>'),'invalid filename does not expose script');
    $invalid=reject(fn()=>request('/memoria-anual/evidencias/adjuntar?id=1',form($token,'evidencia & copia.pdf',$pdf)),422,'stale HTML-escapable filename');
    check(!str_contains($invalid,'evidencia & copia.pdf'),'invalid ampersand filename not reflected');
    [$status,,$html]=request('/memoria-anual/evidencias?id=1'); preg_match('/name="report_token" value="([a-f0-9]+)"/',$html,$m); $token=$m[1];
    $upload='/memoria-anual/evidencias/adjuntar?id=1'; $download='/memoria-anual/evidencias/descargar?id=1&adjunto='.$id;
    foreach ([5=>303,3=>403,4=>303] as $actor=>$expected) {
        reject(fn()=>request($upload,form($token,'x.pdf',$pdf),$actor),$expected,'unauthorized upload '.$actor);
        reject(fn()=>request($download,null,$actor),$expected,'unauthorized download '.$actor);
    }
    reject(fn()=>request('/memoria-anual/evidencias/descargar?id=2&adjunto='.$id),404,'cross report');
    reject(fn()=>request($upload,form($token,'x.pdf',$pdf,'bad')),403,'csrf');
    reject(fn()=>request($upload,form($token,'x.pdf',$pdf,'fixture-csrf','archivo[]')),422,'array file');
    reject(fn()=>request($upload,form($token,'','')),422,'missing file');
    reject(fn()=>request($upload,form($token,'x.pdf','not pdf')),422,'spoofed content');
    reject(fn()=>request($upload,form($token,'x.jpg',$pdf)),422,'mismatched extension');
    reject(fn()=>request($upload,form($token,'x.pdf',str_repeat('x',5242881))),422,'oversize');
    $images=[['x.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aWQAAAAASUVORK5CYII='),'image/png'],['x.jpg',base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABAP/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPxB//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPxB//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxB//9k='),'image/jpeg']];
    foreach($images as [$name,$bytes,$mime]) { [$status]=request($upload,form($token,$name,$bytes)); $imageId=(int)$db->query('SELECT MAX(id) FROM report_attachment')->fetchColumn(); [$get,$h,$actual]=request('/memoria-anual/evidencias/descargar?id=1&adjunto='.$imageId); check($status===303 && $get===200 && $actual===$bytes && ($h['content-type']??'')===$mime,'multipart image '.$mime); }
    for($i=3;$i<10;$i++) { [$status]=request($upload,form($token,'x.pdf',$pdf)); check($status===303,'slot '.$i); }
    reject(fn()=>request($upload,form($token,'x.pdf',$pdf)),422,'ten limit');
    $rowBeforeReopen=$db->query('SELECT * FROM memoria_anual_ia WHERE id_memoria=1')->fetch(PDO::FETCH_ASSOC);
    $db->exec("UPDATE memoria_anual_ia SET estado_documento='Aprobado Oficial' WHERE id_memoria=1");
    reject(fn()=>request($upload,form($token,'x.pdf',$pdf)),409,'approved upload');
    reject(fn()=>request($select,selectionForm($rt2,$st2,$choice)),409,'approved selection rejected');
    [$status,,$html]=request('/memoria-anual/evidencias?id=1'); check($status===200 && str_contains($html,'directo.pdf') && !str_contains($html,'type="file"'),'approved readonly metadata');
    check(!str_contains($html,'direct_adjuntos[]') && !str_contains($html,'/adjuntos/seleccionar'),'approved no direct selection form');
    $db->exec("INSERT INTO annual_report_reopenings VALUES(7,1); UPDATE memoria_anual_ia SET estado_documento='Borrador Preliminar' WHERE id_memoria=1");
    [$status,,$html]=request('/memoria-anual/evidencias?id=1'); check($status===200 && !str_contains($html,'directo.pdf'),'new epoch metadata empty');
    check($rowBeforeReopen===$db->query('SELECT * FROM memoria_anual_ia WHERE id_memoria=1')->fetch(PDO::FETCH_ASSOC),'reopened report row identical');
    reject(fn()=>request($upload,form($token,'x.pdf',$pdf)),409,'same-row reopen stale upload');
    preg_match('/name="report_token" value="([a-f0-9]+)"/',$html,$freshToken); check(!empty($freshToken[1]) && $freshToken[1]!==$token,'reopened report token refreshed'); $token=$freshToken[1];
    reject(fn()=>request($download),404,'old epoch download');
    $index=file_get_contents($root.'/index.php'); $routes=require $root.'/config/routes.php';
    check(str_contains($index,"'reportAttachmentSelect' => (new ReportAttachmentController") && ($routes['/memoria-anual/adjuntos/seleccionar']['POST'][0]??'')==='reportAttachmentSelect','selection index and route wiring');
    foreach(['reportAttachmentUpload'=>'upload','reportAttachmentDownload'=>'download'] as $action=>$method) check(str_contains($index,"'$action' => (new ReportAttachmentController(new ReportAttachment(\$db)))->$method(\$user)"),'index handler '.$action);
    check(($routes['/memoria-anual/evidencias/adjuntar']['POST'][0]??'')==='reportAttachmentUpload' && ($routes['/memoria-anual/evidencias/descargar']['GET'][0]??'')==='reportAttachmentDownload','route methods');
    foreach ([2,6] as $actor) {
        $beforeCount=(int)$db->query('SELECT COUNT(*) FROM report_attachment')->fetchColumn();
        $beforeAudit=(int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
        [$status]=request($upload,form($token,'role.pdf',$pdf),$actor);
        $last=$db->query('SELECT actor_id FROM report_attachment ORDER BY id DESC LIMIT 1')->fetchColumn();
        check($status===303 && (int)$last===$actor && (int)$db->query('SELECT COUNT(*) FROM report_attachment')->fetchColumn()===$beforeCount+1 && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===$beforeAudit+1,'active admin upload '.$actor);
    }
    $db->exec('DROP TABLE report_attachment_selection');
    $error=reject(fn()=>request('/memoria-anual/evidencias?id=1'),503,'missing selection table'); check($error==='Servicio temporalmente no disponible. Intentá nuevamente más tarde.','missing selection generic');
    $db->exec('DROP TABLE report_attachment');
    foreach([fn()=>request('/memoria-anual/evidencias?id=1'),fn()=>request($download),fn()=>request($upload,form($token,'x.pdf',$pdf))] as $call) { $error=reject($call,503,'missing table'); check($error==='Servicio temporalmente no disponible. Intentá nuevamente más tarde.','missing table generic 503 without effects'); }
    proc_terminate($process); proc_close($process);
    $process=proc_open([PHP_BINARY,'-d','post_max_size=2K','-d','display_errors=0','-S',"127.0.0.1:$port",$root.'/tests/fixtures/report-attachment-router.php'],[0=>['pipe','r'],1=>['file',$tmp.'/server.log','a'],2=>['file',$tmp.'/server.log','a']],$pipes,$root,$env);
    if(!is_resource($process)) throw new RuntimeException('Small limit server failed'); fclose($pipes[0]);
    $before=state(); $response=null; for($i=0;$i<40;$i++) { try {$response=request($upload,form($token,'x.pdf',str_repeat('x',3000))); break;} catch(RuntimeException) {usleep(50000);} }
    check($response!==null && $response[0]===413 && $response[2]==='La solicitud supera el tamaño permitido.' && state()===$before,'post max 413 without effects');
} catch(Throwable $e) { fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
