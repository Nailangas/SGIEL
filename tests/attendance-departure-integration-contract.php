<?php
declare(strict_types=1);

function validCsrf(): bool { return ($_POST['csrf'] ?? '') === 'token'; }
function redirectTo(string $path): void { http_response_code(303); $GLOBALS['location']=$path; }
function renderView(string $view, array $data): void { $GLOBALS['view']=[$view,$data]; }
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function check(bool $condition, string $label): void { if (!$condition) throw new RuntimeException($label); $GLOBALS['checks']++; }
function rows(PDO $db, string $table): array { return $db->query("SELECT * FROM $table ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC); }
function action(AttendanceController $controller, string $method, array $user): array {
    $GLOBALS['location']=null; http_response_code(200); ob_start();
    $controller->$method($user);
    return [http_response_code(),ob_get_clean(),$GLOBALS['location']];
}
function form(AttendanceController $controller, array $user): array {
    $GLOBALS['view']=null; http_response_code(200); ob_start();
    $controller->form($user); $output=ob_get_clean();
    return [http_response_code(),$output,$GLOBALS['view']];
}

if (getenv('ATTENDANCE_DEPARTURE_CHILD') === '1') {
    try {
        date_default_timezone_set('UTC');
        require dirname(__DIR__).'/models/InfantAttendance.php';
        require dirname(__DIR__).'/models/InfantDeparture.php';
        require dirname(__DIR__).'/controllers/AttendanceController.php';
        require dirname(__DIR__).'/models/Usuario.php';
        require dirname(__DIR__).'/middleware/AuthMiddleware.php';
        $checks=0; $_SESSION=[]; $_GET=[];
        $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        // Union of the public attendance and departure fixtures, including saveAttendance's event and order columns.
        $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
        CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,activo INTEGER,id_rol INTEGER,password_hash TEXT,debe_cambiar_password INTEGER);
        CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
        CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
        CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,activo INTEGER);
        CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,dni TEXT,nombre TEXT,apellido TEXT,estado_expediente TEXT);
        CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT);
        CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
        CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY AUTOINCREMENT,id_matricula INTEGER,id_asignacion_custodia INTEGER,fecha TEXT,estado_presentismo TEXT,hora_registro TEXT,UNIQUE(id_matricula,fecha));
        CREATE TABLE asistencia_evento(id_evento INTEGER PRIMARY KEY AUTOINCREMENT,id_asistencia INTEGER,id_usuario INTEGER,fecha TEXT,hora_registro TEXT,estado_presentismo TEXT,id_asignacion INTEGER,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
        CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY,id_infante INTEGER);
        CREATE TABLE alergia_infante(id_ficha INTEGER,alergeno TEXT,menu_sustituto_indicado TEXT,severidad TEXT,activa INTEGER);
        CREATE TABLE orden_comedor(id_orden INTEGER PRIMARY KEY AUTOINCREMENT,fecha TEXT,turno TEXT,total_presentes INTEGER,raciones_estandar INTEGER,raciones_especiales_alergia INTEGER,detalle_alertas_nominales TEXT,generado_en TEXT);
        CREATE TABLE retiro_infante(id_retiro INTEGER PRIMARY KEY AUTOINCREMENT,id_asistencia INTEGER,id_asignacion INTEGER,id_usuario INTEGER,registrado_en TEXT,activo INTEGER,UNIQUE(id_asistencia,activo));
        CREATE TABLE retiro_evento(id_evento INTEGER PRIMARY KEY AUTOINCREMENT,id_retiro INTEGER,id_usuario INTEGER,tipo TEXT,registrado_en TEXT,motivo TEXT);
        CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
        INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Directora'),(3,'Personal Pedagogico');
        INSERT INTO usuario VALUES(2,1,3,'fixture',0),(3,1,1,'fixture',0),(4,1,2,'fixture',0);
        INSERT INTO personal_voluntario VALUES(2,2,'Auxiliar de Sala',1);
        INSERT INTO auxiliar_sala VALUES(2,2);
        INSERT INTO espacio_formativo VALUES(1,'Synthetic room',1);
        INSERT INTO infante VALUES(1,'11111111','Synthetic','Infant','Activo');
        INSERT INTO matricula VALUES(1,1,1,'Vigente');
        INSERT INTO asignacion_sala_turno VALUES(1,2,1,date('now'),'Manana','Activa');");
        $db->exec("ALTER TABLE personal_voluntario ADD COLUMN nombre TEXT; ALTER TABLE personal_voluntario ADD COLUMN apellido TEXT; ALTER TABLE personal_voluntario ADD COLUMN telefono_whatsapp TEXT;
        ALTER TABLE espacio_formativo ADD COLUMN tipo_espacio TEXT; ALTER TABLE espacio_formativo ADD COLUMN turno TEXT; ALTER TABLE espacio_formativo ADD COLUMN cupo_maximo INTEGER; ALTER TABLE espacio_formativo ADD COLUMN cupo_disponible INTEGER; UPDATE espacio_formativo SET turno='Manana'");
        $model=new InfantAttendance($db); $departures=new InfantDeparture($db);
        $controller=new AttendanceController($model,$db);
        $user=['id_usuario'=>2,'activo'=>1,'role'=>'Personal Pedagogico'];
        $initial=form($controller,$user); $initialData=$initial[2][1] ?? [];
        check($initial[0]===200 && $initial[1]==='' && $initial[2][0]==='attendance/index' && count($initialData['infants'])===1 && $initialData['infants'][0]['id_asistencia']===null && $departures->presentNow(1)===[] && rows($db,'asistencia_infante')===[], 'initial form has no attendance');
        $before=date('Y-m-d H:i:s');
        check(action($controller,'submit',$user)===[303,'','/asistencia'] && ($_SESSION['att_success'] ?? '')==='Asistencia de la sala registrada.', 'attendance submit redirect');
        $saved=form($controller,$user); $data=$saved[2][1] ?? []; $roster=$data['infants'] ?? []; $id=(int)($roster[0]['id_asistencia'] ?? 0);
        check($saved[0]===200 && $saved[1]==='' && $saved[2][0]==='attendance/index' && count($roster)===1 && (int)$roster[0]['id_infante']===1 && $roster[0]['estado_presentismo']==='Presente' && $id>0 && $data['success']==='Asistencia de la sala registrada.' && $data['departure']['available']===true && $data['departure']['count']===1 && $data['departure']['rows'][$id]['present']===true && $departures->presentNow(1)===[$id] && $model->previewKitchenOrder(date('Y-m-d'),'Manana')['total_presentes']===1, 'saved form daily and physical presence');
        $attendance=rows($db,'asistencia_infante'); $events=rows($db,'asistencia_evento'); $orders=rows($db,'orden_comedor'); $audits=rows($db,'log_auditoria');
        $audit=array_values(array_filter($audits,fn($a)=>$a['accion']==='Tomar Asistencia')); $detail=json_decode($audit[0]['detalle_cambio'] ?? '{}',true);
        check(count($attendance)===1 && count($events)===1 && (int)$events[0]['id_asistencia']===$id && (int)$events[0]['id_usuario']===2 && $events[0]['estado_presentismo']==='Presente' && count($audit)===1 && (int)$audit[0]['id_usuario']===2 && ($detail['eventos'] ?? [])===[['id_asistencia'=>$id,'id_evento'=>(int)$events[0]['id_evento']]] && count($orders)===1, 'attendance event and audit');
        $_POST['id_asistencia']=(string)$id; $_POST['id_usuario']='999'; $_POST['hora']='2000-01-01';
        check(action($controller,'departure',$user)===[303,'','/asistencia'] && ($_SESSION['att_success'] ?? '')==='Retiro registrado.', 'departure redirect');
        $afterTime=date('Y-m-d H:i:s'); $after=form($controller,$user); $afterData=$after[2][1] ?? []; $afterRoster=$afterData['infants'] ?? [];
        check($after[0]===200 && $after[1]==='' && $after[2][0]==='attendance/index' && count($afterRoster)===1 && (int)$afterRoster[0]['id_infante']===1 && $afterRoster[0]['estado_presentismo']==='Presente' && $afterData['success']==='Retiro registrado.' && $afterData['departure']['count']===0 && $afterData['departure']['rows'][$id]['present']===false && $departures->presentNow(1)===[] && $model->previewKitchenOrder(date('Y-m-d'),'Manana')['total_presentes']===1, 'departure form physical zero daily one');
        $retire=rows($db,'retiro_infante'); $history=$afterData['departure']['rows'][$id]['history'] ?? []; $afterAudits=rows($db,'log_auditoria'); $retireAudits=array_values(array_filter($afterAudits,fn($a)=>$a['accion']==='Registrar Retiro'));
        check(count($retire)===1 && (int)$retire[0]['id_asistencia']===$id && (int)$retire[0]['id_asignacion']===1 && (int)$retire[0]['id_usuario']===2 && $retire[0]['registrado_en'] >= $before && $retire[0]['registrado_en'] <= $afterTime && count($history)===1 && count($history[0]['eventos'])===1 && $history[0]['eventos'][0]['tipo']==='Registro' && (int)$history[0]['eventos'][0]['id_usuario']===2 && $history[0]['eventos'][0]['registrado_en']===$retire[0]['registrado_en'] && count($retireAudits)===1 && (int)$retireAudits[0]['id_usuario']===2 && (int)$retireAudits[0]['id_registro_afectado']===(int)$retire[0]['id_retiro'], 'server actor time and departure audit');
        check(rows($db,'asistencia_infante')===$attendance && rows($db,'asistencia_evento')===$events && rows($db,'orden_comedor')===$orders && array_slice($afterAudits,0,count($audits))===$audits && count($afterAudits)===count($audits)+1, 'departure preserves attendance events orders and prior audits');
        // Synthetic session binding; real Usuario and AuthMiddleware, not a login or browser test.
        $auth=new AuthMiddleware(new Usuario($db)); $routes=require dirname(__DIR__).'/config/routes.php';
        foreach ([3,4] as $adminId) {
            $_SESSION=['user_id'=>$adminId,'password_binding'=>hash('sha256','fixture')];
            $admin=$auth->requireUser($routes['/asistencia']['GET'][1]);
            $_GET=[]; $view=form($controller,$admin); $dep=$view[2][1]['departure'] ?? [];
            check($view[0]===200 && $view[1]==='' && ($dep['available'] ?? false) && ($dep['director'] ?? false) && isset($dep['rows'][$id]['history'][0]), 'admin departure view '.$adminId);
            $admin=$auth->requireUser($routes['/asistencia/retiro/anular']['POST'][1]);
            $_POST=['csrf'=>'token','id_retiro'=>(string)end($retire)['id_retiro'],'motivo'=>'correction'];
            check(action($controller,'departureAnnul',$admin)===[303,'','/asistencia'], 'admin annul '.$adminId);
            $admin=$auth->requireUser($routes['/asistencia/retiro']['POST'][1]);
            $_POST=['csrf'=>'token','id_asistencia'=>(string)$id,'id_asignacion'=>'1'];
            check(action($controller,'departure',$admin)===[303,'','/asistencia'], 'admin register '.$adminId);
            $retire=rows($db,'retiro_infante');
            check((int)end($retire)['id_usuario']===$adminId, 'admin stored actor '.$adminId);
        }
        http_response_code(200);
        echo "OK: $checks checks; synthetic attendance-departure integration.\n";
    } catch (Throwable $error) { http_response_code(500); echo 'FAIL: '.get_class($error).': '.$error->getMessage()."\n"; }
    exit;
}

