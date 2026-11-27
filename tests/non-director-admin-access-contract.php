<?php
declare(strict_types=1);
// Isolated synthetic HTTP fixture; never load application bootstrap or private configuration.
if (PHP_SAPI === 'cli-server') {
    $root = getenv('FIXTURE_ROOT');
    $source = getenv('FIXTURE_SOURCE');
    ini_set('display_errors', '0');
    session_save_path($root);
    session_start();
    define('BASE_PATH', '');
    require $root . '/config/helpers.php';
    require $source . '/vendor/autoload.php';
    foreach (['models/Usuario.php','middleware/AuthMiddleware.php','models/LogAuditoria.php','models/PersonalVoluntario.php','controllers/AuditController.php','controllers/PersonnelController.php'] as $file) require $source . '/' . $file;
    $db = new PDO('sqlite:' . $root . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $actor = (int)($_SERVER['HTTP_X_ACTOR'] ?? 0);
    $_SESSION = [];
    if ($actor) { $_SESSION['user_id'] = $actor; $_SESSION['password_binding'] = hash('sha256', 'synthetic-hash'); }
    $routes = require $source . '/config/routes.php';
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    try {
        [$action,$roles] = $routes[$path][$_SERVER['REQUEST_METHOD']];
        $user = (new AuthMiddleware(new Usuario($db)))->requireUser($roles);
        match ($action) {
            'audit' => (new AuditController(new LogAuditoria($db)))->index($user),
            'personnelExport' => (new PersonnelController(new PersonalVoluntario($db)))->export(),
            default => throw new RuntimeException('Unsupported fixture route'),
        };
    } catch (Throwable $e) { error_log((string)$e); http_response_code(503); echo 'Fixture error'; }
    return;
}
// Usage: php tests/non-director-admin-access-contract.php [--director-only]
$directorOnly = in_array('--director-only', $argv, true);
$source = dirname(__DIR__);
$dir = sys_get_temp_dir() . '/sgiel-admin-access-' . bin2hex(random_bytes(8));
mkdir($dir); $process = null; $pipes = []; $db = null; $address = '';
$checks = 0;
function check(bool $condition, string $label): void {
    global $checks; $checks++;
    if (!$condition) throw new RuntimeException('FAIL ' . $label);
    echo 'PASS ' . $label . "\n";
}
function cleanFixture(string $dir): void {
    foreach (scandir($dir) as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $path = $dir . '/' . $entry;
        if (is_dir($path)) cleanFixture($path); else unlink($path);
    }
    rmdir($dir);
}
try {
    mkdir($dir.'/config'); mkdir($dir.'/views'); mkdir($dir.'/views/audit');
    $bootstrap = file_get_contents($source.'/config/bootstrap.php');
    $start = strpos($bootstrap, 'function escape(');
    if ($start === false) throw new RuntimeException('Missing helper marker');
    file_put_contents($dir.'/config/helpers.php', "<?php\n" . substr($bootstrap, $start));
    copy($source.'/views/audit/index.php', $dir.'/views/audit/index.php');
    $db = new PDO('sqlite:'.$dir.'/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER, username TEXT, id_voluntario INTEGER);
INSERT INTO rol VALUES (1,'SuperAdmin'),(2,'Personal Pedagogico');
INSERT INTO usuario VALUES (1,1,1,'synthetic-hash',0,'synthetic-admin',NULL),(2,1,0,'synthetic-hash',0,'inactive',NULL),(3,2,1,'synthetic-hash',0,'pedagogico',NULL),(4,1,1,'synthetic-hash',0,'director',2);
CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, telefono_whatsapp TEXT, funcion_operativa TEXT, activo INTEGER, valor_hora REAL, id_usuario INTEGER);
INSERT INTO personal_voluntario VALUES (2,'12345678','Fixture','Directora','000','Directora',1,NULL,4);
CREATE TABLE auxiliar_sala (id_auxiliar INTEGER PRIMARY KEY, id_voluntario INTEGER);
CREATE TABLE disponibilidad_auxiliar (id_auxiliar INTEGER, dia_semana TEXT, turno TEXT, disponible INTEGER);
CREATE TABLE asignacion_sala_turno (id_auxiliar INTEGER, id_espacio INTEGER, turno TEXT, fecha_asignacion TEXT, estado_cobertura TEXT);
CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT);
CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora TEXT);
INSERT INTO log_auditoria VALUES (1,1,'Evento sintetico unico','fixture',2,'detalle sintetico','127.0.0.1','2026-01-01 12:00:00');");
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) throw new RuntimeException('Socket unavailable: '.$error);
    $address = stream_socket_get_name($socket, false); fclose($socket);
    $env = ['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'TEMP'=>sys_get_temp_dir(), 'TMP'=>sys_get_temp_dir(), 'FIXTURE_ROOT'=>$dir, 'FIXTURE_SOURCE'=>$source];
    $process = proc_open([PHP_BINARY,'-S',$address,__FILE__], [['pipe','r'],['file',$dir.'/stdout','a'],['file',$dir.'/stderr','a']], $pipes, $dir, $env);
    if (!is_resource($process)) throw new RuntimeException('Server unavailable');
    for ($i=0; $i<100; $i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); break; } usleep(20000); }
    $request = static function(string $path, int $actor) use ($address): array {
        $curl=curl_init('http://'.$address.$path);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>3,CURLOPT_HTTPHEADER=>['X-Actor: '.$actor]]);
        $raw=curl_exec($curl);
        if ($raw===false) throw new RuntimeException(curl_error($curl));
        $size=curl_getinfo($curl,CURLINFO_HEADER_SIZE);
        return [curl_getinfo($curl,CURLINFO_HTTP_CODE),substr($raw,0,$size),substr($raw,$size)];
    };
    $header = static function(string $headers, string $name): string {
        preg_match('/^'.preg_quote($name,'/').':\s*([^\r\n]*)/mi', $headers, $match);
        return trim($match[1] ?? '');
    };
    $expected="\xEF\xBB\xBFID;DNI;Apellido;Nombre;Función;Teléfono;\"Sala/turno hoy\";\"Disponibilidad semanal\";Estado\r\n2;12345678;Directora;Fixture;Directora;000;;;Activo\r\n";
    if ($directorOnly) {
        require $source.'/models/DirectorPolicy.php';
        $snapshot = static function() use ($db): array {
            $state = [];
            foreach (['rol','usuario','personal_voluntario','auxiliar_sala','disponibilidad_auxiliar','asignacion_sala_turno','espacio_formativo','log_auditoria','sqlite_sequence'] as $table) {
                $state[$table] = $db->query('SELECT * FROM '.$table)->fetchAll(PDO::FETCH_ASSOC);
            }
            return $state;
        };
        $before = $snapshot();
        foreach (['/auditoria','/personal/exportar'] as $path) {
            check((new DirectorPolicy($db))->isDirector(4), 'active director policy before '.$path);
            [$code,$headers,$body] = $request($path,4);
            $valid = $path === '/auditoria'
                ? str_starts_with($header($headers,'Content-Type'),'text/html') && str_contains($body,'Evento sintetico unico') && str_contains($body,'Total: 1')
                : $header($headers,'Content-Type') === 'text/csv; charset=UTF-8' && $header($headers,'Content-Disposition') === 'attachment; filename="personal.csv"' && $body === $expected;
            check($code === 200 && $valid && $snapshot() === $before, 'active director preserves access, output and state '.$path);
        }
    } else {
    $audit=$request('/auditoria',1); $csv=$request('/personal/exportar',1);
    check($audit[0]===200 && str_starts_with($header($audit[1],'Content-Type'),'text/html') && str_contains($audit[2],'Evento sintetico unico') && str_contains($audit[2],'Total: 1'), 'non-director audit HTML event and count');
    check($csv[0]===200 && $header($csv[1],'Content-Type')==='text/csv; charset=UTF-8' && $header($csv[1],'Content-Disposition')==='attachment; filename="personal.csv"' && $csv[2]===$expected, 'non-director exact CSV headers and fixture row');
    foreach (['/auditoria','/personal/exportar'] as $path) {
        foreach ([0,2,3] as $actor) {
            [$code,$headers,$body]=$request($path,$actor);
            check($actor===3 ? ($code===403 && $body==='Acceso denegado.' && $header($headers,'Location')==='') : ($code===303 && $body==='' && $header($headers,'Location')==='/login'), 'guest inactive pedagogico denial '.$path.' actor '.$actor);
        }
        [$code,$headers,$body]=$request($path,4);
        check($code===200 && ($path==='/auditoria' ? str_contains($body,'Evento sintetico unico') : $body===$expected), 'active director preserves access '.$path);
    }
    foreach (['/auditoria?pagina%5B%5D=1'=>'Filtros de auditoría inválidos.','/personal/exportar?estado%5B%5D=1'=>'Filtros de personal inválidos.'] as $path=>$message) {
        [$code,$headers,$body]=$request($path,1);
        check($code===400 && $body===$message, 'malicious query rejected '.$path);
    }
    $auditAfter=$request('/auditoria',1); $csvAfter=$request('/personal/exportar',1);
    check($auditAfter[0]===200 && $auditAfter[2]===$audit[2] && $csvAfter[0]===200 && $csvAfter[2]===$csv[2], 'public audit events count and personnel unchanged after rejections');
    $index=file_get_contents($source.'/index.php');
    check(str_contains($index,"'audit' => (new AuditController(new LogAuditoria(\$db)))->index(\$user)") && str_contains($index,"'personnelExport' => (new PersonnelController(new PersonalVoluntario(\$db)))->export()"), 'index source dispatch matches fixture terminals');
    }
    echo "CHECKS=$checks FAILURES=0\n";
} finally {
    if (is_resource($process)) { proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process); }
    $probe = $address !== '' ? @stream_socket_client('tcp://'.$address,$errno,$error,0.1) : false;
    if ($probe) fclose($probe);
    echo 'CLEANUP_SOCKET_CLOSED: '.($probe ? 'no':'yes')."\n";
    if (is_file($dir.'/stdout')) echo 'SERVER_STDOUT_BYTES: '.filesize($dir.'/stdout')."\n";
    if (is_file($dir.'/stderr')) { $serverLog=file_get_contents($dir.'/stderr'); echo 'SERVER_PHP_DIAGNOSTICS: '.(preg_match('/PHP (Warning|Fatal|Notice|Parse)|Uncaught|Stack trace/', $serverLog) ? 'yes':'no')."\n"; }
    $db=null;
    if ($directorOnly) echo 'FIXTURE_PRESERVED: '.$dir."\n";
    else { cleanFixture($dir); echo 'CLEANUP_TEMP_REMOVED: '.(!file_exists($dir) ? 'yes':'no')."\n"; }
}
