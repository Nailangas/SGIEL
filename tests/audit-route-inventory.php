<?php
// Static inventory only: never executes the browser driver or loads application configuration.
if ($argc === 2 && $argv[1] === '--help') {
    echo "Usage: php tests/audit-route-inventory.php [--help]\n";
    exit(0);
}
if ($argc !== 1) {
    fwrite(STDERR, "Invalid option. Use --help.\n");
    exit(2);
}
$routes = require __DIR__ . '/../config/routes.php';
$driver = file_get_contents(__DIR__ . '/full-app-isolated-browser.cjs');
// Only quoted source literals beginning with an absolute path are considered.
// Skip comments; escaped content and interpolated path components remain unknown.
preg_match_all('~//[^\r\n]*|/\*[\s\S]*?\*/|([\'"`])((?:\\\\[\s\S]|(?!\1)[^\\\\])*)\1~', $driver, $matches, PREG_SET_ORDER);
$literals = [];
foreach ($matches as $match) {
    if (!isset($match[2]) || !str_starts_with($match[2], '/')) continue;
    $value = $match[2];
    $cut = strcspn($value, '?$\\#');
    $base = substr($value, 0, $cut);
    // An interpolation before a query can extend the path, so do not assert it.
    if ($cut < strlen($value) && $value[$cut] !== '?' && $value[$cut] !== '#') continue;
    $literals[$base] = true;
}
$items = [];
$counts = ['paths' => count($routes), 'GET' => 0, 'POST' => 0, 'methodPaths' => 0, 'literalReference' => 0, 'notEstablished' => 0];
$actions = [];
foreach ($routes as $path => $methods) {
    foreach ($methods as $method => [$action, $roles]) {
        $found = isset($literals[$path]);
        $items[] = ['path' => $path, 'method' => $method, 'action' => $action, 'roles' => $roles, 'literalReference' => $found];
        $counts[$method] = ($counts[$method] ?? 0) + 1;
        $counts['methodPaths']++;
        $counts[$found ? 'literalReference' : 'notEstablished']++;
        $actions[$action][$path] = true;
    }
}
$aliases = [];
foreach ($actions as $action => $paths) {
    if (count($paths) > 1) $aliases[$action] = array_keys($paths);
}
echo json_encode([
    'warning' => 'Static driver literals only: false means NOT ESTABLISHED, not uncovered. Dynamic paths, queries, BASE_PATH and journeys are not runtime evidence; methods are not established by path literals. Declared method/path combinations are not screens.',
    'counts' => $counts,
    'aliases' => $aliases,
    'routes' => $items,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
