<?php
declare(strict_types=1);

require_once __DIR__ . '/MailConfiguration.php';

/** Kiosk-only recipient selection with shared production configuration. */
final class KioskMailTransportFactory
{
    public function __construct(private array $production, private array $local, private ?Closure $adapter = null) {}

    public function forRecipient(string $recipient): MailTransport
    {
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) throw new InvalidArgumentException('Correo electrónico inválido.');
        $domain = substr(strrchr($recipient, '@'), 1);
        if (preg_match('/\.local\z/i', $domain) === 1) return new MailTransport($this->local, $this->adapter);
        if (($this->production['enabled'] ?? false) !== true || ($this->production['local'] ?? false) === true) {
            throw new DomainException('No hay un servidor SMTP de salida configurado para enviar el PIN a correos reales.');
        }
        return new MailTransport($this->production, $this->adapter);
    }

    public static function fromRuntime(): self
    {
        $production = MailConfiguration::production();
        $path = dirname(__DIR__) . '/config/mail.local.php';
        $value = is_file($path) ? require $path : [];
        $local = is_array($value) && ($value['local'] ?? false) === true ? $value : [];
        return new self($production, $local);
    }
}
