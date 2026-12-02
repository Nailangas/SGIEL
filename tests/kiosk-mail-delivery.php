<?php
declare(strict_types=1);
// Offline MIME probe: real PHPMailer builds the message; no SMTP network delivery.
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../services/MailTransport.php';
final class KioskOfflineMailer extends PHPMailer\PHPMailer\PHPMailer {
    public int $sends = 0;
    public function send() { ++$this->sends; return $this->preSend(); }
}
$config = ['enabled'=>true, 'host'=>'smtp.example.test', 'port'=>587, 'encryption'=>'starttls', 'username'=>'sender@example.test', 'password'=>'synthetic-password', 'from_address'=>'sender@example.test', 'from_name'=>'SGIEL'];
$mail = new KioskOfflineMailer(true);
$transport = new MailTransport($config, static fn() => $mail);
set_error_handler(static function (int $severity, string $message, string $file, int $line): never { throw new ErrorException($message, 0, $severity, $file, $line); });
try {
    $transport->sendKioskVerificationCode('recipient@example.test', '012345', 10);
    $mime = $mail->getSentMIMEMessage();
    if ($mail->sends !== 1 || !str_contains($mime, 'multipart/alternative') || !str_contains($mail->AltBody, '012345') || !str_contains($mail->Body, '012345') || preg_match('/QR|camera|cámara/i', $mail->Body . $mail->AltBody)) throw new RuntimeException('Expected PIN-only kiosk MIME missing');
    echo 'PASS offline kiosk MIME; bytes=' . strlen($mime) . '; adapter sends=' . $mail->sends . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL ' . get_class($e) . ': ' . $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine() . PHP_EOL);
    exit(1);
} finally { restore_error_handler(); }
