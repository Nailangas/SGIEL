<?php
declare(strict_types=1);
$root = dirname(__DIR__); $dir = sys_get_temp_dir().'/calendar-http-'.bin2hex(random_bytes(6)); mkdir($dir,0700);
$db = new PDO('sqlite:'.$dir.'/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala'),(3,'SuperAdmin'),(4,'Personal Pedagogico');
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,activo INTEGER); INSERT INTO usuario VALUES(1,1,'director-fixture',1),(2,2,'aux-fixture',1),(3,3,'admin-fixture',1),(4,4,'pedagogy-fixture',1);
CREATE TABLE child_activity_calendar(id INTEGER PRIMARY KEY AUTOINCREMENT,activity_date TEXT NOT NULL,activity TEXT NOT NULL,status TEXT NOT NULL,label TEXT NOT NULL,source TEXT NOT NULL,provisional INTEGER NOT NULL,start_time TEXT,end_time TEXT,revision INTEGER NOT NULL,created_by INTEGER NOT NULL,updated_by INTEGER NOT NULL,created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,UNIQUE(activity_date,activity));
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT,fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP)");
$db = null;
$sock=stream_socket_server('tcp://127.0.0.1:0',$errno,$err); $address=stream_socket_get_name($sock,false); fclose($sock);
$env=['CALENDAR_TEST_DB'=>$dir.'/fixture.sqlite']; foreach (['PATH','SystemRoot','WINDIR','TEMP','TMP'] as $k) if (getenv($k)!==false) $env[$k]=getenv($k);
$proc=proc_open([PHP_BINARY,'-S',$address,$root.'/tests/fixtures/child-activity-calendar-http.php'],[['pipe','r'],['file',$dir.'/out','w'],['file',$dir.'/err','w']],$pipes,$root,$env); fclose($pipes[0]);
$checks=0;
function check(bool $v,string $label): void { global $checks; $checks++; if (!$v) throw new RuntimeException('FAIL '.$label); }
function request(string $path,int $actor=0,?array $post=null): array { global $address; $headers="X-Actor: $actor\r\n"; if ($post!==null) $headers.="Content-Type: application/x-www-form-urlencoded\r\n"; $ctx=stream_context_create(['http'=>['method'=>$post===null?'GET':'POST','header'=>$headers,'content'=>$post===null?'':http_build_query($post),'ignore_errors'=>true,'follow_location'=>0,'timeout'=>2]]); $body=file_get_contents('http://'.$address.$path,false,$ctx); $h=$http_response_header ?? []; preg_match('/\s(\d{3})\s/',$h[0] ?? '',$m); return [(int)($m[1] ?? 0),(string)$body,implode("\n",$h)]; }
try {
    $ready=false; for ($i=0;$i<50;$i++) { $s=@stream_socket_client('tcp://'.$address,$e,$m,0.1); if ($s) { fclose($s); $ready=true; break; } usleep(50000); } check($ready,'server');
    [$s,,$h]=request('/calendario-infantil'); check($s===303 && str_contains($h,'Location: /login'),'login');
    foreach ([1,2,3,4] as $id) { [$s,$b]=request('/calendario-infantil?from=2026-12-01&to=2026-12-31',$id); check($s===200 && str_contains($b,'Calendario infantil'),'read role '.$id); }
    $row=['csrf'=>'synthetic-token','date'=>'2026-12-21','activity'=>'daycare','status'=>'open','label'=>'<Guarderia>','source'=>'<Propuesta>','provisional'=>'1','start'=>'08:00','end'=>'12:00'];
    [$s,,$h]=request('/calendario-infantil/guardar',1,$row); check($s===303 && str_contains($h,'Location: /calendario-infantil'),'create');
    [$s,$b]=request('/calendario-infantil?from=2026-12-01&to=2026-12-31&edit=1',1); check($s===200 && str_contains($b,'&lt;Guarderia&gt;') && str_contains($b,'&lt;Propuesta&gt;') && str_contains($b,'Editar') && str_contains($b,'Provisional'),'escaped create');
    $edit=array_replace($row,['id'=>'1','revision'=>'1','status'=>'closed','start'=>'','end'=>'']); [$s]=request('/calendario-infantil/guardar',3,$edit); check($s===303,'edit');
    $before=request('/calendario-infantil?from=2026-12-01&to=2026-12-31',1)[1]; $audit=request('/fixture/audit')[1];
    check(str_contains($before,'Cerrado') && str_contains($audit,'director-fixture') && str_contains($audit,'admin-fixture'),'edit and audit actors');
    foreach ([[2,$row,403,'Acceso denegado.'],[1,array_replace($row,['csrf'=>'wrong']),403,'Solicitud inválida.'],[1,$edit,409,'conflict'],[1,array_replace($row,['date'=>'2026-02-30']),422,'invalid_input']] as [$id,$input,$status,$message]) {
        [$s,$b]=request('/calendario-infantil/guardar',$id,$input); check($s===$status && str_contains($b,$message),'reject '.$status.' '.$message);
        check(request('/calendario-infantil?from=2026-12-01&to=2026-12-31',1)[1]===$before && request('/fixture/audit')[1]===$audit,'unchanged '.$message);
    }
    echo "PASS $checks checks; statuses 200 303 403 409 422\n";
} finally { proc_terminate($proc); proc_close($proc); foreach (['fixture.sqlite','out','err'] as $f) if (is_file($dir.'/'.$f)) unlink($dir.'/'.$f); rmdir($dir); }
