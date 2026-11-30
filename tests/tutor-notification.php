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
function format_date_ar(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : '-'; }
function format_datetime_ar(?string $d): string { return $d ? date('d/m/Y H:i', strtotime($d)) : '-'; }
function renderView(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require dirname(__DIR__) . '/views/' . $view . '.php';
}
final class RedirectSentinel extends RuntimeException
{
    public function __construct(public string $target) { parent::__construct($target); }
}
function redirectTo(string $path): never
{
    throw new RedirectSentinel($path);
}

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once $root . '/models/Dni.php';
require_once $root . '/models/WhatsAppContact.php';
require_once $root . '/models/DirectorPolicy.php';
require_once $root . '/models/TutorRegistry.php';
require_once $root . '/models/TutorEditing.php';
require_once $root . '/models/TutorNotification.php';
require_once $root . '/models/VacancyReservations.php';
require_once $root . '/models/InfantRegistry.php';
require_once $root . '/models/InfantMatriculation.php';
require_once $root . '/models/ParametroSistema.php';
require_once $root . '/controllers/TutorNotificationController.php';
require_once $root . '/controllers/InfantController.php';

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
$db->exec('
    CREATE TABLE parametro_sistema(id INTEGER PRIMARY KEY, vacante_horas INTEGER, paginacion_filas INTEGER);
    INSERT INTO parametro_sistema VALUES(1, 72, 20);
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY AUTOINCREMENT, id_rol INTEGER, username TEXT, email TEXT, password_hash TEXT, activo INTEGER);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
    CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY AUTOINCREMENT, dni TEXT UNIQUE, nombre TEXT, apellido TEXT, parentesco TEXT, telefono_whatsapp TEXT, domicilio_barrio TEXT, email TEXT);
    CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY AUTOINCREMENT, nombre_espacio TEXT, turno TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER, activo INTEGER DEFAULT 1);
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY AUTOINCREMENT, id_tutor INTEGER, dni TEXT UNIQUE, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT, escuela_contra_turno TEXT, estado_expediente TEXT);
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_espacio INTEGER, ciclo_lectivo INTEGER, fecha_alta TEXT, estado_matricula TEXT);
    CREATE TABLE lista_espera(id_espera INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_espacio_solicitado INTEGER, estado_espera TEXT, fecha_hora_inscripcion TEXT DEFAULT CURRENT_TIMESTAMP, fecha_hora_notificacion TEXT, fecha_hora_vencimiento TEXT, token_confirmacion_tutor TEXT);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
');

$db->exec("INSERT INTO usuario(id_rol, username, email, password_hash, activo) VALUES (1, 'dir', 'dir@sgiel.test', 'x', 1), (2, 'aux', 'aux@sgiel.test', 'x', 1)");
$db->exec("INSERT INTO personal_voluntario(id_usuario, funcion_operativa, activo) VALUES (1, 'Directora', 1), (2, 'Auxiliar de Sala', 1)");
$db->exec("INSERT INTO espacio_formativo(nombre_espacio, turno, cupo_maximo, cupo_disponible, activo) VALUES ('Sala Rayito', 'Manana', 15, 0, 1)");

// 1. TutorRegistry and TutorEditing persist optional email when column exists
$tutorRegistry = new TutorRegistry($db);
$validated = TutorRegistry::validate([
    'dni' => '22334455',
    'nombre' => 'Elena',
    'apellido' => 'Gómez',
    'parentesco' => 'Madre',
    'telefono_whatsapp' => '+54 9 3764 551122',
    'domicilio_barrio' => 'Barrio A-4',
    'email' => '  elena@example.test  ',
]);
check($validated['email'] === 'elena@example.test', 'TutorRegistry trims and validates email');
$tutorRegistry->create($validated, 1);

$invalidEmailThrown = false;
try {
    TutorRegistry::validate([
        'dni' => '22334456',
        'nombre' => 'Pedro',
        'apellido' => 'Pérez',
        'parentesco' => 'Padre',
        'telefono_whatsapp' => '+54 9 3764 551133',
        'domicilio_barrio' => 'Barrio A-4',
        'email' => 'not-an-email',
    ]);
} catch (InvalidArgumentException) {
    $invalidEmailThrown = true;
}
check($invalidEmailThrown, 'TutorRegistry rejects invalid email');

