<?php
declare(strict_types=1);

if (($argv[1] ?? '') === 'fixture') {
    parse_str($argv[2], $_GET);
    $_SERVER['REQUEST_METHOD'] = $argv[3];
    ob_start();
    register_shutdown_function(static function (): void {
        $body = ob_get_contents();
        ob_end_clean();
        echo json_encode(['status' => http_response_code() ?: 200, 'headers' => xdebug_get_headers(), 'body' => $body], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    });
    require dirname(__DIR__) . '/controllers/LiquidationPaymentController.php';
    if (isset($_GET['flow'])) {
        define('BASE_PATH', '/sgiel');
        require dirname(__DIR__) . '/models/LiquidationPayment.php';
        function currentUser(): ?array { $r = $GLOBALS['fixture_role'] ?? 'SuperAdmin'; return ['id_usuario' => 7, 'role' => $r === 'Directora' ? 'SuperAdmin' : $r, 'nombre_rol' => $r === 'Personal Pedagogico' ? 'SuperAdmin' : $r]; }
        function validCsrf(): bool { return ($_POST['csrf'] ?? '') === 'valid'; }
        function csrfToken(): string { return 'valid'; }
        function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
        function renderView(string $name, array $data): void { extract($data); require dirname(__DIR__) . '/views/' . $name . '.php'; }
        $prg = isset($_GET['prg']);
        if ($prg) { session_save_path($_GET['dir']); session_id('paymentfixture'); session_start(); }
        else $_SESSION = ['user_id' => 7];
        $db = new PDO($prg ? 'sqlite:' . $_GET['dir'] . '/ledger.sqlite' : 'sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        if (!$prg || $_GET['prg'] === 'setup') $db->exec("CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY); CREATE TABLE liquidacion (id_liquidacion INTEGER PRIMARY KEY, monto_total TEXT); CREATE TABLE liquidation_payment (id INTEGER PRIMARY KEY AUTOINCREMENT, liquidation_id INTEGER, actor_id INTEGER, amount_cents INTEGER, effective_date TEXT, reference TEXT, note TEXT, idempotency_key TEXT, UNIQUE(liquidation_id, reference), UNIQUE(liquidation_id, idempotency_key)); CREATE TABLE liquidation_payment_cancellation (id INTEGER PRIMARY KEY AUTOINCREMENT, payment_id INTEGER UNIQUE, actor_id INTEGER, reason TEXT, recorded_at TEXT DEFAULT CURRENT_TIMESTAMP); CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT); INSERT INTO usuario VALUES (7),(8); INSERT INTO liquidacion VALUES (1,'100.00')");
        $ledger = new LiquidationPayment($db);
        $controller = new LiquidationPaymentController(static fn(): PDO => $db);
        $flow = $_GET['flow'];
        if ($prg) {
            if ($_GET['prg'] === 'setup') { $_SESSION['user_id'] = 7; $ledger->register(1, '20.00', '2030-01-01', 'first', 'original', 7, 'first'); echo 'setup'; return; }
            if ($_GET['prg'] === 'get') { $_GET['id']='1'; $controller->view(); return; }
            $_POST = ['csrf'=>'valid','id_liquidacion'=>'1','amount'=>'20.00','effective_date'=>'2030-01-01','reference'=>'<new>','note'=>'<draft>','idempotency_key'=>'second','actor_id'=>'8'];
            if ($_GET['prg'] === 'confirm') $_POST['confirm_distinct']='1';
            $controller->register();
            header('X-State: ' . base64_encode(json_encode($db->query('SELECT * FROM liquidation_payment ORDER BY id')->fetchAll(PDO::FETCH_ASSOC))));
            return;
        }
        if ($flow === 'rejections') {
            $ledger->register(1, '20.00', '2030-01-01', 'taken', 'original', 7, 'first');
            $db->exec("INSERT INTO liquidacion VALUES (2,'100.00')");
            $snapshot = static function () use ($db): array { $all=[]; foreach (['usuario','liquidacion','liquidation_payment','liquidation_payment_cancellation','log_auditoria','sqlite_sequence'] as $table) $all[$table]=$db->query('SELECT * FROM '.$table.' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC); return $all; };
            $base = ['csrf'=>'valid','id_liquidacion'=>'1','amount'=>'20.00','effective_date'=>'2030-01-02','reference'=>'','note'=>'','idempotency_key'=>'second','payment_id'=>'1','reason'=>'Error','actor_id'=>'8'];
            $cases = [
                ['register', ['amount'=>'bad'], 422, 'Datos inválidos.'],
                ['register', ['amount'=>'81.00'], 409, 'No se pudo registrar o anular el pago.'],
                ['register', ['reference'=>'taken'], 409, 'No se pudo registrar o anular el pago.'],
                ['register', ['id_liquidacion'=>'0'], 400, 'Identificador inválido.'],
                ['cancel', ['reason'=>''], 422, 'Datos inválidos.'],
                ['cancel', ['payment_id'=>'0'], 422, 'Datos inválidos.'],
                ['cancel', ['id_liquidacion'=>'2'], 404, 'Registro no encontrado.'],
                ['cancel', ['id_liquidacion'=>'0'], 400, 'Identificador inválido.'],
                ['register', ['csrf'=>'bad'], 403, 'Solicitud inválida.'],
            ];
            $results=[];
            foreach ($cases as [$action,$changes,$status,$body]) {
                $_POST = array_replace($base, $changes); $_SERVER['REQUEST_METHOD']='POST';
                $before=$snapshot(); http_response_code(200); ob_start(); $controller->$action(); $actual=ob_get_clean();
                $results[] = http_response_code()===$status && $actual===$body && $before===$snapshot();
            }
            foreach (['anonymous', 'Auxiliar de Sala', 'method'] as $denial) {
                $_SESSION = $denial === 'anonymous' ? [] : ['user_id'=>7];
                $GLOBALS['fixture_role'] = $denial === 'Auxiliar de Sala' ? 'Auxiliar de Sala' : 'SuperAdmin';
                $_SERVER['REQUEST_METHOD'] = $denial === 'method' ? 'GET' : 'POST'; $_POST = $base;
                $before=$snapshot(); http_response_code(200); ob_start(); $controller->register(); $actual=ob_get_clean();
                $results[] = http_response_code() === ($denial === 'method' ? 405 : 403) && $actual === ($denial === 'method' ? 'Método no permitido.' : 'Acceso denegado.') && $before === $snapshot();
            }
            header('Content-Type: application/json'); echo json_encode($results); return;
        }
        if ($flow !== 'register') $ledger->register(1, '20.00', '2030-01-01', '<ref>', '<note>', 7, 'first');
        if (str_starts_with($flow, 'missing_')) {
            $columns = ['missing_payment'=>['liquidation_payment','note'], 'missing_cancellation'=>['liquidation_payment_cancellation','reason'], 'missing_parent'=>['liquidacion','monto_total'], 'missing_user'=>['usuario','id_usuario']];
            [$table,$column] = $columns[$flow];
            $db->exec("ALTER TABLE $table RENAME COLUMN $column TO missing_column");
            $snapshot = static function () use ($db): array { $all=[]; foreach (['usuario','liquidacion','liquidation_payment','liquidation_payment_cancellation','log_auditoria','sqlite_sequence'] as $t) $all[$t]=$db->query('SELECT * FROM '.$t.' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC); return $all; };
            $before = $snapshot(); $_GET['id'] = '1'; $controller->view(); header('X-Unchanged: ' . ($before === $snapshot() ? 'yes' : 'no')); return;
        }
        $_POST = ['csrf'=>'valid', 'id_liquidacion'=>'1', 'amount'=>'20.00', 'effective_date'=>'2030-01-01', 'reference'=>'', 'note'=>'<draft>', 'idempotency_key'=>'second', 'actor_id'=>'8', 'payment_id'=>'1', 'reason'=>''];
        if ($flow === 'view') { $_GET['id'] = '1'; $controller->view(); return; }
        if ($flow === 'cancel') {
            $original = $db->query('SELECT * FROM liquidation_payment WHERE id=1')->fetch(PDO::FETCH_ASSOC);
            ob_start(); $controller->cancel(); $rejected = [http_response_code(), ob_get_clean()];
            $_POST['reason'] = 'Error';
            $controller->cancel();
            header('X-Rejected: ' . base64_encode(json_encode($rejected)));
            header('X-Original: ' . base64_encode(json_encode($original)));
        } elseif ($flow === 'duplicate') {
            $_POST['reference'] = '<new>';
            ob_start(); $controller->register(); $firstBody = ob_get_clean();
            $firstStatus = http_response_code(); $draft = $_SESSION['payment_draft'] ?? null;
            $_GET['id'] = '1'; $_SERVER['REQUEST_METHOD'] = 'GET';
            ob_start(); $controller->view(); $draftHtml = ob_get_clean();
            $_SERVER['REQUEST_METHOD'] = 'POST';
            header('X-Draft-Html: ' . base64_encode($draftHtml));
            $_POST['confirm_distinct'] = '1';
            $controller->register();
            header('X-Duplicate: ' . base64_encode(json_encode([$firstStatus, $firstBody, $draft])));
        } else { $controller->register(); }
        header('X-State: ' . base64_encode(json_encode([$db->query('SELECT * FROM liquidation_payment ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), $db->query('SELECT * FROM liquidation_payment_cancellation')->fetchAll(PDO::FETCH_ASSOC), $db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)])));
        return;
    }
    final class FixturePDO extends PDO
    {
        public int $attempts = 0;
        public int $writes = 0;
        public function __construct(private string $schema) {}
        public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
        {
            $this->attempts++;
            if (!str_starts_with($query, 'SELECT ')) { $this->writes++; throw new RuntimeException('write'); }
            if (($this->schema === 'payment' && str_contains($query, 'FROM liquidation_payment '))
                || ($this->schema === 'cancellation' && str_contains($query, 'FROM liquidation_payment_cancellation '))) {
                throw new PDOException('missing schema');
            }
            return new FixtureStatement();
        }
    }
    final class FixtureStatement extends PDOStatement { public function __construct() {} }
    function currentUser(): ?array { $r = $_GET['role'] ?? ''; if ($r === 'anonymous') return null; $user = ['id_usuario' => 7, 'role' => $r === 'preview' ? 'Personal Pedagogico' : 'SuperAdmin']; if ($r !== 'missing') $user['nombre_rol'] = $r === 'preview' ? 'SuperAdmin' : $r; return $user; }
    function validCsrf(): bool { return ($_GET['csrf'] ?? '') === 'valid'; }
    $_SESSION = ($_GET['role'] ?? '') === 'anonymous' ? [] : ['user_id' => 7];
    $db = new FixturePDO($_GET['schema'] ?? 'ready');
    $controller = new LiquidationPaymentController(static fn(): PDO => $db);
    $action = $_GET['action'];
    $controller->$action();
    header('X-SQL-Attempts: ' . $db->attempts);
    header('X-SQL-Writes: ' . $db->writes);
    return;
}

function fixtureRequest(string $query, string $method): array {
    $process = proc_open([PHP_BINARY, __FILE__, 'fixture', $query, $method], [['pipe','r'], ['pipe','w'], ['pipe','w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('fixture start');
    fclose($pipes[0]); $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]); $exit = proc_close($process);
    if ($exit !== 0 || $err !== '') throw new RuntimeException("fixture exit=$exit stderr=$err stdout=$out");
    $result = json_decode($out, true, 512, JSON_THROW_ON_ERROR);
    return [$result['body'], array_merge(['HTTP/1.1 ' . $result['status'] . ' status'], $result['headers'])];
}
$cases = [];
foreach (['view', 'register', 'cancel'] as $action) {
    foreach (['anonymous', 'Auxiliar de Sala', 'preview', 'missing'] as $role) $cases[] = [$action, $role, $action === 'view' ? 'GET' : 'POST', 'valid', 'ready', 403, 'Acceso denegado.', 0];
    $cases[] = [$action, 'SuperAdmin', $action === 'view' ? 'POST' : 'GET', 'valid', 'ready', 405, 'Método no permitido.', 0];
    if ($action !== 'view') $cases[] = [$action, 'SuperAdmin', 'POST', 'invalid', 'ready', 403, 'Solicitud inválida.', 0];
    foreach (['payment' => 1, 'cancellation' => 2] as $schema => $attempts) $cases[] = [$action, 'SuperAdmin', $action === 'view' ? 'GET' : 'POST', 'valid', $schema, 503, 'Esquema de pagos no disponible.', $attempts];
    // Ready-schema behavior is covered using the real in-memory ledger below.
}
$failures = 0;
try {
    foreach ($cases as $case) {
        [$action, $role, $method, $csrf, $schema, $status, $expected, $attempts] = $case;
        $query = http_build_query(compact('action', 'role', 'schema'));
        [$body, $headers] = fixtureRequest($query . '&csrf=' . $csrf, $method);
        $ok = str_contains($headers[0], " $status ") && $body === $expected
            && in_array('Content-Type: text/plain; charset=UTF-8', $headers, true)
            && in_array('X-SQL-Attempts: ' . $attempts, $headers, true) && in_array('X-SQL-Writes: 0', $headers, true)
            && ($status !== 405 || in_array('Allow: ' . ($action === 'view' ? 'GET' : 'POST'), $headers, true));
        echo ($ok ? 'PASS ' : 'FAIL ') . "$action $role $method $csrf $schema\n";
        if (!$ok) { $failures++; fwrite(STDERR, json_encode([$headers, $body], JSON_UNESCAPED_UNICODE) . "\n"); }
    }
    foreach (['view', 'register', 'duplicate', 'cancel', 'missing_payment', 'missing_cancellation', 'missing_parent', 'missing_user', 'rejections'] as $flow) {
        $method = ($flow === 'view' || str_starts_with($flow, 'missing_')) ? 'GET' : 'POST';
        [$body, $headers] = fixtureRequest('flow=' . $flow, $method);
        $header = static function (string $name) use ($headers): ?string { foreach ($headers as $line) if (str_starts_with($line, $name . ': ')) return substr($line, strlen($name) + 2); return null; };
        $state = json_decode(base64_decode($header('X-State') ?? ''), true);
        if ($flow === 'rejections') {
            $ok = json_decode($body, true) === array_fill(0, 12, true);
        } elseif (str_starts_with($flow, 'missing_')) {
            $ok = str_contains($headers[0], ' 503 ') && $body === 'Esquema de pagos no disponible.' && $header('X-Unchanged') === 'yes';
        } elseif ($flow === 'view') {
            $ok = str_contains($headers[0], ' 200 ') && str_contains($body, '&lt;ref&gt;') && str_contains($body, '&lt;note&gt;') && str_contains($body, '80.00') && str_contains($body, 'action="/sgiel/liquidacion/pagos/registrar"') && str_contains($body, 'action="/sgiel/liquidacion/pagos/anular"');
        } else {
            $ok = str_contains($headers[0], ' 303 ') && ($header('Location') ?? '') === '/sgiel/liquidacion/pagos?id=1' && is_array($state);
            if ($ok && $flow === 'register') $ok = count($state[0]) === 1 && (int)$state[0][0]['actor_id'] === 7 && count($state[2]) === 1;
            if ($ok && $flow === 'duplicate') { $d = json_decode(base64_decode($header('X-Duplicate') ?? ''), true); $html = base64_decode($header('X-Draft-Html') ?? ''); $ok = $d[0] === 303 && $d[2] === ['amount'=>'20.00', 'effective_date'=>'2030-01-01', 'reference'=>'<new>', 'note'=>'<draft>', 'idempotency_key'=>'second', 'id_liquidacion'=>'1'] && str_contains($html, 'value="&lt;new&gt;"') && str_contains($html, 'value="&lt;draft&gt;"') && str_contains($html, 'value="second"') && str_contains($html, 'value="20.00"') && str_contains($html, 'value="2030-01-01"') && str_contains($html, 'name="id_liquidacion" value="1"') && count($state[0]) === 2 && $state[0][1]['idempotency_key'] === 'second' && count($state[2]) === 2; }
            if ($ok && $flow === 'cancel') { $r = json_decode(base64_decode($header('X-Rejected') ?? ''), true); $p = $state[0][0]; $c = $state[1][0] ?? []; $a = $state[2][1] ?? []; $detail = json_decode($a['detalle_cambio'] ?? '', true); $ok = $r === [422, 'Datos inválidos.'] && $p === json_decode(base64_decode($header('X-Original') ?? ''), true) && count($state[0]) === 1 && (int)$p['id'] === 1 && (int)$p['actor_id'] === 7 && (int)$p['amount_cents'] === 2000 && $p['effective_date'] === '2030-01-01' && $p['reference'] === '<ref>' && $p['note'] === '<note>' && $p['idempotency_key'] === 'first' && count($state[1]) === 1 && (int)$c['payment_id'] === 1 && (int)$c['actor_id'] === 7 && $c['reason'] === 'Error' && count($state[2]) === 2 && (int)$a['id_usuario'] === 7 && $a['accion'] === 'Anular pago' && $a['tabla_afectada'] === 'liquidation_payment' && (int)$a['id_registro_afectado'] === 1 && $detail === ['cancellation_id'=>(int)$c['id'], 'reason'=>'Error'] && $a['ip_origen'] === '127.0.0.1' && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $c['recorded_at']) === 1; }
        }
        echo ($ok ? 'PASS ' : 'FAIL ') . "flow $flow\n";
        if (!$ok) { $failures++; fwrite(STDERR, json_encode([$headers, $body], JSON_UNESCAPED_UNICODE) . "\n"); }
    }
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'payment-prg-' . bin2hex(random_bytes(8));
    if (!mkdir($dir, 0700)) throw new RuntimeException('temp directory');
    try {
        $url = static fn(string $stage): string => http_build_query(['flow'=>'prg', 'prg'=>$stage, 'dir'=>$dir]);
        [$setup] = fixtureRequest($url('setup'), 'POST');
        [$warning, $warningHeaders] = fixtureRequest($url('warning'), 'POST');
        [$html, $getHeaders] = fixtureRequest($url('get'), 'GET');
        [$confirmed, $confirmHeaders] = fixtureRequest($url('confirm'), 'POST');
        $h = static function (array $headers, string $name): ?string { foreach ($headers as $line) if (str_starts_with($line, $name . ': ')) return substr($line, strlen($name)+2); return null; };
        $rows = json_decode(base64_decode($h($confirmHeaders, 'X-State') ?? ''), true);
        $ok = $setup === 'setup' && str_contains($warningHeaders[0], ' 303 ') && $warning === '' && $h($warningHeaders, 'Location') === '/sgiel/liquidacion/pagos?id=1'
            && str_contains($getHeaders[0], ' 200 ') && str_contains($html, 'value="&lt;new&gt;"') && str_contains($html, 'value="&lt;draft&gt;"') && str_contains($html, 'value="second"') && str_contains($html, 'value="20.00"') && str_contains($html, 'value="2030-01-01"') && str_contains($html, 'name="id_liquidacion" value="1"') && str_contains($html, 'name="confirm_distinct"')
            && str_contains($confirmHeaders[0], ' 303 ') && $h($confirmHeaders, 'Location') === '/sgiel/liquidacion/pagos?id=1' && $confirmed === '' && count($rows ?? []) === 2 && $rows[1]['idempotency_key'] === 'second' && $rows[1]['reference'] === '<new>' && $rows[1]['note'] === '<draft>' && (int)$rows[1]['actor_id'] === 7;
        echo ($ok ? 'PASS' : 'FAIL') . " subprocess PRG\n"; if (!$ok) { $failures++; fwrite(STDERR, json_encode([$setup,$warningHeaders,$warning,$getHeaders,$confirmHeaders,$confirmed,$rows]) . "\n"); }
    } finally {
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) unlink($file);
        rmdir($dir);
    }
} finally {}
echo 'CHECKS: ' . (count($cases) + 10) . " FAILURES: $failures\n";
exit($failures ? 1 : 0);
