<?php
declare(strict_types=1);

final class MailConfiguration
{
    public static function production(bool $recoveryFallback = false): array
    {
        $host = getenv('SGIEL_MAIL_HOST');
        $enabled = getenv('SGIEL_MAIL_ENABLED');
        if (($host !== false && $host !== '') || $enabled !== false) {
            $port = getenv('SGIEL_MAIL_PORT');
            return [
                'enabled' => in_array(strtolower((string)$enabled), ['1', 'true', 'yes', 'on'], true),
                'local' => in_array(strtolower((string)getenv('SGIEL_MAIL_LOCAL')), ['1', 'true', 'yes', 'on'], true),
                'host' => $host !== false ? $host : '',
                'port' => $port !== false && ctype_digit($port) ? (int)$port : 587,
                'encryption' => (string)(getenv('SGIEL_MAIL_ENCRYPTION') ?: 'starttls'),
                'username' => (string)(getenv('SGIEL_MAIL_USERNAME') ?: ''),
                'password' => (string)(getenv('SGIEL_MAIL_PASSWORD') ?: ''),
                'from_address' => (string)(getenv('SGIEL_MAIL_FROM_ADDRESS') ?: ''),
                'from_name' => (string)(getenv('SGIEL_MAIL_FROM_NAME') ?: 'SGIEL'),
            ];
        }
        $explicit = getenv('SGIEL_MAIL_CONFIG_FILE');
        if ($explicit !== false) {
            if (!preg_match('~^(?:[A-Za-z]:[\\\\/]|/|\\\\\\\\)~', $explicit)) return [];
            return self::file($explicit);
        }
        $pointer = dirname(__DIR__) . '/config/mail-path.php';
        if (file_exists($pointer)) {
            if (!is_file($pointer) || !is_readable($pointer)) return [];
            $path = require $pointer;
            if (!is_string($path) || !preg_match('~^(?:[A-Za-z]:[\\\\/]|/|\\\\\\\\)~', $path)) return [];
            return self::file($path);
        }
        $home = getenv('USERPROFILE') ?: getenv('HOME');
        if ($home !== false && $home !== '') {
            $external = rtrim($home, '/\\') . '/.sgiel/mail.php';
            if (is_file($external)) return self::file($external);
        }
        $legacy = dirname(__DIR__) . '/config/mail.php';
        if (is_file($legacy)) return self::file($legacy);
        return $recoveryFallback ? self::file(dirname(__DIR__) . '/config/mail.local.php') : [];
    }

    public static function file(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) return [];
        $value = require $path;
        return is_array($value) ? $value : [];
    }
}
