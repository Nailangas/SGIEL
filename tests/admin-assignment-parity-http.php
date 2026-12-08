<?php
declare(strict_types=1);
$dir=sys_get_temp_dir().'/sgiel-parity-http-'.bin2hex(random_bytes(8)); mkdir($dir,0700);
$db=new PDO('sqlite:'.$dir.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,dni TEXT,telefono_whatsapp TEXT,activo INTEGER,funcion_operativa TEXT);
CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY,id_voluntario INTEGER,fecha TEXT,hora_entrada TEXT,hora_salida TEXT,horas_trabajadas REAL,estado_jornada TEXT,justificacion_directora TEXT);
CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,cupo_maximo INTEGER);
CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
CREATE TABLE disponibilidad_auxiliar(id_auxiliar INTEGER,dia_semana TEXT,turno TEXT,disponible INTEGER);
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT,asignado_por_directora INTEGER);
CREATE TABLE asignacion_custodia_version(id_version INTEGER PRIMARY KEY AUTOINCREMENT,id_asignacion INTEGER,version INTEGER,id_usuario INTEGER,origen_anterior TEXT,anterior TEXT,posterior TEXT,capturado_en TEXT);
CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY AUTOINCREMENT,tipo_alerta TEXT,leida INTEGER,mensaje TEXT,id_jornada INTEGER);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Directora'),(3,'Admin'),(4,'Personal Pedagogico');
INSERT INTO usuario VALUES(1,1,1,'fixture',0),(2,2,1,'fixture',0),(3,3,1,'fixture',0),(4,4,1,'fixture',0),(5,1,0,'fixture',0);
INSERT INTO personal_voluntario VALUES(1,1,'Admin','Uno','','',1,'Auxiliar'),(2,2,'Admin','Dos','','',0,'Directora'),(3,5,'Admin','Inactivo','','',1,'Directora'),(10,NULL,'Ana','Aux','','',1,'Auxiliar de Sala');
INSERT INTO jornada VALUES(1,10,'2026-11-16','08:00:00',NULL,NULL,'Inconclusa',NULL),(2,10,'2026-11-16','08:00:00',NULL,NULL,'Inconclusa',NULL);
INSERT INTO espacio_formativo VALUES(1,'Sala',10); INSERT INTO auxiliar_sala VALUES(1,10); INSERT INTO disponibilidad_auxiliar VALUES(1,'Lunes','Manana',1);");
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); if (!$socket) throw new RuntimeException($error);
$address=stream_socket_get_name($socket,false); fclose($socket);
$env=['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'TEMP'=>sys_get_temp_dir(), 'TMP'=>sys_get_temp_dir(), 'PARITY_FIXTURE_DB'=>$dir.'/fixture.sqlite'];
$p=proc_open([PHP_BINARY,'-S',$address,__DIR__.'/fixtures/admin-assignment-parity-router.php'],[['pipe','r'],['file',$dir.'/out','a'],['file',$dir.'/err','a']],$pipes,dirname(__DIR__),$env);
if (!is_resource($p)) throw new RuntimeException('Cannot start server');
$state=static function() use($db): array { $result=[]; foreach($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $name) $result[$name]=$db->query('SELECT * FROM "'.$name.'" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC); return $result; };
$request=static function(string $path,?array $post,int $actor) use($address): array {
 $curl=curl_init('http://'.$address.$path); curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>5,CURLOPT_HTTPHEADER=>['X-Actor: '.$actor]]);
 if ($post!==null) curl_setopt($curl,CURLOPT_POSTFIELDS,http_build_query($post));
 $raw=curl_exec($curl); if ($raw===false) throw new RuntimeException(curl_error($curl));
 $size=curl_getinfo($curl,CURLINFO_HEADER_SIZE); $code=curl_getinfo($curl,CURLINFO_HTTP_CODE);
 preg_match('/^Location: (.+)\r?$/mi',substr($raw,0,$size),$m); return [$code,substr($raw,$size),trim($m[1] ?? '')];
};
$count=0; $check=static function(bool $ok,string $label) use(&$count): void { if (!$ok) throw new RuntimeException('FAIL '.$label); ++$count; echo "PASS $label\n"; };
try {
 for ($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); break; } usleep(20000); }
 $regular=['csrf'=>'fixture-csrf','id_jornada'=>'1','accion_resolucion'=>'regularizar','hora_salida'=>'10:00','motivo'=>'correccion'];
 $assign=['csrf'=>'fixture-csrf','id_espacio'=>'1','id_auxiliar'=>'1','fecha'=>'2026-11-16','turno'=>'Manana'];
 $cases=[['/jornadas/inconclusas',null],['/asignaciones?fecha=2026-11-16&turno=Manana',null],['/jornadas/regularizar',$regular],['/asignaciones/asignar',$assign],['/asignaciones/habitual',$assign]];
 foreach ($cases as [$path,$post]) foreach ([3,4,5] as $actor) {
  $before=$state(); $response=$request($path,$post,$actor); $check($response===($actor===4?[403,'Acceso denegado.','']:[303,'','/login']) && $state()===$before,"denied $path actor $actor");
 }
 foreach ([1,2] as $actor) foreach (array_slice($cases,0,2) as [$path,$post]) { $before=$state(); $r=$request($path,$post,$actor); $check($r[0]===200 && $r[2]==='' && $state()===$before,"GET $path actor $actor"); }
 foreach (array_slice($cases,2) as [$path,$post]) { $before=$state(); $post['csrf']='wrong'; $check($request($path,$post,1)===[403,'Solicitud inválida.',''] && $state()===$before,"CSRF $path"); }
 foreach ([1,2] as $actor) {
  $regular['id_jornada']=(string)$actor; $r=$request('/jornadas/regularizar',$regular,$actor); $s=$state();
  $check($r===[303,'','/jornadas/inconclusas'] && $s['jornada'][$actor-1]['estado_jornada']==='Regularizada' && (int)end($s['log_auditoria'])['id_usuario']===$actor,"regularize actor $actor");
  foreach (['/asignaciones/asignar','/asignaciones/habitual'] as $path) { $r=$request($path,$assign,$actor); $s=$state(); $table=str_ends_with($path,'habitual')?'asignacion_habitual_sala':'asignacion_sala_turno'; $column=$table==='asignacion_sala_turno'?'asignado_por_directora':'actualizado_por'; $check($r===[303,'','/asignaciones?fecha=2026-11-16&turno=Manana'] && (int)$s[$table][0][$column]===$actor && (int)end($s['log_auditoria'])['id_usuario']===$actor,"$path actor $actor"); }
 }
 $index=file_get_contents(dirname(__DIR__).'/index.php');
 foreach (['jornadasInconclusas'=>'JornadaController(new KioskAttendance($db)))->list','jornadasRegularize'=>'JornadaController(new KioskAttendance($db)))->regularize','assignmentBoard'=>'AssignmentController(new RoomShiftAssignment($db)))->board','assignmentSave'=>'AssignmentController(new RoomShiftAssignment($db)))->assign','assignmentHabitualSave'=>'AssignmentController(new RoomShiftAssignment($db)))->assignHabitual'] as $action=>$handler) $check(str_contains($index,"'".$action."' => (new ".$handler.'($user)'),"structural dispatch $action");
 $check(!preg_match('/PHP (Warning|Fatal|Notice|Parse)|Stack trace|Uncaught/',file_get_contents($dir.'/err')),'server has no PHP errors');
 echo "CHECKS: $count\n";
} finally { proc_terminate($p); foreach($pipes as $pipe) if(is_resource($pipe)) fclose($pipe); proc_close($p); unset($state); $db=null; foreach(['fixture.sqlite','out','err'] as $file) if(is_file($dir.'/'.$file)) unlink($dir.'/'.$file); rmdir($dir); }
