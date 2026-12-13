<?php
require_once __DIR__ . '/../lib/Seed/IntegralSimulationWorkspace.php';

function check($condition, $message) { if (!$condition) { throw new RuntimeException($message); } }
function rejects($callback) { try { $callback(); } catch (Throwable $e) { return; } throw new RuntimeException('Expected rejection'); }

$w = IntegralSimulationWorkspace::create();
$root = $w->root();
$w->write('nested/file.txt', 'hello');
check(file_get_contents($root . '/nested/file.txt') === 'hello', 'write');
$outside = sys_get_temp_dir() . '/integral-outside-' . bin2hex(random_bytes(12));
file_put_contents($outside, 'unchanged');
try {
    rejects(function () use ($w, $outside) { $w->write('../' . basename($outside), 'changed'); });
    rejects(function () use ($w, $outside) { $w->write($outside, 'changed'); });
    check(file_get_contents($outside) === 'unchanged', 'outside changed');
    $marker = $root . '/.ownership';
    $token = file_get_contents($marker);
    unlink($marker);
    rejects(function () use ($w) { $w->cleanup(); });
    check(file_exists($root . '/nested/file.txt'), 'missing marker deleted content');
    file_put_contents($marker, 'wrong');
    rejects(function () use ($w) { $w->cleanup(); });
    check(file_exists($root . '/nested/file.txt'), 'bad marker deleted content');
    file_put_contents($marker, $token);
    $link = $root . '/link';
    if (function_exists('symlink') && @symlink($outside, $link)) {
        rejects(function () use ($w) { $w->write('link', 'changed'); });
        rejects(function () use ($w) { $w->cleanup(); });
        check(file_get_contents($outside) === 'unchanged', 'symlink target changed');
        check(file_exists($root . '/nested/file.txt'), 'symlink rejection deleted content');
        unlink($link);
    } else { echo "SKIP symlink: unavailable or insufficient privileges\n"; }
    $w->cleanup();
    $w->cleanup();
    check(!file_exists($root), 'cleanup');
} finally {
    unlink($outside);
}
$callbackRoot = null;
try {
    IntegralSimulationWorkspace::run(function ($workspace) use (&$callbackRoot) {
        $callbackRoot = $workspace->root();
        $workspace->write('file', 'data');
        throw new RuntimeException('callback failure');
    });
    throw new RuntimeException('callback did not throw');
} catch (RuntimeException $e) { check($e->getMessage() === 'callback failure', 'wrong callback exception'); }
check($callbackRoot !== null && !file_exists($callbackRoot), 'callback cleanup');
echo "OK integral simulation workspace\n";
