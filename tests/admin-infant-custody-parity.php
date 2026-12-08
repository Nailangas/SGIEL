<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/models/InfantCustody.php';
$schema = <<<'SQL'
CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,dni TEXT,funcion_operativa TEXT,activo INTEGER);
CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT);
CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,nombre TEXT,apellido TEXT);
CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER,fecha_alta TEXT,estado_matricula TEXT);
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY,id_matricula INTEGER,id_asignacion_custodia INTEGER,fecha TEXT,estado_presentismo TEXT,hora_registro TEXT);
CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY,id_voluntario INTEGER,fecha TEXT,hora_entrada TEXT,hora_salida TEXT,estado_jornada TEXT);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Directora'),(3,'Admin');
INSERT INTO usuario VALUES(1,1,1,'fixture',0),(2,2,1,'fixture',0),(3,1,1,'fixture',0),(4,2,1,'fixture',0),(5,3,1,'fixture',0),(6,1,0,'fixture',0);
INSERT INTO personal_voluntario VALUES(1,1,'Sam','Admin','111','Otro',1),(2,2,'Dora','Director','222','Directora',1),(3,4,'Ina','Director','333','Directora',0),(4,NULL,'Ana','Auxiliar','444','Auxiliar',1);
INSERT INTO auxiliar_sala VALUES(1,4);
INSERT INTO espacio_formativo VALUES(1,'Sala Uno'),(2,'Sala Otra');
INSERT INTO infante VALUES(1,'Nina','Nino'),(2,'Otra','Nina');
INSERT INTO matricula VALUES(1,1,1,2024,'2024-01-01','Inactiva'),(2,2,2,2024,'2024-01-01','Vigente');
INSERT INTO asignacion_sala_turno VALUES(1,1,1,'2024-05-01','Manana','Finalizada'),(2,1,1,'2024-05-01','Tarde','Activa'),(3,1,1,'2024-05-02','Manana','Activa'),(4,1,2,'2024-05-01','Manana','Activa');
INSERT INTO asistencia_infante VALUES(1,1,1,'2024-05-01','Presente','09:12:13'),(2,1,2,'2024-05-01','Ausente','15:00:00'),(3,1,3,'2024-05-02','Presente','10:00:00');
INSERT INTO jornada VALUES(1,4,'2024-05-01','08:01:02','12:03:04','Cerrada'),(2,4,'2024-05-02','10:00:00',NULL,'Abierta');
SQL;
$checks=0;
$check=static function(bool $ok,string $label) use (&$checks): void { if (!$ok) throw new RuntimeException('FAIL '.$label); ++$checks; echo "PASS $label\n"; };
$verify=static function(array $result): bool {
 $rows=$result['rows'];
 return count($rows)===1 && (int)$rows[0]['id_matricula']===1 && $rows[0]['nombre_espacio']==='Sala Uno' && (int)$rows[0]['id_asignacion']===1 && $rows[0]['estado_presentismo']==='Presente' && $rows[0]['hora_registro']==='09:12:13' && count($rows[0]['jornadas'])===1 && $rows[0]['jornadas'][0]['hora_entrada']==='08:01:02' && array_keys($result['historia'])===[1];
};
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); $db->exec($schema); $model=new InfantCustody($db);
foreach ([1,2,3,4] as $actor) { $check($model->canAdmin($actor) && $verify($model->consult(1,'2024-05-01','Manana',$actor)),"model historical actor $actor"); }
foreach ([5,6] as $actor) { $before=(int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn(); $check(!$model->canAdmin($actor) && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===$before,"model guard actor $actor"); }
$dir=sys_get_temp_dir().'/sgiel-custody-parity-'.bin2hex(random_bytes(8)); mkdir($dir,0700);
$filedb=new PDO('sqlite:'.$dir.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); $filedb->exec($schema);
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); if (!$socket) throw new RuntimeException($error); $address=stream_socket_get_name($socket,false); fclose($socket);
$env=['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'TEMP'=>sys_get_temp_dir(), 'TMP'=>sys_get_temp_dir(), 'PARITY_FIXTURE_DB'=>$dir.'/fixture.sqlite'];
$p=proc_open([PHP_BINARY,'-S',$address,__DIR__.'/fixtures/admin-infant-parity-router.php'],[['pipe','r'],['file',$dir.'/out','a'],['file',$dir.'/err','a']],$pipes,dirname(__DIR__),$env); if (!is_resource($p)) throw new RuntimeException('Cannot start server');
$request=static function(int $actor) use($address): array { $c=curl_init('http://'.$address.'/infantes/custodia?id=1&fecha=2024-05-01&turno=Manana'); curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>5,CURLOPT_HTTPHEADER=>['X-Actor: '.$actor]]); $raw=curl_exec($c); if ($raw===false) throw new RuntimeException(curl_error($c)); $n=curl_getinfo($c,CURLINFO_HEADER_SIZE); preg_match('/^Location: (.+)\r?$/mi',substr($raw,0,$n),$m); return [curl_getinfo($c,CURLINFO_HTTP_CODE),substr($raw,$n),trim($m[1] ?? '')]; };
$state=static function() use($filedb): array { $r=[]; foreach($filedb->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $name) $r[$name]=$filedb->query('SELECT * FROM "'.$name.'" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC); return $r; };
try {
 for ($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); break; } usleep(20000); }
 foreach ([1,2,3,4] as $actor) { $before=$state(); [$status,$body,$location]=$request($actor); $decoded=json_decode($body,true); $after=$state(); $check($status===200 && $location==='' && ($decoded['view'] ?? '')==='infants/custody' && $verify($decoded['data']['result'] ?? []) && count($after['log_auditoria'])===count($before['log_auditoria'])+1 && (int)end($after['log_auditoria'])['id_usuario']===$actor,"HTTP historical actor $actor"); }
 foreach ([5,6] as $actor) { $before=$state(); $check($request($actor)===[303,'','/login'] && $state()===$before,"HTTP denied actor $actor"); }
 $check(!preg_match('/PHP (Warning|Fatal|Notice|Parse)|Stack trace|Uncaught/',file_get_contents($dir.'/err')),'server has no PHP errors'); echo "CHECKS: $checks\n";
} finally { proc_terminate($p); foreach($pipes as $pipe) if(is_resource($pipe)) fclose($pipe); proc_close($p); unset($state); $filedb=null; foreach(['fixture.sqlite','out','err'] as $file) if(is_file($dir.'/'.$file)) unlink($dir.'/'.$file); rmdir($dir); }
