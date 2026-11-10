<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $instancia = null;

    public static function getConexion(): PDO
    {
        if (self::$instancia === null) {
            $localPath = __DIR__ . '/local.php';
            $local = is_file($localPath) ? require $localPath : [];
            if (!is_array($local)) throw new RuntimeException('Invalid local database configuration.');
            $setting = static function (string $key, string $default = '') use ($local): string {
                $value = getenv($key);
                return $value !== false ? $value : (string) ($local[$key] ?? $default);
            };
            $user = $setting('SGIEL_DB_USER');
            $password = $setting('SGIEL_DB_PASSWORD');
            if (trim($user) === '' || strtolower(trim($user)) === 'root' || $password === '') {
                throw new RuntimeException('Configure a dedicated non-root database account with a password.');
            }
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $setting('SGIEL_DB_HOST', '127.0.0.1'),
                $setting('SGIEL_DB_PORT', '3306'),
                $setting('SGIEL_DB_NAME', 'SGIEL'));
            self::$instancia = new PDO($dsn, $user, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        return self::$instancia;
    }
}
