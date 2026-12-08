<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/sgiel-absence-review-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);
// Bootstrap requires these application classes even when a route does not use them.
$bootstrap = file_get_contents($root . '/config/bootstrap.php');
preg_match_all("~require_once dirname\\(__DIR__\\) \\. '/((?:models|controllers|middleware|services)/[^']+)'~", $bootstrap, $matches);
$files = array_merge($matches[1], ['middleware/RolePreview.php', 'controllers/RolePreviewController.php', 'models/AssignmentHistory.php', 'models/InfantBirthDate.php', 'models/ExpiredMedicalAlert.php', 'models/RoomAttendanceOmissionAlert.php', 'models/AdminAccessPolicy.php', 'models/PersonnelWebCredentials.php', 'index.php', 'config/bootstrap.php', 'config/routes.php', 'public/style.css', 'views/layout/particles.php', 'views/auth/login.php', 'views/absences/form.php', 'views/absences/review.php', 'views/assignments/index.php', 'views/audit/index.php']);
foreach (array_unique($files) as $file) {
    $target = $tmp . '/' . $file;
    if (!is_file($root . '/' . $file)) throw new RuntimeException("Missing fixture dependency: $file; zero tests run.");
    if (!is_dir(dirname($target))) mkdir(dirname($target), 0700, true);
    if (!copy($root . '/' . $file, $target)) throw new RuntimeException("Cannot copy fixture dependency: $file; zero tests run.");
}
mkdir($tmp . '/vendor');
file_put_contents($tmp . '/vendor/autoload.php', '<?php require ' . var_export($root . '/vendor/autoload.php', true) . ';');
$db = new PDO('sqlite:' . $tmp . '/fixture.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER); CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,funcion_operativa TEXT,activo INTEGER); CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER); CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,cupo_maximo INTEGER); CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT,asignado_por_directora INTEGER); CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY,tipo_alerta TEXT,prioridad TEXT,mensaje TEXT,leida INTEGER DEFAULT 0,fecha_creacion TEXT DEFAULT CURRENT_TIMESTAMP); CREATE TABLE aviso_inasistencia(id_aviso INTEGER PRIMARY KEY,id_auxiliar INTEGER,fecha_ausencia TEXT,turno TEXT,motivo TEXT,tipo_novedad TEXT,observacion TEXT,estado TEXT,id_asignacion_original INTEGER,id_auxiliar_original INTEGER,id_alerta_cobertura INTEGER,actualizado_en TEXT DEFAULT CURRENT_TIMESTAMP); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT,fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP); CREATE TABLE disponibilidad_auxiliar(id_disponibilidad INTEGER PRIMARY KEY,id_auxiliar INTEGER,dia_semana TEXT,turno TEXT,disponible INTEGER);");
$db->exec("CREATE TABLE asignacion_custodia_version(id_version INTEGER PRIMARY KEY AUTOINCREMENT,id_asignacion INTEGER,id_usuario INTEGER,version INTEGER,origen_anterior TEXT,anterior TEXT,posterior TEXT,capturado_en TEXT);");
// The assignment board reads both fields from personnel records.
$db->exec('ALTER TABLE personal_voluntario ADD COLUMN telefono_whatsapp TEXT');
$db->exec('ALTER TABLE personal_voluntario ADD COLUMN dni TEXT');
$password = password_hash('Test-password-123', PASSWORD_DEFAULT);
$db->exec("INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala'),(3,'SuperAdmin'); INSERT INTO usuario VALUES(1,1,'directora','$password',1),(2,2,'auxiliar','$password',1),(3,3,'admin','$password',1),(4,2,'otra','$password',1); INSERT INTO personal_voluntario(id_voluntario,id_usuario,nombre,apellido,funcion_operativa,activo) VALUES(1,1,'Dora','Directora','Directora',1),(2,2,'Ana','Auxiliar','Auxiliar de Sala',1),(3,3,'Sam','Admin','Mantenimiento y Limpieza',1),(4,4,'Bea','Otra','Auxiliar de Sala',1); INSERT INTO auxiliar_sala VALUES(1,2),(2,4); INSERT INTO espacio_formativo VALUES(1,'Sala Uno',10); INSERT INTO asignacion_sala_turno VALUES(1,1,1,date('now'),'Manana','Requiere Suplente',1); INSERT INTO alerta_sistema VALUES(1,'Sala Descubierta','Critica','Aviso de inasistencia: sala 1',0,CURRENT_TIMESTAMP); INSERT INTO aviso_inasistencia VALUES(1,1,date('now'),'Manana','Salud','Inasistencia Total','Control','Vigente',1,1,1,CURRENT_TIMESTAMP);");
// Independent pending notices exercise continuation and a replacement in the same assignment row.
$db->exec("INSERT INTO espacio_formativo VALUES(2,'Sala Dos',10),(3,'Sala Tres',10); INSERT INTO asignacion_sala_turno VALUES(2,1,2,date('now'),'Manana','Requiere Suplente',1),(3,1,3,date('now'),'Manana','Requiere Suplente',1); INSERT INTO aviso_inasistencia VALUES(2,1,date('now'),'Manana','Salud','Inasistencia Total','Continuar','Cancelación Pendiente de Revisión',2,1,NULL,CURRENT_TIMESTAMP),(3,1,date('now'),'Manana','Salud','Inasistencia Total','Reemplazo','Cancelación Pendiente de Revisión',3,1,NULL,CURRENT_TIMESTAMP);");
file_put_contents($tmp . '/config/Database.php', '<?php class Database { public static function getConexion(): PDO { static $pdo; return $pdo ??= new PDO("sqlite:" . dirname(__DIR__) . "/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); }}');
$listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $error); $port = (int)substr(strrchr(stream_socket_get_name($listener, false), ':'), 1); fclose($listener);
$process = proc_open([PHP_BINARY, '-d', 'log_errors=1', '-d', 'error_log=php://stderr', '-d', 'error_reporting=-1', '-S', "127.0.0.1:$port", '-t', $tmp, $tmp . '/index.php'], [0=>['pipe','r'], 1=>['file',"$tmp/server.log",'a'], 2=>['file',"$tmp/server.log",'a']], $pipes, $tmp);
if (!is_resource($process)) throw new RuntimeException('Server setup failed; zero tests run.');
$cookies = []; $checks = 0;
function reviewRequest(string $method, string $path, array $data = []): array { global $port, $cookies; $headers=[]; $curl=curl_init("http://127.0.0.1:$port$path"); curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_TIMEOUT=>5,CURLOPT_COOKIE=>http_build_query($cookies,'','; '),CURLOPT_HEADERFUNCTION=>function($h,$line)use(&$headers){global $cookies;$headers[]=trim($line);if(preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i',$line,$m))$cookies[$m[1]]=$m[2];return strlen($line);}]); if($method==='POST')curl_setopt($curl,CURLOPT_POSTFIELDS,http_build_query($data));$body=curl_exec($curl);if($body===false)throw new RuntimeException(curl_error($curl));return [curl_getinfo($curl,CURLINFO_HTTP_CODE),$body,implode("\n",$headers)]; }
function reviewCsrf(): string { [$status, $body]=reviewRequest('GET','/login'); preg_match('/name="csrf" value="([a-f0-9]+)"/',$body,$m) or throw new RuntimeException('Token missing; HTTP ' . $status . '; server log: ' . file_get_contents($GLOBALS['tmp'] . '/server.log')); return $m[1]; }
function reviewLogin(string $user): void { reviewRequest('POST','/login',['username'=>$user,'password'=>'Test-password-123','csrf'=>reviewCsrf()]); }
function reviewCheck(bool $ok, string $message): void { global $checks; if(!$ok)throw new RuntimeException("FAIL: $message");$checks++;echo "PASS: $message\n"; }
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
function ownerNoticeRows(array $ownerCookies): string {
    global $cookies;
    $directorCookies = $cookies;
    $cookies = $ownerCookies;
    try {
        [$status, $body] = reviewRequest('GET', '/ausencias');
        if ($status !== 200) throw new RuntimeException('Owner notice snapshot unavailable');
        preg_match_all('/<tr data-absence-notice>.*?<\/tr>/s', $body, $rows);
        return implode("\n", $rows[0]);
    } finally { $cookies = $directorCookies; }
}
function auditTotal(): int {
    [$status, $body] = reviewRequest('GET', '/auditoria');
    if ($status !== 200 || !preg_match('/Total: (\d+)/', $body, $match)) throw new RuntimeException('Audit total unavailable');
    return (int) $match[1];
}
try {
    // Exercise the public domain boundary directly, including inactive accounts that cannot log in.
    require_once $root . '/models/NoticeOfAbsence.php';
    $db->exec("INSERT INTO rol VALUES(4,'Admin'); INSERT INTO usuario VALUES(5,4,'generic','$password',1),(6,1,'inactive','$password',0); INSERT INTO personal_voluntario(id_voluntario,id_usuario,nombre,apellido,funcion_operativa,activo) VALUES(5,5,'Generic','Admin','Directora',1),(6,6,'Inactive','Director','Directora',1)");
    $snapshot = static function () use ($db): array {
        $tables = $db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
        $state = [];
        foreach ($tables as $table) $state[$table] = $db->query('SELECT * FROM "' . str_replace('"', '""', $table) . '" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
        return $state;
    };
    $noticeModel = new NoticeOfAbsence($db);
    foreach ([5 => 'generic Admin', 6 => 'inactive Directora'] as $actor => $label) {
        $before = $snapshot(); $denied = false;
        try { $noticeModel->confirmCancellation($actor, 2, 'restaurar'); }
        catch (LogicException $error) { $denied = $error->getMessage() === 'Solo la Directora activa puede confirmar la cancelación.'; }
        reviewCheck($denied && $before === $snapshot(), "$label denied without changing any fixture table or counter");
    }
    for($i=0;$i<30;$i++){if($s=@fsockopen('127.0.0.1',$port,$n,$e,.1)){fclose($s);break;}usleep(100000);}
    reviewLogin('auxiliar');
    [$status,,] = reviewRequest('POST','/ausencias/anular',['csrf'=>reviewCsrf(),'id_aviso'=>1]);
    reviewCheck($status === 303, 'own auxiliary cancellation enters pending review');
    [, $body] = reviewRequest('GET','/ausencias');
    reviewCheck(str_contains($body, 'Cancelación Pendiente de Revisión') && str_contains($body, 'Requiere Suplente') && str_contains($body, 'Critica'), 'pending cancellation retains notice history, coverage, and linked alert');
    $ownerCookies = $cookies;
    reviewCheck(reviewRequest('POST','/ausencias/anular',['csrf'=>'bad','id_aviso'=>1])[0] === 403, 'cancellation requires CSRF without state change');
    $cookies=[]; reviewLogin('otra');
    reviewCheck(reviewRequest('POST','/ausencias/anular',['csrf'=>reviewCsrf(),'id_aviso'=>1])[0] === 404, 'auxiliary cannot cancel another auxiliary notice');
    $cookies=[]; reviewLogin('admin');
    [$adminStatus, $adminBody] = reviewRequest('GET','/ausencias/revision');
    reviewCheck($adminStatus === 200 && str_contains($adminBody, 'Cancelación Pendiente de Revisión'), 'SuperAdmin without operational Directora personnel sees pending reviews');
    reviewCheck(reviewRequest('POST','/ausencias/revision/confirmar',['csrf'=>reviewCsrf(),'id_aviso'=>2,'decision'=>'continuar'])[0] === 303, 'SuperAdmin without operational Directora personnel confirms cancellation');
    $cookies=[]; reviewLogin('directora');
    [$status, $body] = reviewRequest('GET','/ausencias/revision');
    if ($status !== 200) echo 'Review response: HTTP ' . $status . ' body=' . json_encode($body, JSON_UNESCAPED_UNICODE) . "\n";
    reviewCheck($status === 200 && str_contains($body, 'Cancelación Pendiente de Revisión'), 'actual Directora sees pending review list');
    reviewCheck(reviewRequest('POST','/ausencias/revision/confirmar',['csrf'=>'bad','id_aviso'=>1,'decision'=>'restaurar'])[0] === 403, 'director confirmation requires CSRF');
    [, $beforeList] = reviewRequest('GET','/ausencias/revision');
    [, $beforeAudit] = reviewRequest('GET','/auditoria?accion=Confirmar%20cancelaci%C3%B3n%20de%20aviso');
    [, $beforeBoard] = reviewRequest('GET','/asignaciones?fecha='.date('Y-m-d').'&turno=Manana');
    $beforeOwner = ownerNoticeRows($ownerCookies);
    $beforeTotal = auditTotal();
    [$invalidStatus, $invalidBody] = reviewRequest('POST','/ausencias/revision/confirmar',['csrf'=>reviewCsrf(),'id_aviso'=>1,'decision'=>'invalida']);
    [, $afterList] = reviewRequest('GET','/ausencias/revision');
    [, $afterAudit] = reviewRequest('GET','/auditoria?accion=Confirmar%20cancelaci%C3%B3n%20de%20aviso');
    [, $afterBoard] = reviewRequest('GET','/asignaciones?fecha='.date('Y-m-d').'&turno=Manana');
    reviewCheck($invalidStatus === 422 && $invalidBody === 'Decisión inválida.' && $beforeList === $afterList && $beforeAudit === $afterAudit && $beforeBoard === $afterBoard, 'invalid decision rejects without changing pending list, coverage or audit');
    $afterOwner = ownerNoticeRows($ownerCookies);
    reviewCheck(str_contains($beforeOwner, 'Cancelación Pendiente de Revisión') && str_contains($beforeOwner, 'Critica') && $beforeOwner === $afterOwner && $beforeTotal === auditTotal(), 'invalid decision preserves owner history, notice status, linked alert and total audit count');
    [$status,,] = reviewRequest('POST','/ausencias/revision/confirmar',['csrf'=>reviewCsrf(),'id_aviso'=>1,'decision'=>'restaurar']);
    reviewCheck($status === 303, 'actual Directora confirms and restores same original uncovered assignment');
    [, $body] = reviewRequest('GET','/asignaciones?fecha='.date('Y-m-d').'&turno=Manana');
    reviewCheck(str_contains($body, 'Activa'), 'restoration returns original assignment to active');
    [, $body] = reviewRequest('GET','/auditoria?usuario=directora&accion=Confirmar%20cancelaci%C3%B3n%20de%20aviso');
    reviewCheck(str_contains($body, 'Confirmar cancelación de aviso') && str_contains($body, date('Y-m-d')), 'director confirmation is publicly audited with actor and time');
    foreach ([['auxiliar','Solicitar cancelación de aviso'], ['directora','Restaurar cobertura original'], ['directora','Confirmar cancelación de aviso']] as [$actor, $action]) {
        [$auditStatus, $auditBody] = reviewRequest('GET','/auditoria?' . http_build_query(['usuario'=>$actor,'accion'=>$action]));
        reviewCheck($auditStatus === 200 && str_contains($auditBody, $actor) && str_contains($auditBody, $action) && preg_match('/' . date('Y-m-d') . ' [0-9]{2}:[0-9]{2}:[0-9]{2}/', $auditBody) === 1, "audit identifies actor and timestamp: $action");
    }
    [, $beforeList] = reviewRequest('GET','/ausencias/revision');
    [, $beforeAudit] = reviewRequest('GET','/auditoria?accion=Confirmar%20cancelaci%C3%B3n%20de%20aviso');
    [, $beforeBoard] = reviewRequest('GET','/asignaciones?fecha='.date('Y-m-d').'&turno=Manana');
    $beforeOwner = ownerNoticeRows($ownerCookies);
    $beforeTotal = auditTotal();
    [$staleStatus, $staleBody] = reviewRequest('POST','/ausencias/revision/confirmar',['csrf'=>reviewCsrf(),'id_aviso'=>1,'decision'=>'restaurar']);
    [, $afterList] = reviewRequest('GET','/ausencias/revision');
    [, $afterAudit] = reviewRequest('GET','/auditoria?accion=Confirmar%20cancelaci%C3%B3n%20de%20aviso');
    [, $afterBoard] = reviewRequest('GET','/asignaciones?fecha='.date('Y-m-d').'&turno=Manana');
    reviewCheck($staleStatus === 409 && $staleBody === 'El aviso no está pendiente de revisión.' && $beforeList === $afterList && $beforeAudit === $afterAudit && $beforeBoard === $afterBoard, 'stale confirmation leaves pending list, coverage and audit unchanged');
    $afterOwner = ownerNoticeRows($ownerCookies);
    reviewCheck(str_contains($beforeOwner, 'Cancelado Confirmado') && str_contains($beforeOwner, 'Critica') && $beforeOwner === $afterOwner && $beforeTotal === auditTotal(), 'stale decision preserves owner history, notice status, linked alert and total audit count');
    // Notice 2 was continued by SuperAdmin above; preserve the coverage assertion.
    [, $board] = reviewRequest('GET','/asignaciones?fecha='.date('Y-m-d').'&turno=Manana');
    reviewCheck((bool) preg_match('/Sala Dos(?:(?!<\/tr>).)*Requiere Suplente(?:(?!<\/tr>).)*Auxiliar, Ana/s', $board), 'continue retains existing uncovered assignment');
    reviewCheck(reviewRequest('POST','/asignaciones/asignar',['csrf'=>reviewCsrf(),'id_espacio'=>3,'id_auxiliar'=>2,'fecha'=>date('Y-m-d'),'turno'=>'Manana','forzar'=>1])[0] === 303, 'director assigns replacement in original row');
    reviewCheck(reviewRequest('POST','/ausencias/revision/confirmar',['csrf'=>reviewCsrf(),'id_aviso'=>3,'decision'=>'restaurar'])[0] === 303, 'director closes cancellation after replacement');
    [, $board] = reviewRequest('GET','/asignaciones?fecha='.date('Y-m-d').'&turno=Manana');
    reviewCheck((bool) preg_match('/Sala Tres(?:(?!<\/tr>).)*Activa(?:(?!<\/tr>).)*Otra, Bea/s', $board), 'same-row replacement remains assigned after restoration decision');
    echo "CHECKS: $checks\n";
} finally { unset($noticeModel, $snapshot); $db=null; proc_terminate($process); proc_close($process); removeOwnedDirectory($tmp); }
