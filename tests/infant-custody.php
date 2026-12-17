<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/sgiel-custody-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);
// Explicit public source manifest: bootstrap stays real, including its eager loads.
$files = ['index.php', 'config/bootstrap.php', 'config/routes.php', 'public/style.css',
    'views/layout/particles.php', 'views/auth/login.php', 'views/infants/index.php', 'views/infants/dossier.php',
    'views/infants/custody.php', 'views/audit/index.php', 'middleware/AuthMiddleware.php', 'middleware/RolePreview.php', 'controllers/RolePreviewController.php',
    'tests/fixtures/assignment-history-schema.sql'];
foreach ([
    'Dni', 'AdminAccessPolicy', 'InfantBirthDate', 'ExpiredMedicalAlert', 'RoomAttendanceOmissionAlert', 'WhatsAppContact', 'Usuario', 'LogAuditoria', 'ParametroSistema', 'PersonalVoluntario',
    'PersonnelRegistration', 'PersonnelEditing', 'PersonnelPinReset', 'PersonnelWebAccountReset', 'PersonnelWebCredentials',
    'PersonnelDeactivation', 'PersonnelReactivation', 'AuxiliaryAvailability', 'NoticeOfAbsence', 'RoomShiftAssignment', 'AssignmentHistory',
    'KioskAttendance', 'KioskTerminal', 'WeeklyLiquidation', 'InfantCustody', 'DirectorPolicy',
    'SpaceRegistry', 'TutorRegistry', 'TutorEditing', 'TutorNotification', 'PedagogicalObservation', 'InfantEditing',
    'InfantRegistry', 'VacancyReservations', 'InfantMatriculation', 'InfantArchival',
    'MedicalRecord', 'InsurancePolicy', 'CronAutomations', 'AnnualReportAI', 'InfantAttendance',
    'ProtectedEvidence', 'ReportIncidentSelection',
] as $name) $files[] = "models/$name.php";
foreach ([
    'Auth', 'Dashboard', 'Audit', 'Settings', 'Personnel', 'PersonnelWebAccountReset',
    'PersonnelPinReset', 'NoticeOfAbsence', 'Availability', 'Assignment', 'Kiosk', 'Jornada',
    'Liquidation', 'InfantCustody', 'Space', 'TutorEditing', 'Tutor', 'TutorNotification', 'PedagogicalObservation',
    'InfantEditing', 'Infant', 'InfantArchival', 'Matriculation', 'Medical', 'Insurance',
    'AnnualReport', 'Attendance', 'PersonnelDeactivation', 'PersonnelReactivation', 'PersonnelEditing', 'PersonnelRegistration',
] as $name) $files[] = "controllers/{$name}Controller.php";
$files[] = 'services/PdfService.php';
$files[] = 'services/MailConfiguration.php';
$files[] = 'services/KioskMailTransportFactory.php';
$files[] = 'services/MailTransport.php';
$files[] = 'services/EvidenceAppendix.php';
$files[] = 'lib/EvidenceUpload.php';
$files[] = 'lib/ReportEvidenceContext.php';
// Real installed phone runtime for the dossier's unchanged AR phone fixture.
// No PDF/CSV paths are exercised. Unexpected autoload requests fail closed.
$phone = 'vendor/giggsey/libphonenumber-for-php-lite/';
foreach ([
    'CountryCodeSource', 'CountryCodeToRegionCodeMap', 'MatchType', 'Matcher',
    'MatcherAPIInterface', 'MetadataSourceInterface', 'MultiFileMetadataSourceImpl',
    'NumberFormat', 'NumberParseException', 'PhoneMetadata', 'PhoneNumber', 'PhoneNumberDesc',
    'PhoneNumberFormat', 'PhoneNumberMatch', 'PhoneNumberType', 'PhoneNumberUtil',
    'RegexBasedMatcher', 'ShortNumberCost', 'ShortNumberInfo', 'ShortNumbersRegionCodeSet',
    'ValidationResult', 'data/PhoneNumberMetadata_AR',
] as $name) $files[] = $phone . "src/$name.php";
$files[] = $phone . 'LICENSE.txt';
$files[] = $phone . 'composer.json';
$polyfill = 'vendor/symfony/polyfill-mbstring/';
foreach (['LICENSE', 'composer.json', 'Mbstring.php', 'bootstrap.php', 'bootstrap72.php', 'bootstrap80.php',
    'Resources/unidata/caseFolding.php', 'Resources/unidata/eastAsianWidthRegexp.php',
    'Resources/unidata/lowerCase.php', 'Resources/unidata/titleCase.php',
    'Resources/unidata/titleCaseRegexp.php', 'Resources/unidata/upperCase.php'] as $file) $files[] = $polyfill . $file;
