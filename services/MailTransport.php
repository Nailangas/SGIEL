<?php
declare(strict_types=1);

/** Isolated SMTP adapter. Does not load configuration, autoloaders or bootstrap. */
final class MailTransport
{
    /** @param null|Closure(array): object $factory Fresh PHPMailer-compatible adapter per send (offline tests). */
    public function __construct(#[SensitiveParameter] private array $config = [], #[SensitiveParameter] private ?Closure $factory = null)
    {
    }

    /** Send one plain-text message; all failures are silent, sanitized exceptions. */
    public function send(#[SensitiveParameter] string $recipient, #[SensitiveParameter] string $subject, #[SensitiveParameter] string $body): void
    {
        if (($this->config['enabled'] ?? false) !== true) {
            throw new RuntimeException('Mail transport is disabled.');
        }
        $this->validateConfig();
        if (!self::email($recipient) || self::hasNewline($subject)) {
            throw new InvalidArgumentException('Invalid mail message.');
        }
        if ($this->factory === null && !class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            throw new RuntimeException('Mail transport is unavailable.');
        }

        try {
            $mail = $this->factory !== null
                ? ($this->factory)($this->config)
                : new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $this->config['host'];
            $mail->Port = 587;
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['username'];
            $mail->Password = $this->config['password'];
            $mail->SMTPSecure = $mail::ENCRYPTION_STARTTLS;
            $mail->Timeout = 15;
            $mail->getSMTPInstance()->Timelimit = 30;
            $mail->SMTPDebug = 0;
            $mail->CharSet = 'UTF-8';
            // Leave PHPMailer/PHP certificate verification defaults intact.
            if (!$mail->setFrom($this->config['from_address'], $this->config['from_name'])
                || !$mail->addAddress($recipient)) {
                throw new RuntimeException();
            }
            $mail->isHTML(false);
            $mail->Subject = $subject;
            $mail->Body = $body;
            if (!$mail->send()) {
                throw new RuntimeException();
            }
        } catch (Throwable) {
            // Never retain upstream messages, ErrorInfo or an exception chain containing secrets.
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
        if ($this->config['host'] === '' || self::hasNewline($this->config['host'])
            || filter_var($this->config['host'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
            || ($this->config['port'] ?? null) !== 587
            || $this->config['encryption'] !== 'starttls'
            || !self::email($this->config['username']) || $this->config['password'] === ''
            || !self::email($this->config['from_address']) || self::hasNewline($this->config['from_name'])) {
            throw new InvalidArgumentException('Invalid mail configuration.');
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
