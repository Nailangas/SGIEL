<?php
declare(strict_types=1);

function check(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
}
function run(array $command): array {
    $process = proc_open($command, [['pipe','r'], ['pipe','w'], ['pipe','w']], $pipes);
    check(is_resource($process), 'process start');
    fclose($pipes[0]); $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
    return [proc_close($process), $out, $err];
}
function tokens(string $source): array {
    $result = [];
    foreach (token_get_all("<?php ".$source) as $token) {
        if (is_array($token)) {
            if (in_array($token[0], [T_OPEN_TAG, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) continue;
            $result[] = [$token[0], $token[1]];
        } else $result[] = $token;
    }
    return $result;
}
function between(string $source, string $start, string $end): string {
    check(substr_count($source, $start) === 1 && substr_count($source, $end) === 1, 'unique body boundaries');
    $a = strpos($source, $start) + strlen($start); $b = strpos($source, $end, $a);
    check($b !== false, 'ordered body boundaries');
    return substr($source, $a, $b - $a);
}
$root = dirname(__DIR__);
[$code, $old, $err] = run(['git', '-C', $root, 'show', 'HEAD:tests/fixtures/full-app-isolated-runtime.php']);
check($code === 0 && $err === '' && $old !== '', 'read HEAD runtime');
$currentPath = $root.'/tests/fixtures/full-app-isolated-runtime.php';
$current = file_get_contents($currentPath);
$helper = file_get_contents($root.'/tests/fixtures/full-app-synthetic-fixture.php');
check(is_string($current) && is_string($helper), 'read fixtures');
// Fail closed if either CLI guard changes, before executing either script.
$guard = <<<'PHP'
<?php
declare(strict_types=1);

// Parent-run only: this creates and destroys an owned disposable MySQL instance.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
$mode = $argv[1] ?? '';
if (!in_array($mode, ['--smoke', '--audit'], true) || array_slice($argv, 1) !== [$mode, '--mysqld='.MYSQLD]) {
    fwrite(STDERR, "Usage: php tests/fixtures/full-app-isolated-runtime.php --smoke|--audit --mysqld=".MYSQLD."\n");
    exit(1);
}
PHP;
check(str_starts_with($old, $guard) && str_starts_with($current, $guard), 'safe CLI guards');
$start = 'NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($mode, $repo, $mirror): void {';
$end = "        if (\$mode === '--audit') runAudit";
$oldBody = between($old, $start, $end);
$helperBody = between($helper, 'function createFullAppSyntheticFixture(NativeMysqlFactory $owner): array {', "        return compact('db', 'port', 'dbPassword', 'loginPassword', 'directorId', 'fixtureIds');");
check(tokens($oldBody) === tokens($helperBody), 'extracted fixture body differs from HEAD');
$expectedCall = <<<'PHP'
require_once __DIR__.'/full-app-synthetic-fixture.php';
['db'=>$db, 'port'=>$port, 'dbPassword'=>$dbPassword, 'loginPassword'=>$loginPassword, 'directorId'=>$directorId, 'fixtureIds'=>$fixtureIds] = createFullAppSyntheticFixture($owner);
PHP;
check(tokens(between($current, $start, $end)) === tokens($expectedCall), 'fixture wiring differs');
$synthetic = '$x = 1;';
check(tokens($synthetic) !== tokens('$x = 2;'), 'synthetic mutation must be detected');
$dir = sys_get_temp_dir().'/sgiel-preservation-'.bin2hex(random_bytes(16));
check(mkdir($dir, 0700), 'create owned temp');
$oldPath = $dir.'/runtime.php';
try {
    check(file_put_contents($oldPath, $old) === strlen($old), 'write HEAD temp');
    foreach ([['--help'], ['--invalid'], ['--smoke'], ['--audit','--invalid']] as $args) {
        $before = run([PHP_BINARY, $oldPath, ...$args]);
        $after = run([PHP_BINARY, $currentPath, ...$args]);
        check($before === $after && $before[0] === 1 && $before[1] === '' && str_starts_with($before[2], 'Usage: '), 'CLI '.implode(' ', $args));
    }
} finally {
    if (is_file($oldPath)) unlink($oldPath);
    rmdir($dir);
}
echo "PASS fixture body and 4 offline CLI differentials\n";
