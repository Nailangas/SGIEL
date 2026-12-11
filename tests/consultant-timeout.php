<?php
declare(strict_types=1);

if (!isset($argv[1])) {
    $command = [PHP_BINARY, '-d', 'disable_functions=curl_init,curl_setopt_array,curl_exec,curl_getinfo,curl_close', __FILE__, 'fixture'];
    $process = proc_open($command, [0=>['pipe','r'], 1=>['pipe','w'], 2=>['pipe','w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Cannot start isolated fixture');
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $exit = proc_close($process);
    echo $out; fwrite(STDERR, $err); exit($exit);
}

// Override only the local cURL boundary in this isolated PHP process.
if (isset($argv[1])) {
function curl_init($url = null) { return (object)['url'=>$url]; }
function curl_setopt_array($ch, $options): bool { $ch->options = $options; return true; }
function curl_exec($ch): bool {
    $GLOBALS['requests'][] = $ch->options;
    ($ch->options[CURLOPT_WRITEFUNCTION])($ch, '{"response":"{\\"kind\\":\\"unsupported\\"}"}');
    return true;
}
function curl_getinfo($ch, $option) { return 200; }
function curl_close($ch): void { if (PHP_VERSION_ID >= 80500) trigger_error('curl_close deprecated', E_USER_DEPRECATED); }
}
function validCsrf(): bool { return ($_POST['csrf'] ?? '') === 'token'; }
require_once __DIR__ . '/../models/ParametroSistema.php';
require_once __DIR__ . '/../controllers/ConsultantController.php';
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE rol (id_rol INTEGER, nombre_rol TEXT)');
$db->exec('CREATE TABLE usuario (id_usuario INTEGER, id_rol INTEGER, activo INTEGER)');
$db->exec('CREATE TABLE parametro_sistema (id INTEGER, ia_modelo TEXT, ia_timeout_segundos INTEGER, tarifa_hora TEXT)');
$db->exec("INSERT INTO rol VALUES (1,'SuperAdmin'); INSERT INTO usuario VALUES (1,1,1)");
$_SESSION = ['user_id'=>1];
$controller = new ConsultantController($db);
$checks = 0;
foreach ([1=>1, 120=>120, 121=>120, 300=>120, 0=>1, -3=>1] as $configured=>$expected) {
    $db->exec('DELETE FROM parametro_sistema');
    $stmt = $db->prepare('INSERT INTO parametro_sistema VALUES (1, ?, ?, NULL)');
    $stmt->execute(['qwen2.5:7b', $configured]);
    $before = $db->query('SELECT * FROM parametro_sistema')->fetchAll(PDO::FETCH_ASSOC);
    $changes = $db->query('SELECT total_changes()')->fetchColumn();
    $GLOBALS['requests'] = [];
    $_POST = ['csrf'=>'token', 'question'=>'consulta', 'ia_timeout_segundos'=>'2', 'ia_modelo'=>'request-override'];
    ob_start(); $controller->consult(['id_usuario'=>1,'role'=>'SuperAdmin','activo'=>1]); $body = ob_get_clean();
    $requests = $GLOBALS['requests'];
    $expectedBody = json_encode(['status'=>'unsupported','answer'=>'Esta consulta no está soportada.','rows'=>[],'sources'=>[],'consulted_at'=>null], JSON_UNESCAPED_UNICODE);
    if (http_response_code() !== 200 || $body !== $expectedBody || count($requests) !== 1 ||
        $requests[0][CURLOPT_TIMEOUT] !== $expected ||
        json_decode($requests[0][CURLOPT_POSTFIELDS], true)['model'] !== 'qwen2.5:7b' ||
        $before !== $db->query('SELECT * FROM parametro_sistema')->fetchAll(PDO::FETCH_ASSOC) ||
        $changes !== $db->query('SELECT total_changes()')->fetchColumn()) {
        throw new RuntimeException("timeout $configured expected $expected, status " . http_response_code() . ", body $body");
    }
    $checks++;
}
echo "consultant-timeout: $checks checks OK\n";
