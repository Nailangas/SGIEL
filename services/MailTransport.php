<?php
declare(strict_types=1);

/** Isolated SMTP adapter. Does not load configuration, autoloaders or bootstrap. */
final class MailTransport
{
    /** @param null|Closure(array): object $factory Fresh PHPMailer-compatible adapter per send (offline tests). */
    public function __construct(#[SensitiveParameter] private array $config = [], #[SensitiveParameter] private ?Closure $factory = null, private ?string $outbox = null)
    {
    }

    /** Fixed, selectable OTP template. No account information, links or client-side scripts. */
    public function sendRecoveryCode(#[SensitiveParameter] string $recipient, #[SensitiveParameter] string $code): void
    {
        if (preg_match('/\A[0-9]{6}\z/', $code) !== 1) {
            throw new InvalidArgumentException('Invalid recovery code.');
        }
        $this->send($recipient, 'Recuperar contraseña — SGIEL',
            "Código de verificación:\n".$code."\nCopie los seis dígitos en la pantalla de restablecimiento. Válido por 15 minutos. Si no lo solicitó, ignore este mensaje.",
            '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Recuperar contraseña</title></head><body>'
            .'<h1>Recuperar contraseña — SGIEL</h1><p>Código de verificación:</p>'
            .'<p style="font-size: 36px; font-family: monospace; font-weight: bold; letter-spacing: 0.15em; user-select: text;">'.$code.'</p>'
            .'<p>Seleccione y copie los seis dígitos en la pantalla de restablecimiento. Válido por 15 minutos.</p>'
            .'<p>Si no lo solicitó, ignore este mensaje.</p></body></html>');
    }

    /** Plain-text callers are unchanged; optional trusted HTML adds a plain-text alternative. */
    public function send(#[SensitiveParameter] string $recipient, #[SensitiveParameter] string $subject, #[SensitiveParameter] string $body, #[SensitiveParameter] ?string $html = null): void
    {
        if (($this->config['enabled'] ?? false) !== true) {
            throw new RuntimeException('Mail transport is disabled.');
        }
        $this->validateConfig();
        if (!self::email($recipient) || self::hasNewline($subject)) {
            throw new InvalidArgumentException('Invalid mail message.');
        }
        $local = $this->localEnabled();
        if (!$local && $this->factory === null && !class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            throw new RuntimeException('Mail transport is unavailable.');
        }

        try {
            $mail = $this->factory !== null
                ? ($this->factory)($this->config)
                : new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $this->config['host'];
            $mail->Port = $local ? 1025 : 587;
            $mail->SMTPAuth = !$local;
            if ($local) $mail->SMTPAutoTLS = false;
            $mail->Username = $this->config['username'];
            $mail->Password = $this->config['password'];
            $mail->SMTPSecure = $local ? '' : $mail::ENCRYPTION_STARTTLS;
            $mail->Timeout = $local ? 2 : 15;
            $mail->getSMTPInstance()->Timelimit = 30;
            $mail->SMTPDebug = 0;
            $mail->CharSet = 'UTF-8';
            // Leave PHPMailer/PHP certificate verification defaults intact.
            if (!$mail->setFrom($this->config['from_address'], $this->config['from_name'])
                || !$mail->addAddress($recipient)) {
                throw new RuntimeException();
            }
            $mail->isHTML($html !== null);
            $mail->Subject = $subject;
            $mail->Body = $html ?? $body;
            if ($html !== null) $mail->AltBody = $body;
            if (!$mail->send()) {
                throw new RuntimeException();
            }
        } catch (Throwable) {
            // Never retain upstream messages, ErrorInfo or an exception chain containing secrets.
            if ($local) {
                try { $this->writeOutbox($recipient, $subject, $body, $html); return; } catch (Throwable) {}
            }
            throw new RuntimeException('Mail delivery failed.');
        }
    }

    private function validateConfig(): void
    {
        foreach (['host', 'encryption', 'username', 'password', 'from_address', 'from_name'] as $key) {
            if (!isset($this->config[$key]) || !is_string($this->config[$key])) {
                throw new InvalidArgumentException('Invalid mail configuration.');
            }
        }
        if (($this->config['local'] ?? false) === true) {
            if (!$this->localEnabled() || $this->config['host'] !== '127.0.0.1'
                || ($this->config['port'] ?? null) !== 1025 || $this->config['encryption'] !== 'none'
                || $this->config['username'] !== '' || $this->config['password'] !== ''
                || !self::email($this->config['from_address']) || self::hasNewline($this->config['from_name'])) {
                throw new InvalidArgumentException('Invalid mail configuration.');
            }
            return;
        }
        if ($this->config['host'] === '' || self::hasNewline($this->config['host'])
            || filter_var($this->config['host'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
            || ($this->config['port'] ?? null) !== 587
            || $this->config['encryption'] !== 'starttls'
            || !self::email($this->config['username']) || $this->config['password'] === ''
            || !self::email($this->config['from_address']) || self::hasNewline($this->config['from_name'])) {
            throw new InvalidArgumentException('Invalid mail configuration.');
        }
    }

    /** Direct peer and host only: forwarded headers never enable local delivery. */
    public function localEnabled(): bool
    {
        if (($this->config['enabled'] ?? false) !== true || ($this->config['local'] ?? false) !== true) return false;
        if (PHP_SAPI === 'cli' && !isset($_SERVER['REMOTE_ADDR'])) return true;
        return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)
            && (!isset($_SERVER['SERVER_ADDR']) || in_array($_SERVER['SERVER_ADDR'], ['127.0.0.1','::1'], true))
            && preg_match('/^(?:localhost|127\\.0\\.0\\.1|\\[::1\\])(?::[0-9]{1,5})?$/Di', $_SERVER['HTTP_HOST'] ?? '') === 1;
    }

    private function writeOutbox(#[SensitiveParameter] string $recipient, #[SensitiveParameter] string $subject, #[SensitiveParameter] string $body, #[SensitiveParameter] ?string $html): void
    {
        $dir = $this->outbox ?? dirname(__DIR__).'/storage/mail_outbox';
        // Overrides are only for isolated tests; never route messages into another project store.
        if ($this->outbox !== null && (!str_starts_with(str_replace('\\', '/', $dir), rtrim(str_replace('\\', '/', sys_get_temp_dir()), '/').'/')
            || basename($dir) !== 'mail_outbox' || str_contains($dir, '..'))) throw new RuntimeException();
        if (is_link($dir) || (!is_dir($dir) && !@mkdir($dir, 0700, true))) throw new RuntimeException();
        if (DIRECTORY_SEPARATOR !== '\\' && !@chmod($dir,0700)) throw new RuntimeException();
        $name = $dir.'/'.bin2hex(random_bytes(32));
        $file = @fopen($name.'.tmp', 'x+b');
        if ($file === false) throw new RuntimeException();
        $content = "To: $recipient\nSubject: $subject\n\n$body";
        if ($html !== null) {
            $boundary = 'sgiel_'.bin2hex(random_bytes(24));
            $content = "To: $recipient\r\nSubject: =?UTF-8?B?".base64_encode($subject)."?=\r\n"
                ."MIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$boundary\"\r\n\r\n";
            foreach (['text/plain'=>$body, 'text/html'=>$html] as $type=>$part) {
                $content .= "--$boundary\r\nContent-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
                    .quoted_printable_encode(str_replace(["\r\n", "\r"], "\n", $part))."\r\n";
            }
            $content .= "--$boundary--\r\n";
        }
        try {
            if (DIRECTORY_SEPARATOR !== '\\' && !@chmod($name.'.tmp',0600)) throw new RuntimeException();
            if (@fwrite($file,$content) !== strlen($content) || !@fflush($file)) throw new RuntimeException();
            fclose($file); $file = null;
            if (!@rename($name.'.tmp',$name.'.eml')) throw new RuntimeException();
        } finally {
            if (is_resource($file)) fclose($file);
            if (is_file($name.'.tmp')) @unlink($name.'.tmp');
        }
    }

    private static function email(string $value): bool
    {
        return !self::hasNewline($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    private static function hasNewline(string $value): bool
    {
        return str_contains($value, "\r") || str_contains($value, "\n");
    }
}
