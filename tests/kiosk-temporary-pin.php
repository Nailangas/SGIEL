<?php
declare(strict_types=1);
ob_start(); // Keep CLI output from preventing HTTP status assertions.
require __DIR__ . '/../models/KioskAttendance.php';

// Workers use only the isolated SQLite fixture passed by the parent process.
if (($argv[1] ?? '') === '--race-worker') {
    ob_end_flush();
    $workerDb = new PDO('sqlite:' . $argv[2], null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
    $worker = new KioskAttendance($workerDb, static fn() => new DateTimeImmutable('2026-01-01 08:00:00'));
    fwrite(STDOUT, "READY\n"); fflush(STDOUT);
    $deadline = microtime(true) + 6;
    while (!is_file($argv[4]) && microtime(true) < $deadline) usleep(10000);
    if (!is_file($argv[4])) { fwrite(STDERR, "barrier failed\n"); exit(2); }
    try {
        $result = $argv[3] === 'qr' ? $worker->verifyAndConsumeQrToken(str_repeat('a', 64), 1000) : $worker->verifyAndConsumeCodeByDni('12345678', $argv[3] === 'wrong' ? '000000' : '123456', 1000);
        echo json_encode(['success' => $result['tipo']]) . "\n";
    } catch (DomainException $e) {
        echo json_encode(['rejected' => $e->getMessage()]) . "\n";
    } catch (Throwable $e) {
        fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "\n"); exit(1);
    }
    exit(0);
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, dni TEXT, nombre TEXT, apellido TEXT, funcion_operativa TEXT, activo INTEGER); CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, email TEXT, activo INTEGER); CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT); CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY, id_voluntario INTEGER, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, horas_trabajadas REAL, estado_jornada TEXT); CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT); INSERT INTO personal_voluntario VALUES (1, NULL, '12345678', 'Ana', 'Uno', '', 1), (2, NULL, '87654321', 'Eva', 'Dos', '', 1)");
$time = new DateTimeImmutable('2026-01-01 08:00:00');
$model = new KioskAttendance($db, static function () use (&$time) { return $time; });
$failed = 0; $passed = 0;
$check = static function (bool $condition, string $name) use (&$failed, &$passed): void { if ($condition) { $passed++; echo "PASS $name\n"; } else { $failed++; fwrite(STDERR, "FAIL $name\n"); } };
$token = str_repeat('a', 64);
$model->createVerificationToken(1, '123456', $token, 2000, 'email_code');
$check($model->inspectMagicToken($token, 1000) === null, 'email token unavailable on mobile');
try { $model->confirmMobilePunch($token, 1000); $check(false, 'mobile denied'); } catch (DomainException $e) { $check($e->getMessage() === 'El enlace de confirmación expiró, ya fue utilizado o es inválido.', 'mobile denied'); }
$check((int)$db->query('SELECT COUNT(*) FROM jornada')->fetchColumn() === 0, 'mobile creates no attendance');
try { $p = $model->verifyAndConsumeCodeByDni('12345678', '123456', 1000); $check($p['tipo'] === 'ENTRADA', 'PIN entry'); } catch (Throwable $e) { $check(false, 'PIN entry: '.$e->getMessage()); }
$time = $time->modify('+1 hour');
$model->createVerificationToken(1, '654321', str_repeat('b', 64), 2000, 'email_code');
try { $p = $model->verifyAndConsumeQrToken('SGIEL-QR:'.str_repeat('b', 64), 1000); $check($p['tipo'] === 'SALIDA', 'QR exit'); } catch (Throwable $e) { $check(false, 'QR exit: '.$e->getMessage()); }
$model->createVerificationToken(1, '111111', str_repeat('c', 64), 2000, 'email_code');
try { $model->verifyAndConsumeCodeByDni('12345678', '111111', 1000); $check(false, 'closed day rejected'); } catch (DomainException $e) { $check($e->getMessage() === 'Su jornada ya está cerrada.', 'closed day rejected'); }
$check($db->query('SELECT used_at FROM fichaje_verificacion_token ORDER BY id_token DESC LIMIT 1')->fetchColumn() === null, 'failed punch rolls back token');
// Expiration is exclusive and failed attempts are durable.
$model->createVerificationToken(2, '333333', str_repeat('f', 64), 1000, 'email_code');
try { $model->verifyAndConsumeCodeByDni('87654321', '333333', 1000); $check(false, 'PIN expiry boundary'); } catch (DomainException $e) { $check($e->getMessage() === 'El código venció. Solicitá un nuevo código para fichar.', 'PIN expiry boundary'); }
$model->createVerificationToken(2, '333333', str_repeat('9', 64), 1000, 'email_code');
try { $model->verifyAndConsumeQrToken(str_repeat('9', 64), 1000); $check(false, 'QR expiry boundary'); } catch (DomainException $e) { $check($e->getMessage() === 'El QR temporal venció. Solicitá uno nuevo o pedí respaldo a Dirección.', 'QR expiry boundary'); }
$model->createVerificationToken(2, '333333', str_repeat('8', 64), 2000, 'email_code');
for ($i = 1; $i <= 5; $i++) {
    try { $model->verifyAndConsumeCodeByDni('87654321', '000000', 1000); $check(false, "attempt $i rejected"); } catch (DomainException $e) { $expected = $i === 5 ? 'Superaste el límite de intentos. Solicitá un nuevo código.' : 'Código incorrecto. Intentos restantes: ' . (5 - $i) . '.'; $check($e->getMessage() === $expected, "attempt $i rejected"); }
}
$state = $db->query('SELECT attempts, used_at FROM fichaje_verificacion_token ORDER BY id_token DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$check((int)$state['attempts'] === 5 && (int)$state['used_at'] === 1000, 'attempt limit persists and revokes');
// A failed QR punch must leave its token reusable, just like the PIN path.
$model->createVerificationToken(1, '222222', str_repeat('d', 64), 2000, 'email_code');
try { $model->verifyAndConsumeQrToken('SGIEL-QR:'.str_repeat('d', 64), 1000); $check(false, 'failed QR punch rejected'); } catch (DomainException $e) { $check($e->getMessage() === 'Su jornada ya está cerrada.', 'failed QR punch rejected'); }
$check($db->query('SELECT used_at FROM fichaje_verificacion_token ORDER BY id_token DESC LIMIT 1')->fetchColumn() === null, 'failed QR punch rolls back token');

// A failure of the credential-specific audit must roll back both punch and consumption.
foreach (['pin', 'qr'] as $mode) {
    $magic = $mode === 'pin' ? str_repeat('6', 64) : str_repeat('7', 64);
    $model->createVerificationToken(2, '444444', $magic, 2000, 'email_code');
    $db->exec("CREATE TRIGGER reject_temporal_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion IN ('Fichaje con Codigo Temporal', 'Fichaje con QR Temporal') BEGIN SELECT RAISE(ABORT, 'audit failure'); END");
    $beforePunches = (int)$db->query('SELECT COUNT(*) FROM jornada')->fetchColumn();
    try { if ($mode === 'pin') $model->verifyAndConsumeCodeByDni('87654321', '444444', 1000); else $model->verifyAndConsumeQrToken($magic, 1000); $check(false, "$mode audit failure rollback"); }
    catch (PDOException $e) { $state = $db->query('SELECT used_at, attempts FROM fichaje_verificacion_token ORDER BY id_token DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC); $check(str_contains($e->getMessage(), 'audit failure') && $state['used_at'] === null && (int)$state['attempts'] === 0 && (int)$db->query('SELECT COUNT(*) FROM jornada')->fetchColumn() === $beforePunches, "$mode audit failure rollback"); }
    $db->exec('DROP TRIGGER reject_temporal_audit');
}

require_once __DIR__ . '/../models/KioskTerminal.php';
require_once __DIR__ . '/../models/DirectorPolicy.php';
require_once __DIR__ . '/../services/MailTransport.php';
require_once __DIR__ . '/../controllers/KioskController.php';
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirectTo(string $path): never { throw new RuntimeException('REDIRECT:' . $path); }
function renderView(string $view, array $data = []): void { $GLOBALS['rendered'] = [$view, $data]; }
function validCsrf(): bool { return true; }
function destroyWebSession(): void { $_SESSION = []; }

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER, username TEXT, email TEXT);
CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, dni TEXT, nombre TEXT, apellido TEXT, funcion_operativa TEXT, pin_fichaje TEXT, activo INTEGER);
CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY, id_voluntario INTEGER, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, horas_trabajadas REAL, estado_jornada TEXT);
CREATE TABLE dispositivo_fichaje (id_dispositivo INTEGER PRIMARY KEY, id_usuario INTEGER, token_hash TEXT, creado_en TEXT, vence_en INTEGER, revocado_en INTEGER);
CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
INSERT INTO rol VALUES (1, 'Auxiliar de Sala');
INSERT INTO usuario VALUES (1, 1, 1, '', 0, 'ana', 'ana@example.org'), (2, 1, 1, '', 0, 'eva', 'eva@example.org');
INSERT INTO personal_voluntario VALUES (1, 1, '12345678', 'Ana', 'Uno', '', '', 1), (2, 2, '87654321', 'Eva', 'Dos', '', '', 1)");
$rawTerminal = str_repeat('e', 64);
$db->prepare('INSERT INTO dispositivo_fichaje VALUES (1, 1, ?, ?, ?, NULL)')->execute([hash('sha256', $rawTerminal), '', time() + 86400]);
$_COOKIE['SGIEL_KIOSK'] = $rawTerminal;
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['HTTP_ACCEPT'] = '';
$messages = []; $throwMail = false;
$mail = new MailTransport(['enabled' => true, 'local' => false, 'host' => 'smtp.example.org', 'port' => 587, 'encryption' => 'starttls', 'username' => 'noreply@example.org', 'password' => 'test', 'from_address' => 'noreply@example.org', 'from_name' => 'SGIEL'], static function () use (&$messages, &$throwMail): object {
    return new class($messages, $throwMail) {
        public const ENCRYPTION_STARTTLS = 'tls'; public const ENCRYPTION_SMTPS = 'ssl';
        public string $Host = '', $Username = '', $Password = '', $SMTPSecure = '', $CharSet = '', $Subject = '', $Body = '', $AltBody = '';
        public int $Port = 587, $Timeout = 15, $SMTPDebug = 0; public bool $SMTPAuth = true, $SMTPAutoTLS = true;
        private array $messages; private bool $throwMail;
        public function __construct(array &$messages, bool &$throwMail) { $this->messages = &$messages; $this->throwMail = &$throwMail; }
        public function isSMTP(): void {} public function getSMTPInstance(): object { return new class { public int $Timelimit = 30; }; }
        public function setFrom(string $a, string $n): bool { return true; } public function addAddress(string $a): bool { return true; }
        public function isHTML(bool $b): void {}
        public function send(): bool { if ($this->throwMail) throw new RuntimeException('simulated SMTP failure'); $this->messages[] = [$this->Body, $this->AltBody]; return true; }
    };
});
$now = 1796090000; $time = new DateTimeImmutable('2026-12-01 08:00:00');
$model = new KioskAttendance($db, static function () use (&$time) { return $time; });
$controller = new KioskController($model, new KioskTerminal($db), new DirectorPolicy($db), static fn() => $mail, static function () use (&$now): int { return $now; });
$invoke = static function (string $method, array $post) use ($controller): string {
    $_SESSION = []; $_POST = $post; http_response_code(200);
    ob_start();
    try { $controller->$method(); $result = 'RETURN'; } catch (RuntimeException $e) { $result = $e->getMessage(); }
    $output = ob_get_clean();
    return $result . ($output !== '' ? ':' . $output : '');
};
$rows = static fn(): array => $db->query('SELECT * FROM jornada ORDER BY id_jornada')->fetchAll(PDO::FETCH_ASSOC);
$latest = static fn(): array => $db->query('SELECT * FROM fichaje_verificacion_token ORDER BY id_token DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$request = static function () use ($invoke, &$messages, $check): array {
    $before = count($messages);
    $redirect = $invoke('requestEmailCode', ['dni' => '12345678']);
    $check($redirect === 'REDIRECT:/fichaje?modo=codigo' && ($_SESSION['kiosk_code_dni'] ?? '') === '12345678' && ($_SESSION['kiosk_notice'] ?? '') === 'Enviamos tu PIN temporal (válido por 10 min) a an***@example.org. Ingresá el PIN abajo.', 'request redirect and notice');
    $text = $messages[$before][1] ?? ''; $html = $messages[$before][0] ?? '';
    preg_match('/PIN temporal: ([0-9]{6})/', $text, $pin);
    $check(count($messages) === $before + 1 && isset($pin[1]) && !preg_match('/QR|camera|cámara/i', $text . $html), 'mail contains PIN only');
    $check(!str_contains($text . $html, 'confirmar-celular') && !str_contains($text . $html, 'Sí, soy yo') && !str_contains($html, '<a '), 'mail has no mobile confirmation link');
    return [$pin[1] ?? ''];
};
[$pin] = $request();
$before = $rows(); $tokenBefore = $latest();
$invoke('mobileConfirmPost', ['token' => str_repeat('a', 24)]);
$check(($GLOBALS['rendered'][0] ?? '') === 'kiosk/confirm_mobile' && ($GLOBALS['rendered'][1]['error'] ?? '') === 'El enlace de confirmación expiró, ya fue utilizado o es inválido.' && ($GLOBALS['rendered'][1]['result'] ?? null) === null && $rows() === $before && $latest() === $tokenBefore, 'mobile POST denies email token without changes');
$redirect = $invoke('punchWithCode', ['dni' => '87654321', 'otp_code' => $pin]);
$check($redirect === 'REDIRECT:/fichaje?modo=codigo' && ($_SESSION['kiosk_error'] ?? '') === 'No hay un código activo para ese DNI. Solicitá uno nuevo o consultá con Dirección.' && $rows() === $before && $latest() === $tokenBefore, 'wrong DNI denied without changes');
$wrong = $pin === '000000' ? '000001' : '000000';
$redirect = $invoke('punchWithCode', ['dni' => '12345678', 'otp_code' => $wrong]);
$check($redirect === 'REDIRECT:/fichaje?modo=codigo' && ($_SESSION['kiosk_error'] ?? '') === 'Código incorrecto. Intentos restantes: 4.' && $rows() === $before && (int)$latest()['attempts'] === 1 && $latest()['used_at'] === null, 'wrong PIN increments attempts without punching');
$redirect = $invoke('punchWithCode', ['dni' => '12345678', 'otp_code' => $pin]);
$check($redirect === 'REDIRECT:/fichaje' && ($_SESSION['kiosk_message']['tipo'] ?? '') === 'ENTRADA' && count($rows()) === 1 && $rows()[0]['estado_jornada'] === 'Abierta' && $latest()['used_at'] !== null, 'captured PIN records entry');
$before = $rows(); $tokenBefore = $latest();
$redirect = $invoke('punchWithCode', ['dni' => '12345678', 'otp_code' => $pin]);
$check($redirect === 'REDIRECT:/fichaje?modo=codigo' && ($_SESSION['kiosk_error'] ?? '') === 'No hay un código activo para ese DNI. Solicitá uno nuevo o consultá con Dirección.' && $rows() === $before && $latest() === $tokenBefore, 'PIN replay denied without changes');
$time = $time->modify('+1 hour');
[$pin2] = $request();
$routes = require dirname(__DIR__) . '/config/routes.php';
$before = $rows(); $tokenBefore = $latest();
$check(!isset($routes['/fichaje/fichar-qr']) && $rows() === $before && $latest() === $tokenBefore, 'QR route unavailable without punching');
$redirect = $invoke('punchWithCode', ['dni' => '12345678', 'otp_code' => $pin2]);
$check($redirect === 'REDIRECT:/fichaje' && ($_SESSION['kiosk_message']['tipo'] ?? '') === 'SALIDA' && count($rows()) === 1 && $rows()[0]['estado_jornada'] === 'Cerrada' && $latest()['used_at'] !== null, 'fresh PIN records exit');
[$pin3] = $request(); $now += 3601; $before = $rows();
$redirect = $invoke('punchWithCode', ['dni' => '12345678', 'otp_code' => $pin3]);
$check($redirect === 'REDIRECT:/fichaje?modo=codigo' && ($_SESSION['kiosk_error'] ?? '') === 'El código venció. Solicitá un nuevo código para fichar.' && $rows() === $before && $latest()['used_at'] !== null && (int)$latest()['attempts'] === 0, 'expired PIN denied and revoked without punching');
$beforeCount = (int)$db->query('SELECT COUNT(*) FROM fichaje_verificacion_token')->fetchColumn();
unset($_COOKIE['SGIEL_KIOSK']);
$redirect = $invoke('requestEmailCode', ['dni' => '12345678']);
$check($redirect === 'RETURN:Terminal no habilitada.' && http_response_code() === 403 && (int)$db->query('SELECT COUNT(*) FROM fichaje_verificacion_token')->fetchColumn() === $beforeCount && $rows() === $before, 'unauthorized terminal denied without changes');
$_COOKIE['SGIEL_KIOSK'] = $rawTerminal; $throwMail = true;
$redirect = $invoke('requestEmailCode', ['dni' => '12345678']);
$check($redirect === 'REDIRECT:/fichaje?modo=codigo' && ($_SESSION['kiosk_error'] ?? '') === 'No se pudo enviar el correo en este momento. Podés pedir un respaldo temporal a Dirección.' && (int)$db->query('SELECT COUNT(*) FROM fichaje_verificacion_token')->fetchColumn() === $beforeCount + 1 && $latest()['used_at'] !== null && (int)$latest()['attempts'] === 0 && $rows() === $before, 'SMTP exception revokes new token without punching');

