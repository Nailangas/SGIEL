<?php
declare(strict_types=1);

// Standalone presentation test: no application bootstrap, session, or database.
define('BASE_PATH', '/test');
function escape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function csrfToken(): string {
    return 'synthetic-csrf';
}
function renderKitchen(array $alerts, array $roster = []): string {
    $date = '2026-01-02';
    $shift = 'Manana';
    $user = null;
    $orden = [
        'total_presentes' => '9',
        'raciones_estandar' => '6',
        'raciones_especiales' => '3',
        'alertas_dieta' => $alerts,
    ];
    ob_start();
    require dirname(__DIR__) . '/views/kitchen/index.php';
    return (string)ob_get_clean();
}
$checks = 0;
function checkPresentation(bool $condition, string $message): void {
    global $checks;
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
    ++$checks;
    echo "PASS $message\n";
}
function sampleAlert(string $restriction): array {
    return [
        'infante' => 'Persona sintética <img src=x> & "Nombre"',
        'salita' => 'Sala <A> & "B"',
        'alergeno' => $restriction,
        'dieta_sustituta' => 'Indicación literal <b> & "dieta"',
        'gravedad' => 'Registrada <alta> & "nivel"',
    ];
}

$html = renderKitchen([sampleAlert('Celiaquía'), sampleAlert('SIN TACC')]);
checkPresentation((bool)preg_match('/<h2[^>]*>.*?Restricciones alimentarias y dietas indicadas.*?<\/h2>/s', $html), 'neutral heading');
checkPresentation((bool)preg_match('/<div[^>]*>\s*MENÚS ESPECIALES\s*<\/div>/', $html) && !str_contains($html, 'MENÚS ESPECIALES (ALERGIAS)'), 'neutral special-menu metric');
checkPresentation(substr_count($html, 'RESTRICCIÓN ALIMENTARIA REGISTRADA') === 2 && !str_contains($html, 'ALÉRGENO PROHIBIDO'), 'each card uses the neutral recorded-restriction label');
foreach (['Celiaquía', 'SIN TACC'] as $literal) {
    checkPresentation(str_contains($html, '<strong class="k-diet-restriction">' . $literal . '</strong>'), "$literal is literal and prominent");
}
foreach (['infante', 'salita', 'dieta_sustituta', 'gravedad'] as $field) {
    $value = sampleAlert('Celiaquía')[$field];
    checkPresentation(str_contains($html, escape($value)) && !str_contains($html, $value), "$field is preserved and escaped");
}
checkPresentation(substr_count($html, '[Severidad: ' . escape(sampleAlert('Celiaquía')['gravedad']) . ']') === 2, 'existing severity remains visible');
checkPresentation(str_contains($html, 'DIETA SUSTITUTA:') && substr_count($html, escape(sampleAlert('Celiaquía')['dieta_sustituta'])) === 2, 'exact indicated diet remains on each card');

foreach (['gluten', 'Maní', '<script>alert("restriction")</script> & literal'] as $restriction) {
    $other = renderKitchen([sampleAlert($restriction)]);
    checkPresentation(str_contains($other, '<strong class="k-diet-restriction">' . escape($restriction) . '</strong>') && !str_contains($other, 'SIN TACC') && !str_contains($other, 'Celiaquía'), "$restriction stays literal without inferred classification");
    if (str_contains($restriction, '<script>')) {
        checkPresentation(!str_contains($other, $restriction), 'restriction markup is escaped');
    }
}
$empty = renderKitchen([]);
checkPresentation(str_contains($empty, 'No se registran infantes con requerimientos dietarios especiales entre los presentes del turno.') && !str_contains($empty, 'class="allergy-alert k-diet-alert"') && !str_contains($empty, 'Persona sintética'), 'empty list has no invented person or card');
foreach ([$html, $empty] as $rendered) {
    preg_match_all('/<div class="k-num">(\d+)<\/div>/', $rendered, $numbers);
    checkPresentation($numbers[1] === ['9', '6', '3'], 'supplied integer totals remain unchanged');
    checkPresentation(str_contains($rendered, 'method="get" action="/test/comedor"') && str_contains($rendered, 'method="post" action="/test/comedor/emitir"') && str_contains($rendered, 'name="csrf" value="synthetic-csrf"') && str_contains($rendered, 'name="fecha" value="2026-01-02"') && str_contains($rendered, 'value="Manana" selected'), 'existing consult/emission forms and selections remain');
}
$styleCss = (string)file_get_contents(dirname(__DIR__) . '/public/style.css');
checkPresentation(str_contains($html, 'k-diet-alert') && str_contains($styleCss, '.k-diet-alert') && str_contains($styleCss, '@media print') && str_contains($styleCss, 'break-inside: avoid'), 'view includes scoped printable card styles');
$rosterHtml = renderKitchen([], [
    ['nombre' => 'Ana <x>', 'apellido' => 'Uno', 'nombre_espacio' => 'Sala & A', 'especial' => 0],
    ['nombre' => 'Beto', 'apellido' => 'Dos', 'nombre_espacio' => 'Sala B', 'especial' => 1],
]);
checkPresentation((bool)preg_match('/<h2[^>]*>\s*Listado de presentes\s*<\/h2>/u', $rosterHtml), 'roster heading');
checkPresentation(str_contains($rosterHtml, '2026-01-02') && str_contains($rosterHtml, 'Mañana'), 'roster date and shift context');
checkPresentation(str_contains($rosterHtml, '<th scope="col">') && str_contains($rosterHtml, 'Ana &lt;x&gt;') && str_contains($rosterHtml, 'Sala &amp; A') && str_contains($rosterHtml, 'Beto') && str_contains($rosterHtml, 'Común') && str_contains($rosterHtml, 'Especial'), 'escaped roster table includes both menus');
checkPresentation(str_contains($empty, 'No hay infantes presentes para la fecha y el turno seleccionados.'), 'empty roster message');
echo "ALL $checks CHECKS PASSED\n";
