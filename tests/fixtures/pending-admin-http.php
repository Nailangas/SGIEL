<?php
declare(strict_types=1);
// Loopback-only test adapter; never installed as an application route.
if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
$dir = realpath((string)getenv('PENDING_ADMIN_FIXTURE'));
$key = (string)getenv('PENDING_ADMIN_KEY');
if (!$dir || dirname($dir) !== realpath(sys_get_temp_dir()) || !preg_match('/^sgiel-admin-[a-f0-9]{16}$/D', basename($dir)) || !preg_match('/^[a-f0-9]{64}$/D', $key)) throw new RuntimeException('Isolated fixture required.');
$root = dirname(__DIR__, 2);
require_once $root . '/config/Database.php';
$db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
(new ReflectionProperty(Database::class, 'instancia'))->setValue(null, $db);
session_save_path($dir);
ini_set('log_errors', '1');
ini_set('error_log', $dir . '/application.log');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/__fixture/session' || $path === '/__fixture/state' || $path === '/__fixture/fault') {
    if (!hash_equals($key, (string)($_SERVER['HTTP_X_FIXTURE_KEY'] ?? ''))) { http_response_code(403); exit; }
    header('Content-Type: application/json');
    if ($path === '/__fixture/fault') {
        if (($_POST['enabled'] ?? '') === '1') $db->exec("CREATE TRIGGER fixture_fault BEFORE INSERT ON log_auditoria WHEN NEW.accion = 'Vencer Vacantes' BEGIN SELECT RAISE(ABORT, 'fixture audit fault'); END");
        elseif (($_POST['enabled'] ?? '') === '0') $db->exec('DROP TRIGGER fixture_fault');
        else { http_response_code(400); return; }
        echo '{}'; return;
    }
    if ($path === '/__fixture/state') {
        $state = [];
        foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) $state[$table] = $db->query('SELECT * FROM "' . $table . '" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($state, JSON_THROW_ON_ERROR); return;
    }
    $actor = filter_input(INPUT_POST, 'actor', FILTER_VALIDATE_INT);
    if (!$actor || $actor < 1 || $actor > 5) { http_response_code(400); exit; }
    session_name('SGIELSESSID'); session_start();
    $q = $db->prepare('SELECT password_hash FROM usuario WHERE id_usuario=?'); $q->execute([$actor]);
    $_SESSION['user_id'] = $actor;
    $_SESSION['password_binding'] = hash('sha256', (string)$q->fetchColumn());
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    echo json_encode(['csrf'=>$_SESSION['csrf']], JSON_THROW_ON_ERROR); return;
}
require $root . '/index.php';
