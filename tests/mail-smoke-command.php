<?php
declare(strict_types=1);

// Offline CLI argument checks only. No --send invocation, private config or network.
$checks = $failures = 0;
function smokeCheck(bool $ok, string $label): void
{
    global $checks, $failures;
    ++$checks;
    $failures += $ok ? 0 : 1;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
}
$root = dirname(__DIR__);
$usage = "Usage: php scripts/test-mail.php --send --recipient=ADDRESS\n"
    . "Manual SMTP test only; requires enabled=true in local configuration.\n"
    . "Options: --send (explicit delivery consent), --recipient=ADDRESS, --help\n";
$cases = [
    [[], 2, $usage],
    [['--help'], 0, $usage],
    [['--recipient=recipient@example.test'], 2, $usage],
    [['--recipient=invalid'], 2, "ERROR: Invalid recipient.\n"],
    [["--recipient=recipient@example.test\r\nInjected: value"], 2, "ERROR: Invalid recipient.\n"],
    [['--unknown'], 2, $usage],
    [['--recipient=one@example.test', '--recipient=two@example.test'], 2, $usage],
];
try {
    foreach ($cases as $i => [$args, $expectedExit, $expectedOutput]) {
        // OS/PHP sandbox: child can read scripts only, not config or vendor.
        $command = array_merge([PHP_BINARY, '-n', '-d', 'open_basedir=' . $root . '/scripts',
            '-d', 'display_errors=0', '-d', 'log_errors=0', $root . '/scripts/test-mail.php'], $args);
        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
        if (!is_resource($process)) {
            throw new RuntimeException();
        }
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        smokeCheck($exit === $expectedExit, 'case ' . ($i + 1) . ' exact exit');
        smokeCheck($stdout === $expectedOutput, 'case ' . ($i + 1) . ' exact sanitized stdout');
        smokeCheck($stderr === '', 'case ' . ($i + 1) . ' empty stderr');
    }
} catch (Throwable) {
    smokeCheck(false, 'offline subprocess execution');
}
echo "CHECKS $checks\nFAILURES $failures\n";
exit($failures === 0 ? 0 : 1);
