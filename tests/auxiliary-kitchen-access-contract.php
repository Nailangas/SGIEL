<?php
declare(strict_types=1);
$root = dirname(__DIR__);
if (PHP_SAPI === 'cli' && ($argv[1] ?? '') === '--nav-preserve') {
    if (($argv[2] ?? '') !== '--baseline' || !isset($argv[3]) || !is_file($argv[3])) { fwrite(STDERR, "Missing baseline\n"); exit(2); }
    require $root.'/models/DirectorPolicy.php'; require $root.'/middleware/RolePreview.php';
    define('BASE_PATH', '');
    function escape(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
    class Database { public static PDO $db; public static function getConexion(): PDO { return self::$db; } }
    Database::$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    Database::$db->exec("CREATE TABLE personal_voluntario(id_voluntario INTEGER,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1),(3,3,'Auxiliar de Sala',1),(4,4,'Directora',0); CREATE TABLE aviso_inasistencia(estado TEXT); INSERT INTO aviso_inasistencia VALUES('Cancelación Pendiente de Revisión');");
    $policy=new DirectorPolicy(Database::$db); $preview=new RolePreview($policy);
    $director=['id_usuario'=>1,'role'=>'SuperAdmin','activo'=>1,'password_hash'=>'synthetic-hash'];
    $_SESSION=['role_preview'=>['id'=>1,'binding'=>hash('sha256','synthetic-hash')]];
    $previewUser=$preview->effectiveUser($director); $_SESSION=[];
    $actors=['director'=>$director,'aux'=>['id_usuario'=>2,'role'=>'Personal Pedagogico','activo'=>1], 'admin'=>['id_usuario'=>3,'role'=>'SuperAdmin','activo'=>1], 'preview'=>$previewUser, 'inactive-director'=>['id_usuario'=>4,'role'=>'SuperAdmin','activo'=>1], 'inactive-user'=>['id_usuario'=>1,'role'=>'SuperAdmin','activo'=>0]];
    function renderNavigation(string $file,array $user,string $path): string { $_SERVER['REQUEST_URI']=$path; ob_start(); require $file; return ob_get_clean(); }
    function withoutKitchen(string $html): string {
        return preg_replace('~(<div class="nav-dropdown-content glass-dropdown">)[ \t\r\n]*(?:<a href="/comedor"[^>]*>.*?</a>)?[ \t\r\n]*(?=<a href="/infantes\?contexto=medica")~s', '$1', $html);
    }
    $failures=0; $checks=0;
    foreach ($actors as $name=>$user) foreach (['/','/asistencia','/comedor','/alertas/aptos-vencidos'] as $path) {
        $base=renderNavigation($argv[3],$user,$path); $actual=renderNavigation($root.'/views/layout/nav.php',$user,$path);
        $expected=$name==='director' ? 1 : 0;
        $count=preg_match_all('~<a href="/comedor"[^>]*>.*?</a>~s',$actual);
        $baseRemainder=withoutKitchen($base); $actualRemainder=withoutKitchen($actual);
        $same=$baseRemainder===$actualRemainder;
        $ok=$count===$expected && $same;
        echo ($ok?'PASS':'FAIL')." navigation $name $path kitchen=$count remainder=".($same?'same':'different')."\n";
        if (!$same) {
            $offset=strspn($baseRemainder ^ $actualRemainder, "\0");
            $start=max(0,$offset-30);
            echo 'DIFF offset='.$offset.' baseline='.json_encode(substr($baseRemainder,$start,100)).' candidate='.json_encode(substr($actualRemainder,$start,100))."\n";
        }
        $checks++; if (!$ok) $failures++;
    }
    echo "CHECKS $checks FAILURES $failures\n"; exit($failures ? 1 : 0);
}
if (PHP_SAPI === 'cli-server') {
    require $root.'/models/Usuario.php'; require $root.'/models/DirectorPolicy.php';
    require $root.'/middleware/RolePreview.php'; require $root.'/middleware/AuthMiddleware.php';
    require $root.'/models/InfantAttendance.php'; require $root.'/controllers/AttendanceController.php';
    define('BASE_PATH', '');
    function redirectTo(string $path): never { header('Location: '.$path, true, 303); exit; }
    function destroyWebSession(): void { $_SESSION=[]; session_destroy(); }
    function validCsrf(): bool { return ($_POST['csrf'] ?? null) === ($_SESSION['csrf'] ?? null); }
    function escape(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
    function renderView(string $view, array $data=[]): void { header('Content-Type: application/json'); echo json_encode(['view'=>$view,'data'=>$data]); }
    function renderPdf(string $view, array $data, string $filename, string $orientation, bool $attachment, bool $other): void { header('Content-Type: application/json'); echo json_encode(['view'=>$view,'data'=>$data]); }
    session_save_path(getenv('FLOW_TMP')); session_id('auxiliary'); session_start();
    $db=new PDO('sqlite:'.getenv('FLOW_TMP').'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
    if ($path==='/fixture/login') { $_SESSION=['user_id'=>(int)($_GET['id'] ?? 2),'password_binding'=>hash('sha256','synthetic-hash'),'csrf'=>'fixture']; echo 'ok'; return; }
    $routes=require $root.'/config/routes.php'; $method=$_SERVER['REQUEST_METHOD'];
    if ($path==='/fixture/actor') { $action='actor'; $roles=['Personal Pedagogico','SuperAdmin']; }
    elseif ($path==='/fixture/observables') { $action='observables'; $roles=['SuperAdmin']; }
    elseif (str_starts_with($path,'/fixture/direct/')) { $action=substr($path,16); $roles=['Personal Pedagogico','SuperAdmin']; }
    elseif (isset($routes[$path][$method])) { [$action,$roles]=$routes[$path][$method]; }
    else { http_response_code(404); return; }
    $policy=new DirectorPolicy($db); $preview=new RolePreview($policy);
    $user=(new AuthMiddleware(new Usuario($db),$preview))->requireUser($roles);
    $model=new InfantAttendance($db); $controller=new AttendanceController($model,$db);
    switch ($action) {
        case 'actor':
            $q=$db->prepare('SELECT id_voluntario, funcion_operativa, activo FROM personal_voluntario WHERE id_usuario=?'); $q->execute([$user['id_usuario']]);
            echo json_encode(['id'=>$user['id_usuario'],'role'=>$user['role'],'active'=>$user['activo'],'volunteer'=>$q->fetch(PDO::FETCH_ASSOC),'director'=>$policy->isDirector((int)$user['id_usuario']),'preview'=>isset($_SESSION['role_preview'])]); break;
        case 'observables':
            echo json_encode(['order'=>$model->previewKitchenOrder(date('Y-m-d'),'Manana'),'orders'=>$db->query('SELECT * FROM orden_comedor')->fetchAll(PDO::FETCH_ASSOC),'audit'=>$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)]); break;
        case 'order': case 'kitchenOrder': $controller->kitchen($user); break;
        case 'pdf': case 'kitchenPdf': $controller->kitchenPdf($user); break;
        case 'emit': case 'kitchenEmit': $controller->emit($user); break;
        default: http_response_code(404);
    }
    return;
}
$dir=sys_get_temp_dir().'/sgiel-aux-kitchen-'.bin2hex(random_bytes(8)); mkdir($dir,0700);
$db=new PDO('sqlite:'.$dir.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER,nombre_rol TEXT); INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala');
CREATE TABLE usuario(id_usuario INTEGER,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER,username TEXT); INSERT INTO usuario VALUES(1,1,1,'synthetic-hash',0,'director'),(2,2,1,'synthetic-hash',0,'aux'),(3,1,1,'synthetic-hash',0,'inactive-director'),(4,1,1,'synthetic-hash',0,'wrong-function');
CREATE TABLE personal_voluntario(id_voluntario INTEGER,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1),(3,3,'Directora',0),(4,4,'Auxiliar de Sala',1);
CREATE TABLE auxiliar_sala(id_auxiliar INTEGER,id_voluntario INTEGER); INSERT INTO auxiliar_sala VALUES(1,1),(2,2);
CREATE TABLE espacio_formativo(id_espacio INTEGER,nombre_espacio TEXT); INSERT INTO espacio_formativo VALUES(1,'ForeignRoom'),(2,'OwnRoom');
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER,id_espacio INTEGER,id_auxiliar INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT); INSERT INTO asignacion_sala_turno VALUES(1,1,1,date('now'),'Manana','Activa'),(2,2,2,date('now'),'Manana','Activa');
CREATE TABLE infante(id_infante INTEGER,dni TEXT,nombre TEXT,apellido TEXT,estado_expediente TEXT); INSERT INTO infante VALUES(1,'1','ForeignSynthetic','Child','Activo'),(2,'2','OwnSynthetic','Child','Activo');
CREATE TABLE matricula(id_matricula INTEGER,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT); INSERT INTO matricula VALUES(1,1,1,'Vigente'),(2,2,2,'Vigente');
CREATE TABLE ficha_medica(id_ficha INTEGER,id_infante INTEGER); CREATE TABLE alergia_infante(id_ficha INTEGER,alergeno TEXT,menu_sustituto_indicado TEXT,severidad TEXT,activa INTEGER);
CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY AUTOINCREMENT,id_matricula INTEGER,id_asignacion_custodia INTEGER,fecha TEXT,estado_presentismo TEXT,hora_registro TEXT); INSERT INTO asistencia_infante VALUES(1,1,1,date('now'),'Presente','08:00:00'),(2,2,2,date('now'),'Presente','08:00:00');
CREATE TABLE orden_comedor(id_orden INTEGER PRIMARY KEY AUTOINCREMENT,fecha TEXT,turno TEXT,total_presentes INTEGER,raciones_estandar INTEGER,raciones_especiales_alergia INTEGER,detalle_alertas_nominales TEXT,generado_en TEXT);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT,fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP);");
$db=null; $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); $address=stream_socket_get_name($socket,false); fclose($socket);
$env=getenv(); $env['FLOW_TMP']=$dir;
$process=proc_open([PHP_BINARY,'-S',$address,__FILE__],[['pipe','r'],['file',$dir.'/server-out','a'],['file',$dir.'/server-err','a']],$pipes,$root,$env);
function request(string $path, ?array $post=null): array {
    global $address; $options=['method'=>$post===null?'GET':'POST','ignore_errors'=>true,'follow_location'=>0,'timeout'=>2];
    if ($post!==null) { $options['header']='Content-Type: application/x-www-form-urlencoded'; $options['content']=http_build_query($post); }
    $body=file_get_contents('http://'.$address.$path,false,stream_context_create(['http'=>$options]));
    $headers=function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : eval('return $http_response_header;');
    preg_match('/\s(\d{3})\s/',$headers[0],$m); return [(int)$m[1],$body,$headers];
}
function ensure(bool $ok,string $message): void { if (!$ok) throw new RuntimeException($message); }
try {
    $ready=false; for ($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); $ready=true; break; } usleep(20000); } ensure($ready,'server startup');
    ensure(request('/fixture/login?id=1')[1]==='ok','director login');
    $before=request('/fixture/observables'); ensure($before[0]===200,'before observables');
    ensure(request('/fixture/login')[1]==='ok','login');
    $actor=json_decode(request('/fixture/actor')[1],true,512,JSON_THROW_ON_ERROR);
    ensure((int)$actor['id']===2 && $actor['role']==='Personal Pedagogico' && (int)$actor['active']===1 && (int)$actor['volunteer']['id_voluntario']===2 && $actor['volunteer']['funcion_operativa']==='Auxiliar de Sala' && (int)$actor['volunteer']['activo']===1 && !$actor['director'] && !$actor['preview'],'real auxiliary actor');
    echo "PASS active authenticated auxiliary without preview\n";
    $failures=0;
    foreach ([['/comedor?turno=Manana',null],['/comedor/pdf?turno=Manana',null],['/comedor/emitir',['csrf'=>'fixture','fecha'=>date('Y-m-d'),'turno'=>'Manana']]] as [$path,$post]) {
        $r=request($path,$post); $data=json_decode($r[1],true); $total=$data['data']['orden']['total_presentes']??'none'; $rooms=count($data['data']['breakdown']??[]);
        $ok=$r[0]===403 && $r[1]==='Acceso denegado.' && !str_contains($r[1],'ForeignSynthetic');
        echo ($ok?'PASS ':'FAIL ').parse_url($path,PHP_URL_PATH).' status='.$r[0].' total='.$total.' rooms='.$rooms.' body_empty='.($r[1]===''?'yes':'no')."\n";
        if (!$ok) $failures++;
    }
    foreach ([2,3,4] as $id) {
        ensure(request('/fixture/login?id='.$id)[1]==='ok','login bypass');
        foreach ([['order?turno=Manana',null],['pdf?turno=Manana',null],['emit',['csrf'=>'fixture','fecha'=>date('Y-m-d'),'turno'=>'Manana']]] as [$action,$post]) {
            $r=request('/fixture/direct/'.$action,$post); $ok=$r[0]===403 && $r[1]==='Acceso denegado.';
            echo ($ok?'PASS':'FAIL')." direct guard actor=$id action=$action\n"; if (!$ok) $failures++;
        }
    }
    ensure(request('/fixture/login?id=1')[1]==='ok','director login after');
    $after=request('/fixture/observables'); ensure($after[0]===200,'after observables');
    $same=$before[1]===$after[1]; echo ($same?'PASS':'FAIL')." public order and audit unchanged\n"; if (!$same) $failures++;
    foreach ([['/comedor?turno=Manana',null],['/comedor/pdf?turno=Manana',null],['/comedor/emitir',['csrf'=>'fixture','fecha'=>date('Y-m-d'),'turno'=>'Manana']]] as [$path,$post]) {
        $r=request($path,$post); $data=json_decode($r[1],true); $ok=$post===null ? ($r[0]===200 && ($data['data']['orden']['total_presentes']??null)===2) : ($r[0]===303 && $r[1]==='');
        echo ($ok?'PASS':'FAIL').' director '.parse_url($path,PHP_URL_PATH)."\n"; if (!$ok) $failures++;
    }
    echo "FAILURES $failures\n";
} finally {
    proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process);
    foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
}
exit($failures ? 1 : 0);
