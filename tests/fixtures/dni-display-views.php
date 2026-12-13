<?php
declare(strict_types=1);
define('BASE_PATH', '');
function escape($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'synthetic'; }
class PersonalVoluntario { const ROLES = ['Otra']; }
require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/../../models/WhatsAppContact.php';
class InfantBirthDate { static function today(): string { return '2026-01-01'; } }
$view = $argv[1] ?? '';
$allowed = ['personnel/create', 'personnel/edit', 'personnel/index', 'tutors/create', 'tutors/edit', 'infants/create', 'infants/edit'];
if (!in_array($view, $allowed, true)) { exit(1); }
$error = ''; $dni = ''; $snapshot = 'synthetic'; $account = false;
$values = array_fill_keys(['dni','nombre','apellido','telefono_whatsapp','valor_hora','funcion_operativa'], '');
$values['funcion_operativa'] = 'Otra';
$credentials = ['email'=>'', 'username'=>''];
$row = ['id_voluntario'=>1, 'id_tutor'=>1, 'id_infante'=>1, 'dni'=>'00123456', 'nombre'=>'Test', 'apellido'=>'Test', 'parentesco'=>'Madre', 'telefono_whatsapp'=>'123', 'domicilio_barrio'=>'Test', 'fecha_nacimiento'=>'2020-01-01'];
$formData = $row; $old = []; $spaces = []; $currentYear = 2026;
$detail = false; $filters = []; $result = ['total'=>0, 'limit'=>20, 'rows'=>[]]; $page = 1; $per_page = 20;
if (($argv[2] ?? '') === 'rejected') {
    $error = 'WhatsApp inválido';
    $values['telefono_region'] = $formData['telefono_region'] = 'PY';
    $values['telefono_whatsapp'] = $formData['telefono_whatsapp'] = 'bad phone !';
}
$tutors = [['id_tutor'=>1, 'dni'=>'00123456', 'nombre'=>'Test', 'apellido'=>'Test', 'parentesco'=>'Madre', 'telefono_whatsapp'=>'123', 'domicilio_barrio'=>'Test']];
require __DIR__ . '/../../views/' . $view . '.php';
