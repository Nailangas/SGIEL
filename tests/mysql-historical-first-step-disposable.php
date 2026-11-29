<?php
declare(strict_types=1);
// Parent-run only: fixed public Git objects and an owned disposable MySQL server.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
if (array_slice($argv, 1) !== ['--isolated-only', '--mysqld='.MYSQLD]) {
    fwrite(STDERR, "Usage: php tests/mysql-historical-first-step-disposable.php --isolated-only --mysqld=".MYSQLD."\n");
    exit(1);
}
$repo = dirname(__DIR__);
$mirror = null;
$failed = false;
try {
    // Only these audited immutable Git objects are accepted; no working-tree fallback.
    $gitShow = static function (string $object) use ($repo): string {
        $process = proc_open(['git', 'show', $object], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, $repo, null, ['bypass_shell' => true]);
        if (!is_resource($process)) throw new RuntimeException('git_spawn');
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        if (proc_close($process) !== 0 || !is_string($out) || $out === '') throw new RuntimeException('git_show');
        return $out;
    };
    $schema = $gitShow('22a1043d7281983843132ffa452fbb9f5a25d3c1:database/schema.sql');
    $migration = $gitShow('b3f3864137e9e0b1fbee706c35e741317f3ab769:database/migrations/001_system_settings.sql');
    $migration002 = $gitShow('09b1931fa5f7e6bcf189589e55f9e391d75ffb08:database/migrations/002_personnel_pin_hash.sql');
    $temp = realpath(sys_get_temp_dir());
    if ($temp === false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $candidate = $temp.'/mysql-historical-first-step-'.bin2hex(random_bytes(16));
    if (!mkdir($candidate, 0700)) throw new RuntimeException('mirror_create');
    $mirror = $candidate;
    foreach (['lib', 'lib/Seed', 'database', 'storage'] as $dir) {
        if (!mkdir($mirror.'/'.$dir, 0700)) throw new RuntimeException('mirror_create');
    }
    $factory = 'lib/Seed/NativeMysqlFactory.php';
    if (is_link($repo.'/'.$factory) || !is_file($repo.'/'.$factory) || !copy($repo.'/'.$factory, $mirror.'/'.$factory)) throw new RuntimeException('mirror_copy');
    if (file_put_contents($mirror.'/database/schema.sql', $schema) !== strlen($schema)) throw new RuntimeException('mirror_schema');
    require $mirror.'/'.$factory;
    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($migration, $migration002): void {
        $db = $owner->connection();
        $table = static function () use ($db): int {
            return (int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='parametro_sistema'")->fetchColumn();
        };
        if ($table() !== 0) throw new RuntimeException('table_before');
        // Audited 001 has exactly two semicolon-terminated statements and no embedded semicolons.
        $statements = array_map('trim', explode(';', trim($migration)));
        if (count($statements) !== 3 || $statements[2] !== '' || !str_starts_with($statements[0], 'CREATE TABLE IF NOT EXISTS parametro_sistema') || !str_starts_with($statements[1], 'INSERT INTO parametro_sistema')) throw new RuntimeException('migration_shape');
        $apply = static function () use ($owner, $statements): void {
            $db = $owner->connection();
            $db->exec($statements[0]); $db->exec($statements[1]);
        };
        $apply();
        if ($table() !== 1) throw new RuntimeException('table_after');
        $rows = static fn(): array => $db->query('SELECT * FROM parametro_sistema ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $initial = $rows();
        $expected = ['id'=>'1', 'version'=>'1', 'vacante_horas'=>'72', 'disponibilidad_horas'=>'12', 'manana_inicio'=>null, 'manana_fin'=>null, 'tarde_inicio'=>null, 'tarde_fin'=>null, 'faltas_limite'=>null, 'tarifa_hora'=>null];
        if (count($initial) !== 1 || array_map(static fn($v) => $v === null ? null : (string)$v, $initial[0]) !== $expected) throw new RuntimeException('default_row');
        echo "HISTORICAL_FIRST_STEP_DEFAULT ok\n";
        $invalid = [
            ['id=2', 'HY000', 3819], ['id=NULL', '23000', 1048], ['version=0', 'HY000', 3819], ['version=NULL', '23000', 1048],
            ['vacante_horas=0', 'HY000', 3819], ['vacante_horas=10000', 'HY000', 3819], ['vacante_horas=NULL', '23000', 1048],
            ['disponibilidad_horas=0', 'HY000', 3819], ['disponibilidad_horas=10000', 'HY000', 3819], ['disponibilidad_horas=NULL', '23000', 1048],
            ['faltas_limite=0', 'HY000', 3819], ['faltas_limite=10000', 'HY000', 3819], ['tarifa_hora=0', 'HY000', 3819], ['tarifa_hora=-1', 'HY000', 3819],
        ];
        foreach ($invalid as [$assignment, $state, $code]) {
            $rejected = false;
            try { $db->exec('UPDATE parametro_sistema SET '.$assignment.' WHERE id=1'); }
            catch (PDOException $e) {
                if (($e->errorInfo[0] ?? null) !== $state || ($e->errorInfo[1] ?? null) !== $code) throw $e;
                $rejected = true;
            }
            if (!$rejected || $rows() !== $initial) throw new RuntimeException('constraint '.$assignment);
        }
        $rejected = false;
        try { $db->exec('INSERT INTO parametro_sistema (id) VALUES (1)'); }
        catch (PDOException $e) { if (($e->errorInfo[0] ?? null) !== '23000' || ($e->errorInfo[1] ?? null) !== 1062) throw $e; $rejected = true; }
        if (!$rejected || $rows() !== $initial) throw new RuntimeException('primary_key');
        echo "HISTORICAL_FIRST_STEP_CONSTRAINTS ok\n";
        $apply();
        if ($table() !== 1 || $rows() !== $initial) throw new RuntimeException('repeat_changed');
        echo "HISTORICAL_FIRST_STEP_REPEAT ok\nHISTORICAL_FIRST_STEP_CONTRACTS ok\n";

        // The historical column is CHAR(4): a hash can only be inserted after 002.
        try {
            $ddl = preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m', '', $migration002);
            if (!is_string($ddl) || trim($ddl) !== 'ALTER TABLE personal_voluntario MODIFY COLUMN pin_fichaje VARCHAR(255) NOT NULL;') throw new RuntimeException('shape');
            $metadata = static function () use ($db): array {
                return $db->query("SELECT DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='personal_voluntario' AND column_name='pin_fichaje'")->fetch(PDO::FETCH_ASSOC) ?: [];
            };
            $checkColumn = static function (array $column, string $type, int $length): void {
                if (($column['DATA_TYPE'] ?? null) !== $type || (int)($column['CHARACTER_MAXIMUM_LENGTH'] ?? 0) !== $length || ($column['IS_NULLABLE'] ?? null) !== 'NO') throw new RuntimeException('column');
            };
            $checkColumn($metadata(), 'char', 4);
            $insert = $db->prepare("INSERT INTO personal_voluntario (dni, nombre, apellido, telefono_whatsapp, funcion_operativa, pin_fichaje) VALUES (?, 'Synthetic', 'Fixture', '000', 'Cocina y Comedor', ?)");
            $insert->execute(['synthetic-1', '1234']);
            $personnel = static fn(): array => $db->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll(PDO::FETCH_ASSOC);
            $before = $personnel();
            if (count($before) !== 1) throw new RuntimeException('fixture');
            $db->exec($ddl);
            $checkColumn($metadata(), 'varchar', 255);
            if ($personnel() !== $before || $rows() !== $initial) throw new RuntimeException('first_apply');
            $secret = 'synthetic-test-pin';
            $hash = password_hash($secret, PASSWORD_DEFAULT);
            if (!is_string($hash)) throw new RuntimeException('hash');
            $insert->execute(['synthetic-2', $hash]);
            $withHash = $personnel();
            if (count($withHash) !== 2 || $withHash[0] !== $before[0] || !password_verify($secret, $withHash[1]['pin_fichaje'])) throw new RuntimeException('hash_fixture');
            $db->exec($ddl);
            $checkColumn($metadata(), 'varchar', 255);
            $afterRepeat = $personnel();
            if ($afterRepeat !== $withHash || $rows() !== $initial || !password_verify($secret, $afterRepeat[1]['pin_fichaje'])) throw new RuntimeException('repeat');
        } catch (Throwable $e) {
            // Never expose fixture values through driver exception messages.
            throw new RuntimeException('historical_second_step');
        }
        echo "HISTORICAL_SECOND_STEP_CONTRACTS ok\n";
    });
} catch (Throwable $e) {
    fwrite(STDERR, 'FAILED '.get_class($e).' '.$e->getMessage()."\n");
    $failed = true;
} finally {
    if ($mirror !== null && is_dir($mirror) && !is_link($mirror)) {
        foreach (['lib/Seed/NativeMysqlFactory.php', 'database/schema.sql'] as $file) {
            $p = $mirror.'/'.$file;
            if (is_file($p) && !is_link($p) && !unlink($p)) $failed = true;
        }
        foreach (['lib/Seed', 'lib', 'database', 'storage', ''] as $dir) {
            $p = $mirror.($dir === '' ? '' : '/'.$dir);
            if (is_dir($p) && !is_link($p) && !@rmdir($p)) {
                fwrite(STDERR, "MIRROR_RETAINED $mirror\n");
                $failed = true;
                break;
            }
        }
    }
}
exit($failed ? 1 : 0);
