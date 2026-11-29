<?php
declare(strict_types=1);
// Render the real view with synthetic rows only; no database or application configuration.
define('BASE_PATH', '');
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'fixture-csrf'; }
class InfantRegistry { public const STATES = ['Aspirante','Activo','Baja Logica']; }
$filters = array_fill_keys(['dni','nombre','dni_tutor','apellido_tutor','id_espacio','turno','estado'], '');
$spaces=[]; $page=1; $success=''; $_SESSION=[]; $_GET=[];
$result=['total'=>1,'limit'=>10,'rows'=>[[
 'id_infante'=>1,'id_matricula'=>1,'dni'=>'12345678','apellido'=>'Fixture','nombre'=>'Niña',
 'edad'=>4,'nombre_espacio'=>'Sala A','turno'=>'Manana','estado_expediente'=>'Activo',
 'tutor_apellido'=>'Tutor','tutor_nombre'=>'Prueba','tutor_telefono'=>'0','tutor_dni'=>'12345678',
 'tutor_domicilio'=>'PRIVATE-ADDRESS','tutor_parentesco'=>'PRIVATE-RELATION','preventivo'=>[]
]]];
$render = static function(bool $admin) use ($filters,$spaces,$page,$success,$result): string {
 $canManageInfants=$admin; ob_start(); require dirname(__DIR__).'/views/infants/index.php'; return ob_get_clean();
};
$admin=$render(true); $aux=$render(false);
$checks=[
 'director individual modal'=>str_contains($admin,'Gestionar Estado / Baja Lógica del Expediente'),
 'director compact action'=>str_contains($admin,'title="Baja lógica / Reactivar"'),
 'reason required'=>str_contains($admin,'name="motivo"') && str_contains($admin,'required'),
 'auxiliary no state modal'=>!str_contains($aux,'Gestionar Estado / Baja Lógica del Expediente'),
 'auxiliary no private payload'=>!str_contains($aux,'PRIVATE-ADDRESS') && !str_contains($aux,'PRIVATE-RELATION'),
];
$failed=0; foreach($checks as $label=>$ok) { echo ($ok?'PASS ':'FAIL ').$label."\n"; if (!$ok) $failed++; }
echo 'CHECKS '.count($checks)." FAILURES $failed\n"; exit($failed ? 1 : 0);
