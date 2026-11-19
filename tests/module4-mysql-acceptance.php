<?php
declare(strict_types=1);
/** Safe CLI: php tests/module4-mysql-acceptance.php --owned-mysql
 * Synthetic loopback only. No ambient DSN/configuration, SMTP or migration runner.
 */
$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    ++$checks;
    echo "PASS $label\n";
}
try {
    check(is_file(__DIR__ . '/fixtures/module4-mysql-native-worker.php'), 'owned native lifecycle implementation exists');
    require __DIR__ . '/fixtures/module4-mysql-native-worker.php';
    if ($argc !== 2 || $argv[1] !== '--owned-mysql') throw new RuntimeException('Usage: php tests/module4-mysql-acceptance.php --owned-mysql');
    module4NativeAcceptance();
    echo "CHECKS $checks FAILURES 0\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    echo "CHECKS $checks FAILURES 1\n";
    exit(1);
}
