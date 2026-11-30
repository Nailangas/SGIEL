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
require_once $root . '/models/PersonalVoluntario.php';
require_once $root . '/models/WhatsAppContact.php';
require_once $root . '/models/PersonnelReactivation.php';
require_once $root . '/controllers/PersonnelReactivationController.php';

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
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY AUTOINCREMENT, id_rol INTEGER, username TEXT UNIQUE, email TEXT UNIQUE, password_hash TEXT, activo INTEGER);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, dni TEXT UNIQUE, nombre TEXT, apellido TEXT, telefono_whatsapp TEXT, funcion_operativa TEXT, pin_fichaje TEXT, valor_hora TEXT, activo INTEGER);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
');

$pinHash = password_hash('1234', PASSWORD_DEFAULT);
$db->prepare('INSERT INTO usuario(id_rol, username, email, password_hash, activo) VALUES(1, ?, ?, ?, 1)')
    ->execute(['directora', 'dir@example.test', password_hash('DirPass123!', PASSWORD_DEFAULT)]);
$actorId = (int)$db->lastInsertId();

$db->prepare('INSERT INTO usuario(id_rol, username, email, password_hash, activo) VALUES(2, ?, ?, ?, 0)')
    ->execute(['aux.inactiva', 'aux@example.test', password_hash('AuxPass123!', PASSWORD_DEFAULT)]);
$linkedUserId = (int)$db->lastInsertId();

