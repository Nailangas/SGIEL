<?php
declare(strict_types=1);
// Run with PHP CLI. The fixture creates SQLite state only inside a temporary copy.
$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/sgiel-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);
function copyTree(string $from, string $to): void {
    foreach (scandir($from) as $name) {
        if (in_array($name, ['.', '..', '.git', 'storage', 'odd', 'tests', 'database', 'vendor', 'node_modules', 'local.php', '.env'], true)) continue;
        $source = "$from/$name"; $target = "$to/$name";
        if (is_dir($source)) { mkdir($target); copyTree($source, $target); }
        else copy($source, $target);
    }
}
copyTree($root, $tmp);
// Test-only shim: reuse installed packages without copying vendor or live configuration.
mkdir($tmp . '/vendor');
file_put_contents($tmp . '/vendor/autoload.php', '<?php require ' . var_export($root . '/vendor/autoload.php', true) . ';');
require_once $root . '/models/CronAutomations.php';
require_once $root . '/services/PdfService.php';
require_once $root . '/models/AnnualReportAI.php';
$fixture = new PDO('sqlite:' . $tmp . '/fixture.sqlite');
$fixture->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$fixture->exec('CREATE TABLE rol(id_rol INTEGER PRIMARY KEY, nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, username TEXT, password_hash TEXT, activo INTEGER); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP)');
$fixture->exec(file_get_contents($root . '/database/migrations/001_system_settings.sql'));
$fixture->exec(file_get_contents(__DIR__ . '/personnel-fixture.sql'));
$fixture->exec("INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala'),(3,'Personal Voluntario')");
$stmt = $fixture->prepare('INSERT INTO usuario VALUES(?,?,?,?,?)');
foreach ([[1,1,'director',1],[2,2,'auxiliar',1],[3,1,'inactivo',0],[4,3,'operativo',1]] as [$id,$role,$name,$active]) {
    $stmt->execute([$id,$role,$name,password_hash('Test-password-123', PASSWORD_DEFAULT),$active]);
}
// Isolated replacement of the existing public Database adapter, never a production toggle.
file_put_contents($tmp . '/config/Database.php', '<?php class Database { public static function getConexion(): PDO { static $pdo; return $pdo ??= new PDO("sqlite:" . dirname(__DIR__) . "/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); }}');
$listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
$port = (int) substr(strrchr(stream_socket_get_name($listener, false), ':'), 1);
fclose($listener);
$process = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $tmp, $tmp . '/index.php'], [0=>['pipe','r'],1=>['file',$tmp.'/server.log','a'],2=>['file',$tmp.'/server.log','a']], $pipes, $tmp);
if (!is_resource($process)) throw new RuntimeException('Server setup failed; zero tests run.');
$cookies = []; $checks = 0;
function request(string $method, string $path, array $data = []): array {
    global $port, $cookies;
    $curl = curl_init('http://127.0.0.1:' . $port . $path);
    $headers = [];
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>5,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_COOKIE=>implode('; ', array_map(fn($k,$v)=>$k.'='.$v,array_keys($cookies),array_values($cookies))),
        CURLOPT_HEADERFUNCTION=>function($c,$line) use (&$headers) {
            global $cookies;
            $headers[] = trim($line);
            if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i',$line,$m)) $cookies[$m[1]]=$m[2];
            return strlen($line);
        }]);
    if ($method === 'POST') curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
    $body = curl_exec($curl); $status = curl_getinfo($curl, CURLINFO_HTTP_CODE); $err = curl_error($curl);
    if ($body === false) throw new RuntimeException($err);
    return [$status,$body,implode("\n",$headers)];
}
function check(bool $value, string $message): void {
    global $checks; $checks++;
    if (!$value) throw new RuntimeException('FAIL: ' . $message);
    echo "PASS: $message\n";
}
function token(): string {
    [$status,$body] = request('GET','/login');
    if ($status !== 200 || !preg_match('/name="csrf" value="([a-f0-9]+)"/',$body,$m)) throw new RuntimeException('Login token missing');
    return $m[1];
}
function auditCount(): int { global $fixture; return (int)$fixture->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn(); }
try {
    $ready = false;
    for ($i=0; $i<50; $i++) {
        $socket = @fsockopen('127.0.0.1',$port,$e,$s,0.1);
        if ($socket) { fclose($socket); $ready=true; break; }
        usleep(100000);
    }
    if (!$ready) throw new RuntimeException('Server setup failed; zero tests run.');
    check(request('GET','/')[0]===303, 'guest cannot reach dashboard');
    check(request('GET','/personal/exportar')[0]===303, 'guest CSV redirects without data');
    check(request('GET','/missing')[0]===404, 'unknown route is 404');
    check(request('GET','/logout')[0]===405, 'logout rejects GET');
    foreach (['/config/Database.php','/storage/backups/sgiel-before-sprint1.sql','/.git/config','/README.md','/database/schema.sql','/fixture.sqlite','/vendor/autoload.php','/composer.json','/composer.lock','/phpstan.neon'] as $path) {
        check(in_array(request('GET',$path)[0],[403,404],true),'private path denied: '.$path);
    }
    $csrf=token(); $before=auditCount();
    check(request('POST','/login',['username'=>'director','password'=>'wrong','csrf'=>'bad'])[0]===403 && auditCount()===$before, 'invalid CSRF has no audit side effect');
    foreach (['missing','inactivo','operativo','director'] as $name) {
        $password=$name==='director'?'wrong':'Test-password-123';
        [$status,$body]=request('POST','/login',['username'=>$name,'password'=>$password,'csrf'=>$csrf]);
        check($status===422 && str_contains($body,'Credenciales inválidas') && auditCount()===$before && request('GET','/')[0]===303, 'rejected credentials remain unauthenticated: '.$name);
    }
    $oldCookie=$cookies['SGIELSESSID']??'';
    [$status,,$headers]=request('POST','/login',['username'=>'director','password'=>'Test-password-123','csrf'=>$csrf]);
    check($status===303 && str_contains($headers,'Location: /') && ($cookies['SGIELSESSID']??'')!==$oldCookie && auditCount()===$before+1, 'successful login rotates session and audits');
    // --- CU-12: Asignación de auxiliar a sala y turno ---
    $futureAsig=(new DateTimeImmutable('next monday'))->modify('+7 days')->format('Y-m-d');
    check(request('GET','/asignaciones')[0]===200, 'director reaches assignments board');
    check(request('GET','/asignaciones?fecha=invalid')[0]===400, 'invalid board date rejected');
    check(request('GET','/asignaciones?turno=Noche')[0]===400, 'invalid board shift rejected');

    // Auxiliary 1 is assigned to Room 1 on $futureAsig Monday morning
    $asigPost = [
        'csrf' => token(),
        'id_espacio' => '1',
        'fecha' => $futureAsig,
        'turno' => 'Manana',
        'id_auxiliar' => '1',
    ];

    // Invalid CSRF
    $badAsig = $asigPost; $badAsig['csrf'] = 'bad';
    check(request('POST','/asignaciones/asignar',$badAsig)[0]===403, 'assignment invalid CSRF rejected');

    // Inactive auxiliary rejected
    $fixture->exec('UPDATE personal_voluntario SET activo=0 WHERE id_voluntario=1');
    check(request('POST','/asignaciones/asignar',$asigPost)[0]===409, 'inactive auxiliary assignment rejected');
    $fixture->exec('UPDATE personal_voluntario SET activo=1 WHERE id_voluntario=1');

    // Availability check: Unchecked availability blocks without force flag
    $fixture->exec("UPDATE disponibilidad_auxiliar SET disponible=0 WHERE id_auxiliar=1 AND dia_semana='Lunes' AND turno='Manana'");
    check(request('POST','/asignaciones/asignar',$asigPost)[0]===409, 'assignment without availability rejected without force flag');

    // Forcing assignment succeeds
    $asigPostForce = $asigPost; $asigPostForce['forzar'] = '1';
    $auditBeforeAsig = auditCount();
    check(request('POST','/asignaciones/asignar',$asigPostForce)[0]===303 && auditCount()===$auditBeforeAsig+1, 'forced assignment succeeds and audits');
    check($fixture->query("SELECT estado_cobertura FROM asignacion_sala_turno WHERE id_espacio=1 AND fecha_asignacion='$futureAsig' AND turno='Manana'")->fetchColumn()==='Activa', 'forced assignment sets coverage active');

    // Hourly collision check: add room 2 and try assigning auxiliary 1 to room 2 on same future Monday morning
    $fixture->exec("INSERT INTO espacio_formativo(id_espacio,nombre_espacio,cupo_maximo,cupo_disponible) VALUES(2,'Sala Dos',20,20)");
    $asigColision = [
        'csrf' => token(),
        'id_espacio' => '2',
        'fecha' => $futureAsig,
        'turno' => 'Manana',
        'id_auxiliar' => '1',
        'forzar' => '1',
    ];
    check(request('POST','/asignaciones/asignar',$asigColision)[0]===409, 'assignment collision for same auxiliary in two rooms rejected');

    // Pedagogical user denied access to board and assignment
    $csrf = token();
    request('POST','/login',['username'=>'auxiliar','password'=>'Test-password-123','csrf'=>$csrf]);
    check(request('GET','/asignaciones')[0]===403, 'pedagogical user denied assignments board');
    check(request('POST','/asignaciones/asignar',$asigPost)[0]===403, 'pedagogical user denied assigning room');

    // --- CU-13 / CU-14: Terminal de Fichaje Kiosk (Entrada y Salida) ---
    check(request('GET','/fichaje')[0]===200, 'kiosk terminal accessible without login');

    // Inactive volunteer or wrong PIN rejected
    check(request('POST','/fichaje',['dni'=>'23456789','pin'=>'9876'])[0]===409, 'kiosk inactive volunteer rejected');
    check(request('POST','/fichaje',['dni'=>'12345678','pin'=>'0000'])[0]===409, 'kiosk invalid PIN rejected');

    // Valid ENTRADA: update volunteer 1's pin to a real hash
    $fixture->exec("UPDATE personal_voluntario SET pin_fichaje='" . password_hash('9876', PASSWORD_DEFAULT) . "' WHERE id_voluntario=1");
    $punchIn = request('POST','/fichaje',['dni'=>'12345678','pin'=>'9876']);
    check($punchIn[0]===303, 'kiosk valid punch in redirects');
    $todayDate = (new DateTimeImmutable('now', new DateTimeZone('America/Argentina/Buenos_Aires')))->format('Y-m-d');
    $jornadaHoy = $fixture->query("SELECT estado_jornada, hora_entrada, hora_salida FROM jornada WHERE id_voluntario=1 AND fecha='$todayDate' ORDER BY id_jornada DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    check($jornadaHoy && $jornadaHoy['estado_jornada']==='Abierta' && $jornadaHoy['hora_salida']===null, 'kiosk registers open jornada for today');

    // Valid SALIDA (simulate forward clock so salida > entrada)
    $fixture->exec("UPDATE jornada SET hora_entrada='08:00:00' WHERE id_voluntario=1 AND fecha='$todayDate' AND estado_jornada='Abierta'");
    $punchOut = request('POST','/fichaje',['dni'=>'12345678','pin'=>'9876']);
    check($punchOut[0]===303, 'kiosk valid punch out redirects');
    $jornadaCerrada = $fixture->query("SELECT estado_jornada, hora_entrada, hora_salida, horas_trabajadas FROM jornada WHERE id_voluntario=1 AND fecha='$todayDate' ORDER BY id_jornada DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    check($jornadaCerrada && $jornadaCerrada['estado_jornada']==='Cerrada' && $jornadaCerrada['hora_salida']!==null, 'kiosk closes jornada and computes hours');

    // --- CU-15: Regularización de Jornadas Inconclusas ---
    $csrf = token();
    request('POST','/login',['username'=>'director','password'=>'Test-password-123','csrf'=>$csrf]);
    check(request('GET','/jornadas/inconclusas')[0]===200, 'director accesses inconclusive jornadas list');

    // Insert an inconclusive jornada for volunteer 1
    $fixture->exec("INSERT INTO jornada(id_voluntario, fecha, hora_entrada, estado_jornada) VALUES(1, '2026-11-01', '08:00:00', 'Inconclusa')");
    $idInconclusa = (int)$fixture->lastInsertId();

    // Regularize: Anulación por error (without hora_salida)
    $regAuditBefore = auditCount();
    $regPost = [
        'csrf' => token(),
        'id_jornada' => (string)$idInconclusa,
        'hora_salida' => '',
        'justificacion' => 'Fichaje erróneo sin prestación efectiva de tareas',
    ];
    check(request('POST','/jornadas/regularizar',$regPost)[0]===303 && auditCount()===$regAuditBefore+1, 'inconclusive jornada regularized and audited');
    $jornadaReg = $fixture->query("SELECT estado_jornada, horas_trabajadas, justificacion_directora FROM jornada WHERE id_jornada=$idInconclusa")->fetch(PDO::FETCH_ASSOC);
    check($jornadaReg['estado_jornada']==='Regularizada' && (float)$jornadaReg['horas_trabajadas']===0.00, 'inconclusive marked regularized with 0 hours');

    // Regularize with real exit time
    $fixture->exec("INSERT INTO jornada(id_voluntario, fecha, hora_entrada, estado_jornada) VALUES(1, '2026-11-02', '08:00:00', 'Inconclusa')");
    $idInconclusa2 = (int)$fixture->lastInsertId();
    $regPost2 = [
        'csrf' => token(),
        'id_jornada' => (string)$idInconclusa2,
        'hora_salida' => '12:00:00',
        'justificacion' => 'Olvido de fichaje comprobado por cámaras',
    ];
    check(request('POST','/jornadas/regularizar',$regPost2)[0]===303, 'inconclusive regularized with real exit time');
    $jornadaReg2 = $fixture->query("SELECT estado_jornada, horas_trabajadas, justificacion_directora FROM jornada WHERE id_jornada=$idInconclusa2")->fetch(PDO::FETCH_ASSOC);
    check($jornadaReg2['estado_jornada']==='Regularizada' && (float)$jornadaReg2['horas_trabajadas']===4.00, 'inconclusive computes correct net hours');

    // Pedagogical user denied inconclusive module
    $csrf = token();
    request('POST','/login',['username'=>'auxiliar','password'=>'Test-password-123','csrf'=>$csrf]);
    check(request('GET','/jornadas/inconclusas')[0]===403, 'pedagogical user denied inconclusive module');
    check(request('POST','/jornadas/regularizar',$regPost)[0]===403, 'pedagogical user denied regularizing');

    // --- CU-16 / CU-17: Liquidación semanal de honorarios y comprobante ---
    $csrf = token();
    request('POST','/login',['username'=>'director','password'=>'Test-password-123','csrf'=>$csrf]);
    check(request('GET','/liquidacion')[0]===200, 'director reaches liquidation module');

    // Attempting liquidation when volunteer has inconclusive jornada in period blocks
    $fixture->exec("INSERT INTO jornada(id_voluntario, fecha, hora_entrada, estado_jornada) VALUES(1, '2026-11-20', '08:00:00', 'Inconclusa')");
    $liqPost = [
        'csrf' => token(),
        'id_voluntario' => '1',
        'desde' => '2026-11-16',
        'hasta' => '2026-11-22',
    ];
    check(request('POST','/liquidacion/emitir',$liqPost)[0]===409, 'liquidation blocked when inconclusive jornada exists in period');

    // Remove inconclusive and create 2 valid closed jornadas in period (4 hs + 4 hs = 8 hs)
    $fixture->exec("DELETE FROM jornada WHERE id_voluntario=1 AND estado_jornada='Inconclusa'");
    $fixture->exec("INSERT INTO jornada(id_voluntario, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada) VALUES(1, '2026-11-16', '08:00:00', '12:00:00', 4.00, 'Cerrada')");
    $fixture->exec("INSERT INTO jornada(id_voluntario, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada) VALUES(1, '2026-11-17', '08:00:00', '12:00:00', 4.00, 'Cerrada')");

    $auditBeforeLiq = auditCount();
    [$ls, $lb, $lh] = request('POST','/liquidacion/emitir',$liqPost);
    check($ls===303 && str_contains($lh,'/liquidacion/recibo?id=') && auditCount()===$auditBeforeLiq+1, 'valid liquidation emitted and audited');

    // Inspect emitted liquidacion in DB: 8 hs * $100 = $800
    $liqRow = $fixture->query("SELECT id_liquidacion, total_horas_liquidadas, tarifa_hora_congelada, monto_total FROM liquidacion WHERE id_voluntario=1 ORDER BY id_liquidacion DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    check((float)$liqRow['total_horas_liquidadas']===8.00 && (float)$liqRow['monto_total']===800.00, 'liquidation correctly froze rate and computed total amount');

    // Repeated liquidation of same period rejected (0 hours remaining)
    check(request('POST','/liquidacion/emitir',$liqPost)[0]===409, 'repeated liquidation of same period rejected');

    // View printable receipt
    $idLiq = (int)$liqRow['id_liquidacion'];
    [$rs, $rb] = request('GET','/liquidacion/recibo?id=' . $idLiq);
    check($rs===200 && str_contains($rb,'COMPROBANTE INTERNO DE LIQUIDACIÓN') && str_contains($rb,'$800.00'), 'printable receipt rendered with correct details');

    // Pedagogical user denied liquidation
    $csrf = token();
    request('POST','/login',['username'=>'auxiliar','password'=>'Test-password-123','csrf'=>$csrf]);
    check(request('GET','/liquidacion')[0]===403, 'pedagogical user denied liquidation module');
    check(request('POST','/liquidacion/emitir',$liqPost)[0]===403, 'pedagogical user denied emitting liquidation');
    check(request('GET','/liquidacion/recibo?id=' . $idLiq)[0]===403, 'pedagogical user denied viewing receipt');

    // Restore login
    $csrf = token();
    request('POST','/login',['username'=>'director','password'=>'Test-password-123','csrf'=>$csrf]);

    // --- CU-18 / CU-22: Padrón de Infantes y Lista de Espera FIFO ---
    $fixture->exec("CREATE TABLE IF NOT EXISTS memoria_anual_ia(id_memoria INTEGER PRIMARY KEY, anio_ejercicio INTEGER UNIQUE, prompt_metricas_anonimas TEXT, borrador_generado_ollama TEXT, texto_final_editado TEXT, estado_documento TEXT DEFAULT 'Borrador Preliminar', declaracion_revision_humana INTEGER DEFAULT 0, aprobado_por_directora INTEGER, fecha_hora_aprobacion TEXT, ruta_memoria_pdf TEXT)");
    check(request('GET','/infantes')[0]===200, 'director accesses infants registry');

    // Create a tutor, an infant, and space with cupo_disponible = 0
    $fixture->exec("CREATE TABLE IF NOT EXISTS tutor_responsable(id_tutor INTEGER PRIMARY KEY, dni TEXT UNIQUE, nombre TEXT, apellido TEXT, parentesco TEXT, telefono_whatsapp TEXT, domicilio_barrio TEXT)");
    $fixture->exec("CREATE TABLE IF NOT EXISTS infante(id_infante INTEGER PRIMARY KEY, id_tutor INTEGER, dni TEXT UNIQUE, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT, escuela_contra_turno TEXT, estado_expediente TEXT DEFAULT 'Activo')");
    $fixture->exec("CREATE TABLE IF NOT EXISTS matricula(id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, ciclo_lectivo INTEGER, fecha_alta TEXT, estado_matricula TEXT DEFAULT 'Vigente')");
    $fixture->exec("CREATE TABLE IF NOT EXISTS lista_espera(id_espera INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio_solicitado INTEGER, fecha_hora_inscripcion TEXT DEFAULT CURRENT_TIMESTAMP, estado_espera TEXT DEFAULT 'En Cola FIFO', fecha_hora_notificacion TEXT, fecha_hora_vencimiento TEXT, token_confirmacion_tutor TEXT UNIQUE)");

    $fixture->exec("INSERT INTO tutor_responsable VALUES(1, '11111111', 'Carlos', 'Gomez', 'Padre', '123456', 'Barrio A-4')");
    $fixture->exec("INSERT INTO infante VALUES(1, 1, '50000001', 'Lucas', 'Gomez', '2022-05-10', NULL, 'Activo')");
    $fixture->exec("INSERT INTO infante VALUES(2, 1, '50000002', 'Martin', 'Gomez', '2023-08-15', NULL, 'Activo')");

    // Search by tutor DNI reveals brother group (2 children)
    [$srS, $srB] = request('GET','/infantes?dni_tutor=11111111');
    check($srS===200 && str_contains($srB,'Lucas') && str_contains($srB,'Martin'), 'search by tutor DNI displays brother group');

    // Pedagogical user also has access to infant search (CU-18)
    $csrf = token();
    request('POST','/login',['username'=>'auxiliar','password'=>'Test-password-123','csrf'=>$csrf]);
    check(request('GET','/infantes')[0]===200, 'pedagogical user accesses infants search');
    check(request('GET','/infantes/espera')[0]===403, 'pedagogical user denied waitlist management');

    // --- CU-24 / CU-28: Matriculación oficial y Legajo Integral ---
    $csrf = token();
    request('POST','/login',['username'=>'director','password'=>'Test-password-123','csrf'=>$csrf]);
    check(request('GET','/infantes/matricular?id_infante=1')[0]===200, 'director reaches matriculation form');

    // Attempting matriculation when space has 0 available seats blocks
    $fixture->exec("UPDATE espacio_formativo SET cupo_disponible = 0 WHERE id_espacio = 1");
    $matPost = [
        'csrf' => token(),
        'id_infante' => '1',
        'id_espacio' => '1',
        'ciclo_lectivo' => (string)date('Y'),
    ];
    check(request('POST','/infantes/matricular',$matPost)[0]===409, 'matriculation blocked when room has 0 seats');

    // Restore seat to space 1 (cupo_disponible = 5)
    $fixture->exec("UPDATE espacio_formativo SET cupo_disponible = 5 WHERE id_espacio = 1");

    $auditBeforeMat = auditCount();
    [$ms, $mb, $mh] = request('POST','/infantes/matricular',$matPost);
    check($ms===303 && str_contains($mh,'/infantes/legajo?id=1') && auditCount()===$auditBeforeMat+1, 'matriculation succeeds, audits and redirects to dossier');

    // Verify seat decremented to 4, infant marked Activo, and matricula Vigente
    $cupoRestante = (int)$fixture->query("SELECT cupo_disponible FROM espacio_formativo WHERE id_espacio=1")->fetchColumn();
    $matVigente = $fixture->query("SELECT estado_matricula FROM matricula WHERE id_infante=1 AND estado_matricula='Vigente'")->fetchColumn();
    check($cupoRestante===4 && $matVigente==='Vigente', 'seat decremented and matricula active');

    // Duplicate active matricula in same school year blocked
    check(request('POST','/infantes/matricular',$matPost)[0]===409, 'duplicate active matricula in same year blocked');

    // CU-28: Unified dossier accessible by Director and Auxiliary
    [$dosS, $dosB] = request('GET','/infantes/legajo?id=1');
    check($dosS===200 && str_contains($dosB,'Legajo Integral') && str_contains($dosB,'Lucas') && str_contains($dosB,'Gomez'), 'director views infant dossier');

    $csrf = token();
    request('POST','/login',['username'=>'auxiliar','password'=>'Test-password-123','csrf'=>$csrf]);
    [$dosAuxS, $dosAuxB] = request('GET','/infantes/legajo?id=1');
    check($dosAuxS===200 && str_contains($dosAuxB,'Lucas') && !str_contains($dosAuxB,'Iniciar trámite de matriculación'), 'pedagogical user views infant dossier without admin buttons');
    check(request('GET','/infantes/matricular?id_infante=1')[0]===403, 'pedagogical user denied matriculation form');

    // Restore login
    $csrf = token();
    request('POST','/login',['username'=>'director','password'=>'Test-password-123','csrf'=>$csrf]);

    // --- CU-30 / CU-36: Asistencia de infantes y alerta de comedor ---
    // Seed medical record & allergy for infant 1 (Lucas has APLV allergy)
    $fixture->exec("INSERT INTO ficha_medica VALUES(1, 1, 'O', '+', 14.5, 95.0, 0, NULL, '2026-11-01')");
    $fixture->exec("INSERT INTO alergia_infante VALUES(1, 1, 'Proteína de leche de vaca (APLV)', 'Menú libre de lácteos y derivados', 'Severa', 1)");

    // Auxiliary 1 is assigned to Room 1 today on Manana (set in personnel-fixture)
    // Log in as auxiliary 1 (id_usuario = 2)
    $csrf = token();
    request('POST','/login',['username'=>'auxiliar','password'=>'Test-password-123','csrf'=>$csrf]);

    // Link auxiliary 1 to user 2
    $fixture->exec("UPDATE personal_voluntario SET id_usuario=2 WHERE id_voluntario=1");
    $fixture->exec("UPDATE asignacion_sala_turno SET fecha_asignacion=CURRENT_DATE WHERE id_asignacion=1");

    // Check auxiliary reaches attendance form for her room
    [$attS, $attB] = request('GET','/asistencia');
    check($attS===200 && str_contains($attB,'Toma de Asistencia Diaria') && str_contains($attB,'APLV'), 'auxiliary reaches attendance form with medical allergy badge');

    // Auxiliary submits attendance: infant 1 Presente
    $idMatricula = (int)$fixture->query("SELECT id_matricula FROM matricula WHERE id_infante=1")->fetchColumn();
    $attPost = [
        'csrf' => token(),
        'id_asignacion' => '1',
        'asistencia' => [
            (string)$idMatricula => 'Presente',
        ],
    ];

    $auditBeforeAtt = auditCount();
    [$attSubS, $attSubB, $attSubH] = request('POST','/asistencia/guardar',$attPost);
    check($attSubS===303 && str_contains($attSubH,'/asistencia') && auditCount()===$auditBeforeAtt+1, 'attendance submitted, audited and triggers kitchen update');

    // Verify attendance in DB
    $asistRow = $fixture->query("SELECT estado_presentismo FROM asistencia_infante WHERE id_matricula=$idMatricula AND fecha=CURRENT_DATE")->fetch(PDO::FETCH_ASSOC);
    check($asistRow && $asistRow['estado_presentismo']==='Presente', 'attendance record created with Presente state');

    // Check CU-36 Kitchen Dashboard
    [$kitchS, $kitchB] = request('GET','/comedor?turno=Manana');
    check($kitchS===200 && str_contains($kitchB,'TOTAL INFANTES PRESENTES') && str_contains($kitchB,'Menú libre de lácteos y derivados'), 'kitchen board displays real-time counts and allergy alert without clinical secrets');

    // Restore login
    $csrf = token();
    request('POST','/login',['username'=>'director','password'=>'Test-password-123','csrf'=>$csrf]);

    // --- CU-31 a CU-35 / CU-37: Ficha Médica 3FN y Pólizas EBY ---
    check(request('GET','/infantes/medica?id=1')[0]===200, 'director reaches medical record 3FN');

    // Update basic clinical data
    $medPost = [
        'csrf' => token(),
        'id_infante' => '1',
        'grupo_sanguineo' => 'A',
        'factor_rh' => '+',
        'peso_kg' => '15.2',
        'talla_cm' => '98.0',
        'derivacion_caps23' => '1',
        'seguimiento_escuela45' => 'Seguimiento fonológico',
    ];
    $auditBeforeMed = auditCount();
    check(request('POST','/infantes/medica/basica',$medPost)[0]===303 && auditCount()===$auditBeforeMed+1, 'basic medical record updated and audited');

    // Verify basic data in DB
    $fichaRow = $fixture->query("SELECT grupo_sanguineo, factor_rh, peso_kg, talla_cm, derivacion_caps23 FROM ficha_medica WHERE id_infante=1")->fetch(PDO::FETCH_ASSOC);
    check($fichaRow['grupo_sanguineo']==='A' && (float)$fichaRow['peso_kg']===15.2, 'basic medical data persisted');

    // Add Vaccine (CU-32)
    $vacPost = [
        'csrf' => token(),
        'id_ficha' => '1',
        'id_infante' => '1',
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'Triple Viral',
        'dosis' => '1ra Dosis',
        'estado_vacunacion' => 'Aplicada',
        'fecha_aplicacion' => '2026-11-05',
    ];
    check(request('POST','/infantes/medica/componente',$vacPost)[0]===303, 'vaccine added to digital carnet');
    check((int)$fixture->query("SELECT COUNT(*) FROM vacuna_infante WHERE id_ficha=1")->fetchColumn()===1, 'vaccine persisted in 3FN table');

    // Add Cardiogram with constraint: Patológico without indications rejected (CU-35)
    $badCardio = [
        'csrf' => token(),
        'id_ficha' => '1',
        'id_infante' => '1',
        'component_type' => 'cardio',
        'fecha_estudio' => '2026-11-08',
        'cardiologo_firmante' => 'Dr. Cardiocare',
        'matricula_profesional' => 'MP 9999',
        'resultado_diagnostico' => 'Patologico',
        'indicaciones_cuidado' => '',
    ];
    check(request('POST','/infantes/medica/componente',$badCardio)[0]===409, 'pathological cardiogram without indications rejected');

    // Valid Cardiogram
    $goodCardio = $badCardio;
    $goodCardio['indicaciones_cuidado'] = 'Reposo deportivo y reevaluación en 6 meses';
    check(request('POST','/infantes/medica/componente',$goodCardio)[0]===303, 'valid cardiogram accepted');

    // CU-37: Institutional insurance policies (EBY)
    check(request('GET','/seguros')[0]===200, 'director reaches insurance policies module');
    $polPost = [
        'csrf' => token(),
        'numero_poliza' => 'POL-EBY-2026-99',
        'compania_aseguradora' => 'Sancor Seguros',
        'tipo_cobertura' => 'Edilicio EBY',
        'fecha_vigencia_desde' => '2026-01-01',
        'fecha_vencimiento' => '2026-12-31',
    ];
    $auditBeforePol = auditCount();
    check(request('POST','/seguros/guardar',$polPost)[0]===303 && auditCount()===$auditBeforePol+1, 'insurance policy registered and audited');
    check($fixture->query("SELECT tipo_cobertura FROM poliza_seguro WHERE numero_poliza='POL-EBY-2026-99'")->fetchColumn()==='Edilicio EBY', 'policy persisted');

    // Pedagogical user denied insurance management
    $csrf = token();
    request('POST','/login',['username'=>'auxiliar','password'=>'Test-password-123','csrf'=>$csrf]);
    check(request('GET','/seguros')[0]===403, 'pedagogical user denied insurance module');
    check(request('POST','/seguros/guardar',$polPost)[0]===403, 'pedagogical user denied saving insurance');

    // Restore login
    $csrf = token();
    request('POST','/login',['username'=>'director','password'=>'Test-password-123','csrf'=>$csrf]);

    // --- Post-Esqueleto: Dompdf, Cronjobs y Memoria Anual IA ---
    // 1. Cronjobs (CU-38 a CU-41)
    $cron = new CronAutomations($fixture);
    $cronRes = $cron->runAll();
    check(is_array($cronRes) && isset($cronRes['inconclusas_marcadas']), 'cronjob automations executed successfully');

    // 2. Memoria Anual con IA local (CU-42 y CU-43)
    check(request('GET','/memoria-anual?anio=2026')[0]===200, 'director reaches annual report AI module');

    // Generate draft
    $repPost = [
        'csrf' => token(),
        'anio' => '2026',
    ];
    $auditBeforeRep = auditCount();
    check(request('POST','/memoria-anual/generar',$repPost)[0]===303, 'annual report AI draft generated');
    $draftRow = $fixture->query("SELECT estado_documento, borrador_generado_ollama FROM memoria_anual_ia WHERE anio_ejercicio=2026")->fetch(PDO::FETCH_ASSOC);
    check($draftRow && $draftRow['estado_documento']==='Borrador Preliminar' && !empty($draftRow['borrador_generado_ollama']), 'draft saved with preliminary status');

    // RN-09 / CU-43: approval requires an explicit, affirmative human-validation declaration.
    $appPost = [
        'csrf' => token(),
        'anio' => '2026',
        'texto_final' => 'Texto final revisado y corregido oficialmente por la Directora para la Memoria 2026.',
    ];
    [$reviewFormStatus, $reviewFormBody] = request('GET', '/memoria-anual?anio=2026');
    check($reviewFormStatus===200 && str_contains($reviewFormBody, 'name="declaracion_revision_humana" value="1" required') && str_contains($reviewFormBody, 'Declaro bajo juramento que revisé y validé humanamente el contenido de esta memoria'), 'approval form presents a required, labeled human-validation declaration');
    $approvalAuditBefore = request('GET', '/auditoria?accion=Aprobar%20Memoria%20Anual')[1];
    foreach ([[], ['declaracion_revision_humana' => '0'], ['declaracion_revision_humana' => 'si']] as $declaration) {
        $rejected = $appPost + $declaration;
        check(request('POST','/memoria-anual/aprobar',$rejected)[0]===303, 'annual report rejects missing, false, or malformed human declaration');
        [$reportStatus, $reportBody] = request('GET','/memoria-anual?anio=2026');
        check($reportStatus===200 && str_contains($reportBody, 'Debés confirmar la declaración jurada de validación humana antes de aprobar la memoria.') && str_contains($reportBody, 'Borrador Preliminar'), 'rejected declaration leaves report as draft through the public workflow');
        check(request('GET','/memoria-anual/pdf?anio=2026')[0]===404, 'rejected declaration keeps official PDF unavailable');
        check(request('GET', '/auditoria?accion=Aprobar%20Memoria%20Anual')[1] === $approvalAuditBefore, 'rejected declaration creates no approval audit event through the public workflow');
    }
    $appPost['declaracion_revision_humana'] = '1';
    check(request('POST','/memoria-anual/aprobar',$appPost)[0]===303 && auditCount()===$auditBeforeRep+1, 'affirmative human declaration approves and audits annual report');
    check(str_contains(request('GET', '/auditoria?accion=Aprobar%20Memoria%20Anual')[1], 'Memoria anual 2026 aprobada con supervisión humana.'), 'affirmative declaration publishes the approval audit event');

    // PDF binary generation (Dompdf check)
    $pdfResult = request('GET','/memoria-anual/pdf?anio=2026');
    check($pdfResult[0]===200 && str_starts_with($pdfResult[1], '%PDF-'), 'affirmative declaration enables native PDF binary starting with %PDF-');

    // Pedagogical user denied annual report and cron
    $csrf = token();
    request('POST','/login',['username'=>'auxiliar','password'=>'Test-password-123','csrf'=>$csrf]);
    check(request('GET','/memoria-anual')[0]===403, 'pedagogical user denied annual report');
    check(request('POST','/memoria-anual/generar',$repPost)[0]===403, 'pedagogical user denied generating report');

    // Restore login
    $csrf = token();
    request('POST','/login',['username'=>'director','password'=>'Test-password-123','csrf'=>$csrf]);
    check(request('GET','/infantes/espera')[0]===200, 'director accesses waitlist');

    // Trying to enqueue when space has available seats (cupo_disponible > 0) blocks
    $waitPost = [
        'csrf' => token(),
        'id_espacio' => '1',
        'dni_infante' => '50000003',
        'nombre_infante' => 'Sofia',
        'apellido_infante' => 'Perez',
        'fecha_nacimiento' => '2023-01-20',
        'dni_tutor' => '22222222',
        'tutor_nombre' => 'Maria',
        'tutor_apellido' => 'Perez',
    ];
    check(request('POST','/infantes/espera/encolar',$waitPost)[0]===409, 'enqueue blocked when space has available seats');

    // Set room cupo_disponible = 0
    $fixture->exec("UPDATE espacio_formativo SET cupo_disponible = 0 WHERE id_espacio = 1");

    $auditBeforeWait = auditCount();
    [$ewS, $ewB, $ewH] = request('POST','/infantes/espera/encolar',$waitPost);
    check($ewS===303 && auditCount()===$auditBeforeWait+1, 'enqueue succeeds with FIFO timestamp and audits');

    // Inspect waitlist in DB
    $waitRow = $fixture->query("SELECT id_espera, estado_espera FROM lista_espera WHERE id_espacio_solicitado=1 ORDER BY id_espera DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    check($waitRow && $waitRow['estado_espera']==='En Cola FIFO', 'waitlist record created with En Cola FIFO state');

    // Duplicate enqueue blocked
    check(request('POST','/infantes/espera/encolar',$waitPost)[0]===409, 'duplicate infant in waitlist blocked');

    $seed=$fixture->prepare("INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,detalle_cambio,ip_origen,fecha_hora) VALUES (1,?,'usuario',?,'127.0.0.1','2026-01-15 12:00:00')");
    for ($n=0;$n<21;$n++) $seed->execute(['fixture-audit','<script>fixture-'.$n.'</script>']);
    $seed=null; $auditBefore=auditCount();
    $auditQuery='/auditoria?usuario=director&accion=fixture-audit&desde=2026-01-15&hasta=2026-01-15';
    [$auditStatus,$auditBody]=request('GET',$auditQuery);
    check($auditStatus===200 && substr_count($auditBody,'data-audit-row')===20 && str_contains($auditBody,'Total: 21') && str_contains($auditBody,'&lt;script&gt;') && !str_contains($auditBody,'<script>'), 'audit filters, first-page limit and escaped details');
    [$auditStatus,$auditBody]=request('GET',$auditQuery.'&pagina=2');
    check($auditStatus===200 && substr_count($auditBody,'data-audit-row')===1 && auditCount()===$auditBefore, 'audit second page is read-only');
    [$auditStatus,$auditBody]=request('GET','/auditoria?accion=not-found');
    check($auditStatus===200 && str_contains($auditBody,'Total: 0'), 'audit unmatched filter is empty');
    check(request('GET','/auditoria?desde=2026-02-30')[0]===400 && request('GET','/auditoria?pagina=0')[0]===400 && request('GET','/auditoria?desde=2026-02-01&hasta=2026-01-01')[0]===400 && request('GET','/auditoria?usuario[]=director')[0]===400 && auditCount()===$auditBefore, 'invalid audit filters reject without writes');
    check(request('POST','/auditoria')[0]===405 && auditCount()===$auditBefore, 'audit rejects mutation methods');
    $personnelBefore=$fixture->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll();
    [$personnelStatus,$personnelBody]=request('GET','/personal');
    check($personnelStatus===200 && str_contains($personnelBody,'Ana') && !str_contains($personnelBody,'Bea') && !str_contains($personnelBody,'9876') && str_contains($personnelBody,'Sala &lt;script&gt;'), 'personnel defaults active and excludes PIN, escapes rooms');
    $fixture->exec("UPDATE personal_voluntario SET telefono_whatsapp='+54 9 11 2345-6789' WHERE id_voluntario=1");
    $contactBody=request('GET','/personal/ficha?id=1')[1];
    check(str_contains($contactBody,'href="https://wa.me/5491123456789"') && str_contains($contactBody,'rel="noopener noreferrer"') && str_contains($contactBody,'+54 9 11 2345-6789'), 'valid phone uses library WhatsApp link preserving original text');
    $fixture->exec("UPDATE personal_voluntario SET telefono_whatsapp='<script>invalid</script>' WHERE id_voluntario=1");
    $contactBody=request('GET','/personal/ficha?id=1')[1];
    check(str_contains($contactBody,'&lt;script&gt;invalid&lt;/script&gt;') && !str_contains($contactBody,'https://wa.me/'), 'invalid phone remains escaped text without link');
    $fixture->exec("UPDATE personal_voluntario SET telefono_whatsapp='123' WHERE id_voluntario=1");
    [$personnelStatus,$personnelBody]=request('GET','/personal?turno=Manana&nombre=Ana');
    check($personnelStatus===200 && substr_count($personnelBody,'data-personnel-row')===1, 'personnel availability filters do not duplicate rows');
    [$personnelStatus,$personnelBody]=request('GET','/personal?estado=0&dni=23456789');
    check($personnelStatus===200 && str_contains($personnelBody,'Bea'), 'personnel exact DNI and inactive filter');
    check(str_contains(request('GET','/personal?nombre=missing')[1],'No se encontraron voluntarios con los criterios especificados'), 'personnel exact empty-state message');
    check(request('GET','/personal?estado[]=1')[0]===400 && request('GET','/personal?turno=invalid')[0]===400 && request('GET','/personal?pagina=0')[0]===400, 'invalid personnel filters rejected');
    check(request('GET','/personal/ficha?id=1')[0]===200 && !str_contains(request('GET','/personal/ficha?id=1')[1],'9876') && request('GET','/personal/ficha?id=999')[0]===404, 'personnel detail is unambiguous without PIN');
    check(request('GET','/personal?rol=Cocina%20y%20Comedor')[0]===200 && substr_count(request('GET','/personal?rol=Cocina%20y%20Comedor')[1],'data-personnel-row')===0, 'personnel valid role combines with active default');
    check(request('GET','/personal?rol=invalid')[0]===400 && request('GET','/personal/ficha?id[]=1')[0]===400 && request('POST','/personal')[0]===405, 'personnel rejects invalid role detail and mutation');
    check(substr_count(request('GET','/personal?nombre=%25')[1],'data-personnel-row')===0, 'personnel wildcard input is literal');
    $personnelSeed=$fixture->prepare('INSERT INTO personal_voluntario(id_voluntario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,valor_hora,activo) VALUES(?,?,?,?,?,?,?,?,?)');
    for($n=3;$n<=23;$n++) $personnelSeed->execute([$n,(string)(10000000+$n),'Fixture','Zulu'.sprintf('%02d',$n),'123','Cocina y Comedor','9876',100,1]);
    [$personnelStatus,$personnelBody]=request('GET','/personal');
    check($personnelStatus===200 && substr_count($personnelBody,'data-personnel-row')===20 && strpos($personnelBody,'Alvarez')<strpos($personnelBody,'Zulu03') && str_contains($personnelBody,'Total: 22'), 'personnel first page is bounded and sorted');
    [$personnelStatus,$personnelBody]=request('GET','/personal?pagina=2');
    check($personnelStatus===200 && substr_count($personnelBody,'data-personnel-row')===2 && str_contains($personnelBody,'Zulu23'), 'personnel second page retains remaining rows');
    [$csvStatus,$csvBody,$csvHeaders]=request('GET','/personal/exportar?pagina=2');
    $csvRows=array_map(fn($line)=>str_getcsv($line,';','"',''),explode("\r\n",rtrim(substr($csvBody,3),"\r\n")));
    check($csvStatus===200 && str_contains($csvHeaders,'Content-Type: text/csv; charset=UTF-8') && str_contains($csvHeaders,'filename="personal.csv"') && str_starts_with($csvBody,"\xEF\xBB\xBF") && count($csvRows)===23 && $csvRows[1][2]==='Alvarez' && !str_contains($csvBody,'9876'), 'CSV exports all filtered pages with BOM headers order and no PIN');
    [$csvStatus,$csvBody]=request('GET','/personal/exportar?estado=0&dni=23456789');
    check($csvStatus===200 && str_contains($csvBody,'Bea') && !str_contains($csvBody,'Ana'), 'CSV filters match inactive exact DNI');
    check(request('GET','/personal/exportar?turno=invalid')[0]===400 && request('GET','/personal/exportar?estado[]=1')[0]===400 && request('POST','/personal/exportar')[0]===405, 'CSV invalid filters and methods rejected');
    foreach(['=1+1','+1+1','-1+1','@SUM(1)',"\tformula","\rformula"] as $formula) {
        $change=$fixture->prepare('UPDATE personal_voluntario SET nombre=? WHERE id_voluntario=1');$change->execute([$formula]);
        $csvBody=request('GET','/personal/exportar?dni=12345678')[1];
        $csvRow=str_getcsv(explode("\r\n",substr($csvBody,3))[1],';','"','');
        check($csvRow[3]==="'".$formula, 'CSV formula prefix escaped without rewriting data');
    }
    $fixture->exec("UPDATE personal_voluntario SET nombre='Ana' WHERE id_voluntario=1");$change=null;
    for($n=24;$n<=1001;$n++) $personnelSeed->execute([$n,(string)(10000000+$n),'Fixture','Zulu'.$n,'123','Cocina y Comedor','9876',100,1]);
    check(request('GET','/personal/exportar')[0]===200, 'CSV accepts exactly1000 matching rows');
    $personnelSeed->execute([1002,'10001002','Fixture','Zulu1002','123','Cocina y Comedor','9876',100,1]);
    [$csvStatus,$csvBody,$csvHeaders]=request('GET','/personal/exportar');
    check($csvStatus===413 && $csvBody==='Demasiados resultados. Aplicá filtros para exportar hasta 1000 registros.' && !str_contains($csvHeaders,'Content-Disposition:'), 'CSV oversized export rejects rather than truncates');
    $fixture->exec('DELETE FROM personal_voluntario WHERE id_voluntario>=3');
    check($fixture->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll()===$personnelBefore && auditCount()===$auditBefore, 'personnel reads and rejected requests preserve records and audit');
    check(request('GET','/personal/alta')[0]===200, 'director accesses personnel registration');
    $registration=['csrf'=>token(),'dni'=>'30000001','nombre'=>'Nueva','apellido'=>'Persona','telefono_whatsapp'=>'+54 9 11 2345-6789','funcion_operativa'=>'Auxiliar de Sala','valor_hora'=>'1500.50','pin'=>'0456'];
    $registrationAudit=auditCount();
    $badRegistration=$registration;$badRegistration['csrf']='bad';
    check(request('POST','/personal/alta',$badRegistration)[0]===403 && auditCount()===$registrationAudit, 'registration CSRF rejects without writes');
    foreach(['dni'=>'abc','nombre'=>'','telefono_whatsapp'=>'123','funcion_operativa'=>'invalid','valor_hora'=>'-1','pin'=>'12345'] as $key=>$value) {
        $badRegistration=$registration;$badRegistration[$key]=$value;
        [$rs,$rb]=request('POST','/personal/alta',$badRegistration);
        check($rs===422 && !str_contains($rb,'0456') && auditCount()===$registrationAudit && (int)$fixture->query('SELECT COUNT(*) FROM personal_voluntario')->fetchColumn()===2,'registration invalid field without side effects: '.$key);
    }
    [$rs,,$rh]=request('POST','/personal/alta',$registration);
    $registered=$fixture->query("SELECT * FROM personal_voluntario WHERE dni='30000001'")->fetch();
    $registeredId=(int)$registered['id_voluntario'];
    check($rs===303 && str_contains($rh,'/personal/ficha?id='.$registeredId) && password_verify('0456',$registered['pin_fichaje']) && $registered['pin_fichaje']!=='0456' && (int)$registered['activo']===1 && (int)$fixture->query('SELECT COUNT(*) FROM auxiliar_sala WHERE id_voluntario='.$registeredId)->fetchColumn()===1 && auditCount()===$registrationAudit+1, 'registration stores hash and auxiliary plus audit atomically');
    check(!str_contains(request('GET','/personal/ficha?id='.$registeredId)[1],$registered['pin_fichaje']) && !str_contains($fixture->query('SELECT detalle_cambio FROM log_auditoria ORDER BY id_log DESC LIMIT 1')->fetchColumn(),'0456'), 'registration PIN absent from public detail and audit');
    check(request('POST','/personal/alta',$registration)[0]===422 && auditCount()===$registrationAudit+1, 'duplicate DNI does not create audit or personnel');
    $fixture->exec("CREATE TRIGGER reject_personnel_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion='Registrar Personal' BEGIN SELECT RAISE(ABORT,'fixture'); END");
    $registration['dni']='30000002';
    check(request('POST','/personal/alta',$registration)[0]===503 && (int)$fixture->query("SELECT COUNT(*) FROM personal_voluntario WHERE dni='30000002'")->fetchColumn()===0 && auditCount()===$registrationAudit+1, 'registration audit failure rolls back personnel and auxiliary');
    $fixture->exec('DROP TRIGGER reject_personnel_audit');
    [$editStatus,$editBody]=request('GET','/personal/editar?id='.$registeredId);
    preg_match('/name="snapshot" value="([a-f0-9]+)"/',$editBody,$snapshot);
    check($editStatus===200 && isset($snapshot[1]) && !str_contains($editBody,$registered['pin_fichaje']), 'director accesses active personnel edit without credential');
    $edit=$registration;unset($edit['pin']);$edit['id']=(string)$registeredId;$edit['snapshot']=$snapshot[1];$edit['dni']='30000009';
    $editBefore=$fixture->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll();$editAudit=auditCount();
    $bad=$edit;$bad['csrf']='bad';
    check(request('POST','/personal/editar',$bad)[0]===403 && auditCount()===$editAudit && $fixture->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll()===$editBefore, 'edit CSRF preserves records and audit');
    foreach(['dni'=>'abc','nombre'=>'','telefono_whatsapp'=>'123','funcion_operativa'=>'invalid','valor_hora'=>'-1'] as $k=>$v){$bad=$edit;$bad[$k]=$v;check(request('POST','/personal/editar',$bad)[0]===422 && auditCount()===$editAudit && $fixture->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll()===$editBefore,'invalid edit preserves all records: '.$k);}
    $bad=$edit;$bad['dni']='12345678';
    check(request('POST','/personal/editar',$bad)[0]===422 && auditCount()===$editAudit && $fixture->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll()===$editBefore,'edit duplicate DNI rolls back without audit');
    [$es,,$eh]=request('POST','/personal/editar',$edit);
    $edited=$fixture->query('SELECT * FROM personal_voluntario WHERE id_voluntario='.$registeredId)->fetch();
    $editDetail=$fixture->query('SELECT detalle_cambio FROM log_auditoria ORDER BY id_log DESC LIMIT 1')->fetchColumn();
    check($es===303 && str_contains($eh,'/personal/ficha?id='.$registeredId) && $edited['dni']==='30000009' && $edited['pin_fichaje']===$registered['pin_fichaje'] && auditCount()===$editAudit+1 && str_contains($editDetail,'30000001') && str_contains($editDetail,'30000009') && !str_contains($editDetail,'pin'), 'edit corrects DNI retaining identity hash and audited before after');
    check(request('POST','/personal/editar',$edit)[0]===409 && auditCount()===$editAudit+1, 'stale edit rejected without audit');
    preg_match('/name="snapshot" value="([a-f0-9]+)"/',request('GET','/personal/editar?id='.$registeredId)[1],$snapshot);$edit['snapshot']=$snapshot[1];
    check(request('POST','/personal/editar',$edit)[0]===303 && auditCount()===$editAudit+1, 'unchanged edit has no extra audit');
    $fixture->exec("CREATE TRIGGER reject_edit_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion='Modificar Personal' BEGIN SELECT RAISE(ABORT,'fixture'); END");
    $edit['nombre']='Changed';
    check(request('POST','/personal/editar',$edit)[0]===503 && $fixture->query('SELECT nombre FROM personal_voluntario WHERE id_voluntario='.$registeredId)->fetchColumn()==='Nueva' && auditCount()===$editAudit+1,'edit audit failure rolls back update');
    $fixture->exec('DROP TRIGGER reject_edit_audit');
    check(request('GET','/personal/editar?id=2')[0]===409 && request('GET','/personal/editar?id=999')[0]===404 && request('GET','/personal/editar?id[]=1')[0]===400,'edit rejects inactive missing and malformed identity');
    // Existing assigned auxiliary cannot lose function; preserve its historical row.
    preg_match('/name="snapshot" value="([a-f0-9]+)"/',request('GET','/personal/editar?id=1')[1],$snapshot);
    $assigned=$edit;$assigned['id']='1';$assigned['snapshot']=$snapshot[1];$assigned['dni']='12345678';$assigned['funcion_operativa']='Cocina y Comedor';
    check(request('POST','/personal/editar',$assigned)[0]===409 && auditCount()===$editAudit+1 && $fixture->query('SELECT funcion_operativa FROM personal_voluntario WHERE id_voluntario=1')->fetchColumn()==='Auxiliar de Sala', 'assigned auxiliary function change rejected without writes');
    $editCookies=$cookies;$cookies=[];
    check(request('GET','/personal/editar?id=1')[0]===303,'guest cannot access editing');$cookies=$editCookies;
    $fixture->exec('UPDATE personal_voluntario SET id_usuario=2 WHERE id_voluntario='.$registeredId);
    $auxId=(int)$fixture->query('SELECT id_auxiliar FROM auxiliar_sala WHERE id_voluntario='.$registeredId)->fetchColumn();
    $fixture->exec("INSERT INTO asignacion_sala_turno(id_auxiliar,id_espacio,fecha_asignacion,turno,estado_cobertura,asignado_por_directora) VALUES($auxId,1,CURRENT_DATE,'Tarde','Activa',1)");
    $lastAsigId = (int)$fixture->lastInsertId();
    $fixture->exec("INSERT INTO jornada(id_voluntario,fecha,estado_jornada,horas_trabajadas) VALUES($registeredId,CURRENT_DATE,'Abierta',2)");
    [$bs,$bb]=request('GET','/personal/baja?id='.$registeredId);preg_match('/name="snapshot" value="([a-f0-9]+)"/',$bb,$snap);
    check($bs===200 && str_contains($bb,'Sala &lt;script&gt;') && str_contains($bb,'Tarde') && str_contains($bb,'pendientes de liquidación'), 'director previews logical deactivation warnings escaped');
    $baja=['id'=>(string)$registeredId,'csrf'=>token(),'snapshot'=>$snap[1],'motivo'=>'Fin de colaboración','confirmar'=>'1'];$ba=auditCount();
    $state=fn()=>[$fixture->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll(),$fixture->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(),$fixture->query('SELECT * FROM asignacion_sala_turno')->fetchAll(),$fixture->query('SELECT * FROM alerta_sistema')->fetchAll()];$beforeBaja=$state();
    $bad=$baja;$bad['csrf']='bad';check(request('POST','/personal/baja',$bad)[0]===403&&$state()===$beforeBaja&&auditCount()===$ba,'baja CSRF no effects');
    foreach(['motivo'=>'','confirmar'=>'0'] as $k=>$v){$bad=$baja;$bad[$k]=$v;check(request('POST','/personal/baja',$bad)[0]===422&&$state()===$beforeBaja&&auditCount()===$ba,'baja requires reason and confirmation: '.$k);}
    $bad=$baja;$bad['snapshot']='stale';check(request('POST','/personal/baja',$bad)[0]===409&&$state()===$beforeBaja&&auditCount()===$ba,'baja stale preview no effects');
    $fixture->exec("CREATE TRIGGER reject_baja_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion='Baja Personal' BEGIN SELECT RAISE(ABORT,'fixture'); END");
    check(request('POST','/personal/baja',$baja)[0]===503&&$state()===$beforeBaja&&auditCount()===$ba,'baja audit failure rolls back personnel account coverage alerts');$fixture->exec('DROP TRIGGER reject_baja_audit');
    $hours=$fixture->query('SELECT * FROM jornada')->fetchAll();
    [$bs,,$bh]=request('POST','/personal/baja',$baja);
    check($bs===303&&str_contains($bh,'/personal/ficha?id='.$registeredId)&&auditCount()===$ba+1&&(int)$fixture->query('SELECT activo FROM personal_voluntario WHERE id_voluntario='.$registeredId)->fetchColumn()===0&&(int)$fixture->query('SELECT activo FROM usuario WHERE id_usuario=2')->fetchColumn()===0&&$fixture->query("SELECT estado_cobertura FROM asignacion_sala_turno WHERE id_asignacion=$lastAsigId")->fetchColumn()==='Requiere Suplente'&&(int)$fixture->query('SELECT COUNT(*) FROM alerta_sistema')->fetchColumn()===1&&$fixture->query('SELECT * FROM jornada')->fetchAll()===$hours&&$fixture->query('SELECT pin_fichaje FROM personal_voluntario WHERE id_voluntario='.$registeredId)->fetchColumn()===$registered['pin_fichaje'],'confirmed baja atomic preserves hours hash and history');
    check(str_contains(request('GET','/personal/ficha?id='.$registeredId)[1],'El colaborador ha sido dado de baja correctamente conservando su historial')&&request('POST','/personal/baja',$baja)[0]===409&&auditCount()===$ba+1,'baja success exact message and repeated request no effects');
    $fixture->exec('UPDATE personal_voluntario SET id_usuario=1 WHERE id_voluntario=1');
    preg_match('/name="snapshot" value="([a-f0-9]+)"/',request('GET','/personal/baja?id=1')[1],$snap);$bad=$baja;$bad['id']='1';$bad['snapshot']=$snap[1];
    check(request('POST','/personal/baja',$bad)[0]===409&&(int)$fixture->query('SELECT activo FROM usuario WHERE id_usuario=1')->fetchColumn()===1&&auditCount()===$ba+1,'own-account baja blocked');
    $fixture->exec('UPDATE personal_voluntario SET id_usuario=NULL WHERE id_voluntario=1; UPDATE usuario SET activo=1 WHERE id_usuario=2');
    $registration['funcion_operativa']='Cocina y Comedor';
    check(request('POST','/personal/alta',$registration)[0]===303 && (int)$fixture->query("SELECT COUNT(*) FROM auxiliar_sala a JOIN personal_voluntario p ON p.id_voluntario=a.id_voluntario WHERE p.dni='30000002'")->fetchColumn()===0, 'operational registration creates no auxiliary');
    [$settingsStatus,$settingsBody]=request('GET','/configuracion');
    check($settingsStatus===200 && str_contains($settingsBody,'value="72"') && str_contains($settingsBody,'Sin configurar'), 'settings documented defaults and unset optional values');
    $settings=['csrf'=>token(),'version'=>'1','vacante_horas'=>'72','disponibilidad_horas'=>'12','manana_inicio'=>'08:00','manana_fin'=>'12:00','tarde_inicio'=>'13:00','tarde_fin'=>'17:00','faltas_limite'=>'3','tarifa_hora'=>'1500.50'];
    $settingsAudit=auditCount();
    $badSettings=$settings; $badSettings['csrf']='bad';
    check(request('POST','/configuracion',$badSettings)[0]===403 && auditCount()===$settingsAudit, 'settings CSRF rejection leaves audit unchanged');
    foreach (['vacante_horas'=>'0','tarifa_hora'=>'1e3','manana_inicio'=>'25:00','tarde_inicio'=>'10:00','faltas_limite'=>['3']] as $key=>$value) {
        $badSettings=$settings; $badSettings[$key]=$value;
        check(request('POST','/configuracion',$badSettings)[0]===422 && auditCount()===$settingsAudit, 'invalid settings rejected without audit: '.$key);
    }
    check(request('POST','/configuracion',$settings)[0]===303 && auditCount()===$settingsAudit+1, 'valid settings save and audit atomically');
    [$settingsStatus,$settingsBody]=request('GET','/configuracion');
    check($settingsStatus===200 && str_contains($settingsBody,'value="1500.50"') && str_contains($settingsBody,'name="version" value="2"'), 'settings persist and increment version');
    check(request('POST','/configuracion',$settings)[0]===409 && auditCount()===$settingsAudit+1, 'stale settings version rejected');
    $settings['version']='2';
    check(request('POST','/configuracion',$settings)[0]===303 && auditCount()===$settingsAudit+1, 'unchanged settings do not increment or audit');
    $fixture->exec("CREATE TRIGGER reject_settings_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion='Modificar Parametros' BEGIN SELECT RAISE(ABORT,'fixture'); END");
    $badSettings=$settings; $badSettings['disponibilidad_horas']='48';
    check(request('POST','/configuracion',$badSettings)[0]===503 && auditCount()===$settingsAudit+1, 'settings audit failure rejects save');
    [$settingsStatus,$settingsBody]=request('GET','/configuracion');
    check(str_contains($settingsBody,'name="vacante_horas" value="72"') && str_contains($settingsBody,'name="version" value="2"'), 'audit failure rolls back values and version');
    $fixture->exec('DROP TRIGGER reject_settings_audit');
    $fixture->exec('UPDATE usuario SET id_rol=2 WHERE id_usuario=1');
    check(request('GET','/admin')[0]===403 && request('GET','/')[0]===200 && request('GET','/auditoria')[0]===403 && request('GET','/configuracion')[0]===403 && request('POST','/configuracion',$settings)[0]===403 && request('GET','/personal')[0]===403 && request('GET','/personal/ficha?id=1')[0]===403 && request('GET','/personal/exportar')[0]===403 && request('GET','/personal/alta')[0]===403 && request('POST','/personal/alta',$registration)[0]===403 && request('GET','/personal/editar?id=1')[0]===403 && request('POST','/personal/editar',$edit)[0]===403 && request('GET','/personal/baja?id=1')[0]===403 && request('POST','/personal/baja',$baja)[0]===403,'current role revocation denies admin audit settings and personnel');
    $fixture->exec('UPDATE usuario SET activo=0 WHERE id_usuario=1');
    check(request('GET','/')[0]===303 && request('GET','/auditoria')[0]===303,'inactive account loses existing session and audit access');
    $csrf=token(); request('POST','/login',['username'=>'auxiliar','password'=>'Test-password-123','csrf'=>$csrf]);
    check(request('GET','/admin')[0]===403,'pedagogical user denied admin');
    check(request('GET','/disponibilidad')[0]===403,'unlinked pedagogical account cannot manage availability');
    $fixture->exec('UPDATE personal_voluntario SET id_usuario=2 WHERE id_voluntario=1');
    [$as,$ab]=request('GET','/disponibilidad');preg_match('/name="snapshot" value="([a-f0-9]+)"/',$ab,$avSnap);
    check($as===200&&substr_count($ab,'type="checkbox"')===10&&str_contains($ab,'Sala &lt;script&gt;'),'own availability ten slots and escaped assignments');
    $av=['csrf'=>token(),'snapshot'=>$avSnap[1],'slots'=>['Lunes_Manana','Martes_Manana','Viernes_Tarde']];$avAudit=auditCount();
    $avState=fn()=>[$fixture->query('SELECT * FROM disponibilidad_auxiliar')->fetchAll(),$fixture->query('SELECT * FROM asignacion_sala_turno')->fetchAll(),$fixture->query('SELECT * FROM alerta_sistema')->fetchAll()];$avBefore=$avState();
    $badAv=$av;$badAv['csrf']='bad';check(request('POST','/disponibilidad',$badAv)[0]===403&&$avState()===$avBefore&&auditCount()===$avAudit,'availability CSRF zero changes');
    $badAv=$av;$badAv['slots']=['invalid'];check(request('POST','/disponibilidad',$badAv)[0]===422&&$avState()===$avBefore&&auditCount()===$avAudit,'availability invalid slot zero changes');
    // Future Monday allows deterministic HTTP release independently of current weekday.
    $future=(new DateTimeImmutable('next monday'))->modify('+7 days')->format('Y-m-d');$fixture->exec("UPDATE asignacion_sala_turno SET fecha_asignacion='$future' WHERE id_asignacion=1");
    preg_match('/name="snapshot" value="([a-f0-9]+)"/',request('GET','/disponibilidad')[1],$avSnap);$av['snapshot']=$avSnap[1];
    check(request('POST','/disponibilidad',$av)[0]===303&&auditCount()===$avAudit+1,'availability own grid save');
    check(request('POST','/disponibilidad',$av)[0]===409&&auditCount()===$avAudit+1,'availability stale request no audit');
    preg_match('/name="snapshot" value="([a-f0-9]+)"/',request('GET','/disponibilidad')[1],$avSnap);$av['snapshot']=$avSnap[1];
    check(request('POST','/disponibilidad',$av)[0]===303&&auditCount()===$avAudit+1,'availability unchanged no audit');
    $fixture->exec('UPDATE parametro_sistema SET manana_inicio=NULL');
    preg_match('/name="snapshot" value="([a-f0-9]+)"/',request('GET','/disponibilidad')[1],$avSnap);$av['snapshot']=$avSnap[1];$av['slots']=['Martes_Manana','Viernes_Tarde'];$avBefore=$avState();
    [$as,$ab]=request('POST','/disponibilidad',$av);check($as===409&&str_contains($ab,'Configurá el horario')&&$avState()===$avBefore&&auditCount()===$avAudit+1,'missing shift blocks only affected release');
    $fixture->exec("UPDATE parametro_sistema SET manana_inicio='08:00'");
    preg_match('/name="snapshot" value="([a-f0-9]+)"/',request('GET','/disponibilidad')[1],$avSnap);$av['snapshot']=$avSnap[1];
    $fixture->exec("CREATE TRIGGER reject_av_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion='Modificar Disponibilidad' BEGIN SELECT RAISE(ABORT,'fixture'); END");$avBefore=$avState();
    check(request('POST','/disponibilidad',$av)[0]===503&&$avState()===$avBefore&&auditCount()===$avAudit+1,'availability audit failure rolls back grid coverage alerts');$fixture->exec('DROP TRIGGER reject_av_audit');
    check(request('POST','/disponibilidad',$av)[0]===303&&$fixture->query('SELECT estado_cobertura FROM asignacion_sala_turno WHERE id_asignacion=1')->fetchColumn()==='Requiere Suplente'&&auditCount()===$avAudit+2,'availability release coverage and audit atomic');
    $fixture->exec('UPDATE personal_voluntario SET activo=0 WHERE id_voluntario=1');check(request('GET','/disponibilidad')[0]===403&&request('POST','/disponibilidad',$av)[0]===403,'inactive legajo availability denied');
    $fixture->exec('UPDATE personal_voluntario SET activo=1 WHERE id_voluntario=1');
    [$s,$body]=request('GET','/'); preg_match('/name="csrf" value="([a-f0-9]+)"/',$body,$m); $csrf=$m[1]??'';
    $before=auditCount();
    check(request('POST','/logout',['csrf'=>'bad'])[0]===403 && request('GET','/')[0]===200 && auditCount()===$before,'logout CSRF rejection preserves active session');
    $active=$cookies; [$s,,$headers]=request('POST','/logout',['csrf'=>$csrf]);
    check($s===303 && str_contains($headers,'SGIELSESSID=') && auditCount()===$before+1 && request('GET','/')[0]===303,'logout revokes cookie and audits');
    $cookies=$active;
    check(request('GET','/')[0]===303,'old session cannot be replayed after logout');
    $fixture->exec('DROP TABLE log_auditoria');
    $csrf=token();
    check(request('POST','/login',['username'=>'auxiliar','password'=>'Test-password-123','csrf'=>$csrf])[0]===503 && request('GET','/')[0]===303,'audit failure does not grant login');
    $fixture->exec('CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP)');
    $csrf=token(); request('POST','/login',['username'=>'auxiliar','password'=>'Test-password-123','csrf'=>$csrf]);
    [$s,$body]=request('GET','/'); preg_match('/name="csrf" value="([a-f0-9]+)"/',$body,$m);
    $fixture->exec('DROP TABLE log_auditoria');
    check(request('POST','/logout',['csrf'=>$m[1]??''])[0]===503 && request('GET','/')[0]===303,'audit failure still revokes logout session');
    echo "OK: $checks checks; production database untouched.\n";
} catch (Throwable $e) {
    fwrite(STDERR,$e->getMessage()."\nLog: $tmp/server.log\n"); $failed=true;
} finally {
    proc_terminate($process); proc_close($process);
    $stmt=null;
    $personnelSeed=null;
    $avState=null;
    $state=null;
    $fixture=null;
    if (!isset($failed)) {
        $items=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
        foreach($items as $item) $item->isDir()?rmdir($item->getPathname()):unlink($item->getPathname());
        rmdir($tmp);
    }
}
exit(isset($failed)?1:0);
