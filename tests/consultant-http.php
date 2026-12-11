<?php
declare(strict_types=1);
$routes = require __DIR__ . '/../config/routes.php';
if (($routes['/consultor-asistente/consultar']['POST'] ?? null) !== ['consultantConsult', ['SuperAdmin']]) {
    fwrite(STDERR, "consultant POST route missing or incorrect\n"); exit(1);
}
require_once __DIR__ . '/../controllers/ConsultantController.php';
require_once __DIR__ . '/../services/ConsultantAssistant.php';
require_once __DIR__ . '/../services/ConsultantOllama.php';
require_once __DIR__ . '/../models/ConsultantData.php';
require_once __DIR__ . '/../models/ParametroSistema.php';
function validCsrf(): bool { return isset($_SESSION['csrf']) && is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['csrf'], $_POST['csrf']); }
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE rol (id_rol INTEGER, nombre_rol TEXT)');
$db->exec('CREATE TABLE usuario (id_usuario INTEGER, id_rol INTEGER, activo INTEGER)');
$db->exec("INSERT INTO rol VALUES (1,'SuperAdmin'),(2,'Directora'),(3,'Auxiliar')");
$db->exec('INSERT INTO usuario VALUES (1,1,1),(2,2,1),(3,3,1),(4,1,0)');
$calls = 0;
$factory = function(PDO $db) use (&$calls): ConsultantAssistant {
    $transport = function(array $request) use (&$calls): array { $calls++; return ['status'=>200,'body'=>'{"response":"{\\"kind\\":\\"unsupported\\"}"}','error'=>'']; };
    return new ConsultantAssistant(new ConsultantData($db), new ConsultantOllama('llama3', 3, $transport));
};
$controller = new ConsultantController($db, $factory);
$_SESSION = ['csrf'=>'token', 'user_id'=>1];
$_POST = ['csrf'=>'token','question'=>'consulta'];
ob_start(); $controller->consult(['id_usuario'=>1,'role'=>'SuperAdmin','activo'=>1]); $body = ob_get_clean();
if (http_response_code() !== 200 || json_decode($body, true)['status'] !== 'unsupported' || $calls !== 1) throw new RuntimeException('valid request');
$_POST['csrf'] = 'invalid';
ob_start(); $controller->consult(['id_usuario'=>1,'role'=>'SuperAdmin','activo'=>1]); $body = ob_get_clean();
if (http_response_code() !== 403 || json_decode($body, true)['status'] !== 'forbidden' || $calls !== 1) throw new RuntimeException('CSRF denial');
$checks = 2;
foreach ([
    [4, ['id_usuario'=>4,'role'=>'SuperAdmin','activo'=>1], ['csrf'=>'token','question'=>'guía'], 403],
    [3, ['id_usuario'=>3,'role'=>'Auxiliar','activo'=>1], ['csrf'=>'token','question'=>'guía'], 403],
    [1, ['id_usuario'=>1,'role'=>'SuperAdmin','real_role'=>'SuperAdmin','activo'=>1], ['csrf'=>'token','question'=>'guía'], 403],
    [1, ['id_usuario'=>1,'role'=>'SuperAdmin','activo'=>1], ['csrf'=>'token','question'=>'guía','context'=>'{'], 400],
    [1, ['id_usuario'=>1,'role'=>'SuperAdmin','activo'=>1], ['csrf'=>'token','question'=>'guía','context'=>'{}'], 400],
    [1, ['id_usuario'=>1,'role'=>'SuperAdmin','activo'=>1], ['csrf'=>'token','question'=>str_repeat('x',4001)], 422],
    [1, ['id_usuario'=>1,'role'=>'SuperAdmin','activo'=>1], ['csrf'=>'token','question'=>'guía','context'=>json_encode(array_fill(0,7,['role'=>'user','content'=>'x']))], 422],
] as [$id, $user, $post, $expected]) {
    $_SESSION['user_id']=$id; $_POST=$post;
    $before=$db->query('SELECT total_changes()')->fetchColumn(); $oldCalls=$calls;
    ob_start(); $controller->consult($user); $body=ob_get_clean();
    if (http_response_code() !== $expected || !is_array(json_decode($body,true)) || $calls !== $oldCalls || $before !== $db->query('SELECT total_changes()')->fetchColumn()) throw new RuntimeException('rejection failed');
    $checks++;
}
$_SESSION['user_id']=2; $_POST=['csrf'=>'token','question'=>'guía'];
ob_start(); $controller->consult(['id_usuario'=>2,'role'=>'Directora','activo'=>1]); $body=ob_get_clean();
if (http_response_code() !== 200 || json_decode($body,true)['status'] !== 'unsupported' || $calls !== 2) throw new RuntimeException('director allowed');
$checks++;
echo "consultant-http: $checks direct checks OK\n";

