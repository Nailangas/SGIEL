<?php
declare(strict_types=1);
// Parent-run only: isolated reapplication to the factory's consolidated schema.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
if (array_slice($argv, 1) !== ['--isolated-only', '--mysqld='.MYSQLD]) {
    fwrite(STDERR, "Usage: php tests/mysql-migrations-disposable.php --isolated-only --mysqld=".MYSQLD."\n");
    exit(1);
}
$repo = dirname(__DIR__);
$mirror = null;
$files = [];
try {
    $paths = glob($repo.'/database/migrations/*.sql');
    if ($paths === false || count($paths) !== 35) throw new RuntimeException('inventory_count');
    sort($paths, SORT_STRING);
    foreach ($paths as $i => $path) {
        $name = basename($path);
        if (is_link($path) || !is_file($path) || !preg_match('/^'.sprintf('%03d', $i + 1).'_[a-z0-9_]+\.sql$/D', $name)) throw new RuntimeException('inventory_invalid');
        $files[] = $name;
        echo "INVENTORY $name\n";
    }
    echo "LIMIT reapplication to consolidated schema is not migration history\n";
    $temp = realpath(sys_get_temp_dir());
    if ($temp === false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $mirror = $temp.'/mysql-migrations-'.bin2hex(random_bytes(16));
    if (!mkdir($mirror, 0700)) throw new RuntimeException('mirror_create');
    foreach (['lib', 'lib/Seed', 'database', 'storage'] as $dir) {
        if (!mkdir($mirror.'/'.$dir, 0700)) throw new RuntimeException('mirror_create');
    }
    foreach (['lib/Seed/NativeMysqlFactory.php', 'database/schema.sql'] as $source) {
        if (is_link($repo.'/'.$source) || !is_file($repo.'/'.$source) || !copy($repo.'/'.$source, $mirror.'/'.$source)) throw new RuntimeException('mirror_copy');
    }
    require $mirror.'/lib/Seed/NativeMysqlFactory.php';
    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($repo, $files): void {
        foreach ($files as $index => $name) {
            $path = $repo.'/database/migrations/'.$name;
            if (is_link($path) || !is_file($path) || ($sql = file_get_contents($path)) === false) throw new RuntimeException('migration_read');
            try {
                // Only these exact public files have been audited for confinement.
                // All later or modified files fail closed, rather than trusting a keyword filter.
                $audited = [
                    '001_system_settings.sql' => 'a20dda4457c4565dd8aa9b5a72479f595fb8e41d17d9c8cb0e463778f59a2724',
                    '002_personnel_pin_hash.sql' => 'cb26f05bff0c8f3b7b65aad25518bf88521eda97935b866751308cff40f554d2',
                    '003_aviso_inasistencia.sql' => '08bae690bc9afe2a511d3cdfd306c1bc62c248a5178379350e34dc477331db11',
                ];
                if (!isset($audited[$name]) || !hash_equals($audited[$name], hash('sha256', $sql))) throw new RuntimeException('unaudited_sql');
                $statements = migrationStatements($sql);
            } catch (RuntimeException $e) {
                echo "BLOCK $name ".$e->getMessage()."\n";
                foreach (array_slice($files, $index + 1) as $remaining) echo "NOT_RUN $remaining\n";
                throw new RuntimeException('unsafe_migration');
            }
            try {
                foreach ($statements as $statement) $owner->connection()->exec($statement);
            } catch (PDOException $e) {
                $state = (string)($e->errorInfo[0] ?? $e->getCode());
                echo 'SQL_ERROR '.$name.' SQLSTATE='.$state.' message='.str_replace(["\r", "\n"], ' ', $e->getMessage())."\n";
                foreach (array_slice($files, $index + 1) as $remaining) echo "NOT_RUN $remaining\n";
                throw new RuntimeException('migration_failed');
            }
            echo "APPLIED_REAPPLICATION $name\n";
        }
    });
} catch (Throwable $e) {
    fwrite(STDERR, 'FAILED '.get_class($e).' '.$e->getMessage()."\n");
    $failed = true;
} finally {
    if ($mirror !== null && is_dir($mirror) && !is_link($mirror)) {
        // Only fixed mirror files and directories; never recursively delete unknown contents.
        foreach (['lib/Seed/NativeMysqlFactory.php', 'database/schema.sql'] as $file) {
            $p = $mirror.'/'.$file;
            if (is_file($p) && !is_link($p) && !unlink($p)) $failed = true;
        }
        foreach (['lib/Seed', 'lib', 'database', 'storage', ''] as $dir) {
            $p = $mirror.($dir === '' ? '' : '/'.$dir);
            if (is_dir($p) && !is_link($p) && !@rmdir($p)) { fwrite(STDERR, "MIRROR_RETAINED $mirror\n"); $failed = true; break; }
        }
    }
}
exit(!empty($failed) ? 1 : 0);

/** Conservative scanner: reject constructs whose confinement cannot be established. */
function migrationStatements(string $sql): array {
    if (str_contains($sql, '/*') || str_contains($sql, '#') || str_contains($sql, "\0")) throw new RuntimeException('unsupported_comment');
    $pending = ''; $delimiter = ';'; $statements = [];
    foreach (explode("\n", $sql) as $line) {
        if (preg_match('/^\s*DELIMITER\s+(\S+)\s*$/iD', $line, $m)) {
            if (trim($pending) !== '') throw new RuntimeException('delimiter_position');
            $delimiter = $m[1]; continue;
        }
        if (preg_match('/^\s*(?:--(?:\s|$)|$)/', $line)) continue;
        $pending .= $line."\n";
        if (!str_ends_with(rtrim($pending), $delimiter)) continue;
        $statement = substr(rtrim($pending), 0, -strlen($delimiter));
        // Inspect literals too: dynamic SQL and hidden file/database names fail closed.
        if (preg_match('/\b(?:USE|PREPARE|EXECUTE|DEALLOCATE|GRANT|REVOKE|INSTALL|UNINSTALL|OUTFILE|DUMPFILE|LOAD_FILE|LOAD|SOURCE|SYSTEM|SHUTDOWN|GLOBAL|PERSIST|PLUGIN|COMPONENT|DATABASE|SCHEMA|INTO\s+TABLESPACE)\b/i', $statement)
            || preg_match('/(?:`?[a-z_][a-z0-9_]*`?)\s*\.\s*(?:`?[a-z_][a-z0-9_]*`?)/i', $statement)
            || preg_match('/\b(?:SELECT|INSERT|UPDATE|DELETE|REPLACE|CALL|CREATE|ALTER|DROP|SET|TRUNCATE|RENAME)\b[^\n]*;/i', $statement)) throw new RuntimeException('unverified_sql');
        $statements[] = $statement; $pending = '';
    }
    if (trim($pending) !== '' || $delimiter !== ';' || !$statements) throw new RuntimeException('incomplete_sql');
    return $statements;
}
