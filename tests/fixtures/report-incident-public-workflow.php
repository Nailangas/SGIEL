<?php
declare(strict_types=1);
// This file is copied into the disposable mirror as config/Database.php.
final class Database {
    public static function getConexion(): PDO {
        return new PDO('sqlite:'.getenv('PUBLIC_FIXTURE_DB'), null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    }
}
