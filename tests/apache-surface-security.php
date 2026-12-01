<?php
declare(strict_types=1);
/**
 * Read-only HTTP surface security check against local Apache (/SGIEL).
 * Verifies .htaccess blocks internal directories, configs, backups, and dotfiles
 * while allowing public login and static assets. Zero writes or mutations.
 */

$base = rtrim((string)(getenv('SGIEL_BASE_URL') ?: 'http://127.0.0.1/SGIEL'), '/');
$passed = 0;
$failed = 0;

$fetchStatus = static function (string $url): int {
    $ctx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 3,
        ],
    ]);
    @file_get_contents($url, false, $ctx);
    $headers = $http_response_header ?? [];
    if (isset($headers[0]) && preg_match('#HTTP/\S+\s+(\d{3})#', $headers[0], $m)) {
        return (int)$m[1];
    }
    return 0;
};

$check = static function (bool $ok, string $label, string $detail = '') use (&$passed, &$failed): void {
    if ($ok) {
        $passed++;
        echo "PASS $label\n";
    } else {
        $failed++;
        fwrite(STDERR, "FAIL $label" . ($detail !== '' ? ": $detail" : '') . "\n");
    }
};

$loginStatus = $fetchStatus($base . '/login');
if ($loginStatus === 0) {
    fwrite(STDERR, "SKIP Apache not reachable at $base\n");
    exit(0);
}
$check($loginStatus === 200, 'GET /login returns 200', "got $loginStatus");
$check($fetchStatus($base . '/public/style.css') === 200, 'GET /public/style.css returns 200');
$check($fetchStatus($base . '/public/sgiel-ui.js') === 200, 'GET /public/sgiel-ui.js returns 200');

$blockedPaths = [
    '/config/local.php',
    '/config/Database.php',
    '/phpstan.neon',
    '/composer.json',
    '/README.md',
    '/tests/browser.cjs',
    '/storage/',
    '/database/schema.sql',
    '/odd/',
    '/.git/HEAD',
    '/controllers/AuthController.php',
    '/models/Usuario.php',
];

foreach ($blockedPaths as $path) {
    $st = $fetchStatus($base . $path);
    $check(in_array($st, [403, 404], true), "blocked $path returns 403/404", "got $st");
}

echo "CHECKS " . ($passed + $failed) . " FAILURES $failed\n";
exit($failed > 0 ? 1 : 0);
