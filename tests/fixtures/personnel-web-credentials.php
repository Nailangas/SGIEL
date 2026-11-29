<?php
declare(strict_types=1);

function personnelHttpFixture(PDO $db): void
{
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'PersonalPedagogico'); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY AUTOINCREMENT,id_rol INTEGER,username TEXT UNIQUE,email TEXT UNIQUE NOT NULL,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER); CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,funcion_operativa TEXT,activo INTEGER); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT); INSERT INTO usuario VALUES(7,1,'actor','actor@example.test','old',1,0); INSERT INTO personal_voluntario VALUES(11,7,'Actor','Sintetico','Directora',1),(12,NULL,'Andrea','Motta','Auxiliar de Sala',1),(13,NULL,'Operador','Sintetico','Cocina y Comedor',1)");
}

if (PHP_SAPI !== 'cli-server') return;
$root = dirname(__DIR__, 2);
require $root . '/config/bootstrap.php';
define('BASE_PATH', '');
session_save_path(getenv('PERSONNEL_HTTP_DIR'));
session_start();
// Fixture identity is a canonical SuperAdmin backed by an active Directora row.
$_SESSION['user_id'] = 7;
$db = new PDO('sqlite:' . getenv('PERSONNEL_HTTP_DIR') . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/personal/restablecer-cuenta') { http_response_code(404); exit; }
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') { http_response_code(405); exit; }
(new PersonnelWebAccountResetController(new PersonnelWebAccountReset($db), new DirectorPolicy($db)))
    ->handle(['id_usuario'=>7, 'role'=>'SuperAdmin'], $method === 'POST');
