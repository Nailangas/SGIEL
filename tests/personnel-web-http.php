<?php
declare(strict_types=1);
require __DIR__ . '/fixtures/personnel-web-credentials.php';

function removePersonnelHttpScratch(string $dir): void
{
    foreach (scandir($dir) as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $path = $dir . '/' . $entry;
        if (is_dir($path)) removePersonnelHttpScratch($path); else unlink($path);
    }
    rmdir($dir);
}

$dir = sys_get_temp_dir() . '/sgiel-personnel-http-' . bin2hex(random_bytes(8));
mkdir($dir);
$process = null; $db = null; $pipes = [];
try {
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    personnelHttpFixture($db);
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) throw new RuntimeException('Cannot reserve port: ' . $error);
    $address = stream_socket_get_name($socket, false); fclose($socket);
    $env = ['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '',
        'TEMP'=>sys_get_temp_dir(), 'TMP'=>sys_get_temp_dir(), 'PERSONNEL_HTTP_DIR'=>$dir];
    $process = proc_open([PHP_BINARY, '-S', $address, __DIR__ . '/fixtures/personnel-web-credentials.php'],
        [['pipe','r'],['file',$dir.'/stdout','a'],['file',$dir.'/stderr','a']], $pipes, dirname(__DIR__), $env);
    if (!is_resource($process)) throw new RuntimeException('Cannot start server');
    $curl = curl_init();
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_HEADER=>true, CURLOPT_TIMEOUT=>5, CURLOPT_COOKIEFILE=>'']);
    $request = static function (string $path, ?array $post = null) use ($curl, $address): array {
        curl_setopt($curl, CURLOPT_URL, 'http://' . $address . $path);
        if ($post !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
        else curl_setopt($curl, CURLOPT_HTTPGET, true);
        $raw = curl_exec($curl);
        if ($raw === false) throw new RuntimeException('HTTP: ' . curl_error($curl));
        $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        return [curl_getinfo($curl, CURLINFO_HTTP_CODE), substr($raw, $size)];
    };
    $state = static function () use ($db): array {
        $result = [];
        foreach (['rol','usuario','personal_voluntario','log_auditoria','sqlite_sequence'] as $table)
            $result[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    };
    $checks = 0;
    $assert = static function (bool $ok, string $label) use (&$checks): void {
        if (!$ok) throw new RuntimeException('FAIL ' . $label);
        ++$checks; echo "PASS $label\n";
    };
    for ($i=0; $i<100; $i++) {
        $probe = @stream_socket_client('tcp://' . $address, $errno, $error, 0.05);
        if ($probe) { fclose($probe); break; }
        usleep(20000);
    }
    $before = $state();
    [$code,$html] = $request('/personal/restablecer-cuenta?id=12');
    $assert($code === 200 && str_contains($html,'Andrea Motta') && str_contains($html,'name="email"') && $state() === $before, 'GET actual form is read-only');
    preg_match('/name="csrf" value="([a-f0-9]{64})"/', $html, $match);
    $assert(isset($match[1]) && str_contains($html,'action="/personal/restablecer-cuenta"'), 'form contains session CSRF and action');
    $post = ['id'=>'12','confirmar'=>'1','email'=>'andrea@example.test','csrf'=>$match[1]];
    [$code,$body] = $request('/personal/restablecer-cuenta', array_replace($post,['csrf'=>'invalid']));
    $assert($code === 403 && $body === 'Solicitud inválida.' && $state() === $before, 'invalid CSRF rejected without state or counter changes');
    [$code,$body] = $request('/personal/restablecer-cuenta', $post);
    preg_match('/<strong>([0-9]{8})<\/strong>/', $body, $temporary);
    $after = $state();
    $row = $db->query('SELECT u.* FROM usuario u JOIN personal_voluntario p ON p.id_usuario=u.id_usuario WHERE p.id_voluntario=12')->fetch(PDO::FETCH_ASSOC);
    $assert($code === 200 && str_contains($body,'Credencial Temporal Generada') && str_contains($body,'Usuario: andrea.motta') && isset($temporary[1]), 'POST renders generated username and temporary password');
    $assert($row && $row['username'] === 'andrea.motta' && $row['email'] === 'andrea@example.test' && (int)$row['debe_cambiar_password'] === 1 && password_verify($temporary[1],$row['password_hash']), 'linked account persists matching password hash');
    $assert(count($after['log_auditoria']) === 1 && !str_contains(json_encode($after['log_auditoria']), $temporary[1]), 'one audit entry contains no temporary password');
    echo "CHECKS $checks FAILURES 0\n";
} finally {
    if (is_resource($process)) { proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process); }
    unset($state, $request, $curl, $db);
    removePersonnelHttpScratch($dir);
}
