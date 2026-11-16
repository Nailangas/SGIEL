<?php
declare(strict_types=1);
/** T13 acceptance only. Synthetic SQLite/session, real configured route/Auth/controller.
 * No bootstrap DB, transport, existing runners or environment configuration is loaded.
 * Run: php tests/settings-mvp-acceptance.php (bounded to 20 seconds).
 * Cleanup proof: php tests/settings-mvp-acceptance.php --self-test-cleanup.
 */
if (PHP_SAPI === 'cli-server') {
    require __DIR__ . '/helpers.php';
    foreach (['Usuario', 'DirectorPolicy', 'ParametroSistema'] as $class) require __DIR__ . '/' . $class . '.php';
    require __DIR__ . '/AuthMiddleware.php';
    require __DIR__ . '/SettingsController.php';
    define('BASE_PATH', '');
    ini_set('session.save_path', __DIR__ . '/sessions');
    session_start();
    $db = new PDO('sqlite:' . __DIR__ . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $routes = require __DIR__ . '/routes.php';
    $route = $routes['/configuracion'][$_SERVER['REQUEST_METHOD']];
    $user = (new AuthMiddleware(new Usuario($db)))->requireUser($route[1]);
    if ($route[0] !== 'saveSettings') { http_response_code(405); exit('Fixture POST only.'); }
    try { (new SettingsController(new ParametroSistema($db)))->save($user); }
    catch (PDOException) { http_response_code(503); echo 'Fixture persistence failure.'; }
    return;
}

// Supervisor never scans historical fixtures: it observes only its direct child's path.
if (in_array('--self-test-cleanup', $argv, true)) {
    $child=proc_open([PHP_BINARY,__FILE__,'--cleanup-child'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
    fclose($pipes[0]); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]); $code=proc_close($child);
    echo $out; echo "CHILD_EXIT: $code\nCHILD_STDERR: " . json_encode($err) . "\n";
    preg_match('/^OWN_PATH: (.+)$/m',$out,$match); $path=$match[1]??'';
    $removed=$path!=='' && !is_dir($path);
    preg_match('/^OWN_SOCKET: (.+)$/m',$out,$socketMatch);
    $address=$socketMatch[1]??'';
    $probe=$address!=='' ? @stream_socket_client('tcp://' . $address,$errno,$error,0.2) : false;
    $closed=$address!=='' && $probe===false;
    if(is_resource($probe)) fclose($probe);
    $gone=str_contains($out,"CLEANUP_PROCESS_GONE: yes\n");
    echo 'SUPERVISOR: process_gone=' . ($gone?'yes':'no') . ' socket_closed=' . ($closed?'yes':'no') . ' temp_removed=' . ($removed?'yes':'no') . "\n";
    $ok=$code===1 && $err==="Controlled cleanup failure.\n" && $removed && $closed && $gone;
    echo 'CLEANUP_SELF_TEST: ' . ($ok?'PASS':'FAIL') . "\n";
    exit($ok?0:1);
}
$root = dirname(__DIR__);
$owned = sys_get_temp_dir() . '/sgiel-settings-' . bin2hex(random_bytes(8));
$process = null; $db = null; $count = 0; $exitCode=0; $processGone=true; $address=null;
$deadline = microtime(true) + 20;
function check(bool $ok, string $label): void {
    global $count;
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    ++$count; echo "PASS $label\n";
}
function state(PDO $db): array {
    $state = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $state[$table] = $db->query('SELECT * FROM "' . $table . '" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $state;
}
try {
    if (in_array('--preserve-differential', $argv, true)) throw new RuntimeException('No source changed: baseline differential is not applicable.');
    mkdir($owned); mkdir($owned . '/sessions');
    echo "OWN_PATH: $owned\n";
    foreach (['models/Usuario.php', 'models/DirectorPolicy.php', 'models/ParametroSistema.php', 'middleware/AuthMiddleware.php', 'controllers/SettingsController.php', 'config/routes.php'] as $source) {
        copy($root . '/' . $source, $owned . '/' . basename($source));
    }
    copy(__FILE__, $owned . '/router.php');
    // Exact public helper definitions, without executing bootstrap requires/Database.
    $bootstrap = file_get_contents($root . '/config/bootstrap.php');
    $start = strpos($bootstrap, 'function escape(');
    if ($start === false) throw new RuntimeException('Public helper boundary missing.');
    file_put_contents($owned . '/helpers.php', "<?php\n" . substr($bootstrap, $start));
    $db = new PDO('sqlite:' . $owned . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE parametro_sistema (id INTEGER PRIMARY KEY, version INTEGER, vacante_horas INTEGER, disponibilidad_horas INTEGER, manana_inicio TEXT, manana_fin TEXT, tarde_inicio TEXT, tarde_fin TEXT, faltas_limite INTEGER, tarifa_hora TEXT, alerta_seguro_dias INTEGER DEFAULT 7, comedor_corte_turno_hora TEXT DEFAULT '13:00', kiosco_token_dias INTEGER DEFAULT 30, ia_modelo TEXT DEFAULT 'llama3', ia_timeout_segundos INTEGER DEFAULT 45, paginacion_filas INTEGER DEFAULT 20);
    INSERT INTO parametro_sistema(id,version,vacante_horas,disponibilidad_horas) VALUES(1,1,72,12);
    CREATE TABLE log_auditoria(id INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
    CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
    INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Auxiliar de Sala'),(3,'Desconocido');
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER DEFAULT 0);
    INSERT INTO usuario VALUES(1,1,'director','synthetic',1,0),(2,1,'admin','synthetic',1,0),(3,2,'aux','synthetic',1,0),(4,1,'inactive','synthetic',0,0),(5,1,'inactive-personnel','synthetic',1,0),(6,3,'unknown','synthetic',1,0),(7,1,'change','synthetic',1,1);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
    INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Administracion',1),(3,3,'Auxiliar de Sala',1),(4,4,'Directora',1),(5,5,'Directora',0);
    CREATE TABLE dispositivo_fichaje(id_dispositivo INTEGER PRIMARY KEY,vence_en INTEGER,token_hash TEXT);
    INSERT INTO dispositivo_fichaje VALUES(1,2000000000,'synthetic');
    CREATE TABLE lista_espera(id_espera INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio_solicitado INTEGER,estado_espera TEXT,fecha_hora_notificacion TEXT,fecha_hora_vencimiento TEXT);
    INSERT INTO lista_espera VALUES(1,1,1,'Vacante Notificada','2026-01-01 00:00:00','2026-01-04 00:00:00');
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT);
    CREATE TABLE liquidacion(id_liquidacion INTEGER PRIMARY KEY,tarifa_hora_congelada TEXT,monto_total TEXT);
    INSERT INTO liquidacion VALUES(1,'100.00','200.00');
    CREATE TABLE memoria_anual_ia(id_memoria INTEGER PRIMARY KEY,texto_final_editado TEXT,estado_documento TEXT);
    INSERT INTO memoria_anual_ia VALUES(1,'Historical approved text','Aprobado Oficial');");
    // Synthetic session IDs contain only fixture data. Real middleware resolves every user.
    foreach (['director'=>1,'admin'=>2,'aux'=>3,'inactive'=>4,'personnel'=>5,'unknown'=>6,'change'=>7,'missing'=>99,'binding'=>1,'anonymous'=>null] as $sid=>$id) {
        $session = ['csrf'=>'fixture-csrf'];
        if ($id !== null) { $session['user_id']=$id; $session['password_binding']=$sid === 'binding' ? 'wrong' : hash('sha256','synthetic'); }
        $bytes=''; foreach ($session as $key=>$value) $bytes .= $key . '|' . serialize($value);
        file_put_contents($owned . '/sessions/sess_' . $sid, $bytes);
    }
    $socket=stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) throw new RuntimeException('Loopback bind unavailable.');
    $address=stream_socket_get_name($socket,false); fclose($socket);
    $process=proc_open([PHP_BINARY,'-d','display_errors=0','-d','log_errors=1','-S',$address,$owned . '/router.php'], [0=>['pipe','r'],1=>['file',$owned . '/stdout.log','w'],2=>['file',$owned . '/stderr.log','w']],$pipes,$owned,array_filter(['SystemRoot'=>getenv('SystemRoot')?:null,'WINDIR'=>getenv('WINDIR')?:null,'TEMP'=>sys_get_temp_dir(),'TMP'=>sys_get_temp_dir()],static fn($v)=>$v!==null));
    if (!is_resource($process)) throw new RuntimeException('Server unavailable.');
    fclose($pipes[0]);
    echo 'OWN_PID: ' . proc_get_status($process)['pid'] . "\nOWN_SOCKET: $address\n";
    $ready=false;
    for($i=0;$i<40;$i++) { $probe=@stream_socket_client('tcp://' . $address,$errno,$error,0.01); if($probe){fclose($probe);$ready=true;break;} usleep(20000); }
    if (!$ready) throw new RuntimeException('Loopback startup failed: ' . file_get_contents($owned . '/stderr.log'));
    check($ready,'loopback ready');
    if (in_array('--cleanup-child',$argv,true)) throw new RuntimeException('Controlled cleanup failure.');
    $request=function(array $input,string $sid='director') use($address,$deadline): array {
        if(microtime(true)>$deadline-1) throw new RuntimeException('Bounded acceptance deadline reached; no retry.');
        $ch=curl_init('http://' . $address . '/configuracion');
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($input),CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT_MS=>200,CURLOPT_TIMEOUT_MS=>500,CURLOPT_COOKIE=>'PHPSESSID=' . $sid]);
        $raw=curl_exec($ch); if($raw===false) throw new RuntimeException(curl_error($ch));
        $size=curl_getinfo($ch,CURLINFO_HEADER_SIZE);$code=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
        $headers=substr($raw,0,$size);preg_match('/^Location: (.+)\r?$/mi',$headers,$match);
        return [$code,substr($raw,$size),trim($match[1]??'')];
    };
    $base=['csrf'=>'fixture-csrf','version'=>'1','vacante_horas'=>'72','disponibilidad_horas'=>'12','manana_inicio'=>'','manana_fin'=>'','tarde_inicio'=>'','tarde_fin'=>'','faltas_limite'=>'','tarifa_hora'=>''];
    $reject=function(array $input,string $sid,int $status,string $body,string $location='')use($db,$request):void {
        $before=state($db);$response=$request($input,$sid);
        check($response===[$status,$body,$location] && state($db)===$before,"reject $sid HTTP$status exact response; all rows/audit/sequences unchanged" . ($response===[$status,$body,$location]?'':' observed ' . json_encode($response,JSON_UNESCAPED_UNICODE)));
    };
    foreach(['anonymous','missing','inactive','unknown','binding'] as $sid) $reject($base,$sid,303,'','/login');
    $reject($base,'change',303,'','/cambiar-contrasena');
    $reject($base,'aux',403,'Acceso denegado.');
    foreach(['admin','personnel'] as $sid) $reject($base,$sid,403,'Solo la Directora activa puede modificar parámetros.');
    foreach(['wrong',null,[]] as $csrf) { $input=$base;$input['csrf']=$csrf;$reject($input,'director',403,'Solicitud inválida.'); }
    $invalid='Parámetros inválidos. Revisá los valores y los horarios.';
    foreach(['0','01','-1','1000000000',[],null] as $version) $reject(array_replace($base,['version'=>$version]),'director',422,$invalid);
    $cases=[
        'vacante_horas'=>['','0','10000','1.5',[]], 'disponibilidad_horas'=>['','0','10000'],
        'faltas_limite'=>['0','10000'], 'tarifa_hora'=>['0','-1','1.234','100000000'],
        'alerta_seguro_dias'=>['','0','366',['bad']], 'kiosco_token_dias'=>['','0','366'],
        'paginacion_filas'=>['','4','101'], 'ia_timeout_segundos'=>['','0','301'],
        'ia_modelo'=>['','<script>',str_repeat('a',101)], 'comedor_corte_turno_hora'=>['','24:00','1:00']
    ];
    foreach($cases as $field=>$values) foreach($values as $value) $reject(array_replace($base,[$field=>$value]),'director',422,$invalid);
    foreach([['manana_inicio'=>'08:00'],['manana_inicio'=>'12:00','manana_fin'=>'08:00'],['manana_inicio'=>'08:00','manana_fin'=>'12:00','tarde_inicio'=>'11:00','tarde_fin'=>'16:00'],['tarde_inicio'=>'24:00','tarde_fin'=>'25:00']] as $hours) $reject(array_replace($base,$hours),'director',422,$invalid);
    require $root . '/models/ParametroSistema.php';
    $model=new ParametroSistema($db);$current=$model->current();
    check(array_intersect_key($current,array_flip(['paginacion_filas','ia_modelo','ia_timeout_segundos','kiosco_token_dias','alerta_seguro_dias','comedor_corte_turno_hora']))===['alerta_seguro_dias'=>7,'comedor_corte_turno_hora'=>'13:00','kiosco_token_dias'=>30,'ia_modelo'=>'llama3','ia_timeout_segundos'=>45,'paginacion_filas'=>20],'six defaults through current');
    $before=state($db);check($request($base)===[303,'','/configuracion'] && state($db)===$before,'public no-op: no version increment or audit');
    $historical=array_intersect_key($before,array_flip(['dispositivo_fichaje','lista_espera','liquidacion','memoria_anual_ia']));
    $update=array_replace($base,['vacante_horas'=>'120','disponibilidad_horas'=>'24','manana_inicio'=>'08:00','manana_fin'=>'12:00','tarde_inicio'=>'12:00','tarde_fin'=>'18:00','faltas_limite'=>'4','tarifa_hora'=>'123.4','alerta_seguro_dias'=>'14','comedor_corte_turno_hora'=>'12:30','kiosco_token_dias'=>'60','ia_modelo'=>'local:model-2','ia_timeout_segundos'=>'90','paginacion_filas'=>'5']);
    check($request($update)===[303,'','/configuracion'],'valid public update redirect exact');
    $after=state($db);$values=ParametroSistema::validate($update);
    $expected=$before;$expected['parametro_sistema'][0]=array_replace($before['parametro_sistema'][0],$values,['version'=>2]);
    $expected['log_auditoria']=[['id'=>1,'id_usuario'=>1,'accion'=>'Modificar Parametros','tabla_afectada'=>'parametro_sistema','id_registro_afectado'=>1,'detalle_cambio'=>json_encode(['antes'=>array_intersect_key($current,$values),'despues'=>$values],JSON_THROW_ON_ERROR),'ip_origen'=>'127.0.0.1']];
    $expected['sqlite_sequence']=[['name'=>'log_auditoria','seq'=>1]];
    check($after===$expected,'update exact full state, version +1, actor/before/after audit and sequence');
    check(array_intersect_key($after,$historical)===$historical,'HTTP save leaves historical token/expiry/frozen receipt/approved report intact');
    $reject($update,'director',409,'Los parámetros cambiaron. Recargá la página antes de guardar.');
    $noop=array_replace($update,['version'=>'2','tarifa_hora'=>'123.40']);
    $before=state($db);check($request($noop)===[303,'','/configuracion']&&state($db)===$before,'normalized no-op preserves version/audit/counters');
    $legacy=array_replace($noop,$base,['version'=>'2','vacante_horas'=>'120','disponibilidad_horas'=>'24','manana_inicio'=>'08:00','manana_fin'=>'12:00','tarde_inicio'=>'12:00','tarde_fin'=>'18:00','faltas_limite'=>'4','tarifa_hora'=>'123.40']);
    foreach(['paginacion_filas','ia_modelo','ia_timeout_segundos','kiosco_token_dias','alerta_seguro_dias','comedor_corte_turno_hora'] as $key) unset($legacy[$key]);
    check($request($legacy)===[303,'','/configuracion']&&state($db)===$before,'legacy omitted extension fields preserve saved values');
    $db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'fixture audit failure'); END");
    $reject(array_replace($noop,['vacante_horas'=>'121']),'director',503,'Fixture persistence failure.');
    $db->exec('DROP TRIGGER fail_audit');
    // Only safe read-only consumer here: no exhausted kiosk/AI runners or transport calls.
    require $root . '/models/VacancyReservations.php';
    $reservations=new VacancyReservations($db,new DateTimeImmutable('2026-01-03 23:59:59'));
    check($reservations->hours()===120,'vacancy consumer reads updated 120 hours');
    $db->beginTransaction();$offers=$reservations->offers(1);$db->rollBack();
    check(count($offers)===1 && $offers[0]['fecha_hora_vencimiento']==='2026-01-04 00:00:00','explicit historical vacancy expiry preserved by consumer');
    foreach([
        ['vacante_horas'=>'1','disponibilidad_horas'=>'1','faltas_limite'=>'1','tarifa_hora'=>'0.01','paginacion_filas'=>'5','ia_timeout_segundos'=>'1','kiosco_token_dias'=>'1','alerta_seguro_dias'=>'1','comedor_corte_turno_hora'=>'00:00','ia_modelo'=>'a'],
        ['vacante_horas'=>'9999','disponibilidad_horas'=>'9999','faltas_limite'=>'9999','tarifa_hora'=>'99999999.99','paginacion_filas'=>'100','ia_timeout_segundos'=>'300','kiosco_token_dias'=>'365','alerta_seguro_dias'=>'365','comedor_corte_turno_hora'=>'23:59','ia_modelo'=>str_repeat('a',100)]
    ] as $bounds) {
        $input=array_replace($base,$bounds,['version'=>(string)$model->current()['version']]);
        $validated=ParametroSistema::validate($input);
        check($request($input)===[303,'','/configuracion'] && array_intersect_key($model->current(),$bounds)===array_intersect_key($validated,$bounds),'public boundary accepted');
    }
    stopOwnedServer();
    check(file_get_contents($owned . '/stdout.log')==='' && !preg_match('/PHP (?:Warning|Fatal|Deprecated|Notice|Parse)|Uncaught/',file_get_contents($owned . '/stderr.log')),'server stdout empty; stderr transport only, no PHP diagnostics');
    echo "CHECKS: $count\nFAILURES: 0\n";
} catch(Throwable $e) { fwrite(STDERR,$e->getMessage() . "\n"); $exitCode=1; }
finally {
    stopOwnedServer();
    unset($model,$reservations,$reject,$request); $db=null;
    if(is_dir($owned)) {
        foreach(glob($owned . '/sessions/*')?:[] as $file) unlink($file);
        if(is_dir($owned . '/sessions')) rmdir($owned . '/sessions');
        foreach(glob($owned . '/*')?:[] as $file) unlink($file);
        rmdir($owned);
    }
    $probe=$address!==null ? @stream_socket_client('tcp://' . $address,$errno,$error,0.2) : false;
    $closed=$probe===false;
    if(is_resource($probe)) fclose($probe);
    clearstatcache(true,$owned);
    $removed=!is_dir($owned);
    echo 'CLEANUP_PROCESS_GONE: ' . ($processGone?'yes':'no') . "\n";
    echo 'CLEANUP_SOCKET_CLOSED: ' . ($closed?'yes':'no') . "\n";
    echo 'CLEANUP_TEMP_REMOVED: ' . ($removed?'yes':'no') . "\n";
    if(!$processGone || !$closed || !$removed) { fwrite(STDERR,"Owned cleanup failed.\n"); $exitCode=1; }
}
exit($exitCode);

function stopOwnedServer(): void {
    global $process,$processGone;
    if(!is_resource($process)) return;
    if(proc_get_status($process)['running']) proc_terminate($process);
    for($i=0;$i<100;$i++) {
        if(!proc_get_status($process)['running']) break;
        usleep(10000);
    }
    $processGone=!proc_get_status($process)['running'];
    if(!$processGone) { proc_terminate($process,9); usleep(50000); $processGone=!proc_get_status($process)['running']; }
    proc_close($process); $process=null;
}
