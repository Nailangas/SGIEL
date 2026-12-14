<?php
declare(strict_types=1);
$dir = sys_get_temp_dir() . '/sgiel-history-' . bin2hex(random_bytes(6)); mkdir($dir);
$db = new PDO('sqlite:' . $dir . '/test.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER, nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER,nombre TEXT,apellido TEXT);
CREATE TABLE jornada(id_jornada INTEGER,id_voluntario INTEGER,fecha TEXT,hora_entrada TEXT,hora_salida TEXT,horas_trabajadas REAL,estado_jornada TEXT);
CREATE TABLE liquidacion(id_liquidacion INTEGER PRIMARY KEY AUTOINCREMENT); CREATE TABLE liquidacion_jornada(id_liquidacion INTEGER,id_jornada INTEGER); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT);
INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala'),(3,'SuperAdmin'),(4,'Admin');
INSERT INTO usuario VALUES(1,1,1,'test',0),(2,2,1,'test',0),(3,3,1,'test',0),(4,1,1,'test',0),(5,1,0,'test',0),(6,4,1,'test',0);
INSERT INTO personal_voluntario VALUES(1,1,'Directora',1,'Ana <script>','Uno'),(2,4,'Directora',0,'Inactiva','Dos'),(3,2,'Auxiliar',1,'Beto','Tres');
INSERT INTO jornada VALUES(1,1,'2026-02-02','08:00:00','10:30:00',2.51,'Cerrada'),(2,1,'2026-02-02','11:00:00',NULL,0,'Abierta'),(3,3,'2026-02-03','23:00:00',NULL,0,'Inconclusa'),(4,3,'2026-02-04','09:00:00','12:00:00',3,'Regularizada'),(5,1,'2026-02-04','13:00:00',NULL,NULL,'Cerrada'),(6,1,'2026-02-04','14:00:00','15:00:00',1,'Cerrada'); INSERT INTO liquidacion DEFAULT VALUES; INSERT INTO liquidacion_jornada VALUES(1,6);");
$before = []; foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) $before[$table] = $db->query('SELECT * FROM "' . $table . '"')->fetchAll(PDO::FETCH_ASSOC);
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr); $address = stream_socket_get_name($socket, false); fclose($socket); $port = (int)substr(strrchr($address, ':'), 1);
$fixture = __DIR__ . '/fixtures/attendance-history.php';
$process = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", $fixture], [0=>['pipe','r'],1=>['file',"$dir/out",'w'],2=>['file',"$dir/err",'w']], $pipes, dirname(__DIR__), array_merge(getenv(), ['HISTORY_TEST_DB'=>"$dir/test.sqlite"]));
$checks = 0;
function checkHistory(bool $ok, string $label): void { global $checks; if (!$ok) throw new RuntimeException("FAIL $label"); ++$checks; echo "PASS $label\n"; }
function requestHistory(string $url, string $method = 'GET'): array { global $port; $ctx = stream_context_create(['http'=>['method'=>$method,'ignore_errors'=>true,'follow_location'=>0,'timeout'=>3]]); $stream = @fopen("http://127.0.0.1:$port$url", 'r', false, $ctx); if ($stream === false) throw new RuntimeException('HTTP unavailable'); $headers = stream_get_meta_data($stream)['wrapper_data']; $body = stream_get_contents($stream); fclose($stream); preg_match('~HTTP/\S+ (\d+)~', $headers[0], $m); return [(int)$m[1], $body]; }
try {
    $ready = false; for ($i=0; $i<50; $i++) { $s = @fsockopen('127.0.0.1', $port, $e, $m, 0.1); if ($s) { fclose($s); $ready=true; break; } usleep(100000); } if (!$ready) throw new RuntimeException('server did not start: ' . file_get_contents("$dir/err"));
    [$status,$body] = requestHistory('/jornadas/historial?desde=2026-02-02&hasta=2026-02-04');
    checkHistory($status === 200, "authorized route HTTP 200, got $status");
    foreach (['Ana &lt;script&gt;', 'Beto', '02/02/2026', '03/02/2026', '08:00:00', '10:30:00', '2.51', 'Abierta', 'Inconclusa', 'Regularizada', 'Sin salida'] as $v) checkHistory(str_contains($body,$v), "history contains $v");
    checkHistory(!str_contains($body,'Ana <script>'), 'name escaped');
    preg_match_all('~<tr>\s*<td>(.*?)</td>\s*<td>(.*?)</td>\s*<td>(.*?)</td>\s*<td>(.*?)</td>\s*<td>(.*?)</td>\s*<td>(.*?)</td>\s*</tr>~s', $body, $matches, PREG_SET_ORDER);
    $rows = array_map(fn($m) => array_map('strip_tags', array_slice($m, 1)), $matches);
    checkHistory(count($rows) === 6 && $rows[0][5] === '2.51' && $rows[1][3] === 'Sin salida' && $rows[1][5] === 'Sin salida' && $rows[4][3] === 'Sin salida' && $rows[4][5] === 'Sin salida' && $rows[5][2] === '14:00:00' && $rows[5][5] === '1', 'all stored rows including linked liquidation, pending closed and missing exits');
    $index = file_get_contents(dirname(__DIR__) . '/index.php');
    checkHistory(str_contains($index, "'attendanceHistory' => (new AttendanceHistoryController(new AttendanceHistory(\$db), new AdminAccessPolicy(\$db)))->show(\$user)") && str_contains($index, "if (\$action === 'attendanceHistory')"), 'front controller structural dispatch contract');
    [$status,$body] = requestHistory('/jornadas/historial?desde=2026-02-03&hasta=2026-02-03'); checkHistory($status===200 && str_contains($body,'Beto') && !str_contains($body,'Ana &lt;script&gt;'), 'inclusive date filtering');
    [$status,$body] = requestHistory('/jornadas/historial'); checkHistory($status===200 && str_contains($body,date('Y-m-d')), 'default today');
    [$s,$b]=requestHistory('/jornadas/historial?desde=2024-02-29&hasta=2024-02-29'); checkHistory($s===200 && str_contains($b,'No hay jornadas'), 'valid leap day accepted');
    foreach (['desde=2026-02-30&hasta=2026-03-01','desde=2025-02-29&hasta=2025-03-01','desde=2026-03-01&hasta=2026-02-01','desde=2026-01-01','desde[]=x&hasta=2026-01-01','desde=2026-01-01&hasta[]=x','desde=2026-01-01&hasta=bad'] as $range) { [$s,$b]=requestHistory('/jornadas/historial?'.$range); checkHistory($s===422 && str_contains($b,'role="alert"'), 'invalid range rejected accessibly'); }
    checkHistory(is_file("$dir/history-queries") && file_get_contents("$dir/history-queries") === "valid\nvalid\nvalid\nvalid\n", 'invalid ranges issue no history query');
    foreach ([3,4] as $user) { [$s,$b]=requestHistory('/jornadas/historial?user='.$user); checkHistory($s===200, "active administrator $user allowed"); }
    [$s,$b]=requestHistory('/jornadas/historial?user=2'); checkHistory($s===403 && !str_contains($b,'Ana'), 'auxiliary denied');
    [$s,$b]=requestHistory('/jornadas/historial?user=6'); checkHistory($s===302 && !str_contains($b,'Ana'), 'generic Admin redirected');
    [$s,$b]=requestHistory('/jornadas/historial?user=5'); checkHistory($s===302 && !str_contains($b,'Ana'), 'inactive account rejected');
    [$s,$b]=requestHistory('/jornadas/historial','POST'); checkHistory($s===405, 'GET only');
    foreach ($before as $table=>$rows) checkHistory($db->query('SELECT * FROM "' . $table . '"')->fetchAll(PDO::FETCH_ASSOC)===$rows, "$table unchanged");
    echo "ALL $checks CHECKS PASSED\n";
} finally {
    proc_terminate($process); foreach ($pipes as $pipe) fclose($pipe); proc_close($process); $db=null;
    foreach (scandir($dir) as $file) if ($file!=='.' && $file!=='..') unlink("$dir/$file"); rmdir($dir);
}
