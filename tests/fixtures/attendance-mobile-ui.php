<?php
declare(strict_types=1);
define('BASE_PATH', '');
function escape(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-csrf'; }
$mode = $argv[1] ?? 'covered';
$userRole = $mode === 'readonly' ? 'Personal Pedagogico' : 'SuperAdmin';
$user = ['role' => $userRole];
$error = ''; $success = ''; $selectedShift = 'Manana'; $selectedSpaceId = 1;
$rosterSpace = ['id_espacio'=>1, 'turno'=>'Manana', 'nombre_espacio'=>'Sala <script>alert(1)</script> extensa'];
$custody = $mode === 'uncovered' || $mode === 'readonly' ? null : ['id_asignacion'=>9, 'auxiliar_apellido'=>'Ejemplo', 'auxiliar_nombre'=>'Ana'];
$base = ['turno'=>'Manana','nombre_espacio'=>$rosterSpace['nombre_espacio'],'total_matriculados'=>1,'presentes'=>1,'ausentes'=>0,'justificados'=>0,'alergicos'=>1];
$spacesOverview = [array_merge($base, ['id_espacio'=>1,'asignacion'=>['apellido'=>'Ejemplo','nombre'=>'Ana']]), array_merge($base, ['id_espacio'=>2,'nombre_espacio'=>'Sala dos','asignacion'=>null])];
$infants = [['id_infante'=>2,'id_matricula'=>3,'id_asistencia'=>4,'apellido'=>'Prueba','nombre'=>'Infante','dni'=>'00000000','estado_presentismo'=>'Ausente','alergias'=>[['alergeno_prohibido'=>'<img src=x onerror=alert(1)>','dieta_sustituta'=>'Ejemplo']]]];
$departure = ['available'=>true,'count'=>1,'director'=>true,'rows'=>[4=>['present'=>true,'can_register'=>(bool)$custody,'history'=>[]]]];
if ($mode === 'empty') $infants = [];
if ($mode === 'no-restrictions') $infants[0]['alergias'] = [];
if ($mode === 'unavailable') $departure = ['available'=>false];
if ($mode === 'history') $departure['rows'][4] = ['present'=>false,'can_register'=>false,'history'=>[
    ['id_retiro'=>7,'registrado_en'=>'2025-01-02 10:30:00','activo'=>1,'eventos'=>[['tipo'=>'Registro','registrado_en'=>'2025-01-02 10:30:00','id_usuario'=>5,'motivo'=>'']]],
    ['id_retiro'=>8,'registrado_en'=>'2025-01-01 09:00:00','activo'=>null,'eventos'=>[]],
]];
require __DIR__ . '/../../views/attendance/index.php';
