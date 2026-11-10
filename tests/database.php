<?php
declare(strict_types=1);
// Exercise the public adapter in fresh CLI processes; never connect to a database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$tmp = $root . '/storage/db-config-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);
copy($root . '/config/Database.php', $tmp . '/Database.php');
$cases = [
    'missing credentials' => [null, null, null],
    'implicit root rejected' => ['root', 'test-only', null],
    'explicit root rejected' => ['root', 'test-only', ['SGIEL_DB_USER' => 'root', 'SGIEL_DB_PASSWORD' => 'test-only']],
    'blank password rejected' => ['sgiel_app', '', null],
];
$failed = false;
try {
    foreach ($cases as $label => [$user, $password, $local]) {
        if ($local !== null) file_put_contents($tmp . '/local.php', '<?php return ' . var_export($local, true) . ';');
        elseif (is_file($tmp . '/local.php')) unlink($tmp . '/local.php');
        $code = 'putenv("SGIEL_DB_USER"); putenv("SGIEL_DB_PASSWORD");';
        if ($user !== null) $code .= 'putenv(' . var_export('SGIEL_DB_USER=' . $user, true) . ');';
        if ($password !== null) $code .= 'putenv(' . var_export('SGIEL_DB_PASSWORD=' . $password, true) . ');';
        $code .= 'require ' . var_export($tmp . '/Database.php', true) . '; try { Database::getConexion(); exit(2); } catch (RuntimeException $e) { if ($e instanceof PDOException) { fwrite(STDERR,"Unexpected database connection attempt"); exit(3); } echo "REJECTED\n"; }';
        $process = proc_open([PHP_BINARY, '-r', $code], [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']], $pipes);
        if (!is_resource($process)) throw new RuntimeException('Probe process unavailable');
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]); fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]); fclose($pipes[2]);
        $exit = proc_close($process);
        if ($exit !== 0 || $stdout !== "REJECTED\n" || $stderr !== '') throw new RuntimeException("FAIL: $label (exit $exit): $stdout $stderr");
        echo "PASS: $label\n";
    }
    echo "OK: 4 configuration checks; no database access.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL); $failed = true;
} finally {
    foreach (glob($tmp . '/*') as $file) unlink($file);
    rmdir($tmp);
}
exit($failed ? 1 : 0);
