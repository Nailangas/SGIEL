<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
$checks = 0; $failures = 0;
function checkConfig(bool $ok, string $name): void { global $checks, $failures; ++$checks; if (!$ok) ++$failures; echo ($ok ? 'PASS ' : 'FAIL ') . $name . "\n"; }
$dir = sys_get_temp_dir() . '/sgiel-mail-config-' . bin2hex(random_bytes(8));
mkdir($dir);
$file = $dir . '/mail.php';
file_put_contents($file, "<?php return ['enabled'=>true,'local'=>false,'host'=>'fixture.example.test','port'=>587,'encryption'=>'starttls','username'=>'fixture','password'=>'fixture','from_address'=>'fixture@example.test','from_name'=>'Fixture'];");
try {
    putenv('SGIEL_MAIL_HOST'); putenv('SGIEL_MAIL_ENABLED'); putenv('SGIEL_MAIL_CONFIG_FILE=' . $file);
    $property = new ReflectionProperty(MailTransport::class, 'config');
    $recovery = $property->getValue(mailTransport());
    try { $kiosk = $property->getValue(KioskMailTransportFactory::fromRuntime()->forRecipient('one@example.test')); } catch (Throwable) { $kiosk = []; }
    checkConfig(($recovery['host'] ?? '') === 'fixture.example.test' && $recovery === $kiosk, 'external file used by recovery and kiosk');
    putenv('SGIEL_MAIL_ENABLED=1'); putenv('SGIEL_MAIL_HOST=env.example.test');
    $recovery = $property->getValue(mailTransport());
    $kiosk = $property->getValue(KioskMailTransportFactory::fromRuntime()->forRecipient('one@example.test'));
    checkConfig(($recovery['host'] ?? '') === 'env.example.test' && $recovery === $kiosk, 'environment overrides external file for both');
    putenv('SGIEL_MAIL_ENABLED'); putenv('SGIEL_MAIL_HOST'); putenv('SGIEL_MAIL_CONFIG_FILE=' . $dir . '/missing.php');
    $recovery = $property->getValue(mailTransport());
    try { KioskMailTransportFactory::fromRuntime()->forRecipient('one@example.test'); $rejected = false; } catch (DomainException) { $rejected = true; }
    checkConfig(($recovery['enabled'] ?? false) !== true && $rejected, 'missing explicit file fails closed');
    mkdir($dir . '/services'); mkdir($dir . '/config');
    copy(__DIR__ . '/../services/MailConfiguration.php', $dir . '/services/MailConfiguration.php');
    copy(__DIR__ . '/../services/KioskMailTransportFactory.php', $dir . '/services/KioskMailTransportFactory.php');
    file_put_contents($dir . '/config/mail-path.php', '<?php return ' . var_export($file, true) . ';');
    file_put_contents($dir . '/config/mail.php', "<?php return ['enabled'=>true,'local'=>false,'host'=>'legacy.example.test'];");
    $runner = <<<'PHP'
<?php
putenv('USERPROFILE'); putenv('HOME'); putenv('SGIEL_MAIL_CONFIG_FILE'); putenv('SGIEL_MAIL_HOST'); putenv('SGIEL_MAIL_ENABLED');
require $argv[1] . '/services/MailTransport.php';
require $argv[2] . '/services/KioskMailTransportFactory.php';
$bootstrap = file_get_contents($argv[1] . '/config/bootstrap.php');
preg_match('/function mailTransport\(\): MailTransport\s*\{[^}]*\}/', $bootstrap, $match);
eval($match[0]);
$p = new ReflectionProperty(MailTransport::class, 'config');
$a = $p->getValue(mailTransport());
try { $b = $p->getValue(KioskMailTransportFactory::fromRuntime()->forRecipient('one@example.test')); $rejected = false; } catch (Throwable) { $b = []; $rejected = true; }
echo json_encode([($a['host'] ?? '') === 'fixture.example.test', $a === $b, $rejected, ($a['enabled'] ?? false) !== true]);
PHP;
    file_put_contents($dir . '/runner.php', $runner);
    $process = proc_open([PHP_BINARY, $dir . '/runner.php', dirname(__DIR__), $dir], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes);
    fclose($pipes[0]); $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $exit = proc_close($process);
    checkConfig($exit === 0 && $err === '' && $out === '[true,true,false,false]', 'pointer selects synthetic external before legacy with both homes unset for both factories');
    file_put_contents($dir . '/config/mail-path.php', "<?php return 'relative.php';");
    $process = proc_open([PHP_BINARY, $dir . '/runner.php', dirname(__DIR__), $dir], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes);
    fclose($pipes[0]); $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $exit = proc_close($process);
    checkConfig($exit === 0 && $err === '' && $out === '[false,true,true,true]', 'invalid pointer fails closed rather than legacy');
} finally {
    putenv('SGIEL_MAIL_CONFIG_FILE'); putenv('SGIEL_MAIL_ENABLED'); putenv('SGIEL_MAIL_HOST');
    foreach (['runner.php','services/MailConfiguration.php','services/KioskMailTransportFactory.php','config/mail-path.php','config/mail.php'] as $path) if (is_file($dir . '/' . $path)) unlink($dir . '/' . $path);
    if (is_dir($dir . '/services')) rmdir($dir . '/services');
    if (is_dir($dir . '/config')) rmdir($dir . '/config');
    unlink($file); rmdir($dir);
}
echo "CHECKS $checks FAILURES $failures\n"; exit($failures ? 1 : 0);
