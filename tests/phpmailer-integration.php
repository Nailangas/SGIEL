<?php
declare(strict_types=1);
// Offline only: public Composer autoload + real PHPMailer MIME builder.
// Never load application bootstrap/configuration; send() never calls postSend().
$checks = $failures = 0;
function integrationCheck(bool $ok, string $label): void
{
    global $checks, $failures;
    ++$checks;
    $failures += $ok ? 0 : 1;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
}
try {
    $loader = require dirname(__DIR__) . '/vendor/autoload.php';
    require_once dirname(__DIR__) . '/services/MailTransport.php';
    integrationCheck($loader instanceof Composer\Autoload\ClassLoader
        && class_exists(PHPMailer\PHPMailer\PHPMailer::class), 'public Composer loads real PHPMailer');

    final class OfflineMimeMailer extends PHPMailer\PHPMailer\PHPMailer
    {
        public string $failureMode = '';
        public int $builds = 0;
        public function send()
        {
            ++$this->builds;
            if ($this->failureMode === 'throw') {
                throw new PHPMailer\PHPMailer\Exception('synthetic-password synthetic-private-body');
            }
            if ($this->failureMode === 'false') {
                $this->ErrorInfo = 'synthetic-password synthetic-private-body';
                return false;
            }
            return $this->preSend(); // Real MIME, deliberately no delivery.
        }
    }
    $config = ['enabled'=>true, 'host'=>'smtp.example.test', 'port'=>587,
        'encryption'=>'starttls', 'username'=>'sender@example.test',
        'password'=>'synthetic-password', 'from_address'=>'sender@example.test', 'from_name'=>'SGIEL'];
    $created = [];
    $factory = function (array $unused) use (&$created): object {
        return $created[] = new OfflineMimeMailer(true);
    };
    $transport = new MailTransport($config, $factory);
    ob_start();
    $transport->send('first@example.test', 'Información sintética', "Línea sintética\nSegunda línea");
    $transport->send('second@example.test', 'Second subject', 'Second plain body');
    integrationCheck(ob_get_clean() === '', 'successful MIME building is silent');
    integrationCheck(count($created) === 2 && $created[0] !== $created[1], 'fresh real instance per message');
    foreach ($created as $i => $mail) {
        integrationCheck($mail->Mailer === 'smtp' && $mail->Host === 'smtp.example.test'
            && $mail->Port === 587 && $mail->SMTPAuth === true
            && $mail->Username === $config['username'] && $mail->Password === $config['password']
            && $mail->SMTPSecure === PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS
            && $mail->Timeout === 15 && $mail->getSMTPInstance()->Timelimit === 30 && $mail->SMTPDebug === 0
            && $mail->SMTPOptions === [], "real secure settings #$i (not TLS proof)");
        $address = $i === 0 ? 'first@example.test' : 'second@example.test';
        integrationCheck($mail->getToAddresses() === [[$address, '']]
            && $mail->getCcAddresses() === [] && $mail->getBccAddresses() === []
            && $mail->From === 'sender@example.test' && $mail->FromName === 'SGIEL'
            && $mail->builds === 1, "recipient and sender isolation #$i");
        $mime = $mail->getSentMIMEMessage();
        $parts = explode("\r\n\r\n", $mime, 2);
        $headers = $parts[0];
        $body = $parts[1] ?? '';
        if (preg_match('/Content-Transfer-Encoding: base64/i', $headers)) {
            $body = base64_decode($body, true);
        } elseif (preg_match('/Content-Transfer-Encoding: quoted-printable/i', $headers)) {
            $body = quoted_printable_decode($body);
        }
        $expected = $i === 0 ? "Línea sintética\nSegunda línea" : 'Second plain body';
        integrationCheck($mail->CharSet === 'UTF-8' && $mail->ContentType === 'text/plain'
            && preg_match('/Content-Type: text\/plain; charset=UTF-8/i', $headers) === 1
            && is_string($body) && rtrim(str_replace("\r\n", "\n", $body), "\n") === $expected,
            "real UTF-8 plain MIME body #$i");
        $subject = $i === 0 ? 'Información sintética' : 'Second subject';
        preg_match('/^Subject: (.*(?:\r\n[ \t].*)*)/m', $headers, $matches);
        $encoded = preg_replace('/\r\n[ \t]+/', ' ', $matches[1] ?? '');
        integrationCheck(iconv_mime_decode($encoded, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') === $subject
            && str_contains($headers, $address) && !str_contains($mime, 'synthetic-password'),
            "real subject encoding and credential exclusion #$i");
    }
    try {
        $transport->sendRecoveryCode('to@example.test','012345');
        $recovery=end($created); $mime=$recovery->getSentMIMEMessage();
        preg_match('/boundary="([^"]+)"/',$mime,$boundaryMatch); $parts=explode('--'.$boundaryMatch[1],$mime); $decoded=[];
        foreach(array_slice($parts,1,2) as $part) {
            [$headers,$payload]=explode("\r\n\r\n",$part,2);
            $decoded[]=str_contains($headers,'base64') ? base64_decode($payload) : quoted_printable_decode($payload);
        }
        integrationCheck(str_contains($mime,'multipart/alternative;') && str_contains($mime,'text/plain; charset=UTF-8')
            && str_contains($mime,'text/html; charset=UTF-8') && count($decoded)===2
            && substr_count($decoded[0],'012345')===1 && substr_count($decoded[1],'012345')===1
            && !preg_match('/<script|<button|<a\b|https?:|onclick|DNI/i',implode('',$decoded)),'real multipart OTP MIME safe and code once per part');
    } catch (Error) { integrationCheck(false,'real recovery multipart API exists'); }
    foreach (['throw', 'false', 'empty-body'] as $mode) {
        $bad = new OfflineMimeMailer(true);
        $bad->failureMode = $mode;
        $service = new MailTransport($config, fn(array $unused): object => $bad);
        $caught = null;
        ob_start();
        try {
            $service->send('to@example.test', 'Synthetic failure', $mode === 'empty-body' ? '' : 'synthetic-private-body');
        } catch (Throwable $e) {
            $caught = $e;
        }
        $output = ob_get_clean();
        $redacted = false;
        if ($caught !== null) {
            foreach ($caught->getTrace() as $frame) {
                if (($frame['class'] ?? '') === MailTransport::class && ($frame['function'] ?? '') === 'send') {
                    $args = $frame['args'] ?? [];
                    $redacted = $args === [] || (count($args) === 3
                        && count(array_filter($args, static fn($arg): bool => $arg instanceof SensitiveParameterValue)) === 3);
                    break;
                }
            }
        }
        $diagnostic = $caught === null ? '' : (string) $caught;
        integrationCheck($output === '', "silent real adapter failure: $mode");
        integrationCheck($caught instanceof RuntimeException && $caught->getMessage() === 'Mail delivery failed.'
            && $caught->getPrevious() === null, "sanitized message without chain: $mode");
        integrationCheck($caught !== null && $redacted
            && !str_contains($diagnostic, 'synthetic-password')
            && !str_contains($diagnostic, 'synthetic-private-body'), "redacted public exception trace: $mode");
    }
} catch (Throwable) {
    // No raw dependency messages, traces, MIME or configuration in diagnostics.
    integrationCheck(false, 'integration completed without unexpected failure');
}
echo "CHECKS $checks FAILURES $failures\n";
exit($failures ? 1 : 0);
