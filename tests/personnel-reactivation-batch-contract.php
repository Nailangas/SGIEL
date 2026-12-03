<?php
declare(strict_types=1);

// Isolated controller/model/real view contract; not HTTP, browser, DB or authorization coverage.
require __DIR__ . '/../models/PersonnelReactivation.php';
require __DIR__ . '/../controllers/PersonnelReactivationController.php';

final class NoQueryPDO extends PDO
{
    public function __construct() {}
    public function prepare(string $query, array $options = []): PDOStatement|false { throw new RuntimeException('Unexpected query'); }
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false { throw new RuntimeException('Unexpected query'); }
    public function exec(string $statement): int|false { throw new RuntimeException('Unexpected query'); }
    public function beginTransaction(): bool { throw new RuntimeException('Unexpected transaction'); }
}
const BASE_PATH = '/synthetic';
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'fresh-token'; }
function validCsrf(): bool { return $GLOBALS['csrf']; }
function redirectTo(string $path): void { throw new RuntimeException('Unexpected redirect'); }
function renderView(string $name, array $data): void {
    if ($name !== 'personnel/reactivate-batch') throw new RuntimeException('Unexpected view');
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../views/personnel/reactivate-batch.php';
}

$invalid = 'Ingresá un motivo válido y confirmá la reactivación.';
$cases = [
    'ids-reason' => [['ids' => ['42', '73'], 'motivo' => 'Reason <"&', 'csrf' => 'submitted-token'], true, 422],
    'all-invalid-reason' => [['todos' => '1', 'ids' => ['42'], 'motivo' => "Synthetic\nreason", 'confirmar' => '1'], true, 422],
    'nonstring-reason' => [['ids' => ['42'], 'motivo' => ['<script>'], 'confirmar' => '1'], true, 422],
    'malicious-id' => [['ids' => ['42<script>'], 'motivo' => 'Synthetic'], true, 400, 'Identificador inválido.'],
    'nonstring-id' => [['ids' => [['42']], 'motivo' => 'Synthetic'], true, 400, 'Identificador inválido.'],
    'no-selected-ids' => [['ids' => [], 'motivo' => 'Synthetic', 'confirmar' => '1'], true, 400, 'Seleccioná al menos un colaborador inactivo.'],
    'invalid-csrf' => [['ids' => ['42'], 'motivo' => 'Synthetic', 'confirmar' => '1'], false, 403, 'Solicitud inválida.'],
];
if (isset($argv[1])) {
    [$_POST, $GLOBALS['csrf']] = $cases[$argv[1]];
    $_SESSION = [];
    http_response_code(200);
    ob_start();
    (new PersonnelReactivationController(new PersonnelReactivation(new NoQueryPDO())))->handleBatch(['id_usuario' => 1]);
    $body = ob_get_clean();
    echo json_encode(['status' => http_response_code(), 'body' => $body, 'session' => $_SESSION], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    exit;
}
$failed = 0;
foreach ($cases as $name => $case) {
    [$input, $csrf, $status] = $case;
    $plain = $case[3] ?? '';
    $process = proc_open([PHP_BINARY, __FILE__, $name], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Unable to start child');
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $exit = proc_close($process);
    $result = json_decode($stdout, true);
    $body = $result['body'] ?? '';
    $ok = $exit === 0 && $stderr === '' && ($result['status'] ?? null) === $status && ($result['session'] ?? null) === [];
    if ($status !== 422) {
        $ok = $ok && $body === $plain;
    } else {
        $reason = is_string($input['motivo'] ?? null) ? $input['motivo'] : '';
        $ok = $ok && str_contains($body, '<!doctype html>') && str_contains($body, 'role="alert">' . $invalid . '</')
            && str_contains($body, 'method="post" action="/synthetic/personal/reactivar-lote"')
            && str_contains($body, 'name="csrf" value="fresh-token"') && !str_contains($body, 'submitted-token')
            && str_contains($body, 'name="motivo" value="' . escape($reason) . '"')
            && preg_match('/<input\b(?=[^>]*name="confirmar")(?=[^>]*\brequired\b)(?![^>]*\bchecked\b)[^>]*>/i', $body) === 1
            && str_contains($body, 'href="/synthetic/personal?estado=0"');
        if (($input['todos'] ?? null) === '1') {
            $ok = $ok && str_contains($body, 'name="todos" value="1"') && !str_contains($body, 'name="ids[]"') && str_contains($body, 'Todos los colaboradores inactivos');
        } else {
            $ok = $ok && !str_contains($body, 'name="todos"') && str_contains($body, 'Seleccionados: ' . count($input['ids']));
            foreach ($input['ids'] as $id) $ok = $ok && str_contains($body, 'name="ids[]" value="' . $id . '"');
        }
    }
    echo ($ok ? 'PASS: ' : 'FAIL: ') . $name . "\n";
    if (!$ok) { $failed++; fwrite(STDERR, "exit=$exit status=" . ($result['status'] ?? 'invalid') . " stderr=$stderr\n"); }
}
echo 'CHECKS: ' . count($cases) . " FAILURES: $failed\n";
exit($failed ? 1 : 0);