$tutors = $tutorRegistry->search('22334455');
check(count($tutors) === 1 && $tutors[0]['email'] === 'elena@example.test', 'TutorRegistry search returns email');

$tutorEditing = new TutorEditing($db);
$foundTutor = $tutorEditing->find((int)$tutors[0]['id_tutor']);
check($foundTutor !== null && $foundTutor['email'] === 'elena@example.test', 'TutorEditing find returns email');
$tutorEditing->save((int)$tutors[0]['id_tutor'], [
    'dni' => '22334455',
    'nombre' => 'Elena',
    'apellido' => 'Gómez',
    'parentesco' => 'Madre',
    'telefono_whatsapp' => '+54 9 3764 551122',
    'domicilio_barrio' => 'Barrio A-4',
    'email' => 'elena.nuevo@example.test',
], 1);
check($tutorEditing->find((int)$tutors[0]['id_tutor'])['email'] === 'elena.nuevo@example.test', 'TutorEditing updates email');

// Create second tutor without email
$tutorRegistry->create(TutorRegistry::validate([
    'dni' => '33445566',
    'nombre' => 'Mario',
    'apellido' => 'Silva',
    'parentesco' => 'Padre',
    'telefono_whatsapp' => '+54 9 3764 667788',
    'domicilio_barrio' => 'Centro',
    'email' => '',
]), 1);
$tutorNoEmailId = (int)$tutorRegistry->search('33445566')[0]['id_tutor'];

$db->exec("INSERT INTO infante(id_tutor, dni, nombre, apellido, fecha_nacimiento, estado_expediente) VALUES (1, '54000001', 'Lucía', 'Gómez', '2023-05-01', 'Aspirante'), ($tutorNoEmailId, '54000002', 'Tomás', 'Silva', '2023-06-01', 'Aspirante')");
$db->exec("INSERT INTO lista_espera(id_infante, id_espacio_solicitado, estado_espera, fecha_hora_notificacion, fecha_hora_vencimiento, token_confirmacion_tutor) VALUES (1, 1, 'Vacante Notificada', '2026-11-29 10:00:00', '2026-12-02 10:00:00', 'secret-token-xyz'), (2, 1, 'En Cola FIFO', NULL, NULL, NULL)");

// 2. VacancyReservations::listPending and InfantRegistry::listWaitlist include tutor contact without exposing token
$offers = (new VacancyReservations($db))->listPending();
check(count($offers) === 1 && $offers[0]['tutor_email'] === 'elena.nuevo@example.test' && $offers[0]['tutor_telefono'] === '+54 9 3764 551122' && !array_key_exists('token_confirmacion_tutor', $offers[0]), 'listPending includes tutor contact without token');
$waitlist = (new InfantRegistry($db))->listWaitlist();
check(count($waitlist) === 1 && (int)$waitlist[0]['id_tutor'] === $tutorNoEmailId && $waitlist[0]['tutor_email'] === null, 'listWaitlist includes id_tutor and tutor_email');

// 3. TutorNotification sends email, builds safe HTML, logs audit, and saves new email when requested
$sentCalls = [];
$notifier = new TutorNotification($db, static function (string $to, string $subject, string $plain, string $html) use (&$sentCalls): void {
    $sentCalls[] = compact('to', 'subject', 'plain', 'html');
}, 'fundacion@example.test', 'http://localhost/SGIEL');
$controller = new TutorNotificationController($notifier);
$directorUser = ['id_usuario' => 1, 'role' => 'SuperAdmin'];

// CSRF check
$_POST = ['csrf' => 'bad', 'id_tutor' => '1', 'destinatario' => 'elena.nuevo@example.test', 'asunto' => 'Vacante', 'mensaje' => 'Hola'];
ob_start();
$controller->sendEmail($directorUser);
$csrfBody = ob_get_clean();
check(http_response_code() === 403 && $csrfBody === 'Solicitud inválida.' && count($sentCalls) === 0, 'controller rejects invalid CSRF');

// Non-director rejected
$_POST = ['csrf' => csrfToken(), 'id_tutor' => '1', 'destinatario' => 'elena.nuevo@example.test', 'asunto' => 'Vacante', 'mensaje' => 'Hola'];
ob_start();
$controller->sendEmail(['id_usuario' => 2, 'role' => 'SuperAdmin']);
ob_end_clean();
check(http_response_code() === 403 && count($sentCalls) === 0, 'non-director rejected');

