<?php
declare(strict_types=1);
$dir=sys_get_temp_dir().'/sgiel-kiosk-parity-'.bin2hex(random_bytes(8)); mkdir($dir,0700);
$db=new PDO('sqlite:'.$dir.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER,username TEXT);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,activo INTEGER,funcion_operativa TEXT);
CREATE TABLE parametro_sistema(id INTEGER PRIMARY KEY,kiosco_token_dias INTEGER,tarifa_hora REAL);
CREATE TABLE dispositivo_fichaje(id_dispositivo INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,token_hash TEXT,vence_en INTEGER,revocado_en INTEGER);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Directora'),(3,'Admin'),(4,'Personal Pedagogico');
INSERT INTO usuario VALUES(1,1,1,'fixture',0,'one'),(2,2,1,'fixture',0,'two'),(3,3,1,'fixture',0,'three'),(4,4,1,'fixture',0,'four'),(5,1,0,'fixture',0,'five'),(6,2,1,'fixture',0,'six'),(7,1,1,'fixture',0,'seven');
INSERT INTO personal_voluntario VALUES(1,6,1,'Directora'),(2,7,0,'Directora');
INSERT INTO parametro_sistema VALUES(1,30,NULL);");
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); if (!$socket) throw new RuntimeException($error);
$address=stream_socket_get_name($socket,false); fclose($socket);
$env=['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'TEMP'=>sys_get_temp_dir(), 'TMP'=>sys_get_temp_dir(), 'PARITY_FIXTURE_DB'=>$dir.'/fixture.sqlite'];
$p=proc_open([PHP_BINARY,'-S',$address,__DIR__.'/fixtures/admin-kiosk-parity-router.php'],[['pipe','r'],['file',$dir.'/out','a'],['file',$dir.'/err','a']],$pipes,dirname(__DIR__),$env);
if (!is_resource($p)) throw new RuntimeException('Cannot start server');
$state=static function() use($db): array { $result=[]; foreach($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $name) $result[$name]=$db->query('SELECT * FROM "'.$name.'" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC); return $result; };
$request=static function(?array $post,int $actor) use($address): array {
 $curl=curl_init('http://'.$address.'/terminal'); curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>5,CURLOPT_HTTPHEADER=>['X-Actor: '.$actor]]);
 if ($post!==null) curl_setopt($curl,CURLOPT_POSTFIELDS,http_build_query($post));
 $raw=curl_exec($curl); if ($raw===false) throw new RuntimeException(curl_error($curl));
 $size=curl_getinfo($curl,CURLINFO_HEADER_SIZE); $code=curl_getinfo($curl,CURLINFO_HTTP_CODE);
 preg_match('/^Location: (.+)\r?$/mi',substr($raw,0,$size),$m); return [$code,substr($raw,$size),trim($m[1] ?? '')];
};
$count=0; $failures=[]; $check=static function(bool $ok,string $label) use(&$count,&$failures): void { ++$count; if (!$ok) $failures[]=$label; else echo "PASS $label\n"; };
try {
 for ($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); break; } usleep(20000); }
 foreach ([null,['csrf'=>'fixture-csrf']] as $post) foreach ([3,4,5] as $actor) {
  $before=$state(); $r=$request($post,$actor); $check($r===($actor===4?[403,'Solo la Directora activa puede habilitar la terminal.','']:[303,'','/login']) && $state()===$before,"denied actor $actor ".($post===null?'GET':'POST'));
 }
 foreach ([1,2,6,7] as $actor) {
  $before=$state(); $r=$request(null,$actor); $check($r===[200,'{"view":"kiosk\\/terminal"}',''] && $state()===$before,"GET actor $actor");
  $before=$state(); $check($request(['csrf'=>'wrong'],$actor)===[403,'Solicitud inválida.',''] && $state()===$before,"CSRF actor $actor");
  $before=$state(); $r=$request(['csrf'=>'fixture-csrf'],$actor); $after=$state();
  $devices=$after['dispositivo_fichaje']; $audits=$after['log_auditoria']; $last=end($devices); $audit=end($audits);
  $ok=$r===[303,'','/fichaje?terminal_habilitada=1'] && count($devices)===count($before['dispositivo_fichaje'])+1 && count($audits)===count($before['log_auditoria'])+1 && (int)$last['id_usuario']===$actor && (int)$audit['id_usuario']===$actor && $last['revocado_en']===null;
  if (count($devices)>1) $ok=$ok && $devices[count($devices)-2]['revocado_en']!==null;
  $check($ok,"enable actor $actor");
 }
 $check(!preg_match('/PHP (Warning|Fatal|Notice|Parse)|Stack trace|Uncaught/',file_get_contents($dir.'/err')),'server has no PHP errors');
 echo "CHECKS: $count\n"; foreach($failures as $f) fwrite(STDERR,"FAIL $f\n");
} finally { proc_terminate($p); foreach($pipes as $pipe) if(is_resource($pipe)) fclose($pipe); proc_close($p); unset($state); $db=null; foreach(['fixture.sqlite','out','err'] as $file) if(is_file($dir.'/'.$file)) unlink($dir.'/'.$file); rmdir($dir); }
if ($failures) exit(1);
