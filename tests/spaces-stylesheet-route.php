<?php
declare(strict_types=1);

// Run the real front controller against a disposable public-only document root.
$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/sgiel-spaces-route-' . bin2hex(random_bytes(8));
mkdir($tmp . '/public/assets', 0700, true);
mkdir($tmp . '/config', 0700, true);
$server = null;
$failures = 0;
$checks = 0;
try {
    copy($root . '/index.php', $tmp . '/index.php');
    foreach (['spaces-ui.css', 'style.css'] as $name) copy($root . '/public/' . $name, $tmp . '/public/' . $name);
    file_put_contents($tmp . '/public/private.php', 'PRIVATE_PHP_MARKER');
    file_put_contents($tmp . '/outside.css', 'TRAVERSAL_MARKER');
    file_put_contents($tmp . '/config/routes.php', '<?php return [];');
    // No bootstrap exists: an unexpected application route cannot connect to a database.
    $listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$listener) throw new RuntimeException($error);
    $address = stream_socket_get_name($listener, false);
    fclose($listener);
    $server = proc_open([PHP_BINARY, '-S', $address, '-t', $tmp, $tmp . '/index.php'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $tmp);
    if (!is_resource($server)) throw new RuntimeException('Unable to start server');
    $socket = false;
    for ($i = 0; $i < 100 && !$socket; $i++) {
        $socket = @stream_socket_client('tcp://' . $address, $errno, $error, 0.1);
        if (!$socket) usleep(20000);
    }
    if (!$socket) throw new RuntimeException('Server did not start');
    fclose($socket);
    $request = static function (string $path) use ($address): array {
        $socket = stream_socket_client('tcp://' . $address, $errno, $error, 2);
        if (!$socket) throw new RuntimeException($error);
        fwrite($socket, "GET $path HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\n\r\n");
        $response = stream_get_contents($socket);
        fclose($socket);
        [$headers, $body] = explode("\r\n\r\n", $response, 2);
        preg_match('#^HTTP/1\.[01] (\d+)#', $headers, $status);
        preg_match('/^Content-Type:\s*([^\r\n]+)/mi', $headers, $type);
        return [(int)($status[1] ?? 0), trim($type[1] ?? ''), $body];
    };
    $check = static function (bool $ok, string $label) use (&$checks, &$failures): void {
        $checks++;
        if (!$ok) $failures++;
        echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
    };
    [$status, $mime, $body] = $request('/public/spaces-ui.css');
    $check($status === 200, "spaces CSS status 200 (actual $status)");
    $check($mime === 'text/css; charset=UTF-8', "spaces CSS MIME (actual $mime)");
    $check($body === file_get_contents($root . '/public/spaces-ui.css'), 'spaces CSS exact bytes');
    [$status, $mime, $body] = $request('/public/style.css');
    $check($status === 200 && $mime === 'text/css; charset=UTF-8' && $body === file_get_contents($root . '/public/style.css'), 'existing style CSS unchanged');
    foreach (['/public/private.php', '/public/%2e%2e/outside.css', '/public/assets/%2e%2e/%2e%2e/outside.css'] as $path) {
        [$status, , $body] = $request($path);
        $check($status === 404 && !str_contains($body, 'MARKER'), "$path denied");
    }
    echo "$checks checks, $failures failures\n";
} finally {
    if (is_resource($server)) {
        proc_terminate($server);
        foreach ($pipes as $pipe) fclose($pipe);
        proc_close($server);
    }
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    rmdir($tmp);
}
exit($failures === 0 ? 0 : 1);