// Transport failure does not log audit and redirects back with waitlist_error
$failingController = new TutorNotificationController(new TutorNotification($db, static function (): void {
    throw new RuntimeException('Mail delivery failed.');
}));
$_POST = ['csrf' => csrfToken(), 'id_tutor' => '1', 'id_espera' => '1', 'destinatario' => 'elena.nuevo@example.test', 'asunto' => 'Vacante disponible', 'mensaje' => 'Confirmar vacante', 'return_to' => '/infantes/espera?id_espacio=1'];
$failTarget = null;
try {
    $failingController->sendEmail($directorUser);
} catch (RedirectSentinel $r) {
    $failTarget = $r->target;
}
check($failTarget === '/infantes/espera?id_espacio=1' && !empty($_SESSION['waitlist_error']), 'SMTP failure redirects back with waitlist_error');
check((int)$db->query("SELECT COUNT(*) FROM log_auditoria WHERE accion='Notificar Tutor por Correo'")->fetchColumn() === 0, 'failed delivery writes no audit');
unset($_SESSION['waitlist_error']);

// Successful send on tutor without saved email saves email and audits
$_POST = [
    'csrf' => csrfToken(),
    'id_tutor' => (string)$tutorNoEmailId,
    'id_infante' => '2',
    'id_espera' => '2',
    'destinatario' => 'mario.silva@example.test',
    'guardar_email' => '1',
    'asunto' => 'Lista de espera <Rayito>',
    'mensaje' => "Hola Mario.\nLugar #1 en espera.",
    'return_to' => '/infantes/espera',
];
$okTarget = null;
try {
    $controller->sendEmail($directorUser);
} catch (RedirectSentinel $r) {
    $okTarget = $r->target;
}
check($okTarget === '/infantes/espera' && str_contains($_SESSION['waitlist_success'] ?? '', 'mario.silva@example.test'), 'successful email send redirects with success message');
check(count($sentCalls) === 1 && $sentCalls[0]['to'] === 'mario.silva@example.test', 'sender called with recipient');
check(str_contains($sentCalls[0]['html'], 'Lista de espera &lt;Rayito&gt;') && !str_contains($sentCalls[0]['html'], '<Rayito>'), 'HTML email escapes dynamic content');
check($tutorEditing->find($tutorNoEmailId)['email'] === 'mario.silva@example.test', 'guardar_email persists newly entered email');
check((int)$db->query("SELECT COUNT(*) FROM log_auditoria WHERE accion='Notificar Tutor por Correo'")->fetchColumn() === 1, 'successful send writes audit');

// Open-redirect protection on return_to
$_POST['return_to'] = 'https://evil.example/phish';
$safeTarget = null;
try {
    $controller->sendEmail($directorUser);
} catch (RedirectSentinel $r) {
    $safeTarget = $r->target;
}
check($safeTarget === '/infantes/espera', 'sanitizes external return_to URL');

// 4. Views render WhatsApp and Email controls cleanly in waitlist and dossier
$error = '';
$success = '';
$aspirant = null;
$spaces = $db->query('SELECT id_espacio, nombre_espacio, cupo_disponible FROM espacio_formativo')->fetchAll();
$idEspacio = null;
ob_start();
require $root . '/views/infants/waitlist.php';
$waitHtml = ob_get_clean();
check(str_contains($waitHtml, 'https://wa.me/5493764551122?text=') && str_contains($waitHtml, 'btn-tutor-email'), 'waitlist view renders prefilled WhatsApp and email buttons on offers and queue');

$d = (new InfantMatriculation($db))->dossier(1, 1, 'SuperAdmin');
$userRole = 'SuperAdmin';
$canArchive = true;
ob_start();
require $root . '/views/infants/dossier.php';
$dossierHtml = ob_get_clean();
check(str_contains($dossierHtml, '/tutores/notificar-correo') && str_contains($dossierHtml, 'elena.nuevo@example.test'), 'dossier view renders tutor email and notification form');

