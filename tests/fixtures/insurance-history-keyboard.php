<?php
const BASE_PATH = '';
function escape($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken() { return 'synthetic-csrf'; }
$action = $argv[1] ?? 'editar';
$revision = 'synthetic-revision';
$policy = ['id_poliza'=>42, 'numero_poliza'=>'SYN-42', 'compania_aseguradora'=>'Prueba & Cía', 'tipo_cobertura'=>'Edilicio EBY', 'fecha_vigencia_desde'=>'2025-01-01', 'fecha_vencimiento'=>'2026-01-01', 'estado_poliza'=>'Vigente'];
$coverages = ['Edilicio EBY', 'Otro'];
$before = $policy;
$before['compania_aseguradora'] = str_repeat('AnteriorSinEspacios', 10) . ' <script>';
$after = $policy;
$after['compania_aseguradora'] = str_repeat('PosteriorSinEspacios', 10) . ' & fin';
$versions = [['version'=>1, 'operacion'=>'actualizar', 'capturado_en'=>'2025-01-01', 'id_usuario'=>7, 'origen_anterior'=>'baseline', 'anterior'=>json_encode($before), 'posterior'=>json_encode($after)]];
if (($argv[3] ?? '') === 'empty') $versions = [];
ob_start();
if (isset($argv[2]) && $argv[2] !== '-') {
    $source = file_get_contents($argv[2]);
    $source = str_replace('__DIR__', var_export(realpath(__DIR__ . '/../../views/insurance'), true), $source);
    eval('?>' . $source);
} else {
    require __DIR__ . '/../../views/insurance/edit.php';
}
$html = ob_get_clean();
echo str_replace('</main>', '<button type="button" id="after-history">Control posterior de prueba</button></main>', $html);
