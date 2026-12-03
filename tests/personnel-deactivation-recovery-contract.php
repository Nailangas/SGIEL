<?php
declare(strict_types=1);
const BASE_PATH = '/sgiel';
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'fresh-token'; }
function validCsrf(): bool { return true; }
function redirectTo(string $path): void { throw new RuntimeException('Unexpected redirect'); }
function renderView(string $name, array $data): void {
    if ($name !== 'personnel/deactivate') throw new RuntimeException('Unexpected view');
    extract($data); require __DIR__ . '/../views/personnel/deactivate.php';
}
require __DIR__ . '/../models/PersonnelDeactivation.php';
require __DIR__ . '/../controllers/PersonnelDeactivationController.php';
final class PreviewPDO extends PDO {
    public int $previews = 0;
    public function __construct(public array $row) {}
    public function prepare(string $query, array $options = []): PDOStatement|false {
        $prefixes = ['SELECT id_voluntario,id_usuario,nombre,apellido,activo FROM personal_voluntario', 'SELECT s.id_asignacion', 'SELECT j.id_jornada'];
        if (!isset($prefixes[$this->previews]) || !str_starts_with($query, $prefixes[$this->previews])) throw new RuntimeException('Unexpected SQL: ' . $query);
        return new PreviewStatement($this->row, $this->previews++);
    }
    public function beginTransaction(): bool { throw new RuntimeException('Unexpected transaction'); }
}
final class PreviewStatement extends PDOStatement {
    public function __construct(private array $row, private int $index) {}
    public function execute(?array $params = null): bool { if (($params[0] ?? null) !== 42) throw new RuntimeException('Unexpected parameters'); return true; }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $orientation = PDO::FETCH_ORI_NEXT, int $offset = 0): mixed { return $this->row; }
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array { return []; }
}
$row = ['id_voluntario'=>42, 'id_usuario'=>null, 'nombre'=>'Test', 'apellido'=>'Fixture', 'activo'=>1];
$preview = $row + ['assignments'=>[], 'jornadas'=>[]];
$reason = 'Reason " & <tag>';
if (isset($argv[1])) {
    $case = $argv[1]; $_GET = ['id'=>'42'];
    $_POST = match ($case) {
        'missing' => ['id'=>'42', 'motivo'=>$reason, 'snapshot'=>'posted', 'csrf'=>'old'],
        'nonstring' => ['id'=>'42', 'motivo'=>['bad'], 'confirmar'=>'1', 'snapshot'=>'posted', 'csrf'=>'old'],
        'get' => ['motivo'=>'global post', 'confirmar'=>'1', 'snapshot'=>'posted', 'csrf'=>'old'],
        default => throw new RuntimeException('Unknown case'),
    };
    $_SESSION = []; $db = new PreviewPDO($row); http_response_code(200); ob_start();
    (new PersonnelDeactivationController(new PersonnelDeactivation($db)))->handle(['id_usuario'=>1], $case !== 'get');
    echo json_encode(['status'=>http_response_code(), 'html'=>ob_get_clean(), 'previews'=>$db->previews, 'session'=>$_SESSION], JSON_THROW_ON_ERROR); exit;
}
$failures = 0;
foreach (['missing', 'nonstring', 'get'] as $case) {
    $p = proc_open([PHP_BINARY, __FILE__, $case], [0=>['pipe','r'], 1=>['pipe','w'], 2=>['pipe','w']], $pipes);
    if (!is_resource($p)) throw new RuntimeException('Cannot start child');
    fclose($pipes[0]); $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]); $exit = proc_close($p);
    $data = json_decode($out, true); $dom = new DOMDocument(); $old = libxml_use_internal_errors(true);
    $loaded = is_array($data) && $dom->loadHTML($data['html']); libxml_clear_errors(); libxml_use_internal_errors($old);
    $x = new DOMXPath($dom);
    $input = $x->query('//form//label[contains(., "Motivo de la desvinculación")]/input[@name="motivo"]')->item(0);
    $check = $x->query('//form//label[contains(., "Revisé las advertencias")]/input[@name="confirmar"]')->item(0);
    $snapshot = $x->query('//form/input[@name="snapshot"]')->item(0); $csrf = $x->query('//form/input[@name="csrf"]')->item(0);
    $alerts = $x->query('//*[@role="alert"]'); $expected = $case === 'missing' ? $reason : '';
    $ok = $exit === 0 && $err === '' && $loaded && $data['status'] === ($case === 'get' ? 200 : 422)
        && $data['previews'] === 3 && $data['session'] === [] && $input && $input->getAttribute('value') === $expected
        && $check && !$check->hasAttribute('checked') && $snapshot && $snapshot->getAttribute('value') === PersonnelDeactivation::snapshot($preview)
        && $csrf && $csrf->getAttribute('value') === 'fresh-token'
        && ($case === 'get' ? $alerts->length === 0 : $alerts->length === 1 && $alerts->item(0)->textContent === 'Ingresá un motivo válido y confirmá la baja.')
        && ($case !== 'missing' || str_contains($data['html'], 'Reason &quot; &amp; &lt;tag&gt;'));
    echo ($ok ? 'PASS: ' : 'FAIL: ') . $case . "\n";
    if (!$ok) { $failures++; fwrite(STDERR, "case=$case exit=$exit stderr=$err\n"); }
}
echo 'CHECKS: 3 FAILURES: ' . $failures . "\n"; exit($failures ? 1 : 0);
