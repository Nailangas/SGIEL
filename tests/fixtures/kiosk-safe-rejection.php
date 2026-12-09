<?php
declare(strict_types=1);
// Subprocess dispatch of the real public controller; all mutable state is owned by the runner.
$root = dirname(__DIR__, 2);
$tmp = $argv[1];
define('BASE_PATH', '');
require $tmp . '/helpers.php';
require $root . '/models/KioskAttendance.php';
require $root . '/models/KioskTerminal.php';
require $root . '/controllers/KioskController.php';
session_save_path($tmp);
session_id(bin2hex(random_bytes(16)));
session_start();
register_shutdown_function(static function () use ($tmp): void {
    file_put_contents($tmp . '/result.json', json_encode(['status' => http_response_code(), 'session' => $_SESSION], JSON_THROW_ON_ERROR));
});
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = '127.0.0.1';
if (($argv[2] ?? '') !== '') $_SERVER['HTTP_ACCEPT'] = 'text/html';
$_COOKIE['SGIEL_KIOSK'] = str_repeat('c', 64);
$_POST = ['dni' => ($argv[2] ?? '') === 'invalid' ? [] : '00100010', 'pin' => '4826'];
$db = new PDO('sqlite:' . $tmp . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$clock = static fn() => new DateTimeImmutable('2026-11-16 10:00:00', new DateTimeZone('America/Argentina/Buenos_Aires'));
(new KioskController(new KioskAttendance($db, $clock), new KioskTerminal($db), new DirectorPolicy($db)))->punch();
