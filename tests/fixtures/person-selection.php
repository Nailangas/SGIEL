<?php
declare(strict_types=1);
// Render the real template unchanged from an owned temporary mirror; only shared layouts are stubbed.
$root = $argv[1]; $kind = $argv[2]; $filter = $argv[3];
if (!in_array($kind, ['personnel', 'infants'], true) || !in_array($filter, ['all', 'one'], true)) exit(2);
$repo = dirname(__DIR__, 2);
if (!is_dir("$root/views/$kind")) mkdir("$root/views/$kind", 0700, true);
if (!is_dir("$root/views/layout")) mkdir("$root/views/layout", 0700, true);
copy("$repo/views/$kind/index.php", "$root/views/$kind/index.php");
if ($kind === 'personnel') {
    if (is_file("$repo/views/personnel/availability_pills.php")) {
        copy("$repo/views/personnel/availability_pills.php", "$root/views/personnel/availability_pills.php");
    }
    if (is_file("$repo/views/personnel/phone-country.php")) {
        copy("$repo/views/personnel/phone-country.php", "$root/views/personnel/phone-country.php");
    }
    if (!is_dir("$root/models")) mkdir("$root/models", 0700, true);
    if (is_file("$repo/models/PersonnelWebCredentials.php")) {
        copy("$repo/models/PersonnelWebCredentials.php", "$root/models/PersonnelWebCredentials.php");
    }
}
file_put_contents("$root/views/layout/header.php", '<!doctype html><html><head><meta charset="utf-8"></head><body><main>');
file_put_contents("$root/views/layout/nav.php", '');
$jsFile = $kind === 'personnel' ? "$repo/public/personnel-ui.js" : "$repo/public/infants-ui.js";
$js = is_file($jsFile) ? '<script>' . file_get_contents($jsFile) . '</script>' : '';
file_put_contents("$root/views/layout/footer.php", "</main>{$js}</body></html>");
define('BASE_PATH', '');
function escape($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return str_repeat('a', 64); }
class PersonalVoluntario { const ROLES = ['Auxiliar de Sala']; }
class InfantRegistry { const STATES = ['Activo']; }
class WhatsAppContact { static function url(string $s) { return null; } static function example(string $country = 'AR'): string { return ''; } }
$detail = false; $page = 1; $per_page = 20; $user = ['role'=>'SuperAdmin']; $canManageInfants = true; $spaces = [];
if ($kind === 'personnel') {
    $filters = ['nombre'=>$filter === 'one' ? 'Alfa' : '', 'estado'=>'1'];
    $rows = [];
    foreach ([1=>'Alfa', 2=>'Beta'] as $id=>$name) $rows[] = ['id_voluntario'=>$id,'dni'=>'3000000'.$id,'nombre'=>$name,'apellido'=>'Prueba','funcion_operativa'=>'Auxiliar de Sala','telefono_whatsapp'=>'','asignaciones'=>'','disponibilidad'=>'','activo'=>1];
} else {
    $filters = ['dni'=>'','nombre'=>$filter === 'one' ? 'Alfa' : '', 'dni_tutor'=>'','id_espacio'=>'','turno'=>'','estado'=>''];
    $rows = [];
    foreach ([1=>'Alfa', 2=>'Beta', 3=>'Gamma'] as $id=>$name) $rows[] = ['id_infante'=>$id,'id_matricula'=>$id === 3 ? 0 : 100+$id,'dni'=>'4000000'.$id,'nombre'=>$name,'apellido'=>'Prueba','edad'=>3,'nombre_espacio'=>'Sala A','turno'=>'Manana','estado_expediente'=>'Activo','tutor_apellido'=>'Tutor','tutor_nombre'=>'Prueba','tutor_dni'=>'50000000','tutor_telefono'=>''];
}
if ($filter === 'one') $rows = array_slice($rows, 0, 1);
$result = ['rows'=>$rows, 'total'=>count($rows), 'limit'=>20];
require "$root/views/$kind/index.php";
