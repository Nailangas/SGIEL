<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/sgiel-tutor-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);
$files = [
    'index.php', 'config/bootstrap.php', 'config/routes.php', 'public/style.css',
    'models/Dni.php', 'models/InfantBirthDate.php', 'models/ExpiredMedicalAlert.php', 'models/RoomAttendanceOmissionAlert.php', 'models/WhatsAppContact.php', 'models/Usuario.php', 'models/LogAuditoria.php', 'models/DirectorPolicy.php',
    'middleware/AuthMiddleware.php', 'middleware/RolePreview.php', 'controllers/RolePreviewController.php', 'controllers/AuthController.php', 'controllers/DashboardController.php',
    'controllers/AuditController.php', 'models/ParametroSistema.php', 'controllers/SettingsController.php',
    'models/PersonalVoluntario.php', 'controllers/PersonnelController.php', 'models/PersonnelRegistration.php',
    'models/AssignmentHistory.php', 'models/NoticeOfAbsence.php', 'controllers/NoticeOfAbsenceController.php',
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
    'views/personnel/index.php', 'views/personnel/availability_pills.php', 'views/personnel/phone-country.php', 'views/layout/particles.php', 'views/layout/header.php', 'views/layout/footer.php', 'views/layout/consultant.php', 'views/layout/modal.php', 'views/layout/nav.php', 'views/auth/login.php', 'views/audit/index.php', 'views/infants/index.php', 'views/infants/dossier.php', 'views/infants/waitlist.php',
];
foreach ([
    'models/KioskTerminal.php',
    'views/kiosk/terminal.php',
    'views/kiosk/index.php',
    'models/PersonnelPinReset.php',
    'controllers/PersonnelPinResetController.php',
    'views/personnel/pin.php',
    'models/PedagogicalObservation.php',
    'controllers/PedagogicalObservationController.php',
    'views/infants/observations.php',
    'models/InfantEditing.php',
    'controllers/InfantEditingController.php',
    'views/infants/edit.php',
    'models/TutorRegistry.php',
    'models/TutorEditing.php',
    'controllers/TutorEditingController.php',
    'views/tutors/edit.php',
    'controllers/TutorController.php',
    'views/tutors/create.php',
    'models/SpaceRegistry.php',
    'controllers/SpaceController.php',
    'views/spaces/create.php',
    'models/NoticeOfAbsence.php',
    'controllers/NoticeOfAbsenceController.php',
    'models/InfantCustody.php',
    'controllers/InfantCustodyController.php',
    'models/AdminAccessPolicy.php',
    'models/PersonnelReactivation.php',
    'controllers/PersonnelReactivationController.php',
    'models/PersonnelWebCredentials.php',
    'models/TutorNotification.php',
    'controllers/TutorNotificationController.php',
    'models/ProtectedEvidence.php',
    'models/ReportIncidentSelection.php',
    'services/EvidenceAppendix.php',
    'lib/EvidenceUpload.php',
    'lib/ReportEvidenceContext.php',
    'services/MailConfiguration.php',
    'services/KioskMailTransportFactory.php',
    'services/MailTransport.php',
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
    CREATE TABLE parametro_sistema (id INTEGER PRIMARY KEY, paginacion_filas INTEGER);
    INSERT INTO parametro_sistema VALUES (1, 20);
    CREATE TABLE dispositivo_fichaje (id_dispositivo INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER NOT NULL REFERENCES usuario(id_usuario), token_hash TEXT NOT NULL UNIQUE, vence_en INTEGER NOT NULL, revocado_en INTEGER);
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
        id_infante INTEGER PRIMARY KEY, id_tutor INTEGER, dni TEXT UNIQUE,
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
foreach ([[1, 1, 'directora'], [2, 2, 'auxiliar'], [3, 3, 'admin'], [4, 4, 'cocina'], [5, 4, 'gabinete'], [6, 2, 'auxinactiva']] as [$id, $role, $name]) {
    $seed->execute([$id, $role, $name, $hash]);
}
$db->exec(<<<'SQL'
    INSERT INTO rol VALUES (1,'Directora'), (2,'Auxiliar de Sala'), (3,'SuperAdmin'), (4,'Personal Pedagogico');
    INSERT INTO personal_voluntario VALUES
        (1,1,'Directora',1), (2,3,'Mantenimiento y Limpieza',1);
    INSERT INTO tutor_responsable (dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio)
        VALUES ('11223344','Ana','Tutor','Madre','+5491134567890','Centro');
    INSERT INTO infante VALUES (1,1,'45678901','Nina','Nino','2020-01-01','Baja Logica');
    ALTER TABLE usuario ADD COLUMN email TEXT;
SQL);
$db->exec(<<<'SQL'
    ALTER TABLE infante ADD COLUMN escuela_contra_turno TEXT;
    ALTER TABLE espacio_formativo ADD COLUMN cupo_maximo INTEGER;
    ALTER TABLE espacio_formativo ADD COLUMN cupo_disponible INTEGER;
    ALTER TABLE espacio_formativo ADD COLUMN tipo_espacio TEXT;
    ALTER TABLE espacio_formativo ADD COLUMN turno TEXT;
    ALTER TABLE espacio_formativo ADD COLUMN ratio_recomendado_auxiliar INTEGER DEFAULT 10;
    ALTER TABLE espacio_formativo ADD COLUMN activo INTEGER DEFAULT 1;
    ALTER TABLE matricula ADD COLUMN ciclo_lectivo INTEGER;
    ALTER TABLE matricula ADD COLUMN fecha_alta TEXT;
    CREATE TABLE lista_espera (
        id_espera INTEGER PRIMARY KEY, id_infante INTEGER,
        id_espacio_solicitado INTEGER, estado_espera TEXT,
        fecha_hora_inscripcion TEXT DEFAULT CURRENT_TIMESTAMP
    );
    INSERT INTO espacio_formativo (id_espacio,nombre_espacio,cupo_maximo,cupo_disponible,tipo_espacio,turno) VALUES (1,'Sala Uno',10,0,'Salita Maternal','Manana');
SQL);
$db->exec(<<<'SQL'
    ALTER TABLE personal_voluntario ADD COLUMN telefono_whatsapp TEXT;
    CREATE TABLE auxiliar_sala (id_auxiliar INTEGER PRIMARY KEY, id_voluntario INTEGER);
    CREATE TABLE observacion_pedagogica (id_observacion INTEGER PRIMARY KEY, id_infante INTEGER NOT NULL REFERENCES infante(id_infante), id_usuario INTEGER NOT NULL REFERENCES usuario(id_usuario), observacion TEXT NOT NULL, fecha_hora TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE disponibilidad_auxiliar (id_auxiliar INTEGER, dia_semana TEXT, turno TEXT, disponible INTEGER);
    CREATE TABLE asignacion_sala_turno (id_auxiliar INTEGER, id_espacio INTEGER, turno TEXT, fecha_asignacion TEXT, estado_cobertura TEXT);
    ALTER TABLE personal_voluntario ADD COLUMN dni TEXT;
    ALTER TABLE personal_voluntario ADD COLUMN nombre TEXT;
    ALTER TABLE personal_voluntario ADD COLUMN apellido TEXT;
    ALTER TABLE personal_voluntario ADD COLUMN pin_fichaje TEXT;
    CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY, id_voluntario INTEGER, fecha TEXT,
        hora_entrada TEXT, hora_salida TEXT, estado_jornada TEXT, horas_trabajadas REAL);
    INSERT INTO personal_voluntario (id_voluntario,funcion_operativa,activo,dni,nombre,apellido)
        VALUES (10,'Cocina',1,'10000010','Fixture','Uno'), (11,'Cocina',1,'10000011','Fixture','Dos'),
               (12,'Cocina',1,'10000012','Fixture','Tres'), (13,'Cocina',0,'10000013','Fixture','Inactivo'),
               (14,'Cocina',1,'10000014','Fixture','Cuatro');
    INSERT INTO personal_voluntario (id_voluntario,id_usuario,funcion_operativa,activo,nombre,apellido) VALUES (20,2,'Auxiliar de Sala',1,'Aux','Prueba');
    INSERT INTO personal_voluntario (id_voluntario,id_usuario,funcion_operativa,activo,nombre,apellido) VALUES
        (21,4,'Cocina',1,'Cocina','Fixture'), (22,5,'Gabinete',1,'Gabinete','Fixture'),
        (23,6,'Auxiliar de Sala',0,'Inactiva','Fixture');
    INSERT INTO auxiliar_sala VALUES (20,20), (23,23);
    INSERT INTO jornada (id_voluntario, fecha, hora_entrada, estado_jornada)
        VALUES (14, date('now', '-3 hours'), '23:59:59', 'Abierta');
SQL);
$historySeed = $db->prepare("INSERT INTO observacion_pedagogica (id_infante,id_usuario,observacion,fecha_hora) VALUES (1,1,?, '2000-01-01 00:00:00')");
for ($i = 1; $i <= 25; $i++) {
    $historySeed->execute([sprintf('Historia %02d', $i)]);
}
$historySeed = null;
$pinSeed = $db->prepare('UPDATE personal_voluntario SET pin_fichaje = ? WHERE id_voluntario IN (10,11,12,13,14)');
$pinSeed->execute([password_hash('4826', PASSWORD_DEFAULT)]);
$pinSeed = null;
$db->exec(<<<'SQL'
    CREATE TRIGGER reject_pin_audit BEFORE INSERT ON log_auditoria
    WHEN NEW.accion = 'Regenerar PIN' AND NEW.id_registro_afectado = 12
    BEGIN SELECT RAISE(ABORT, 'fixture audit failure'); END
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
$db->exec(<<<'SQL'
    CREATE TRIGGER reject_space_audit BEFORE INSERT ON log_auditoria
    WHEN NEW.accion = 'RegistrarSala' AND NEW.id_registro_afectado IN (
        SELECT id_espacio FROM espacio_formativo WHERE nombre_espacio = 'Falla auditoria'
    )
    BEGIN
        SELECT RAISE(ABORT, 'fixture audit failure');
    END
SQL);
$db->exec(<<<'SQL'
    CREATE TRIGGER reject_infant_audit BEFORE INSERT ON log_auditoria
    WHEN NEW.accion = 'Modificar Infante' AND NEW.detalle_cambio LIKE '%Falla auditoria%'
    BEGIN SELECT RAISE(ABORT, 'fixture audit failure'); END
SQL);
$db->exec(<<<'SQL'
    CREATE TRIGGER reject_tutor_edit_audit BEFORE INSERT ON log_auditoria
    WHEN NEW.accion = 'Modificar Tutor' AND NEW.detalle_cambio LIKE '%Falla auditoria%'
    BEGIN SELECT RAISE(ABORT, 'fixture audit failure'); END
SQL);
$db->exec("CREATE TRIGGER reject_observation_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion = 'Registrar Observación Pedagógica' AND NEW.id_registro_afectado IN (SELECT id_observacion FROM observacion_pedagogica WHERE observacion = 'Falla auditoria') BEGIN SELECT RAISE(ABORT, 'fixture audit failure'); END");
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
for ($i = 0; $i < 30; $i++) {
    if ($socket = @fsockopen('127.0.0.1', $port, $n, $e, .1)) {
        fclose($socket);
        break;
    }
    usleep(100000);
}
$cookies = [];
function request(string $method, string $path, array $data = []): array
{
    global $port, $cookies, $responseHeaders, $effectiveUrl;
    $responseHeaders = [];
    $curl = curl_init("http://127.0.0.1:$port$path");
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_COOKIE => http_build_query($cookies, '', '; '),
        CURLOPT_HEADERFUNCTION => function ($curl, $line) use (&$cookies, &$responseHeaders) {
            $responseHeaders[] = $line;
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
    $effectiveUrl = curl_getinfo($curl, CURLINFO_EFFECTIVE_URL);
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
    global $cookies, $fixtureTerminal;
    $cookies = isset($fixtureTerminal) ? ['SGIEL_KIOSK' => $fixtureTerminal] : [];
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
    $matches = ($expected[0] === 422 && str_contains($expected[1], 'Datos inválidos'))
        ? ($response[0] === 422 && str_contains($response[1], $expected[1]))
        : ($response === $expected);
    check($matches && publicSnapshot() === $before, $label);
}
function spaceSnapshot(): array
{
    [$status, $html] = request('GET', '/salas/alta');
    if ($status !== 200 || !preg_match('~<tbody>.*?</tbody>~s', $html, $rows)) {
        throw new RuntimeException('Space listing unavailable: ' . $status);
    }
    $total = auditTotal();
    $auditRows = [];
    for ($page = 1; $page <= max(1, (int) ceil($total / 20)); $page++) {
        [$status, $audit] = request('GET', '/auditoria?pagina=' . $page);
        if ($status !== 200 || !preg_match('~<tbody>.*?</tbody>~s', $audit, $match)) {
            throw new RuntimeException('Audit listing unavailable');
        }
        $auditRows[] = $match[0];
    }
    return [$rows[0], $total, $auditRows];
}

function verifySpaceRegistration(): void
{
    global $cookies;
    login('directora');
    [$status, $html] = request('GET', '/salas/alta');
    check($status === 200 && preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $token) === 1, 'space page and CSRF');
    $valid = ['csrf' => $token[1], 'nombre' => 'Sala <Norte>', 'tipo' => 'Salita Maternal', 'turno' => 'Manana', 'cupo' => '20'];
    $before = auditTotal();
    check(request('POST', '/salas/alta', $valid) === [303, ''], 'register space');
    [$status, $list] = request('GET', '/salas/alta');
    check($status === 200 && str_contains($list, 'Sala &lt;Norte&gt;') && !str_contains($list, 'Sala <Norte>')
        && preg_match('~Sala &lt;Norte&gt;.*?Salita Maternal.*?Ma(?:ñ|&ntilde;)ana.*?20.*?20~s', $list) === 1,
        'space escaped listing and initial capacity');
    [$status, $audit] = request('GET', '/auditoria?accion=RegistrarSala');
    check($status === 200 && str_contains($audit, 'directora') && str_contains($audit, 'RegistrarSala')
        && preg_match('/\d{4}-\d\d-\d\d \d\d:\d\d:\d\d/', $audit) === 1 && auditTotal() === $before + 1,
        'space audit actor and time');
    foreach ([['Taller Apoyo Escolar', 'Tarde'], ['Taller Comunitario', 'Manana']] as [$type, $shift]) {
        $other = $valid;
        $other['tipo'] = $type;
        $other['turno'] = $shift;
        check(request('POST', '/salas/alta', $other) === [303, ''], 'allowed type and shift ' . $type);
    }
    $boundary = $valid;
    $boundary['nombre'] = str_repeat('N', 80);
    $boundary['cupo'] = '2147483647';
    check(request('POST', '/salas/alta', $boundary) === [303, '']
        && str_contains(request('GET', '/salas/alta')[1], $boundary['nombre']), 'space maximum boundaries');
    $invalid = [
        'empty name' => ['nombre', ''], 'long name' => ['nombre', str_repeat('N', 81)],
        'control name' => ['nombre', "A\x01B"], 'array name' => ['nombre', ['x']],
        'bad type' => ['tipo', 'Apoyo Escolar'], 'array type' => ['tipo', ['x']],
        'bad shift' => ['turno', 'Mañana'], 'array shift' => ['turno', ['x']],
        'zero capacity' => ['cupo', '0'], 'negative capacity' => ['cupo', '-1'],
        'decimal capacity' => ['cupo', '1.5'], 'overflow capacity' => ['cupo', '2147483648'],
        'array capacity' => ['cupo', ['1']],
    ];
    foreach ($invalid as $label => [$field, $value]) {
        $bad = $valid;
        $bad[$field] = $value;
        $snapshot = spaceSnapshot();
        check(request('POST', '/salas/alta', $bad) === [422, 'Datos inválidos. Revisá los campos.']
            && spaceSnapshot() === $snapshot, $label . ' unchanged');
    }
    foreach (['nombre', 'tipo', 'turno', 'cupo'] as $field) {
        $bad = $valid;
        unset($bad[$field]);
        $snapshot = spaceSnapshot();
        check(request('POST', '/salas/alta', $bad) === [422, 'Datos inválidos. Revisá los campos.']
            && spaceSnapshot() === $snapshot, 'missing ' . $field . ' unchanged');
    }
    foreach ([['csrf', 'bad', 403, 'Solicitud inválida.'], ['nombre', 'Falla auditoria', 503, 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.']] as [$field, $value, $code, $message]) {
        $bad = $valid;
        $bad[$field] = $value;
        $snapshot = spaceSnapshot();
        check(request('POST', '/salas/alta', $bad) === [$code, $message] && spaceSnapshot() === $snapshot,
            $field === 'csrf' ? 'space CSRF unchanged' : 'space audit rollback');
    }
    $director = $cookies;
    foreach (['guest', 'admin', 'auxiliar'] as $role) {
        if ($role === 'guest') {
            $cookies = [];
        } else {
            login($role);
        }
        $actor = $cookies;
        $cookies = $director;
        $snapshot = spaceSnapshot();
        $cookies = $actor;
        $get = request('GET', '/salas/alta');
        $post = request('POST', '/salas/alta', $valid);
        $cookies = $director;
        $expected = $role === 'guest' ? [303, ''] : [403, $role === 'admin' ? 'Solo la Directora activa puede registrar salas.' : 'Acceso denegado.'];
        check($get === $expected && $post === $expected && spaceSnapshot() === $snapshot, $role . ' space denial unchanged');
    }
}

function verifyInfantEditing(): void
{
    global $cookies;
    login('directora');
    [$status, $html] = request('GET', '/infantes/editar?id=1');
    check($status === 200 && str_contains($html, 'value="Nina"')
        && preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $token) === 1, 'infant edit prefilled');
    $valid = ['id' => '1', 'csrf' => $token[1], 'dni' => '45678901', 'nombre' => 'Nueva',
        'apellido' => 'Infante', 'fecha_nacimiento' => '2020-02-29', 'escuela_contra_turno' => 'Escuela', 'id_tutor' => '2'];
    $beforeTutors = tutorRows();
    $before = auditTotal();
    check(request('POST', '/infantes/editar', $valid) === [303, ''], 'infant edit succeeds');
    $dossier = request('GET', '/infantes/legajo?id=1');
    $search = request('GET', '/infantes?dni=45678901');
    $audit = request('GET', '/auditoria?accion=Modificar%20Infante');
    check($dossier[0] === 200 && str_contains($dossier[1], 'Nueva') && str_contains($dossier[1], 'Maria')
        && str_contains($search[1], 'Infante, Nueva') && tutorRows() === $beforeTutors, 'edit visible via dossier and search; tutors unchanged');
    check(auditTotal() === $before + 1 && str_contains($audit[1], 'directora')
        && str_contains($audit[1], 'Nina') && str_contains($audit[1], 'Nueva')
        && preg_match('/\d{4}-\d\d-\d\d \d\d:\d\d:\d\d/', $audit[1]) === 1, 'edit audit before after actor time');
    $snapshot = fn() => [publicSnapshot(), spaceSnapshot(), request('GET', '/infantes?dni=45678901'), request('GET', '/infantes/legajo?id=2')];
    $badCases = [
        'duplicate DNI' => ['dni', '77777777'], 'invalid DNI' => ['dni', 'x'], 'long DNI' => ['dni', str_repeat('1',16)],
        'empty name' => ['nombre', ''], 'long name' => ['nombre', str_repeat('N',81)],
        'control name' => ['nombre', "A\x01B"], 'array name' => ['nombre', ['x']],
        'long surname' => ['apellido', str_repeat('A',81)], 'long school' => ['escuela_contra_turno', str_repeat('E',101)],
        'invalid date' => ['fecha_nacimiento', '2021-02-29'], 'future date' => ['fecha_nacimiento', '2999-01-01'],
        'missing tutor' => ['id_tutor', '99999'], 'invalid tutor' => ['id_tutor', '0'],
    ];
    foreach ($badCases as $label => [$field, $value]) {
        $bad = $valid; $bad[$field] = $value; $before = $snapshot();
        check(request('POST', '/infantes/editar', $bad) === [422, 'Datos inválidos o DNI ya registrado. Revisá los campos.'] && $snapshot() === $before, $label . ' unchanged');
    }
    foreach (['dni','nombre','apellido','fecha_nacimiento','escuela_contra_turno','id_tutor'] as $field) {
        $bad = $valid; unset($bad[$field]); $before = $snapshot();
        check(request('POST', '/infantes/editar', $bad) === [422, 'Datos inválidos o DNI ya registrado. Revisá los campos.'] && $snapshot() === $before, 'missing infant ' . $field);
    }
    foreach ([['csrf','bad',403,'Solicitud inválida.'], ['nombre','Falla auditoria',503,'Servicio temporalmente no disponible. Intentá nuevamente más tarde.']] as [$field,$value,$code,$message]) {
        $bad = $valid; $bad[$field] = $value; $before = $snapshot();
        check(request('POST', '/infantes/editar', $bad) === [$code,$message] && $snapshot() === $before, 'infant ' . $field . ' rollback');
    }
    foreach (['0','abc','99999999999999'] as $id) {
        $before = $snapshot();
        check(request('GET', '/infantes/editar?id=' . $id) === [400,'Identificador inválido.'] && $snapshot() === $before, 'invalid infant id ' . $id);
    }
    check(request('GET', '/infantes/editar?id=99999') === [404,'Infante no encontrado.'], 'missing infant 404');
    $director = $cookies;
    foreach (['guest','auxiliar'] as $role) {
        if ($role === 'guest') $cookies = []; else login($role);
        $actor = $cookies; $cookies = $director; $before = $snapshot(); $cookies = $actor;
        $get = request('GET', '/infantes/editar?id=1'); $post = request('POST', '/infantes/editar', $valid);
        $cookies = $director;
        $expected = $role === 'guest' ? [303,''] : [403, 'Acceso denegado.'];
        check($get === $expected && $post === $expected && $snapshot() === $before, $role . ' infant edit denied');
    }
}

function pinSnapshot(): array
{
    $total = auditTotal();
    $rows = [];
    for ($page = 1; $page <= max(1, (int) ceil($total / 20)); $page++) {
        [$status, $html] = request('GET', '/auditoria?pagina=' . $page);
        if ($status !== 200 || !preg_match('~<tbody>.*?</tbody>~s', $html, $match)) {
            throw new RuntimeException('Audit unavailable');
        }
        $rows[] = $match[0];
    }
    $ficha = request('GET', '/personal/ficha?id=14');
    if ($ficha[0] !== 200) throw new RuntimeException('Personnel ficha unavailable');
    return [$total, $rows, $ficha];
}

function rejectedPinWithoutEffect(array $data, array $expected): void
{
    $before = pinSnapshot();
    $result = request('POST', '/personal/pin', $data);
    $old = request('POST', '/fichaje', ['dni' => '10000014', 'pin' => '4826']);
    $new = request('POST', '/fichaje', ['dni' => '10000014', 'pin' => '0007']);
    check($result === $expected && $old === [409, 'La hora de salida debe ser posterior a la hora de entrada.']
        && $new === [409, 'Credenciales de fichaje incorrectas.'] && pinSnapshot() === $before,
        'rejected PIN request preserves public state and kiosk credentials');
}

function verifyPinReset(): void
{
    global $cookies, $responseHeaders, $effectiveUrl, $fixtureTerminal;
    login('directora');
    [, $enrollment] = request('GET', '/terminal');
    if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $enrollment, $csrf)) throw new RuntimeException('Missing enrollment CSRF');
    if (request('POST', '/terminal', ['csrf' => $csrf[1]])[0] !== 303 || empty($cookies['SGIEL_KIOSK'])) throw new RuntimeException('Enrollment failed');
    $fixtureTerminal = $cookies['SGIEL_KIOSK'];
    login('directora');
    [$status, $html] = request('GET', '/personal/pin?id=10');
    check($status === 200 && preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $token) === 1
        && !str_contains($html, '4826'), "PIN page and CSRF without stored credential (status=$status, len=" . strlen($html) . ")");
    $valid = ['id' => '14', 'csrf' => $token[1], 'modo' => 'ingresar', 'pin' => '0007', 'confirmar' => '1'];
    $before = auditTotal();
    foreach (['123', '12345', '12ab', '１２３４', ['1234']] as $pin) {
        $bad = $valid; $bad['pin'] = $pin;
        rejectedPinWithoutEffect($bad, [422, 'PIN o modalidad inválidos.']);
    }
    foreach (['modo', 'pin', 'confirmar'] as $field) {
        $bad = $valid; unset($bad[$field]);
        rejectedPinWithoutEffect($bad, [422, 'PIN o modalidad inválidos.']);
    }
    foreach ([['id','0',400,'Identificador inválido.'], ['id','999',404,'Personal no encontrado.'],
        ['id','13',409,'Personal inactivo.'], ['csrf','bad',403,'Solicitud inválida.'],
        ['modo','other',422,'PIN o modalidad inválidos.']] as [$field,$value,$code,$message]) {
        $bad = $valid; $bad[$field] = $value;
        rejectedPinWithoutEffect($bad, [$code, $message]);
    }
    $director = $cookies;
    foreach (['guest','auxiliar'] as $role) {
        if ($role === 'guest') $cookies = []; else login($role);
        $actor = $cookies; $cookies = $director; $snapshot = pinSnapshot(); $cookies = $actor;
        $get = request('GET', '/personal/pin?id=10'); $post = request('POST', '/personal/pin', $valid);
        $cookies = $director;
        $old = request('POST', '/fichaje', ['dni' => '10000014', 'pin' => '4826']);
        $expected = $role === 'guest' ? [303,''] : [403, 'Acceso denegado.'];
        check($get === $expected && $post === $expected && pinSnapshot() === $snapshot
            && $old === [409, 'La hora de salida debe ser posterior a la hora de entrada.'], 'PIN role denial without effect');
    }
    $cookies = $director;
    $before = auditTotal();
    $failed = $valid; $failed['id'] = '12';
    check(request('POST', '/personal/pin', $failed) === [503, 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.']
        && auditTotal() === $before && request('POST', '/fichaje', ['dni'=>'10000012','pin'=>'0007']) === [409,'Credenciales de fichaje incorrectas.']
        && request('POST', '/fichaje', ['dni'=>'10000012','pin'=>'4826'])[0] === 303, 'audit failure rolls back PIN');
    $valid['id'] = '10';
    $beforePin = auditTotal();
    $response = request('POST', '/personal/pin', $valid);
    $headers = implode('', $responseHeaders); $url = $effectiveUrl;
    check($response[0] === 200 && str_contains($response[1], '0007') && auditTotal() === $beforePin + 1
        && stripos($headers, 'Cache-Control: no-store') !== false && !str_contains($url, '0007')
        && !preg_match('/^Location:/mi', $headers), 'entered PIN success no-store and audit');
    $audit = request('GET', '/auditoria?accion=Regenerar%20PIN');
    check(str_contains($audit[1], 'directora') && str_contains($audit[1], 'personal_voluntario')
        && !str_contains($audit[1], '0007') && !str_contains($audit[1], '$2y$')
        && preg_match('/\d{4}-\d\d-\d\d \d\d:\d\d:\d\d/', $audit[1]) === 1, 'PIN audit actor time and no secret');
    check(request('POST', '/fichaje', ['dni'=>'10000010','pin'=>'4826']) === [409,'Credenciales de fichaje incorrectas.']
        && request('POST', '/fichaje', ['dni'=>'10000010','pin'=>'0007'])[0] === 303, 'new PIN works in kiosk and old rejected');
    $random = $valid; $random['id'] = '11'; $random['modo'] = 'generar'; unset($random['pin']);
    $response = request('POST', '/personal/pin', $random);
    $headers = implode('', $responseHeaders); $url = $effectiveUrl;
    check($response[0] === 200 && preg_match('/<output id="nuevo-pin">([0-9]{4})<\/output>/', $response[1], $match) === 1
        && stripos($headers, 'Cache-Control: no-store') !== false && !str_contains($url, $match[1])
        && !preg_match('/^Location:/mi', $headers), 'generated PIN success no-store and no URL secret');
    $generated = $match[1];
    check(request('POST', '/fichaje', ['dni'=>'10000011','pin'=>$generated])[0] === 303, 'generated PIN works in kiosk');
    [$count, $pages] = pinSnapshot();
    $allAudit = implode('', $pages);
    check(!str_contains($allAudit, '>0007<') && !str_contains($allAudit, '>' . $generated . '<')
        && !preg_match('/\$(?:2[aby]|argon2(?:i|id))\$/', $allAudit), 'all audit pages omit PIN values and hashes');
    check(!str_contains(request('GET', '/personal/pin?id=11')[1], '<output id="nuevo-pin">'), 'PIN not retained in subsequent page');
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
    $boundary['dni'] = '12345678';
    $boundary['nombre'] = str_repeat('N', 80);
    $boundary['apellido'] = str_repeat('A', 80);
    $boundary['parentesco'] = str_repeat('P', 40);
    $boundary['domicilio_barrio'] = str_repeat('D', 150);
    check(
        request('POST', '/tutores/alta', $boundary)[0] === 303
        && str_contains(request('GET', '/tutores/alta?dni=12345678')[1], $boundary['nombre'])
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
    [$status, $html] = request('GET', '/infantes?dni=45678901');
    check($status === 200 && str_contains($html, 'Nino, Nina'), 'existing infant search');
    foreach ([['77777777', 'Uno'], ['77888888', 'Dos']] as [$childDni, $childName]) {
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
    login('directora');
    [$obsStatus, $obsPage] = request('GET', '/infantes/observaciones?id=1');
    check($obsStatus === 200 && preg_match('/name="csrf" value="([a-f0-9]+)"/', $obsPage, $obsToken) === 1, 'observation page and CSRF');
    $observation = ['id' => '1', 'csrf' => $obsToken[1], 'observacion' => "Párrafo <script>\n\tSegundo", 'id_usuario' => '3', 'fecha_hora' => '1900-01-01'];
    $firstHistory = request('GET', '/infantes/observaciones?id=1&pagina=1');
    $secondHistory = request('GET', '/infantes/observaciones?id=1&pagina=2');
    preg_match_all('/Historia [0-9]{2}/', $firstHistory[1], $firstMatches);
    preg_match_all('/Historia [0-9]{2}/', $secondHistory[1], $secondMatches);
    $expectedHistory = array_map(fn($i) => sprintf('Historia %02d', $i), range(1, 25));
    check($firstHistory[0] === 200 && $secondHistory[0] === 200
        && count($firstMatches[0]) === 20 && count($secondMatches[0]) === 5
        && array_merge($firstMatches[0], $secondMatches[0]) === $expectedHistory
        && count(array_unique(array_merge($firstMatches[0], $secondMatches[0]))) === 25,
        'archived infant history paginated in deterministic order without overlap');
    $obsBefore = auditTotal();
    check(request('POST', '/infantes/observaciones', $observation) === [303, ''], 'director creates observation');
    $obsPage = request('GET', '/infantes/observaciones?id=1&pagina=2');
    check($obsPage[0] === 200 && preg_match('~data-iso="\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}"[^>]*>.*?</strong></p>\s*<p>Párrafo &lt;script&gt;<br\s*/?>\n\tSegundo</p>~su', $obsPage[1]) === 1
        && str_contains($obsPage[1], '<strong>directora</strong>')
        && !str_contains($obsPage[1], 'Párrafo <script>') && !str_contains($obsPage[1], '1900-01-01'),
        'archived infant creation preserves escaped paragraphs and server author and timestamp');
    $obsAudit = request('GET', '/auditoria?accion=Registrar%20Observaci%C3%B3n%20Pedag%C3%B3gica');
    check(auditTotal() === $obsBefore + 1 && str_contains($obsAudit[1], 'directora') && !str_contains($obsAudit[1], 'Párrafo'), 'observation audit excludes text');
    $obsSnapshot = function (): array {
        $total = auditTotal();
        $auditPages = [];
        for ($page = 1; $page <= max(1, (int) ceil($total / 20)); $page++) {
            [$status, $audit] = request('GET', '/auditoria?pagina=' . $page);
            if ($status !== 200 || !preg_match('~<tbody>.*?</tbody>~s', $audit, $rows)) {
                throw new RuntimeException('Observation audit snapshot unavailable');
            }
            $auditPages[] = $rows[0];
        }
        return [request('GET', '/infantes/observaciones?id=1&pagina=1'),
            request('GET', '/infantes/observaciones?id=1&pagina=2'), $total, $auditPages];
    };
    $boundaryObservation = $observation;
    $boundaryObservation['observacion'] = str_repeat('x', 2000);
    $beforeBoundary = auditTotal();
    check(request('POST', '/infantes/observaciones', $boundaryObservation) === [303, '']
        && str_contains(request('GET', '/infantes/observaciones?id=1&pagina=2')[1], str_repeat('x', 2000))
        && auditTotal() === $beforeBoundary + 1, '2000 character observation accepted and audited');
    foreach (['', '   ', str_repeat('x', 2001), "A\x00B", "A\x01B", ['x']] as $invalid) {
        $bad = $observation; $bad['observacion'] = $invalid; $beforeObs = $obsSnapshot();
        check(request('POST', '/infantes/observaciones', $bad) === [422, 'Observación inválida.'] && $obsSnapshot() === $beforeObs, 'invalid observation unchanged');
    }
    $missingObservation = $observation;
    unset($missingObservation['observacion']);
    $beforeObs = $obsSnapshot();
    check(request('POST', '/infantes/observaciones', $missingObservation) === [422, 'Observación inválida.']
        && $obsSnapshot() === $beforeObs, 'missing observation unchanged');
    foreach ([['csrf', 'bad', 403, 'Solicitud inválida.'], ['observacion', 'Falla auditoria', 503, 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.']] as [$field, $value, $code, $message]) {
        $bad = $observation; $bad[$field] = $value; $beforeObs = $obsSnapshot();
        check(request('POST', '/infantes/observaciones', $bad) === [$code, $message] && $obsSnapshot() === $beforeObs, 'observation rejection rollback');
    }
    foreach (['0','abc','99999999999999'] as $badId) {
        $beforeObs = $obsSnapshot(); $bad = $observation; $bad['id'] = $badId;
        check(request('GET', '/infantes/observaciones?id=' . $badId) === [400, 'Identificador inválido.'] && request('POST', '/infantes/observaciones', $bad) === [400, 'Identificador inválido.'] && $obsSnapshot() === $beforeObs, 'invalid observation infant id');
    }
    $missingInfant = $observation; $missingInfant['id'] = '99999'; $beforeObs = $obsSnapshot();
    check(request('GET', '/infantes/observaciones?id=99999') === [404, 'Infante no encontrado.']
        && request('POST', '/infantes/observaciones', $missingInfant) === [404, 'Infante no encontrado.']
        && $obsSnapshot() === $beforeObs, 'observation missing infant GET and POST unchanged');
    $directorObs = $cookies;
    foreach (['guest','admin','cocina','gabinete','auxinactiva'] as $role) {
        if ($role === 'guest') $cookies = []; else login($role);
        $actor = $cookies; $cookies = $directorObs; $beforeObs = $obsSnapshot(); $cookies = $actor;
        $get = request('GET', '/infantes/observaciones?id=1'); $post = request('POST', '/infantes/observaciones', $observation);
        $cookies = $directorObs;
        check($get[0] === ($role === 'guest' ? 303 : 403) && $post[0] === ($role === 'guest' ? 303 : 403) && $obsSnapshot() === $beforeObs, 'observation role denied without effects');
    }
    login('auxiliar');
    [$auxStatus, $auxPage] = request('GET', '/infantes/observaciones?id=1');
    check($auxStatus === 200 && str_contains($auxPage, 'Historia 01') && preg_match('/name="csrf" value="([a-f0-9]+)"/', $auxPage, $auxToken) === 1, 'actual auxiliary reads archived infant history');
    $observation['csrf'] = $auxToken[1]; $observation['observacion'] = 'Escrito por auxiliar';
    check(request('POST', '/infantes/observaciones', $observation) === [303, '']
        && preg_match('~data-iso="\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}"[^>]*>.*?<strong>auxiliar</strong></p>\s*<p>Escrito por auxiliar</p>~su', request('GET', '/infantes/observaciones?id=1&pagina=2')[1]) === 1,
        'actual auxiliary creates archived infant observation with session author');
    $cookies = $directorObs;
    $beforeObs = $obsSnapshot();
    check(request('PUT', '/infantes/observaciones?id=1') === [405, 'Método no permitido.']
        && request('DELETE', '/infantes/observaciones?id=1') === [405, 'Método no permitido.']
        && request('POST', '/infantes/observaciones/eliminar') === [404, 'Página no encontrada.']
        && request('POST', '/infantes/observaciones/editar') === [404, 'Página no encontrada.']
        && $obsSnapshot() === $beforeObs, 'no observation mutation routes and history retained');
    if (defined('KIOSK_FOCUSED')) {
        check(request('GET', '/fichaje') === [403, 'Terminal no habilitada.'], 'anonymous kiosk denied');
        check(request('POST', '/fichaje', ['dni'=>'10000010', 'pin'=>'4826']) === [403, 'Terminal no habilitada.'], 'anonymous punch denied');
        login('admin');
        check(request('GET', '/terminal') === [403, 'Solo la Directora activa puede habilitar la terminal.'], 'non-director denied');
        login('directora');
        [$status, $html] = request('GET', '/terminal');
        check($status === 200 && preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $match) === 1, 'director enrollment page');
        check(request('POST', '/terminal', ['csrf'=>'bad']) === [403, 'Solicitud inválida.'], 'invalid csrf denied');
        check(request('POST', '/terminal', ['csrf'=>$match[1]]) === [303, ''], 'enrollment succeeds');
        check(!empty($cookies['SGIEL_KIOSK']) && request('GET', '/terminal') === [303, ''], 'persistent terminal and logout');
        check(request('GET', '/fichaje')[0] === 200, 'enabled kiosk accessible');
        check(request('POST', '/fichaje', ['dni'=>'10000010','pin'=>'0000']) === [409, 'Credenciales de fichaje incorrectas.'], 'wrong pin denied');
        check(request('POST', '/fichaje', ['dni'=>'10000010','pin'=>'4826'])[0] === 303, 'valid pin accepted');
        $cookies['SGIEL_KIOSK'] = 'bad';
        check(request('GET', '/fichaje') === [403, 'Terminal no habilitada.'], 'malformed terminal denied');
        return;
    }
    verifySpaceRegistration();
    verifyInfantEditing();
    verifyPinReset();
    login('directora');
    [$status, $editPage] = request('GET', '/tutores/editar?id=2');
    check($status === 200 && str_contains($editPage, '98765432')
        && str_contains($editPage, 'value="Maria"')
        && preg_match('/name="csrf" value="([a-f0-9]+)"/', $editPage, $editToken) === 1,
        'tutor edit page prefilled');
    $edit = ['id' => '2', 'csrf' => $editToken[1], 'dni' => '87654321', 'nombre' => 'Nueva', 'apellido' => 'Familia',
        'parentesco' => 'Padre', 'telefono_whatsapp' => '+5491134567891', 'domicilio_barrio' => 'Norte'];
    $snapshot = fn() => [publicSnapshot(), request('GET', '/infantes/legajo?id=2'), request('GET', '/infantes/legajo?id=3')];
    $before = auditTotal();
    check(request('POST', '/tutores/editar', $edit) === [303, ''], 'tutor edit with corrected DNI succeeds');
    check(str_contains($editPage, 'name="dni"') && (str_contains($editPage, 'maxlength="15"') || str_contains($editPage, 'maxlength="8"')), 'DNI editable and bounded');
    $listing = request('GET', '/tutores/alta?dni=87654321');
    $oldListing = request('GET', '/tutores/alta?dni=98765432');
    $siblings = request('GET', '/infantes?dni_tutor=87654321');
    check(!str_contains($oldListing[1], 'Familia, Nueva') && str_contains($siblings[1], 'Hermano, Uno')
        && str_contains($siblings[1], 'Hermano, Dos') && str_contains(tutorRows(), 'Tutor, Ana'), 'DNI search changes without merging tutors');
    $audit = request('GET', '/auditoria?accion=Modificar%20Tutor');
    $expectedChanges = [
        'dni' => ['before' => '98765432', 'after' => '87654321'],
        'nombre' => ['before' => 'Maria', 'after' => 'Nueva'],
        'apellido' => ['before' => 'Prueba', 'after' => 'Familia'],
        'parentesco' => ['before' => 'Madre', 'after' => 'Padre'],
        'telefono_whatsapp' => ['before' => '+5491134567890', 'after' => '+5491134567891'],
        'domicilio_barrio' => ['before' => 'Centro', 'after' => 'Norte'],
    ];
    $expectedDetailJson = json_encode($expectedChanges, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $detailDecoded = '';
    if (preg_match('/data-audit-detail="([^"]+)"/', $audit[1], $dm)) {
        $modalEntry = json_decode(html_entity_decode($dm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
        $detailDecoded = (string)($modalEntry['detalle_cambio'] ?? '');
    }
    check($detailDecoded === $expectedDetailJson && str_contains($audit[1], 'tutor_responsable'),
        'audit contains exact before and after for all changed fields');
    check(str_contains($listing[1], 'Familia, Nueva') && str_contains($listing[1], 'Padre')
        && str_contains($listing[1], '+5491134567891') && str_contains($listing[1], 'Norte')
        && auditTotal() === $before + 1 && str_contains($audit[1], 'directora')
        && str_contains($audit[1], 'Maria') && str_contains($audit[1], 'Nueva')
        && preg_match('/\d{4}-\d\d-\d\d \d\d:\d\d:\d\d/', $audit[1]) === 1, 'tutor fields and audit visible');
    foreach ([2, 3] as $childId) {
        $dossier = request('GET', '/infantes/legajo?id=' . $childId);
        check($dossier[0] === 200 && str_contains($dossier[1], 'Familia, Nueva')
            && str_contains($dossier[1], '87654321'), 'sibling retains updated tutor');
    }
    $same = $edit; $same['dni'] = '87654321';
    $before = $snapshot();
    check(request('POST', '/tutores/editar', $same) === [303, ''] && $snapshot() === $before, 'same DNI and no-op accepted');
    $cases = [
        ['dni', '123'], ['dni', ['98765432']], ['dni', ''], ['dni', '12x'], ['dni', "1\x017"],
        ['dni', '１２'], ['dni', str_repeat('1', 16)], ['nombre', ''], ['nombre', ['x']],
        ['nombre', "A\x01B"], ['nombre', str_repeat('N', 81)], ['apellido', str_repeat('A', 81)],
        ['parentesco', str_repeat('P', 41)], ['domicilio_barrio', str_repeat('D', 151)],
        ['telefono_whatsapp', '123'], ['telefono_whatsapp', str_repeat('1', 26)],
    ];
    foreach ($cases as [$field, $value]) {
        $bad = $edit; $bad[$field] = $value; $before = $snapshot();
        $res = request('POST', '/tutores/editar', $bad);
        check($res[0] === 422 && str_contains($res[1], 'Datos inválidos o DNI ya registrado. Revisá los campos.')
            && $snapshot() === $before, 'invalid tutor edit ' . $field . ' unchanged');
    }
    foreach (['dni', 'nombre', 'apellido', 'parentesco', 'telefono_whatsapp', 'domicilio_barrio'] as $field) {
        $bad = $edit; unset($bad[$field]); $before = $snapshot();
        $res = request('POST', '/tutores/editar', $bad);
        check($res[0] === 422 && str_contains($res[1], 'Datos inválidos o DNI ya registrado. Revisá los campos.')
            && $snapshot() === $before, 'missing tutor edit ' . $field . ' unchanged');
    }
    foreach ([['csrf', 'bad', 403, 'Solicitud inválida.'], ['nombre', 'Falla auditoria', 503, 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.']] as [$field, $value, $code, $message]) {
        $bad = $edit; $bad[$field] = $value; if ($field === 'nombre') $bad['dni'] = '87654322'; $before = $snapshot();
        check(request('POST', '/tutores/editar', $bad) === [$code, $message] && $snapshot() === $before
            && !str_contains(request('GET', '/tutores/alta?dni=87654322')[1], 'Familia, Nueva'), 'tutor edit ' . $field . ' rollback');
    }
    foreach (['0', 'abc', '99999999999999'] as $id) {
        $before = $snapshot();
        check(request('GET', '/tutores/editar?id=' . $id) === [400, 'Identificador inválido.'] && $snapshot() === $before, 'invalid tutor id unchanged');
    }
    check(request('GET', '/tutores/editar?id=99999') === [404, 'Tutor no encontrado.'], 'missing tutor 404');
    foreach (['0', 'abc', '99999999999999', ['2'], '99999'] as $id) {
        $bad = $edit;
        $bad['id'] = $id;
        $before = $snapshot();
        $expected = $id === '99999' ? [404, 'Tutor no encontrado.'] : [400, 'Identificador inválido.'];
        check(request('POST', '/tutores/editar', $bad) === $expected && $snapshot() === $before,
            'invalid or missing tutor POST id unchanged');
    }
    $boundary = $edit;
    $boundary['dni'] = '99999998';
    $boundary['nombre'] = str_repeat('N', 80);
    $boundary['apellido'] = str_repeat('A', 80);
    $boundary['parentesco'] = str_repeat('P', 40);
    $boundary['domicilio_barrio'] = str_repeat('D', 150);
    $before = auditTotal();
    $saved = request('POST', '/tutores/editar', $boundary);
    $boundaryList = request('GET', '/tutores/alta?dni=99999998');
    check($saved === [303, ''] && auditTotal() === $before + 1
        && str_contains($boundaryList[1], $boundary['nombre']) && str_contains($boundaryList[1], $boundary['apellido'])
        && str_contains($boundaryList[1], $boundary['parentesco']) && str_contains($boundaryList[1], $boundary['domicilio_barrio']),
        'maximum tutor edit boundaries accepted and audited');
    $director = $cookies;
    foreach (['guest', 'auxiliar'] as $role) {
        if ($role === 'guest') $cookies = []; else login($role);
        $actor = $cookies; $cookies = $director; $before = $snapshot(); $cookies = $actor;
        $get = request('GET', '/tutores/editar?id=2'); $post = request('POST', '/tutores/editar', $edit);
        $cookies = $director;
        $expected = $role === 'guest' ? [303, ''] : [403, 'Acceso denegado.'];
        check($get === $expected && $post === $expected && $snapshot() === $before, 'tutor edit role denied unchanged');
    }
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
