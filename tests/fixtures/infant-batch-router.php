<?php
declare(strict_types=1);

function batchFixture(PDO $db): void
{
    $db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
    INSERT INTO rol VALUES (1,'SuperAdmin'),(2,'Personal Pedagogico');
    CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER);
    INSERT INTO usuario VALUES (1,1,1),(2,2,1),(3,1,0),(4,1,1);
    CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
    INSERT INTO personal_voluntario VALUES (1,1,'Directora',1),(2,2,'Auxiliar',1),(3,3,'Directora',0),(4,4,'Administracion',1);
    CREATE TABLE parametro_sistema (id INTEGER PRIMARY KEY, vacante_horas INTEGER); INSERT INTO parametro_sistema VALUES (1,48);
    CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT, turno TEXT, activo INTEGER, cupo_maximo INTEGER, cupo_disponible INTEGER);
    INSERT INTO espacio_formativo VALUES (1,'Origen','Manana',1,3,0),(2,'Destino','Tarde',1,4,4),(3,'Sin cupo','Manana',1,1,0);
    CREATE TABLE tutor_responsable (id_tutor INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, telefono_whatsapp TEXT);
    INSERT INTO tutor_responsable VALUES (1,'00000123','Tutor','Prueba','');
    CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, id_tutor INTEGER, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT, estado_expediente TEXT);
    INSERT INTO infante VALUES (1,1,'00000101','Uno','Prueba','2022-01-01','Activo'),(2,1,'00000102','Dos','Prueba','2022-01-01','Activo'),(3,1,'00000103','Tres','Prueba','2022-01-01','Baja Logica'),(4,1,'00000104','Cuatro','Prueba','2022-01-01','Aspirante'),(5,1,'00000105','Cinco','Prueba','2022-01-01','Aspirante'),(6,1,'00000106','Seis','Prueba','2022-01-01','Aspirante');
    CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_espacio INTEGER, ciclo_lectivo INTEGER, fecha_alta TEXT, estado_matricula TEXT, motivo_baja TEXT DEFAULT NULL);
    INSERT INTO matricula (id_matricula,id_infante,id_espacio,ciclo_lectivo,fecha_alta,estado_matricula) VALUES (1,1,1,2026,'2026-01-01','Vigente'),(2,2,1,2026,'2026-01-02','Vigente'),(3,3,1,2025,'2025-01-01','Inactiva');
    CREATE TABLE lista_espera (id_espera INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_espacio_solicitado INTEGER, estado_espera TEXT, fecha_hora_inscripcion TEXT, fecha_hora_notificacion TEXT, fecha_hora_vencimiento TEXT, token_confirmacion_tutor TEXT);
    INSERT INTO lista_espera VALUES (12,6,1,'En Cola FIFO','2020-01-01 00:00:00',NULL,NULL,NULL),(11,5,1,'En Cola FIFO','2020-01-01 00:00:00',NULL,NULL,NULL),(10,4,1,'Confirmada','2019-01-01 00:00:00','2026-01-01 00:00:00','2026-12-31 00:00:00','existing');
    CREATE TABLE log_auditoria (id INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
    INSERT INTO log_auditoria VALUES (1,1,'Historica','infante',1,'conservar','127.0.0.1');
    CREATE TABLE ficha_medica (id INTEGER PRIMARY KEY, id_infante INTEGER, datos TEXT); INSERT INTO ficha_medica VALUES (1,1,'historia anterior');
    CREATE TABLE asistencia_infante (id INTEGER PRIMARY KEY, id_matricula INTEGER, id_asignacion_custodia INTEGER, fecha TEXT); INSERT INTO asistencia_infante VALUES (1,1,17,'2026-01-02');
    CREATE TABLE asignacion_sala_turno (id_asignacion INTEGER PRIMARY KEY, id_espacio INTEGER, turno TEXT); INSERT INTO asignacion_sala_turno VALUES (17,1,'Manana');");
}

