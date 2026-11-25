<?php
declare(strict_types=1);
// Run: php tests/module4-jornadas-contract.php. Synthetic SQLite + loopback HTTP only.
// No DB bootstrap, UI01 execution, private files, browser or production configuration.
$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/sgiel-module4-' . bin2hex(random_bytes(6));
$server = null; $pipes = []; $db = null; $checks = 0; $exit = 0; $cookies = [];
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    $checks++; echo "PASS $label\n";
}
function request(string $method, string $path, array $data = []): array
{
    global $port, $cookies;
    $headers = []; $cookie = [];
    foreach ($cookies as $key => $value) $cookie[] = "$key=$value";
    $ch = curl_init("http://127.0.0.1:$port/$path");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_POSTFIELDS => $method === 'POST' ? http_build_query($data) : null,
        CURLOPT_HTTPHEADER => ['Cookie: ' . implode('; ', $cookie)], CURLOPT_TIMEOUT => 5,
        CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$headers): int {
            $headers[] = trim($line); return strlen($line);
        }]);
    try {
        $body = curl_exec($ch);
        if ($body === false) throw new RuntimeException('HTTP request failed');
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    } finally { unset($ch); }
    $location = null;
    foreach ($headers as $header) {
        if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $header, $m)) $cookies[$m[1]] = $m[2];
        if (str_starts_with($header, 'Location: ')) $location = substr($header, 10);
    }
    return [$status, $body, $location];
}
function snapshot(string $scenario = 'main'): array
{
    $response = request('GET', "$scenario/snapshot");
    if ($response[0] !== 200) throw new RuntimeException('Snapshot unavailable');
    return json_decode($response[1], true, 512, JSON_THROW_ON_ERROR);
}
function login(string $name): string
{
    global $cookies;
    $cookies = [];
    $page = json_decode(request('GET', 'main/login')[1], true, 512, JSON_THROW_ON_ERROR);
    $response = request('POST', 'main/login', ['csrf' => $page['csrf'], 'username' => $name, 'password' => 'fixture-password']);
    check($response === [303, '', '/'], "$name authenticated using real login");
    $page = json_decode(request('GET', 'main/login')[1], true, 512, JSON_THROW_ON_ERROR);
    return $page['csrf'];
}
function reject(array $data, string $message, int $status = 303, string $scenario = 'main'): void
{
    $before = snapshot($scenario);
    $response = request('POST', "$scenario/jornadas/regularizar", $data);
    check($response === [$status, $status === 303 ? '' : $message, $status === 303 ? '/jornadas/inconclusas' : null], "rejection response $message");
    if ($status === 303) {
        $page = json_decode(request('GET', "$scenario/jornadas/inconclusas")[1], true, 512, JSON_THROW_ON_ERROR);
        check($page['data']['error'] === $message && $page['data']['success'] === '', "exact flash $message");
    }
    check(snapshot($scenario) === $before, "rejection preserves all rows audit counters $message");
}
function removeOwned(string $dir): void
{
    foreach (scandir($dir) as $name) {
        if ($name === '.' || $name === '..') continue;
        $file = $dir . '/' . $name;
        if (is_dir($file)) removeOwned($file); else unlink($file);
    }
    rmdir($dir);
}
try {
    if (!mkdir($tmp, 0700)) throw new RuntimeException('Cannot create isolated fixture');
    mkdir($tmp . '/sessions', 0700);
    copy(__DIR__ . '/fixtures/module4-jornadas-router.php', $tmp . '/router.php');
    if ($directorAuthorization ?? false) {
        copy(__DIR__ . '/fixtures/module4-jornadas-router.php', $tmp . '/base-router.php');
        copy(__DIR__ . '/fixtures/module4-director-router.php', $tmp . '/router.php');
    }
    file_put_contents($tmp . '/root.php', '<?php return ' . var_export($root, true) . ';');
    // Reuse production helpers without executing bootstrap requires or its DB configuration.
    $bootstrap = file_get_contents($root . '/config/bootstrap.php');
    $start = strpos($bootstrap, 'function escape('); $end = strpos($bootstrap, 'function currentUser(');
    if ($start === false || $end === false) throw new RuntimeException('Public helper boundaries missing');
    file_put_contents($tmp . '/helpers.php', "<?php\n" . substr($bootstrap, $start, $end - $start));
    $db = new PDO('sqlite:' . $tmp . '/main.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    // Reuse existing public fixture creation, adding justification and observable counters.
    $sql = file_get_contents(__DIR__ . '/kiosk-fixture.sql');
    $sql = str_replace('id_jornada INTEGER PRIMARY KEY', 'id_jornada INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
    $sql = str_replace('id_log INTEGER PRIMARY KEY', 'id_log INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
    $db->exec($sql);
    $db->exec('ALTER TABLE jornada ADD COLUMN justificacion_directora TEXT');
    $insert = $db->prepare('INSERT INTO usuario VALUES (?, ?, ?, ?, ?)');
    foreach ([[1,1,'directora',1],[2,2,'superadmin',1],[3,3,'auxiliar',1],[4,2,'inactive',0]] as [$id,$role,$name,$active]) {
        $insert->execute([$id, $role, $name, password_hash('fixture-password', PASSWORD_DEFAULT), $active]);
    }
    // Canonical CU15 actor: active operational Directora AND active SuperAdmin account.
    // Previous MVP user2 was linked to an inactive Directora: align fixture, never weaken guard.
    $db->exec('UPDATE personal_voluntario SET activo=1 WHERE id_voluntario=2');
    if ($directorAuthorization ?? false) {
        $db->exec("UPDATE personal_voluntario SET funcion_operativa='Directora' WHERE id_voluntario=3");
        $insert = $db->prepare('INSERT INTO usuario VALUES (?,2,?,?,1)');
        foreach ([5=>'inactive-director',6=>'not-director',7=>'unlinked'] as $id=>$name) {
            $insert->execute([$id,$name,password_hash('fixture-password',PASSWORD_DEFAULT)]);
        }
        $db->exec("INSERT INTO personal_voluntario VALUES
            (20,5,'Directora',0,'D','Inactiva','100020',''),
            (21,6,'Cocina',1,'C','Activa','100021','')");
    }
    $insert = $db->prepare('INSERT INTO personal_voluntario VALUES (10,NULL,?,1,?,?,?,?)');
    $insert->execute(['Cocina', 'Prueba', 'Voluntaria', '00100010', password_hash('4826', PASSWORD_DEFAULT)]);
    $db->exec("INSERT INTO jornada VALUES (1,10,'2026-11-16','08:00:00',NULL,'Inconclusa',NULL,NULL),
        (2,10,'2026-11-16','08:00:00','12:00:00','Cerrada',4,NULL),
        (3,10,'2026-11-16','08:00:00',NULL,'Inconclusa',NULL,NULL)");
    $db->prepare('INSERT INTO dispositivo_fichaje VALUES (1,1,?,?,NULL)')->execute([hash('sha256', str_repeat('c',64)), time()+3600]);
    $insert = null; $db = null;
    foreach (['rollback','entry','exit','regularized'] as $scenario) {
        copy($tmp . '/main.sqlite', $tmp . '/' . $scenario . '.sqlite');
        $db = new PDO('sqlite:' . $tmp . '/' . $scenario . '.sqlite');
        if ($scenario === 'regularized') $db->exec("UPDATE jornada SET estado_jornada='Regularizada',hora_salida='12:30:00',horas_trabajadas=4.5 WHERE id_jornada=3");
        elseif ($scenario === 'rollback') $db->exec("CREATE TRIGGER reject_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'synthetic audit failure'); END");
        else {
            $db->exec('DELETE FROM jornada');
            if ($scenario === 'exit') $db->exec("INSERT INTO jornada VALUES (4,10,'2026-11-16','08:00:00',NULL,'Abierta',NULL,NULL)");
        }
        $db = null;
    }
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    if (!$socket) throw new RuntimeException('No loopback port');
    $port = (int)substr(strrchr(stream_socket_get_name($socket, false), ':'), 1); fclose($socket);
    $server = proc_open([PHP_BINARY, '-d', 'session.save_path=' . $tmp . '/sessions', '-S', '127.0.0.1:' . $port, $tmp . '/router.php'],
        [0=>['pipe','r'],1=>['file',$tmp . '/server.out','a'],2=>['file',$tmp . '/server.err','a']], $pipes, $tmp);
    if (!is_resource($server)) throw new RuntimeException('Server unavailable');
    $ready = false;
    for ($i=0; $i<100; $i++) {
        $s = @fsockopen('127.0.0.1', $port, $errno, $error, 0.05);
        if ($s) { fclose($s); $ready = true; break; }
        usleep(20000);
    }
    if (!$ready) throw new RuntimeException('Server startup timeout');
    $before = snapshot();
    check(request('POST', 'main/jornadas/regularizar') === [303, '', '/login'] && snapshot() === $before, 'guest denied without effects');
    $csrf = login('auxiliar');
    reject(['csrf'=>$csrf,'id_jornada'=>1], 'Acceso denegado.', 403);
    if ($directorAuthorization ?? false) {
        foreach (['inactive-director','not-director','unlinked'] as $actor) {
            $csrf = login($actor);
            foreach (['12:30',''] as $time) reject(['csrf'=>$csrf,'id_jornada'=>1,'hora_salida'=>$time,'justificacion'=>'Ajuste'],
                'Solo la Directora activa puede regularizar jornadas.',403);
        }
        // Active operational Directora still needs the SuperAdmin route role.
        $csrf = login('auxiliar');
        reject(['csrf'=>$csrf,'id_jornada'=>1,'hora_salida'=>'12:30','justificacion'=>'Ajuste'],'Acceso denegado.',403);
    }
    $csrf = login('superadmin'); // Active operational Directora aligned to canonical CU15.
    reject(['csrf'=>'bad','id_jornada'=>1], 'Solicitud inválida.', 403);
    reject(['csrf'=>$csrf,'id_jornada'=>'bad'], 'Datos incompletos.', 400);
    $data = ['csrf'=>$csrf,'id_jornada'=>1,'hora_salida'=>'12:30','justificacion'=>'Ajuste'];
    foreach ([''=> 'La justificación directiva es obligatoria y de hasta 255 caracteres.',
        str_repeat('á',256)=>'La justificación directiva es obligatoria y de hasta 255 caracteres.'] as $reason=>$message) {
        reject(array_replace($data, ['justificacion'=>(string)$reason]), $message);
    }
    foreach (['07:59','08:00','25:00'] as $time) {
        reject(array_replace($data, ['hora_salida'=>$time]), $time === '25:00' ? 'Hora de salida con formato inválido.' : 'La hora de salida real debe ser posterior a la hora de ingreso.');
    }
    reject(array_replace($data, ['id_jornada'=>999]), 'Jornada no encontrada.');
    reject(array_replace($data, ['id_jornada'=>2]), 'La jornada seleccionada no está en estado Inconclusa.');
    reject($data, 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.', 503, 'rollback');
    // Success expectations compare the full public snapshot; only explicit effects may differ.
    foreach ([1=>'12:30',3=>''] as $id=>$time) {
        $before = snapshot();
        $reason = $id === 1 ? str_repeat('á',255) : 'Anulación por error';
        $response = request('POST', 'main/jornadas/regularizar', array_replace($data, ['id_jornada'=>$id,'hora_salida'=>$time,'justificacion'=>$reason]));
        check($response === [303,'','/jornadas/inconclusas'], "regularize $id exact PRG");
        $page = json_decode(request('GET','main/jornadas/inconclusas')[1],true,512,JSON_THROW_ON_ERROR);
        check($page['data']['success'] === 'Jornada regularizada correctamente.' && $page['data']['error'] === '', "regularize $id exact confirmation");
        $after = snapshot(); $expected = $before; $index = $id-1;
        $expected['jornada'][$index]['hora_salida'] = $id === 1 ? '12:30:00' : null;
        $expected['jornada'][$index]['horas_trabajadas'] = $id === 1 ? 4.5 : 0;
        $expected['jornada'][$index]['estado_jornada'] = $id === 1 ? 'Regularizada' : 'Anulada';
        $expected['jornada'][$index]['justificacion_directora'] = $reason;
        $audit = array_pop($after['log_auditoria']);
        check($audit['id_usuario'] === 2 && $audit['accion'] === 'Regularizar Jornada'
            && $audit['tabla_afectada'] === 'jornada' && $audit['id_registro_afectado'] === $id
            && $audit['ip_origen'] === '127.0.0.1' && $audit['id_log'] === count($before['log_auditoria'])+1
            && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$audit['fecha_hora']) === 1
            && json_decode($audit['detalle_cambio'],true) === ['id_voluntario'=>10,'fecha'=>'2026-11-16','hora_entrada'=>'08:00:00',
                'hora_salida'=>$id === 1 ? '12:30:00' : null,'horas_computadas'=>$id === 1 ? 4.5 : 0,'justificacion'=>$reason], "regularize $id exact audit");
        foreach ($expected['sqlite_sequence'] as &$counter) if ($counter['name'] === 'log_auditoria') $counter['seq']++;
        unset($counter);
        check($after === $expected, "regularize $id exact state and unrelated rows preserved");
    }
    // Rejected login is rendered by the real controller, without persistence effects.
    $cookies = []; $before = snapshot();
    $page = json_decode(request('GET','main/login')[1],true);
    $denied = request('POST','main/login',['csrf'=>$page['csrf'],'username'=>'inactive','password'=>'fixture-password']);
    check($denied[0] === 422 && $denied[2] === null && json_decode($denied[1],true)['data']['error'] === 'Credenciales inválidas.'
        && snapshot() === $before, 'inactive account denied without effects');
    $cookies = [];
    $before = snapshot('entry');
    check(request('POST','entry/fichaje',['dni'=>'00100010','pin'=>'4826']) === [403,'Terminal no habilitada.',null]
        && snapshot('entry') === $before, 'unenrolled terminal denied without effects');
    $cookies = ['SGIEL_KIOSK'=>str_repeat('c',64)];
    foreach ([['dni'=>'00100010','pin'=>'0000',409,'Credenciales de fichaje incorrectas.'],
        ['dni'=>'bad','pin'=>'4826',422,'DNI o PIN con formato inválido.']] as $case) {
        [$status,$message] = [$case[0],$case[1]];
        $before = snapshot('entry');
        check(request('POST','entry/fichaje',['dni'=>$case['dni'],'pin'=>$case['pin']]) === [$status,$message,null]
            && snapshot('entry') === $before, 'invalid punch exact response and unchanged state ' . $status);
    }
    // All three finished representations must refuse reopening; newest row chosen by production.
    $before = snapshot('regularized');
    check(request('POST','regularized/fichaje',['dni'=>'00100010','pin'=>'4826']) === [409,'Su jornada ya está cerrada.',null]
        && snapshot('regularized') === $before, 'completed Regularizada refuses reopening without effects');
    $before = snapshot();
    check(request('POST','main/fichaje',['dni'=>'00100010','pin'=>'4826']) === [409,'Su jornada ya está cerrada.',null]
        && snapshot() === $before, 'annulled Anulada refuses reopening without effects');
    foreach (['entry','exit'] as $scenario) {
        $before = snapshot($scenario);
        check(request('POST',"$scenario/fichaje",['dni'=>'00100010','pin'=>'4826']) === [303,'','/fichaje'], "$scenario ordinary punch PRG");
        $after = snapshot($scenario); $snapshotAfter = $after; $expected = $before;
        if ($scenario === 'entry') {
            $expected['jornada'][] = ['id_jornada'=>4,'id_voluntario'=>10,'fecha'=>'2026-11-16','hora_entrada'=>'08:00:00',
                'hora_salida'=>null,'estado_jornada'=>'Abierta','horas_trabajadas'=>null,'justificacion_directora'=>null];
            foreach ($expected['sqlite_sequence'] as &$counter) if ($counter['name'] === 'jornada') $counter['seq'] = 4;
            unset($counter);
            $expectedPunchAction = 'Fichaje Entrada';
            $expectedPunchRecord = 4;
        } else {
            $expected['jornada'][0]['hora_salida'] = '12:30:00';
            $expected['jornada'][0]['estado_jornada'] = 'Cerrada';
            $expected['jornada'][0]['horas_trabajadas'] = 4.5;
            $expectedPunchAction = 'Fichaje Salida';
            $expectedPunchRecord = 4;
        }
        $punchAudit = array_pop($after['log_auditoria']);
        check(is_array($punchAudit) && $punchAudit['accion'] === $expectedPunchAction
            && $punchAudit['tabla_afectada'] === 'jornada'
            && (int)$punchAudit['id_registro_afectado'] === $expectedPunchRecord
            && $punchAudit['ip_origen'] === '127.0.0.1'
            && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', (string)$punchAudit['fecha_hora']) === 1,
            "$scenario exact punch audit");
        $foundAuditSeq = false;
        foreach ($expected['sqlite_sequence'] as &$counter) {
            if ($counter['name'] === 'log_auditoria') {
                $counter['seq']++;
                $foundAuditSeq = true;
            }
        }
        unset($counter);
        if (!$foundAuditSeq) {
            $expected['sqlite_sequence'][] = ['name' => 'log_auditoria', 'seq' => 1];
        }
        check($after === $expected, "$scenario exact punch effects with unrelated rows preserved");
        $page = json_decode(request('GET',"$scenario/fichaje")[1],true);
        $message = ['tipo'=>$scenario === 'entry' ? 'ENTRADA' : 'SALIDA','nombre'=>'Voluntaria, Prueba',
            'hora'=>$scenario === 'entry' ? '08:00' : '12:30'];
        if ($scenario === 'exit') $message['horas_trabajadas'] = 4.5;
        $message['mensaje'] = $scenario === 'entry' ? '¡Hola Prueba! Entrada registrada a las 08:00 hs.'
            : '¡Hasta luego Prueba! Salida registrada a las 12:30 hs. Horas computadas: 4.5 hs.';
        check($page['data']['message'] === $message && $page['data']['error'] === null, "$scenario exact server confirmation");
        if ($scenario === 'exit') check(request('POST','exit/fichaje',['dni'=>'00100010','pin'=>'4826']) === [409,'Su jornada ya está cerrada.',null]
            && snapshot('exit') === $snapshotAfter, 'Cerrada refuses reopening without effects');
    }
    check(!preg_match('/PHP (?:Warning|Fatal|Deprecated|Notice)/', file_get_contents($tmp . '/server.err')), 'server has no PHP diagnostics');
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n"); $exit = 1;
} finally {
    $db = null;
    if (is_resource($server)) {
        proc_terminate($server);
        foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe);
        proc_close($server);
        $socket = @fsockopen('127.0.0.1', $port, $errno, $error, 0.1);
        if ($socket) { fclose($socket); fwrite(STDERR, "Server cleanup failed\n"); $exit = 1; }
    }
    if (is_dir($tmp)) removeOwned($tmp);
    echo 'CLEANUP ' . (!file_exists($tmp) ? 'PASS' : 'FAIL') . "\n";
}
echo "CHECKS $checks FAILURES $exit\n";
exit($exit);
