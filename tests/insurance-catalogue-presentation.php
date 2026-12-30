<?php
declare(strict_types=1);
define('BASE_PATH', '/test');
function escape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-csrf'; }
function renderInsurance(array $policies): string {
    $coverages = ['Edilicio EBY', 'Responsabilidad Civil', 'Accidentes Personales Voluntariado'];
    $versionsByPolicy = [];
    $user = null;
    ob_start();
    require dirname(__DIR__) . '/views/insurance/index.php';
    return (string) ob_get_clean();
}
$checks = 0;
function checkCatalogue(bool $condition, string $message): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $message);
    ++$checks;
    echo "PASS $message\n";
}
$empty = renderInsurance([]);
checkCatalogue(str_contains($empty, 'id="insurance-catalogue"') && str_contains($empty, 'Catálogo orientativo'), 'guide heading');
checkCatalogue(str_contains($empty, 'Detalle de Pólizas Registradas') && str_contains($empty, 'No hay pólizas de seguro registradas en el sistema.'), 'separate empty registered policies');
preg_match('~<details class="sgiel-accordion"[^>]*>(.*?)</details>~s', $empty, $match);
$guide = $match[1] ?? '';
foreach (['Coberturas para consultar', 'Responsabilidad civil', 'Accidentes personales', 'niños', 'voluntarios', 'incendio', 'responsabilidad locativa', 'robo', 'Salidas y traslados', 'extensión territorial', 'actividades', 'Si existe personal en relación de dependencia', 'Esta guía no acredita contratación, vigencia ni cobertura de un siniestro.', 'Para establecimientos comprendidos', 'Ordenanza III - N° 229', 'artículo 19'] as $text) {
    checkCatalogue(str_contains($guide, $text), "guide includes $text");
}
checkCatalogue(str_contains($guide, 'no son automáticas') && str_contains($guide, 'Revisá condiciones, exclusiones, sumas, personas y actividades cubiertas con la aseguradora o productor habilitado.'), 'limitations and consultation');
checkCatalogue(str_contains($guide, 'https://digesto.hcdposadas.gob.ar/uploads/textos_definitivos_consolidacion/III%20-%20N%C2%BA%20229.pdf'), 'official source');
checkCatalogue(!str_contains($guide, '<form') && !str_contains($guide, '<select') && !str_contains($guide, 'obligatoria') && !str_contains($guide, 'recomendada'), 'guide is static and makes no unconditional mandatory or recommended claim');
$policy = ['id_poliza' => 7, 'numero_poliza' => '<POL & 7>', 'compania_aseguradora' => 'Aseguradora <x>', 'tipo_cobertura' => 'Responsabilidad Civil', 'fecha_vigencia_desde' => '2026-01-01', 'fecha_vencimiento' => '2027-01-01', 'estado_poliza' => 'Vigente'];
$filled = renderInsurance([$policy]);
checkCatalogue(str_contains($filled, '&lt;POL &amp; 7&gt;') && str_contains($filled, 'Aseguradora &lt;x&gt;') && !str_contains($filled, '<POL & 7>') && !str_contains($filled, 'No hay pólizas de seguro registradas en el sistema.'), 'actual policy appears escaped');
preg_match_all('~<select name="tipo_cobertura"[^>]*>\s*<option(.*?)</select>~s', $filled, $selects);
$selects[1] = array_map(static fn(string $s): string => '<option' . $s, $selects[1]);
checkCatalogue(count($selects[1]) === 2, 'existing create and noscript coverage selects');
foreach ($selects[1] as $select) {
    preg_match_all('~<option value="([^"]*)">~', $select, $options);
    checkCatalogue($options[1] === ['Edilicio EBY', 'Responsabilidad Civil', 'Accidentes Personales Voluntariado'], 'coverage choices unchanged');
}
echo "ALL $checks CHECKS PASSED\n";
