<?php
declare(strict_types=1);

// Self-contained synthetic fixture. No application bootstrap, local configuration or backups.
const CONTRACT_TABLES = ['personal_voluntario','tutor_responsable','infante','espacio_formativo','matricula','auxiliar_sala','asignacion_sala_turno','ficha_medica','vacuna_infante','alergia_infante','apto_fisico','estudio_cardiograma','asistencia_infante','observacion_pedagogica','log_auditoria','sqlite_sequence'];

if (PHP_SAPI === 'cli-server') {
    $root = dirname(__DIR__);
    foreach (['models/DirectorPolicy.php','models/InfantEditing.php','models/InfantMatriculation.php','models/WhatsAppContact.php','controllers/InfantEditingController.php','controllers/MatriculationController.php'] as $file) require $root . '/' . $file;
    $db = new PDO('sqlite:' . getenv('INFANT_CONTRACT_DB'), null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    define('BASE_PATH', '');
    function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    function csrfToken(): string { return 'fixture-csrf'; }
    function validCsrf(): bool { return is_string($_POST['csrf'] ?? null) && hash_equals(csrfToken(), $_POST['csrf']); }
    function redirectTo(string $path): never { header('Location: ' . $path, true, 303); exit; }
    function renderView(string $view, array $data): void { extract($data, EXTR_SKIP); require dirname(__DIR__) . '/views/' . $view . '.php'; }
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($path === '/fixture/state') {
        $state = [];
        foreach (CONTRACT_TABLES as $table) $state[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
        header('Content-Type: application/json'); echo json_encode($state, JSON_THROW_ON_ERROR); return;
    }
    // Fixture authentication only; production route roles and controllers remain real.
    $actor = (int)($_SERVER['HTTP_X_ACTOR'] ?? 1);
    $users = [1=>'SuperAdmin',2=>'Personal Pedagogico',3=>'SuperAdmin',4=>'SuperAdmin',5=>'Operativo'];
    $routes = require $root . '/config/routes.php';
    if (!in_array($path, ['/infantes/editar','/infantes/legajo'], true)) { http_response_code(404); exit('Página no encontrada.'); }
    $route = $routes[$path][$_SERVER['REQUEST_METHOD']] ?? null;
    if (!$route) { http_response_code(405); exit('Método no permitido.'); }
    if (!isset($users[$actor])) redirectTo('/login');
    if (!in_array($users[$actor], $route[1], true)) { http_response_code(403); exit('Acceso denegado.'); }
    $user = ['id_usuario'=>$actor,'role'=>$users[$actor]];
    try {
        if ($path === '/infantes/editar') (new InfantEditingController(new InfantEditing($db), new DirectorPolicy($db)))->handle($user, $_SERVER['REQUEST_METHOD'] === 'POST');
        else (new MatriculationController(new InfantMatriculation($db), $db))->dossier($user);
    } catch (Throwable $e) { http_response_code(503); echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.'; }
    return;
}

function contractCheck(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    $GLOBALS['checks']++; echo 'PASS ' . $label . "\n";
}
function contractFixture(PDO $db): void {
    $db->exec("CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT);
    INSERT INTO personal_voluntario VALUES(1,1,'Directora',1,'Dir','Uno','interno'),(2,2,'Auxiliar',1,'Aux','Hoy','contacto auxiliar'),(3,3,'Directora',0,'Dir','Inactiva',''),(4,4,'Administracion',1,'Admin','Otro','');
    CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,parentesco TEXT,telefono_whatsapp TEXT,domicilio_barrio TEXT);
    INSERT INTO tutor_responsable VALUES(1,'111','Ana <script>','Familia','Madre','contacto sintético','Barrio <A>'),(2,'222','Eva','Otra','Tía','','Barrio B');
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,escuela_contra_turno TEXT,id_tutor INTEGER,estado_expediente TEXT);
    INSERT INTO infante VALUES(1,'00000456','Nina','Familia','2020-02-29','Escuela A',1,'Activo'),(2,'00000777','Hermana','Familia','2021-01-01',NULL,1,'Activo'),(3,'00000888','Sin','Matrícula','2022-01-01',NULL,2,'Aspirante');
    CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,cupo_maximo INTEGER,cupo_disponible INTEGER);
    INSERT INTO espacio_formativo VALUES(1,'Sala <A>',5,3);
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER,fecha_alta TEXT,estado_matricula TEXT);
    INSERT INTO matricula VALUES(1,1,1,2026,'2026-01-01','Vigente'),(2,1,1,2025,'2025-01-01','Inactiva'),(3,2,1,2026,'2026-01-01','Vigente');
    CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER); INSERT INTO auxiliar_sala VALUES(1,2);
    CREATE TABLE asignacion_sala_turno(id INTEGER PRIMARY KEY,id_espacio INTEGER,id_auxiliar INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
    CREATE TABLE log_auditoria(id INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
    INSERT INTO log_auditoria VALUES(1,1,'Anterior','infante',1,'historia previa','127.0.0.1');
    CREATE TRIGGER fixture_audit_failure BEFORE INSERT ON log_auditoria WHEN NEW.detalle_cambio LIKE '%Falla auditoria%' BEGIN SELECT RAISE(ABORT,'fixture failure'); END;");
    $q = $db->prepare('INSERT INTO asignacion_sala_turno VALUES(1,1,1,?,?,?)');
    $q->execute([(new DateTimeImmutable('now',new DateTimeZone('America/Argentina/Buenos_Aires')))->format('Y-m-d'),'Mañana','Activa']);
    foreach (['ficha_medica','vacuna_infante','alergia_infante','apto_fisico','estudio_cardiograma','asistencia_infante','observacion_pedagogica'] as $table) {
        $db->exec('CREATE TABLE ' . $table . '(id INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,datos TEXT)');
        $db->prepare('INSERT INTO ' . $table . '(id_infante,datos) VALUES(1,?)')->execute(['PRIVATE-' . $table]);
    }
}

function contractRun(bool $controlledFailure = false): void {
    $dir = sys_get_temp_dir() . '/sgiel-infant-contract-' . bin2hex(random_bytes(8));
    $process = null; $db = null; $pipes = []; $address = ''; $pid = 0;
    if (!mkdir($dir)) throw new RuntimeException('Cannot create owned temporary directory.');
    try {
        $db = new PDO('sqlite:' . $dir . '/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        contractFixture($db);
        $socket = stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
        if (!$socket) throw new RuntimeException('Cannot reserve loopback port.');
        $address = stream_socket_get_name($socket,false); fclose($socket);
        $env = ['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'TEMP'=>sys_get_temp_dir(),'TMP'=>sys_get_temp_dir(),'INFANT_CONTRACT_DB'=>$dir . '/fixture.sqlite'];
        $process = proc_open([PHP_BINARY,'-S',$address,__FILE__],[['pipe','r'],['file',$dir . '/stdout','a'],['file',$dir . '/stderr','a']],$pipes,dirname(__DIR__),$env);
        if (!is_resource($process)) throw new RuntimeException('Cannot start loopback server.');
        $pid = proc_get_status($process)['pid'];
        $ready = false;
        for ($i=0;$i<80;$i++) {
            $probe = @stream_socket_client('tcp://' . $address,$errno,$error,0.02);
            if ($probe) { fclose($probe); $ready = true; break; } usleep(10000);
        }
        if (!$ready) throw new RuntimeException('Loopback server not ready.');
        if ($controlledFailure) throw new RuntimeException('Controlled cleanup failure.');
        $request = static function(string $path, ?array $post=null, int $actor=1) use ($address): array {
            $curl = curl_init('http://' . $address . $path);
            curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>2,CURLOPT_HTTPHEADER=>['X-Actor: ' . $actor]]);
            if ($post !== null) curl_setopt($curl,CURLOPT_POSTFIELDS,http_build_query($post));
            try {
                $raw = curl_exec($curl);
                if ($raw === false) throw new RuntimeException('Loopback request failed: ' . curl_error($curl));
                $size = curl_getinfo($curl,CURLINFO_HEADER_SIZE);
                preg_match('/^Location: (.+)\r?$/mi',substr($raw,0,$size),$location);
                return [curl_getinfo($curl,CURLINFO_HTTP_CODE),substr($raw,$size),trim($location[1] ?? '')];
            } finally { unset($curl); }
        };
        $state = static function() use ($request): array {
            [$code,$body] = $request('/fixture/state');
            if ($code !== 200) throw new RuntimeException('Observation failed.');
            return json_decode($body,true,512,JSON_THROW_ON_ERROR);
        };
        $unchanged = static function(string $path, ?array $post, int $actor, array $expected, string $label) use ($request,$state): void {
            $before = $state(); $response = $request($path,$post,$actor);
            $after = $state();
            contractCheck($response === $expected && $after === $before,$label . ' exact response/full rows/audit/sequences unchanged');
        };
        $valid = ['csrf'=>'fixture-csrf','id'=>'1','dni'=>'00000456','nombre'=>'Nueva <b>','apellido'=>'Familia','fecha_nacimiento'=>'2020-02-29','escuela_contra_turno'=>'Escuela A','id_tutor'=>'2'];
        $before = $state(); [$code,$html,$location] = $request('/infantes/editar?id=1');
        contractCheck($code === 200 && $location === '' && str_contains($html,'value="Nina"') && str_contains($html,'value="fixture-csrf"') && str_contains($html,'value="1" selected') && str_contains($html,'Ana &lt;script&gt;') && !str_contains($html,'Ana <script>') && $state() === $before,'real edit view prefill tutor identity CSRF escape read-only');
        $bad = [
            ['dni','00000777'],['dni','x'],['dni',str_repeat('1',16)],['nombre',''],['nombre',str_repeat('N',81)],['nombre',"A\x01B"],['nombre',['x']],
            ['apellido',str_repeat('A',81)],['escuela_contra_turno',str_repeat('E',101)],['fecha_nacimiento','2021-02-29'],['fecha_nacimiento','2999-01-01'],['id_tutor','999'],['id_tutor','0']
        ];
        foreach ($bad as $i=>[$field,$value]) $unchanged('/infantes/editar',array_replace($valid,[$field=>$value]),1,[422,'Datos inválidos o DNI ya registrado. Revisá los campos.',''],'invalid case ' . $i);
        foreach (['dni','nombre','apellido','fecha_nacimiento','escuela_contra_turno','id_tutor'] as $field) {
            $post = $valid; unset($post[$field]);
            $unchanged('/infantes/editar',$post,1,[422,'Datos inválidos o DNI ya registrado. Revisá los campos.',''],'missing ' . $field);
        }
        foreach ([null,'wrong',['x']] as $i=>$csrf) {
            $post = $valid; if ($csrf === null) unset($post['csrf']); else $post['csrf'] = $csrf;
            $unchanged('/infantes/editar',$post,1,[403,'Solicitud inválida.',''],'CSRF ' . $i);
        }
        foreach ([0,2,3,4,5] as $actor) foreach ([false,true] as $save) {
            $expected = match($actor) {0=>[303,'','/login'],2,5=>[403,'Acceso denegado.',''],default=>[403,'Solo la Directora activa puede modificar infantes.','']};
            $unchanged('/infantes/editar' . ($save?'':'?id=1'),$save?$valid:null,$actor,$expected,'edit actor ' . $actor . ($save?' POST':' GET'));
        }
        foreach (['0','abc','99999999999999','1x'] as $id) $unchanged('/infantes/editar?id=' . $id,null,1,[400,'Identificador inválido.',''],'invalid ID ' . $id);
        $unchanged('/infantes/editar?id=999',null,1,[404,'Infante no encontrado.',''],'unknown infant');
        $unchanged('/infantes/editar',array_replace($valid,['nombre'=>'Falla auditoria']),1,[503,'Servicio temporalmente no disponible. Intentá nuevamente más tarde.',''],'audit failure rollback');
        $before = $state(); $response = $request('/infantes/editar',$valid); $after = $state();
        $expected = $before;
        $expected['infante'][0]['nombre'] = 'Nueva <b>'; $expected['infante'][0]['id_tutor'] = 2;
        $detail = json_encode(['nombre'=>['before'=>'Nina','after'=>'Nueva <b>'],'id_tutor'=>['before'=>1,'after'=>'2']],JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $expected['log_auditoria'][] = ['id'=>2,'id_usuario'=>1,'accion'=>'Modificar Infante','tabla_afectada'=>'infante','id_registro_afectado'=>1,'detalle_cambio'=>$detail,'ip_origen'=>'127.0.0.1'];
        foreach ($expected['sqlite_sequence'] as &$row) if ($row['name'] === 'log_auditoria') $row['seq'] = 2;
        unset($row);
        contractCheck($response === [303,'','/infantes/legajo?id=1'] && $after === $expected,'valid edit exact redirect/full state single audit actor delta tutors siblings clinical history preserved');
        $unchanged('/infantes/editar',$valid,1,[303,'','/infantes/legajo?id=1'],'no-op no extra audit');
        $before = $state();
        foreach ([1,2,3,4] as $actor) {
            [$code,$html,$location] = $request('/infantes/legajo?id=1',null,$actor);
            contractCheck($code === 200 && $location === '' && str_contains($html,'Nueva &lt;b&gt;') && !str_contains($html,'Nueva <b>') && str_contains($html,'Otra, Eva') && str_contains($html,'222') && str_contains($html,'Barrio B') && str_contains($html,'Sala &lt;A&gt;') && str_contains($html,'2026') && str_contains($html,'Turno Mañana') && str_contains($html,'Hoy, Aux') && str_contains($html,'contacto auxiliar') && !str_contains($html,'PRIVATE-') && $state() === $before,'dossier existing role ' . $actor . ' filiation contact enrollment custody escaped no clinical disclosure or write');
            contractCheck(str_contains($html,'/infantes/baja?id=1') === ($actor === 1) && str_contains($html,'/infantes/matricular?id_infante=1') === ($actor !== 2),'existing role ' . $actor . ' archive versus web-role matriculation controls');
        }
        [$code,$html] = $request('/infantes/legajo?id=2',null,2);
        contractCheck($code === 200 && str_contains($html,'Familia, Hermana') && str_contains($html,'Ana &lt;script&gt;') && str_contains($html,'111') && str_contains($html,'contacto sintético') && str_contains($html,'Barrio &lt;A&gt;') && !str_contains($html,'PRIVATE-') && $state() === $before,'sibling retains original tutor identity contact and complete stored state');
        foreach ([1,2] as $actor) {
            [$code,$html] = $request('/infantes/legajo?id=3',null,$actor);
            contractCheck($code === 200 && str_contains($html,'no registra matrícula activa') && str_contains($html,'Iniciar trámite') === ($actor === 1) && $state() === $before,'unmatriculated dossier role ' . $actor . ' read-only');
        }
        $unchanged('/infantes/legajo?id=1',null,0,[303,'','/login'],'guest dossier');
        $unchanged('/infantes/legajo?id=1',null,5,[403,'Acceso denegado.',''],'operational role dossier denied');
        $unchanged('/infantes/legajo?id=bad',null,1,[400,'Identificador inválido.',''],'dossier invalid id');
        $unchanged('/infantes/legajo?id=999',null,1,[404,'Infante no encontrado.',''],'dossier missing infant');
        contractCheck(!str_contains(json_encode($state()['log_auditoria'],JSON_THROW_ON_ERROR),'PRIVATE-'),'audit contains no seeded clinical content');
        contractCheck(file_get_contents($dir . '/stdout') === '', 'server stdout exactly empty');
        $stderr = file_get_contents($dir . '/stderr');
        $lines = preg_split('/\r?\n/',trim($stderr));
        $transportOnly = true;
        foreach ($lines as $line) if (!preg_match('/^\[[^\]]+\] (PHP [0-9.]+ Development Server \(http:\/\/127\.0\.0\.1:[0-9]+\) started|127\.0\.0\.1:[0-9]+ (Accepted|Closing|Closed without sending a request; it was probably just an unused speculative preconnection))$/D',$line)) $transportOnly = false;
        contractCheck($transportOnly,'server stderr exclusively recognized loopback transport lines; diagnostic stderr empty');
    } finally {
        $stopped = true;
        if (is_resource($process)) {
            proc_terminate($process);
            for ($i=0;$i<80;$i++) { if (!proc_get_status($process)['running']) break; usleep(10000); }
            $stopped = !proc_get_status($process)['running'];
            foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe);
            proc_close($process);
        }
        $probe = $address === '' ? false : @stream_socket_client('tcp://' . $address,$errno,$error,0.05);
        $closed = !$probe; if ($probe) fclose($probe);
        $db = null;
        // Only files created in this invocation's fresh, owned directory.
        foreach (scandir($dir) as $entry) if ($entry !== '.' && $entry !== '..') {
            if (!is_file($dir . '/' . $entry)) throw new RuntimeException('Unexpected owned temporary entry.');
            unlink($dir . '/' . $entry);
        }
        rmdir($dir);
        $removed = !file_exists($dir);
        echo 'CLEANUP ' . ($controlledFailure ? 'failure' : 'normal') . ' pid=' . $pid . ' stopped=' . ($stopped?'yes':'no') . ' socket_closed=' . ($closed?'yes':'no') . ' temp_removed=' . ($removed?'yes':'no') . ' path=' . $dir . "\n";
        if (!$stopped || !$closed || !$removed) throw new RuntimeException('Owned fixture cleanup failed.');
    }
}

$GLOBALS['checks'] = 0;
$exit = 0;
try {
    if (count($argv) !== 1) throw new InvalidArgumentException('Usage: php tests/infant-edit-dossier-contract.php');
    contractRun();
    try { contractRun(true); throw new LogicException('Missing controlled failure.'); }
    catch (RuntimeException $e) { if ($e->getMessage() !== 'Controlled cleanup failure.') throw $e; contractCheck(true,'controlled failure teardown verified'); }
    echo 'CHECKS ' . $GLOBALS['checks'] . "\n";
} catch (Throwable $e) { fwrite(STDERR,$e->getMessage() . "\n"); $exit = 1; }
exit($exit);
