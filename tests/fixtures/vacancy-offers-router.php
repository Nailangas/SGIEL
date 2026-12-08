<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
require_once $root . '/models/VacancyReservations.php';
require_once $root . '/models/InfantRegistry.php';
require_once $root . '/models/InfantMatriculation.php';
require_once $root . '/models/DirectorPolicy.php';
require_once $root . '/controllers/InfantController.php';
function offerFixture(PDO $db): void {
    $db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT NOT NULL);
    INSERT INTO rol VALUES (1,'Directora'),(2,'Personal Pedagogico');
    CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER NOT NULL, activo INTEGER NOT NULL);
    INSERT INTO usuario VALUES (1,1,1),(2,2,1),(3,1,0);
    CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
    INSERT INTO personal_voluntario VALUES (1,1,'Directora',1),(2,2,'Auxiliar',1),(3,3,'Directora',0);
    CREATE TABLE parametro_sistema (id INTEGER PRIMARY KEY, vacante_horas INTEGER); INSERT INTO parametro_sistema VALUES (1,72);
    CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER); INSERT INTO espacio_formativo VALUES (1,'Sala',2,2),(2,'Otra',0,0);
    CREATE TABLE tutor_responsable (id_tutor INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, telefono_whatsapp TEXT); INSERT INTO tutor_responsable VALUES (1,'00000010','Tutor','Uno','123');
    CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, id_tutor INTEGER, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT, estado_expediente TEXT);
    INSERT INTO infante VALUES (1,1,'00000001','Ana','Uno','2020-01-01','Aspirante'),(2,1,'00000002','Beto','Dos','2020-01-01','Aspirante'),(3,1,'00000003','Ceci','Tres','2020-01-01','Aspirante'),(4,1,'00000004','Dani','Cuatro','2020-01-01','Activo');
    CREATE TABLE lista_espera (id_espera INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio_solicitado INTEGER, estado_espera TEXT, fecha_hora_inscripcion TEXT DEFAULT CURRENT_TIMESTAMP, fecha_hora_notificacion TEXT, fecha_hora_vencimiento TEXT, token_confirmacion_tutor TEXT);
    INSERT INTO lista_espera VALUES (1,1,1,'Vacante Notificada','2020-01-01 00:00:00','2020-01-01 00:00:00','2099-01-01 00:00:00','private-token'),(2,2,1,'En Cola FIFO','2020-01-01 00:00:00',NULL,NULL,NULL),(3,3,1,'En Cola FIFO','2020-01-01 00:00:00',NULL,NULL,NULL),(4,4,2,'Vacante Notificada','2020-01-01 00:00:00','2020-01-01 00:00:00','2020-01-02 00:00:00','expired-token');
    CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, ciclo_lectivo INTEGER, fecha_alta TEXT, estado_matricula TEXT); INSERT INTO matricula VALUES (1,4,2,2026,'2026-01-01','Vigente');
    CREATE TABLE log_auditoria (id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);");
}
if (PHP_SAPI !== 'cli-server') return;
$db = new PDO('sqlite:' . getenv('VACANCY_FIXTURE_DB'), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
define('BASE_PATH', '');
function validCsrf(): bool { return is_string($_POST['csrf'] ?? null) && hash_equals('fixture-csrf', $_POST['csrf']); }
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'fixture-csrf'; }
function redirectTo(string $path): never { header('Location: ' . $path, true, 303); exit; }
function renderView(string $view, array $data): void { extract($data); require dirname(__DIR__, 2) . '/views/' . $view . '.php'; }
$_SESSION = [];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$routes = require $root . '/config/routes.php';
if (!isset($routes[$path])) { http_response_code(404); exit('Página no encontrada.'); }
if (!isset($routes[$path][$_SERVER['REQUEST_METHOD']])) { http_response_code(405); exit('Método no permitido.'); }
$user = ['id_usuario' => (int)($_SERVER['HTTP_X_ACTOR'] ?? 1)];
$controller = new InfantController(new InfantRegistry($db), $db);
try {
    match ($routes[$path][$_SERVER['REQUEST_METHOD']][0]) {
        'infantWaitlist' => $controller->waitlist($user),
        'infantOfferAccept' => $controller->respondOffer($user, true),
        'infantOfferReject' => $controller->respondOffer($user, false),
        'infantEnqueue' => $controller->enqueue($user),
        default => throw new RuntimeException('Acción de fixture no soportada.'),
    };
} catch (Throwable $e) { http_response_code(500); echo 'Error interno de fixture.'; }
