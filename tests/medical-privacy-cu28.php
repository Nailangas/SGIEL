<?php
declare(strict_types=1);
$checks = 0; $failures = 0;
function check(bool $ok, string $label): void {
    global $checks, $failures;
    $checks++; if (!$ok) $failures++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
}
function requestAs(int $actor, string $role, string $id = '1'): array {
    $process = proc_open([PHP_BINARY, __DIR__ . '/fixtures/medical-privacy-cu28-router.php', (string)$actor, $role, $id],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Cannot start fixture');
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $exit = proc_close($process);
    if ($exit !== 0 || $err !== '') throw new RuntimeException("Fixture exit=$exit stderr=$err stdout=$out");
    return json_decode($out, true, 512, JSON_THROW_ON_ERROR);
}
function preventiveBody(bool $hasFicha = true): string {
    return '<!doctype html><html lang="es"><meta charset="utf-8"><title>Prevención — SGIEL</title><main>'
        . '<h1>Información preventiva</h1><h2>CU28, ' . ($hasFicha ? 'Sintético' : 'Sin ficha') . '</h2>'
        . '<h3>Alergias activas</h3>'
        . ($hasFicha ? '<ul><li>Maní &lt;preventivo&gt; | Menú seguro | Severa</li></ul>' : '<p>Sin alergias activas registradas.</p>')
        . '<h3>Alertas preventivas vinculadas</h3>'
        . ($hasFicha ? '<ul><li>Dosis Pendiente</li></ul>' : '<p>Sin alertas preventivas vinculadas.</p>')
        . '</main></html>';
}
try {
    $r = requestAs(2, 'Personal Pedagogico');
    check($r['status'] === 200 && $r['body'] === preventiveBody(), 'linked active auxiliary exact preventive response');
    check(!str_contains($r['body'], 'SECRET_') && !str_contains($r['body'], '<form'), 'no clinical history, inactive allergy, flash or mutation form');
    $forbidden = array_filter($r['reads'], fn($q) => preg_match('/SELECT \*|apto_fisico|estudio_cardiograma|grupo_sanguineo|observaciones|resultado_diagnostico|indicaciones_cuidado|nombre_vacuna|a\.mensaje/i', $q));
    check($forbidden === [], 'restricted request never selects forbidden fields');
    check($r['unchanged'] && $r['session_unchanged'], 'preventive request preserves all stored rows, sequences and session flashes');
    check($r['dossier'] === ['nivel' => 'preventivo', 'alergias' => [['alergeno_prohibido' => 'Maní <preventivo>', 'nivel_gravedad' => 'Severa', 'dieta_sustituta' => 'Menú seguro']], 'alertas' => [['tipo_alerta' => 'Dosis Pendiente']]], 'existing dossier projection preserved exactly');
    foreach ([[3,'Personal Pedagogico'],[4,'SuperAdmin'],[5,'Personal Pedagogico'],[99,'Personal Pedagogico'],[99,'SuperAdmin']] as [$actor,$role]) {
        $r = requestAs($actor, $role);
        check($r['status'] === 403 && $r['body'] === 'Acceso denegado.' && $r['unchanged'] && $r['session_unchanged'], "actor $actor/$role exact denial without stored/counter/session effects");
        check(count(array_filter($r['reads'], fn($q) => preg_match('/ficha_medica|alergia_infante|vacuna_infante|apto_fisico|estudio_cardiograma/i', $q))) === 0, "actor $actor no medical reads on denial");
    }
    $r = requestAs(1, 'SuperAdmin');
    check($r['status'] === 200 && $r['unchanged'], 'active Directora SuperAdmin full response with unchanged stored state');
    foreach (['SECRET_BASIC','SECRET_INACTIVE','SECRET_PENDING','SECRET_APPLIED','SECRET_APTO','SECRET_DIAGNOSIS','SECRET_INDICATIONS','Actualizar Datos Basales','+ Registrar Apto Físico'] as $field) {
        check(str_contains($r['body'], $field), "Director preserves $field");
    }
    check($r['dossier']['nivel'] === 'completo' && $r['dossier']['aptos'][0]['observaciones'] === 'SECRET_APTO', 'Director dossier still complete');
    foreach ([['bad',400,'Identificador inválido.'],['999',404,'Infante no encontrado.']] as [$id,$status,$body]) {
        $r = requestAs(1, 'SuperAdmin', $id);
        check($r['status'] === $status && $r['body'] === $body && $r['unchanged'], "Director existing error $status preserved");
    }
    $r = requestAs(2, 'Personal Pedagogico', '2');
    check($r['status'] === 200 && $r['body'] === preventiveBody(false) && $r['unchanged'], 'auxiliary without ficha exact empty preventive response, no diagnosis invented');
    echo "CHECKS=$checks FAILURES=$failures\n";
    exit($failures ? 1 : 0);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n"); exit(1);
}
