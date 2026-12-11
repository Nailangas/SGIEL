<?php
declare(strict_types=1);
// Isolated SQLite and sessions; the copied dispatcher, routes and authorization are real.
$root=dirname(__DIR__); $tmp=sys_get_temp_dir().'/sgiel-calendar-production-'.bin2hex(random_bytes(8)); mkdir($tmp,0700);
$manifest=['index.php','config/routes.php','models/Usuario.php','models/DirectorPolicy.php','models/AdminAccessPolicy.php','models/LogAuditoria.php','models/ChildActivityCalendar.php','lib/Seed/ChildActivitySchedule.php','middleware/AuthMiddleware.php','middleware/RolePreview.php','controllers/AuthController.php','controllers/RolePreviewController.php','controllers/ChildActivityCalendarController.php','views/calendar/child-activity.php','views/layout/header.php','views/layout/nav.php','views/layout/footer.php','views/layout/particles.php','views/layout/modal.php','tests/fixtures/child-activity-calendar-production-http.php'];
$process=null; $db=null; $checks=0; $failures=[];
function check(bool $ok,string $label): void { global $checks,$failures; ++$checks; echo ($ok?'PASS: ':'FAIL: ').$label."\n"; if (!$ok) $failures[]=$label; }
function request(string $path,string $cookie='',?array $post=null): array {
    global $port; $headers=[]; $c=curl_init('http://127.0.0.1:'.$port.$path);
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>3,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_COOKIE=>$cookie,CURLOPT_HEADERFUNCTION=>static function($c,string $line) use (&$headers): int { if (str_contains($line,':')) { [$k,$v]=explode(':',$line,2); $headers[strtolower($k)]=trim($v); } return strlen($line); }]);
    if ($post!==null) { curl_setopt($c,CURLOPT_POST,true); curl_setopt($c,CURLOPT_POSTFIELDS,http_build_query($post)); }
    $body=curl_exec($c); if ($body===false) throw new RuntimeException(curl_error($c)); $status=curl_getinfo($c,CURLINFO_HTTP_CODE); return [$status,$headers,$body];
}
function identity(int $id,bool $preview=false): string { $r=request('/__session?id='.$id.($preview?'&preview=1':'')); if ($r[0]!==200 || $r[2]!=='SESSION-SENTINEL' || !preg_match('/SGIELSESSID=([^;]+)/',$r[1]['set-cookie']??'', $m)) throw new RuntimeException('session fixture'); return 'SGIELSESSID='.$m[1]; }
function audit(): array { global $db; return (new LogAuditoria($db))->history(['entidad'=>'child_activity_calendar'],1,100); }
function calendar(string $cookie): array { return request('/calendario-infantil?from=2026-12-01&to=2026-12-31',$cookie); }
try {
    foreach ($manifest as $file) { $source=$root; foreach (explode('/',$file) as $part) { $source.='/'.$part; if (is_link($source)) throw new RuntimeException('Symlink forbidden: '.$file); } if (!is_file($source)) throw new RuntimeException('Missing: '.$file); $target=$tmp.'/'.$file; if (!is_dir(dirname($target))) mkdir(dirname($target),0700,true); if (!copy($source,$target)) throw new RuntimeException('Copy failed: '.$file); }
    copy($tmp.'/tests/fixtures/child-activity-calendar-production-http.php',$tmp.'/config/bootstrap.php'); copy($tmp.'/tests/fixtures/child-activity-calendar-production-http.php',$tmp.'/router.php');
    $db=new PDO('sqlite:'.$tmp.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala'),(3,'SuperAdmin'),(4,'Personal Pedagogico');
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER); INSERT INTO usuario VALUES(1,1,'director-fixture','synthetic-binding',1),(2,2,'aux-fixture','synthetic-binding',1),(3,3,'admin-fixture','synthetic-binding',1),(4,4,'pedagogy-fixture','synthetic-binding',1),(5,1,'naila.lesiw','synthetic-binding',1);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1);
    CREATE TABLE child_activity_calendar(id INTEGER PRIMARY KEY AUTOINCREMENT,activity_date TEXT NOT NULL,activity TEXT NOT NULL,status TEXT NOT NULL,label TEXT NOT NULL,source TEXT NOT NULL,provisional INTEGER NOT NULL,start_time TEXT,end_time TEXT,revision INTEGER NOT NULL,created_by INTEGER NOT NULL,updated_by INTEGER NOT NULL,created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,UNIQUE(activity_date,activity));
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT,fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP)");
    $db->exec("CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT); INSERT INTO espacio_formativo VALUES(1,'Sala fixture');
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,nombre TEXT,apellido TEXT); INSERT INTO infante VALUES(1,'Infante','Fixture');
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER); INSERT INTO matricula VALUES(1,1);
    CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_espacio INTEGER,turno TEXT); INSERT INTO asignacion_sala_turno VALUES(1,1,'Manana');
    CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY,id_matricula INTEGER,id_asignacion_custodia INTEGER,fecha TEXT,estado_presentismo TEXT); INSERT INTO asistencia_infante VALUES(1,1,1,'2020-01-15','Presente');
    CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY,id_infante INTEGER); CREATE TABLE alergia_infante(id_ficha INTEGER,activa INTEGER)");
    require_once $root.'/models/LogAuditoria.php'; require_once $root.'/models/Usuario.php'; require_once $root.'/models/ChildActivityCalendar.php'; require_once $root.'/models/InfantAttendance.php';
    $attendance=new InfantAttendance($db); $past=$attendance->kitchenPresentRoster('2020-01-15','Manana');
    check(count($past)===1 && (int)$past[0]['id_asistencia']===1, 'public past attendance fixture');
    $protected=(new Usuario($db))->byUsername('naila.lesiw'); $protected=array_intersect_key($protected,array_flip(['id_usuario','username','activo','nombre_rol','role']));
    $socket=stream_socket_server('tcp://127.0.0.1:0'); $port=(int)substr(strrchr(stream_socket_get_name($socket,false),':'),1); fclose($socket);
    $process=proc_open([PHP_BINARY,'-S','127.0.0.1:'.$port,'-t',$tmp,$tmp.'/router.php'],[0=>['pipe','r'],1=>['file',$tmp.'/stdout','w'],2=>['file',$tmp.'/stderr','w']],$pipes,$tmp); fclose($pipes[0]);
    for($i=0;$i<30;$i++){ $ready=@fsockopen('127.0.0.1',$port,$e,$s,.05); if($ready){fclose($ready);break;} usleep(30000); }
    $r=request('/calendario-infantil'); check($r[0]===303 && ($r[1]['location']??'')==='/login?next=%2Fcalendario-infantil' && $r[2]==='', 'anonymous exact redirect');
    $cookies=[]; foreach ([1,2,3,4] as $id) { $cookies[$id]=identity($id); $r=calendar($cookies[$id]); check($r[0]===200 && str_contains($r[2],'Calendario infantil'), 'normal role '.$id.' read 200'); }
    $preview=identity(1,true); $r=calendar($preview); check($r[0]===403 && $r[2]==='Acceso denegado.', 'preview GET remains forbidden');
    $r=calendar($cookies[3]); if (!preg_match('/name="csrf" value="([^"]+)"/',$r[2],$m)) throw new RuntimeException('CSRF absent from calendar'); $token=$m[1];
    $row=['csrf'=>$token,'date'=>'2026-12-21','activity'=>'daycare','status'=>'open','label'=>'<Guarderia>','source'=>'<Propuesta>','provisional'=>'1','start'=>'08:00','end'=>'12:00'];
    $r=request('/calendario-infantil/guardar',$cookies[3],$row); check($r[0]===303 && ($r[1]['location']??'')==='/calendario-infantil' && $r[2]==='', 'admin create exact redirect');
    $r=calendar($cookies[3]); check($r[0]===200 && str_contains($r[2],'&lt;Guarderia&gt;') && str_contains($r[2],'&lt;Propuesta&gt;') && str_contains($r[2],'Editar'), 'created escaped UI and edit');
    foreach ($cookies as $cookie) { $page=calendar($cookie); check(preg_match('/<section[^>]*id="child-activity-preview"[^>]*>(.*?)<\/section>/s',$page[2],$section) === 1 && substr_count($section[1],'data-preview-entry=')===1 && str_contains($section[1],'2026-12-21') && str_contains($section[1],'08:00') && str_contains($section[1],'12:00') && str_contains($section[1],'&lt;Propuesta&gt;') && !str_contains($section[1],'<Propuesta>'), 'role sees exact escaped open preview'); }
    $edit=array_replace($row,['id'=>'1','revision'=>'1','status'=>'closed','start'=>'','end'=>'']); $r=request('/calendario-infantil/guardar',$cookies[3],$edit); check($r[0]===303 && ($r[1]['location']??'')==='/calendario-infantil' && $r[2]==='', 'admin edit exact redirect');
    $page=calendar($cookies[3]); check(preg_match('/<section[^>]*id="child-activity-preview"[^>]*>(.*?)<\/section>/s',$page[2],$section) === 1 && substr_count($section[1],'data-preview-entry=')===0 && str_contains($page[2],'Cerrado'), 'closed removed from preview but retained in calendar');
    $model=new ChildActivityCalendar($db); $items=$model->list('2026-12-01','2026-12-31'); $events=audit();
    check(count($items)===1 && (int)$items[0]['revision']===2 && $items[0]['status']==='closed', 'public model version and status');
    check($events['total']===2 && count($events['rows'])===2 && $events['rows'][0]['username']==='admin-fixture' && $events['rows'][0]['accion']==='Modificar' && $events['rows'][1]['username']==='admin-fixture' && $events['rows'][1]['accion']==='Crear', 'public audit count and actor');
    $before=calendar($cookies[3]); $baselineItems=$items; $baselineEvents=$events;
    foreach ([['nonadmin',$cookies[2],$row,403,'Acceso denegado.'],['csrf',$cookies[3],array_replace($row,['csrf'=>'wrong']),403,'Solicitud inválida.'],['invalid',$cookies[3],array_replace($row,['date'=>'2026-02-30']),422,'invalid_input'],['stale',$cookies[3],$edit,409,'conflict'],['preview',$preview,$row,403,'Acceso denegado.']] as [$name,$cookie,$input,$status,$message]) {
        $r=request('/calendario-infantil/guardar',$cookie,$input); check($r[0]===$status && ($status===403?$r[2]===$message:str_contains($r[2],$message)), $name.' expected '.$status.' body');
        $afterPage=calendar($cookies[3]); check($afterPage[0]===$before[0] && $afterPage[2]===$before[2] && $model->list('2026-12-01','2026-12-31')===$baselineItems && audit()===$baselineEvents, $name.' public calendar and audit unchanged');
    }
    $r=request('/calendario-infantil/guardar',$cookies[3],array_replace($row,['date'=>'2026-12-22'])); check($r[0]===303 && ($r[1]['location']??'')==='/calendario-infantil' && $r[2]==='', 'second create redirect');
    $items=$model->list('2026-12-01','2026-12-31'); $events=audit(); check(count($items)===2 && (int)$items[1]['id']===2 && $events['total']===3 && (int)$events['rows'][0]['id_log']===3, 'sequential IDs after rejected operations');
    $pending=array_replace($row,['date'=>'2026-12-23','activity'=>'workshop','status'=>'pending','label'=>'Pending fixture','start'=>'','end'=>'']);
    $r=request('/calendario-infantil/guardar',$cookies[3],$pending); check($r[0]===303 && ($r[1]['location']??'')==='/calendario-infantil' && $r[2]==='', 'pending public create redirect');
    $page=calendar($cookies[3]); $items=$model->list('2026-12-01','2026-12-31'); $events=audit();
    check($page[0]===200 && count($items)===3 && $events['total']===4 && str_contains($page[2],'Pending fixture') && str_contains($page[2],'Pendiente') && preg_match('/<section[^>]*id="child-activity-preview"[^>]*>(.*?)<\/section>/s',$page[2],$section)===1 && substr_count($section[1],'data-preview-entry=')===1 && !str_contains($section[1],'2026-12-23'), 'pending listed but excluded from preview and counts');
    $today=date('Y-m-d'); $first=date('Y-m-01'); $last=date('Y-m-t');
    $current=array_replace($row,['date'=>$today,'activity'=>'school','label'=>'Current fixture','source'=>'<Current source>']);
    $r=request('/calendario-infantil/guardar',$cookies[3],$current); check($r[0]===303 && ($r[1]['location']??'')==='/calendario-infantil' && $r[2]==='', 'current day public create redirect');
    $currentItems=$model->list($first,$last); $r=request('/calendario-infantil',$cookies[3]);
    $openCount=count(array_filter($currentItems,static fn($item)=>$item['status']==='open'));
    check($r[0]===200 && str_contains($r[2],'name="from" value="'.$first.'"') && str_contains($r[2],'name="to" value="'.$last.'"') && preg_match('/<section[^>]*id="child-activity-preview"[^>]*>(.*?)<\/section>/s',$r[2],$section)===1 && substr_count($section[1],'data-preview-entry=')===$openCount && str_contains($section[1],$today) && str_contains($section[1],'&lt;Current source&gt;') && !str_contains($section[1],'<Current source>'), 'default current month window and safe current day preview');
    $db->exec("INSERT INTO child_activity_calendar(activity_date,activity,status,label,source,provisional,start_time,end_time,revision,created_by,updated_by) VALUES('2026-12-24','workshop','open','Malformed fixture','fixture-secret-marker',1,'25:99','12:00',1,3,3)");
    $badItems=$model->list('2026-12-01','2026-12-31'); $badEvents=audit();
    $r=calendar($cookies[3]); $safe=$r[0]===422 && str_contains($r[2],'<p class="alert" role="alert">invalid_input</p>') && !str_contains($r[2],'fixture-secret-marker') && !str_contains($r[2],'25:99') && !str_contains($r[2],'SQLSTATE') && !str_contains($r[2],'Stack trace') && !str_contains($r[2],'SELECT ');
    check($safe, 'malformed persisted preview sanitized 422 invalid_input');
    if (!$safe) echo 'COUNTEREXAMPLE malformed status='.$r[0].' alert='.(preg_match('/<p class="alert" role="alert">([^<]*)<\/p>/',$r[2],$alert)?$alert[1]:'absent')."\n";
    check($model->list('2026-12-01','2026-12-31')===$badItems && audit()===$badEvents, 'malformed preview leaves public calendar and audit unchanged');
    check($attendance->kitchenPresentRoster('2020-01-15','Manana')===$past, 'public past attendance unchanged after preview requests');
    $after=(new Usuario($db))->byUsername('naila.lesiw'); check(array_intersect_key($after,array_flip(['id_usuario','username','activo','nombre_rol','role']))===$protected, 'synthetic protected user display fields unchanged');
    echo 'CHECKS: '.$checks.'; FAILURES: '.count($failures)."\n";
} finally {
    $attendance=null; $model=null; $db=null; if(is_resource($process)){proc_terminate($process);proc_close($process);} $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST); foreach($it as $entry){if($entry->isDir()) rmdir($entry->getPathname()); else unlink($entry->getPathname());} rmdir($tmp);
}
exit($failures?1:0);
