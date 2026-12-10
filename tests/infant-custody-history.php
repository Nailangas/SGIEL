<?php
declare(strict_types=1);
// Complete static public manifest. No bootstrap, vendor, private config or original runtime.
$manifest = ['models/InfantCustody.php', 'models/AssignmentHistory.php', 'models/AdminAccessPolicy.php', 'models/Usuario.php',
    'middleware/AuthMiddleware.php', 'controllers/InfantCustodyController.php',
    'config/routes.php', 'views/layout/particles.php', 'views/infants/custody.php',
    'tests/fixtures/infant-custody-history-router.php'];
$tmp = sys_get_temp_dir() . '/sgiel-custody-history-' . bin2hex(random_bytes(8));
mkdir($tmp, 0700);
$process = null; $db = null; $checks = 0; $failures = [];
function check(bool $ok, string $label): void {
    global $checks, $failures; $checks++;
    if (!$ok) $failures[] = $label;
    echo ($ok ? 'PASS: ' : 'FAIL: ') . $label . "\n";
}
function request(string $path): array {
    global $port;
    $headers = [];
    $c = curl_init('http://127.0.0.1:' . $port . $path);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>3, CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_HEADERFUNCTION=>static function ($c, string $line) use (&$headers): int {
            if (str_contains($line, ':')) { [$k,$v] = explode(':', $line, 2); $headers[strtolower($k)] = trim($v); }
            return strlen($line);
        }]);
    $body = curl_exec($c);
    if ($body === false) throw new RuntimeException(curl_error($c));
    return [curl_getinfo($c, CURLINFO_HTTP_CODE), $headers, $body];
}
function state(): array { return json_decode(request('/__state')[2], true, 512, JSON_THROW_ON_ERROR); }
function consult(string $query, int $actor = 1): array {
    $before = state();
    $response = request('/infantes/custodia?fixture_user=' . $actor . '&id=1&' . $query);
    $after = state(); $audit = array_pop($after['log_auditoria']);
    check(count($after['log_auditoria']) === count($before['log_auditoria']) && $after === $before,
        'consulta preserva todas las filas y contadores salvo una auditoría');
    $expected = ['id_log'=>count($before['log_auditoria'])+1, 'id_usuario'=>$actor, 'accion'=>'Consultar Custodia',
        'tabla_afectada'=>'infante', 'id_registro_afectado'=>1,
        'detalle_cambio'=>json_encode(['fecha'=>substr($query,6,10),'turno'=>substr($query,23)], JSON_UNESCAPED_UNICODE), 'ip_origen'=>'127.0.0.1'];
    check($audit === $expected, 'auditoría exacta Consultar Custodia');
    check($response[0] === 200 && ($response[1]['content-type'] ?? '') === 'text/html; charset=UTF-8'
        && !isset($response[1]['location']), 'HTTP200 HTML sin redirección');
    return $response;
}
try {
    foreach ($manifest as $file) {
        $source = dirname(__DIR__);
        foreach (explode('/', $file) as $part) {
            $source .= '/' . $part;
            if (is_link($source)) throw new RuntimeException('Symlink forbidden: ' . $file);
        }
        if (!is_file($source)) throw new RuntimeException('Missing public manifest file: ' . $file);
        $target = $tmp . '/' . $file;
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0700, true);
        copy($source, $target);
    }
    $schema = "CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,password_hash TEXT,activo INTEGER);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,dni TEXT,funcion_operativa TEXT,activo INTEGER);
    CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
    CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT);
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,nombre TEXT,apellido TEXT);
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER,fecha_alta TEXT);
    CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
    CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY,id_matricula INTEGER,id_asignacion_custodia INTEGER,fecha TEXT,estado_presentismo TEXT,hora_registro TEXT);
    CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY,id_voluntario INTEGER,fecha TEXT,hora_entrada TEXT,hora_salida TEXT,estado_jornada TEXT);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
    CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY,diagnostico TEXT);";
    $seed = "INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico'),(3,'Directora');
    INSERT INTO usuario VALUES(1,1,'synthetic-binding',1),(2,1,'synthetic-binding',1),(3,2,'synthetic-binding',1),(4,1,'synthetic-binding',0),(5,3,'synthetic-binding',1);
    INSERT INTO personal_voluntario VALUES(1,1,'Dora','Directora','111','Directora',1),(2,2,'Ana<script>','Actual','222','Auxiliar de Sala',1);
    INSERT INTO auxiliar_sala VALUES(1,2); INSERT INTO espacio_formativo VALUES(1,'Sala <img>');
    INSERT INTO infante VALUES(1,'Nina','<script>'); INSERT INTO matricula VALUES(1,1,1,2024,'2024-01-01');
    INSERT INTO asignacion_sala_turno VALUES(1,1,1,'2024-05-01','Manana','Finalizada'),(2,1,1,'2024-05-01','Tarde','Activa'),(3,1,1,'2024-05-03','Manana','Activa');
    INSERT INTO asistencia_infante VALUES(1,1,1,'2024-05-01','Presente','09:12:13');
    INSERT INTO jornada VALUES(1,2,'2024-05-01','08:01:02','12:03:04','Cerrada');
    INSERT INTO ficha_medica VALUES(1,'CLINICAL-SECRET');";
    $db = new PDO('sqlite:' . $tmp . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec($schema . $seed);
    $db->exec('CREATE TABLE asignacion_custodia_version(id_version INTEGER PRIMARY KEY,id_asignacion INTEGER,version INTEGER,id_usuario INTEGER,origen_anterior TEXT,anterior TEXT,posterior TEXT,capturado_en TEXT);
        CREATE TABLE asistencia_evento(id_evento INTEGER PRIMARY KEY,id_asistencia INTEGER,id_usuario INTEGER,fecha TEXT,hora_registro TEXT,estado_presentismo TEXT,id_asignacion INTEGER,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT)');
    $snapshot = ['id_asignacion'=>1,'id_auxiliar'=>9,'id_espacio'=>1,'fecha_asignacion'=>'2024-05-01','turno'=>'Manana','estado_cobertura'=>'Activa','asignado_por_directora'=>1];
    $insert = $db->prepare('INSERT INTO asignacion_custodia_version VALUES(?,?,?,?,?,?,?,?)');
    $after = $snapshot; $after['id_auxiliar'] = 1; $after['estado_cobertura'] = 'Finalizada';
    $insert->execute([2,1,2,2,'Observado',json_encode($snapshot),json_encode($after),'2024-06-02 15:16:17']);
    $insert->execute([1,1,1,1,'Desconocido',json_encode($snapshot),json_encode($snapshot),'2024-06-01 10:11:12']);
    $other = $snapshot; $other['id_asignacion'] = 2; $other['turno'] = 'Tarde';
    $insert->execute([3,2,1,2,'Inexistente',null,json_encode($other),'2024-06-03 13:14:15']);
    $db->exec("INSERT INTO asistencia_evento VALUES(2,1,2,'2024-05-01','09:12:13','Presente',1,1,1,'2024-05-01','Manana','Finalizada'),(1,1,1,'2024-05-01','08:12:13','Ausente',1,9,1,'2024-05-01','Manana','Activa')");
    $insert = null; $db = null;
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int)substr(strrchr(stream_socket_get_name($socket, false), ':'),1); fclose($socket);
    copy($tmp . '/tests/fixtures/infant-custody-history-router.php', $tmp . '/router.php');
    $process = proc_open([PHP_BINARY,'-S','127.0.0.1:' . $port,'-t',$tmp,$tmp . '/router.php'],
        [0=>['pipe','r'],1=>['file',$tmp . '/stdout','w'],2=>['file',$tmp . '/stderr','w']],$pipes,$tmp);
    for ($i=0;$i<30;$i++) { $ready = @fsockopen('127.0.0.1',$port,$e,$s,.1); if ($ready) { fclose($ready); break; } usleep(50000); }
    $body = consult('fecha=2024-05-01&turno=Manana')[2];
    check(str_contains($body,'Versión 1') && str_contains($body,'Versión 2') && strpos($body,'Versión 1') < strpos($body,'Versión 2'), 'versiones persistidas ordenadas');
    check(str_contains($body,'2024-06-01 10:11:12') && str_contains($body,'2024-06-02 15:16:17') && str_contains($body,'Usuario #2'), 'actor ID y captura persistidos sin identidad inferida');
    check(str_contains($body,'Anterior') && str_contains($body,'Posterior') && str_contains($body,'id_auxiliar: 9') && str_contains($body,'id_auxiliar: 1'), 'snapshots anterior y posterior tipados');
    check(str_contains($body,'Evento #1') && str_contains($body,'Evento #2') && str_contains($body,'08:12:13') && str_contains($body,'Ausente'), 'procedencia de cada operación de asistencia preservada');
    check(str_contains($body,'histórica desconocida') && str_contains($body,'no reconstruye'), 'captura no promete responsabilidad histórica as-of');
    check(str_contains($body,'Ana&lt;script&gt; Actual') && str_contains($body,'DNI 222') && str_contains($body,'08:01:02') && str_contains($body,'12:03:04') && str_contains($body,'Cerrada') && str_contains($body,'Presente') && str_contains($body,'09:12:13'), 'PRESERVE fila actual asistencia y fichajes sin reemplazo histórico');
    check(!str_contains($body,'<script>') && !str_contains($body,'<img>') && !str_contains($body,'CLINICAL-SECRET'), 'HTML escapado sin exposición clínica');
    $body = consult('fecha=2024-05-01&turno=Tarde')[2];
    check(str_contains($body,'2024-06-03 13:14:15') && !str_contains($body,'2024-06-01') && !str_contains($body,'09:12:13') && !str_contains($body,'Evento #'), 'aislamiento de turno y asistencia');
    $body = consult('fecha=2024-05-03&turno=Manana')[2];
    check(str_contains($body,'Historia no disponible') && !str_contains($body,'Versión 1') && !str_contains($body,'08:01:02'), 'legado sin eventos no significa que nunca ocurrió');
    $body = consult('fecha=2024-05-02&turno=Manana')[2];
    check(str_contains($body,'Asignación: No consta') && !str_contains($body,'Versión 1'), 'PRESERVE fecha sin asignación');
    foreach ([2,3,5] as $actor) {
        $body = consult('fecha=2024-05-01&turno=Manana', $actor)[2];
        check(str_contains($body,'Sala &lt;img&gt;') && str_contains($body,'Presente') && str_contains($body,'Evento #1'), 'actor '.$actor.' consulta global de sala y eventos');
    }
    foreach ([['id=1&fecha=2024-02-30&turno=Manana',1,422,'Datos de consulta inválidos.'],
        ['id=1&fecha=2024-05-01&turno=Otro',1,422,'Datos de consulta inválidos.'],
        ['id=0',1,422,'Datos de consulta inválidos.'], ['id=999&fecha=2024-05-01&turno=Manana',1,404,'Infante no encontrado.'],
        ] as [$query,$actor,$code,$text]) {
        $before = state(); $r = request('/infantes/custodia?fixture_user=' . $actor . '&' . $query);
        check($r[0] === $code && $r[2] === $text && ($r[1]['content-type']??'') === 'text/html; charset=UTF-8' && !isset($r[1]['location']) && state() === $before, 'rechazo exacto sin cambios: ' . $code . ' ' . $query . ' actor ' . $actor);
    }
    foreach (['', '&fixture_user=4'] as $identity) {
        $before = state(); $r = request('/infantes/custodia?id=1' . $identity);
        check($r[0] === 303 && ($r[1]['location']??'') === '/login' && $r[2] === '' && state() === $before, 'PRESERVE login obligatorio sin efectos ' . $identity);
    }
    $before = state(); $r = request('/infantes/custodia?fixture_user=1&id=1');
    check($r[0] === 200 && str_contains($r[2],'<form') && state() === $before, 'PRESERVE formulario vacío no consulta ni audita');
    $r = request('/__model'); $model = json_decode($r[2],true,512,JSON_THROW_ON_ERROR);
    check(isset($model['infante'],$model['rows'],$model['historia'][1]) && $model['rows'][0]['nombre'] === 'Ana<script>' && count($model['historia'][1]['versiones']) === 2, 'API pública aditiva conserva infante y rows');
    require $tmp . '/models/InfantCustody.php';
    $db = new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); $db->exec($schema . $seed);
    $legacy = (new InfantCustody($db))->consult(1,'2024-05-01','Manana',1);
    check(($legacy['historia'][1]['versiones_disponibles']??null) === false && ($legacy['historia'][1]['eventos_disponibles']??null) === false && $legacy['rows'][0]['estado_presentismo'] === 'Presente', 'tablas ausentes fallan cerrado como desconocido sin perder evidencia actual');
    proc_terminate($process); proc_close($process); $process = null;
    check(file_get_contents($tmp . '/stdout') === '', 'stdout servidor exacto vacío');
    $stderr = file_get_contents($tmp . '/stderr');
    $lines = preg_split('/\r?\n/',trim($stderr)); $transportOnly = true;
    foreach ($lines as $line) if (!preg_match('/^\[[^\]]+\] (?:PHP [\d.]+ Development Server \(http:\/\/127\.0\.0\.1:\d+\) started|127\.0\.0\.1:\d+ (?:Accepted|Closing|Closed without sending a request; it was probably just an unused speculative preconnection))$/D',$line)) $transportOnly = false;
    check($transportOnly, 'stderr aplicación exacto vacío (solo transporte PHP permitido)');
    echo 'CHECKS: ' . $checks . '; FAILURES: ' . count($failures) . "\n";
} finally {
    $db = null;
    if (is_resource($process)) { proc_terminate($process); proc_close($process); }
    // Only this freshly created synthetic scratch is removed by teardown.
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $entry) { if ($entry->isDir()) rmdir($entry->getPathname()); else unlink($entry->getPathname()); }
    rmdir($tmp);
}
exit($failures ? 1 : 0);
