<?php
declare(strict_types=1);
define('BASE_PATH', '');
function escape($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'fixture-token'; }
function renderView(string $name, array $data): void { global $user; extract($data); require dirname(__DIR__, 2).'/views/'.$name.'.php'; }
require dirname(__DIR__, 2).'/models/InfantRegistry.php';
require dirname(__DIR__, 2).'/models/DirectorPolicy.php';
require dirname(__DIR__, 2).'/models/VacancyReservations.php';
require dirname(__DIR__, 2).'/controllers/InfantController.php';
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER);
CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
CREATE TABLE tutor_responsable (id_tutor INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, parentesco TEXT, telefono_whatsapp TEXT, domicilio_barrio TEXT);
CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, id_tutor INTEGER, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT, estado_expediente TEXT);
CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER);
CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT);
CREATE TABLE lista_espera (id_espera INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio_solicitado INTEGER, estado_espera TEXT, fecha_hora_inscripcion TEXT DEFAULT CURRENT_TIMESTAMP, fecha_hora_vencimiento TEXT);
CREATE TABLE log_auditoria (id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
INSERT INTO rol VALUES (1,'SuperAdmin');
INSERT INTO usuario VALUES (1,1,1);
INSERT INTO personal_voluntario VALUES (1,1,'Directora',1);
INSERT INTO tutor_responsable VALUES (1,'00123456','Tutor','Original','Madre','synthetic','synthetic');
INSERT INTO infante VALUES (1,1,'00001234','Ana','Original','2020-01-01','Aspirante');
INSERT INTO espacio_formativo VALUES (1,'Sala',10,0)");
class Database { public static function getConexion(): PDO { global $db; return $db; } }
$user = ['id_usuario'=>1, 'role'=>'SuperAdmin', 'activo'=>1];
$_SESSION = [];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $path === '/fixture-state') {
    header('Content-Type: application/json');
    $state = [];
    foreach (['personal_voluntario','tutor_responsable','infante','espacio_formativo','matricula','lista_espera','log_auditoria'] as $table) $state[$table] = $db->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($state, JSON_THROW_ON_ERROR); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $path === '/infantes/espera') {
    (new InfantController(new InfantRegistry($db), $db))->waitlist($user); exit;
}
http_response_code(404); echo 'Not found';