// Exercise the real front controller and route table in an isolated server. A fail-closed
// bootstrap stub prevents any accidental connection to production if the route returns.
$httpDir = sys_get_temp_dir() . '/sgiel-pin-http-' . bin2hex(random_bytes(6));
$server = null; $pipes = [];
try {
    mkdir($httpDir, 0700); mkdir($httpDir . '/config', 0700);
    copy(dirname(__DIR__) . '/index.php', $httpDir . '/index.php');
    copy(dirname(__DIR__) . '/config/routes.php', $httpDir . '/config/routes.php');
    file_put_contents($httpDir . '/config/bootstrap.php', "<?php throw new RuntimeException('isolated bootstrap');");
    $fixture = new PDO('sqlite:' . $httpDir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $fixture->exec("CREATE TABLE jornada (id INTEGER PRIMARY KEY); CREATE TABLE fichaje_verificacion_token (id INTEGER PRIMARY KEY, attempts INTEGER, used_at INTEGER); CREATE TABLE log_auditoria (id INTEGER PRIMARY KEY); INSERT INTO fichaje_verificacion_token VALUES (1, 0, NULL)");
    $snapshot = static function () use ($fixture): array {
        $result = [];
        foreach (['jornada', 'fichaje_verificacion_token', 'log_auditoria'] as $table) $result[$table] = $fixture->query('SELECT * FROM ' . $table . ' ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    };
    $beforeHttp = $snapshot();
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) throw new RuntimeException($error);
    $address = stream_socket_get_name($socket, false); fclose($socket);
    $port = (int)substr(strrchr($address, ':'), 1);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, $httpDir . '/index.php'], [0 => ['pipe','r'], 1 => ['file',$httpDir . '/server.out','a'], 2 => ['file',$httpDir . '/server.err','a']], $pipes, $httpDir);
    if (!is_resource($server)) throw new RuntimeException('server failed');
    $ready = false;
    for ($i = 0; $i < 50; $i++) { $s = @fsockopen('127.0.0.1', $port, $e, $m, 0.05); if ($s) { fclose($s); $ready = true; break; } usleep(20000); }
    if (!$ready) throw new RuntimeException('server not ready');
    $ch = curl_init('http://127.0.0.1:' . $port . '/fichaje/fichar-qr');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['qr_payload' => 'SGIEL-QR:' . str_repeat('a', 64)]), CURLOPT_HTTPHEADER => ['Cookie: SGIEL_KIOSK=' . str_repeat('c', 64)], CURLOPT_TIMEOUT => 3]);
    $body = curl_exec($ch); $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $error = curl_error($ch);
    $check($body === 'Página no encontrada.' && $status === 404 && $error === '' && $snapshot() === $beforeHttp, 'real front controller rejects QR POST HTTP404 with attendance, token and audit unchanged');
} catch (Throwable $e) {
    $check(false, 'isolated QR HTTP fixture: ' . $e->getMessage());
} finally {
    if (is_resource($server)) { proc_terminate($server); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($server); }
    unset($snapshot); $fixture = null;
    foreach (['config/routes.php', 'config/bootstrap.php', 'index.php', 'fixture.sqlite', 'server.out', 'server.err'] as $file) if (is_file($httpDir . '/' . $file)) unlink($httpDir . '/' . $file);
    if (is_dir($httpDir . '/config')) rmdir($httpDir . '/config');
    if (is_dir($httpDir)) rmdir($httpDir);
}

