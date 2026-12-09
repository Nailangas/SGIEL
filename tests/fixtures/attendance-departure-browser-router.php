<?php
declare(strict_types=1);
date_default_timezone_set('UTC');
define('BASE_PATH','');
function escape(string $s): string { return htmlspecialchars($s,ENT_QUOTES,'UTF-8'); }
function csrfToken(): string { return 'fixture-token'; }
function validCsrf(): bool { return ($_POST['csrf'] ?? '') === csrfToken(); }
function redirectTo(string $path): void { header('Location: '.$path, true, 303); }
function renderView(string $view, array $data): void { global $user; extract($data); require dirname(__DIR__,2).'/views/'.$view.'.php'; }
require dirname(__DIR__,2).'/models/InfantAttendance.php';
require dirname(__DIR__,2).'/models/InfantDeparture.php';
require dirname(__DIR__,2).'/controllers/AttendanceController.php';
session_save_path(getenv('FIXTURE_SESSION')); session_start();
$file=getenv('FIXTURE_DB');
$initialize=!file_exists($file);
$db=new PDO('sqlite:'.$file,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if ($initialize) {
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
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
    INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico');
    INSERT INTO usuario VALUES(2,2,1); INSERT INTO personal_voluntario VALUES(2,2,'Auxiliar de Sala',1);
    INSERT INTO auxiliar_sala VALUES(2,2); INSERT INTO espacio_formativo VALUES(1,'Synthetic room',1);
    INSERT INTO infante VALUES(1,'11111111','Synthetic','Infant','Activo'); INSERT INTO matricula VALUES(1,1,1,'Vigente');
    INSERT INTO asignacion_sala_turno VALUES(1,2,1,date('now'),'Manana','Activa');
    INSERT INTO usuario VALUES(3,1,1); INSERT INTO personal_voluntario VALUES(3,3,'Directora',1);");
    $db->exec("ALTER TABLE personal_voluntario ADD COLUMN nombre TEXT; ALTER TABLE personal_voluntario ADD COLUMN apellido TEXT; ALTER TABLE personal_voluntario ADD COLUMN telefono_whatsapp TEXT;
    ALTER TABLE espacio_formativo ADD COLUMN tipo_espacio TEXT; ALTER TABLE espacio_formativo ADD COLUMN turno TEXT;
    ALTER TABLE espacio_formativo ADD COLUMN cupo_maximo INTEGER; ALTER TABLE espacio_formativo ADD COLUMN cupo_disponible INTEGER;
    UPDATE personal_voluntario SET nombre='Synthetic',apellido='Auxiliary' WHERE id_voluntario=2;
    UPDATE espacio_formativo SET turno='Manana' WHERE id_espacio=1;");
}
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH); $method=$_SERVER['REQUEST_METHOD'];
if ($path==='/fixture/director' && $method==='GET') { $_SESSION['director']=true; header('Location: /asistencia',true,303); exit; }
if ($path==='/fixture/auxiliary' && $method==='GET') { unset($_SESSION['director']); header('Location: /asistencia',true,303); exit; }
$user=!empty($_SESSION['director']) ? ['id_usuario'=>3,'activo'=>1,'role'=>'SuperAdmin'] : ['id_usuario'=>2,'activo'=>1,'role'=>'Personal Pedagogico'];
$model=new InfantAttendance($db); $controller=new AttendanceController($model,$db);
if ($path==='/fixture-state' && $method==='GET') {
    header('Content-Type: application/json');
    // Stored snapshots have no public reader; restrict the fixture to its single synthetic dataset.
    $orders=$db->query('SELECT * FROM orden_comedor ORDER BY id_orden')->fetchAll(PDO::FETCH_ASSOC);
    $attendance=$db->query('SELECT * FROM asistencia_infante ORDER BY id_asistencia')->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['roster'=>$model->rollCall(1),'physical'=>(new InfantDeparture($db))->presentNow(1),
        'daily'=>$model->previewKitchenOrder(date('Y-m-d'),'Manana'),'attendance'=>$attendance,'orders'=>$orders,
        'events'=>$db->query('SELECT * FROM asistencia_evento ORDER BY id_evento')->fetchAll(PDO::FETCH_ASSOC),
        'departures'=>$db->query('SELECT * FROM retiro_infante ORDER BY id_retiro')->fetchAll(PDO::FETCH_ASSOC),
        'history'=>$db->query('SELECT * FROM retiro_evento ORDER BY id_evento')->fetchAll(PDO::FETCH_ASSOC),
        'audits'=>$db->query('SELECT * FROM log_auditoria ORDER BY id_log')->fetchAll(PDO::FETCH_ASSOC)],JSON_THROW_ON_ERROR); exit;
}
if ($path==='/asistencia' && $method==='GET') { $controller->form($user); exit; }
if ($path==='/asistencia/guardar' && $method==='POST') { $controller->submit($user); exit; }
if ($path==='/asistencia/retiro' && $method==='POST') { $controller->departure($user); exit; }
if ($path==='/asistencia/retiro/anular' && $method==='POST') { $controller->departureAnnul($user); exit; }
http_response_code(404); echo 'Not found';
