<?php
declare(strict_types=1);
define('BASE_PATH', '');
require dirname(__DIR__) . '/models/MedicalRecord.php';
function escape(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-token'; }
$r = ['infante'=>['id_infante'=>1,'nombre'=>'Test','apellido'=>'Fixture','dni'=>'123'], 'ficha'=>['id_ficha'=>1], 'vacunas'=>[['nombre_vacuna'=>'Histórica <especial>', 'dosis'=>'Especial', 'estado_vacunacion'=>'Pendiente']], 'alergias'=>[], 'aptos'=>[], 'cardio'=>[]];
$error = $success = ''; $userRole = 'SuperAdmin'; $canAddApto = $canAddVaccine = true;
ob_start(); require dirname(__DIR__) . '/views/medical/index.php'; $html = ob_get_clean();
$checks = 0;
function suggestionCheck(bool $condition, string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL ' . $label);
    ++$checks; echo "PASS $label\n";
}
suggestionCheck(str_contains($html, 'list="vaccine-names"') && str_contains($html, '<datalist id="vaccine-names">'), 'vaccine text input offers a local datalist');
suggestionCheck(str_contains($html, 'Quíntuple (o pentavalente)') && str_contains($html, 'Neumococo conjugada'), 'official source names rendered');
suggestionCheck(str_contains($html, 'list="vaccine-doses"') && str_contains($html, 'value="Única"') && str_contains($html, 'value="Refuerzo"'), 'documented dose suggestions rendered');
suggestionCheck((bool)preg_match('/<input[^>]+type="text"[^>]+name="nombre_vacuna"/', $html) && str_contains($html, 'Histórica &lt;especial&gt;'), 'free text and escaped historical name preserved');
suggestionCheck(str_contains($html, 'no reemplazan la indicación del equipo de salud') && str_contains($html, 'argentina.gob.ar/salud/vacunas/vacunacion-lactantes'), 'official reference and non-prescriptive guidance displayed');
echo "ALL $checks CHECKS PASSED\n";