// 5. FIFO vacancy email includes mailto Accept/Reject buttons + system /vacante/responder link
$fifoCalls = [];
$fifoNotifier = new TutorNotification($db, static function (string $to, string $subject, string $plain, string $html) use (&$fifoCalls): void {
    $fifoCalls[] = compact('to', 'subject', 'plain', 'html');
}, 'fundacion@example.test', 'http://localhost/SGIEL');
$fifoController = new TutorNotificationController($fifoNotifier);
$_POST = [
    'csrf' => csrfToken(),
    'id_tutor' => '1',
    'id_infante' => '1',
    'id_espera' => '1',
    'destinatario' => 'elena.nuevo@example.test',
    'asunto' => 'Confirmación de vacante en Sala Rayito — SGIEL',
    'mensaje' => 'Se liberó una vacante para Lucía Gómez.',
    'return_to' => '/infantes/espera',
];
try {
    $fifoController->sendEmail($directorUser);
} catch (RedirectSentinel) {}
check(count($fifoCalls) === 1, 'FIFO offer email dispatched');
$fifoHtml = $fifoCalls[0]['html'];
$fifoToken = (string)$db->query('SELECT token_confirmacion_tutor FROM lista_espera WHERE id_espera = 1')->fetchColumn();
check(preg_match('/^[a-f0-9]{32}$/', $fifoToken) === 1, 'non-hex legacy token replaced with 32-hex confirmation token');
check(
    str_contains($fifoHtml, 'mailto:fundacion%40example.test?subject=ACEPTO')
    && str_contains($fifoHtml, 'mailto:fundacion%40example.test?subject=RECHAZO')
    && str_contains($fifoHtml, 'Aceptar Vacante')
    && str_contains($fifoHtml, 'Rechazar Vacante')
    && str_contains($fifoHtml, 'http://localhost/SGIEL/vacante/responder?token=' . $fifoToken),
    'FIFO email contains mailto Accept/Reject buttons and system confirmation link'
);

// 6. Public /vacante/responder GET and POST (reject promotes #2; accept confirms #2)
$db->exec('UPDATE espacio_formativo SET cupo_disponible = 1 WHERE id_espacio = 1');
$infantCtrl = new InfantController(new InfantRegistry($db), $db);

$_GET = ['token' => $fifoToken];
ob_start();
$infantCtrl->vacancyTokenForm();
$tokenFormHtml = ob_get_clean();
check(str_contains($tokenFormHtml, 'Lucía') && str_contains($tokenFormHtml, 'Sala Rayito') && str_contains($tokenFormHtml, 'Aceptar y Confirmar Vacante'), 'GET /vacante/responder renders offer confirmation form');
check($db->query('SELECT estado_espera FROM lista_espera WHERE id_espera = 1')->fetchColumn() === 'Vacante Notificada', 'GET /vacante/responder does not mutate offer');

$_POST = ['csrf' => csrfToken(), 'token' => $fifoToken, 'decision' => 'rechazar'];
ob_start();
$infantCtrl->vacancyTokenSubmit();
$rejectHtml = ob_get_clean();
check(str_contains($rejectHtml, 'Vacante rechazada'), 'POST rechazar confirms rejection');
check($db->query('SELECT estado_espera FROM lista_espera WHERE id_espera = 1')->fetchColumn() === 'Rechazada', 'offer #1 marked Rechazada');
$promotedState = $db->query('SELECT estado_espera, token_confirmacion_tutor FROM lista_espera WHERE id_espera = 2')->fetch();
check($promotedState['estado_espera'] === 'Vacante Notificada' && preg_match('/^[a-f0-9]{32}$/', (string)$promotedState['token_confirmacion_tutor']) === 1, 'rejecting offer #1 promotes waitlist #2 with new token');

$_POST = ['csrf' => csrfToken(), 'token' => (string)$promotedState['token_confirmacion_tutor'], 'decision' => 'aceptar'];
ob_start();
$infantCtrl->vacancyTokenSubmit();
$acceptHtml = ob_get_clean();
check(str_contains($acceptHtml, '¡Vacante confirmada!') && $db->query('SELECT estado_espera FROM lista_espera WHERE id_espera = 2')->fetchColumn() === 'Confirmada', 'accepting promoted offer #2 confirms vacancy in system');

foreach ($messages as $m) {
    echo $m;
}
echo "CHECKS $n FAILURES 0\n";
