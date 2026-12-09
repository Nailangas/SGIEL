<?php
declare(strict_types=1);
define('BASE_PATH', '');
function escape($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-csrf'; }
function validCsrf(): bool { return hash_equals(csrfToken(), (string)($_POST['csrf'] ?? '')); }
function redirectTo(string $url): void { header('Location: '.$url, true, 303); }
function renderView(string $name, array $data): void { global $user; extract($data); require dirname(__DIR__, 2).'/views/'.$name.'.php'; }
require dirname(__DIR__, 2).'/models/RoomShiftAssignment.php';
require dirname(__DIR__, 2).'/controllers/AssignmentController.php';
$db = new PDO('sqlite:'.getenv('FIXTURE_DB'), null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
class Database { public static function getConexion(): PDO { global $db; return $db; } }
$db->exec("CREATE TABLE IF NOT EXISTS rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE IF NOT EXISTS usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
CREATE TABLE IF NOT EXISTS personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT,dni TEXT,activo INTEGER,funcion_operativa TEXT);
CREATE TABLE IF NOT EXISTS auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
CREATE TABLE IF NOT EXISTS espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,cupo_maximo INTEGER);
CREATE TABLE IF NOT EXISTS disponibilidad_auxiliar(id_auxiliar INTEGER,dia_semana TEXT,turno TEXT,disponible INTEGER);
CREATE TABLE IF NOT EXISTS asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT,asignado_por_directora INTEGER);
CREATE TABLE IF NOT EXISTS alerta_sistema(id_alerta INTEGER PRIMARY KEY AUTOINCREMENT,tipo_alerta TEXT,leida INTEGER,mensaje TEXT);
CREATE TABLE IF NOT EXISTS aviso_inasistencia(estado TEXT);
CREATE TABLE IF NOT EXISTS log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
CREATE TABLE IF NOT EXISTS asignacion_custodia_version(id_version INTEGER PRIMARY KEY AUTOINCREMENT,id_asignacion INTEGER,version INTEGER,id_usuario INTEGER,origen_anterior TEXT,anterior TEXT,posterior TEXT,capturado_en TEXT,UNIQUE(id_asignacion,version));");
if (!(int)$db->query('SELECT COUNT(*) FROM usuario')->fetchColumn()) {
    $db->exec("INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico');
    INSERT INTO usuario VALUES(1,1,1),(2,2,1);
    INSERT INTO personal_voluntario VALUES(1,1,'Dora','Directora','','',1,'Directora'),(2,2,'Ana','Auxiliar','','',1,'Auxiliar de Sala');
    INSERT INTO auxiliar_sala VALUES(1,2); INSERT INTO espacio_formativo VALUES(1,'Sala Uno',10);
    INSERT INTO disponibilidad_auxiliar VALUES(1,'Lunes','Manana',1)");
}
ini_set('session.save_path', getenv('FIXTURE_SESSION')); session_start();
$user = ['id_usuario'=>1,'role'=>'Directora','activo'=>1];
$model = new RoomShiftAssignment($db); $controller = new AssignmentController($model);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $path === '/fixture-state') {
    header('Content-Type: application/json');
    echo json_encode(['board'=>$model->board('2026-11-16','Manana'), 'history'=>(new AssignmentHistory($db))->versions(1),
        'assignments'=>$db->query('SELECT * FROM asignacion_sala_turno ORDER BY id_asignacion')->fetchAll(),
        'audit'=>$db->query('SELECT * FROM log_auditoria ORDER BY id_log')->fetchAll()], JSON_THROW_ON_ERROR); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $path === '/asignaciones') { $controller->board($user); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $path === '/asignaciones/asignar') { $controller->assign($user); exit; }
http_response_code(404); echo 'Not found';
