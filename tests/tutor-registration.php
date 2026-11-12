<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/sgiel-tutor-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);
$files = [
    'index.php', 'config/bootstrap.php', 'config/routes.php', 'public/style.css',
    'models/WhatsAppContact.php', 'models/Usuario.php', 'models/LogAuditoria.php', 'models/DirectorPolicy.php',
    'middleware/AuthMiddleware.php', 'controllers/AuthController.php', 'controllers/DashboardController.php',
    'controllers/AuditController.php', 'models/ParametroSistema.php', 'controllers/SettingsController.php',
    'models/PersonalVoluntario.php', 'controllers/PersonnelController.php', 'models/PersonnelRegistration.php',
    'models/PersonnelEditing.php', 'models/PersonnelDeactivation.php', 'models/AuxiliaryAvailability.php',
    'controllers/AvailabilityController.php',
    'models/RoomShiftAssignment.php', 'controllers/AssignmentController.php', 'models/KioskAttendance.php',
    'controllers/KioskController.php', 'controllers/JornadaController.php', 'models/WeeklyLiquidation.php',
    'controllers/LiquidationController.php',
    'models/InfantRegistry.php', 'controllers/InfantController.php', 'models/InfantMatriculation.php',
    'controllers/MatriculationController.php', 'models/MedicalRecord.php', 'controllers/MedicalController.php',
    'models/InsurancePolicy.php', 'controllers/InsuranceController.php', 'services/PdfService.php',
    'models/CronAutomations.php', 'models/AnnualReportAI.php', 'controllers/AnnualReportController.php',
    'models/InfantAttendance.php', 'controllers/AttendanceController.php', 'controllers/PersonnelDeactivationController.php',
    'controllers/PersonnelEditingController.php', 'controllers/PersonnelRegistrationController.php',
    'views/auth/login.php', 'views/audit/index.php', 'views/infants/index.php', 'views/infants/dossier.php', 'views/infants/waitlist.php',
];
foreach ([
    'models/TutorRegistry.php',
    'controllers/TutorController.php',
    'views/tutors/create.php',
    'models/NoticeOfAbsence.php',
    'controllers/NoticeOfAbsenceController.php',
    'models/InfantCustody.php',
    'controllers/InfantCustodyController.php',
] as $file) {
    if (is_file($root . '/' . $file)) {
        $files[] = $file;
    }
}
foreach ($files as $file) {
    if (!is_dir(dirname($tmp . '/' . $file))) {
        mkdir(dirname($tmp . '/' . $file), 0700, true);
    }
    if (!copy($root . '/' . $file, $tmp . '/' . $file)) {
        throw new RuntimeException('Fixture setup failed: ' . $file);
    }
}
mkdir($tmp . '/vendor');
file_put_contents(
    $tmp . '/vendor/autoload.php',
    '<?php require ' . var_export($root . '/vendor/autoload.php', true) . ';'
);
file_put_contents($tmp . '/config/Database.php', <<<'PHP'
<?php
final class Database
{
    public static function getConexion(): PDO
    {
        return new PDO('sqlite:' . dirname(__DIR__) . '/fixture.sqlite', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
    }
}
PHP);
$db = new PDO('sqlite:' . $tmp . '/fixture.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(<<<'SQL'
    CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
    CREATE TABLE usuario (
        id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, username TEXT,
        password_hash TEXT, activo INTEGER
    );
    CREATE TABLE personal_voluntario (
        id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER,
        funcion_operativa TEXT, activo INTEGER
    );
    CREATE TABLE tutor_responsable (
        id_tutor INTEGER PRIMARY KEY AUTOINCREMENT, dni TEXT UNIQUE,
        nombre TEXT, apellido TEXT, parentesco TEXT,
        telefono_whatsapp TEXT, domicilio_barrio TEXT
    );
    CREATE TABLE log_auditoria (
        id_log INTEGER PRIMARY KEY, id_usuario INTEGER, accion TEXT,
        tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT,
        ip_origen TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE infante (
        id_infante INTEGER PRIMARY KEY, id_tutor INTEGER, dni TEXT,
        nombre TEXT, apellido TEXT, fecha_nacimiento TEXT, estado_expediente TEXT
    );
    CREATE TABLE matricula (
        id_matricula INTEGER PRIMARY KEY, id_infante INTEGER,
        id_espacio INTEGER, turno TEXT, estado_matricula TEXT
    );
    CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT);
SQL);
$hash = password_hash('Fixture-password-123', PASSWORD_DEFAULT);
$seed = $db->prepare('INSERT INTO usuario VALUES (?, ?, ?, ?, 1)');
foreach ([[1, 1, 'directora'], [2, 2, 'auxiliar'], [3, 3, 'admin']] as [$id, $role, $name]) {
    $seed->execute([$id, $role, $name, $hash]);
}
$db->exec(<<<'SQL'
    INSERT INTO rol VALUES (1,'Directora'), (2,'Auxiliar de Sala'), (3,'SuperAdmin');
    INSERT INTO personal_voluntario VALUES
        (1,1,'Directora',1), (2,3,'Mantenimiento y Limpieza',1);
    INSERT INTO tutor_responsable (dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio)
        VALUES ('123','Ana','Tutor','Madre','+5491134567890','Centro');
    INSERT INTO infante VALUES (1,1,'456','Nina','Nino','2020-01-01','Activo');
SQL);
$db->exec(<<<'SQL'
    ALTER TABLE infante ADD COLUMN escuela_contra_turno TEXT;
    ALTER TABLE espacio_formativo ADD COLUMN cupo_maximo INTEGER;
    ALTER TABLE espacio_formativo ADD COLUMN cupo_disponible INTEGER;
    ALTER TABLE matricula ADD COLUMN ciclo_lectivo INTEGER;
    ALTER TABLE matricula ADD COLUMN fecha_alta TEXT;
    CREATE TABLE lista_espera (
        id_espera INTEGER PRIMARY KEY, id_infante INTEGER,
        id_espacio_solicitado INTEGER, estado_espera TEXT,
        fecha_hora_inscripcion TEXT DEFAULT CURRENT_TIMESTAMP
    );
    INSERT INTO espacio_formativo VALUES (1,'Sala Uno',10,0);
SQL);
$db->exec(<<<'SQL'
    CREATE TRIGGER reject_tutor_audit BEFORE INSERT ON log_auditoria
    WHEN NEW.accion = 'Registrar Tutor'
        AND NEW.id_registro_afectado IN (
            SELECT id_tutor FROM tutor_responsable WHERE dni = '99999999'
        )
    BEGIN
        SELECT RAISE(ABORT, 'fixture audit failure');
    END
SQL);
$seed = null;
$db = null;
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
$port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
fclose($socket);
$process = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $tmp, $tmp . '/index.php'],
    [
        0 => ['pipe', 'r'],
        1 => ['file', $tmp . '/server.log', 'a'],
        2 => ['file', $tmp . '/server.log', 'a'],
    ],
    $pipes,
    $tmp
);
$cookies = [];
function request(string $method, string $path, array $data = []): array
{
    global $port, $cookies;
    $curl = curl_init("http://127.0.0.1:$port$path");
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_COOKIE => http_build_query($cookies, '', '; '),
        CURLOPT_HEADERFUNCTION => function ($curl, $line) use (&$cookies) {
            if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i', $line, $match)) {
                $cookies[$match[1]] = $match[2];
            }
            return strlen($line);
        },
    ]);
    if ($method === 'POST') {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
    }
    $body = curl_exec($curl);
    if ($body === false) {
        throw new RuntimeException(curl_error($curl));
    }
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), $body];
}
function check(bool $ok, string $name): void
{
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $name);
    }
    echo "PASS: $name\n";
}
function login(string $name): void
{
    global $cookies;
    $cookies = [];
    [, $html] = request('GET', '/login');
    if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $match)) {
        throw new RuntimeException('Missing login CSRF');
    }
    $response = request('POST', '/login', [
        'csrf' => $match[1],
        'username' => $name,
        'password' => 'Fixture-password-123',
    ]);
    check($response[0] === 303, 'login ' . $name);
}
function auditTotal(): int
{
    [$status, $html] = request('GET', '/auditoria');
    if ($status !== 200 || !preg_match('/Total: (\d+)/', $html, $match)) {
        throw new RuntimeException('Audit unavailable');
    }
    return (int) $match[1];
}
function tutorRows(): string
{
    [$status, $html] = request('GET', '/tutores/alta');
    if ($status !== 200 || !preg_match('~<tbody>.*?</tbody>~s', $html, $match)) {
        throw new RuntimeException('Tutor listing unavailable');
    }
    return $match[0];
}
function publicSnapshot(): array
{
    $total = auditTotal();
    $pages = [];
    for ($page = 1; $page <= max(1, (int) ceil($total / 20)); $page++) {
        [$status, $audit] = request('GET', '/auditoria?pagina=' . $page);
        if ($status !== 200 || !preg_match('~<tbody>.*?</tbody>~s', $audit, $rows)) {
            throw new RuntimeException('Audit listing unavailable');
        }
        $pages[] = $rows[0];
    }
    return [tutorRows(), request('GET', '/infantes/legajo?id=1'), $total, $pages];
}
function rejectedWithoutEffect(array $data, array $expected, string $label): void
{
    $before = publicSnapshot();
    $response = request('POST', '/tutores/alta', $data);
    check($response === $expected && publicSnapshot() === $before, $label);
}
try {
    for ($i = 0; $i < 30; $i++) {
        $connection = @fsockopen('127.0.0.1', $port, $number, $message, .1);
        if ($connection) {
            fclose($connection);
            break;
        }
        usleep(100000);
    }
    check(request('GET','/tutores/alta')[0] === 303, 'guest redirected');
    login('directora');
    [$status, $html] = request('GET', '/tutores/alta');
    check(
        $status === 200 && preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $m) === 1,
        'registration page and CSRF'
    );
    $csrf = $m[1];
    $valid = [
        'csrf' => $csrf,
        'dni' => '98765432',
        'nombre' => 'Maria',
        'apellido' => 'Prueba',
        'parentesco' => 'Madre',
        'telefono_whatsapp' => '+5491134567890',
        'domicilio_barrio' => 'Centro',
    ];
    $before = auditTotal();
    check(request('POST', '/tutores/alta', $valid)[0] === 303, 'register tutor');
    [$status, $list] = request('GET', '/tutores/alta?dni=98765432');
    check(
        $status === 200 && str_contains($list, 'Maria') && str_contains($list, '98765432'),
        'created tutor searchable'
    );
    [$status, $audit] = request('GET', '/auditoria?accion=Registrar%20Tutor');
    check(
        $status === 200 && str_contains($audit, 'directora')
        && str_contains($audit, 'Registrar Tutor')
        && preg_match('/\d{4}-\d\d-\d\d \d\d:\d\d:\d\d/', $audit) === 1
        && auditTotal() === $before + 1,
        'registration audit actor and time'
    );
    $snapshot = request('GET', '/tutores/alta?dni=98765432')[1];
    $allTutors = tutorRows();
    [$dossierStatus, $dossier] = request('GET', '/infantes/legajo?id=1');
    check($dossierStatus === 200 && str_contains($dossier, 'Tutor, Ana'), 'existing dossier available');
    $before = auditTotal();
    foreach (['dni', 'nombre', 'apellido', 'parentesco', 'telefono_whatsapp', 'domicilio_barrio'] as $field) {
        $bad = $valid;
        $bad[$field] = '';
        rejectedWithoutEffect(
            $bad,
            [422, 'Datos inválidos o DNI ya registrado. Revisá los campos.'],
            'invalid ' . $field . ' has no effect'
        );
    }
    $invalidCases = [
        'array' => ['nombre', ['x']],
        'control' => ['nombre', "A\x01B"],
        'long name' => ['nombre', str_repeat('A', 81)],
        'long surname' => ['apellido', str_repeat('A', 81)],
        'long relationship' => ['parentesco', str_repeat('A', 41)],
        'long address' => ['domicilio_barrio', str_repeat('A', 151)],
        'invalid DNI' => ['dni', '12x'],
        'long DNI' => ['dni', str_repeat('1', 16)],
        'invalid phone' => ['telefono_whatsapp', '123'],
        'long phone' => ['telefono_whatsapp', str_repeat('1', 26)],
    ];
    foreach ($invalidCases as $label => [$field, $value]) {
        $bad = $valid;
        $bad[$field] = $value;
        rejectedWithoutEffect(
            $bad,
            [422, 'Datos inválidos o DNI ya registrado. Revisá los campos.'],
            $label . ' rejected without effect'
        );
    }
    $bad = $valid;
    unset($bad['nombre']);
    rejectedWithoutEffect(
        $bad,
        [422, 'Datos inválidos o DNI ya registrado. Revisá los campos.'],
        'missing field rejected without effect'
    );
    $rollback = $valid;
    $rollback['dni'] = '99999999';
    rejectedWithoutEffect(
        $rollback,
        [503, 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.'],
        'audit failure rolls back tutor'
    );
    $boundary = $valid;
    $boundary['dni'] = '123456789012345';
    $boundary['nombre'] = str_repeat('N', 80);
    $boundary['apellido'] = str_repeat('A', 80);
    $boundary['parentesco'] = str_repeat('P', 40);
    $boundary['domicilio_barrio'] = str_repeat('D', 150);
    check(
        request('POST', '/tutores/alta', $boundary)[0] === 303
        && str_contains(request('GET', '/tutores/alta?dni=123456789012345')[1], $boundary['nombre'])
        && auditTotal() === $before + 1,
        'maximum field boundaries accepted and audited'
    );
    $before = auditTotal();
    $allTutors = tutorRows();
    $duplicate = $valid;
    $duplicate['nombre'] = 'Alterado';
    rejectedWithoutEffect(
        $duplicate,
        [422, 'Datos inválidos o DNI ya registrado. Revisá los campos.'],
        'duplicate unchanged'
    );
    $bad = $valid;
    $bad['csrf'] = 'bad';
    rejectedWithoutEffect($bad, [403, 'Solicitud inválida.'], 'CSRF denied without audit');
    [$status, $html] = request('GET', '/infantes?dni=456');
    check($status === 200 && str_contains($html, 'Nino, Nina'), 'existing infant search');
    foreach ([['777', 'Uno'], ['778', 'Dos']] as [$childDni, $childName]) {
        $child = [
            'csrf' => $csrf,
            'dni_infante' => $childDni,
            'nombre_infante' => $childName,
            'apellido_infante' => 'Hermano',
            'fecha_nacimiento' => '2020-01-01',
            'dni_tutor' => '98765432',
            'id_espacio' => '1',
        ];
        check(request('POST', '/infantes/espera/encolar', $child)[0] === 303, 'enqueue sibling '.$childName);
    }
    [$searchStatus, $children] = request('GET', '/infantes?dni_tutor=98765432');
    check(
        $searchStatus === 200 && str_contains($children, 'Hermano, Uno')
        && str_contains($children, 'Hermano, Dos')
        && substr_count(tutorRows(), '98765432') === 1 && tutorRows() === $allTutors,
        'siblings reuse unchanged tutor'
    );
    foreach ([2, 3] as $childId) {
        [$status, $childDossier] = request('GET', '/infantes/legajo?id=' . $childId);
        check(
            $status === 200 && str_contains($childDossier, 'Prueba, Maria')
            && str_contains($childDossier, '98765432'),
            'sibling dossier identifies existing tutor'
        );
    }
    $before = auditTotal();
    $directorCookies = $cookies;
    $beforeGuest = publicSnapshot();
    $cookies = [];
    $guestResponse = request('POST', '/tutores/alta', $valid);
    $cookies = $directorCookies;
    check(
        $guestResponse === [303, ''] && publicSnapshot() === $beforeGuest,
        'guest POST redirected without effect'
    );
    login('admin');
    check(request('GET','/tutores/alta')[0] === 403, 'non-director admin denied');
    [, $loginPage] = request('GET', '/login');
    preg_match('/name="csrf" value="([a-f0-9]+)"/', $loginPage, $adminToken);
    $denied = $valid;
    $denied['csrf'] = $adminToken[1];
    $adminCookies = $cookies;
    $cookies = $directorCookies;
    $beforeAdmin = publicSnapshot();
    $cookies = $adminCookies;
    $adminResponse = request('POST', '/tutores/alta', $denied);
    $cookies = $directorCookies;
    check(
        $adminResponse === [403, 'Solo la Directora activa puede registrar tutores.']
        && publicSnapshot() === $beforeAdmin,
        'non-director admin POST denied without effect'
    );
    login('auxiliar');
    check(request('GET','/tutores/alta') === [403,'Acceso denegado.'], 'auxiliary denied');
    [, $loginPage] = request('GET', '/login');
    preg_match('/name="csrf" value="([a-f0-9]+)"/', $loginPage, $auxToken);
    $denied['csrf'] = $auxToken[1];
    $auxCookies = $cookies;
    $cookies = $directorCookies;
    $beforeAux = publicSnapshot();
    $cookies = $auxCookies;
    $auxResponse = request('POST', '/tutores/alta', $denied);
    $cookies = $directorCookies;
    check(
        $auxResponse === [403, 'Acceso denegado.'] && publicSnapshot() === $beforeAux,
        'auxiliary POST denied without effect'
    );
    login('directora');
    $afterDenied = request('GET', '/tutores/alta?dni=98765432')[1];
    preg_match('~<tbody>.*?</tbody>~s', $snapshot, $beforeRows);
    preg_match('~<tbody>.*?</tbody>~s', $afterDenied, $afterRows);
    check(
        $beforeRows === $afterRows && tutorRows() === $allTutors && auditTotal() === $before + 3,
        'denied posts preserve tutor and audit apart from logins'
    );
} finally {
    if (is_resource($process)) {
        proc_terminate($process);
        proc_close($process);
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $item) {
        if ($item->isDir()) {
            rmdir($item->getPathname());
        } else {
            unlink($item->getPathname());
        }
    }
    rmdir($tmp);
}
