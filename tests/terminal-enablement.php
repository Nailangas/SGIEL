<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/ParametroSistema.php';
require dirname(__DIR__) . '/models/KioskTerminal.php';
define('BASE_PATH', '');
$bootstrap = file_get_contents(dirname(__DIR__) . '/config/bootstrap.php');
if (!preg_match('/function isHttpsRequest\(\): bool\s*\{.*?\n\}/s', $bootstrap, $helper)) throw new RuntimeException('HTTPS helper missing');
eval($helper[0]);
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'retention-flatness-justifier.ngrok-free.dev';
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
if (!isHttpsRequest()) throw new RuntimeException('ngrok HTTPS through loopback must be trusted');
unset($_SERVER['HTTP_X_FORWARDED_PROTO']);
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/kiosk-fixture.sql'));
$terminal = new KioskTerminal($db);
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'localhost';
$_COOKIE[KioskTerminal::COOKIE] = str_repeat('a', 64);
$db->prepare('INSERT INTO dispositivo_fichaje (id_usuario,token_hash,vence_en) VALUES (1,?,?)')->execute([hash('sha256', $_COOKIE[KioskTerminal::COOKIE]), time()+3600]);
$checks = 0;
function verify(bool $ok, string $message): void { global $checks; if (!$ok) throw new RuntimeException($message); $checks++; }
verify($terminal->valid(), 'existing token valid before rotation');
$terminal->enable(1);
verify(!$terminal->valid(), 'rotation must invalidate the previous token');
verify((int)$db->query('SELECT COUNT(*) FROM dispositivo_fichaje WHERE revocado_en IS NULL')->fetchColumn() === 1, 'exactly one unrevoked token');
$before = $db->query('SELECT * FROM dispositivo_fichaje ORDER BY id_dispositivo')->fetchAll(PDO::FETCH_ASSOC);
$db->exec("CREATE TRIGGER reject_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT, 'audit failed'); END");
try { $terminal->enable(1); throw new RuntimeException('audit failure not propagated'); } catch (PDOException $expected) {}
verify($before === $db->query('SELECT * FROM dispositivo_fichaje ORDER BY id_dispositivo')->fetchAll(PDO::FETCH_ASSOC), 'audit failure must roll back rotation');
foreach ([['localhost', '127.0.0.1', true], ['sgiel.test:80', '::1', true], ['[::1]', '::1', true], ['evil.test', '127.0.0.1', false], ['localhost', '192.0.2.1', false]] as [$host, $remote, $allowed]) {
    $_SERVER['HTTP_HOST'] = $host; $_SERVER['REMOTE_ADDR'] = $remote;
    verify($terminal->transportAllowed() === $allowed, 'transport matrix ' . $host . ' ' . $remote);
}
foreach ([
    ['retention-flatness-justifier.ngrok-free.dev', '127.0.0.1', 'https', true],
    ['example.ngrok.io:443', '::1', 'https', true],
    ['example.ngrok.app', '::ffff:127.0.0.1', 'https', true],
    ['example.ngrok-free.dev.attacker.test', '127.0.0.1', 'https', false],
    ['example.ngrok-free.dev', '192.0.2.1', 'https', false],
    ['example.ngrok-free.dev', '127.0.0.1', 'http', false],
    ['example.ngrok-free.dev', '127.0.0.1', 'https,http', false],
] as [$host, $remote, $proto, $allowed]) {
    $_SERVER['HTTP_HOST'] = $host; $_SERVER['REMOTE_ADDR'] = $remote; $_SERVER['HTTP_X_FORWARDED_PROTO'] = $proto;
    verify(isHttpsRequest() === $allowed && $terminal->transportAllowed() === $allowed, 'proxy HTTPS matrix ' . $host . ' ' . $remote . ' ' . $proto);
}
unset($_SERVER['HTTP_X_FORWARDED_PROTO']);
$_SERVER['HTTPS'] = 'on'; verify(isHttpsRequest() && $terminal->transportAllowed(), 'native HTTPS remains allowed');
echo "PASS $checks checks\n";
