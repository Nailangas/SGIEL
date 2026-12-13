<?php
declare(strict_types=1);

// Offline capability preflight only. The demonstration remains deliberately disabled.
$usage = "Usage: php tests/fixtures/integral-simulation-runtime.php --help|--check|--demo [--observe-seconds=5..120]\n";
$args = array_slice($argv, 1);
$validDemo = count($args) === 1 && $args[0] === '--demo';
if (count($args) === 2 && $args[0] === '--demo' && preg_match('/^--observe-seconds=([0-9]+)$/D', $args[1], $match)) {
    $seconds = (int)$match[1];
    $validDemo = $seconds >= 5 && $seconds <= 120;
}
if ($args === ['--help']) { echo $usage; exit(0); }
if ($args === ['--check']) {
    $repo = dirname(__DIR__, 2);
    $chromium = $repo.'/storage/playwright-browsers/chromium-1254/chrome-win64/chrome.exe';
    $mysql = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
    echo json_encode(['mode'=>'capability_only', 'php'=>true, 'pdo_mysql'=>extension_loaded('pdo_mysql'),
        'windows'=>PHP_OS_FAMILY === 'Windows', 'mysqld'=>is_file($mysql) && !is_link($mysql),
        'chromium'=>is_file($chromium) && !is_link($chromium),
        'playwright'=>is_file($repo.'/node_modules/@playwright/test/package.json'),
        'demo_available'=>false], JSON_THROW_ON_ERROR)."\n";
    exit(0);
}
if ($validDemo) {
    fwrite(STDERR, "Demonstration unavailable: isolation and lifecycle implementation pending.\n");
    exit(1);
}
fwrite(STDERR, "Invalid arguments. See --help.\n");
exit(1);
