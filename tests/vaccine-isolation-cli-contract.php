<?php
declare(strict_types=1);
$script = __DIR__ . '/vaccine-pending-alerts.php';
function runCase(string $arg): array {
    global $script;
    $p = proc_open([PHP_BINARY, $script, $arg], [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']], $pipes);
    if (!is_resource($p)) throw new RuntimeException('Could not start subprocess');
    fclose($pipes[0]); $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
    return [proc_close($p), $out, $err];
}
function checkCase(bool $ok, string $name): void {
    if (!$ok) throw new RuntimeException('FAIL ' . $name);
    echo "PASS $name\n";
}
[$code, $out, $err] = runCase('--help');
checkCase($code === 0 && $out === "Usage: php tests/vaccine-pending-alerts.php [--isolated-only|--help]\nWARNING: default execution probes local MySQL. --isolated-only skips that probe.\n" && $err === '', 'help');
[$code, $out, $err] = runCase('--bad');
checkCase($code === 2 && $out === '' && $err === "Unknown option. Use --help.\n", 'unknown option');
[$code, $out, $err] = runCase('--isolated-only');
checkCase($code === 0 && $err === '' && substr_count($out, "PASS ") === 110 && str_ends_with($out, "NOT RUN: local MySQL probe (skipped)\nALL 110 CHECKS PASSED\n"), 'isolated SQLite checks and explicit skip');
echo "ALL 3 CONTRACT CHECKS PASSED\n";
