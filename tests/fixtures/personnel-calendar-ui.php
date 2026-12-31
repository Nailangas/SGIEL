<?php
declare(strict_types=1);
define('BASE_PATH', '');
function csrfToken(): string { return 'fixture-token'; }
function escape($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
require dirname(__DIR__, 2) . '/vendor/autoload.php';
require dirname(__DIR__, 2) . '/models/PersonalVoluntario.php';
require dirname(__DIR__, 2) . '/models/WhatsAppContact.php';
// The view's optional metadata helper receives synthetic data only; no database is opened.
class Database { public static function getConexion() { return null; } }
class PersonnelWebAccountReset {
    public function __construct($unused) {}
    public function find($id): array { return $id === 1 ? ['username'=>'alice.ejemplo','activo'=>1,'id_usuario'=>1,'usuario_activo'=>1,'password_hash'=>'fixture-secret-hash','pin'=>'fixture-secret-pin'] : []; }
}
$user=['role'=>'SuperAdmin','real_role'=>'SuperAdmin','can_preview_role'=>true];
$detail=false; $filters=['dia'=>'Lunes','turno'=>'Tarde']; $page=1; $per_page=10;
$_GET=['q'=>'alice','turno'=>'Tarde','dia'=>'Lunes','pagina'=>'2'];
$base=['dni'=>'12345678','nombre'=>'Alice','apellido'=>'Ejemplo','funcion_operativa'=>'Auxiliar de Sala','telefono_whatsapp'=>'','asignaciones'=>'','activo'=>1,'valor_hora'=>0];
$result=['total'=>3,'limit'=>10,'rows'=>[
 array_merge($base,['id_voluntario'=>1,'disponibilidad'=>'Lunes Manana, Lunes Tarde, Miercoles Tarde']),
 array_merge($base,['id_voluntario'=>2,'nombre'=>'Operativo','funcion_operativa'=>'Cocina y Comedor','disponibilidad'=>'']),
 array_merge($base,['id_voluntario'=>3,'nombre'=>'Inactivo','activo'=>0,'disponibilidad'=>'Viernes Manana']),
]];
require dirname(__DIR__, 2) . '/views/personnel/index.php';