$db->prepare('INSERT INTO personal_voluntario(id_usuario, dni, nombre, apellido, telefono_whatsapp, funcion_operativa, pin_fichaje, valor_hora, activo) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([null, '30000001', 'Directora', 'Activa', '5491111111111', 'Directora', $pinHash, '0.00', 1]);
$activeId = (int)$db->lastInsertId();

$db->prepare('INSERT INTO personal_voluntario(id_usuario, dni, nombre, apellido, telefono_whatsapp, funcion_operativa, pin_fichaje, valor_hora, activo) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([$linkedUserId, '30000002', 'Laura', 'Inactiva', '5491122222222', 'Auxiliar de Sala', $pinHash, '2500.00', 0]);
$inactiveLinkedId = (int)$db->lastInsertId();

$db->prepare('INSERT INTO personal_voluntario(id_usuario, dni, nombre, apellido, telefono_whatsapp, funcion_operativa, pin_fichaje, valor_hora, activo) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([null, '30000003', 'Carlos', 'Cocina', '5491133333333', 'Cocina y Comedor', $pinHash, '2000.00', 0]);
$inactiveNoUserId = (int)$db->lastInsertId();

$db->prepare('INSERT INTO personal_voluntario(id_usuario, dni, nombre, apellido, telefono_whatsapp, funcion_operativa, pin_fichaje, valor_hora, activo) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([null, '30000004', 'Marta', 'Limpieza', '5491144444444', 'Mantenimiento y Limpieza', $pinHash, '1800.00', 0]);
$inactiveThirdId = (int)$db->lastInsertId();

$model = new PersonnelReactivation($db);
$controller = new PersonnelReactivationController($model);
$actor = ['id_usuario' => $actorId, 'role' => 'SuperAdmin'];

// 1. Model preview & validation checks
check($model->preview(9999) === null, 'preview returns null for missing id');
$prev = $model->preview($inactiveLinkedId);
check($prev !== null && (int)$prev['activo'] === 0 && $prev['username'] === 'aux.inactiva', 'preview fetches inactive linked staff');
$snap = PersonnelReactivation::snapshot($prev);

$rejects = static function (callable $fn, string $expectedClass, string $label): void {
    try {
        $fn();
        check(false, $label . ' (did not throw)');
    } catch (Throwable $e) {
        check($e instanceof $expectedClass, $label);
    }
};

$rejects(fn() => $model->reactivate($inactiveLinkedId, ['motivo' => '  ', 'confirmar' => '1', 'snapshot' => $snap], $actorId), InvalidArgumentException::class, 'rejects blank motivo');
$rejects(fn() => $model->reactivate($inactiveLinkedId, ['motivo' => "Hola\nMundo", 'confirmar' => '1', 'snapshot' => $snap], $actorId), InvalidArgumentException::class, 'rejects control chars in motivo');
$rejects(fn() => $model->reactivate($inactiveLinkedId, ['motivo' => 'Vuelve', 'confirmar' => '0', 'snapshot' => $snap], $actorId), InvalidArgumentException::class, 'rejects unconfirmed reactivation');
$rejects(fn() => $model->reactivate($inactiveLinkedId, ['motivo' => 'Vuelve', 'confirmar' => '1', 'snapshot' => 'stale'], $actorId), UnexpectedValueException::class, 'rejects stale snapshot');

$activePrev = $model->preview($activeId);
$rejects(fn() => $model->reactivate($activeId, ['motivo' => 'Vuelve', 'confirmar' => '1', 'snapshot' => PersonnelReactivation::snapshot($activePrev)], $actorId), UnexpectedValueException::class, 'rejects already active staff');
$rejects(fn() => $model->reactivate(9999, ['motivo' => 'Vuelve', 'confirmar' => '1', 'snapshot' => $snap], $actorId), OutOfBoundsException::class, 'rejects missing id');

// 2. Audit failure rollback check
$db->exec("CREATE TRIGGER reject_react_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion='Reactivar Personal' BEGIN SELECT RAISE(ABORT,'audit fail'); END");
$rejects(fn() => $model->reactivate($inactiveLinkedId, ['motivo' => 'Vuelve', 'confirmar' => '1', 'snapshot' => $snap], $actorId), PDOException::class, 'audit failure aborts transaction');
$db->exec('DROP TRIGGER reject_react_audit');
check((int)$db->query("SELECT activo FROM personal_voluntario WHERE id_voluntario=$inactiveLinkedId")->fetchColumn() === 0, 'rollback preserves personnel inactive state');
check((int)$db->query("SELECT activo FROM usuario WHERE id_usuario=$linkedUserId")->fetchColumn() === 0, 'rollback preserves user inactive state');

// 3. Successful single reactivation (via controller POST)
$_GET = ['id' => (string)$inactiveLinkedId];
ob_start();
$controller->handle($actor, false);
$getHtml = ob_get_clean();
check(str_contains($getHtml, 'Reactivar personal voluntario') && str_contains($getHtml, '@aux.inactiva') && str_contains($getHtml, $snap), 'GET /personal/reactivar renders form with web account note and snapshot');

// CSRF rejection
$_POST = ['csrf' => 'invalid', 'id' => (string)$inactiveLinkedId, 'snapshot' => $snap, 'motivo' => 'Reincorporación', 'confirmar' => '1'];
ob_start();
$controller->handle($actor, true);
$csrfOut = ob_get_clean();
check(http_response_code() === 403 && $csrfOut === 'Solicitud inválida.', 'controller rejects invalid CSRF');

// Valid POST redirects and commits
$_POST = ['csrf' => csrfToken(), 'id' => (string)$inactiveLinkedId, 'snapshot' => $snap, 'motivo' => 'Reincorporación confirmada', 'confirmar' => '1'];
$redirected = null;
try {
    $controller->handle($actor, true);
} catch (RedirectSentinel $r) {
    $redirected = $r->target;
}
check($redirected === '/personal/ficha?id=' . $inactiveLinkedId, 'POST /personal/reactivar redirects to ficha');
check((int)($_SESSION['personnel_reactivated'] ?? 0) === $inactiveLinkedId, 'sets personnel_reactivated session flash');
check((int)$db->query("SELECT activo FROM personal_voluntario WHERE id_voluntario=$inactiveLinkedId")->fetchColumn() === 1, 'personal_voluntario activated');
check((int)$db->query("SELECT activo FROM usuario WHERE id_usuario=$linkedUserId")->fetchColumn() === 1, 'linked usuario activated');
check($db->query("SELECT pin_fichaje FROM personal_voluntario WHERE id_voluntario=$inactiveLinkedId")->fetchColumn() === $pinHash, 'pin_fichaje hash preserved');
$auditRow = $db->query("SELECT * FROM log_auditoria WHERE accion='Reactivar Personal' AND id_registro_afectado=$inactiveLinkedId")->fetch();
check($auditRow !== false && str_contains($auditRow['detalle_cambio'], 'Reincorporación confirmada') && str_contains($auditRow['detalle_cambio'], 'incluye cuenta web'), 'audit log recorded');

// 4. Batch reactivation rollback if any selected item is active
$_POST = ['csrf' => csrfToken(), 'ids' => [(string)$inactiveNoUserId, (string)$inactiveLinkedId], 'motivo' => 'Lote mixto', 'confirmar' => '1'];
ob_start();
$controller->handleBatch($actor);
$batchConflict = ob_get_clean();
check(http_response_code() === 409 && (int)$db->query("SELECT activo FROM personal_voluntario WHERE id_voluntario=$inactiveNoUserId")->fetchColumn() === 0, 'batch rejects and rolls back if any record is already active');

// 5. Batch reactivation success for multiple inactive staff
$_POST = ['csrf' => csrfToken(), 'ids' => [(string)$inactiveNoUserId, (string)$inactiveThirdId], 'motivo' => 'Reactivación ciclo 2027', 'confirmar' => '1'];
$batchRedirect = null;
try {
    $controller->handleBatch($actor);
} catch (RedirectSentinel $r) {
    $batchRedirect = $r->target;
}
check($batchRedirect === '/personal?estado=1', 'batch POST redirects to active personnel list');
check((int)($_SESSION['personnel_batch_reactivated'] ?? 0) === 2, 'sets personnel_batch_reactivated count');
check((int)$db->query("SELECT activo FROM personal_voluntario WHERE id_voluntario=$inactiveNoUserId")->fetchColumn() === 1, 'batch activates first selected');
check((int)$db->query("SELECT activo FROM personal_voluntario WHERE id_voluntario=$inactiveThirdId")->fetchColumn() === 1, 'batch activates second selected');
check((int)$db->query("SELECT COUNT(*) FROM log_auditoria WHERE accion='Reactivar Personal'")->fetchColumn() === 3, 'batch records audit row per reactivated member');
check($model->countInactive() === 0, 'countInactive returns 0 when all active');

// 5b. Reactivate all inactive (todos=1)
$_POST = ['csrf' => csrfToken(), 'todos' => '1', 'motivo' => 'Sin inactivos', 'confirmar' => '1'];
ob_start();
$controller->handleBatch($actor);
$emptyAllOut = ob_get_clean();
check(http_response_code() === 409 && str_contains($emptyAllOut, 'No hay colaboradores inactivos'), 'todos=1 returns 409 when no inactive personnel remain');

$db->exec("UPDATE personal_voluntario SET activo = 0 WHERE id_voluntario IN ($inactiveNoUserId, $inactiveThirdId)");
check($model->countInactive() === 2, 'countInactive returns 2 after deactivation');
$_POST = ['csrf' => csrfToken(), 'todos' => '1', 'motivo' => 'Reactivación general', 'confirmar' => '1'];
$allRedirect = null;
try {
    $controller->handleBatch($actor);
} catch (RedirectSentinel $r) {
    $allRedirect = $r->target;
}
check($allRedirect === '/personal?estado=1' && (int)($_SESSION['personnel_batch_reactivated'] ?? 0) === 2 && $model->countInactive() === 0, 'todos=1 reactivates all inactive personnel');
unset($_SESSION['personnel_batch_reactivated']);

// 6. Personnel index view rendering for inactive rows & detail flash
$user = ['role' => 'SuperAdmin', 'real_role' => 'SuperAdmin', 'can_preview_role' => true];
$detail = false;
$filters = ['estado' => '0', 'dia' => ''];
$page = 1;
$per_page = 10;
$_GET = ['estado' => '0'];
$result = [
    'total' => 1,
    'limit' => 10,
    'rows' => [[
        'id_voluntario' => 99,
        'dni' => '40000001',
        'nombre' => 'Ana',
        'apellido' => 'Baja',
        'funcion_operativa' => 'Auxiliar de Sala',
        'telefono_whatsapp' => '',
        'asignaciones' => '',
        'disponibilidad' => '',
        'activo' => 0,
        'valor_hora' => 1000.0,
    ]],
];
ob_start();
require $root . '/views/personnel/index.php';
$listHtml = ob_get_clean();
check(str_contains($listHtml, 'btn-personnel-reactivate') && str_contains($listHtml, '/personal/reactivar?id=99') && str_contains($listHtml, '</i> Reactivar</a>'), 'inactive list renders labeled row reactivate button');
check(str_contains($listHtml, 'id="btn-reactivate-selected"'), 'inactive list renders batch reactivate button');
check(str_contains($listHtml, 'id="btn-reactivate-all-inactive"'), 'inactive list renders reactivate all button');
check(str_contains($listHtml, 'ficha-btn-reactivate'), 'modal JS includes reactivate button for inactive ficha');

$filters = ['estado' => '1', 'dia' => ''];
$_GET = [];
ob_start();
require $root . '/views/personnel/index.php';
$activeListHtml = ob_get_clean();
check(str_contains($activeListHtml, '/personal?estado=0') && str_contains($activeListHtml, 'Ver personal inactivo'), 'active list renders shortcut link to inactive personnel');

$_SERVER['REQUEST_URI'] = '/personal?estado=0';
ob_start();
require $root . '/views/layout/nav.php';
$navHtml = ob_get_clean();
check(str_contains($navHtml, '/personal?estado=0') && str_contains($navHtml, 'Personal Inactivo / Reactivar'), 'admin nav renders shortcut to inactive personnel');

$detail = true;
$_GET = ['id' => (string)$inactiveLinkedId];
$result = [
    'total' => 1,
    'limit' => 10,
    'rows' => [[
        'id_voluntario' => $inactiveLinkedId,
        'dni' => '30000002',
        'nombre' => 'Laura',
        'apellido' => 'Inactiva',
        'funcion_operativa' => 'Auxiliar de Sala',
        'telefono_whatsapp' => '',
        'asignaciones' => '',
        'disponibilidad' => '',
        'activo' => 1,
        'valor_hora' => 2500.0,
    ]],
];
ob_start();
require $root . '/views/personnel/index.php';
$detailHtml = ob_get_clean();
check(str_contains($detailHtml, 'El colaborador ha sido reactivado correctamente conservando su historial'), 'detail view displays reactivation confirmation flash');

foreach ($messages as $m) {
    echo $m;
}
echo "CHECKS $n FAILURES 0\n";
