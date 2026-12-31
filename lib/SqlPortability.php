<?php
declare(strict_types=1);

/**
 * Utilidades compartidas de portabilidad SQL entre MySQL (producción) y SQLite (pruebas aisladas).
 */
final class SqlPortability
{
    public static function isMysql(PDO $db): bool
    {
        return $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    }

    public static function lockSuffix(PDO $db): string
    {
        return self::isMysql($db) ? ' FOR UPDATE' : '';
    }

    public static function hasTable(PDO $db, string $table): bool
    {
        if (preg_match('/^[A-Za-z0-9_]+$/D', $table) !== 1) {
            return false;
        }
        try {
            if (!self::isMysql($db)) {
                $q = $db->prepare("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name = ?");
                $q->execute([$table]);
                return (int)$q->fetchColumn() > 0;
            }
            $q = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
            $q->execute([$table]);
            return (int)$q->fetchColumn() > 0;
        } catch (Throwable) {
            return false;
        }
    }

    public static function isMissingTableOrColumn(PDOException $e): bool
    {
        $code = (int)($e->errorInfo[1] ?? 0);
        if ($code === 1054 || $code === 1146) {
            return true;
        }
        $msg = $e->getMessage();
        return str_contains($msg, 'no such table:') || str_contains($msg, 'no such column:');
    }
}
