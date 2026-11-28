<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/sgiel-absence-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);

// Bootstrap requires these application classes even when a route does not use them.
$bootstrap = file_get_contents($root . '/config/bootstrap.php');
preg_match_all("~require_once dirname\\(__DIR__\\) \\. '/((?:models|controllers|middleware|services)/[^']+)'~", $bootstrap, $matches);
$files = array_merge($matches[1], ['middleware/RolePreview.php', 'controllers/RolePreviewController.php', 'models/AssignmentHistory.php', 'models/InfantBirthDate.php', 'models/ExpiredMedicalAlert.php', 'models/RoomAttendanceOmissionAlert.php', 'index.php', 'config/bootstrap.php', 'config/routes.php', 'public/style.css', 'views/layout/particles.php', 'views/auth/login.php', 'views/absences/form.php', 'views/assignments/index.php', 'views/audit/index.php']);
foreach (array_unique($files) as $file) {
    $target = $tmp . '/' . $file;
    if (!is_file($root . '/' . $file)) throw new RuntimeException("Missing fixture dependency: $file; zero tests run.");
    if (!is_dir(dirname($target))) mkdir(dirname($target), 0700, true);
    if (!copy($root . '/' . $file, $target)) throw new RuntimeException("Cannot copy fixture dependency: $file; zero tests run.");
}
mkdir($tmp . '/vendor');
file_put_contents($tmp . '/vendor/autoload.php', '<?php require ' . var_export($root . '/vendor/autoload.php', true) . ';');

$fixture = new PDO('sqlite:' . $tmp . '/fixture.sqlite');
$fixture->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$fixture->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER); CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,funcion_operativa TEXT,activo INTEGER); CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER); CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT); CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT,asignado_por_directora INTEGER); CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY,tipo_alerta TEXT,prioridad TEXT,mensaje TEXT,leida INTEGER DEFAULT 0,fecha_creacion TEXT DEFAULT CURRENT_TIMESTAMP); CREATE TABLE aviso_inasistencia(id_aviso INTEGER PRIMARY KEY,id_auxiliar INTEGER,fecha_ausencia TEXT,turno TEXT,motivo TEXT,fecha_hora_aviso TEXT DEFAULT CURRENT_TIMESTAMP,tipo_novedad TEXT,observacion TEXT,estado TEXT,id_asignacion_original INTEGER,id_auxiliar_original INTEGER,id_alerta_cobertura INTEGER,actualizado_en TEXT DEFAULT CURRENT_TIMESTAMP); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT,fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP);");
$fixture->exec("CREATE TABLE asignacion_custodia_version(id_version INTEGER PRIMARY KEY AUTOINCREMENT,id_asignacion INTEGER,id_usuario INTEGER,version INTEGER,origen_anterior TEXT,anterior TEXT,posterior TEXT,capturado_en TEXT);");
$password = password_hash('Test-password-123', PASSWORD_DEFAULT);
$fixture->exec("INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala'); INSERT INTO usuario VALUES(1,1,'director','$password',1),(2,2,'auxiliar','$password',1),(3,2,'otro','$password',1),(4,2,'auditfail','$password',1),(5,2,'alertfail','$password',1); INSERT INTO personal_voluntario VALUES(1,NULL,'Dora','Directora','Directora',1),(2,2,'Ana','Auxiliar','Auxiliar de Sala',1),(3,3,'Bea','Otra','Auxiliar de Sala',1),(4,4,'Ari','Falla','Auxiliar de Sala',1),(5,5,'Ali','Alerta','Auxiliar de Sala',1); INSERT INTO auxiliar_sala VALUES(1,2),(2,3),(3,4),(4,5); INSERT INTO espacio_formativo VALUES(1,'Sala Uno'),(2,'Sala Dos'); INSERT INTO asignacion_sala_turno VALUES(1,1,1,date('now'),'Manana','Activa',1),(2,4,2,date('now'),'Tarde','Activa',1);");
// PDO::exec() executes only one SQLite statement. Install each failure trigger separately.
$fixture->exec("CREATE TRIGGER abort_notice_audit BEFORE INSERT ON log_auditoria WHEN NEW.id_usuario = 4 AND NEW.accion = 'Registrar Aviso de Inasistencia' BEGIN SELECT RAISE(ABORT, 'fixture audit'); END");
$fixture->exec("CREATE TRIGGER abort_coverage_alert BEFORE INSERT ON alerta_sistema WHEN NEW.mensaje LIKE '%asignación 2' BEGIN SELECT RAISE(ABORT, 'fixture alert'); END");
file_put_contents($tmp . '/config/Database.php', '<?php class Database { public static function getConexion(): PDO { static $pdo; return $pdo ??= new PDO("sqlite:" . dirname(__DIR__) . "/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); }}');

$listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
$port = (int) substr(strrchr(stream_socket_get_name($listener, false), ':'), 1);
fclose($listener);
$process = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $tmp, $tmp . '/index.php'], [0=>['pipe','r'], 1=>['file',$tmp.'/server.log','a'], 2=>['file',$tmp.'/server.log','a']], $pipes, $tmp);
if (!is_resource($process)) throw new RuntimeException('Server setup failed; zero tests run.');