// Separate processes, separate connections and a common start barrier exercise actual contention.
$raceDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sgiel-race-' . bin2hex(random_bytes(8));
$children = []; $raceDb = null;
try {
    if (!mkdir($raceDir, 0700)) throw new RuntimeException('cannot create race directory');
    $racePath = $raceDir . DIRECTORY_SEPARATOR . 'fixture.sqlite';
    $raceDb = new PDO('sqlite:' . $racePath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
    $raceDb->exec("CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, dni TEXT, nombre TEXT, apellido TEXT, funcion_operativa TEXT, activo INTEGER); CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, email TEXT, activo INTEGER); CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT); CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY, id_voluntario INTEGER, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, horas_trabajadas REAL, estado_jornada TEXT); CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT); INSERT INTO personal_voluntario VALUES (1, NULL, '12345678', 'Test', 'User', '', 1)");
    $raceModel = new KioskAttendance($raceDb, static fn() => new DateTimeImmutable('2026-01-01 08:00:00'));
    $runRace = static function (array $modes) use ($racePath, &$children): array {
        $children = []; $deadline = microtime(true) + 8;
        $barrier = $racePath . '.go';
        if (is_file($barrier)) unlink($barrier);
        foreach ($modes as $index => $mode) {
            $out = $racePath . ".out$index"; $err = $racePath . ".err$index";
            $pipes = [];
            $process = proc_open([PHP_BINARY, __FILE__, '--race-worker', $racePath, $mode, $barrier], [0 => ['pipe', 'r'], 1 => ['file', $out, 'w'], 2 => ['file', $err, 'w']], $pipes);
            if (!is_resource($process)) throw new RuntimeException('cannot start worker');
            fclose($pipes[0]);
            $children[] = ['process' => $process, 'out' => $out, 'err' => $err, 'exit' => null];
        }
        $released = false;
        while (microtime(true) < $deadline) {
            foreach ($children as &$child) {
                if ($child['exit'] === null) { $status = proc_get_status($child['process']); if (!$status['running']) $child['exit'] = $status['exitcode']; }
            }
            unset($child);
            if (!$released && count(array_filter($children, static fn($c) => is_file($c['out']) && str_contains(file_get_contents($c['out']), "READY\n"))) === count($children)) {
                file_put_contents($barrier, 'go'); $released = true;
            }
            if (count(array_filter($children, static fn($c) => $c['exit'] !== null)) === count($children)) break;
            usleep(10000);
        }
        $results = [];
        foreach ($children as &$child) {
            if ($child['exit'] === null) proc_terminate($child['process']);
            $closed = proc_close($child['process']);
            $results[] = ['exit' => $child['exit'] ?? $closed, 'out' => file_get_contents($child['out']), 'err' => file_get_contents($child['err']) . ($child['exit'] === null ? ' worker timeout' : '')];
        }
        unset($child); $children = [];
        return $results;
    };
    $raceModel->createVerificationToken(1, '123456', str_repeat('a', 64), 2000, 'email_code');
    $results = $runRace(['pin', 'qr']);
    $decoded = array_map(static fn($r) => json_decode(trim(str_replace("READY\n", '', $r['out'])), true), $results);
    $okWorkers = count(array_filter($results, static fn($r) => $r['exit'] === 0 && $r['err'] === '')) === 2;
    $success = count(array_filter($decoded, static fn($r) => ($r['success'] ?? '') === 'ENTRADA'));
    $rejected = count(array_filter($decoded, static fn($r) => isset($r['rejected'])));
    $state = $raceDb->query('SELECT used_at, attempts FROM fichaje_verificacion_token')->fetch(PDO::FETCH_ASSOC);
    $jornada = $raceDb->query('SELECT * FROM jornada')->fetchAll(PDO::FETCH_ASSOC);
    $audits = (int)$raceDb->query("SELECT COUNT(*) FROM log_auditoria WHERE accion IN ('Fichaje con Codigo Temporal', 'Fichaje con QR Temporal')")->fetchColumn();
    $check($okWorkers && $success === 1 && $rejected === 1 && count($jornada) === 1 && $jornada[0]['hora_salida'] === null && $jornada[0]['estado_jornada'] === 'Abierta' && (int)$state['used_at'] === 1000 && (int)$state['attempts'] === 0 && $audits === 1, 'concurrent PIN and QR consume once: ' . json_encode($results));
    $raceModel->createVerificationToken(1, '123456', str_repeat('b', 64), 2000, 'email_code');
    $results = $runRace(['wrong', 'wrong']);
    $decoded = array_map(static fn($r) => json_decode(trim(str_replace("READY\n", '', $r['out'])), true), $results);
    $messages = array_column($decoded, 'rejected'); sort($messages);
    $state = $raceDb->query('SELECT attempts, used_at FROM fichaje_verificacion_token ORDER BY id_token DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    $check(count(array_filter($results, static fn($r) => $r['exit'] === 0 && $r['err'] === '')) === 2 && $messages === ['Código incorrecto. Intentos restantes: 3.', 'Código incorrecto. Intentos restantes: 4.'] && (int)$state['attempts'] === 2 && $state['used_at'] === null && (int)$raceDb->query('SELECT COUNT(*) FROM jornada')->fetchColumn() === 1 && (int)$raceDb->query("SELECT COUNT(*) FROM log_auditoria WHERE accion IN ('Fichaje con Codigo Temporal', 'Fichaje con QR Temporal')")->fetchColumn() === 1, 'concurrent incorrect PIN attempts persist: ' . json_encode($results));
} catch (Throwable $e) {
    $check(false, 'concurrency fixture: ' . $e->getMessage());
} finally {
    foreach ($children as $child) {
        proc_terminate($child['process']);
        proc_close($child['process']);
    }
    unset($raceModel); $raceDb = null;
    if (is_dir($raceDir)) {
        foreach (scandir($raceDir) as $entry) if ($entry !== '.' && $entry !== '..') unlink($raceDir . DIRECTORY_SEPARATOR . $entry);
        rmdir($raceDir);
    }
}

echo 'CHECKS '.($passed+$failed)." FAILURES $failed\n"; exit($failed ? 1 : 0);
