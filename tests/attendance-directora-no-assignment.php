<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BASE_PATH', '');
$_SESSION = ['csrf' => bin2hex(random_bytes(32))];
function csrfToken(): string { return $_SESSION['csrf']; }
function validCsrf(): bool { return isset($_SESSION['csrf']) && is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['csrf'], $_POST['csrf']); }
function escape($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$GLOBALS['renderedView'] = null;
function renderView(string $view, array $data = []): void
{
    $GLOBALS['renderedView'] = [$view, $data];
    extract($data, EXTR_SKIP);
    require dirname(__DIR__) . '/views/' . $view . '.php';
}
final class AttendanceRedirect extends RuntimeException
{
    public function __construct(public string $target) { parent::__construct($target); }
}
function redirectTo(string $path): never
{
    throw new AttendanceRedirect($path);
}

$root = dirname(__DIR__);
require_once $root . '/models/DirectorPolicy.php';
require_once $root . '/models/ParametroSistema.php';
require_once $root . '/models/InfantAttendance.php';
require_once $root . '/controllers/AttendanceController.php';

$n = 0;
$messages = [];
function check(bool $ok, string $name): void
{
    global $n, $messages;
    if (!$ok) {
        foreach ($messages as $m) {
            echo $m;
        }
        fwrite(STDERR, "FAIL: $name\n");
        exit(1);
    }
    ++$n;
    $messages[] = "PASS: $name\n";
}

$db = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec("
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY, activo INTEGER);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, nombre TEXT, apellido TEXT, telefono_whatsapp TEXT, funcion_operativa TEXT, activo INTEGER);
    CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY AUTOINCREMENT, id_voluntario INTEGER);
    CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT, tipo_espacio TEXT, turno TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER, activo INTEGER);
    CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT, id_auxiliar INTEGER, id_espacio INTEGER, fecha_asignacion TEXT, turno TEXT, estado_cobertura TEXT, asignado_por_directora INTEGER);
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, estado_expediente TEXT);
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT);
    CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY, id_infante INTEGER);
    CREATE TABLE alergia_infante(id_ficha INTEGER, alergeno TEXT, menu_sustituto_indicado TEXT, severidad TEXT, activa INTEGER);
    CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY AUTOINCREMENT, id_matricula INTEGER, id_asignacion_custodia INTEGER, fecha TEXT, estado_presentismo TEXT, hora_registro TEXT, UNIQUE(id_matricula, fecha));
    CREATE TABLE asistencia_evento(id_evento INTEGER PRIMARY KEY AUTOINCREMENT, id_asistencia INTEGER, id_usuario INTEGER, fecha TEXT, hora_registro TEXT, estado_presentismo TEXT, id_asignacion INTEGER, id_auxiliar INTEGER, id_espacio INTEGER, fecha_asignacion TEXT, turno TEXT, estado_cobertura TEXT);
    CREATE TABLE orden_comedor(id_orden INTEGER PRIMARY KEY AUTOINCREMENT, fecha TEXT, turno TEXT, total_presentes INTEGER, raciones_estandar INTEGER, raciones_especiales_alergia INTEGER, detalle_alertas_nominales TEXT, generado_en TEXT);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);

    INSERT INTO usuario VALUES (1, 1), (2, 1);
    INSERT INTO personal_voluntario VALUES (1, 1, 'Marta', 'Directora', '5493764000001', 'Directora', 1), (2, 2, 'Lucía', 'Auxiliar', '5493764000002', 'Auxiliar de Sala', 1);
    INSERT INTO auxiliar_sala VALUES (1, 2);
    INSERT INTO espacio_formativo VALUES (1, 'Sala Semillitas', 'Sala Maternal', 'Manana', 20, 19, 1);
    INSERT INTO infante VALUES (1, '54000011', 'Sofía', 'Vera', 'Activo');
    INSERT INTO matricula VALUES (1, 1, 1, 'Vigente');
");
$db->exec(file_get_contents($root . '/tests/fixtures/assignment-history-schema.sql'));

$controller = new AttendanceController(new InfantAttendance($db), $db);
$directora = ['id_usuario' => 1, 'activo' => 1, 'role' => 'SuperAdmin'];

// 1. Directora views /asistencia without any active assignment in asignacion_sala_turno
$_GET = ['id_espacio' => '1', 'turno' => 'Manana'];
ob_start();
$controller->form($directora);
$html = ob_get_clean();

check((int)$db->query('SELECT COUNT(*) FROM asignacion_sala_turno')->fetchColumn() === 0, 'GET /asistencia creates no assignment on read');
check(str_contains($html, 'Modo Dirección') && str_contains($html, 'name="asistencia[1]"') && str_contains($html, 'Guardar Asistencia y Sincronizar Comedor'), 'Directora sees attendance form and save button without prior assignment');
check(str_contains($html, 'name="id_espacio" value="1"') && str_contains($html, 'name="turno" value="Manana"'), 'form embeds id_espacio and turno when no assignment exists yet');

// 2. Non-SuperAdmin still rejected without id_asignacion
$_POST = ['csrf' => csrfToken(), 'id_espacio' => '1', 'turno' => 'Manana', 'asistencia' => [1 => 'Presente']];
ob_start();
$controller->submit(['id_usuario' => 2, 'activo' => 1, 'role' => 'Personal Pedagogico']);
ob_end_clean();
check(http_response_code() === 400 && (int)$db->query('SELECT COUNT(*) FROM asistencia_infante')->fetchColumn() === 0, 'auxiliary cannot submit attendance without id_asignacion');

// 3. Directora submits attendance without prior room assignment
$redirect = null;
try {
    $controller->submit($directora);
} catch (AttendanceRedirect $r) {
    $redirect = $r->target;
}
check($redirect === '/asistencia', 'Directora attendance submit redirects to /asistencia');
check((int)$db->query('SELECT COUNT(*) FROM asignacion_sala_turno WHERE id_espacio = 1 AND estado_cobertura = "Activa"')->fetchColumn() === 1, 'ensureDirectoraCustody creates active assignment at submit time');
check($db->query('SELECT estado_presentismo FROM asistencia_infante WHERE id_matricula = 1')->fetchColumn() === 'Presente', 'attendance saved for infant');
check((int)$db->query('SELECT total_presentes FROM orden_comedor')->fetchColumn() === 1, 'kitchen order synchronized');

// 4. Subsequent attendance update reuses the same assignment cleanly
$_POST = ['csrf' => csrfToken(), 'id_espacio' => '1', 'turno' => 'Manana', 'asistencia' => [1 => 'Justificado']];
try {
    $controller->submit($directora);
} catch (AttendanceRedirect) {}
check((int)$db->query('SELECT COUNT(*) FROM asignacion_sala_turno')->fetchColumn() === 1, 'second submit reuses existing assignment');
check($db->query('SELECT estado_presentismo FROM asistencia_infante WHERE id_matricula = 1')->fetchColumn() === 'Justificado', 'second submit updates attendance');

foreach ($messages as $m) {
    echo $m;
}
echo "CHECKS $n FAILURES 0\n";
