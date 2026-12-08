<?php
declare(strict_types=1);

function archivalFixture(PDO $db): void
{
    $db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
    INSERT INTO rol VALUES (1,'SuperAdmin'),(2,'Directora'),(3,'Admin'),(4,'Personal Pedagogico');
    CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER);
    INSERT INTO usuario VALUES (1,1,1),(2,4,1),(3,1,0),(4,3,1),(5,1,1),(6,2,1),(7,1,1);
    CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
    INSERT INTO personal_voluntario VALUES (1,1,'Directora',1),(2,2,'Auxiliar',1),(3,3,'Directora',0),(4,4,'Administracion',1),(7,7,'Directora',0);
    CREATE TABLE parametro_sistema (id INTEGER PRIMARY KEY, vacante_horas INTEGER); INSERT INTO parametro_sistema VALUES (1,48);
    CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER);
    INSERT INTO espacio_formativo VALUES (1,'Sala A',2,0),(2,'Sala B',1,0);
    ALTER TABLE espacio_formativo ADD COLUMN turno TEXT DEFAULT 'Manana';
    ALTER TABLE espacio_formativo ADD COLUMN activo INTEGER DEFAULT 1;
    CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, estado_expediente TEXT);
    INSERT INTO infante VALUES (1,'Activo'),(2,'Activo'),(3,'Aspirante'),(4,'Aspirante');
    CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_espacio INTEGER, ciclo_lectivo INTEGER, estado_matricula TEXT);
    INSERT INTO matricula VALUES (1,1,1,2026,'Vigente'),(2,2,2,2026,'Vigente'),(3,1,1,2025,'Inactiva');
    ALTER TABLE matricula ADD COLUMN fecha_alta TEXT;
    CREATE TABLE lista_espera (id_espera INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_espacio_solicitado INTEGER, estado_espera TEXT, fecha_hora_inscripcion TEXT, fecha_hora_notificacion TEXT, fecha_hora_vencimiento TEXT, token_confirmacion_tutor TEXT);
    INSERT INTO lista_espera VALUES (9,1,1,'En Cola FIFO','2019-01-01 00:00:00',NULL,NULL,NULL),(11,4,1,'En Cola FIFO','2020-01-01 00:00:00',NULL,NULL,NULL),(10,3,1,'En Cola FIFO','2020-01-01 00:00:00',NULL,NULL,NULL);
    CREATE TABLE log_auditoria (id INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
    INSERT INTO log_auditoria VALUES (1,1,'Historica','infante',1,'conservar','127.0.0.1');
    CREATE TABLE ficha_medica (id INTEGER PRIMARY KEY, id_infante INTEGER, datos TEXT); INSERT INTO ficha_medica VALUES (1,1,'historia clinica');
    CREATE TABLE asistencia_infante (id INTEGER PRIMARY KEY, id_infante INTEGER, estado TEXT); INSERT INTO asistencia_infante VALUES (1,1,'Presente');");
}

if (PHP_SAPI !== 'cli-server') return;
$root = getenv('ARCHIVAL_SOURCE_ROOT') ?: dirname(__DIR__, 2);
require_once $root . '/models/InfantArchival.php';
require_once $root . '/controllers/InfantArchivalController.php';
$db = new PDO('sqlite:' . getenv('ARCHIVAL_FIXTURE_DB'), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
define('BASE_PATH', '');
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'fixture-csrf'; }
function validCsrf(): bool { return is_string($_POST['csrf'] ?? null) && hash_equals(csrfToken(), $_POST['csrf']); }
function redirectTo(string $path): never { header('Location: ' . $path, true, 303); exit; }
function renderView(string $view, array $data): void { global $root; extract($data, EXTR_SKIP); require $root . '/views/' . $view . '.php'; }
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
// Fixture-only observation endpoint: never installed in the production route table.
if ($path === '/fixture/state') {
    header('Content-Type: application/json');
    $state = [];
    foreach (['personal_voluntario','parametro_sistema','espacio_formativo','infante','matricula','lista_espera','log_auditoria','ficha_medica','asistencia_infante','sqlite_sequence'] as $table) {
        $state[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    echo json_encode($state, JSON_THROW_ON_ERROR); return;
}
$routes = require $root . '/config/routes.php';
if (!isset($routes[$path])) { http_response_code(404); exit('Página no encontrada.'); }
if (!isset($routes[$path][$_SERVER['REQUEST_METHOD']])) { http_response_code(405); exit('Método no permitido.'); }
[$action,$roles] = $routes[$path][$_SERVER['REQUEST_METHOD']];
$actor = (int)($_SERVER['HTTP_X_ACTOR'] ?? 1);
// Explicit fixture identity mapping, not a claim that a web role implies Directora.
$role = in_array($actor,[1,4,5,6,7],true) ? 'SuperAdmin' : 'Personal Pedagogico';
if ($actor === 0) redirectTo('/login');
if (!in_array($role, $roles, true)) { http_response_code(403); exit('Acceso denegado.'); }
try {
    $model = new InfantArchival($db, new DateTimeImmutable('2026-01-01 00:00:00'));
    $controller = new InfantArchivalController($model, new AdminAccessPolicy($db));
    match ($action) {
        'infantArchive' => $controller->handle(['id_usuario'=>$actor]),
        'infantArchiveSave' => $controller->handle(['id_usuario'=>$actor, 'role'=>$role], true),
        default => throw new RuntimeException('Acción no soportada.'),
    };
} catch (Throwable $error) {
    http_response_code(503); echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.';
}
