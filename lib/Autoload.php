<?php
declare(strict_types=1);

/**
 * Cargador automático ligero para clases de aplicación (controllers, models, services, middleware, lib)
 * cuando se ejecutan scripts o pruebas sin regenerar el classmap de Composer.
 */
final class SgielAutoloader
{
    private static bool $registered = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }
        self::$registered = true;
        $root = dirname(__DIR__);
        $dirs = [
            $root . '/models/',
            $root . '/controllers/',
            $root . '/services/',
            $root . '/middleware/',
            $root . '/lib/',
        ];
        spl_autoload_register(static function (string $class) use ($dirs): void {
            if (str_contains($class, '\\')) {
                return;
            }
            foreach ($dirs as $dir) {
                $file = $dir . $class . '.php';
                if (is_file($file)) {
                    require_once $file;
                    return;
                }
            }
        });
    }
}
