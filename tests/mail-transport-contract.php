<?php
declare(strict_types=1);
// Synthetic offline contract only: no bootstrap, vendor, private config or network.
$checks = $failures = 0;
function check(bool $ok, string $label): void {
    global $checks, $failures;
    ++$checks;
    if (!$ok) { ++$failures; }
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
}
$service = dirname(__DIR__) . '/services/MailTransport.php';
if (!is_file($service)) {
    check(false, 'MailTransport public service exists');
    echo "CHECKS $checks FAILURES $failures\n";
    exit(1);
}
require_once $service;
final class MailSpy {
    public const ENCRYPTION_STARTTLS = 'tls';
    public array $calls = [];
    public mixed $Host, $Port, $SMTPAuth, $SMTPAutoTLS, $Username, $Password, $SMTPSecure,
        $Timeout, $SMTPDebug, $CharSet, $Subject, $Body;
    private ?object $smtp = null;
    public function getSMTPInstance(): object { return $this->smtp ??= (object) ['Timelimit'=>300]; }
    public bool $result = true;
    public bool $throws = false;
    public function isSMTP(): void { $this->calls[] = ['smtp']; }
    public function setFrom(string $email, string $name): bool { $this->calls[] = ['from', $email, $name]; return true; }
    public function addAddress(string $email): bool { $this->calls[] = ['to', $email]; return true; }
    public function isHTML(bool $html): void { $this->calls[] = ['html', $html]; }
    public function send(): bool {
        $this->calls[] = ['send'];
        if ($this->throws) { throw new RuntimeException('synthetic-password sender@example.test body OTP-123456'); }
        return $this->result;
    }
}
$config = ['enabled'=>true, 'host'=>'smtp.gmail.com', 'port'=>587, 'encryption'=>'starttls',
    'username'=>'sender@example.test', 'password'=>'synthetic-password',
    'from_address'=>'sender@example.test', 'from_name'=>'SGIEL'];
$created = [];
$factoryConfigs = [];
$factory = function (array $config) use (&$created, &$factoryConfigs): object {
    $factoryConfigs[] = $config;
    return $created[] = new MailSpy();
};
function rejected(callable $op, string $type, string $message, string $label): void {
    $caught = null;
    ob_start();
    try { $op(); } catch (Throwable $e) { $caught = $e; }
    $output = ob_get_clean();
    check($caught !== null && get_class($caught) === $type && $caught->getMessage() === $message
        && $caught->getPrevious() === null && $output === '', $label);
}
foreach ([[], array_replace($config, ['enabled'=>false]), array_replace($config, ['enabled'=>'true'])] as $disabled) {
    rejected(fn() => (new MailTransport($disabled, $factory))->send('to@example.test', 'Subject', 'Body'),
        RuntimeException::class, 'Mail transport is disabled.', 'disabled/default fail closed silently');
}
check($created === [], 'disabled never creates adapter');
$invalid = [
    ['host'=>''], ['host'=>"smtp.example.test\r\nBcc:x"], ['host'=>'https://smtp.example.test'], ['host'=>'bad host'],
    ['port'=>465], ['port'=>'587'], ['encryption'=>'none'], ['encryption'=>'ssl'],
    ['username'=>''], ['username'=>"sender@example.test\n"], ['password'=>''],
    ['from_address'=>'invalid'], ['from_address'=>"sender@example.test\r\nBcc:x"],
    ['from_name'=>"SGIEL\nBcc:x"],
];
foreach ($invalid as $i=>$patch) {
    rejected(fn() => (new MailTransport(array_replace($config, $patch), $factory))->send('to@example.test', 'Subject', 'Body'),
        InvalidArgumentException::class, 'Invalid mail configuration.', "invalid configuration #$i");
}
foreach (['invalid', "to@example.test\r\nBcc:x", "to@example.test\n"] as $recipient) {
    rejected(fn() => (new MailTransport($config, $factory))->send($recipient, 'Subject', 'Body'),
        InvalidArgumentException::class, 'Invalid mail message.', 'invalid recipient rejected');
}
rejected(fn() => (new MailTransport($config, $factory))->send('to@example.test', "Subject\r\nBcc:x", 'Body'),
    InvalidArgumentException::class, 'Invalid mail message.', 'header injection rejected');
