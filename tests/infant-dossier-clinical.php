<?php
declare(strict_types=1);
// Usage: php tests/infant-dossier-clinical.php (no options).
// Explicit public manifest; synthetic SQLite, real route/AuthMiddleware/Usuario/DirectorPolicy.
const CLINICAL_TABLES = ['rol','usuario','personal_voluntario','infante','tutor_responsable','matricula','espacio_formativo','auxiliar_sala','asignacion_sala_turno','ficha_medica','alergia_infante','vacuna_infante','apto_fisico','estudio_cardiograma','alerta_sistema','log_auditoria','sqlite_sequence'];
if (PHP_SAPI === 'cli-server') {
    foreach (['models/Usuario.php','middleware/AuthMiddleware.php','models/DirectorPolicy.php','models/InfantMatriculation.php','models/WhatsAppContact.php','controllers/MatriculationController.php'] as $file) require dirname(__DIR__) . '/' . $file;
    $db = new PDO('sqlite:' . getenv('DOSSIER_DB'),null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    define('BASE_PATH','');
    function escape(string $s): string { return htmlspecialchars($s,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8'); }
    function redirectTo(string $s): never { header('Location: ' . $s,true,303); exit; }
    function destroyWebSession(): void { $_SESSION = []; }
    function renderView(string $view,array $data): void {
        if (isset($_GET['payload'])) { header('Content-Type: application/json'); echo json_encode($data,JSON_THROW_ON_ERROR); return; }
        extract($data,EXTR_SKIP); require dirname(__DIR__) . '/views/' . $view . '.php';
    }
    $path = parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
    if ($path === '/state') {
        $state = []; foreach (CLINICAL_TABLES as $t) $state[$t] = $db->query('SELECT * FROM ' . $t . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($state,JSON_THROW_ON_ERROR); return;
    }
    // Session establishment is synthetic; binding, active-account and role checks are real.
    $id = (int)($_SERVER['HTTP_X_ACTOR'] ?? 1);
    $_SESSION = $id ? ['user_id'=>$id,'password_binding'=>hash('sha256','synthetic-hash')] : [];
    $routes = require dirname(__DIR__) . '/config/routes.php';
    $route = $routes[$path][$_SERVER['REQUEST_METHOD']] ?? null;
    if (!$route || $path !== '/infantes/legajo') { http_response_code(405); echo 'Método no permitido.'; return; }
    try {
        $user = (new AuthMiddleware(new Usuario($db)))->requireUser($route[1]);
        (new MatriculationController(new InfantMatriculation($db),$db))->dossier($user);
    } catch (Throwable) { http_response_code(503); echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.'; }
    return;
}
function checkClinical(bool $ok,string $label): void { if (!$ok) throw new RuntimeException('FAIL ' . $label); ++$GLOBALS['checks']; echo 'PASS ' . $label . "\n"; }
function fixtureClinical(PDO $db): void {
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
    INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala'),(3,'SuperAdmin'),(4,'Personal Pedagogico'),(5,'Operativo');
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER);
    INSERT INTO usuario VALUES(1,1,1,'synthetic-hash',0),(2,2,1,'synthetic-hash',0),(3,1,1,'synthetic-hash',0),(4,3,1,'synthetic-hash',0),(5,4,1,'synthetic-hash',0),(6,2,1,'synthetic-hash',0),(7,2,1,'synthetic-hash',0),(8,1,0,'synthetic-hash',0),(9,5,1,'synthetic-hash',0),(10,4,1,'synthetic-hash',0);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
    INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1),(3,3,'Directora',0),(4,4,'Gabinete Profesional',1),(6,6,'Auxiliar de Sala',0),(7,NULL,'Auxiliar de Sala',1),(10,10,'Directora',1);
    CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY,dni TEXT,nombre TEXT,apellido TEXT,parentesco TEXT,telefono_whatsapp TEXT,domicilio_barrio TEXT);
    INSERT INTO tutor_responsable VALUES(1,'111','Tutor <b>','Familia','Madre','contacto sintético','Barrio <A>');
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,dni TEXT,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,escuela_contra_turno TEXT,estado_expediente TEXT,id_tutor INTEGER);
    INSERT INTO infante VALUES(1,'456','Nina <script>','Familia','2020-01-01','Escuela','Activo',1),(2,'789','Hermana','Familia','2021-01-01',NULL,'Activo',1);
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER,fecha_alta TEXT,estado_matricula TEXT);
    CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,cupo_maximo INTEGER,cupo_disponible INTEGER);
    CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
    CREATE TABLE asignacion_sala_turno(id INTEGER PRIMARY KEY,id_espacio INTEGER,id_auxiliar INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
    CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY,id_infante INTEGER,grupo_sanguineo TEXT,factor_rh TEXT,peso_kg NUMERIC,talla_cm NUMERIC,derivacion_caps23 INTEGER,seguimiento_escuela45 TEXT,ultima_actualizacion TEXT);
    INSERT INTO ficha_medica VALUES(1,1,'AB','-',18,100,1,'DIAG-SECRET<script>','2026-01-01');
    CREATE TABLE alergia_infante(id_alergia INTEGER PRIMARY KEY,id_ficha INTEGER,alergeno TEXT,severidad TEXT,menu_sustituto_indicado TEXT,activa INTEGER);
    INSERT INTO alergia_infante VALUES(1,1,'Maní <script>','Severa Anafilaxia','Menú <b>',1),(2,1,'INACTIVE-ALLERGY','Leve','INACTIVE-DIET',0),(3,1,'Leche','Severa','Sin leche',1);
    CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY,tipo_alerta TEXT,leida INTEGER,mensaje TEXT);
    INSERT INTO alerta_sistema VALUES(1,'Dosis Pendiente',0,'ALERT-FREE-SECRET'),(2,'Dosis Pendiente',1,'RESOLVED-SECRET');
    CREATE TABLE vacuna_infante(id_vacuna INTEGER PRIMARY KEY,id_ficha INTEGER,nombre_vacuna TEXT,dosis TEXT,estado_vacunacion TEXT,fecha_aplicacion TEXT,lote TEXT,centro_salud_efector TEXT,id_alerta_pendiente INTEGER);
    INSERT INTO vacuna_infante VALUES(1,1,'VAC-FULL','1','Pendiente',NULL,NULL,NULL,1),(2,1,'VAC-RESOLVED','2','Aplicada','2026-01-01','L','CAPS',2);
    CREATE TABLE apto_fisico(id_apto INTEGER PRIMARY KEY,id_ficha INTEGER,profesional_firmante TEXT,matricula_profesional TEXT,fecha_emision TEXT,fecha_vencimiento TEXT,observaciones TEXT);
    INSERT INTO apto_fisico VALUES(1,1,'DOC-FULL','MP','2026-01-01','2026-12-31','APTO-SECRET');
    CREATE TABLE estudio_cardiograma(id_cardiograma INTEGER PRIMARY KEY,id_ficha INTEGER,fecha_estudio TEXT,cardiologo_firmante TEXT,matricula_profesional TEXT,resultado_diagnostico TEXT,indicaciones_cuidado TEXT);
    INSERT INTO estudio_cardiograma VALUES(1,1,'2026-01-01','CARDIO-SECRET','MP','Patologia Detectada','CARE-SECRET');
    CREATE TABLE log_auditoria(id INTEGER PRIMARY KEY AUTOINCREMENT,accion TEXT,detalle_cambio TEXT);
    INSERT INTO log_auditoria(accion,detalle_cambio) VALUES('Anterior','Auditoría preexistente');");
}
function runClinical(bool $failure = false): void {
    $dir = sys_get_temp_dir() . '/sgiel-clinical-' . bin2hex(random_bytes(8));
    $db = null; $process = null; $pipes = []; $address = ''; $pid = 0;
    if (!mkdir($dir)) throw new RuntimeException('Owned temp unavailable.');
    try {
        $db = new PDO('sqlite:' . $dir . '/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); fixtureClinical($db);
        $socket = stream_socket_server('tcp://127.0.0.1:0',$errno,$error); if (!$socket) throw new RuntimeException('Port unavailable.');
        $address = stream_socket_get_name($socket,false); fclose($socket);
        $env = ['PATH'=>getenv('PATH') ?: '','SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '','TEMP'=>sys_get_temp_dir(),'TMP'=>sys_get_temp_dir(),'DOSSIER_DB'=>$dir . '/fixture.sqlite'];
        $process = proc_open([PHP_BINARY,'-S',$address,__FILE__],[['pipe','r'],['file',$dir . '/stdout','a'],['file',$dir . '/stderr','a']],$pipes,dirname(__DIR__),$env);
        if (!is_resource($process)) throw new RuntimeException('Server unavailable.'); $pid = proc_get_status($process)['pid'];
        $ready = false; for ($i=0;$i<80;$i++) { $p = @stream_socket_client('tcp://' . $address,$errno,$error,0.02); if ($p) { fclose($p); $ready = true; break; } usleep(10000); }
        if (!$ready) throw new RuntimeException('Server not ready.');
        if ($failure) throw new RuntimeException('Controlled cleanup failure.');
        $request = static function(string $path,int $actor=1,string $method='GET') use ($address): array {
            $c = curl_init('http://' . $address . $path); curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>2,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>['X-Actor: ' . $actor]]);
            $raw = curl_exec($c); if ($raw === false) throw new RuntimeException('Request failed.');
            $size = curl_getinfo($c,CURLINFO_HEADER_SIZE); preg_match('/^Location: (.+)\r?$/mi',substr($raw,0,$size),$location);
            return [curl_getinfo($c,CURLINFO_HTTP_CODE),substr($raw,$size),trim($location[1] ?? '')];
        };
        $state = static fn() => $request('/state')[1];
        $before = $state();
        foreach ([1,10,2,3,4,5,6,7] as $actor) {
            [$code,$body,$location] = $request('/infantes/legajo?id=1&payload=1',$actor);
            $data = json_decode($body,true); $clinical = $data['d']['clinica'] ?? null;
            $mode = in_array($actor,[1,10],true) ? 'completo' : ($actor === 2 ? 'preventivo' : 'ninguno');
            checkClinical($code === 200 && $location === '' && ($clinical['nivel'] ?? '') === $mode && $state() === $before,'actor ' . $actor . ' exact projection mode and all rows/audit/counters unchanged');
            if ($mode === 'ninguno') checkClinical($clinical === ['nivel'=>'ninguno'],'generic inactive unlinked clinical payload empty ' . $actor);
            elseif ($mode === 'completo') checkClinical(str_contains($body,'DIAG-SECRET') && str_contains($body,'CARDIO-SECRET') && str_contains($body,'APTO-SECRET') && str_contains($body,'VAC-FULL') && str_contains($body,'INACTIVE-ALLERGY'),'director persisted complete summary ' . $actor);
            else checkClinical(!preg_match('/SECRET|INACTIVE|VAC-|CARDIO|APTO|seguimiento_escuela45|resultado_diagnostico|indicaciones_cuidado/',$body) && count($clinical['alergias'] ?? []) === 2 && ($clinical['alertas'] ?? []) === [['tipo_alerta'=>'Dosis Pendiente']],'auxiliary minimal preventive payload no diagnoses studies inactive data or free alert text');
            [$code,$html,$location] = $request('/infantes/legajo?id=1',$actor);
            checkClinical($code === 200 && $location === '' && str_contains($html,'Nina &lt;script&gt;') && str_contains($html,'Tutor &lt;b&gt;') && str_contains($html,'Barrio &lt;A&gt;') && !str_contains($html,'<script>') && $state() === $before,'escaped filiation tutor and read-only HTML ' . $actor);
            if ($mode !== 'ninguno') checkClinical(str_contains($html,'Maní &lt;script&gt;') && str_contains($html,'Menú &lt;b&gt;') && str_contains($html,'Severa Anafilaxia') && str_contains($html,'Severa'),'canonical allergies diet severity escaped ' . $actor);
            if ($mode !== 'completo') checkClinical(!preg_match('/DIAG-SECRET|CARDIO-SECRET|CARE-SECRET|APTO-SECRET|VAC-FULL|INACTIVE-ALLERGY/',$html),'no restricted clinical markers in HTML ' . $actor);
        }
        foreach ([[0,303,'','/login'],[8,303,'','/login'],[9,303,'','/login']] as [$actor,$code,$body,$location]) checkClinical($request('/infantes/legajo?id=1',$actor) === [$code,$body,$location] && $state() === $before,'real auth denial exact response no effects ' . $actor);
        foreach ([['bad',400,'Identificador inválido.'],['999',404,'Infante no encontrado.']] as [$id,$code,$body]) checkClinical($request('/infantes/legajo?id=' . $id) === [$code,$body,''] && $state() === $before,'invalid missing infant exact response no effects ' . $id);
        checkClinical($request('/infantes/legajo?id=1',1,'POST') === [405,'Método no permitido.',''] && $state() === $before,'GET-only route preserved no mutation');
        [$code,$body] = $request('/infantes/legajo?id=2&payload=1');
        $emptyClinical = json_decode($body,true)['d']['clinica'] ?? [];
        checkClinical($code === 200 && array_key_exists('ficha',$emptyClinical) && $emptyClinical['ficha'] === null && !str_contains($body,'SECRET') && $state() === $before,'no ficha no invented clinical history');
        // Deliberately incomplete schema: fail closed, preserve legajo and explain unavailable data.
        $db->exec('ALTER TABLE alergia_infante RENAME COLUMN activa TO missing_activa'); $before = $state();
        foreach ([1,2] as $actor) {
            [$code,$body] = $request('/infantes/legajo?id=1&payload=1',$actor);
            checkClinical($code === 200 && (json_decode($body,true)['d']['clinica'] ?? []) === ['nivel'=>'no_disponible'] && !str_contains($body,'SECRET') && $state() === $before,'missing schema fail closed payload ' . $actor);
            [$code,$html] = $request('/infantes/legajo?id=1',$actor);
            checkClinical($code === 200 && str_contains($html,'Resumen clínico no disponible: esquema incompleto.') && !str_contains($html,'SECRET') && $state() === $before,'missing schema clear HTML read-only ' . $actor);
        }
        checkClinical(file_get_contents($dir . '/stdout') === '', 'server stdout exactly empty');
        $transport = true; foreach (preg_split('/\r?\n/',trim(file_get_contents($dir . '/stderr'))) as $line) if (!preg_match('/^\[[^\]]+\] (PHP [0-9.]+ Development Server \(http:\/\/127\.0\.0\.1:[0-9]+\) started|127\.0\.0\.1:[0-9]+ (Accepted|Closing|Closed without sending a request; it was probably just an unused speculative preconnection))$/D',$line)) $transport = false;
        checkClinical($transport,'server stderr transport only diagnostic stderr exactly empty');
    } finally {
        $stopped = true;
        if (is_resource($process)) { proc_terminate($process); for ($i=0;$i<80;$i++) { if (!proc_get_status($process)['running']) break; usleep(10000); } $stopped = !proc_get_status($process)['running']; foreach ($pipes as $p) if (is_resource($p)) fclose($p); proc_close($process); }
        $p = $address === '' ? false : @stream_socket_client('tcp://' . $address,$errno,$error,0.05); $closed = !$p; if ($p) fclose($p); $db = null;
        foreach (scandir($dir) as $entry) if ($entry !== '.' && $entry !== '..') { if (!is_file($dir . '/' . $entry)) throw new RuntimeException('Unexpected owned temp entry.'); unlink($dir . '/' . $entry); } rmdir($dir);
        $removed = !file_exists($dir); echo 'CLEANUP ' . ($failure?'failure':'normal') . ' pid=' . $pid . ' stopped=' . ($stopped?'yes':'no') . ' socket_closed=' . ($closed?'yes':'no') . ' temp_removed=' . ($removed?'yes':'no') . ' path=' . $dir . "\n";
        if (!$stopped || !$closed || !$removed) throw new RuntimeException('Cleanup failed.');
    }
}
$GLOBALS['checks'] = 0; $exit = 0;
try {
    if (count($argv) !== 1) throw new InvalidArgumentException('Usage: php tests/infant-dossier-clinical.php (no options).');
    runClinical();
    try { runClinical(true); throw new LogicException('Expected controlled failure.'); } catch (RuntimeException $e) { if ($e->getMessage() !== 'Controlled cleanup failure.') throw $e; checkClinical(true,'controlled failure cleanup verified'); }
    echo 'CHECKS ' . $GLOBALS['checks'] . "\n";
} catch (Throwable $e) { fwrite(STDERR,$e->getMessage() . "\n"); $exit = 1; }
exit($exit);
