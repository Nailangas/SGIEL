<?php
declare(strict_types=1);

$root = dirname(__DIR__);
define('BASE_PATH', '');
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$tmp = sys_get_temp_dir() . '/sgiel-safe-rejection-' . bin2hex(random_bytes(8));
if (!mkdir($tmp, 0700)) throw new RuntimeException('Cannot create owned fixture');
$checks = 0;
function check(bool $ok, string $name): void {
    global $checks;
    if (!$ok) throw new RuntimeException('FAIL ' . $name);
    ++$checks; echo "PASS $name\n";
}
function snapshot(PDO $db): array {
    $result = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $result[$table] = $db->query('SELECT * FROM "' . str_replace('"', '""', $table) . '" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $result;
}
function dispatch(string $tmp, string $root, string $mode = ''): array {
    $proc = proc_open([PHP_BINARY, $root . '/tests/fixtures/kiosk-safe-rejection.php', $tmp, $mode],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $tmp);
    if (!is_resource($proc)) throw new RuntimeException('Cannot start fixture');
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $exit = proc_close($proc);
    $result = json_decode(file_get_contents($tmp . '/result.json'), true, 512, JSON_THROW_ON_ERROR);
    return [$exit, $out, $err, $result];
}
try {
    $bootstrap = file_get_contents($root . '/config/bootstrap.php');
    $offset = strpos($bootstrap, 'function escape(');
    if ($offset === false) throw new RuntimeException('Production helpers missing');
    $helpers = substr($bootstrap, $offset);
    $helpers = str_replace("require dirname(__DIR__) . '/views/' . \$view . '.php';", "require " . var_export($root . '/views/', true) . " . \$view . '.php';", $helpers);
    file_put_contents($tmp . '/helpers.php', "<?php\n" . $helpers);
    $db = new PDO('sqlite:' . $tmp . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $sql = file_get_contents($root . '/tests/kiosk-fixture.sql');
    $db->exec(str_replace('id_jornada INTEGER PRIMARY KEY', 'id_jornada INTEGER PRIMARY KEY AUTOINCREMENT', $sql));
    $db->prepare("INSERT INTO personal_voluntario VALUES (10,4,'Auxiliar de Sala',1,'Prueba','Voluntaria','00100010',?)")
        ->execute([password_hash('4826', PASSWORD_DEFAULT)]);
    $db->prepare('INSERT INTO dispositivo_fichaje (id_usuario,token_hash,vence_en) VALUES (1,?,?)')
        ->execute([hash('sha256', str_repeat('c', 64)), time() + 3600]);
    $db->exec("CREATE TABLE failure_switch (enabled INTEGER NOT NULL); INSERT INTO failure_switch VALUES (1);
        CREATE TRIGGER reject_punch_audit BEFORE INSERT ON log_auditoria
        WHEN NEW.accion = 'Fichaje Entrada' AND (SELECT enabled FROM failure_switch) = 1
        BEGIN SELECT RAISE(ABORT, 'fixture private audit failure'); END");
    $before = snapshot($db);
    [$exit, $out, $err, $result] = dispatch($tmp, $root);
    check($exit === 0 && $result['status'] === 503 && $out === 'No se pudo confirmar el fichaje. Consultá al responsable antes de volver a intentar.' && $err === '', 'neutral 503 exact response, no SQL or email misattribution');
    check($result['session'] === [], 'failure leaves no success or queued session');
    check(snapshot($db) === $before, 'audit failure rolls back all rows and sequence counters');
    [$exit, $out, $err, $result] = dispatch($tmp, $root, 'html');
    $headline = 'No se pudo confirmar el fichaje. Consultá al responsable antes de volver a intentar.';
    $detail = 'El resultado del fichaje es incierto. Consultá al responsable antes de volver a intentar.';
    $render = static function (string $message, string $detail) use ($root): string {
        $statusHeading = 'Estado del fichaje'; $statusMessage = $message;
        $statusDetail = $detail; $statusPunchReturn = true;
        ob_start(); require $root . '/views/kiosk/status.php'; return ob_get_clean();
    };
    check($exit === 0 && $result['status'] === 503 && $err === '' && $out === $render($headline, $detail)
        && $result['session'] === [] && snapshot($db) === $before, 'HTML 503 exact page and neutral detail; rollback preserved');
    [$exit, $out, $err, $result] = dispatch($tmp, $root, 'invalid');
    check($exit === 0 && $result['status'] === 400 && $err === ''
        && $out === $render('Parámetros inválidos.', 'No se pudo registrar el fichaje. Revisá los datos o consultá a Dirección si necesitás ayuda.')
        && $result['session'] === [] && snapshot($db) === $before, 'HTML 400 existing detail and rejection preserved');
    $db->exec('UPDATE failure_switch SET enabled = 0');
    [$exit, $out, $err, $result] = dispatch($tmp, $root);
    $after = snapshot($db);
    check($exit === 0 && $result['status'] === 303 && $out === '' && $err === '', 'fresh normal request redirects');
    check(($result['session']['kiosk_message']['tipo'] ?? '') === 'ENTRADA'
        && count($after['jornada']) === 1 && $after['jornada'][0]['estado_jornada'] === 'Abierta'
        && count($after['log_auditoria']) === 1 && $after['log_auditoria'][0]['accion'] === 'Fichaje Entrada', 'recovery records exactly one entry and audit');
    echo "CHECKS: $checks FAILURES: 0\n";
} finally {
    $db = null;
    foreach (scandir($tmp) ?: [] as $name) {
        if ($name !== '.' && $name !== '..') unlink($tmp . '/' . $name);
    }
    rmdir($tmp);
}