check($created === [] && $factoryConfigs === [], 'all rejected inputs leave adapter counters/state unchanged');
check(!class_exists('PHPMailer\\PHPMailer\\PHPMailer', false), 'offline test has no PHPMailer loaded');
rejected(fn() => (new MailTransport($config))->send('to@example.test', 'Subject', 'Body'),
    RuntimeException::class, 'Mail transport is unavailable.', 'missing dependency controlled and silent');
$mail = new MailTransport($config, $factory);
ob_start();
$mail->send('first@example.test', 'First subject', "Plain body\nOTP-123456");
$mail->send('second@example.test', 'Second subject', 'Second body');
check(ob_get_clean() === '', 'successful sends produce no output');
check(count($created) === 2 && $created[0] !== $created[1] && $factoryConfigs === [$config, $config], 'fresh adapter/config per message');
foreach ($created as $i=>$spy) {
    check($spy->Host === 'smtp.gmail.com' && $spy->Port === 587 && $spy->SMTPAuth === true
        && $spy->Username === $config['username'] && $spy->Password === $config['password']
        && $spy->SMTPSecure === 'tls' && $spy->Timeout === 15 && $spy->getSMTPInstance()->Timelimit === 30
        && $spy->SMTPDebug === 0 && $spy->CharSet === 'UTF-8', "SMTP secure arguments #$i");
    check($spy->calls === [['smtp'], ['from','sender@example.test','SGIEL'],
        ['to', $i === 0 ? 'first@example.test' : 'second@example.test'], ['html',false], ['send']]
        && $spy->Subject === ($i === 0 ? 'First subject' : 'Second subject')
        && $spy->Body === ($i === 0 ? "Plain body\nOTP-123456" : 'Second body'), "message arguments isolated #$i");
}
$other = array_replace($config, ['host'=>'smtp.future.example.test']);
(new MailTransport($other, $factory))->send('to@example.test', 'Subject', 'Body');
check($created[2]->Host === $other['host'], 'valid future host not restricted to Gmail');
foreach (['factory', 'throw', 'false'] as $mode) {
    $badFactory = function (array $config) use ($mode): object {
        if ($mode === 'factory') { throw new RuntimeException('synthetic-password sender@example.test body OTP-123456'); }
        $spy = new MailSpy();
        $spy->throws = $mode === 'throw';
        $spy->result = false;
        return $spy;
    };
    rejected(fn() => (new MailTransport($config, $badFactory))->send('to@example.test', 'Subject', 'body OTP-123456'),
        RuntimeException::class, 'Mail delivery failed.', "sanitized $mode error without exception chain");
}
// Local delivery uses the same public send path, with a disposable private outbox.
$dir = sys_get_temp_dir().'/sgiel-mail-'.bin2hex(random_bytes(6));
mkdir($dir, 0700);
$local = ['enabled'=>true, 'local'=>true, 'host'=>'127.0.0.1', 'port'=>1025,
    'encryption'=>'none', 'username'=>'', 'password'=>'', 'from_address'=>'sgiel@localhost.test', 'from_name'=>'SGIEL'];
