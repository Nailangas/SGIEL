<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/sgiel-attendance-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);
// Complete public payload, copied before runtime; no source-tree runtime fallback.
$files = ['config/bootstrap.php', 'models/AdminAccessPolicy.php', 'models/InfantAttendance.php', 'models/AssignmentHistory.php',
    'controllers/AttendanceController.php', 'tests/fixtures/infant-attendance-router.php',
    'tests/fixtures/assignment-history-schema.sql'];
foreach ($files as $file) {
    $source = $root;
    foreach (explode('/', $file) as $part) {
        $source .= '/' . $part;
        if (is_link($source)) throw new RuntimeException("Symlink forbidden: $file");
    }
    if (!is_file($source)) throw new RuntimeException("Missing public manifest file: $file");
    if (!is_dir(dirname("$tmp/$file"))) mkdir(dirname("$tmp/$file"),0700,true);
    if (!copy($source,"$tmp/$file")) throw new RuntimeException("Copy failed: $file");
}
// Extract unchanged real helper functions; never execute bootstrap's eager dependencies.
$bootstrap = file_get_contents("$tmp/config/bootstrap.php");
$helperStart = strpos($bootstrap, 'function escape(');
if ($helperStart === false) throw new RuntimeException('Public helpers unavailable');
file_put_contents("$tmp/helpers.php", "<?php\n" . substr($bootstrap, $helperStart));
$db = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY);
CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT);
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,nombre TEXT,apellido TEXT);
CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER);
CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY,id_infante INTEGER);
CREATE TABLE alergia_infante(id_ficha INTEGER,alergeno TEXT,menu_sustituto_indicado TEXT,severidad TEXT,activa INTEGER);
CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY AUTOINCREMENT,id_matricula INTEGER,id_asignacion_custodia INTEGER,fecha TEXT,estado_presentismo TEXT,hora_registro TEXT,UNIQUE(id_matricula,fecha));
CREATE TABLE asistencia_evento(id_evento INTEGER PRIMARY KEY AUTOINCREMENT,id_asistencia INTEGER NOT NULL REFERENCES asistencia_infante,id_usuario INTEGER NOT NULL REFERENCES usuario,fecha DATE NOT NULL,hora_registro TIME NOT NULL,estado_presentismo TEXT NOT NULL,id_asignacion INTEGER NOT NULL REFERENCES asignacion_sala_turno,id_auxiliar INTEGER NOT NULL REFERENCES auxiliar_sala,id_espacio INTEGER NOT NULL REFERENCES espacio_formativo,fecha_asignacion DATE NOT NULL,turno TEXT NOT NULL,estado_cobertura TEXT NOT NULL);
CREATE TRIGGER evento_update BEFORE UPDATE ON asistencia_evento BEGIN SELECT RAISE(ABORT,'immutable'); END;
CREATE TRIGGER evento_delete BEFORE DELETE ON asistencia_evento BEGIN SELECT RAISE(ABORT,'immutable'); END;
CREATE TABLE orden_comedor(id_orden INTEGER PRIMARY KEY AUTOINCREMENT,fecha TEXT,turno TEXT,total_presentes INTEGER,raciones_estandar INTEGER,raciones_especiales_alergia INTEGER,detalle_alertas_nominales TEXT,generado_en TEXT);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala'),(3,'Mantenimiento y Limpieza');
INSERT INTO usuario VALUES(1,1,1),(2,2,1),(3,3,1);
INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1),(3,3,'Mantenimiento y Limpieza',1);
INSERT INTO auxiliar_sala VALUES(1),(2);
INSERT INTO espacio_formativo VALUES(1,'Room');
INSERT INTO asignacion_sala_turno VALUES(1,1,1,date('now'),'Manana','Activa');
INSERT INTO infante VALUES(1,'Private','Child'); INSERT INTO matricula VALUES(1,1);");
$db->exec(file_get_contents("$tmp/tests/fixtures/assignment-history-schema.sql"));
$listener = stream_socket_server('tcp://127.0.0.1:0');
$port = (int)substr(strrchr(stream_socket_get_name($listener, false), ':'), 1); fclose($listener);
putenv("ATTENDANCE_TMP=$tmp");
$process = proc_open([PHP_BINARY,'-S',"127.0.0.1:$port","$tmp/tests/fixtures/infant-attendance-router.php"], [0=>['pipe','r'],1=>['file',"$tmp/stdout",'a'],2=>['file',"$tmp/stderr",'a']], $pipes, $tmp);
$cookies = ''; $checks = 0;
function request(string $path, ?array $data = null): array {
    global $port, $cookies;
    $c = curl_init("http://127.0.0.1:$port$path");
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIE=>$cookies,CURLOPT_TIMEOUT=>5,CURLOPT_HEADERFUNCTION=>function($c,$line) use (&$cookies) { if (preg_match('/^Set-Cookie: ([^;]+)/i',$line,$m)) $cookies=$m[1]; return strlen($line); }]);
    if ($data !== null) curl_setopt($c,CURLOPT_POSTFIELDS,http_build_query($data));
    $body = curl_exec($c); if ($body === false) throw new RuntimeException(curl_error($c));
    return [curl_getinfo($c,CURLINFO_HTTP_CODE),$body];
}
function state(): array { return json_decode(request('/state')[1],true,512,JSON_THROW_ON_ERROR); }
function check(bool $ok,string $label): void { global $checks; if (!$ok) throw new RuntimeException("FAIL $label"); ++$checks; echo "PASS $label\n"; }
try {
    for ($i=0;$i<40;$i++) { if ($s=@fsockopen('127.0.0.1',$port)) { fclose($s); break; } usleep(50000); }
    check(state()['asistencia_evento']===[], 'new history starts empty without inferred legacy versions');
    $token=request('/login?actor=1')[1];
    $input=['csrf'=>$token,'id_asignacion'=>1,'asistencia'=>[1=>'Ausente'],'id_usuario'=>3];
    check(request('/submit',$input)===[303,''],'creation preserves controller response');
    $first=state(); $event=$first['asistencia_evento'][0] ?? [];
    check(count($first['asistencia_evento'])===1 && (int)$event['id_usuario']===1 && $event['estado_presentismo']==='Ausente' && (int)$event['id_auxiliar']===1 && (int)$event['id_asistencia']===(int)$first['asistencia_infante'][0]['id_asistencia'], 'creation captures exact attendance, authenticated actor and snapshot');
    $db->exec('UPDATE asignacion_sala_turno SET id_auxiliar=2');
    $input['csrf']=request('/login?actor=2')[1]; $input['asistencia']=[1=>'Presente'];
    check(request('/submit',$input)===[303,''],'rectification preserves controller response');
    $second=state(); $next=$second['asistencia_evento'][1];
    check($second['asistencia_evento'][0]===$event && (int)$next['id_usuario']===2 && (int)$next['id_auxiliar']===2 && $next['estado_presentismo']==='Presente' && $next['fecha_asignacion']===$event['fecha_asignacion'] && $next['turno']==='Manana' && $next['estado_cobertura']==='Activa' && preg_match('/^\d\d:\d\d:\d\d$/',$next['hora_registro'])===1, 'rectification retains first version and captures changed assignment and actor');
    $audits=array_values(array_filter($second['log_auditoria'],fn($r)=>$r['accion']==='Tomar Asistencia'));
    $detail=json_decode($audits[1]['detalle_cambio'],true);
    check(count($second['log_auditoria'])===4 && $detail['eventos']===[['id_asistencia'=>(int)$next['id_asistencia'],'id_evento'=>(int)$next['id_evento']]] && !str_contains($audits[1]['detalle_cambio'],'Private'), 'two batch audits preserved with exact event links and no personal payload');
    // Re-submitting a valid state is an existing successful write, not a rejected/no-op row.
    check(request('/submit',$input)===[303,''] && count(state()['asistencia_evento'])===3, 'successful same-state write retains existing behavior and records its operation');
    foreach ([['csrf'=>'bad'],['id_asignacion'=>0],['asistencia'=>'bad']] as $change) {
        $before=state(); $response=request('/submit',array_replace($input,$change));
        check(in_array($response,[ [403,'Solicitud inválida.'],[400,'Datos incompletos.'] ],true) && state()===$before,'invalid request leaves complete state and counters unchanged');
    }
    $input['csrf']=request('/login?actor=3')[1]; $before=state();
    check(request('/submit',$input)[0]===409 && state()===$before,'unauthorized actor rolls back all effects');
    $input['csrf']=request('/login?actor=2')[1];
    $before=state(); request('/submit',array_replace($input,['asistencia'=>[1=>'Invalid']])); $after=state();
    check($before['asistencia_evento']===$after['asistencia_evento'] && $before['asistencia_infante']===$after['asistencia_infante'],'skipped invalid row creates no version');
    foreach (['asistencia_evento','log_auditoria'] as $table) {
        $db->exec("CREATE TRIGGER fail_write BEFORE INSERT ON $table BEGIN SELECT RAISE(ABORT,'forced'); END");
        $before=state(); $input['asistencia']=[1=>'Ausente'];
        check(request('/submit',$input)===[500,'Error del servidor.'] && state()===$before,"$table failure rolls back attendance, events, order, audits and counters");
        $db->exec('DROP TRIGGER fail_write');
    }
    foreach (['UPDATE asistencia_evento SET id_usuario=3','DELETE FROM asistencia_evento'] as $sql) {
        $before=state(); $rejected=false;
        try { $db->exec($sql); } catch (PDOException) { $rejected=true; }
        check($rejected && state()===$before, 'fixture immutable constraint rejects mutation without effects');
    }
    $diagnostics=file_get_contents("$tmp/stderr");
    if (preg_match('/(?:PHP (?:Warning|Fatal|Parse|Deprecated)|Uncaught|Stack trace:)/i',$diagnostics)) throw new RuntimeException('PHP server diagnostics: '.$diagnostics);
    echo "CHECKS: $checks\n";
} finally {
    proc_terminate($process); proc_close($process); $db=null;
    $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $item) { $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname()); } rmdir($tmp);
}
