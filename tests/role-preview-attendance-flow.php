<?php
declare(strict_types=1);
$root = dirname(__DIR__);
if (PHP_SAPI === 'cli-server') {
    require $root.'/models/Usuario.php'; require $root.'/models/DirectorPolicy.php';
    require $root.'/middleware/RolePreview.php'; require $root.'/middleware/AuthMiddleware.php';
    require $root.'/controllers/RolePreviewController.php'; require $root.'/models/InfantAttendance.php';
    require $root.'/controllers/AttendanceController.php'; require $root.'/models/LogAuditoria.php';
    define('BASE_PATH', '');
    function redirectTo(string $path): never { header('Location: '.$path, true, 303); exit; }
    function destroyWebSession(): void { $_SESSION=[]; session_destroy(); }
    function validCsrf(): bool { return ($_POST['csrf'] ?? null) === ($_SESSION['csrf'] ?? null); }
    function escape(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
    function renderView(string $view, array $data=[]): void { header('Content-Type: application/json'); echo json_encode(['view'=>$view,'data'=>$data], JSON_UNESCAPED_UNICODE); }
    session_save_path(getenv('FLOW_TMP')); session_id('flow'); session_start();
    $db=new PDO('sqlite:'.getenv('FLOW_TMP').'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
    if ($path==='/fixture/login') { $_SESSION=['user_id'=>1,'password_binding'=>hash('sha256','synthetic-hash'),'csrf'=>'fixture']; echo 'ok'; return; }
    if ($path==='/fixture/session') { echo json_encode($_SESSION); return; }
    $routes=require $root.'/config/routes.php'; $method=$_SERVER['REQUEST_METHOD'];
    if ($path==='/fixture/observables') { $action='observables'; $roles=['SuperAdmin']; }
    elseif (isset($routes[$path][$method])) { [$action,$roles]=$routes[$path][$method]; }
    else { http_response_code(404); return; }
    $preview=new RolePreview(new DirectorPolicy($db));
    $user=(new AuthMiddleware(new Usuario($db),$preview))->requireUser($roles);
    $model=new InfantAttendance($db); $controller=new AttendanceController($model,$db);
    switch ($action) {
        case 'rolePreview': (new RolePreviewController($preview))->handle($user); break;
        case 'attendanceSubmit': $controller->submit($user); break;
        case 'attendanceForm': $controller->form($user); break;
        case 'kitchenOrder': $controller->kitchen($user); break;
        case 'kitchenEmit': $controller->emit($user); break;
        case 'kitchenPdf': $controller->kitchenPdf($user); break;
        case 'observables':
            $audit=(new LogAuditoria($db))->history([],1,100);
            echo json_encode(['own'=>$model->rollCall(1),'foreign'=>$model->rollCall(2),'audit'=>$audit], JSON_UNESCAPED_UNICODE); break;
        default: http_response_code(404);
    }
    return;
}
$dir=sys_get_temp_dir().'/sgiel-flow-'.bin2hex(random_bytes(8)); mkdir($dir,0700);
$db=new PDO('sqlite:'.$dir.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER,nombre_rol TEXT); INSERT INTO rol VALUES(1,'Directora');
CREATE TABLE usuario(id_usuario INTEGER,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER,username TEXT); INSERT INTO usuario VALUES(1,1,1,'synthetic-hash',0,'synthetic');
CREATE TABLE personal_voluntario(id_voluntario INTEGER,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1);
CREATE TABLE auxiliar_sala(id_auxiliar INTEGER,id_voluntario INTEGER); INSERT INTO auxiliar_sala VALUES(1,1),(2,2);
CREATE TABLE espacio_formativo(id_espacio INTEGER,nombre_espacio TEXT); INSERT INTO espacio_formativo VALUES(1,'Own'),(2,'Other');
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER,id_espacio INTEGER,id_auxiliar INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT); INSERT INTO asignacion_sala_turno VALUES(1,1,1,date('now'),'Manana','Activa'),(2,2,2,date('now'),'Manana','Activa');
CREATE TABLE infante(id_infante INTEGER,dni TEXT,nombre TEXT,apellido TEXT,estado_expediente TEXT); INSERT INTO infante VALUES(1,'1','Own','Child','Activo'),(2,'2','Other','Child','Activo');
CREATE TABLE matricula(id_matricula INTEGER,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT); INSERT INTO matricula VALUES(1,1,1,'Vigente'),(2,2,2,'Vigente');
CREATE TABLE ficha_medica(id_ficha INTEGER,id_infante INTEGER); CREATE TABLE alergia_infante(id_ficha INTEGER,alergeno TEXT,menu_sustituto_indicado TEXT,severidad TEXT,activa INTEGER);
CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY AUTOINCREMENT,id_matricula INTEGER,id_asignacion_custodia INTEGER,fecha TEXT,estado_presentismo TEXT,hora_registro TEXT); INSERT INTO asistencia_infante VALUES(1,2,2,date('now'),'Presente','08:00:00');
CREATE TABLE asistencia_evento(id_evento INTEGER PRIMARY KEY AUTOINCREMENT,id_asistencia INTEGER,id_usuario INTEGER,fecha TEXT,hora_registro TEXT,estado_presentismo TEXT,id_asignacion INTEGER,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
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
function switchRole(string $role): void { $r=request('/vista-rol',['csrf'=>'fixture','role'=>$role]); ensure($r[0]===303 && $r[1]==='' && in_array('Location: /',$r[2],true),'switch '.$role); }
function directorSnapshot(): array { $a=request('/fixture/observables'); $k=request('/comedor?turno=Manana'); ensure($a[0]===200 && $k[0]===200,'director observables'); return [json_decode($a[1],true,512,JSON_THROW_ON_ERROR),json_decode($k[1],true,512,JSON_THROW_ON_ERROR)]; }
try {
    $ready=false; for ($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); $ready=true; break; } usleep(20000); } ensure($ready,'server startup');
    ensure(request('/fixture/login') [1]==='ok','login'); $before=directorSnapshot(); switchRole('Auxiliar de Sala');
    $session=json_decode(request('/fixture/session')[1],true,512,JSON_THROW_ON_ERROR);
    ensure($session['user_id']===1 && isset($session['role_preview']) && $session['password_binding']===hash('sha256','synthetic-hash'),'director preview session');
    $r=request('/asistencia/guardar',['csrf'=>'fixture','id_asignacion'=>1,'asistencia'=>[1=>'Presente']]);
    $session=json_decode(request('/fixture/session')[1],true,512,JSON_THROW_ON_ERROR);
    ensure($r[0]===303 && $r[1]==='' && in_array('Location: /asistencia',$r[2],true) && ($session['att_success']??'')==='Asistencia de la sala registrada.','own save and neutral flash');
    $form=request('/asistencia'); $data=json_decode($form[1],true,512,JSON_THROW_ON_ERROR);
    ensure($form[0]===200 && $data['data']['userRole']==='Personal Pedagogico' && $data['data']['success']==='Asistencia de la sala registrada.' && $data['data']['infants'][0]['estado_presentismo']==='Presente','effective preview roster');
    switchRole('Directora'); $after=directorSnapshot();
    ensure($after[0]['own'][0]['estado_presentismo']==='Presente' && $after[0]['foreign']===$before[0]['foreign'] && $after[1]['data']['orden']['total_presentes']===2 && $after[1]['data']['orden']['raciones_estandar']===2,'director public attendance and kitchen');
    echo "PASS director preview saves own attendance with neutral feedback and global kitchen calculation\n";
    switchRole('Auxiliar de Sala'); $r=request('/asistencia/guardar',['csrf'=>'fixture','id_asignacion'=>2,'asistencia'=>[2=>'Ausente']]);
    ensure($r[0]===409 && $r[1]==='No posee una salita asignada por la Dirección en el turno actual (CU-12).','foreign custody rejection');
    switchRole('Directora'); ensure(directorSnapshot()===$after,'foreign rejection changed director observables');
    echo "PASS foreign custody rejected without changing director observables\n";
    switchRole('Auxiliar de Sala');
    foreach ([['/comedor?turno=Manana',null],['/comedor/pdf?turno=Manana',null],['/comedor/emitir',['csrf'=>'fixture','fecha'=>date('Y-m-d'),'turno'=>'Manana']]] as [$path,$post]) { $r=request($path,$post); ensure($r[0]===403 && $r[1]==='Acceso denegado.','preview denial '.$path); }
    switchRole('Directora'); ensure(directorSnapshot()===$after,'kitchen rejection changed director observables');
    echo "PASS preview kitchen GET PDF and emit denied without changing director observables\n";
} finally {
    proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process);
    foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
}
