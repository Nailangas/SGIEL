<?php
declare(strict_types=1);
$dir = sys_get_temp_dir() . '/sgiel-presence-' . bin2hex(random_bytes(6)); mkdir($dir);
$db = new PDO('sqlite:' . $dir . '/test.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER, nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER,nombre TEXT,apellido TEXT);
CREATE TABLE jornada(id_jornada INTEGER,id_voluntario INTEGER,fecha TEXT,hora_entrada TEXT,hora_salida TEXT,horas_trabajadas REAL,estado_jornada TEXT);
CREATE TABLE infante(id_infante INTEGER,nombre TEXT,apellido TEXT); CREATE TABLE matricula(id_matricula INTEGER,id_infante INTEGER,id_espacio INTEGER);
CREATE TABLE espacio_formativo(id_espacio INTEGER,nombre_espacio TEXT); CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER,id_espacio INTEGER,turno TEXT);
CREATE TABLE asistencia_infante(id_asistencia INTEGER,id_matricula INTEGER,id_asignacion_custodia INTEGER,fecha TEXT,estado_presentismo TEXT);
CREATE TABLE alergia(id_alergia INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,descripcion TEXT);
INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala'),(3,'SuperAdmin'),(4,'Admin');
INSERT INTO usuario VALUES(1,1,1,'test',0),(2,2,1,'test',0),(3,3,1,'test',0),(4,1,1,'test',0),(5,1,0,'test',0),(6,4,1,'test',0);
INSERT INTO personal_voluntario VALUES(1,1,'Directora',1,'Ana <script>','Uno'),(2,4,'Directora',0,'Inactiva','Dos'),(3,2,'Auxiliar',1,'Beto','Tres');
INSERT INTO jornada VALUES(1,1,'2026-02-02','08:00','10:30',2.5,'Cerrada'),(2,1,'2026-02-02','11:00',NULL,NULL,'Abierta'),(3,3,'2026-02-02','12:00',NULL,NULL,'Inconclusa'),(4,3,'2026-02-02','13:00','15:00',2,'Regularizada'),(5,3,'2026-02-03','09:00',NULL,NULL,'Abierta');
INSERT INTO infante VALUES(1,'Niña <script>','Uno'),(2,'Ausente','Dos'),(3,'Otro','Tres'); INSERT INTO matricula VALUES(1,1,1),(2,2,1),(3,3,1);
INSERT INTO espacio_formativo VALUES(1,'Sala actual'),(2,'Sala histórica'); INSERT INTO asignacion_sala_turno VALUES(1,2,'Manana'),(2,1,'Tarde');
INSERT INTO asistencia_infante VALUES(1,1,1,'2026-02-02','Presente'),(2,1,2,'2026-02-02','Presente'),(3,2,1,'2026-02-02','Ausente'),(4,3,1,'2026-02-03','Presente'); INSERT INTO alergia(id_infante,descripcion) VALUES(1,'secreto uno'),(1,'secreto dos');");
$before=[]; foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) $before[$table]=$db->query('SELECT * FROM "'.$table.'"')->fetchAll(PDO::FETCH_ASSOC);
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$errstr); $address=stream_socket_get_name($socket,false); fclose($socket); $port=(int)substr(strrchr($address,':'),1);
$process=proc_open([PHP_BINARY,'-S',"127.0.0.1:$port",__DIR__.'/fixtures/attendance-history.php'],[0=>['pipe','r'],1=>['file',"$dir/out",'w'],2=>['file',"$dir/err",'w']],$pipes,dirname(__DIR__),array_merge(getenv(),['HISTORY_TEST_DB'=>"$dir/test.sqlite"]));
$checks=0;
function checkPresence(bool $ok,string $label): void { global $checks; if (!$ok) throw new RuntimeException("FAIL $label"); ++$checks; echo "PASS $label\n"; }
function requestPresence(string $url,string $method='GET'): array { global $port; $ctx=stream_context_create(['http'=>['method'=>$method,'ignore_errors'=>true,'follow_location'=>0,'timeout'=>3]]); $stream=@fopen("http://127.0.0.1:$port$url",'r',false,$ctx); if (!$stream) throw new RuntimeException('HTTP unavailable'); $headers=stream_get_meta_data($stream)['wrapper_data']; $body=stream_get_contents($stream); fclose($stream); preg_match('~HTTP/\S+ (\d+)~',$headers[0],$m); return [(int)$m[1],$body,$headers]; }
try {
    $ready=false; for ($i=0;$i<50;$i++) { $s=@fsockopen('127.0.0.1',$port,$e,$m,0.1); if ($s) { fclose($s); $ready=true; break; } usleep(100000); } if (!$ready) throw new RuntimeException('server did not start: '.file_get_contents("$dir/err"));
    [$status,$body]=requestPresence('/presencias?fecha=2026-02-02'); checkPresence($status===200,"authorized HTTP 200, got $status");
    foreach (['Asistencias registradas','Niña &lt;script&gt;','Sala histórica','Sala actual','Manana','Tarde','Ana &lt;script&gt;','Beto','08:00','10:30','2.5','Abierta','Inconclusa','Regularizada','Sin salida'] as $value) checkPresence(str_contains($body,$value),"contains $value");
    checkPresence(substr_count($body,'Niña &lt;script&gt;')===2 && !str_contains($body,'Ausente') && !str_contains($body,'Otro') && !str_contains($body,'secreto') && !str_contains($body,'<script>Uno'), 'both shifts, no absent, other date, clinical data or unescaped name');
    checkPresence(str_contains($body,'no') && !str_contains($body,'Niña <script>') && !str_contains($body,'Ana <script>'), 'escaped names and explanatory copy');
    [$s,$b]=requestPresence('/presencias'); checkPresence($s===200 && str_contains($b,date('Y-m-d')), 'default today');
    [$s,$b]=requestPresence('/presencias?fecha=2024-02-29'); checkPresence($s===200,'valid leap day');
    $childQueries=file_get_contents("$dir/presence-queries"); $staffQueries=file_get_contents("$dir/history-queries");
    foreach (['fecha=2026-02-30','fecha=2025-02-29','fecha=bad','fecha[]=2026-02-02','fecha='] as $invalid) { [$s,$b]=requestPresence('/presencias?'.$invalid); checkPresence($s===400 && str_contains($b,'role="alert"'),"invalid $invalid"); }
    checkPresence(file_get_contents("$dir/presence-queries")===$childQueries && file_get_contents("$dir/history-queries")===$staffQueries,'invalid dates issue no attendance queries');
    foreach ([3,4] as $user) { [$s,$b]=requestPresence('/presencias?user='.$user); checkPresence($s===200, "active administrator $user allowed"); }
    [$s,$b]=requestPresence('/presencias?user=2'); checkPresence($s===403 && !str_contains($b,'Ana'), 'auxiliary denied');
    [$s,$b]=requestPresence('/presencias?user=6'); checkPresence($s===302 && !str_contains($b,'Ana') && !str_contains($b,'Niña'), 'generic Admin redirected');
    [$s,$b,$h]=requestPresence('/presencias?user=5'); checkPresence($s===302 && in_array('Location: /login',$h,true) && !str_contains($b,'Niña') && !str_contains($b,'Ana'),'inactive account redirects to login without data');
    [$s]=requestPresence('/presencias','POST'); checkPresence($s===405,'GET only');
    $index=file_get_contents(dirname(__DIR__).'/index.php'); checkPresence(str_contains($index,"'dailyPresence' =>") && str_contains($index,"\$action === 'dailyPresence'"),'front controller dispatch');
    foreach ($before as $table=>$rows) checkPresence($db->query('SELECT * FROM "'.$table.'"')->fetchAll(PDO::FETCH_ASSOC)===$rows,"$table unchanged");
    echo "ALL $checks CHECKS PASSED\n";
} finally { proc_terminate($process); foreach ($pipes as $pipe) fclose($pipe); proc_close($process); $db=null; foreach (scandir($dir) as $file) if ($file!=='.' && $file!=='..') unlink("$dir/$file"); rmdir($dir); }
