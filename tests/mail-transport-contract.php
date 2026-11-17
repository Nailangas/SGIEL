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
    public mixed $Host, $Port, $SMTPAuth, $Username, $Password, $SMTPSecure,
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
echo "CHECKS $checks FAILURES $failures\n";
exit($failures ? 1 : 0);
