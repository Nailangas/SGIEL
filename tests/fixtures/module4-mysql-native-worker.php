<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/lib/Seed/NativeMysqlFactory.php';

/** A capability is generated inside a fresh owned tree, not accepted from CLI/HTTP. */
function m4Connection(array $cap): PDO
{
    $root = $cap['root'];
    if (is_link($root) || is_link($root . '/owner') ||
        !hash_equals($cap['token'], (string)file_get_contents($root . '/owner')) ||
        !preg_match('/^[1-9][0-9]*$/D', trim((string)file_get_contents($root . '/owned.pid'))) ||
        (int)file_get_contents($root . '/owned.pid') !== $cap['pid'] || $cap['port'] === 3306) {
        throw new RuntimeException('owned capability mismatch');
    }
    $db = new PDO('mysql:host=127.0.0.1;port=' . $cap['port'] . ';charset=utf8mb4', 'root', '',
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>1]);
    NativeMysqlFactory::identity($db->query('SELECT @@datadir AS dir,@@port AS port,VERSION() AS version,@@pid_file AS pid,@@server_id AS server')->fetch(PDO::FETCH_ASSOC), $cap['port'], $root, $cap['server']);
    $db->exec('USE module4_fixture');
    // MySQL caches information_schema table statistics for 24h by default.
    // Counters in the public observer must reflect the live InnoDB allocator.
    $db->exec('SET SESSION information_schema_stats_expiry=0');
    return $db;
}
function m4State(PDO $db): array
{
    $state = [];
    foreach (['rol','usuario','personal_voluntario','jornada','dispositivo_fichaje','log_auditoria'] as $table) {
        $state[$table] = $db->query("SELECT * FROM `$table` ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
        // Unlike SQLite sequence, MySQL reservations need not roll back. Observe them, don't reset them.
        $state['counters'][$table] = $db->query("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema='module4_fixture' AND table_name='$table'")->fetchColumn();
    }
    return $state;
}
function m4Port(): int
{
    $s = stream_socket_server('tcp://127.0.0.1:0');
    if (!$s) throw new RuntimeException('loopback allocation');
    $port = (int)substr(strrchr(stream_socket_get_name($s, false), ':'), 1);
    fclose($s);
    if ($port < 1024 || $port === 3306) throw new RuntimeException('forbidden port');
    return $port;
}
function m4Request(string $method, string $path, array $data = []): array
{
    global $m4HttpPort, $m4Cookies;
    $headers = [];
    $cookie = [];
    foreach ($m4Cookies as $key=>$value) $cookie[] = "$key=$value";
    $ch = curl_init("http://127.0.0.1:$m4HttpPort$path");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,
        CURLOPT_POSTFIELDS=>$method === 'POST' ? http_build_query($data) : null,
        CURLOPT_HTTPHEADER=>['Cookie: ' . implode('; ', $cookie)],CURLOPT_TIMEOUT=>5,
        CURLOPT_HEADERFUNCTION=>static function ($ch, string $line) use (&$headers): int { $headers[] = trim($line); return strlen($line); }]);
    $body = curl_exec($ch);
    if ($body === false) throw new RuntimeException('HTTP transport');
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    unset($ch);
    $location = null;
    foreach ($headers as $header) {
        if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $header, $m)) $m4Cookies[$m[1]] = $m[2];
        if (str_starts_with($header, 'Location: ')) $location = substr($header, 10);
    }
    return [$status,$body,$location];
}
function m4Snapshot(): array
{
    $r = m4Request('GET','/_fixture/state');
    if ($r[0] !== 200 || $r[2] !== null) throw new RuntimeException('public fixture observer');
    return json_decode($r[1], true, 512, JSON_THROW_ON_ERROR);
}
function m4Page(string $path): array
{
    $r = m4Request('GET',$path);
    check($r[0] === 200 && $r[2] === null, 'GET ' . $path . ' HTTP200 no redirect');
    return json_decode($r[1], true, 512, JSON_THROW_ON_ERROR);
}
function m4Login(string $actor): string
{
    global $m4Cookies;
    $m4Cookies = [];
    $page = m4Page('/login');
    $before = m4Snapshot();
    check(m4Request('POST','/login',['csrf'=>$page['csrf'],'username'=>$actor,'password'=>'synthetic-password']) === [303,'','/'], "$actor real login PRG");
    $after = m4Snapshot();
    $audit = array_pop($after['log_auditoria']);
    check((int)$audit['id_usuario'] === (int)array_values(array_filter($before['usuario'], static fn($u)=>$u['username'] === $actor))[0]['id_usuario']
        && $audit['accion'] === 'Inicio de Sesion' && $audit['tabla_afectada'] === 'usuario'
        && $audit['detalle_cambio'] === 'Evento de sesión web.' && $audit['ip_origen'] === '127.0.0.1', "$actor login audit");
    check((int)$audit['id_log'] === (int)$before['counters']['log_auditoria']
        && (int)$after['counters']['log_auditoria'] === (int)$before['counters']['log_auditoria']+1, "$actor login exact audit counter");
    $after['counters']['log_auditoria'] = $before['counters']['log_auditoria'];
    check($after === $before, "$actor login changes only audit row/counter");
    return m4Page('/login')['csrf'];
}
function m4Rejected(string $path, array $data, array $response, string $label): void
{
    $before = m4Snapshot();
    check(m4Request('POST',$path,$data) === $response, "$label exact HTTP status body redirect");
    check(m4Snapshot() === $before, "$label all rows audit counters unchanged");
}
function module4NativeAcceptance(): void
{
    global $m4HttpPort, $m4Cookies;
    if (PHP_OS_FAMILY !== 'Windows' || !extension_loaded('pdo_mysql') || !extension_loaded('curl') || !is_file(NativeMysqlFactory::BINARY) || is_link(NativeMysqlFactory::BINARY)) throw new RuntimeException('native prerequisites unavailable');
    $env = NativeMysqlFactory::environment(static fn($k)=>getenv($k));
    $root = str_replace('\\','/',sys_get_temp_dir()) . '/sgiel-m4-native-' . bin2hex(random_bytes(12));
    $token = bin2hex(random_bytes(24));
    $server = $http = $init = null; $db = null; $identitySafe = true; $pid = 0;
    if (!mkdir($root,0700)) throw new RuntimeException('owned root');
    echo "OWNED_TEMP $root\n";
    file_put_contents($root . '/owner',$token);
    try {
        foreach (['data','tmp','sessions'] as $dir) mkdir($root . '/' . $dir,0700);
        $spawn = static function (array $command, string $label) use ($root,$env) {
            $p = proc_open($command,[['pipe','r'],['file',$root . '/' . $label . '.out','w'],['file',$root . '/' . $label . '.err','w']],$pipes,$root,$env,['bypass_shell'=>true]);
            if (!is_resource($p)) throw new RuntimeException('owned spawn');
            fclose($pipes[0]); return $p;
        };
        $init = $spawn(NativeMysqlFactory::command($root,['--initialize-insecure']),'init');
        $deadline = microtime(true)+90;
        do { $s = proc_get_status($init); if (!$s['running']) break; usleep(50000); } while (microtime(true)<$deadline);
        check(!$s['running'] && $s['exitcode'] === 0,'owned initialization exit0');
        proc_close($init); $init = null;
        $cap = ['root'=>$root,'token'=>$token,'port'=>m4Port(),'server'=>random_int(100000,2000000000)];
        $server = $spawn(NativeMysqlFactory::serverCommand($root,['--bind-address=127.0.0.1','--port=' . $cap['port'],'--mysqlx=OFF','--server-id=' . $cap['server'],'--pid-file=' . $root . '/owned.pid','--log-error=' . $root . '/server.log']),'mysql');
        $cap['pid'] = $pid = proc_get_status($server)['pid'];
        $deadline = microtime(true)+90;
        do {
            if (!proc_get_status($server)['running']) throw new RuntimeException('owned startup exited');
            if (is_file($root . '/owned.pid')) {
                if ((int)file_get_contents($root . '/owned.pid') !== $pid) { $identitySafe = false; throw new RuntimeException('owned PID mismatch'); }
                try {
                    $db = new PDO('mysql:host=127.0.0.1;port=' . $cap['port'] . ';charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_TIMEOUT=>1]);
                    break;
                } catch (PDOException) {}
            }
            usleep(50000);
        } while (microtime(true)<$deadline);
        if (!$db) throw new RuntimeException('owned startup timeout');
        NativeMysqlFactory::identity($db->query('SELECT @@datadir AS dir,@@port AS port,VERSION() AS version,@@pid_file AS pid,@@server_id AS server')->fetch(PDO::FETCH_ASSOC),$cap['port'],$root,$cap['server']);
        check(proc_get_status($server)['running'] && (int)file_get_contents($root . '/owned.pid') === $pid,'owned MySQL8.4.3 datadir port pid server identity before DDL');
        $db->exec('CREATE DATABASE module4_fixture CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci');
        $db = m4Connection($cap);
        // Exact canonical table DDL, dependency ordered. No migration application or dump data.
        $schema = (string)file_get_contents(dirname(__DIR__,2) . '/database/schema.sql');
        foreach (['rol','usuario','personal_voluntario','jornada','dispositivo_fichaje','log_auditoria'] as $table) {
            if (!preg_match('/CREATE TABLE `' . $table . '` \(.*?\) ENGINE=InnoDB[^;]*;/s',$schema,$m)) throw new RuntimeException('canonical table unavailable');
            $db->exec($m[0]);
        }
        $db->exec("INSERT INTO rol (id_rol,nombre_rol,descripcion) VALUES (1,'SuperAdmin','Synthetic'),(2,'Personal Pedagogico','Synthetic')");
        $q = $db->prepare('INSERT INTO usuario (id_usuario,id_rol,username,email,password_hash,activo) VALUES (?,?,?,?,?,?)');
        foreach ([1=>'director',2=>'inactive-director',3=>'not-director',4=>'unlinked',5=>'inactive-account',6=>'wrong-role'] as $id=>$name) $q->execute([$id,$id===6?2:1,$name,$name.'@example.invalid',password_hash('synthetic-password',PASSWORD_DEFAULT),$id===5?0:1]);
        $q = $db->prepare('INSERT INTO personal_voluntario (id_voluntario,id_usuario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,activo) VALUES (?,?,?,?,?,?,?,?,?)');
        foreach ([[1,1,'Directora',1],[2,2,'Directora',0],[3,3,'Cocina y Comedor',1],[6,6,'Directora',1]] as [$id,$user,$role,$active]) $q->execute([$id,$user,(string)(10000000+$id),'Actor','Synthetic','000',$role,'',$active]);
        foreach ([10=>'Punch',11=>'Complete',12=>'Annul',13=>'Rollback',14=>'Bang!Literal',15=>'Percent%Literal',16=>'Under_Literal',17=>'BangXLiteral'] as $id=>$name) $q->execute([$id,null,(string)(10000000+$id),$name,'Synthetic','000','Cocina y Comedor',password_hash('4826',PASSWORD_DEFAULT),1]);
        foreach (range(11,17) as $id) $db->exec("INSERT INTO jornada (id_jornada,id_voluntario,fecha,hora_entrada,estado_jornada) VALUES ($id,$id,'2030-01-15','08:00:00','Inconclusa')");
        $db->prepare('INSERT INTO dispositivo_fichaje (id_usuario,token_hash,vence_en) VALUES (1,?,?)')->execute([hash('sha256',str_repeat('c',64)),time()+3600]);
        file_put_contents($root . '/capability.json',json_encode($cap,JSON_THROW_ON_ERROR));
        file_put_contents($root . '/clock','08:00:00');
        $bootstrap = (string)file_get_contents(dirname(__DIR__,2) . '/config/bootstrap.php');
        $start = strpos($bootstrap,'function escape('); $end = strpos($bootstrap,'function currentUser(');
        if ($start === false || $end === false) throw new RuntimeException('public helper boundaries');
        file_put_contents($root . '/helpers.php',"<?php\n" . substr($bootstrap,$start,$end-$start));
        $m4HttpPort = m4Port(); $m4Cookies = [];
        $http = $spawn([PHP_BINARY,'-d','session.save_path=' . $root . '/sessions','-d','display_errors=0','-S','127.0.0.1:' . $m4HttpPort,__DIR__ . '/module4-mysql-router.php'],'http');
        $ready = false;
        for ($i=0;$i<100;++$i) { $s = @fsockopen('127.0.0.1',$m4HttpPort,$errno,$error,0.05); if ($s) { fclose($s); $ready=true; break; } usleep(20000); }
        check($ready,'owned loopback HTTP ready');
        m4Rejected('/jornadas/regularizar',[],[303,'','/login'],'guest');
        m4Rejected('/fichaje',['dni'=>'10000010','pin'=>'4826'],[403,'Terminal no habilitada.',null],'unenrolled terminal');
        $m4Cookies['SGIEL_KIOSK'] = str_repeat('c',64);
        m4Rejected('/fichaje',['dni'=>'10000010','pin'=>'0000'],[409,'Credenciales de fichaje incorrectas.',null],'wrong PIN');
        $before = m4Snapshot();
        check(m4Request('POST','/fichaje',['dni'=>'10000010','pin'=>'4826']) === [303,'','/fichaje'],'entry PRG');
        $after = m4Snapshot(); $expected = $before;
        $new = end($after['jornada']);
        $expected['jornada'][] = ['id_jornada'=>$new['id_jornada'],'id_voluntario'=>10,'fecha'=>'2030-01-15','hora_entrada'=>'08:00:00','hora_salida'=>null,'horas_trabajadas'=>'0.00','estado_jornada'=>'Abierta','justificacion_directora'=>null];
        $expected['counters']['jornada'] = $after['counters']['jornada'];
        $entryAudit = array_pop($after['log_auditoria']);
        check($entryAudit['id_usuario'] === null && ($entryAudit['accion'] ?? '') === 'Fichaje Entrada' && ($entryAudit['tabla_afectada'] ?? '') === 'jornada'
            && (int)($entryAudit['id_registro_afectado'] ?? 0) === (int)$new['id_jornada'] && ($entryAudit['ip_origen'] ?? '') === '127.0.0.1'
            && (int)($entryAudit['id_log'] ?? 0) === (int)$before['counters']['log_auditoria']
            && json_decode((string)$entryAudit['detalle_cambio'], true) === ['id_voluntario'=>10,'colaborador'=>'Synthetic, Punch','fecha'=>'2030-01-15','hora_entrada'=>'08:00:00'], 'entry exact audit row');
        $expected['counters']['log_auditoria'] = (int)$before['counters']['log_auditoria'] + 1;
        check($after === $expected && (int)$new['id_jornada'] === (int)$before['counters']['jornada'] && (int)$after['counters']['jornada'] === (int)$before['counters']['jornada']+1,'entry exact rows/counter and audit');
        $after['log_auditoria'][] = $entryAudit;
        check(m4Page('/fichaje')['data'] === ['message'=>['tipo'=>'ENTRADA','nombre'=>'Synthetic, Punch','hora'=>'08:00','mensaje'=>'¡Hola Punch! Entrada registrada a las 08:00 hs.'],'error'=>null,'terminalEnabled'=>false],'entry exact confirmation');
        m4Rejected('/fichaje',['dni'=>'10000010','pin'=>'4826'],[409,'La hora de salida debe ser posterior a la hora de entrada.',null],'duplicate same instant');
        file_put_contents($root . '/clock','12:30:00');
        check(m4Request('POST','/fichaje',['dni'=>'10000010','pin'=>'4826']) === [303,'','/fichaje'],'exit PRG');
        $exitAfter = m4Snapshot();
        $expected = $after; $index = array_key_last($expected['jornada']);
        $expected['jornada'][$index] = array_replace($expected['jornada'][$index],['hora_salida'=>'12:30:00','horas_trabajadas'=>'4.50','estado_jornada'=>'Cerrada']);
        $exitAudit = array_pop($exitAfter['log_auditoria']);
        check($exitAudit['id_usuario'] === null && ($exitAudit['accion'] ?? '') === 'Fichaje Salida' && ($exitAudit['tabla_afectada'] ?? '') === 'jornada'
            && (int)($exitAudit['id_registro_afectado'] ?? 0) === (int)$new['id_jornada'] && ($exitAudit['ip_origen'] ?? '') === '127.0.0.1'
            && (int)($exitAudit['id_log'] ?? 0) === (int)$after['counters']['log_auditoria']
            && json_decode((string)$exitAudit['detalle_cambio'], true) == ['id_voluntario'=>10,'colaborador'=>'Synthetic, Punch','fecha'=>'2030-01-15','hora_entrada'=>'08:00:00','hora_salida'=>'12:30:00','horas_trabajadas'=>4.5], 'exit exact audit row');
        $expected['counters']['log_auditoria'] = (int)$after['counters']['log_auditoria'] + 1;
        check($exitAfter === $expected,'exit exact rows/counter and audit');
        check(m4Page('/fichaje')['data'] === ['message'=>['tipo'=>'SALIDA','nombre'=>'Synthetic, Punch','hora'=>'12:30','horas_trabajadas'=>4.5,'mensaje'=>'¡Hasta luego Punch! Salida registrada a las 12:30 hs. Horas computadas: 4.5 hs.'],'error'=>null,'terminalEnabled'=>false],'exit exact confirmation');
        m4Rejected('/fichaje',['dni'=>'10000010','pin'=>'4826'],[409,'Su jornada ya está cerrada.',null],'Cerrada reopen');
        foreach (['inactive-director','not-director','unlinked','wrong-role'] as $actor) {
            $csrf = m4Login($actor);
            foreach (['12:30',''] as $time) m4Rejected('/jornadas/regularizar',['csrf'=>$csrf,'id_jornada'=>11,'hora_salida'=>$time,'justificacion'=>'Synthetic'],[403,$actor==='wrong-role'?'Acceso denegado.':'Solo la Directora activa puede regularizar jornadas.',null],"$actor complete/annul");
        }
        $m4Cookies = []; $page = m4Page('/login'); $before = m4Snapshot();
        $r = m4Request('POST','/login',['csrf'=>$page['csrf'],'username'=>'inactive-account','password'=>'synthetic-password']);
        check($r[0]===422 && $r[2]===null && json_decode($r[1],true)['data']['error']==='Credenciales inválidas.' && m4Snapshot()===$before,'inactive account login422 unchanged');
        $csrf = m4Login('director');
        m4Rejected('/jornadas/regularizar',['csrf'=>'bad','id_jornada'=>11],[403,'Solicitud inválida.',null],'CSRF');
        foreach ([11=>'12:30',12=>''] as $id=>$time) {
            $before = m4Snapshot();
            check(m4Request('POST','/jornadas/regularizar',['csrf'=>$csrf,'id_jornada'=>$id,'hora_salida'=>$time,'justificacion'=>'Synthetic adjustment']) === [303,'','/jornadas/inconclusas'],"regularize $id PRG");
            $page = m4Page('/jornadas/inconclusas');
            check($page['data']['success']==='Jornada regularizada correctamente.' && $page['data']['error']==='',"regularize $id exact flash");
            $after = m4Snapshot(); $expected = $before;
            foreach ($expected['jornada'] as &$row) if ((int)$row['id_jornada']===$id) $row = array_replace($row,['hora_salida'=>$time===''?null:'12:30:00','horas_trabajadas'=>$time===''?'0.00':'4.50','estado_jornada'=>$time===''?'Anulada':'Regularizada','justificacion_directora'=>'Synthetic adjustment']);
            unset($row);
            $audit = array_pop($after['log_auditoria']);
            check((int)$audit['id_usuario']===1 && $audit['accion']==='Regularizar Jornada' && $audit['tabla_afectada']==='jornada' && (int)$audit['id_registro_afectado']===$id && $audit['ip_origen']==='127.0.0.1'
                && (int)$audit['id_log']===(int)$before['counters']['log_auditoria'] && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$audit['fecha_hora'])===1
                && json_decode($audit['detalle_cambio'],true)===['id_voluntario'=>$id,'fecha'=>'2030-01-15','hora_entrada'=>'08:00:00','hora_salida'=>$time===''?null:'12:30:00','horas_computadas'=>$time===''?0:4.5,'justificacion'=>'Synthetic adjustment'],"regularize $id exact audit");
            $expected['counters']['log_auditoria'] = $before['counters']['log_auditoria']+1;
            check($after===$expected,"regularize $id exact full state and counters");
            $m4Cookies['SGIEL_KIOSK']=str_repeat('c',64);
            m4Rejected('/fichaje',['dni'=>(string)(10000000+$id),'pin'=>'4826'],[409,'Su jornada ya está cerrada.',null],($time===''?'Anulada':'Regularizada')." $id reopen");
        }
        $db->exec("CREATE TRIGGER module4_audit_failure BEFORE INSERT ON log_auditoria FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic audit failure'");
        m4Rejected('/jornadas/regularizar',['csrf'=>$csrf,'id_jornada'=>13,'hora_salida'=>'12:30','justificacion'=>'Synthetic rollback'],[503,'Servicio temporalmente no disponible. Intentá nuevamente más tarde.',null],'audit failure rollback');
        $db->exec('DROP TRIGGER module4_audit_failure');
        $before = m4Snapshot();
        foreach (['!'=>[14],'%'=>[15],'_'=>[16],'10000013'=>[13],'Synthetic'=>[13,14,15,16,17],''=>[13,14,15,16,17]] as $query=>$ids) {
            $page = m4Page('/jornadas/inconclusas?q=' . rawurlencode((string)$query));
            check(array_map('intval',array_column($page['data']['inconclusas'],'id_jornada'))===$ids && $page['data']['search']===(string)$query && m4Snapshot()===$before,'literal search ' . json_encode($query) . ' exact IDs unchanged');
        }
        check(m4Request('GET','/jornadas/inconclusas?q[]=bad')===[400,'Búsqueda inválida.',null] && m4Snapshot()===$before,'non-scalar search400 unchanged');
        check(!preg_match('/PHP (?:Warning|Fatal|Deprecated|Notice)/',(string)file_get_contents($root . '/http.err')),'HTTP no PHP diagnostics');
    } finally {
        $stopped = true;
        foreach ([$http,$init] as $p) if (is_resource($p)) {
            $s = proc_get_status($p); if ($s['running']) proc_terminate($p);
            $deadline = microtime(true)+5;
            do { $s = proc_get_status($p); if (!$s['running']) break; usleep(50000); } while (microtime(true)<$deadline);
            $stopped = $stopped && !$s['running']; if (!$s['running']) proc_close($p);
        }
        if (is_resource($server)) {
            $s = proc_get_status($server);
            if ($s['running']) {
                if ((int)@file_get_contents($root . '/owned.pid') !== $pid) $identitySafe = false;
                if ($db && $identitySafe) { try { $db->exec('SHUTDOWN'); } catch (Throwable) {} }
                $deadline = microtime(true)+10;
                do { $s = proc_get_status($server); if (!$s['running']) break; usleep(50000); } while (microtime(true)<$deadline);
                if ($s['running'] && $s['pid']===$pid) proc_terminate($server);
                $deadline = microtime(true)+5;
                do { $s = proc_get_status($server); if (!$s['running']) break; usleep(50000); } while (microtime(true)<$deadline);
            }
            $stopped = $stopped && !$s['running']; if (!$s['running']) proc_close($server);
        }
        $db = null;
        echo 'OWNED_PROCESS_TREE_STOPPED ' . ($stopped && $identitySafe?'yes':'no') . "\n";
        if (!$stopped || !$identitySafe || is_link($root) || is_link($root . '/owner') || !hash_equals($token,(string)file_get_contents($root . '/owner'))) throw new RuntimeException('owned cleanup unproven; retained ' . $root);
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) if ($item->isLink() || !str_starts_with($item->getRealPath(),realpath($root) . DIRECTORY_SEPARATOR)) throw new RuntimeException('cleanup path guard; retained ' . $root);
        foreach ($items as $item) {
            if (str_replace('\\','/',$item->getPathname())===$root . '/owner') continue;
            if (!($item->isDir()?rmdir($item->getPathname()):unlink($item->getPathname()))) throw new RuntimeException('cleanup residual ' . $root);
        }
        unlink($root . '/owner');
        if (!rmdir($root)) { file_put_contents($root . '/owner',$token); throw new RuntimeException('cleanup residual ' . $root); }
        echo "OWNED_STORAGE_REMOVED yes\n";
    }
}
