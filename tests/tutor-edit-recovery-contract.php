<?php
declare(strict_types=1);
// Real controller/model/view; synthetic read-only PDO, not HTTP or a real database.
error_reporting(E_ALL);
set_error_handler(static function ($severity, $message) { throw new ErrorException($message, 0, $severity); });
define('BASE_PATH', '');
foreach (['WhatsAppContact', 'TutorRegistry', 'TutorEditing', 'DirectorPolicy'] as $class) require __DIR__ . '/../models/' . $class . '.php';
require __DIR__ . '/../controllers/TutorEditingController.php';
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-token'; }
function validCsrf(): bool { return true; }
function renderView(string $view, array $data): void { extract($data); require __DIR__ . '/../views/' . $view . '.php'; }
function redirectTo(string $url): void { throw new RuntimeException('Unexpected redirect'); }
final class ReadStatement extends PDOStatement {
    public function __construct(private string $sql) {}
    public function execute(?array $params = null): bool {
        if ($params !== [str_contains($this->sql, 'personal_voluntario') ? 7 : 1]) throw new RuntimeException('Unexpected parameters');
        return true;
    }
    public function fetchColumn(int $column = 0): mixed { return 1; }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed {
        return ['id_tutor' => 1, 'dni' => '12345678', 'nombre' => 'Stored', 'apellido' => 'Synthetic', 'parentesco' => 'Tutor', 'telefono_whatsapp' => '+5491134567890', 'domicilio_barrio' => 'Stored district', 'email' => 'stored@example.invalid'];
    }
}
final class ReadPDO extends PDO {
    public function __construct() {}
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false {
        if ($query !== 'SELECT email FROM tutor_responsable WHERE 1 = 0') throw new RuntimeException('Unexpected query');
        return new ReadStatement($query);
    }
    public function prepare(string $query, array $options = []): PDOStatement|false {
        if (!str_starts_with($query, 'SELECT id_voluntario FROM personal_voluntario') && !str_starts_with($query, 'SELECT id_tutor, dni, nombre')) throw new RuntimeException('Unexpected SQL');
        return new ReadStatement($query);
    }
    public function beginTransaction(): bool { throw new RuntimeException('Unexpected transaction'); }
}
$db = new ReadPDO();
$controller = new TutorEditingController(new TutorEditing($db), new DirectorPolicy($db));
$base = ['id' => '1', 'csrf' => 'synthetic-token', 'dni' => '12345678', 'nombre' => 'Changed <name>', 'apellido' => 'Synthetic', 'parentesco' => 'Tutor', 'telefono_whatsapp' => 'bad', 'domicilio_barrio' => 'New district', 'email' => 'new@example.invalid', 'id_tutor' => '99'];
$failures = 0; ob_start();
foreach (['invalid' => $base, 'array' => array_replace($base, ['nombre' => ['bad']])] as $case => $post) {
    $_POST = $post; $_GET = []; http_response_code(200); ob_start();
    $controller->handle(['id_usuario' => 7], true); $html = ob_get_clean();
    $expected = $case === 'array' ? '' : 'Changed &lt;name&gt;';
    $ok = http_response_code() === 422 && str_contains($html, '<form method="post" action="/tutores/editar">')
        && str_contains($html, 'role="alert">Datos inválidos o DNI ya registrado. Revisá los campos.')
        && str_contains($html, 'name="nombre" maxlength="80" value="' . $expected . '"')
        && str_contains($html, 'name="domicilio_barrio" maxlength="150" value="New district"')
        && str_contains($html, 'name="email" maxlength="120" value="new@example.invalid"')
        && str_contains($html, 'name="id" value="1"') && str_contains($html, 'name="csrf" value="synthetic-token"');
    echo ($ok ? 'PASS ' : 'FAIL ') . $case . " recovery (status " . http_response_code() . ")\n"; if (!$ok) $failures++;
}
$_GET = ['id' => '1']; $_POST = $base; http_response_code(200); ob_start();
$controller->handle(['id_usuario' => 7]); $html = ob_get_clean();
$ok = http_response_code() === 200 && str_contains($html, 'name="nombre" maxlength="80" value="Stored"') && !str_contains($html, 'Changed &lt;name&gt;') && !str_contains($html, 'role="alert"');
echo ($ok ? 'PASS' : 'FAIL') . " GET ignores POST\n"; if (!$ok) $failures++;
echo 'CHECKS 3 FAILURES ' . $failures . "\n";
ob_end_flush();
exit($failures ? 1 : 0);
