<?php
declare(strict_types=1);
/**
 * Isolated verification of Kiosk anti-spoofing 4-minute email OTP challenge,
 * strict server-side expiration, audit logging, and Auxiliar RBAC session continuity.
 */

$root = dirname(__DIR__);
require_once $root . '/models/KioskAttendance.php';
require_once $root . '/models/KioskTerminal.php';
require_once $root . '/models/DirectorPolicy.php';
require_once $root . '/services/MailTransport.php';
require_once $root . '/controllers/KioskController.php';

function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirectTo(string $path): never { throw new RuntimeException('REDIRECT:' . $path); }
function renderView(string $view, array $data = []): void { echo "VIEW:$view"; }
function destroyWebSession(): void { $_SESSION = []; }
function validCsrf(): bool { return true; }

$passed = 0;
$failed = 0;
$check = static function (bool $ok, string $label): void {
    global $passed, $failed;
    if ($ok) { $passed++; echo "PASS $label\n"; }
    else { $failed++; fwrite(STDERR, "FAIL $label\n"); }
};

$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sgiel-kiosk-otp-' . bin2hex(random_bytes(5));
mkdir($dir, 0700, true);

try {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("
        CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
        INSERT INTO rol VALUES (1, 'SuperAdmin'), (2, 'Auxiliar de Sala');
        CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER, username TEXT, email TEXT);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, dni TEXT, nombre TEXT, apellido TEXT, funcion_operativa TEXT, pin_fichaje TEXT, activo INTEGER);
        CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY AUTOINCREMENT, id_voluntario INTEGER, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, horas_trabajadas REAL, estado_jornada TEXT);
        CREATE TABLE dispositivo_fichaje (id_dispositivo INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, token_hash TEXT, creado_en TEXT, vence_en TEXT, revocado_en TEXT);
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
    ");
    $pinHash = password_hash('4829', PASSWORD_BCRYPT);
    $webHash = password_hash('Web-Pass-123!', PASSWORD_BCRYPT);
    $db->prepare('INSERT INTO usuario VALUES (?, ?, 1, ?, 0, ?, ?)')->execute([1, 1, $webHash, 'dir', 'dir@institucion.org']);
    $db->prepare('INSERT INTO usuario VALUES (?, ?, 1, ?, 0, ?, ?)')->execute([2, 2, $webHash, 'aux', 'aux@institucion.org']);
    $db->prepare('INSERT INTO personal_voluntario VALUES (?, ?, ?, ?, ?, ?, ?, 1)')->execute([1, 1, '20111222', 'Laura', 'Dir', 'Directora', $pinHash]);
    $db->prepare('INSERT INTO personal_voluntario VALUES (?, ?, ?, ?, ?, ?, ?, 1)')->execute([2, 2, '30222333', 'Sofia', 'Aux', 'Auxiliar de Sala', $pinHash]);

    $rawToken = bin2hex(random_bytes(32));
    $db->prepare('INSERT INTO dispositivo_fichaje (id_usuario, token_hash, creado_en, vence_en, revocado_en) VALUES (1, ?, ?, ?, NULL)')
        ->execute([hash('sha256', $rawToken), '2026-12-01 08:00:00', '2099-12-31 23:59:59']);
    $_COOKIE['SGIEL_KIOSK'] = $rawToken;
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    $_SERVER['HTTP_HOST'] = '127.0.0.1';

    $sentCodes = [];
    $fakeMailer = new MailTransport([
        'enabled' => true,
        'local' => false,
        'host' => 'smtp.institucion.org',
        'port' => 587,
        'encryption' => 'starttls',
        'username' => 'noreply@institucion.org',
        'password' => 'secret',
        'from_address' => 'noreply@institucion.org',
        'from_name' => 'SGIEL',
    ], static function () use (&$sentCodes): object {
        return new class($sentCodes) {
            public const ENCRYPTION_STARTTLS = 'tls';
            public const ENCRYPTION_SMTPS = 'ssl';
            public string $Host = '';
            public int $Port = 587;
            public bool $SMTPAuth = true;
            public bool $SMTPAutoTLS = true;
            public string $Username = '';
            public string $Password = '';
            public string $SMTPSecure = '';
            public int $Timeout = 15;
            public int $SMTPDebug = 0;
            public string $CharSet = 'UTF-8';
            public string $Subject = '';
            public string $Body = '';
            public string $AltBody = '';
            private array $log;
            public function __construct(array &$log) { $this->log = &$log; }
            public function isSMTP(): void {}
            public function getSMTPInstance(): object { return new class { public int $Timelimit = 30; }; }
            public function setFrom(string $a, string $n): bool { return true; }
            public function addAddress(string $a): bool { return true; }
            public function isHTML(bool $b): void {}
            public function send(): bool {
                if (preg_match('/\b([0-9]{6})\b/', $this->AltBody, $m)) {
                    $this->log[] = $m[1];
                }
                return true;
            }
        };
    });

    $now = 1796090000;
    $clock = static function () use (&$now): int { return $now; };
    $model = new KioskAttendance($db);
    $controller = new KioskController($model, new KioskTerminal($db), new DirectorPolicy($db), static fn() => $fakeMailer, $clock);

    // 1. Expired challenge test (241 seconds > 240s window)
    $_SESSION = [];
    $_POST = ['dni' => '30222333', 'pin' => '4829', 'verify_email' => 'on', 'open_aux_session' => 'on'];
    try { $controller->punch(); } catch (RuntimeException $e) { $check($e->getMessage() === 'REDIRECT:/fichaje', 'challenge requested redirects to /fichaje'); }
    $check(count($sentCodes) === 1 && isset($_SESSION['kiosk_pending_verification']), '6-digit OTP sent and pending challenge stored');
    $check((int)$db->query("SELECT COUNT(*) FROM jornada")->fetchColumn() === 0, 'no jornada punched before OTP confirmation');

    $now += 241;
    $_POST = ['kiosk_csrf' => $_SESSION['kiosk_pending_verification']['csrf'], 'otp_code' => $sentCodes[0]];
    try { $controller->verifyEmailChallenge(); } catch (RuntimeException $e) { $check($e->getMessage() === 'REDIRECT:/fichaje', 'expired OTP redirects to /fichaje'); }
    $check(!isset($_SESSION['kiosk_pending_verification']) && !isset($_SESSION['user_id']), 'expired OTP clears challenge and does not open session');
    $check((int)$db->query("SELECT COUNT(*) FROM jornada")->fetchColumn() === 0, 'expired OTP does not record jornada');
    $check((int)$db->query("SELECT COUNT(*) FROM log_auditoria WHERE accion = 'Fichaje Verificacion Expirada'")->fetchColumn() === 1, 'expired OTP logged in log_auditoria');

    // 2. Valid challenge within 4-minute window + Auxiliar direct login
    $_SESSION = [];
    $_POST = ['dni' => '30222333', 'pin' => '4829', 'verify_email' => 'on', 'open_aux_session' => 'on'];
    try { $controller->punch(); } catch (RuntimeException) {}
    $now += 120; // 2 minutes elapsed (< 4 minutes)
    $_POST = ['kiosk_csrf' => $_SESSION['kiosk_pending_verification']['csrf'], 'otp_code' => $sentCodes[1]];
    try { $controller->verifyEmailChallenge(); } catch (RuntimeException $e) {
        $check($e->getMessage() === 'REDIRECT:/', 'valid Auxiliar OTP punches and redirects to dashboard /');
    }
    $check(($_SESSION['user_id'] ?? null) === 2, 'Auxiliar session opened safely after OTP');
    $check((int)$db->query("SELECT COUNT(*) FROM jornada WHERE id_voluntario = 2 AND estado_jornada = 'Abierta'")->fetchColumn() === 1, 'jornada Abierta recorded');
    $check((int)$db->query("SELECT COUNT(*) FROM log_auditoria WHERE accion = 'Inicio de Sesion desde Terminal'")->fetchColumn() === 1, 'terminal login logged in log_auditoria');

    // 3. Directora (SuperAdmin) must NOT get auto web session from shared kiosk
    $_SESSION = [];
    $_POST = ['dni' => '20111222', 'pin' => '4829', 'verify_email' => 'on', 'open_aux_session' => 'on'];
    try { $controller->punch(); } catch (RuntimeException) {}
    $_POST = ['kiosk_csrf' => $_SESSION['kiosk_pending_verification']['csrf'], 'otp_code' => $sentCodes[2]];
    try { $controller->verifyEmailChallenge(); } catch (RuntimeException $e) {
        $check($e->getMessage() === 'REDIRECT:/fichaje', 'SuperAdmin OTP punches but stays at /fichaje (no admin session from kiosk)');
    }
    $check(!isset($_SESSION['user_id']), 'SuperAdmin web session NOT opened from shared kiosk');
} finally {
    if (is_dir($dir)) @rmdir($dir);
}

echo "CHECKS " . ($passed + $failed) . " FAILURES $failed\n";
exit($failed > 0 ? 1 : 0);
