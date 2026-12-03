<?php
declare(strict_types=1);

require __DIR__ . '/../models/PersonnelReactivation.php';
require __DIR__ . '/../controllers/PersonnelReactivationController.php';

final class ReadOnlyPDO extends PDO
{
    public int $writes = 0;
    private bool $transaction = false;
    public function __construct(public ?array $row) {}
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        if ($query === 'UPDATE personal_voluntario SET activo = activo WHERE id_voluntario = ?') return new ReadOnlyStatement(null);
        if (!str_starts_with($query, 'SELECT p.id_voluntario,') || !str_contains($query, 'WHERE p.id_voluntario = ?')) {
            $this->writes++;
            throw new RuntimeException('Unexpected query: ' . $query);
        }
        return new ReadOnlyStatement($this->row);
    }
    public function beginTransaction(): bool { return $this->transaction = true; }
    public function inTransaction(): bool { return $this->transaction; }
    public function rollBack(): bool { $this->transaction = false; return true; }
    public function getAttribute(int $attribute): mixed { return 'sqlite'; }
}
final class ReadOnlyStatement extends PDOStatement
{
    public function __construct(private ?array $row) {}
    public function execute(?array $params = null): bool
    {
        if ($params !== [42]) throw new RuntimeException('Unexpected parameters');
        return true;
    }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $orientation = PDO::FETCH_ORI_NEXT, int $offset = 0): mixed
    {
        return $this->row ?: false;
    }
}
function validCsrf(): bool { return true; }
function renderView(string $name, array $data): void
{
    echo json_encode(['view' => $name, 'row' => $data['row'], 'error' => $data['error']], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}
function redirectTo(string $path): void { throw new RuntimeException('Unexpected redirect'); }

$row = ['id_voluntario' => 42, 'activo' => 0];
$invalid = 'Ingresá un motivo válido y confirmá la reactivación.';
$render = static fn(string $error): string => json_encode(['view' => 'personnel/reactivate', 'row' => $row, 'error' => $error], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
$cases = [
    'invalid-id' => [false, ['id' => '0'], null, 400, 'Identificador inválido.'],
    'absent-id' => [false, [], null, 400, 'Identificador inválido.'],
    'not-found' => [false, ['id' => '42'], null, 404, 'Personal no encontrado.'],
    'inactive' => [false, ['id' => '42'], $row, 200, $render('')],
    'missing-confirmation' => [true, ['id' => '42', 'motivo' => 'Reason'], $row, 422, $render($invalid)],
    'invalid-reason' => [true, ['id' => '42', 'motivo' => ' ', 'confirmar' => '1'], $row, 422, $render($invalid)],
    'stale-snapshot' => [true, ['id' => '42', 'motivo' => 'Reason', 'confirmar' => '1', 'snapshot' => 'stale'], $row, 409, $render('La reactivación no es posible porque el registro cambió. Recargá la ficha.')],
];
if (isset($argv[1])) {
    [$save, $input, $fixture] = $cases[$argv[1]];
    $_GET = $save ? [] : $input;
    $_POST = $save ? $input : [];
    $_SESSION = [];
    $db = new ReadOnlyPDO($fixture);
    http_response_code(200);
    ob_start();
    (new PersonnelReactivationController(new PersonnelReactivation($db)))->handle(['id_usuario' => 1], $save);
    $body = ob_get_clean();
    echo json_encode(['status' => http_response_code(), 'body' => $body, 'writes' => $db->writes, 'session' => $_SESSION], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    exit;
}
$failed = 0;
foreach ($cases as $name => [, , , $status, $body]) {
    $process = proc_open([PHP_BINARY, __FILE__, $name], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Unable to start child');
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $exit = proc_close($process);
    $expected = ['status' => $status, 'body' => $body, 'writes' => 0, 'session' => []];
    $ok = $exit === 0 && $stderr === '' && json_decode($stdout, true) === $expected;
    echo ($ok ? 'PASS: ' : 'FAIL: ') . $name . "\n";
    if (!$ok) { $failed++; fwrite(STDERR, "exit=$exit stdout=$stdout stderr=$stderr\n"); }
}
echo 'CHECKS: ' . count($cases) . " FAILURES: $failed\n";
exit($failed ? 1 : 0);