try {
    $spy = new MailSpy();
    $transport = new MailTransport($local, static fn() => $spy, $dir.'/mail_outbox');
    $transport->send('to@example.test', 'Recovery', 'Synthetic OTP-123456');
    check($spy->Host==='127.0.0.1' && $spy->Port===1025 && !$spy->SMTPAuth && $spy->SMTPSecure===''
        && $spy->SMTPAutoTLS===false && !is_dir($dir.'/mail_outbox'), 'local SMTP without auth/TLS; success creates no file');
    $spy->result=false;
    ob_start(); $transport->send('to@example.test', 'Recovery', 'Synthetic OTP-123456'); $output=ob_get_clean();
    $files=glob($dir.'/mail_outbox/*.eml');
    check($output==='' && count($files)===1 && preg_match('/^[a-f0-9]{64}\.eml$/D',basename($files[0]))===1,
        'failed SMTP silently finalizes one non-guessable message');
    check(file_get_contents($files[0])==="To: to@example.test\nSubject: Recovery\n\nSynthetic OTP-123456"
        && count(glob($dir.'/mail_outbox/*'))===1, 'outbox contains recipient subject and OTP, no unfinished file');
    check(DIRECTORY_SEPARATOR==='\\' || ((fileperms($files[0]) & 0777)===0600 && (fileperms(dirname($files[0])) & 0777)===0700), 'private POSIX permissions');
    (new MailTransport($local, null, $dir.'/mail_outbox'))->send('to@example.test','Recovery','Missing adapter OTP');
    check(count(glob($dir.'/mail_outbox/*.eml'))===2,'missing SMTP dependency falls back through send');
    file_put_contents($dir.'/blocked','not a directory');
    rejected(fn() => (new MailTransport($local, static fn() => $spy, $dir.'/blocked/mail_outbox'))->send('to@example.test','Recovery','OTP-123456'),
        RuntimeException::class,'Mail delivery failed.','file write failure remains sanitized delivery failure');
    foreach ([['host'=>'smtp.example.test'],['port'=>587],['local'=>false],['enabled'=>false]] as $patch) {
        $before=glob($dir.'/mail_outbox/*');
        try { (new MailTransport(array_replace($local,$patch),static fn() => $spy,$dir.'/mail_outbox'))->send('to@example.test','Recovery','OTP'); } catch(Throwable) {}
        check(glob($dir.'/mail_outbox/*')===$before,'invalid/production/disabled mode never activates fallback');
    }
    $_SERVER['REMOTE_ADDR']='203.0.113.5'; $_SERVER['SERVER_ADDR']='127.0.0.1'; $_SERVER['HTTP_HOST']='localhost';
    rejected(fn() => (new MailTransport($local,static fn() => $spy,$dir.'/mail_outbox'))->send('to@example.test','Recovery','OTP'),
        InvalidArgumentException::class,'Invalid mail configuration.','non-loopback peer cannot activate local mode');
    foreach ([['127.0.0.1','203.0.113.1','localhost'],['127.0.0.1','127.0.0.1','public.example.test']] as [$peer,$server,$host]) {
        $_SERVER['REMOTE_ADDR']=$peer; $_SERVER['SERVER_ADDR']=$server; $_SERVER['HTTP_HOST']=$host;
        $_SERVER['HTTP_X_FORWARDED_FOR']='127.0.0.1'; $_SERVER['HTTP_X_FORWARDED_HOST']='localhost';
        $before=glob($dir.'/mail_outbox/*'); $calls=$spy->calls;
        rejected(fn() => (new MailTransport($local,static fn() => $spy,$dir.'/mail_outbox'))->send('to@example.test','Recovery','OTP'),
            InvalidArgumentException::class,'Invalid mail configuration.','forwarded headers cannot bypass loopback server/host');
        check($before===glob($dir.'/mail_outbox/*') && $spy->calls===$calls,'rejected local request has no adapter or outbox effects');
    }
    unset($_SERVER['REMOTE_ADDR'],$_SERVER['SERVER_ADDR'],$_SERVER['HTTP_HOST'],$_SERVER['HTTP_X_FORWARDED_FOR'],$_SERVER['HTTP_X_FORWARDED_HOST']);
    $before=glob($dir.'/mail_outbox/*');
    rejected(fn() => (new MailTransport($config,static function():object { throw new RuntimeException('PRIVATE provider'); },$dir.'/mail_outbox'))->send('to@example.test','Recovery','OTP'),
        RuntimeException::class,'Mail delivery failed.','production delivery fail closed with explicit outbox seam');
    check($before===glob($dir.'/mail_outbox/*'),'production failure never writes local OTP fallback');
} finally {
    foreach(glob($dir.'/mail_outbox/*') ?: [] as $file) unlink($file);
    if(is_dir($dir.'/mail_outbox')) rmdir($dir.'/mail_outbox');
    if(is_file($dir.'/blocked')) unlink($dir.'/blocked');
    rmdir($dir);
}
echo "CHECKS $checks FAILURES $failures\n";
exit($failures ? 1 : 0);