if (PHP_SAPI !== 'cli-server') return;
$root = dirname(__DIR__, 2);
$dbFile = getenv('BATCH_FIXTURE_DB');
if (!$dbFile || !is_file($dbFile) || !str_starts_with(realpath($dbFile), realpath(sys_get_temp_dir()) . DIRECTORY_SEPARATOR)) throw new RuntimeException('Isolated fixture required.');
$db = new PDO('sqlite:' . $dbFile, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
define('BASE_PATH', '');
session_start();
function escape(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'fixture-csrf'; }
function validCsrf(): bool { return is_string($_POST['csrf'] ?? null) && hash_equals(csrfToken(), $_POST['csrf']); }
function renderView(string $view, array $data): void { global $root; extract($data, EXTR_SKIP); require $root . '/views/' . $view . '.php'; }
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (str_starts_with((string)$path, '/public/') && is_file($root . $path)) {
    return false;
}
if ($path === '/fixture/state') {
    $state = [];
    foreach (['personal_voluntario','parametro_sistema','espacio_formativo','tutor_responsable','infante','matricula','lista_espera','log_auditoria','ficha_medica','asistencia_infante','asignacion_sala_turno','sqlite_sequence'] as $table) $state[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: application/json'); echo json_encode($state, JSON_THROW_ON_ERROR); return;
}
if ($path === '/infantes') {
    require_once $root . '/models/InfantRegistry.php';
    $filters = array_fill_keys(['dni','nombre','dni_tutor','id_espacio','turno','estado'], '');
    $spaces = []; $result = ['total'=>0, 'rows'=>[]]; $canManageInfants = false;
    if (getenv('BATCH_NAVIGATION_FIXTURE') === '1') {
        $filters = array_replace($filters, array_intersect_key($_GET, $filters));
        $spaces = $db->query('SELECT * FROM espacio_formativo')->fetchAll(PDO::FETCH_ASSOC);
        $page = 1;
        $result = ['total'=>1, 'limit'=>20, 'rows'=>[['id_infante'=>1,'id_matricula'=>1,'dni'=>'00000101','nombre'=>'Uno','apellido'=>'Prueba','edad'=>4,'nombre_espacio'=>'Origen','turno'=>'Manana','estado_expediente'=>'Activo','tutor_nombre'=>'Tutor','tutor_apellido'=>'Prueba','tutor_telefono'=>'']]];
        $canManageInfants = true;
    }
    renderView('infants/index', compact('filters', 'spaces', 'result', 'canManageInfants'));
    return;
}
$routes = require $root . '/config/routes.php';
if (!isset($routes[$path])) { http_response_code(404); exit('Página no encontrada.'); }
if (!isset($routes[$path][$_SERVER['REQUEST_METHOD']])) { http_response_code(405); exit('Método no permitido.'); }
[$action,$roles] = $routes[$path][$_SERVER['REQUEST_METHOD']];
$actor = (int)($_SERVER['HTTP_X_ACTOR'] ?? 1);
if (!$actor) { header('Location: /login', true, 303); return; }
$role = (getenv('BATCH_NAVIGATION_FIXTURE') === '1' && $actor === 1) ? 'SuperAdmin' : (in_array($actor,[1,2,3],true) ? 'Personal Pedagogico' : 'SuperAdmin');
if (!in_array($role,$roles,true)) { http_response_code(403); exit('Acceso denegado.'); }
try {
    require_once $root . '/models/AdminAccessPolicy.php';
    require_once $root . '/models/InfantBatch.php';
    require_once $root . '/controllers/InfantBatchController.php';
    $controller = new InfantBatchController(new InfantBatch($db, new DateTimeImmutable('2026-06-01 10:00:00')), new AdminAccessPolicy($db));
    match ($action) {
        'infantBatch' => $controller->handle(['id_usuario'=>$actor]),
        'infantBatchSave' => $controller->handle(['id_usuario'=>$actor],true),
        default => throw new RuntimeException('Unsupported fixture action.'),
    };
} catch (Throwable $e) { http_response_code(503); echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.'; }
