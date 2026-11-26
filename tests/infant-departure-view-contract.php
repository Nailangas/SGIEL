<?php
declare(strict_types=1);
define('BASE_PATH','');
function escape(string $s): string { return htmlspecialchars($s,ENT_QUOTES,'UTF-8'); }
function csrfToken(): string { return 'synthetic-token'; }
require dirname(__DIR__).'/models/InfantAttendance.php';
require dirname(__DIR__).'/controllers/AttendanceController.php';
function renderView(string $view,array $vars): void { extract($vars); require dirname(__DIR__).'/views/'.$view.'.php'; }
function render(array $departure): string {
    $error=$success=''; $spacesOverview=[]; $selectedSpaceId=null; $selectedShift=null; $userRole='Personal Pedagogico';
    $custody=['id_asignacion'=>1,'turno'=>'Manana','nombre_espacio'=>'Sala']; $rosterSpace=$custody;
    $infants=[['id_matricula'=>1,'id_asistencia'=>1,'nombre'=>'A','apellido'=>'B','dni'=>'12345678','estado_presentismo'=>'Presente','alergias'=>[]]];
    ob_start(); require dirname(__DIR__).'/views/attendance/index.php'; return ob_get_clean();
}
try {
    $html=render(['available'=>true,'count'=>1,'director'=>false,'rows'=>[1=>['present'=>true,'can_register'=>true,'history'=>[]]]]);
    if (!str_contains($html,'Registrar Retiro / Salida anticipada') || !str_contains($html,'synthetic-token') || !str_contains($html,'Presencia física actual:')) throw new RuntimeException('departure action and presence');
    $html=render(['available'=>false,'rows'=>[]]);
    if (!str_contains($html,'Retiros no disponibles') || str_contains($html,'Presencia física actual:')) throw new RuntimeException('unavailable');
    $html=render(['available'=>true,'count'=>0,'director'=>true,'rows'=>[1=>['present'=>false,'can_register'=>false,'history'=>[['id_retiro'=>7,'activo'=>1,'registrado_en'=>'<time>','eventos'=>[['tipo'=>'Anulacion','motivo'=>'<script>','id_usuario'=>'<actor>','registrado_en'=>'<date>']]]]]]]);
    if (!str_contains($html,'&lt;script&gt;') || !str_contains($html,'&lt;actor&gt;') || !str_contains($html,'&lt;time&gt;') || !str_contains($html,'name="motivo"') || !str_contains($html,'required')) throw new RuntimeException('history escaping and annul');
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE usuario(id_usuario INTEGER,activo INTEGER); CREATE TABLE personal_voluntario(id_voluntario INTEGER,id_usuario INTEGER,activo INTEGER,funcion_operativa TEXT); CREATE TABLE auxiliar_sala(id_auxiliar INTEGER,id_voluntario INTEGER); CREATE TABLE espacio_formativo(id_espacio INTEGER,nombre_espacio TEXT,activo INTEGER); CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER,id_espacio INTEGER,id_auxiliar INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT); CREATE TABLE infante(id_infante INTEGER,dni TEXT,nombre TEXT,apellido TEXT,estado_expediente TEXT); CREATE TABLE matricula(id_matricula INTEGER,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT); CREATE TABLE asistencia_infante(id_asistencia INTEGER,id_matricula INTEGER,fecha TEXT,estado_presentismo TEXT,hora_registro TEXT,id_asignacion_custodia INTEGER); CREATE TABLE ficha_medica(id_ficha INTEGER,id_infante INTEGER); CREATE TABLE alergia_infante(id_ficha INTEGER,alergeno TEXT,menu_sustituto_indicado TEXT,severidad TEXT,activa INTEGER); CREATE TABLE retiro_infante(id_retiro INTEGER,id_asistencia INTEGER,activo INTEGER,registrado_en TEXT); CREATE TABLE retiro_evento(id_evento INTEGER,id_retiro INTEGER,id_usuario TEXT,tipo TEXT,registrado_en TEXT,motivo TEXT);
    INSERT INTO usuario VALUES(1,1); INSERT INTO personal_voluntario VALUES(1,1,1,'Auxiliar de Sala'); INSERT INTO auxiliar_sala VALUES(1,1); INSERT INTO espacio_formativo VALUES(1,'Sala',1); INSERT INTO asignacion_sala_turno VALUES(1,1,1,date('now','localtime'),'Manana','Activa'),(2,1,2,date('now','localtime'),'Tarde','Activa');
    INSERT INTO infante VALUES(1,'12345678','A','B','Activo'),(2,'87654321','C','D','Activo'); INSERT INTO matricula VALUES(1,1,1,'Vigente'),(2,2,1,'Vigente'); INSERT INTO asistencia_infante VALUES(1,1,date('now','localtime'),'Presente','09:00:00',1),(2,2,date('now','localtime'),'Presente','09:00:00',2); INSERT INTO retiro_infante VALUES(7,2,1,'<secret-time>'); INSERT INTO retiro_evento VALUES(1,7,'<secret-actor>','Registro','<date>','<secret-reason>');");
    $_GET=[]; $_SESSION=[]; $c=new AttendanceController(new InfantAttendance($db),$db); ob_start(); $c->form(['id_usuario'=>1,'activo'=>1,'role'=>'Personal Pedagogico']); $html=ob_get_clean();
    if (str_contains($html,'&lt;secret-reason&gt;') || str_contains($html,'&lt;secret-time&gt;')) throw new RuntimeException('other custody history leaked');
    echo "OK: 4 checks; synthetic render.\n";
} catch(Throwable $e) { fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n"); exit(1); }
