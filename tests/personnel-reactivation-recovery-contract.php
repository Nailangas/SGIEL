<?php
declare(strict_types=1);
const BASE_PATH = '/sgiel';
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'token'; }
function validCsrf(): bool { return true; }
function redirectTo(string $path): void { throw new RuntimeException('Unexpected redirect'); }
function renderView(string $name, array $data): void {
    if ($name !== 'personnel/reactivate') throw new RuntimeException('Unexpected view');
    extract($data);
    require __DIR__ . '/../views/personnel/reactivate.php';
}
require __DIR__ . '/../models/PersonnelReactivation.php';
require __DIR__ . '/../controllers/PersonnelReactivationController.php';
final class RecoveryPDO extends PDO {
    public int $previews = 0;
    public function __construct(public array $row) {}
    public function prepare(string $query, array $options = []): PDOStatement|false {
        if (!str_starts_with($query, 'SELECT p.id_voluntario,') || !str_contains($query, 'WHERE p.id_voluntario = ?') || ++$this->previews !== 1) throw new RuntimeException('Unexpected SQL: ' . $query);
        return new RecoveryStatement($this->row);
    }
    public function beginTransaction(): bool { throw new RuntimeException('Unexpected transaction'); }
}
final class RecoveryStatement extends PDOStatement {
    public function __construct(private array $row) {}
    public function execute(?array $params = null): bool { if ($params !== [42]) throw new RuntimeException('Unexpected parameters'); return true; }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $orientation = PDO::FETCH_ORI_NEXT, int $offset = 0): mixed { return $this->row; }
}
$row = ['id_voluntario'=>42, 'id_usuario'=>null, 'dni'=>'12345678', 'nombre'=>'Test', 'apellido'=>'Fixture', 'funcion_operativa'=>'Auxiliar', 'activo'=>0, 'username'=>null, 'usuario_activo'=>null];
$reason = 'Reason " & <tag>';
if (isset($argv[1])) {
    $case = $argv[1];
    $_GET = ['id'=>'42'];
    $_POST = match ($case) {
        'missing' => ['id'=>'42', 'motivo'=>$reason, 'snapshot'=>'posted'],
        'nonstring' => ['id'=>'42', 'motivo'=>['bad'], 'confirmar'=>'1', 'snapshot'=>'posted'],
        'get' => ['motivo'=>'global post', 'confirmar'=>'1', 'snapshot'=>'posted'],
        default => throw new RuntimeException('Unknown case'),
    };
    $_SESSION = [];
    $db = new RecoveryPDO($row);
    http_response_code(200);
    ob_start();
    (new PersonnelReactivationController(new PersonnelReactivation($db)))->handle(['id_usuario'=>1], $case !== 'get');
    $html = ob_get_clean();
    echo json_encode(['status'=>http_response_code(), 'html'=>$html, 'previews'=>$db->previews, 'session'=>$_SESSION], JSON_THROW_ON_ERROR);
    exit;
}
$failures = 0;
foreach (['missing', 'nonstring', 'get'] as $case) {
    $p = proc_open([PHP_BINARY, __FILE__, $case], [0=>['pipe','r'], 1=>['pipe','w'], 2=>['pipe','w']], $pipes);
    if (!is_resource($p)) throw new RuntimeException('Cannot start child');
    fclose($pipes[0]); $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]); $exit = proc_close($p);
    $data = json_decode($out, true);
    $dom = new DOMDocument(); $old = libxml_use_internal_errors(true);
    $loaded = is_array($data) && $dom->loadHTML($data['html']);
    libxml_clear_errors(); libxml_use_internal_errors($old);
    $x = new DOMXPath($dom);
    $input = $x->query('//form//input[@name="motivo"]')->item(0);
    $check = $x->query('//form//input[@name="confirmar"]')->item(0);
    $snapshot = $x->query('//form/input[@name="snapshot"]')->item(0);
    $alert = $x->query('//*[@role="alert"]');
    $expected = $case === 'missing' ? $reason : '';
    $ok = $exit === 0 && $err === '' && $loaded && $data['status'] === ($case === 'get' ? 200 : 422)
        && $data['previews'] === 1 && $data['session'] === [] && $input && $input->getAttribute('value') === $expected
        && $check && !$check->hasAttribute('checked') && $snapshot && $snapshot->getAttribute('value') === PersonnelReactivation::snapshot($row)
        && ($case === 'get' ? $alert->length === 0 : $alert->length === 1 && $alert->item(0)->textContent === 'Ingresá un motivo válido y confirmá la reactivación.')
        && ($case !== 'missing' || str_contains($data['html'], 'Reason &quot; &amp; &lt;tag&gt;'));
    echo ($ok ? 'PASS: ' : 'FAIL: ') . $case . "\n";
    if (!$ok) { $failures++; fwrite(STDERR, "case=$case exit=$exit stderr=$err\n"); }
}
echo 'CHECKS: 3 FAILURES: ' . $failures . "\n";
exit($failures ? 1 : 0);
