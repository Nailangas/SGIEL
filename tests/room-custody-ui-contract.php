<?php
declare(strict_types=1);
define('BASE_PATH', '');
function escape(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-csrf'; }
$user = ['role'=>$argv[2] ?? 'SuperAdmin'];
if (($argv[1] ?? '') === 'spaces') {
    require_once __DIR__ . '/../models/SpaceRegistry.php';
    $spaces = [['id_espacio'=>1, 'nombre_espacio'=>str_repeat('Sala extensa ', 8), 'tipo_espacio'=>'Salita Maternal', 'turno'=>'Manana', 'cupo_maximo'=>20, 'cupo_disponible'=>10, 'ocupados'=>10, 'personas_recomendadas'=>1, 'ratio_recomendado_auxiliar'=>10, 'activo'=>1]];
    require __DIR__ . '/../views/spaces/create.php';
} else {
    $turno='Manana'; $fecha='2026-01-05'; $dia_semana='Lunes'; $error=''; $success='';
    $auxiliares=[['id_auxiliar'=>7,'apellido'=>'Pérez','nombre'=>'Ana','disponible'=>1], ['id_auxiliar'=>8,'apellido'=>'Gómez','nombre'=>'Eva','disponible'=>1]];
    $base=['id_espacio'=>1,'nombre_espacio'=>str_repeat('Sala extensa ', 8),'cupo_maximo'=>20,'asignacion'=>null,'estado_tablero'=>'uncovered'];
    $habitual=['id_auxiliar'=>7,'apellido'=>'Pérez','nombre'=>'Ana','estado_cobertura'=>'Activa','id_asignacion'=>1];
    $temporal=['id_auxiliar'=>8,'apellido'=>'Gómez','nombre'=>'Eva','estado_cobertura'=>'Activa','id_asignacion'=>2];
    $salitas=[$base, array_replace($base,['id_espacio'=>2,'estado_tablero'=>'habitual','asignacion'=>$habitual]), array_replace($base,['id_espacio'=>3,'estado_tablero'=>'temporal','asignacion'=>$habitual,'habitual'=>$habitual,'cobertura_efectiva'=>$temporal])];
    $historyByAssignment=[];
    require __DIR__ . '/../views/assignments/index.php';
}
