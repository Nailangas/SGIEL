<?php
declare(strict_types=1);
// Run: php tests/module4-jornadas-search.php
$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/sgiel-search-' . bin2hex(random_bytes(6));
$server = null; $pipes = []; $db = null; $checks = 0; $exit = 0; $cookies = [];
function check(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    $checks++; echo "PASS $label\n";
}
function request(string $path, ?array $data = null): array {
    global $port, $cookies;
    $headers = []; $ch = curl_init("http://127.0.0.1:$port$path");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>5,
        CURLOPT_HTTPHEADER=>['Cookie: ' . implode('; ', $cookies)],
        CURLOPT_HEADERFUNCTION=>function ($ch, string $line) use (&$headers): int { $headers[] = trim($line); return strlen($line); }]);
    if ($data !== null) curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>http_build_query($data)]);
    $body = curl_exec($ch);
    if ($body === false) throw new RuntimeException('HTTP request failed');
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE); unset($ch); $location = null;
    foreach ($headers as $h) {
        if (preg_match('/^Set-Cookie: ([^;]+)/i', $h, $m)) $cookies = [$m[1]];
        if (str_starts_with($h, 'Location: ')) $location = substr($h, 10);
    }
    return [$status, $body, $location];
}
function snapshot(): string { return request('/snapshot')[1]; }
function cleanup(string $dir): void {
    foreach (scandir($dir) as $name) {
        if ($name === '.' || $name === '..') continue;
        $path = "$dir/$name";
        if (is_dir($path)) cleanup($path); else unlink($path);
    }
    rmdir($dir);
}
try {
    mkdir($tmp, 0700); mkdir("$tmp/sessions", 0700);
    copy(__DIR__ . '/fixtures/module4-jornadas-search-router.php', "$tmp/router.php");
    file_put_contents("$tmp/root.php", '<?php return ' . var_export($root, true) . ';');
    $bootstrap = file_get_contents($root . '/config/bootstrap.php');
    $start = strpos($bootstrap, 'function escape('); $end = strpos($bootstrap, 'function currentUser(');
    if ($start === false || $end === false) throw new RuntimeException('Public helper boundaries missing');
    file_put_contents("$tmp/helpers.php", "<?php\n" . substr($bootstrap, $start, $end - $start));
    $db = new PDO("sqlite:$tmp/state.sqlite", null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $sql = str_replace('INTEGER PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT', file_get_contents(__DIR__ . '/kiosk-fixture.sql'));
    $db->exec($sql);
    $db->prepare('INSERT INTO usuario VALUES (9,2,?,?,1)')->execute(['superadmin', password_hash('synthetic', PASSWORD_DEFAULT)]);
    $ins = $db->prepare('INSERT INTO personal_voluntario VALUES (?,NULL,?, ?,?,?,?,?)');
    foreach ([[10,'Cocina',1,'Ana','Perez','00100010'],[11,'Cocina',0,'Beto','Lopez','00100011'],
        [12,'Cocina',1,'Literal%_!<script>','Prueba','00100012']] as $row) $ins->execute([...$row,'']);
    $db->exec("INSERT INTO jornada VALUES (1,10,'2026-11-15','08:00:00',NULL,'Inconclusa',NULL),
        (2,11,'2026-11-16','09:00:00',NULL,'Inconclusa',NULL),
        (3,12,'2026-11-16','08:30:00',NULL,'Inconclusa',NULL),
        (4,10,'2026-11-17','08:00:00','12:00:00','Cerrada',4),
        (5,10,'2026-11-14','08:00:00',NULL,'Regularizada',0)");
    $ins = null; $db = null;
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    if (!$socket) throw new RuntimeException('No loopback port');
    $port = (int)substr(strrchr(stream_socket_get_name($socket, false), ':'), 1); fclose($socket);
    $server = proc_open([PHP_BINARY,'-d','session.save_path=' . $tmp . '/sessions','-S',"127.0.0.1:$port","$tmp/router.php"],
        [0=>['pipe','r'],1=>['file',"$tmp/server.out",'a'],2=>['file',"$tmp/server.err",'a']],$pipes,$tmp);
    if (!is_resource($server)) throw new RuntimeException('Server unavailable');
    $ready = false;
    for ($i=0; $i<100; $i++) {
        $s = @fsockopen('127.0.0.1',$port,$errno,$error,0.05);
        if ($s) { fclose($s); $ready = true; break; } usleep(20000);
    }
    if (!$ready) throw new RuntimeException('Server startup timeout');
    $before = snapshot();
    check(request('/jornadas/inconclusas?q=Ana') === [303,'','/login'] && snapshot() === $before, 'guest search denied unchanged');
    $login = json_decode(request('/login')[1],true,512,JSON_THROW_ON_ERROR);
    check(request('/login',['csrf'=>$login['csrf'],'username'=>'superadmin','password'=>'synthetic']) === [303,'','/'], 'real authenticated login');
    $before = snapshot();
    [$status,$body,$location] = request('/jornadas/inconclusas');
    $page = json_decode($body,true,512,JSON_THROW_ON_ERROR);
    check($status === 200 && $location === null && $page['view'] === 'jornadas/inconclusas'
        && array_column($page['data']['inconclusas'],'id_jornada') === [3,2,1]
        && $page['data']['error'] === '' && $page['data']['success'] === '' && snapshot() === $before,
        'preserve unfiltered list order inactive identity and excluded closed or regularized zero');
    foreach (['Ana'=>[1], 'Lopez'=>[2], '00100010'=>[1], '0001'=>[3,2,1], '   Ana  '=>[1],
        '%'=>[3], '_'=>[3], '!'=>[3], "' OR 1=1 --"=>[], 'ausente'=>[], ''=>[3,2,1]] as $q=>$ids) {
        [$status,$body,$location] = request('/jornadas/inconclusas?' . http_build_query(['q'=>$q]));
        $page = json_decode($body,true,512,JSON_THROW_ON_ERROR);
        check($status === 200 && $location === null && $page['view'] === 'jornadas/inconclusas'
            && array_column($page['data']['inconclusas'],'id_jornada') === $ids
            && $page['data']['search'] === trim($q) && $page['data']['error'] === '' && $page['data']['success'] === ''
            && snapshot() === $before, 'literal identity search ' . json_encode($q));
        foreach ($page['data']['inconclusas'] as $j) check($j['estado_jornada'] === 'Inconclusa'
            && $j['turno_asignado'] === null && isset($j['fecha'],$j['hora_entrada'],$j['dni']), 'registered detail and unknown historical shift ' . $j['id_jornada']);
    }
    check(request('/jornadas/inconclusas?q[]=Ana') === [400,'Búsqueda inválida.',null] && snapshot() === $before, 'non scalar search rejected unchanged');
    [$status,$html,$location] = request('/jornadas/inconclusas?html=1&q=' . rawurlencode('<script>'));
    check($status === 200 && $location === null && str_contains($html,'name="q"')
        && str_contains($html,'value="&lt;script&gt;"') && str_contains($html,'Literal%_!&lt;script&gt;')
        && str_contains($html,'Turno asignado') && str_contains($html,'Desconocido (sin registro histórico vinculado)')
        && str_contains($html,'2026-11-16') && str_contains($html,'08:30')
        && preg_match('/data-resolve-jornada="[^"]*&quot;id_jornada&quot;:3/', $html) === 1
        && str_contains($html,'id="jornada-resolve-form"') && str_contains($html,'name="id_jornada"')
        && !str_contains($html,'Literal%_!<script>') && snapshot() === $before, 'real view escapes identity and exposes recorded detail with regularization');
    $html = request('/jornadas/inconclusas?html=1&q=ausente')[1];
    check(str_contains($html,'No hay jornadas inconclusas que coincidan con la búsqueda.') && snapshot() === $before, 'filtered empty state');
    check(!preg_match('/PHP (?:Warning|Fatal|Deprecated|Notice)/',file_get_contents("$tmp/server.err")), 'server has no PHP diagnostics');
} catch (Throwable $e) { fwrite(STDERR,$e->getMessage() . "\n"); $exit = 1;
} finally {
    $db = null;
    if (is_resource($server)) {
        proc_terminate($server);
        foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe);
        proc_close($server);
        $socket = @fsockopen('127.0.0.1',$port,$errno,$error,0.1);
        if ($socket) { fclose($socket); fwrite(STDERR,"Server cleanup failed\n"); $exit = 1; }
    }
    if (is_dir($tmp)) cleanup($tmp);
    echo 'CLEANUP ' . (!file_exists($tmp) ? 'PASS' : 'FAIL') . "\n";
}
echo "CHECKS $checks FAILURES $exit\n"; exit($exit);
