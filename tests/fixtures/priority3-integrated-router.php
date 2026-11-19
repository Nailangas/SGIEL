<?php
declare(strict_types=1);
// Loopback-only adapter. Inject before bootstrap: no local configuration is evaluated.
if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
$dir = realpath((string)getenv('PRIORITY3_FIXTURE'));
if (!$dir || dirname($dir) !== realpath(sys_get_temp_dir()) || !preg_match('/^sgiel-priority3-[a-f0-9]{16}$/D', basename($dir))) throw new RuntimeException('Isolated fixture required.');
$root = dirname(__DIR__, 2);
require_once $root . '/config/Database.php';
$db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
(new ReflectionProperty(Database::class, 'instancia'))->setValue(null, $db);
session_save_path($dir);
ini_set('log_errors', '1');
ini_set('error_log', $dir . '/application.log');
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/__fixture/state') {
    // Test-only public observation, never an application route or authentication shortcut.
    $state = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $state[$table] = $db->query('SELECT * FROM "' . $table . '" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    header('Content-Type: application/json');
    echo json_encode($state, JSON_THROW_ON_ERROR); return;
}
require $root . '/index.php';
