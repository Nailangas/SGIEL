<?php
declare(strict_types=1);
// Focused synthetic render contract; no database connection or production data.
define('BASE_PATH', '');
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
final class InfantRegistry { public const STATES = []; }
$_SESSION = []; $_GET = []; $_SERVER['REQUEST_URI'] = '/infantes';
$row = ['id_infante'=>1,'dni'=>'11111111','nombre'=>'Infante','apellido'=>'Prueba','edad'=>4,'nombre_espacio'=>'Sala','turno'=>'Manana','estado_expediente'=>'Activo','tutor_apellido'=>'Contacto','tutor_nombre'=>'Ejemplo','tutor_dni'=>'99887766','tutor_domicilio'=>'DOMICILIO_SECRETO','tutor_parentesco'=>'Madre','tutor_telefono'=>'555123'];
$filters = array_fill_keys(['dni','nombre','dni_tutor','apellido_tutor','id_espacio','turno','estado'], '');
$result=['rows'=>[$row], 'total'=>1, 'limit'=>20]; $spaces=[]; $page=1; $success='';
function renderIndex(bool $admin): string {
    global $row,$filters,$result,$spaces,$page,$success;
    $canManageInfants=$admin; $user=['role'=>$admin?'SuperAdmin':'Personal Pedagogico'];
    ob_start(); require __DIR__.'/../views/infants/index.php'; return ob_get_clean();
}
function check(bool $ok,string $label): void { if (!$ok) { fwrite(STDERR,"FAIL $label\n"); exit(1); } echo "PASS $label\n"; }
$aux=renderIndex(false);
check(!str_contains($aux,'99887766') && !str_contains($aux,'DOMICILIO_SECRETO'), 'auxiliary search HTML and quick payload omit tutor DNI and address');
check(str_contains($aux,'Contacto') && str_contains($aux,'555123'), 'auxiliary retains contact name and phone');
$director=renderIndex(true);
check(str_contains($director,'99887766') && str_contains($director,'DOMICILIO_SECRETO'), 'director retains tutor details');
