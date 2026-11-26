<?php
declare(strict_types=1);
$root=dirname(__DIR__);
if(getenv('AV_STATE_CHILD')==='1') {
    define('BASE_PATH','');
    require $root.'/models/ParametroSistema.php'; require $root.'/models/AuxiliaryAvailability.php'; require $root.'/controllers/AvailabilityController.php';
    $source=file_get_contents($root.'/config/bootstrap.php'); $start=strpos($source,'function escape('); $end=strpos($source,'function renderPdf(');
    if($start===false || $end===false || $end<=$start) throw new RuntimeException('Helper boundaries unavailable');
    eval(substr($source,$start,$end-$start));
    $_SESSION=['csrf'=>'synthetic-token'];
    $db=new PDO('sqlite:'.getenv('AV_STATE_DB'),null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $clock=static fn()=>new DateTimeImmutable('2026-11-16 07:00:00',new DateTimeZone('America/Argentina/Buenos_Aires'));
    (new AvailabilityController(new AuxiliaryAvailability($db,$clock)))->handle(['id_usuario'=>1],$_SERVER['REQUEST_METHOD']==='POST'); exit;
}
$dir=sys_get_temp_dir().'/sgiel-availability-state-'.bin2hex(random_bytes(8));
if(!mkdir($dir,0700)) throw new RuntimeException('Cannot create fixture'); echo "FIXTURE $dir\n";
$checks=0;$failures=0;$log='';
function check(bool $ok,string $label):void {global $checks,$failures,$log;$checks++;if(!$ok)$failures++;$line=($ok?'PASS ':'FAIL ').$label."\n";echo $line;$log.=$line;}
function snapshot(PDO $db):array {$out=[];foreach(['usuario','personal_voluntario','auxiliar_sala','parametro_sistema','disponibilidad_auxiliar','espacio_formativo','asignacion_sala_turno','alerta_sistema','log_auditoria','sqlite_sequence'] as $table)$out[$table]=$db->query('SELECT * FROM '.$table.' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);return $out;}
function request(string $method,array $data=[]):array {
    global $dir,$root,$cgi; $body=http_build_query($data);
    $env=['AV_STATE_CHILD'=>'1','AV_STATE_DB'=>$dir.'/fixture.sqlite','REDIRECT_STATUS'=>'1','GATEWAY_INTERFACE'=>'CGI/1.1','SCRIPT_FILENAME'=>__FILE__,'SCRIPT_NAME'=>'/isolated.php','REQUEST_METHOD'=>$method,'QUERY_STRING'=>'','CONTENT_TYPE'=>'application/x-www-form-urlencoded','CONTENT_LENGTH'=>(string)strlen($body),'SERVER_PROTOCOL'=>'HTTP/1.1','REMOTE_ADDR'=>'127.0.0.1','SystemRoot'=>(string)getenv('SystemRoot')];
    $p=proc_open([$cgi,'-d','display_errors=stderr','-d','log_errors=0'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$root,$env);if(!is_resource($p))throw new RuntimeException('CGI unavailable');
    try {
        fwrite($pipes[0],$body);fclose($pipes[0]);$out=stream_get_contents($pipes[1]);fclose($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[2]);
    } finally {
        foreach($pipes as $pipe) if(is_resource($pipe)) fclose($pipe);
        $exit=proc_close($p);
    }
    static $n=0;$n++;file_put_contents($dir.'/request-'.$n.'.log',"exit=$exit\nstderr:\n$err\nstdout:\n$out");
    if(!preg_match('/\r?\n\r?\n/',$out,$m,PREG_OFFSET_CAPTURE))throw new RuntimeException('CGI headers missing');$headers=substr($out,0,$m[0][1]);$response=substr($out,$m[0][1]+strlen($m[0][0]));$status=preg_match('/^Status: (\d+)/mi',$headers,$s)?(int)$s[1]:200;$location=preg_match('/^Location: ([^\r\n]+)/mi',$headers,$s)?$s[1]:'';return [$exit,$err,$status,$location,$response];
}
function token(array $response):string {if(!preg_match('/name="snapshot" value="([a-f0-9]{64})"/',$response[4],$m))throw new RuntimeException('Snapshot missing');return $m[1];}
function alert(array $r,int $status,string $message):bool {return $r[0]===0 && $r[1]==='' && $r[2]===$status && $r[3]==='' && str_contains($r[4],'role="alert"') && str_contains($r[4],$message);}
try {
    $cgi=null;foreach(array_merge([dirname(PHP_BINARY)],explode(PATH_SEPARATOR,(string)getenv('PATH'))) as $part){$candidate=rtrim(trim($part," \t\n\r\0\x0B\""),'/\\').DIRECTORY_SEPARATOR.'php-cgi'.(PHP_OS_FAMILY==='Windows'?'.exe':'');if(is_file($candidate)&&is_executable($candidate)){$cgi=realpath($candidate);break;}}if(!$cgi)throw new RuntimeException('php-cgi unavailable');
    $db=new PDO('sqlite:'.$dir.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,activo INTEGER); INSERT INTO usuario VALUES(1,1);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,activo INTEGER,funcion_operativa TEXT); INSERT INTO personal_voluntario VALUES(1,1,'Auxiliar','Sintetica',1,'Auxiliar de Sala');
    CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER); INSERT INTO auxiliar_sala VALUES(1,1);
    CREATE TABLE parametro_sistema(id INTEGER PRIMARY KEY,disponibilidad_horas INTEGER,manana_inicio TEXT,tarde_inicio TEXT,tarifa_hora TEXT); INSERT INTO parametro_sistema VALUES(1,12,'08:00','13:00',NULL);
    CREATE TABLE disponibilidad_auxiliar(id_disponibilidad INTEGER PRIMARY KEY AUTOINCREMENT,id_auxiliar INTEGER,dia_semana TEXT,turno TEXT,disponible INTEGER,actualizado_en TEXT);
    CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT); INSERT INTO espacio_formativo VALUES(1,'Sala <sintetica>');
    CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
    CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY AUTOINCREMENT,tipo_alerta TEXT,prioridad TEXT,mensaje TEXT);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);");
    $before=snapshot($db);$get=request('GET');
    check($get[0]===0&&$get[1]===''&&$get[2]===200&&$get[3]===''&&substr_count($get[4],'name="slots[]"')===10&&!preg_match('/name="slots\[\]"[^>]*checked/',$get[4])&&str_contains($get[4],'No registra asignaciones de sala vigentes.')&&str_contains($get[4],'value="synthetic-token"')&&snapshot($db)===$before,'GET empty grid and assignments, ten slots, no writes');
    $snap=token($get);$valid=['csrf'=>'synthetic-token','snapshot'=>$snap,'slots'=>['Lunes_Manana']];
    foreach(['invalid slot'=>['slots'=>['Sabado_Manana']],'duplicate slots'=>['slots'=>['Lunes_Manana','Lunes_Manana']]] as $label=>$override){$before=snapshot($db);$r=request('POST',array_replace($valid,$override));check(alert($r,422,'Disponibilidad inválida. Revisá los días y turnos.')&&snapshot($db)===$before,'POST '.$label.' alert and all rows/counters unchanged');}
    $before=snapshot($db);$r=request('POST',array_replace($valid,['snapshot'=>str_repeat('0',64)]));check(alert($r,409,'La disponibilidad o sus asignaciones cambiaron. Recargá la página.')&&snapshot($db)===$before,'POST stale alert and all rows/counters unchanged');
    $before=snapshot($db);$r=request('POST',array_replace($valid,['csrf'=>'bad']));check($r===[0,'',403,'','Solicitud inválida.']&&snapshot($db)===$before,'POST CSRF exact rejection and all rows/counters unchanged');
    $r=request('POST',$valid);check($r===[0,'',303,'/disponibilidad',''],'POST save exact redirect');$after=snapshot($db);$get=request('GET');check($get[0]===0&&$get[1]===''&&$get[2]===200&&preg_match('/name="slots\[\]" value="Lunes_Manana"\s+checked/',$get[4])===1&&snapshot($db)===$after,'GET persisted selection without writes');
    check(count($after['disponibilidad_auxiliar'])===10&&count($after['log_auditoria'])===1&&count($after['alerta_sistema'])===0,'save synthetic grid and audit counters');
    $db->exec("INSERT INTO asignacion_sala_turno(id_auxiliar,id_espacio,fecha_asignacion,turno,estado_cobertura) VALUES(1,1,'2026-11-16','Manana','Activa')");$before=snapshot($db);$get=request('GET');check($get[0]===0&&$get[1]===''&&$get[2]===200&&str_contains($get[4],'Sala &lt;sintetica&gt; — 16/11/2026 — Manana')&&snapshot($db)===$before,'GET assigned room escaped and read-only');
    $r=request('POST',['csrf'=>'synthetic-token','snapshot'=>token($get)]);check(alert($r,409,'No es posible modificar la disponibilidad a menos de 12 hs de un turno con salita asignada. Por favor, registre un Aviso de Inasistencia')&&snapshot($db)===$before,'POST locked assignment alert and all rows/counters unchanged');
} catch(Throwable $e){check(false,get_class($e).': '.$e->getMessage());}
$summary="CHECKS $checks FAILURES $failures\n";echo $summary;file_put_contents($dir.'/summary.log',"FIXTURE $dir\n".$log.$summary);exit($failures?1:0);
