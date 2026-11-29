<?php
declare(strict_types=1);
// Dedicated public-controller HTTP fixture. No application bootstrap or real DB configuration.
if (PHP_SAPI === 'cli-server') {
    require FIXTURE_ROOT.'/vendor/autoload.php';
    require FIXTURE_ROOT.'/models/WhatsAppContact.php';
    require FIXTURE_ROOT.'/models/PersonalVoluntario.php';
    require FIXTURE_ROOT.'/models/PersonnelRegistration.php';
    require FIXTURE_ROOT.'/models/PersonnelEditing.php';
    require FIXTURE_CONTROLLER;
    define('BASE_PATH','');
    function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    function csrfToken(): string { return 'synthetic-csrf'; }
    function validCsrf(): bool { return ($_POST['csrf']??null) === csrfToken(); }
    function redirectTo(string $path): never { header('Location: '.$path, true, 303); exit; }
    function renderView(string $view, array $data): void { extract($data); require FIXTURE_VIEW; }
    $db=new PDO('sqlite:'.FIXTURE_DB,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    if (parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)==='/state') {
        $state=[];
        foreach(['personal_voluntario','auxiliar_sala','asignacion_sala_turno','log_auditoria','sqlite_sequence'] as $table) $state[$table]=$db->query('SELECT * FROM '.$table.' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
        header('Content-Type: application/json'); echo json_encode($state,JSON_THROW_ON_ERROR); return;
    }
    (new PersonnelEditingController(new PersonnelEditing($db)))->handle(['id_usuario'=>7],$_SERVER['REQUEST_METHOD']==='POST');
    return;
}
if (PHP_SAPI!=='cli') exit(1);
$root=dirname(__DIR__);
$count=0;
function check(bool $ok,string $label): void { global $count; if(!$ok) throw new RuntimeException('FAIL: '.$label); ++$count; echo 'PASS: '.$label."\n"; }
function removeFixture(string $path): void {
    foreach(scandir($path) as $name) if($name!=='.' && $name!=='..') { $file=$path.'/'.$name; if(is_dir($file)) removeFixture($file); else unlink($file); }
    rmdir($path);
}
function commandOutput(array $command): string {
    $p=proc_open($command,[1=>['pipe','w'],2=>['pipe','w']],$pipes); if(!is_resource($p)) throw new RuntimeException('Cannot start git show');
    $out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
    if(proc_close($p)!==0 || $err!=='') throw new RuntimeException('git show failed: '.$err); return $out;
}
function exercise(string $root,string $dir,string $controller,string $view,bool $draft): array {
    $dbPath=$dir.'/fixture.sqlite';
    $db=new PDO('sqlite:'.$dbPath,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT,funcion_operativa TEXT,valor_hora TEXT,activo INTEGER,pin_fichaje TEXT,id_usuario INTEGER);
    CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY AUTOINCREMENT,id_voluntario INTEGER UNIQUE);
    CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT,id_auxiliar INTEGER,fecha_asignacion TEXT,estado_cobertura TEXT);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
    INSERT INTO personal_voluntario VALUES(1,'30000001','Inicial','Persona','+5491123456789','Cocina y Comedor','10.00',1,'synthetic-pin',NULL);
    INSERT INTO personal_voluntario VALUES(2,'30000002','Otra','Persona','+5491123456789','Cocina y Comedor','0',1,'other-pin',NULL);");
    // A bounded loopback listener chooses an ephemeral port, then hands it to PHP.
    $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); if(!$socket) throw new RuntimeException($error);
    $address=stream_socket_get_name($socket,false); fclose($socket);
    $router=$dir.'/router.php';
    file_put_contents($router,'<?php '.implode('',array_map(static fn($k,$v)=>'define('.var_export($k,true).','.var_export($v,true).');',['FIXTURE_ROOT','FIXTURE_DB','FIXTURE_CONTROLLER','FIXTURE_VIEW'],[$root,$dbPath,$controller,$view])).'require '.var_export(__FILE__,true).';');
    $process=proc_open([PHP_BINARY,'-S',$address,$router],[0=>['pipe','r'],1=>['file',$dir.'/stdout.log','w'],2=>['file',$dir.'/stderr.log','w']],$pipes,$root);
    if(!is_resource($process)) throw new RuntimeException('Cannot start fixture'); fclose($pipes[0]);
    $trace=[];
    try {
        $ready=false; for($i=0;$i<50;$i++){ $probe=@stream_socket_client('tcp://'.$address,$e,$m,0.05);if($probe){fclose($probe);$ready=true;break;}usleep(20000); }
        if(!$ready) throw new RuntimeException('Fixture did not start');
        $request=static function(?array $data=null,string $path='/personal/editar?id=1')use($address):array{
            $context=stream_context_create(['http'=>['method'=>$data===null?'GET':'POST','header'=>'Content-Type: application/x-www-form-urlencoded','content'=>$data===null?'':http_build_query($data),'ignore_errors'=>true,'follow_location'=>0,'timeout'=>2]]);
            $body=file_get_contents('http://'.$address.$path,false,$context); if($body===false) throw new RuntimeException('HTTP transport failure');
            $headers=http_get_last_response_headers();
            preg_match('/HTTP\/\S+ (\d+)/',$headers[0],$match);
            return ['status'=>(int)$match[1],'body'=>$body,'location'=>array_values(preg_grep('/^Location:/i',$headers))];
        };
        $state=static fn()=>$request(null,'/state')['body'];
        $get=$request();check($get['status']===200,'GET edit HTTP200');$trace[]=$get;
        preg_match('/name="snapshot" value="([^"]+)"/',$get['body'],$match);$snapshot=$match[1];
        $valid=['id'=>'1','csrf'=>'synthetic-csrf','snapshot'=>$snapshot,'dni'=>'30000001','nombre'=>'Inicial','apellido'=>'Persona','telefono_whatsapp'=>'+5491123456789','funcion_operativa'=>'Cocina y Comedor','valor_hora'=>'10.00'];
        $assertDraft=static function(array $response,array $input)use($snapshot):void{
            $dom=new DOMDocument();@$dom->loadHTML('<?xml encoding="UTF-8">'.$response['body']);$xpath=new DOMXPath($dom);
            foreach(['dni','nombre','apellido','telefono_whatsapp','valor_hora'] as $key) check($xpath->evaluate('string(//input[@name="'.$key.'"]/@value)')===($input[$key]??''),'draft exact '.$key);
            check($xpath->evaluate('string(//select[@name="funcion_operativa"]/option[@selected]/@value)')===($input['funcion_operativa']??''),'draft exact role');
            check($xpath->evaluate('string(//input[@name="snapshot"]/@value)')===$input['snapshot'],'original submitted snapshot retained');
            check($xpath->query('//script[not(@src="/public/theme.js") and not(@src="/public/assets/js/personnel-web-credentials.js")]')->length===0 && !str_contains($response['body'],'onfocus="attack'),'no executable submitted markup');
        };
        if($draft){
            foreach([
                ['dni'=>'bad"><script>attack</script>','nombre'=>'  Nombre " nuevo  ','apellido'=>'<b>Apellido</b>','telefono_whatsapp'=>'bad & phone','valor_hora'=>'-7','funcion_operativa'=>'<script>invalid</script>'],
                ['dni'=>'','nombre'=>'','apellido'=>'','telefono_whatsapp'=>'','valor_hora'=>'','funcion_operativa'=>''],
                ['dni'=>'30000002','nombre'=>'Duplicado'],
            ] as $changes){$input=array_replace($valid,$changes);$before=$state();$response=$request($input);check($response['status']===422 && str_contains($response['body'],'Datos inválidos o DNI ya registrado. Revisá los campos.'),'invalid HTTP422 exact alert');check($state()===$before,'rejection rows audit counters unchanged');$assertDraft($response,$input);}
        }
        $before=$state();$response=$request(array_replace($valid,['csrf'=>'bad']));check($response['status']===403 && $response['body']==='Solicitud inválida.' && $state()===$before,'CSRF403 unchanged');$trace[]=$response;
        $response=$request($valid);check($response['status']===303 && $response['body']==='' && $state()===$before,'valid no-op redirect unchanged');$trace[]=[$response,$state()];
        $valid['funcion_operativa']='Auxiliar de Sala';$response=$request($valid);$after=json_decode($state(),true,512,JSON_THROW_ON_ERROR);
        check($response['status']===303 && count($after['auxiliar_sala'])===1 && count($after['log_auditoria'])===1 && $after['personal_voluntario'][0]['pin_fichaje']==='synthetic-pin','valid role entry creates auxiliary and one audit, preserves PIN');$trace[]=[$response,$state()];
        $before=$state();$stale=array_replace($valid,['nombre'=>'Stale draft']);$response=$request($stale);check($response['status']===409 && str_contains($response['body'],'El registro cambió o tiene asignaciones vigentes. Recargá la ficha y revisá la función.') && $state()===$before,'sequential stale409 exact alert unchanged');if($draft)$assertDraft($response,$stale);$trace[]=[$response['status'],$state()];
        $get=$request();preg_match('/name="snapshot" value="([^"]+)"/',$get['body'],$match);$valid['snapshot']=$match[1];
        $db->exec("INSERT INTO asignacion_sala_turno(id_auxiliar,fecha_asignacion,estado_cobertura) VALUES(1,'2099-01-01','Activa')");
        $leave=array_replace($valid,['funcion_operativa'=>'Gabinete Profesional']);$before=$state();$response=$request($leave);check($response['status']===409 && $state()===$before,'assigned auxiliary cannot leave role; rows audit counters unchanged');if($draft)$assertDraft($response,$leave);$trace[]=[$response['status'],$state()];
        $db->exec("UPDATE asignacion_sala_turno SET estado_cobertura='Cancelada'");
        $response=$request($leave);$after=json_decode($state(),true,512,JSON_THROW_ON_ERROR);check($response['status']===303 && $after['personal_voluntario'][0]['funcion_operativa']==='Gabinete Profesional' && count($after['auxiliar_sala'])===1 && count($after['log_auditoria'])===2,'unassigned auxiliary can leave; history row and audit preserved');$trace[]=[$response,$state()];
        $get=$request();preg_match('/name="snapshot" value="([^"]+)"/',$get['body'],$match);$valid['snapshot']=$match[1];$response=$request($valid);$after=json_decode($state(),true,512,JSON_THROW_ON_ERROR);check($response['status']===303 && count($after['auxiliar_sala'])===1 && count($after['log_auditoria'])===3,'role re-entry reuses auxiliary');$trace[]=[$response,$state()];
        $get=$request();preg_match('/name="snapshot" value="([^"]+)"/',$get['body'],$match);$valid['snapshot']=$match[1];$valid['dni']='30000009';$valid['nombre']='Cambio';$response=$request($valid);$after=json_decode($state(),true,512,JSON_THROW_ON_ERROR);check($response['status']===303 && $after['personal_voluntario'][0]['dni']==='30000009' && $after['personal_voluntario'][0]['nombre']==='Cambio' && count($after['log_auditoria'])===4,'valid identity edit same legajo and one audit');$trace[]=[$response,$state()];
    } finally { proc_terminate($process);proc_close($process);$db=null; }
    $log=file_get_contents($dir.'/stderr.log');check(!preg_match('/PHP (?:Warning|Fatal|Notice|Deprecated)|Uncaught/',$log),'server no PHP diagnostics');
    check(file_get_contents($dir.'/stdout.log')==='','server stdout empty');return $trace;
}
$temp=sys_get_temp_dir().'/sgiel-personnel-draft-'.bin2hex(random_bytes(8));mkdir($temp);
try {
    if(in_array('--preserve-differential',$argv,true)){
        mkdir($temp.'/base');mkdir($temp.'/candidate');
        file_put_contents($temp.'/base/controller.php',commandOutput(['git','show','HEAD:controllers/PersonnelEditingController.php']));
        file_put_contents($temp.'/base/view.php',commandOutput(['git','show','HEAD:views/personnel/edit.php']));
        $base=exercise($root,$temp.'/base',$temp.'/base/controller.php',$temp.'/base/view.php',false);
        $candidate=exercise($root,$temp.'/candidate',$root.'/controllers/PersonnelEditingController.php',$root.'/views/personnel/edit.php',false);
        check($base===$candidate,'differential exact preservation HTTP responses and complete states (409 intentional draft body excluded)');
    }else{ exercise($root,$temp,$root.'/controllers/PersonnelEditingController.php',$root.'/views/personnel/edit.php',true); }
    echo 'CHECKS '.$count." FAILURES 0\n";
} catch(Throwable $error){fwrite(STDERR,$error->getMessage()."\n");exit(1);} finally {removeFixture($temp);}
