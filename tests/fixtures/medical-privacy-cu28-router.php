<?php
declare(strict_types=1);

// CLI-only synthetic public-route adapter: never bootstraps live configuration.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__, 2);
require_once "$root/models/MedicalRecord.php";
require_once "$root/models/InfantMatriculation.php";
require_once "$root/controllers/MedicalController.php";
define('BASE_PATH', '');
function escape(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-csrf'; }
function renderView(string $view, array $data): void {
    extract($data);
    require dirname(__DIR__, 2) . '/views/' . $view . '.php';
}
final class PrivacyPDO extends PDO {
    public array $reads = [];
    public function prepare(string $query, array $options = []): PDOStatement|false {
        $this->reads[] = preg_replace('/\s+/', ' ', trim($query));
        return parent::prepare($query, $options);
    }
}
$db = new PrivacyPDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(<<<'SQL'
CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
INSERT INTO personal_voluntario VALUES (1,1,'Directora',1),(2,2,'Auxiliar de Sala',1),(3,3,'Auxiliar de Sala',0),(4,4,'Directora',0),(5,5,'Cocina',1);
CREATE TABLE tutor_responsable (id_tutor INTEGER, dni TEXT, nombre TEXT, apellido TEXT, parentesco TEXT, telefono_whatsapp TEXT, domicilio_barrio TEXT);
CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT, escuela_contra_turno TEXT, estado_expediente TEXT, id_tutor INTEGER);
INSERT INTO infante VALUES (1,'00123456','Sintético','CU28','2023-01-01','','Activo',NULL),(2,'00123457','Sin ficha','CU28','2023-01-01','','Activo',NULL);
CREATE TABLE matricula (id_matricula INTEGER, id_infante INTEGER, ciclo_lectivo INTEGER, fecha_alta TEXT, estado_matricula TEXT, id_espacio INTEGER);
CREATE TABLE espacio_formativo (id_espacio INTEGER, nombre_espacio TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER);
CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, grupo_sanguineo TEXT, factor_rh TEXT, peso_kg REAL, talla_cm REAL, derivacion_caps23 INTEGER, seguimiento_escuela45 TEXT, ultima_actualizacion TEXT);
INSERT INTO ficha_medica VALUES (1,1,'AB','-',12,80,1,'SECRET_BASIC','2026-01-01');
CREATE TABLE alergia_infante (id_alergia INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, alergeno TEXT, severidad TEXT, menu_sustituto_indicado TEXT, activa INTEGER);
INSERT INTO alergia_infante VALUES (1,1,'Maní <preventivo>','Severa','Menú seguro',1),(2,1,'SECRET_INACTIVE','Leve','SECRET_DIET',0);
CREATE TABLE vacuna_infante (id_vacuna INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, nombre_vacuna TEXT, dosis TEXT, estado_vacunacion TEXT, fecha_aplicacion TEXT, lote TEXT, centro_salud_efector TEXT, id_alerta_pendiente INTEGER);
INSERT INTO vacuna_infante VALUES (1,1,'SECRET_PENDING','1','Pendiente',NULL,'SECRET_LOT','SECRET_CENTER',1),(2,1,'SECRET_APPLIED','2','Aplicada','2026-01-01',NULL,NULL,2),(3,1,'SECRET_UNLINKED','3','Pendiente',NULL,NULL,NULL,NULL),(4,1,'SECRET_RESOLVED','4','Pendiente',NULL,NULL,NULL,3),(5,99,'SECRET_OTHER','5','Pendiente',NULL,NULL,NULL,4);
CREATE TABLE alerta_sistema (id_alerta INTEGER PRIMARY KEY AUTOINCREMENT, tipo_alerta TEXT, leida INTEGER, mensaje TEXT);
INSERT INTO alerta_sistema VALUES (1,'Dosis Pendiente',0,'SECRET_MESSAGE'),(2,'Dosis Pendiente',0,'SECRET_MESSAGE'),(3,'Dosis Pendiente',1,'SECRET_MESSAGE'),(4,'Dosis Pendiente',0,'SECRET_MESSAGE');
CREATE TABLE apto_fisico (id_apto INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, profesional_firmante TEXT, matricula_profesional TEXT, fecha_emision TEXT, fecha_vencimiento TEXT, observaciones TEXT);
INSERT INTO apto_fisico VALUES (1,1,'Doctor','MP','2026-01-01','2027-01-01','SECRET_APTO');
CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, fecha_estudio TEXT, cardiologo_firmante TEXT, matricula_profesional TEXT, resultado_diagnostico TEXT, indicaciones_cuidado TEXT);
INSERT INTO estudio_cardiograma VALUES (1,1,'2026-01-01','Doctor','MP','SECRET_DIAGNOSIS','SECRET_INDICATIONS');
CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, detalle TEXT);
SQL);
function state(PDO $db): array {
    $state = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type = 'table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $state[$table] = $db->query('SELECT * FROM "' . $table . '" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $state;
}
$actor = (int)($argv[1] ?? 2);
$user = ['id_usuario' => $actor, 'role' => $argv[2] ?? 'Personal Pedagogico'];
$_GET = ['id' => $argv[3] ?? '1'];
$_SESSION = ['med_error' => 'SECRET_FLASH', 'med_success' => 'SECRET_SUCCESS'];
$_SERVER['REQUEST_URI'] = '/infantes/medica?id=' . $_GET['id'];
$before = state($db);
$sessionBefore = $_SESSION;
http_response_code(200);
ob_start();
$routes = require "$root/config/routes.php";
if (!in_array($user['role'], $routes['/infantes/medica']['GET'][1], true)) {
    http_response_code(403); echo 'Acceso denegado.';
} else {
    (new MedicalController(new MedicalRecord($db)))->show($user);
}
$body = ob_get_clean();
$reads = $db->reads;
$dossier = (new InfantMatriculation($db))->dossier(1, $actor, $user['role']);
echo json_encode(['status' => http_response_code(), 'body' => $body, 'unchanged' => state($db) === $before,
    'session_unchanged' => $_SESSION === $sessionBefore, 'reads' => $reads, 'dossier' => $dossier['clinica']], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
