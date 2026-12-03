<?php
// Public CLI contract; the route map is pure data, not application bootstrap.
$script = __DIR__ . '/audit-route-inventory.php';
function runInventory(array $args): array {
    global $script;
    $process = proc_open(array_merge([PHP_BINARY, $script], $args), [
        0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
    ], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Cannot start inventory');
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($process), $stdout, $stderr];
}
function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
try {
    [$exit, $out, $err] = runInventory([]);
    check($exit === 0 && $err === '', 'normal exit/stderr');
    $result = json_decode($out, true, 512, JSON_THROW_ON_ERROR);
    check(is_array($result) && isset($result['routes'], $result['counts'], $result['warning']), 'JSON shape');
    check($result['warning'] === 'Static driver literals only: false means NOT ESTABLISHED, not uncovered. Dynamic paths, queries, BASE_PATH and journeys are not runtime evidence; methods are not established by path literals. Declared method/path combinations are not screens.', 'path-only warning');
    $map = require __DIR__ . '/../config/routes.php';
    $expected = [];
    $counts = ['paths' => count($map), 'GET' => 0, 'POST' => 0, 'methodPaths' => 0, 'literalReference' => 0, 'notEstablished' => 0];
    foreach ($map as $path => $methods) foreach ($methods as $method => [$action, $roles]) {
        $expected[$method . ' ' . $path] = [$path, $method, $action, $roles];
        $counts[$method]++;
        $counts['methodPaths']++;
    }
    $seen = []; $pathReferences = [];
    foreach ($result['routes'] as $item) {
        check(isset($item['path'], $item['method'], $item['action'], $item['roles'], $item['literalReference']) && is_bool($item['literalReference']), 'route shape');
        $key = $item['method'] . ' ' . $item['path'];
        check(isset($expected[$key]) && !isset($seen[$key]), 'unexpected or duplicate ' . $key);
        check([$item['path'], $item['method'], $item['action'], $item['roles']] === $expected[$key], 'route mismatch ' . $key);
        if (array_key_exists($item['path'], $pathReferences)) check($pathReferences[$item['path']] === $item['literalReference'], 'reference must be path-only');
        $pathReferences[$item['path']] = $item['literalReference'];
        $seen[$key] = true;
        $counts[$item['literalReference'] ? 'literalReference' : 'notEstablished']++;
    }
    check(count($seen) === count($expected), 'missing combinations');
    check($result['counts'] === $counts, 'counts do not match route map and references');
    check($counts === ['paths' => 94, 'GET' => 63, 'POST' => 61, 'methodPaths' => 124, 'literalReference' => 73, 'notEstablished' => 51], 'inventory baseline changed');
    [$exit, $out, $err] = runInventory(['--help']);
    check($exit === 0 && $err === '' && $out === "Usage: php tests/audit-route-inventory.php [--help]\n", 'help streams/exit');
    [$exit, $out, $err] = runInventory(['--bad']);
    check($exit === 2 && $out === '' && $err === "Invalid option. Use --help.\n", 'invalid option streams/exit');
    echo "PASS: 124 route combinations and CLI streams; references are path-only.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL: ' . $e->getMessage() . "\n");
    exit(1);
}
