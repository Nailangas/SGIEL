<?php
declare(strict_types=1);
$dir = sys_get_temp_dir() . '/sgiel-preview-' . bin2hex(random_bytes(8));
mkdir($dir);
$db = new PDO('sqlite:' . $dir . '/fixture.sqlite');
$db->exec("CREATE TABLE rol(id_rol INTEGER, nombre_rol TEXT); INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico');
CREATE TABLE usuario(id_usuario INTEGER, id_rol INTEGER, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER);
INSERT INTO usuario VALUES(1,1,1,'hash1',0),(2,1,1,'hash2',0),(3,2,1,'hash3',0);
CREATE TABLE personal_voluntario(id_usuario INTEGER, id_voluntario INTEGER, funcion_operativa TEXT, activo INTEGER);
INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(3,3,'Auxiliar de Sala',1);
CREATE TABLE log_auditoria(id INTEGER); CREATE TABLE contador(valor INTEGER); INSERT INTO contador VALUES(7);");
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
$address = stream_socket_get_name($socket, false); fclose($socket);
$env = getenv(); $env['PREVIEW_TMP'] = $dir;
$process = proc_open([PHP_BINARY, '-S', $address, __DIR__ . '/fixtures/role-preview-router.php'], [['pipe','r'], ['file',$dir.'/out','a'], ['file',$dir.'/err','a']], $pipes, dirname(__DIR__), $env);
function req(string $path, ?array $post = null, string $session = 'one'): array {
    global $address;
    $headers = ['X-Session: ' . $session];
    $options = ['method' => $post === null ? 'GET' : 'POST', 'header' => implode("\r\n", $headers), 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 5];
    if ($post !== null) { $options['header'] .= "\r\nContent-Type: application/x-www-form-urlencoded"; $options['content'] = http_build_query($post); }
    $body = file_get_contents('http://' . $address . $path, false, stream_context_create(['http' => $options]));
    $responseHeaders = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : eval('return $http_response_header;');
    preg_match('/\s(\d{3})\s/', $responseHeaders[0], $m);
    return [(int)$m[1], $body, $responseHeaders];
}
function check(bool $condition, string $name): void { if (!$condition) throw new RuntimeException('FAIL ' . $name); echo "PASS $name\n"; }
function state(string $session = 'one'): array { return json_decode(req('/fixture-state', null, $session)[1], true); }
function tables(): array { global $db; $all=[]; foreach (['rol','usuario','personal_voluntario','log_auditoria','contador'] as $t) $all[$t]=$db->query('SELECT * FROM '.$t)->fetchAll(PDO::FETCH_ASSOC); return $all; }
try {
    for ($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); break; } usleep(20000); }
    req('/fixture-login?id=1');
    check(req('/admin')[0] === 200, 'nonpreview director admin preserved');
    $before = state(); $snapshot = tables();
    $response = req('/vista-rol', ['csrf'=>'fixture','role'=>'Auxiliar de Sala']);
    check($response[0] === 303 && $response[1] === '' && in_array('Location: /', $response[2], true), 'director enters preview with fixed redirect');
    $entered = state();
    check($entered['user_id'] === $before['user_id'] && $entered['password_binding'] === $before['password_binding'], 'identity and password binding unchanged');
    check(req('/infantes')[0] === 200 && req('/admin')[0] === 403 && req('/infantes/medica/basica', ['csrf'=>'fixture'])[0] === 403, 'minimized infant read allowed; privileged routes and medical write denied');
    check(req('/disponibilidad')[0] === 200 && req('/ausencias')[0] === 200 && req('/asistencia')[0] === 200 && req('/salud-preventiva')[0] === 200, 'guarded operational routes allowed');
    foreach ([[], ['role'=>'bogus'], ['role'=>['Directora']], ['role'=>'Directora','csrf'=>'wrong']] as $input) {
        $input += ['csrf'=>'fixture']; $prior=state(); $response=req('/vista-rol',$input);
        $invalidCsrf = $input['csrf'] === 'wrong';
        check($response[0] === ($invalidCsrf ? 403 : 422) && $response[1] === ($invalidCsrf ? 'Solicitud inválida.' : 'Rol inválido.') && state() === $prior && tables() === $snapshot, 'rejected switch leaves state unchanged');
    }
    $prior=state(); check(req('/vista-rol')[0] === 405 && state() === $prior, 'GET cannot switch');
    $response = req('/vista-rol',['csrf'=>'fixture','role'=>'Directora']);
    check($response[0] === 303 && $response[1] === '' && in_array('Location: /', $response[2], true) && req('/admin')[0] === 200, 'director returns');
    foreach ([2,3] as $id) {
        $session='actor'.$id; req('/fixture-login?id='.$id,null,$session); $prior=state($session);
        check(req('/vista-rol',['csrf'=>'fixture','role'=>'Auxiliar de Sala'],$session)[0] === 403 && state($session) === $prior, 'non-director entry denied '.$id);
        check(req('/vista-rol',['csrf'=>'fixture','role'=>'Directora'],$session)[0] === 403 && state($session) === $prior, 'non-director return denied '.$id);
    }
    check(req('/admin',null,'actor2')[0] === 200 && req('/admin',null,'actor3')[0] === 403 && req('/disponibilidad',null,'actor3')[0] === 200, 'nonpreview sibling authorization preserved');
    foreach (['id=2&binding='.hash('sha256','hash1'), 'id=1&binding=forged'] as $forgery) {
        req('/fixture-forge?'.$forgery);
        check(req('/admin')[0] === 200 && !isset(state()['role_preview']), 'forged preview cleared');
    }
    req('/vista-rol',['csrf'=>'fixture','role'=>'Auxiliar de Sala']);
    req('/fixture-forge?password=1');
    $response = req('/admin');
    check($response[0] === 303 && $response[1] === '' && in_array('Location: /login', $response[2], true) && state() === [], 'invalid password binding destroys session');
    req('/fixture-login?id=1');
    req('/vista-rol',['csrf'=>'fixture','role'=>'Auxiliar de Sala']);
    $db->exec('UPDATE personal_voluntario SET activo=0 WHERE id_usuario=1');
    check(req('/admin')[0] === 200 && !isset(state()['role_preview']), 'stale director preview cleared');
    // Construct the immediately preceding middleware, preserving all unrelated working-tree changes.
    $source = file_get_contents(dirname(__DIR__) . '/middleware/AuthMiddleware.php');
    $oldConstructor = 'public function __construct(private Usuario $users, private ?RolePreview $preview = null) {}';
    $start = strpos($source, '        if ($this->preview && $this->preview->active($user)) {');
    $end = strpos($source, "        if (!in_array(\$user['role'], \$roles, true)) {", $start);
    if (substr_count($source, $oldConstructor) !== 1 || $start === false || $end === false) throw new RuntimeException('Cannot derive baseline safely');
    $baseline = substr($source, 0, $start) . substr($source, $end);
    $baseline = str_replace($oldConstructor, 'public function __construct(private Usuario $users) {}', $baseline);
    file_put_contents($dir.'/baseline.php', $baseline);
    $cases = [];
    foreach ([1,2,3] as $id) foreach (['/admin','/disponibilidad','/ausencias','/personal'] as $path) {
        $session = 'diff'.$id; req('/fixture-login?id='.$id,null,$session);
        $r = req($path,null,$session); $cases[] = [$id,$path,$r[0],$r[1],state($session)];
    }
    $baselineEnv = $env; $baselineEnv['PREVIEW_BASELINE'] = $dir.'/baseline.php';
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    $originalAddress = $address; $address = stream_socket_get_name($socket, false); fclose($socket);
    $baselineProcess = proc_open([PHP_BINARY, '-S', $address, __DIR__ . '/fixtures/role-preview-router.php'], [['pipe','r'], ['file',$dir.'/out2','a'], ['file',$dir.'/err2','a']], $baselinePipes, dirname(__DIR__), $baselineEnv);
    try {
        for ($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); break; } usleep(20000); }
        foreach ($cases as [$id,$path,$code,$body,$sessionState]) {
            $session='base'.$id; req('/fixture-login?id='.$id,null,$session);
            $r=req($path,null,$session);
            check([$r[0],$r[1],state($session)] === [$code,$body,$sessionState], 'baseline differential '.$id.' '.$path);
        }
    } finally {
        proc_terminate($baselineProcess); foreach ($baselinePipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($baselineProcess);
        $address = $originalAddress;
    }
    echo "OK\n";
} finally {
    proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process);
    $db = null;
    foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
}
