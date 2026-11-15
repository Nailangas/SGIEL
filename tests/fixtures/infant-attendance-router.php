<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
require_once "$root/models/InfantAttendance.php";
require_once "$root/controllers/AttendanceController.php";
require getenv('ATTENDANCE_TMP') . '/helpers.php';
define('BASE_PATH', '');
// Fixture authentication only; the production controller receives the session actor.
session_save_path(getenv('ATTENDANCE_TMP'));
session_start();
$db = new PDO('sqlite:' . getenv('ATTENDANCE_TMP') . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys=ON');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/login') {
    $_SESSION['user'] = ['id_usuario' => (int)($_GET['actor'] ?? 1), 'role' => 'SuperAdmin'];
    echo csrfToken();
    return;
}
if ($path === '/state') {
    $state = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $state[$table] = $db->query("SELECT * FROM $table ORDER BY rowid")->fetchAll(PDO::FETCH_ASSOC);
    }
    header('Content-Type: application/json');
    echo json_encode($state, JSON_THROW_ON_ERROR);
    return;
}
try {
    (new AttendanceController(new InfantAttendance($db), $db))->submit($_SESSION['user']);
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Error del servidor.';
}
