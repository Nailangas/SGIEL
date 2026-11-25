<?php
declare(strict_types=1);
ob_start();
define('BASE_PATH', '');
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-token'; }
function currentUser(): ?array { return null; }
function renderView(string $view, array $data = []): void {
    $GLOBALS['rendered'] = $view;
    if ($view === 'medical/preventive-list') { extract($data); require dirname(__DIR__) . '/views/' . $view . '.php'; }
}
require_once dirname(__DIR__) . '/controllers/DashboardController.php';
require_once dirname(__DIR__) . '/controllers/PreventiveHealthController.php';
require_once dirname(__DIR__) . '/models/DirectorPolicy.php';
require_once dirname(__DIR__) . '/models/InfantAttendance.php';
final class QuerySpy extends PDO {
    public function __construct() {}
    public function query(string $query, ?int $fetchMode = null, mixed ...$args): PDOStatement|false { throw new RuntimeException('Global query reached'); }
    public function prepare(string $query, array $options = []): PDOStatement|false { throw new RuntimeException('Global prepare reached'); }
}
final class RecordedPDO extends PDO {
    public array $queries = [];
    public function prepare(string $query, array $options = []): PDOStatement|false { $this->queries[] = $query; return parent::prepare($query, $options); }
}
$checks = 0; $failures = 0;
function check(bool $ok, string $label): void { global $checks, $failures; $checks++; echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n"; if (!$ok) $failures++; }
function snapshot(PDO $db): array {
    $result=[];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) $result[$table]=$db->query('SELECT * FROM "'.$table.'" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    return $result;
}
$user = ['id_usuario'=>1, 'username'=>'synthetic', 'role'=>'Personal Pedagogico', 'real_role'=>'SuperAdmin', 'preview_role'=>'Auxiliar de Sala'];
$_SERVER['REQUEST_URI'] = '/'; $_SESSION = ['test'=>'unchanged']; $_GET=['vista_rol'=>'Directora'];
ob_start(); require dirname(__DIR__) . '/views/layout/header.php'; $header = ob_get_clean();
check(str_contains($header, 'action="/vista-rol"') && str_contains($header, 'method="post"') && str_contains($header, 'name="csrf" value="synthetic-token"') && str_contains($header,'value="Directora"') && str_contains($header,'value="Auxiliar de Sala"') && str_contains($header,'is-preview-role') && str_contains($header,'Volver a Directora') && $_SESSION===['test'=>'unchanged'] && !str_contains($header,'searchParams.set') && !str_contains($header,'href="/terminal"'), 'preview CSRF selector, amber return, legacy GET inert');
check(preg_match('~<form\s+method="post"\s+action="/vista-rol">\s*<input\s+type="hidden"\s+name="csrf"\s+value="synthetic-token">\s*<button\s+type="submit"\s+name="role"\s+value="Directora">Volver a Directora</button>\s*</form>~', $header) === 1, 'preview has independent CSRF return button posting Directora');
ob_start(); require dirname(__DIR__) . '/views/layout/nav.php'; $nav = ob_get_clean();
$forbidden=['/comedor','/auditoria','/liquidacion','/seguros','/personal','/salas','/terminal','/memoria-anual','/alertas','/configuracion'];
check(!array_filter($forbidden,fn($p)=>str_contains($nav,'href="'.$p)) && str_contains($nav,'href="/salud-preventiva"') && str_contains($nav,'href="/asistencia"'), 'preview navigation restricts director URLs');
$user=['id_usuario'=>1,'username'=>'synthetic','role'=>'SuperAdmin','can_preview_role'=>true];
ob_start(); require dirname(__DIR__) . '/views/layout/header.php'; $directorHeader=ob_get_clean();
ob_start(); require dirname(__DIR__) . '/views/layout/nav.php'; $directorNav=ob_get_clean();
check(str_contains($directorHeader,'href="/terminal"') && str_contains($directorNav,'href="/auditoria"') && str_contains($directorNav,'href="/seguros"'), 'director navigation preserved');
$user=['id_usuario'=>1,'username'=>'synthetic','role'=>'Personal Pedagogico','real_role'=>'SuperAdmin','preview_role'=>'Auxiliar de Sala'];
try { (new DashboardController(new QuerySpy()))->show($user); check(($GLOBALS['rendered'] ?? '') === 'dashboard/auxiliary', 'dashboard skips global queries'); } catch (Throwable $e) { check(false, 'dashboard skips global queries'); }
$db=new RecordedPDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE personal_voluntario(id_voluntario INTEGER,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1),(3,3,'Auxiliar de Sala',0);
CREATE TABLE infante(id_infante INTEGER,nombre TEXT,apellido TEXT,estado_expediente TEXT,telefono TEXT); INSERT INTO infante VALUES(1,'Synthetic','Infant','Activo','SECRET_PHONE');
CREATE TABLE ficha_medica(id_ficha INTEGER,id_infante INTEGER,grupo_sanguineo TEXT,factor_rh TEXT,peso_kg TEXT,seguimiento_escuela45 TEXT); INSERT INTO ficha_medica VALUES(1,1,'AB','-','SECRET_WEIGHT','SECRET_HISTORY');
CREATE TABLE alergia_infante(id_alergia INTEGER,id_ficha INTEGER,alergeno TEXT,severidad TEXT,menu_sustituto_indicado TEXT,activa INTEGER); INSERT INTO alergia_infante VALUES(1,1,'Mani','Severa','Menu',1);
CREATE TABLE vacuna_infante(id_vacuna INTEGER,id_ficha INTEGER,id_alerta_pendiente INTEGER,estado_vacunacion TEXT,nombre_vacuna TEXT); INSERT INTO vacuna_infante VALUES(1,1,1,'Pendiente','SECRET_VACCINE');
CREATE TABLE alerta_sistema(id_alerta INTEGER,tipo_alerta TEXT,leida INTEGER,mensaje TEXT); INSERT INTO alerta_sistema VALUES(1,'Dosis Pendiente',0,'SECRET_ALERT');
CREATE TABLE apto_fisico(id_apto INTEGER,id_ficha INTEGER,fecha_vencimiento TEXT,observaciones TEXT); INSERT INTO apto_fisico VALUES(1,1,'2028-01-01','SECRET_APTO');");
function health(RecordedPDO $db,array $actor,array $get): array { $_GET=$get; $db->queries=[]; http_response_code(200); ob_start(); (new PreventiveHealthController($db))->show($actor); return [http_response_code(),ob_get_clean(),$db->queries]; }
$r=health($db,$user,[]); check($r[0]===200 && str_contains($r[1],'Synthetic') && str_contains($r[1],'/salud-preventiva?id=1') && !str_contains($r[1],'SECRET_'), 'preview minimal list');
$r=health($db,$user,['id'=>'1']); check($r[0]===200 && str_contains($r[1],'Mani') && str_contains($r[1],'AB') && str_contains($r[1],'Dosis Pendiente') && !str_contains($r[1],'SECRET_') && !preg_grep('/SELECT\s+\*|peso_kg|seguimiento_escuela45|telefono|observaciones|nombre_vacuna|\.mensaje/i',$r[2]), 'director preview preventive detail never selects sensitive fields');
foreach ([['id'=>'bad',400,'Identificador inválido.'],['id'=>'999',404,'Infante no encontrado.']] as $case) { $id=$case['id']; $r=health($db,$user,['id'=>$id]); check($r[0]===$case[0] && $r[1]===$case[1], 'preventive invalid or missing id'); }
foreach ([['id_usuario'=>3,'role'=>'Personal Pedagogico'],['id_usuario'=>99,'role'=>'Personal Pedagogico']] as $actor) { $r=health($db,$actor,[]); check($r[0]===403 && $r[1]==='Acceso denegado.' && count($r[2])===1, 'inactive or unknown actor denied before clinical reads'); }
$r=health($db,['id_usuario'=>2,'role'=>'Personal Pedagogico'],['id'=>'1']); check($r[0]===200 && !str_contains($r[1],'SECRET_'), 'active auxiliary preventive access');
$db->exec("CREATE TABLE espacio_formativo(id_espacio INTEGER,nombre_espacio TEXT); INSERT INTO espacio_formativo VALUES(1,'Sala'),(2,'Otra');
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER,id_espacio INTEGER,id_auxiliar INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT); INSERT INTO asignacion_sala_turno VALUES(1,1,1,date('now'),'Manana','Activa'),(2,2,2,date('now'),'Tarde','Activa'),(3,1,1,date('now','-1 day'),'Manana','Activa'),(4,1,1,date('now'),'Manana','Inactiva'),(5,1,1,date('now'),'invalid','Activa');
CREATE TABLE auxiliar_sala(id_auxiliar INTEGER,id_voluntario INTEGER); INSERT INTO auxiliar_sala VALUES(1,2),(2,3);
CREATE TABLE matricula(id_matricula INTEGER,id_espacio INTEGER,estado_matricula TEXT,id_infante INTEGER); INSERT INTO matricula VALUES(1,1,'Vigente',1),(2,2,'Vigente',1),(3,1,'Baja',1);
CREATE TABLE asistencia_infante(id INTEGER PRIMARY KEY AUTOINCREMENT); CREATE TABLE asistencia_evento(id INTEGER PRIMARY KEY AUTOINCREMENT); CREATE TABLE orden_comedor(id INTEGER PRIMARY KEY AUTOINCREMENT); CREATE TABLE log_auditoria(id INTEGER PRIMARY KEY AUTOINCREMENT);");
foreach ([[2,[1=>'Presente'],'foreign custody'],[1,[2=>'Presente'],'foreign enrollment'],[1,[3=>'Presente'],'inactive enrollment'],[3,[1=>'Presente'],'stale custody'],[4,[1=>'Presente'],'inactive custody'],[5,[1=>'Presente'],'invalid shift']] as [$assignment,$marks,$label]) {
    $before=snapshot($db); $message=''; try { (new InfantAttendance($db))->saveAttendance($assignment,$marks,2,'Personal Pedagogico'); } catch (DomainException $e) { $message=$e->getMessage(); } catch (Throwable $e) { $message='unexpected '.$e->getMessage(); }
    check($message!=='' && !str_starts_with($message,'unexpected') && snapshot($db)===$before, $label.' denied without row or sequence changes');
}
$dir=sys_get_temp_dir().'/sgiel-ui-'.bin2hex(random_bytes(6)); mkdir($dir,0700);
$httpdb=new PDO('sqlite:'.$dir.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$httpdb->exec("CREATE TABLE personal_voluntario(id_voluntario INTEGER,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1),(3,3,'Auxiliar de Sala',1);
CREATE TABLE auxiliar_sala(id_auxiliar INTEGER,id_voluntario INTEGER); INSERT INTO auxiliar_sala VALUES(2,2),(3,3);
CREATE TABLE espacio_formativo(id_espacio INTEGER,nombre_espacio TEXT); INSERT INTO espacio_formativo VALUES(1,'Own'),(2,'Foreign');
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER,id_espacio INTEGER,id_auxiliar INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT); INSERT INTO asignacion_sala_turno VALUES(1,1,2,date('now'),'Manana','Activa'),(2,2,3,date('now'),'Manana','Activa');
CREATE TABLE infante(id_infante INTEGER,nombre TEXT,apellido TEXT,estado_expediente TEXT); INSERT INTO infante VALUES(1,'Own','Child','Activo'),(2,'Foreign','Child','Activo');
CREATE TABLE matricula(id_matricula INTEGER,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT); INSERT INTO matricula VALUES(1,1,1,'Vigente'),(2,2,2,'Vigente');
CREATE TABLE ficha_medica(id_ficha INTEGER,id_infante INTEGER); CREATE TABLE alergia_infante(id_ficha INTEGER,alergeno TEXT,menu_sustituto_indicado TEXT,severidad TEXT,activa INTEGER);
CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY AUTOINCREMENT,id_matricula INTEGER,id_asignacion_custodia INTEGER,fecha TEXT,estado_presentismo TEXT,hora_registro TEXT); INSERT INTO asistencia_infante VALUES(1,2,2,date('now'),'Presente','08:00:00');
CREATE TABLE asistencia_evento(id_evento INTEGER PRIMARY KEY AUTOINCREMENT,id_asistencia INTEGER,id_usuario INTEGER,fecha TEXT,hora_registro TEXT,estado_presentismo TEXT,id_asignacion INTEGER,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
CREATE TABLE orden_comedor(id_orden INTEGER PRIMARY KEY AUTOINCREMENT,fecha TEXT,turno TEXT,total_presentes INTEGER,raciones_estandar INTEGER,raciones_especiales_alergia INTEGER,detalle_alertas_nominales TEXT,generado_en TEXT);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);");
$s=stream_socket_server('tcp://127.0.0.1:0'); $addr=stream_socket_get_name($s,false); fclose($s); $env=getenv(); $env['PREVIEW_TMP']=$dir;
$proc=proc_open([PHP_BINARY,'-S',$addr,__DIR__.'/fixtures/role-preview-router.php'],[['pipe','r'],['file',$dir.'/out','a'],['file',$dir.'/err','a']],$pipes,dirname(__DIR__),$env);
function httpFixture(string $addr,string $path,?array $post=null): array {
    $options=['method'=>$post===null?'GET':'POST','header'=>'X-Session: ui-test','ignore_errors'=>true,'follow_location'=>0,'timeout'=>5];
    if ($post!==null) { $options['header'].="\r\nContent-Type: application/x-www-form-urlencoded"; $options['content']=http_build_query($post); }
    $body=file_get_contents('http://'.$addr.$path,false,stream_context_create(['http'=>$options]));
    $headers=function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : eval('return $http_response_header;');
    preg_match('/\s(\d{3})\s/',$headers[0],$m); return [(int)$m[1],$body,$headers];
}
try {
    for ($i=0;$i<100;$i++) { $sock=@stream_socket_client('tcp://'.$addr,$errno,$error,0.05); if ($sock) { fclose($sock); break; } usleep(20000); }
    httpFixture($addr,'/fixture-attendance-login?actor=2');
    $foreign=$httpdb->query('SELECT * FROM asistencia_infante WHERE id_matricula=2')->fetch(PDO::FETCH_ASSOC);
    $res=httpFixture($addr,'/fixture-attendance-submit',['csrf'=>'fixture','id_asignacion'=>1,'asistencia'=>[1=>'Presente']]);
    $state=json_decode(httpFixture($addr,'/fixture-state')[1],true); $order=$httpdb->query('SELECT * FROM orden_comedor')->fetch(PDO::FETCH_ASSOC);
    check($res[0]===303 && $res[1]==='' && ($state['att_success'] ?? '')==='Asistencia de la sala registrada.' && (int)$order['total_presentes']===2 && $httpdb->query('SELECT * FROM asistencia_infante WHERE id_matricula=2')->fetch(PDO::FETCH_ASSOC)===$foreign, 'owned attendance hides global kitchen totals while preserving global order and foreign attendance');
    httpFixture($addr,'/fixture-attendance-login?actor=1');
    $res=httpFixture($addr,'/fixture-attendance-submit',['csrf'=>'fixture','id_asignacion'=>1,'asistencia'=>[1=>'Presente']]);
    $state=json_decode(httpFixture($addr,'/fixture-state')[1],true);
    check($res[0]===303 && str_contains($state['att_success'] ?? '', '2 presentes') && str_contains($state['att_success'] ?? '', 'menús comunes'), 'director kitchen success flash preserved');
} finally {
    proc_terminate($proc); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($proc); $httpdb=null;
    foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
}
echo "CHECKS=$checks FAILURES=$failures\n"; exit($failures ? 1 : 0);