foreach ($files as $file) {
    $source = $root;
    foreach (explode('/', $file) as $part) {
        $source .= '/' . $part;
        if (is_link($source)) throw new RuntimeException("Symlink forbidden: $file");
    }
    if (!is_file($source)) throw new RuntimeException("Missing public manifest file: $file");
    if (!is_dir(dirname($tmp . '/' . $file))) mkdir(dirname($tmp . '/' . $file), 0700, true);
    if (!copy($source, $tmp . '/' . $file)) throw new RuntimeException("Copy failed: $file");
}
file_put_contents($tmp . '/vendor/autoload.php', <<<'PHP'
<?php
spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'libphonenumber\\' => __DIR__ . '/giggsey/libphonenumber-for-php-lite/src/',
        'Symfony\\Polyfill\\Mbstring\\' => __DIR__ . '/symfony/polyfill-mbstring/',
    ];
    foreach ($prefixes as $prefix => $directory) {
        if (!str_starts_with($class, $prefix)) continue;
        $relative = substr($class, strlen($prefix));
        if (!preg_match('/^[A-Za-z0-9_\\\\]+$/D', $relative)) break;
        $file = $directory . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) { require $file; return; }
    }
    throw new RuntimeException('Unsupported custody fixture dependency: ' . $class);
});
require __DIR__ . '/symfony/polyfill-mbstring/bootstrap.php';
PHP
);
$db = new PDO('sqlite:' . $tmp . '/fixture.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER); CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,dni TEXT,funcion_operativa TEXT,activo INTEGER); CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER); CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,cupo_maximo INTEGER,cupo_disponible INTEGER,turno TEXT DEFAULT 'Manana',activo INTEGER DEFAULT 1); CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,id_tutor INTEGER,dni TEXT,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,escuela_contra_turno TEXT,estado_expediente TEXT); CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY,dni TEXT,nombre TEXT,apellido TEXT,parentesco TEXT,telefono_whatsapp TEXT,domicilio_barrio TEXT); CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER,fecha_alta TEXT,estado_matricula TEXT); CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT); CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY,id_voluntario INTEGER,fecha TEXT,hora_entrada TEXT,hora_salida TEXT,estado_jornada TEXT); CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY,id_matricula INTEGER,id_asignacion_custodia INTEGER,fecha TEXT,estado_presentismo TEXT,hora_registro TEXT); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT,fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP); CREATE TABLE parametro_sistema(id INTEGER PRIMARY KEY, paginacion_filas INTEGER); INSERT INTO parametro_sistema VALUES(1, 20);");
$db->exec(file_get_contents($tmp . '/tests/fixtures/assignment-history-schema.sql'));
$password = password_hash('Test-password-123', PASSWORD_DEFAULT);
$db->exec("INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala'),(3,'SuperAdmin'); INSERT INTO usuario VALUES(1,1,'directora','$password',1),(2,2,'auxiliar','$password',1),(3,3,'admin','$password',1); INSERT INTO personal_voluntario VALUES(1,1,'Dora','Directora','111','Directora',1),(2,2,'Ana','Auxiliar','222','Auxiliar de Sala',1),(3,3,'Sam','Admin','333','Mantenimiento y Limpieza',1); INSERT INTO auxiliar_sala VALUES(1,2); INSERT INTO espacio_formativo VALUES(1,'Sala Uno',10,9,'Manana',1); INSERT INTO tutor_responsable VALUES(1,'444','Tina','Tutor','Madre','123','Centro'); INSERT INTO infante VALUES(1,1,'55555555','Nina','Nino','2020-01-01',NULL,'Baja Logica'); INSERT INTO matricula VALUES(1,1,1,2024,'2024-01-01','Inactiva'); INSERT INTO asignacion_sala_turno VALUES(1,1,1,'2024-05-01','Manana','Finalizada'),(2,1,1,'2024-05-01','Tarde','Activa'),(3,1,1,'2024-05-03','Manana','Activa'); INSERT INTO jornada VALUES(1,2,'2024-05-01','08:01:02','12:03:04','Cerrada'); INSERT INTO asistencia_infante VALUES(1,1,1,'2024-05-01','Presente','09:12:13'),(2,1,3,'2024-05-03','Presente','09:00:00');");
$db = null;
file_put_contents($tmp . '/config/Database.php', '<?php class Database { public static function getConexion(): PDO { static $pdo; return $pdo ??= new PDO("sqlite:" . dirname(__DIR__) . "/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); }}');
$listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
$port = (int) substr(strrchr(stream_socket_get_name($listener, false), ':'), 1);
fclose($listener);
$process = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $tmp, $tmp . '/index.php'], [0=>['pipe','r'], 1=>['file',"$tmp/server.log",'a'], 2=>['file',"$tmp/server.log",'a']], $pipes, $tmp);
$cookies = []; $checks = 0;
function request(string $method, string $path, array $data = []): array {
    global $port, $cookies;
    $curl = curl_init("http://127.0.0.1:$port$path");
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_FOLLOWLOCATION=>false, CURLOPT_CUSTOMREQUEST=>$method, CURLOPT_TIMEOUT=>5, CURLOPT_COOKIE=>http_build_query($cookies, '', '; '), CURLOPT_HEADERFUNCTION=>function ($curl, $line) use (&$cookies) { if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i', $line, $m)) $cookies[$m[1]] = $m[2]; return strlen($line); }]);
    if ($method === 'POST') curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
    $body = curl_exec($curl);
    if ($body === false) throw new RuntimeException(curl_error($curl));
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), $body];
}
function login(string $username): void {
    global $cookies, $tmp; $cookies = [];
    [$status, $body] = request('GET', '/login');
    if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $body, $m)) {
        $log = (string) file_get_contents($tmp . '/server.log');
        preg_match_all('/(?:PHP (?:Fatal error|Warning):[^\r\n]*|Failed opening required[^\r\n]*|failed to open stream[^\r\n]*)/i', $log, $errors);
        throw new RuntimeException('Missing CSRF; status ' . $status . ', body length: ' . strlen($body) . '; diagnostics: ' . implode('; ', $errors[0]));
    }
    if (request('POST', '/login', ['username'=>$username, 'password'=>'Test-password-123', 'csrf'=>$m[1]])[0] !== 303) throw new RuntimeException('Login failed');
}
function check(bool $ok, string $message): void { global $checks; if (!$ok) throw new RuntimeException('FAIL: ' . $message); $checks++; echo "PASS: $message\n"; }
function auditTotal(): int { [$status, $body] = request('GET', '/auditoria'); if ($status !== 200 || !preg_match('/Total: (\d+)/', $body, $m)) throw new RuntimeException('Audit unavailable'); return (int)$m[1]; }
try {
    for ($i = 0; $i < 30; $i++) { if ($socket = @fsockopen('127.0.0.1', $port, $n, $e, .1)) { fclose($socket); break; } usleep(100000); }
    login('directora');
    [$status, $body] = request('GET', '/infantes/custodia?id=1&fecha=2024-05-01&turno=Manana');
    check($status === 200 && str_contains($body, 'Ana Auxiliar') && str_contains($body, '222') && str_contains($body, '08:01:02') && str_contains($body, '12:03:04') && str_contains($body, 'Cerrada') && str_contains($body, 'Presente') && str_contains($body, '09:12:13') && str_contains($body, 'No consta en los registros disponibles'), 'historical inactive enrolment exposes recorded evidence without inventing recorder');
    [$status, $body] = request('GET', '/infantes/custodia?id=1&fecha=2024-05-01&turno=Tarde');
    check($status === 200 && str_contains($body, 'Responsabilidad directiva asignada a Ana Auxiliar - Sin registro de toma de asistencia en aula') && !str_contains($body, '09:12:13') && !str_contains($body, 'Ausente'), 'shift filter and missing attendance alert do not invent absence');
    [$status, $body] = request('GET', '/infantes/custodia?id=1&fecha=2024-05-03&turno=Manana');
    check($status === 200 && str_contains($body, 'Responsable designado registrado: Ana Auxiliar') && str_contains($body, 'DNI 222') && str_contains($body, 'Fichaje: No consta en los registros disponibles') && str_contains($body, 'Presente') && str_contains($body, '09:00:00') && str_contains($body, 'Responsabilidad directiva asignada a Ana Auxiliar - Sin registro de toma de asistencia en aula'), 'missing punch triggers exact alert while retaining assignment and recorded attendance');
    [$status, $body] = request('GET', '/auditoria?accion=Consultar%20Custodia');
    check($status === 200 && str_contains($body, 'directora') && str_contains($body, 'Consultar Custodia') && preg_match('/\d{4}-\d\d-\d\d \d\d:\d\d:\d\d/', $body) === 1, 'consultation publicly audited with actor and time');
    $before = auditTotal();
    [$snapshotStatus, $snapshot] = request('GET', '/infantes/legajo?id=1');
    [$status, $body] = request('GET', '/infantes/custodia?id=1&fecha=2024-02-30&turno=Manana');
    check($status === 422 && $body === 'Datos de consulta inválidos.' && auditTotal() === $before, 'invalid date has no audit effect');
    [$status, $body] = request('GET', '/infantes/custodia?id=1&fecha=2024-05-01&turno=Otro');
    check($status === 422 && $body === 'Datos de consulta inválidos.' && auditTotal() === $before, 'invalid shift has no audit effect');
    [$afterStatus, $afterSnapshot] = request('GET', '/infantes/legajo?id=1');
    check($snapshotStatus === 200 && $afterStatus === 200 && $snapshot === $afterSnapshot && auditTotal() === $before, 'invalid inputs leave public dossier and total audit unchanged');
    login('admin');
    $beforeAdmin = auditTotal();
    [$status, $body] = request('GET', '/infantes/custodia?id=1&fecha=2024-05-01&turno=Manana');
    check($status === 200 && str_contains($body, 'Ana Auxiliar') && auditTotal() === $beforeAdmin + 1, 'SuperAdmin parity can inspect custody with audit');
    login('auxiliar');
    [$status, $body] = request('GET', '/infantes/custodia?id=1&fecha=2024-05-01&turno=Manana');
    check($status === 200 && str_contains($body, 'Ana Auxiliar'), 'Personal Pedagogico can consult custody');
    [$status, $body] = request('GET', '/infantes?dni=55555555');
    check($status === 200 && str_contains($body, 'Nino, Nina') && str_contains($body, '/infantes/legajo?id='), 'existing CU18 search remains accessible to auxiliary');
    [$status, $body] = request('GET', '/infantes/legajo?id=1');
    check($status === 200 && str_contains($body, 'Legajo Integral de Infante'), 'existing dossier remains accessible to auxiliary');
    login('directora');
    [$status, $body] = request('GET', '/infantes/custodia?id=1&fecha=2024-05-02&turno=Manana');
    check($status === 200 && !str_contains($body, 'Ana Auxiliar') && !str_contains($body, '08:01:02') && str_contains($body, 'Asignación: No consta'), 'date filter excludes other-day assignment and punches');
    $diagnostics = file_get_contents($tmp . '/server.log');
    if (preg_match('/(?:PHP (?:Warning|Fatal|Parse|Deprecated)|Uncaught|Stack trace:)/i', $diagnostics)) throw new RuntimeException('PHP server diagnostics: ' . $diagnostics);
    echo "CHECKS: $checks\n";
} finally {
    if (is_resource($process)) { proc_terminate($process); proc_close($process); }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($iterator as $item) { if ($item->isDir()) rmdir($item->getPathname()); else unlink($item->getPathname()); }
    rmdir($tmp);
}
