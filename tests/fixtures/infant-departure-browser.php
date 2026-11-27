<?php
declare(strict_types=1);
define('BASE_PATH', '');
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-token'; }
$scenario = $argv[1] ?? '';
if (!in_array($scenario, ['auxiliary', 'active', 'inactive', 'unavailable'], true)) exit(1);
$error = $success = ''; $spacesOverview = []; $selectedSpaceId = $selectedShift = null;
$userRole = $scenario === 'auxiliary' ? 'Personal Pedagogico' : 'Directora';
$user = ['role' => $userRole, 'activo' => 1];
$custody = ['id_asignacion' => 12, 'turno' => 'Manana', 'nombre_espacio' => 'Sala ficticia'];
$rosterSpace = $custody;
$infants = [['id_matricula'=>4, 'id_asistencia'=>34, 'nombre'=>'Ficticia', 'apellido'=>'Cometa', 'dni'=>'12345678', 'estado_presentismo'=>'Presente', 'alergias'=>[]]];
$history = [['id_retiro'=>56, 'activo'=>$scenario === 'inactive' ? null : 1, 'registrado_en'=>'2026-01-01 10:00:00',
    'eventos'=>[['tipo'=>'Registro', 'registrado_en'=>'2026-01-01 10:00:00', 'id_usuario'=>'<img src=x onerror=alert(1)>', 'motivo'=>'<script>alert(1)</script>']]]];
$departure = ['available'=>$scenario !== 'unavailable', 'count'=>1, 'director'=>$scenario !== 'auxiliary',
    'rows'=>[34=>['present'=>true, 'can_register'=>$scenario === 'auxiliary', 'history'=>$scenario === 'auxiliary' ? [] : $history]]];
require dirname(__DIR__, 2) . '/views/attendance/index.php';