$cookies = [];
$checks = 0;
function request(string $method, string $path, array $data = []): array {
    global $port, $cookies;
    $headers = [];
    $curl = curl_init('http://127.0.0.1:' . $port . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_FOLLOWLOCATION=>false, CURLOPT_CUSTOMREQUEST=>$method, CURLOPT_TIMEOUT=>5, CURLOPT_COOKIE=>http_build_query($cookies, '', '; '), CURLOPT_HEADERFUNCTION=>function($handle, $line) use (&$headers) { global $cookies; $headers[] = trim($line); if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i', $line, $match)) $cookies[$match[1]] = $match[2]; return strlen($line); }]);
    if ($method === 'POST') curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
    $body = curl_exec($curl);
    if ($body === false) throw new RuntimeException(curl_error($curl));
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), $body, implode("\n", $headers)];
}
function check(bool $value, string $message): void { global $checks; if (!$value) throw new RuntimeException('FAIL: ' . $message); $checks++; echo "PASS: $message\n"; }
function removeOwnedDirectory(string $directory): void {
    if (!is_dir($directory)) return;
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($files as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($directory);
}
function csrf(): string { [, $body] = request('GET', '/login'); if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $body, $match)) throw new RuntimeException('Login token missing'); return $match[1]; }
function login(string $username): void { request('POST', '/login', ['username'=>$username, 'password'=>'Test-password-123', 'csrf'=>csrf()]); }
function notice(array $changes = []): array { return $changes + ['csrf'=>csrf(), 'tipo_novedad'=>'Inasistencia Total', 'fecha'=>date('Y-m-d'), 'turno'=>'Manana', 'motivo'=>'Salud', 'observacion'=>'Control médico']; }

try {
    for ($i = 0; $i < 30; $i++) { $socket = @fsockopen('127.0.0.1', $port, $number, $string, .1); if ($socket) { fclose($socket); break; } usleep(100000); }
    login('auxiliar');
    [$status, $body] = request('GET', '/ausencias');
    check($status === 200 && str_contains($body, 'Aviso de inasistencia') && str_contains($body, 'min="' . date('Y-m-d') . '"'), 'auxiliary reaches confirmation form with date usability minimum');
    check(request('GET', '/asignaciones')[0] === 403, 'auxiliary retains assignment board denial');

    [$status,, $headers] = request('POST', '/ausencias', notice());
    check($status === 303 && str_contains($headers, 'Location: /ausencias'), 'absence notice redirects after confirmation');
    [, $body] = request('GET', '/ausencias');
    check(str_contains($body, 'Requiere Suplente') && str_contains($body, 'Critica') && str_contains($body, 'Inasistencia Total'), 'own notice publicly shows coverage and linked critical alert');

    [$status,,] = request('POST', '/ausencias', notice(['motivo'=>'Fuerza mayor', 'observacion'=>'Situación resuelta']));
    check($status === 303, 'duplicate submission redirects');
    [, $body] = request('GET', '/ausencias');
    check(str_contains($body, 'Ya existe una notificación cargada para este turno') && str_contains($body, 'Fuerza mayor') && !str_contains($body, 'Situación resuelta</td><td>Activa'), 'duplicate reports exact message and retains uncovered coverage');

    $future = date('Y-m-d', strtotime('+1 day'));
    [$status] = request('POST', '/ausencias', notice(['tipo_novedad'=>'Llegada Tardía', 'fecha'=>$future, 'turno'=>'Tarde', 'motivo'=>'Estudio']));
    check($status === 303, 'future tardiness notice is accepted');
    [, $body] = request('GET', '/ausencias');
    check(str_contains($body, 'Llegada Tardía') && str_contains($body, $future), 'future tardiness is publicly listed');

    foreach ([['fecha'=>'2020-01-01'], ['turno'=>''], ['motivo'=>''], ['tipo_novedad'=>'Otro'], ['fecha'=>[]]] as $change) {
        [$status, $body] = request('POST', '/ausencias', notice($change));
        check($status === 422 && str_contains($body, 'Completá los campos obligatorios') && substr_count($body, 'data-absence-notice') === 2, 'invalid notice rejects without adding a visible notice');
    }
    check(request('POST', '/ausencias', ['csrf'=>'bad'])[0] === 403, 'invalid CSRF rejects without notice');

    $cookies = [];
    login('auditfail');
    check(request('POST', '/ausencias', notice(['turno'=>'Tarde']))[0] === 503, 'audit failure rejects the complete notice transaction');
    [, $body] = request('GET', '/ausencias');
    check(substr_count($body, 'data-absence-notice') === 0, 'audit failure leaves no publicly visible notice');

    $cookies = [];
    login('alertfail');
    check(request('POST', '/ausencias', notice(['turno'=>'Tarde']))[0] === 503, 'alert failure rejects the complete coverage transaction');
    [, $body] = request('GET', '/ausencias');
    check(substr_count($body, 'data-absence-notice') === 0, 'alert failure leaves no publicly visible notice');

    $cookies = [];
    login('otro');
    [, $body] = request('GET', '/ausencias');
    check(substr_count($body, 'data-absence-notice') === 0 && !str_contains($body, 'Situación resuelta'), 'auxiliary cannot view another auxiliary notices');

    $cookies = [];
    login('director');
    check(request('GET', '/ausencias')[0] === 403, 'director cannot use auxiliary notice endpoint');
    [, $body] = request('GET', '/auditoria?usuario=auxiliar&accion=Registrar%20Aviso%20de%20Inasistencia');
    check(str_contains($body, 'Registrar Aviso de Inasistencia') && str_contains($body, 'aviso_inasistencia') && str_contains($body, 'auxiliar') && str_contains($body, date('Y-m-d')), 'director can publicly inspect notice audit user and timestamp');
    [, $body] = request('GET', '/auditoria?usuario=auxiliar&accion=Requiere%20Suplente');
    check(str_contains($body, 'Requiere Suplente') && str_contains($body, 'asignacion_sala_turno') && str_contains($body, date('Y-m-d')), 'director can publicly inspect coverage transition audit entity and timestamp');
    echo "CHECKS: $checks\n";
} finally {
    $fixture = null;
    proc_terminate($process);
    proc_close($process);
    removeOwnedDirectory($tmp);
}
