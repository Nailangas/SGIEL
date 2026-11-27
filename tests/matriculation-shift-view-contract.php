<?php
declare(strict_types=1);

const BASE_PATH = '/sgiel';
function escape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-token'; }
function renderView(string $view, array $data): void {
    if ($view !== 'infants/matriculate') throw new RuntimeException('Unexpected view');
    // CLI filter_input does not populate GET; supply only the selected infant to the real view.
    $data['infante'] = ['id_infante' => 42, 'dni' => '12345678', 'nombre' => 'Ana', 'apellido' => 'Prueba'];
    extract($data);
    require __DIR__ . '/../views/infants/matriculate.php';
}
require __DIR__ . '/../models/InfantMatriculation.php';
require __DIR__ . '/../controllers/MatriculationController.php';

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE espacio_formativo (id_espacio INTEGER, nombre_espacio TEXT, turno TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER)');
$db->exec("INSERT INTO espacio_formativo VALUES (11, 'Sala <Sol>', 'Manana', 20, 3), (12, 'Sala <Sol>', 'Tarde', 25, 7), (13, 'Otra', NULL, 10, 1)");
$_SESSION = [];
ob_start();
(new MatriculationController(new InfantMatriculation($db), $db))->form([]);
$html = ob_get_clean();

$checks = [
    'morning option and escaped name' => preg_match('/<option value="11">\s*Sala &lt;Sol&gt;\s*[-—–]\s*Mañana\s*\(Vacantes libres: 3 de 20\)\s*<\/option>/u', $html),
    'afternoon option and escaped name' => preg_match('/<option value="12">\s*Sala &lt;Sol&gt;\s*[-—–]\s*Tarde\s*\(Vacantes libres: 7 de 25\)\s*<\/option>/u', $html),
    'unknown shift fallback' => preg_match('/<option value="13">\s*Otra\s*[-—–]\s*Turno no disponible\s*\(Vacantes libres: 1 de 10\)\s*<\/option>/u', $html),
    'infant identity' => str_contains($html, 'Prueba, Ana (DNI 12345678)'),
    'post action' => str_contains($html, '<form method="post" action="/sgiel/infantes/matricular">'),
    'csrf' => str_contains($html, 'name="csrf" value="synthetic-token"'),
    'infant id' => str_contains($html, 'name="id_infante" value="42"'),
    'school year' => str_contains($html, 'name="ciclo_lectivo" value="' . date('Y') . '" min="2020" max="2035" required'),
    'room selector' => str_contains($html, '<select name="id_espacio" required'),
    'placeholder unchanged' => str_contains($html, '<option value="">Seleccione salita...</option>'),
    'no separate shift field' => !preg_match('/\bname="turno"/', $html),
    'only expected form fields' => preg_match_all('/\bname="(csrf|id_infante|ciclo_lectivo|id_espacio)"/', $html) === 4 && !preg_match('/\bname="(?!viewport"|csrf"|id_infante"|ciclo_lectivo"|id_espacio")[^"]+"/', $html),
];
$failed = 0;
foreach ($checks as $label => $ok) {
    if (!$ok) { fwrite(STDERR, "FAIL: $label\n"); $failed++; }
}
if ($failed) exit(1);
echo "PASS: matriculation shift view contract\n";
