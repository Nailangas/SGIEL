<?php
declare(strict_types=1);

const BASE_PATH = '/synthetic';
function escape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-token'; }

function renderAttendance(array $spacesOverview, string $userRole): string {
    $error = $success = '';
    $selectedShift = 'Manana';
    $selectedSpaceId = null;
    $rosterSpace = null;
    $user = null;
    ob_start();
    require __DIR__ . '/../views/attendance/index.php';
    return ob_get_clean();
}
function check(bool $condition, string $message): void {
    if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); }
    echo "PASS: $message\n";
}
function card(string $html, string $name): string {
    $start = strpos($html, '<h3 style=', strpos($html, 'Tablero General'));
    while ($start !== false) {
        $end = strpos($html, '</h3>', $start);
        if (str_contains(substr($html, $start, $end - $start), $name)) {
            return substr($html, $end, strpos($html, 'Tomar / Ver Asistencia', $end) - $end);
        }
        $start = strpos($html, '<h3 style=', $end);
    }
    return '';
}
function countShown(string $card, string $label, int $value): bool {
    return (bool)preg_match('/' . preg_quote($label, '/') . ':\s*<strong(?:\s+[^>]*)?>' . $value . '<\/strong>/', $card);
}
$base = ['turno' => 'Manana', 'asignacion' => null, 'alergicos' => 0];
$spaces = [
    $base + ['id_espacio' => 1, 'nombre_espacio' => 'Sala Uno', 'total_matriculados' => 8, 'presentes' => 5, 'ausentes' => 3, 'justificados' => 0],
    $base + ['id_espacio' => 2, 'nombre_espacio' => 'Sala Dos', 'total_matriculados' => 12, 'presentes' => 6, 'ausentes' => 2, 'justificados' => 4],
];
$html = renderAttendance($spaces, 'SuperAdmin');
$one = card($html, 'Sala Uno');
$two = card($html, 'Sala Dos');
check(countShown($one, 'Justificados', 0), 'default zero shown on first card');
check(countShown($two, 'Justificados', 4), 'nonzero shown on second card');
check(substr_count($html, 'Justificados:') === 2, 'one justified count per card');
check(countShown($one, 'Presentes', 5) && countShown($one, 'Ausentes', 3), 'first card present and absent preserved');
check(countShown($two, 'Presentes', 6) && countShown($two, 'Ausentes', 2), 'second card present and absent preserved');
$hidden = renderAttendance($spaces, 'Auxiliar de Sala');
check(!str_contains($hidden, 'Tablero General de Salitas') && !str_contains($hidden, 'Justificados:'), 'overview hidden by view role condition');
