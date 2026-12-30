<?php
declare(strict_types=1);
require dirname(__DIR__).'/models/InfantAttendance.php';
require dirname(__DIR__).'/models/InfantDeparture.php';
require dirname(__DIR__).'/controllers/AttendanceController.php';
require dirname(__DIR__).'/models/DirectorPolicy.php';
require dirname(__DIR__).'/middleware/RolePreview.php';
function validCsrf(): bool { return ($_POST['csrf'] ?? '') === 'token'; }
function escape(string $s): string { return htmlspecialchars($s,ENT_QUOTES,'UTF-8'); }
function redirectTo(string $path): void { http_response_code(303); $GLOBALS['redirect']=$path; }
function check(bool $ok,string $label): void { global $checks; if (!$ok) throw new RuntimeException($label); ++$checks; }
function state(PDO $db): array { $s=[]; foreach (['asistencia_infante','retiro_infante','retiro_evento','log_auditoria','orden_comedor','sqlite_sequence'] as $t) $s[$t]=$db->query("SELECT * FROM $t ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC); return $s; }
function callAction(AttendanceController $c,string $method,array $user,array $post): array { $_POST=$post; $_SESSION=[]; $GLOBALS['redirect']=null; http_response_code(200); ob_start(); $c->$method($user); return [http_response_code(),ob_get_clean(),$GLOBALS['redirect']]; }
$checks=0;
try {
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $today = date('Y-m-d');
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,activo INTEGER,id_rol INTEGER); CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER); CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,activo INTEGER); CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,estado_expediente TEXT); CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT); CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT); CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY,id_matricula INTEGER,fecha TEXT,estado_presentismo TEXT,id_asignacion_custodia INTEGER); CREATE TABLE retiro_infante(id_retiro INTEGER PRIMARY KEY AUTOINCREMENT,id_asistencia INTEGER,id_asignacion INTEGER,id_usuario INTEGER,registrado_en TEXT,activo INTEGER,UNIQUE(id_asistencia,activo)); CREATE TABLE retiro_evento(id_evento INTEGER PRIMARY KEY AUTOINCREMENT,id_retiro INTEGER,id_usuario INTEGER,tipo TEXT,registrado_en TEXT,motivo TEXT); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT); CREATE TABLE orden_comedor(id_orden INTEGER PRIMARY KEY,contenido TEXT);
    INSERT INTO rol VALUES(1,'Directora'),(2,'Personal Pedagogico'),(3,'Admin'); INSERT INTO usuario VALUES(1,1,1),(2,1,2),(3,1,2),(4,0,1),(5,1,3); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1),(3,3,'Auxiliar de Sala',1),(4,4,'Directora',1),(5,5,'Cocina y Comedor',1); INSERT INTO auxiliar_sala VALUES(2,2),(3,3); INSERT INTO espacio_formativo VALUES(1,1),(2,1); INSERT INTO infante VALUES(1,'Activo'),(2,'Activo'); INSERT INTO matricula VALUES(1,1,1,'Vigente'),(2,2,2,'Vigente'); INSERT INTO asignacion_sala_turno VALUES(1,2,1,'$today','Manana','Activa'),(2,3,2,'$today','Manana','Activa'); INSERT INTO asistencia_infante VALUES(1,1,'$today','Presente',1),(2,2,'$today','Presente',2); INSERT INTO orden_comedor VALUES(1,'sentinel');");
    $routes=require dirname(__DIR__).'/config/routes.php';
    foreach (['/asistencia/retiro'=>'attendanceDeparture','/asistencia/retiro/anular'=>'attendanceDepartureAnnul'] as $path=>$action) {
        check(($routes[$path]['POST'][0] ?? '')===$action && !isset($routes[$path]['GET']),'POST route '.$path);
        $method=$action==='attendanceDeparture' ? 'departure' : 'departureAnnul';
        $dispatch="'$action' => (new AttendanceController(new InfantAttendance(\$db), \$db))->$method(\$user),";
        check(substr_count(file_get_contents(dirname(__DIR__).'/index.php'),$dispatch)===1,'dispatcher '.$action);
    }
    $c=new AttendanceController(new InfantAttendance($db),$db); $aux=['id_usuario'=>2,'activo'=>1,'role'=>'Personal Pedagogico']; $director=['id_usuario'=>1,'activo'=>1,'role'=>'SuperAdmin'];
    $input=['csrf'=>'token','id_asistencia'=>'1','id_asignacion'=>'1','id_usuario'=>'1','hora'=>'2000-01-01']; $before=state($db);
    foreach ([[$aux,array_replace($input,['csrf'=>'bad']),[403,'Solicitud inválida.',null]],[$aux,array_replace($input,['id_asistencia'=>'bad']),[400,'Datos incompletos.',null]],[['id_usuario'=>3,'activo'=>1,'role'=>'Personal Pedagogico'],$input,[409,'Acceso denegado.',null]],[['id_usuario'=>4,'activo'=>0,'role'=>'SuperAdmin'],$input,[403,'Acceso denegado.',null]]] as [$user,$post,$expected]) check(callAction($c,'departure',$user,$post)===$expected && state($db)===$before,'rejected registration unchanged');
    $preview=new RolePreview(new DirectorPolicy($db));
    check(!$preview->permits('/asistencia/retiro','POST') && !$preview->permits('/asistencia/retiro/anular','POST'),'preview middleware denies both paths');
    foreach ([['id_asistencia'=>'2','id_asignacion'=>'1'],['id_asistencia'=>'1','id_asignacion'=>'2']] as $tamper) check(callAction($c,'departure',$aux,array_replace($input,$tamper))===[409,'Asistencia o custodia no vigente.',null] && state($db)===$before && !$db->inTransaction(),'tamper rejected unchanged');
    check(callAction($c,'departure',['id_usuario'=>5,'activo'=>1,'role'=>'SuperAdmin','preview_role'=>'Auxiliar de Sala'],$input)===[409,'Acceso denegado.',null] && state($db)===$before,'preview fields do not grant permission');
    check(callAction($c,'submit',$aux,['csrf'=>'bad'])===[403,'Solicitud inválida.',null] && state($db)===$before,'existing attendance submit csrf preserved');
    $db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'forced'); END");
    check(callAction($c,'departure',$aux,$input)===[503,'Servicio de retiros no disponible.',null] && state($db)===$before && !$db->inTransaction(),'registration audit rollback');
    $db->exec('DROP TRIGGER fail_audit');
    check(callAction($c,'departure',$aux,$input)===[303,'','/asistencia'],'registration redirect'); $saved=state($db);
    check((int)$saved['retiro_infante'][0]['id_usuario']===2 && $saved['retiro_infante'][0]['registrado_en']!=='2000-01-01' && $saved['orden_comedor']===$before['orden_comedor'] && $saved['asistencia_infante']===$before['asistencia_infante'],'server actor clock and sentinels');
    check(callAction($c,'departure',$aux,$input)===[303,'','/asistencia'] && state($db)===$saved,'duplicate stable');
    $annul=['csrf'=>'token','id_retiro'=>'1','motivo'=>'<error>'];
    foreach ([[$aux,$annul,[409,'Acceso denegado.',null]],[$director,array_replace($annul,['csrf'=>'bad']),[403,'Solicitud inválida.',null]],[$director,array_replace($annul,['motivo'=>' ']),[409,'Motivo requerido.',null]]] as [$user,$post,$expected]) check(callAction($c,'departureAnnul',$user,$post)===$expected && state($db)===$saved,'rejected annul unchanged');
    $db->exec("CREATE TRIGGER fail_annul BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'forced'); END");
    check(callAction($c,'departureAnnul',$director,$annul)===[503,'Servicio de retiros no disponible.',null] && state($db)===$saved && !$db->inTransaction(),'annul audit rollback');
    $db->exec('DROP TRIGGER fail_annul');
    check(callAction($c,'departureAnnul',$director,$annul)===[303,'','/asistencia'],'annul redirect'); $corrected=state($db);
    check(callAction($c,'departureAnnul',$director,array_replace($annul,['motivo'=>'different']))===[303,'','/asistencia'] && state($db)===$corrected && $corrected['retiro_evento'][1]['motivo']==='<error>','annul repeat stable');
    check(callAction($c,'departure',$aux,$input)===[303,'','/asistencia'] && count(state($db)['retiro_infante'])===2,'subsequent departure');
    echo "OK: $checks checks; synthetic controller contract.\n";
} catch(Throwable $e) { fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n"); exit(1); }
