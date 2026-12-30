<?php
declare(strict_types=1);
// No bootstrap execution, private config, existing SQLite, vendor or mail.
$source = dirname(__DIR__);
$dir = sys_get_temp_dir() . '/sgiel-insurance-' . bin2hex(random_bytes(8));
mkdir($dir);
$process = null; $db = null; $pipes = [];
function check(bool $ok, string $label): void { if (!$ok) throw new RuntimeException('FAIL '.$label); echo 'PASS '.$label."\n"; }
function removeFixture(string $dir): void {
    foreach (scandir($dir) as $entry) {
        if ($entry==='.' || $entry==='..') continue;
        $path=$dir.'/'.$entry;
        if (is_dir($path)) removeFixture($path); else unlink($path);
    }
    rmdir($dir);
}
try {
    $files=['config/routes.php','models/InsurancePolicy.php','models/AdminAccessPolicy.php','models/Usuario.php','middleware/AuthMiddleware.php','controllers/InsuranceController.php','views/insurance/index.php','tests/fixtures/insurance-policy-router.php'];
    if (is_file($source.'/views/insurance/edit.php')) $files[]='views/insurance/edit.php';
    foreach ($files as $file) {
        if (!is_dir(dirname($dir.'/'.$file))) mkdir(dirname($dir.'/'.$file),0777,true);
        copy($source.'/'.$file,$dir.'/'.$file);
    }
    // Extract only real helper declarations; never execute bootstrap imports.
    $bootstrap=file_get_contents($source.'/config/bootstrap.php');
    $helpers=substr($bootstrap,strpos($bootstrap,'function escape('));
    file_put_contents($dir.'/config/helpers.php',"<?php\n".$helpers);
    $db=new PDO('sqlite:'.$dir.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("PRAGMA foreign_keys=ON;
CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER REFERENCES rol, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER DEFAULT 0);
INSERT INTO rol VALUES (1,'SuperAdmin'),(2,'Personal Pedagogico');
INSERT INTO usuario (id_usuario,id_rol,activo,password_hash) VALUES (1,1,1,'synthetic-hash'),(2,2,1,'synthetic-hash'),(3,1,0,'synthetic-hash');
CREATE TABLE poliza_seguro (id_poliza INTEGER PRIMARY KEY AUTOINCREMENT, numero_poliza TEXT UNIQUE, compania_aseguradora TEXT, tipo_cobertura TEXT, fecha_vigencia_desde TEXT, fecha_vencimiento TEXT, estado_poliza TEXT);
INSERT INTO poliza_seguro VALUES (1,'P<1','A<script>','Edilicio EBY','2020-01-01','2020-12-31','Vencida');
CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER REFERENCES usuario, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
CREATE TABLE poliza_seguro_version (id_version INTEGER PRIMARY KEY AUTOINCREMENT, id_poliza INTEGER REFERENCES poliza_seguro, version INTEGER, id_usuario INTEGER REFERENCES usuario, operacion TEXT, origen_anterior TEXT, anterior TEXT, posterior TEXT, capturado_en TEXT, UNIQUE(id_poliza,version));");
    $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
    $address=stream_socket_get_name($socket,false); fclose($socket);
    $env=['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'TEMP'=>sys_get_temp_dir(),'TMP'=>sys_get_temp_dir()];
    $process=proc_open([PHP_BINARY,'-S',$address,$dir.'/tests/fixtures/insurance-policy-router.php'],[['pipe','r'],['file',$dir.'/stdout','a'],['file',$dir.'/stderr','a']],$pipes,$dir,$env);
    if (!is_resource($process)) throw new RuntimeException('Server unavailable.');
    for ($i=0;$i<100;$i++) {
        $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05);
        if ($probe) { fclose($probe); break; } usleep(20000);
    }
    $request=static function(string $path, ?array $post=null, int $actor=1) use ($address): array {
        $curl=curl_init('http://'.$address.$path);
        curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>5,CURLOPT_HTTPHEADER=>['X-Actor: '.$actor]]);
        if ($post!==null) curl_setopt($curl,CURLOPT_POSTFIELDS,http_build_query($post));
        $raw=curl_exec($curl);
        if ($raw===false) throw new RuntimeException(curl_error($curl));
        $size=curl_getinfo($curl,CURLINFO_HEADER_SIZE); preg_match('/^Location: (.+)\r?$/mi',substr($raw,0,$size),$location);
        $result=[curl_getinfo($curl,CURLINFO_HTTP_CODE),substr($raw,$size),trim($location[1] ?? '')]; return $result;
    };
    $state=static function() use ($db): array {
        $out=[];
        foreach (['rol','usuario','poliza_seguro','poliza_seguro_version','log_auditoria','sqlite_sequence'] as $table) $out[$table]=$db->query('SELECT * FROM '.$table.' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
        return $out;
    };
    $reject=static function(string $path, ?array $post, int $actor, array $expected) use ($request,$state): void {
        $before=$state(); $response=$request($path,$post,$actor);
        check($response===$expected && $state()===$before,'exact response/full state unchanged '.$expected[0].' '.$expected[1]);
    };
    $before=$state(); [$code,$html,$location]=$request('/seguros/editar?id=1&accion=actualizar');
    check($code===200 && $location==='' && $state()===$before,'GET edit public route read-only');
    $form=static function(string $html): array {
        $dom=new DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">'.$html); $xp=new DOMXPath($dom); $data=[];
        foreach ($xp->query('//form//input[@name]') as $input) $data[$input->getAttribute('name')]=$input->getAttribute('value');
        foreach ($xp->query('//select[@name]') as $select) $data[$select->getAttribute('name')]=$xp->evaluate('string(option[@selected]/@value)',$select);
        check($xp->query('//form[@method="post" and @action="/seguros/editar"]')->length===1 && $xp->query('//input[@name="numero_poliza" and @readonly]')->length===1,'real form readonly number and POST target');
        return $data;
    };
    $post=$form($html);
    check($post['csrf']==='fixture-csrf' && $post['id']==='1' && $post['accion']==='actualizar' && preg_match('/^[a-f0-9]{64}$/D',$post['revision'])===1 && $post['fecha_vencimiento']==='2020-12-31' && str_contains($html,'A&lt;script&gt;') && !str_contains($html,'A<script>'),'actual CSRF revision expired dates and escaping');
    foreach ([['actualizar','actualizar'],['renovar','renovar']] as [$query,$action]) {
        [$code,$html]=$request('/seguros/editar?id=1&accion='.$query); $other=$form($html);
        check($code===200 && $other['accion']===$action && $other['fecha_vencimiento']==='2020-12-31','GET action preserves existing dates '.$action);
    }
    foreach ([0,2,3] as $actor) foreach ([null,$post] as $body) $reject('/seguros/editar?id=1&accion=actualizar',$body,$actor,$actor===2 ? [403,'Acceso denegado.',''] : [303,'',$body===null ? '/login?next=' . rawurlencode('/seguros/editar?id=1&accion=actualizar') : '/login']);
    foreach (['id','accion','revision','csrf','compania_aseguradora'] as $key) {
        $bad=$post; $bad[$key]=['bad'];
        $reject('/seguros/editar',$bad,1,$key==='csrf' ? [403,'Solicitud inválida.',''] : [400,'Datos incompletos.','']);
        $bad=$post; unset($bad[$key]);
        $reject('/seguros/editar',$bad,1,$key==='csrf' ? [403,'Solicitud inválida.',''] : [400,'Datos incompletos.','']);
    }
    foreach (['0','-1','2147483648','1x'] as $id) $reject('/seguros/editar',array_replace($post,['id'=>$id]),1,[400,'Datos incompletos.','']);
    $reject('/seguros/editar',array_replace($post,['accion'=>'borrar']),1,[400,'Datos incompletos.','']);
    $reject('/seguros/editar',array_replace($post,['revision'=>'bad']),1,[400,'Datos incompletos.','']);
    $reject('/seguros/editar',array_replace($post,['csrf'=>'wrong']),1,[403,'Solicitud inválida.','']);
    foreach (['?id[]=1&accion=actualizar','?id=1&accion=borrar','?accion=actualizar'] as $query) $reject('/seguros/editar'.$query,null,1,[400,'Datos incompletos.','']);
    $reject('/seguros/editar?id=99&accion=actualizar',null,1,[404,'Póliza no encontrada.','']);
    $reject('/seguros/editar',array_replace($post,['id'=>'99']),1,[404,'Póliza no encontrada.','']);
    foreach (['numero_poliza'=>['OTHER','El número de póliza no puede cambiar.'],'fecha_vencimiento'=>['2020-02-30','Rango de fechas de vigencia inválido.'],'tipo_cobertura'=>['Salud','Datos de póliza incompletos o tipo inválido.']] as $field=>[$value,$message]) $reject('/seguros/editar',array_replace($post,[$field=>$value]),1,[422,$message,'']);
    $reject('/seguros/editar',array_replace($post,['accion'=>'renovar']),1,[422,'La renovación debe extender el vencimiento actual.','']);
    $db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'private SQL failure'); END");
    $reject('/seguros/editar',array_replace($post,['compania_aseguradora'=>'B']),1,[503,'Servicio temporalmente no disponible. Intentá nuevamente más tarde.','']);
    $db->exec('DROP TRIGGER fail_audit');
    $assertChange=static function(array $input, string $operation, string $status) use ($request,$state): void {
        $before=$state(); $response=$request('/seguros/editar',$input); $after=$state(); $expected=$before;
        $row=$before['poliza_seguro'][0]; $new=$row;
        foreach (['compania_aseguradora','tipo_cobertura','fecha_vigencia_desde','fecha_vencimiento'] as $key) $new[$key]=$input[$key];
        $new['estado_poliza']=$status; $expected['poliza_seguro'][0]=$new;
        $n=count($before['poliza_seguro_version'])+1; $event=$after['poliza_seguro_version'][$n-1] ?? [];
        check(isset($event['capturado_en']) && abs(time()-strtotime($event['capturado_en']))<10,'capture timestamp is now');
        $expected['poliza_seguro_version'][]=['id_version'=>$n,'id_poliza'=>1,'version'=>$n,'id_usuario'=>1,'operacion'=>$operation,'origen_anterior'=>$n===1 ? 'Baseline' : 'Observado','anterior'=>json_encode($row,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'posterior'=>json_encode($new,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'capturado_en'=>$event['capturado_en']];
        $expected['log_auditoria'][]=['id_log'=>$n,'id_usuario'=>1,'accion'=>$operation==='Renovar' ? 'Renovar Poliza Seguro' : 'Actualizar Poliza Seguro','tabla_afectada'=>'poliza_seguro','id_registro_afectado'=>1,'detalle_cambio'=>json_encode(['version'=>$n,'id_version'=>$n],JSON_THROW_ON_ERROR),'ip_origen'=>'127.0.0.1'];
        if ($n===1) { $expected['sqlite_sequence'][]=['name'=>'poliza_seguro_version','seq'=>1]; $expected['sqlite_sequence'][]=['name'=>'log_auditoria','seq'=>1]; }
        else foreach ($expected['sqlite_sequence'] as &$seq) { if ($seq['name']!=='poliza_seguro') $seq['seq']=$n; } unset($seq);
        check($response===[303,'','/seguros'] && $after===$expected,'exact success full state history audit counters '.$operation);
    };
    $changed=array_replace($post,['compania_aseguradora'=>'B<b>','tipo_cobertura'=>'Responsabilidad Civil']);
    $assertChange($changed,'Actualizar','Vencida');
    $reject('/seguros/editar',$post,1,[409,'La póliza cambió. Recargue e intente nuevamente.','']);
    [$code,$history]=$request('/seguros/editar?id=1&accion=renovar'); $renew=$form($history);
    check($code===200 && str_contains($history,'Baseline') && str_contains($history,'capturada') && str_contains($history,'A&lt;script&gt;') && str_contains($history,'B&lt;b&gt;') && !str_contains($history,'A<script>') && !str_contains($history,'&quot;id_poliza&quot;'),'history fields escaped no raw JSON or invented baseline date');
    foreach ([0,2,3] as $actor) $reject('/seguros/editar?id=1&accion=actualizar',null,$actor,$actor===2 ? [403,'Acceso denegado.',''] : [303,'','/login?next=' . rawurlencode('/seguros/editar?id=1&accion=actualizar')]);
    $renew['fecha_vigencia_desde']='2021-01-01'; $renew['fecha_vencimiento']='2021-12-31';
    $assertChange($renew,'Renovar','Vigente');
    $before=$state(); $create=['csrf'=>'fixture-csrf','numero_poliza'=>'NEW','compania_aseguradora'=>'C','tipo_cobertura'=>'Edilicio EBY','fecha_vigencia_desde'=>'2026-01-01','fecha_vencimiento'=>'2026-12-31'];
    check($request('/seguros/guardar',$create)===[303,'','/seguros'],'legacy creation redirect');
    $after=$state(); $expected=$before;
    $expected['poliza_seguro'][]=['id_poliza'=>2,'numero_poliza'=>'NEW','compania_aseguradora'=>'C','tipo_cobertura'=>'Edilicio EBY','fecha_vigencia_desde'=>'2026-01-01','fecha_vencimiento'=>'2026-12-31','estado_poliza'=>'Vigente'];
    $expected['log_auditoria'][]=['id_log'=>3,'id_usuario'=>1,'accion'=>'Registrar Poliza Seguro','tabla_afectada'=>'poliza_seguro','id_registro_afectado'=>2,'detalle_cambio'=>'Póliza NEW (Edilicio EBY) - C','ip_origen'=>'127.0.0.1'];
    foreach ($expected['sqlite_sequence'] as &$seq) { if ($seq['name']==='poliza_seguro') $seq['seq']=2; if ($seq['name']==='log_auditoria') $seq['seq']=3; } unset($seq);
    check($after===$expected,'legacy create full row audit counters no new version');
    [$code,$list]=$request('/seguros');
    check($code===200 && str_contains($list,'/seguros/editar?id=1&amp;accion=actualizar') && str_contains($list,'/seguros/editar?id=1&amp;accion=renovar') && str_contains($list,'/seguros/guardar'),'list old creation and edit renewal links');
    $index=file_get_contents($source.'/index.php');
    foreach (['insuranceEdit'=>'edit','insuranceChange'=>'change'] as $action=>$method) check(str_contains($index,"'$action' => (new InsuranceController(new InsurancePolicy(\$db)))->$method(\$user)"),'index dispatch '.$action);
    check(file_get_contents($dir.'/stdout')==='' && !preg_match('/PHP (Warning|Fatal|Notice|Parse)|Stack trace|Uncaught/',file_get_contents($dir.'/stderr')),'server no PHP diagnostics');
} finally {
    if (is_resource($process)) { proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process); }
    unset($state, $reject, $assertChange);
    $db=null; removeFixture($dir);
}