// Public HTTP coverage runs the index routing and dispatch statements in a
// finite loopback server with in-memory data and a fake model transport.
$tmp = sys_get_temp_dir() . '/consultant-http-' . bin2hex(random_bytes(8));
if (!mkdir($tmp)) throw new RuntimeException('Cannot create fixture directory');
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if (!$socket) throw new RuntimeException('Cannot reserve loopback port: ' . $error);
$port = (int)substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
fclose($socket);
$env = getenv();
$env['CONSULTANT_HTTP_STATE'] = $tmp . '/state.json';
$env['CONSULTANT_HTTP_CALLS'] = $tmp . '/calls.log';
$process = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", __DIR__ . '/fixtures/consultant-http.php'],
    [0 => ['pipe', 'r'], 1 => ['file', $tmp . '/server.log', 'a'], 2 => ['file', $tmp . '/server.log', 'a']],
    $pipes, dirname(__DIR__), $env);
if (!is_resource($process)) throw new RuntimeException('Cannot start fixture server');
fclose($pipes[0]);
register_shutdown_function(static function () use ($process, $tmp): void {
    proc_terminate($process);
    proc_close($process);
    foreach (glob($tmp . '/*') ?: [] as $file) unlink($file);
    rmdir($tmp);
});
function httpRequest(string $path, ?array $post, int $actor = 0, array $extraHeaders = []): array
{
    global $port;
    $headers = array_merge(['Content-Type: application/x-www-form-urlencoded', 'X-Fixture-Actor: ' . $actor], $extraHeaders);
    $options = ['http' => ['method' => $post === null ? 'GET' : 'POST', 'header' => implode("\r\n", $headers),
        'content' => $post === null ? '' : http_build_query($post), 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 3]];
    $body = @file_get_contents("http://127.0.0.1:$port$path", false, stream_context_create($options));
    $responseHeaders = $http_response_header ?? [];
    if ($body === false || !$responseHeaders) throw new RuntimeException('Fixture server unavailable');
    preg_match('~HTTP/\S+ (\d+)~', $responseHeaders[0], $match);
    $parsed = [];
    foreach (array_slice($responseHeaders, 1) as $header) {
        if (str_contains($header, ':')) { [$name, $value] = explode(':', $header, 2); $parsed[strtolower($name)] = trim($value); }
    }
    return [(int)$match[1], $parsed, $body];
}
function httpCheck(bool $condition, string $label): void
{
    global $checks, $tmp;
    if (!$condition) throw new RuntimeException($label . ' failed; server log: ' . file_get_contents($tmp . '/server.log'));
    $checks++;
    echo "PASS $label\n";
}
function calls(): int
{
    global $tmp;
    return is_file($tmp . '/calls.log') ? count(file($tmp . '/calls.log')) : 0;
}
function state(): array
{
    global $tmp;
    return json_decode(file_get_contents($tmp . '/state.json'), true, 512, JSON_THROW_ON_ERROR);
}
function rejectedHttp(string $label, ?array $post, int $actor, int $status, ?string $body, array $headers = []): array
{
    $beforeCalls = calls();
    $response = httpRequest('/SGIEL/consultor-asistente/consultar', $post, $actor, $headers);
    httpCheck($response[0] === $status && ($body === null || $response[2] === $body), $label . ' status/body');
    httpCheck(calls() === $beforeCalls && state() === baselineState(), $label . ' no model or state change');
    return $response;
}
function baselineState(): array
{
    return ['changes' => 9, 'business' => [['value' => 'unchanged']], 'users' => [
        ['id_usuario'=>1,'id_rol'=>1,'activo'=>1], ['id_usuario'=>2,'id_rol'=>2,'activo'=>1],
        ['id_usuario'=>3,'id_rol'=>1,'activo'=>0], ['id_usuario'=>4,'id_rol'=>3,'activo'=>1],
    ]];
}
try {
    $ready = false;
    for ($i = 0; $i < 40; $i++) {
        try { httpRequest('/SGIEL/consultor-asistente/consultar', null); $ready = true; break; }
        catch (RuntimeException) { usleep(50000); }
    }
    if (!$ready) throw new RuntimeException('Fixture server failed to start');
    $post = ['csrf'=>'fixture-csrf', 'question'=>'consulta'];
    $response = rejectedHttp('GET', null, 0, 405, 'Método no permitido.');
    httpCheck(($response[1]['allow'] ?? '') === 'POST', 'GET Allow header');
    foreach ([0 => 'unauthenticated', 3 => 'inactive'] as $actor => $label) {
        $response = rejectedHttp($label, $post, $actor, 303, '');
        httpCheck(($response[1]['location'] ?? '') === '/SGIEL/login', $label . ' login location');
    }
    rejectedHttp('auxiliary', $post, 2, 403, 'Acceso denegado.');
    rejectedHttp('preview', $post, 1, 403, 'Acceso denegado.', ['X-Fixture-Preview: 1']);
    $error = static fn(string $status, string $answer): string => json_encode(['status'=>$status, 'answer'=>$answer, 'rows'=>[], 'sources'=>[], 'consulted_at'=>null], JSON_UNESCAPED_UNICODE);
    rejectedHttp('CSRF', ['csrf'=>'bad','question'=>'consulta'], 1, 403, $error('forbidden', 'Acceso denegado.'));
    foreach ([['context'=>'{'], ['context'=>'{}'], ['context'=>str_repeat('x', 12001)]] as $bad) {
        rejectedHttp('invalid context', $bad + $post, 1, 400, $error('invalid_request', 'Contexto inválido.'));
    }
    foreach ([['question'=>''], ['question'=>str_repeat('x', 4001)],
        ['context'=>json_encode(array_fill(0, 7, ['role'=>'user','content'=>'x']))],
        ['context'=>json_encode([['role'=>'user','content'=>str_repeat('x', 1001)]])],
        ['context'=>json_encode([['role'=>'system','content'=>'x']])]] as $bad) {
        rejectedHttp('invalid bounds', $bad + $post, 1, 422, $error('invalid_request', 'Consulta o contexto inválido.'));
    }
    foreach ([1, 4] as $actor) {
        $before = calls();
        [$status, $headers, $body] = httpRequest('/SGIEL/consultor-asistente/consultar', $post, $actor);
        httpCheck($status === 200 && $body === $error('unsupported', 'Esta consulta no está soportada.') && calls() === $before + 1 && state() === baselineState(), 'valid administrator JSON');
        httpCheck(($headers['content-type'] ?? '') === 'application/json; charset=UTF-8' && ($headers['cache-control'] ?? '') === 'no-store', 'JSON and no-store headers');
    }
    $before = calls();
    [$status, $headers, $body] = httpRequest('/SGIEL/consultor-asistente/consultar', $post, 1, ['X-Fixture-Unavailable: 1']);
    httpCheck($status === 503 && $body === $error('unavailable', 'No disponible.') && calls() === $before + 1 && state() === baselineState(), 'sanitized backend failure');
    httpCheck(($headers['content-type'] ?? '') === 'application/json; charset=UTF-8' && ($headers['cache-control'] ?? '') === 'no-store', 'failure headers');
    echo "consultant-http: $checks total checks OK\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
