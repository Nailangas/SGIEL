<?php
declare(strict_types=1);
// Runs an exact copy of the production CLI entry point with an isolated SQLite adapter.
$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/sgiel-cron-cli-' . bin2hex(random_bytes(6));
$checks = 0; $failed = 0;
function opsCheck(bool $ok, string $label): void {
    global $checks, $failed;
    ++$checks; if (!$ok) ++$failed;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
}
try {
    $source = file_get_contents($root . '/bin/cron.php');
    $acceptance = file_get_contents($root . '/tests/cron-mvp-acceptance.php');
    $start = strpos($acceptance, 'function cronFixture(): PDO');
    $end = strpos($acceptance, '/** Complete observable fixture state');
    if ($source === false || $start === false || $end === false) throw new RuntimeException('Fixture manifest missing');
    mkdir($tmp, 0700); mkdir($tmp . '/bin'); mkdir($tmp . '/config');
    file_put_contents($tmp . '/bin/cron.php', $source);
    $bootstrap = "<?php\nrequire_once " . var_export($root . '/models/CronAutomations.php', true) . ";\nrequire_once " . var_export($root . '/models/VacancyReservations.php', true) . ";\n" . substr($acceptance, $start, $end - $start) . "\nclass Database { public static function getConexion(): PDO { \$db=cronFixture(); \$db->exec(\"INSERT INTO jornada (estado_jornada,fecha) VALUES ('Abierta','2000-01-01')\"); return \$db; } }\n";
    file_put_contents($tmp . '/config/bootstrap.php', $bootstrap);
    $proc = proc_open([PHP_BINARY, $tmp . '/bin/cron.php'], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes, $tmp);
    if (!is_resource($proc)) throw new RuntimeException('CLI process unavailable');
    fclose($pipes[0]); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $code=proc_close($proc);
    $expected="=== SGIEL CRONJOB NOCTURNO EJECUTADO CON ÉXITO ===\n- CU-40 Jornadas abiertas pasadas a inconclusas: 1\n- CU-38 Alertas por vencimiento de seguros EBY: 0\n- CU-50 Alertas por apto físico vencido: 0\n- CU-51 Alertas por omisión de asistencia en sala: 0\n- CU-39 Alertas por inasistencias reiteradas: 0\n- CU-41 Vacantes expiradas y promovidas en FIFO: 0\n=================================================\n";
    opsCheck($code === 0, 'production CLI exit 0');
    opsCheck($out === $expected, 'production CLI exact stdout and observable count');
    opsCheck($err === '', 'production CLI exact empty stderr');
} catch (Throwable $e) { fwrite(STDERR, get_class($e).': '.$e->getMessage()."\n"); ++$failed; }
finally {
    foreach ([$tmp.'/bin/cron.php',$tmp.'/config/bootstrap.php'] as $file) if (is_file($file)) unlink($file);
    foreach ([$tmp.'/bin',$tmp.'/config',$tmp] as $dir) if (is_dir($dir)) rmdir($dir);
}
echo "CHECKS $checks FAILURES $failed\n"; exit($failed ? 1 : 0);