try {
    $cgi=null;
    foreach (array_merge([dirname(PHP_BINARY)],explode(PATH_SEPARATOR,(string)getenv('PATH'))) as $part) {
        $candidate=rtrim(trim($part," \t\n\r\0\x0B\""),'/\\').DIRECTORY_SEPARATOR.'php-cgi'.(PHP_OS_FAMILY==='Windows'?'.exe':'');
        if (is_file($candidate) && is_executable($candidate)) { $cgi=realpath($candidate); break; }
    }
    if (!$cgi) throw new RuntimeException('php-cgi unavailable');
    $body=http_build_query(['csrf'=>'token','id_asignacion'=>'1','asistencia'=>[1=>'Presente']]);
    $env=['ATTENDANCE_DEPARTURE_CHILD'=>'1','REDIRECT_STATUS'=>'1','GATEWAY_INTERFACE'=>'CGI/1.1','SCRIPT_FILENAME'=>__FILE__,'SCRIPT_NAME'=>'/synthetic.php','REQUEST_METHOD'=>'POST','QUERY_STRING'=>'','CONTENT_TYPE'=>'application/x-www-form-urlencoded','CONTENT_LENGTH'=>(string)strlen($body),'SERVER_PROTOCOL'=>'HTTP/1.1','REMOTE_ADDR'=>'127.0.0.1','SystemRoot'=>(string)getenv('SystemRoot'),'TZ'=>'UTC'];
    $process=proc_open([$cgi,'-d','display_errors=stderr','-d','log_errors=0'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,dirname(__DIR__),$env);
    if (!is_resource($process)) throw new RuntimeException('CGI start failed');
    fwrite($pipes[0],$body); fclose($pipes[0]);
    stream_set_blocking($pipes[1],false); stream_set_blocking($pipes[2],false);
    $stdout=''; $stderr=''; $deadline=microtime(true)+20; $exit=null;
    do {
        $stdout.=stream_get_contents($pipes[1]); $stderr.=stream_get_contents($pipes[2]);
        $status=proc_get_status($process);
        if (!$status['running']) { $exit=$status['exitcode']; break; }
        if (microtime(true)>$deadline) { proc_terminate($process); throw new RuntimeException('CGI timeout after 20 seconds'); }
        usleep(10000);
    } while (true);
    $stdout.=stream_get_contents($pipes[1]); $stderr.=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); proc_close($process);
    if ($exit!==0 || $stderr!=='' || !preg_match('/\r?\n\r?\n/', $stdout,$separator,PREG_OFFSET_CAPTURE)) throw new RuntimeException('CGI exit='.var_export($exit,true).' stderr='.var_export($stderr,true).' stdout='.var_export($stdout,true));
    $headers=substr($stdout,0,$separator[0][1]); $response=substr($stdout,$separator[0][1]+strlen($separator[0][0]));
    if (preg_match('/^Status: (?!200\b)/mi',$headers) || $response!=="OK: 16 checks; synthetic attendance-departure integration.\n") throw new RuntimeException('CGI response headers='.var_export($headers,true).' body='.var_export($response,true));
    echo $response;
} catch (Throwable $error) { fwrite(STDERR,get_class($error).': '.$error->getMessage()."\n"); exit(1); }
