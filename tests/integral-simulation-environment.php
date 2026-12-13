<?php
declare(strict_types=1);

$runtime = __DIR__.'/fixtures/integral-simulation-runtime.php';
function invoke(string $runtime, array $args): array {
    $p = proc_open([PHP_BINARY, $runtime, ...$args], [['pipe','r'],['pipe','w'],['pipe','w']], $pipes);
    if (!is_resource($p)) throw new RuntimeException('spawn');
    fclose($pipes[0]); $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
    return [proc_close($p), $out, $err];
}
function expect(bool $condition, string $label): void {
    if (!$condition) { fwrite(STDERR, "FAIL $label\n"); exit(1); }
}
[$code,$out,$err] = invoke($runtime, ['--help']);
expect($code === 0 && str_contains($out, '--check') && str_contains($out, '--demo') && $err === '', 'help');
[$code,$out,$err] = invoke($runtime, ['--check']);
expect($code === 0 && str_contains($out, 'capability_only') && $err === '', 'check');
foreach ([[], ['--demo','--db=SGIEL'], ['--demo','--base-url=http://127.0.0.1:3306/'], ['--demo','--root=/tmp'], ['--demo','--observe-seconds=4'], ['--demo','--observe-seconds=121'], ['--check','--root=/tmp'], ['--help','extra']] as $args) {
    [$code,$out,$err] = invoke($runtime, $args);
    expect($code !== 0 && $out === '' && $err === "Invalid arguments. See --help.\n", 'reject '.implode(' ', $args));
}
$helper = __DIR__.'/fixtures/full-app-synthetic-fixture.php';
$p = proc_open([PHP_BINARY, '-r', 'require $argv[1]; echo function_exists("createFullAppSyntheticFixture") ? "callable" : "missing";', $helper], [['pipe','r'],['pipe','w'],['pipe','w']], $pipes);
if (!is_resource($p)) throw new RuntimeException('spawn');
fclose($pipes[0]); $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
$err = stream_get_contents($pipes[2]); fclose($pipes[2]); $code = proc_close($p);
expect($code === 0 && $out === 'callable' && $err === '', 'fixture helper is inert and callable');
echo "PASS 11 offline CLI checks\n";
