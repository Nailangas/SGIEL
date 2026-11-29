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
    $migration003 = $gitShow('c11fe351f499f728b8b953e595ff2bcac0170c30:database/migrations/003_aviso_inasistencia.sql');
    if (sha1('blob '.strlen($migration003)."\0".$migration003) !== 'ee3c8894e87775c3c858b32e782fff19b7ac7e87') throw new RuntimeException('migration003_blob');
    $group = [];
    foreach ([['c11fe351f499f728b8b953e595ff2bcac0170c30', '004_observacion_pedagogica.sql', '608b048700997a208f5351cbdd676417cd1b6448'], ['6a57d2e03e7eababa3a85d7ba68dcf042ae9f4f0', '005_dispositivo_fichaje.sql', 'e9fa6d6cd74eaab5fe1e0f45269c6552b8ad38ef'], ['c11fe351f499f728b8b953e595ff2bcac0170c30', '006_usuario_password_change.sql', '2bb2e9b9b83841cc8acf64acee7cc497348e4a16']] as [$commit, $file, $blob]) {
        $sql = $gitShow($commit.':database/migrations/'.$file);
        if (sha1('blob '.strlen($sql)."\0".$sql) !== $blob) throw new RuntimeException('historical_group_blob '.$file);
        $group[] = $sql;
    }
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
    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($migration, $migration002, $migration003, $group): void {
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

        // 003 is one audited ALTER only; execute the exact Git blob, not a rewritten migration.
        $columns = static fn(): array => $db->query("SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='aviso_inasistencia' ORDER BY ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
        $keys = static fn(): array => $db->query("SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='aviso_inasistencia' ORDER BY INDEX_NAME, SEQ_IN_INDEX")->fetchAll(PDO::FETCH_ASSOC);
        $foreignKeys = static fn(): array => $db->query("SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.key_column_usage WHERE table_schema=DATABASE() AND table_name='aviso_inasistencia' AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY CONSTRAINT_NAME, ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
        $beforeColumns = $columns(); $beforeKeys = $keys(); $beforeFks = $foreignKeys();
        if (in_array('tipo_novedad', array_column($beforeColumns, 'COLUMN_NAME'), true)) throw new RuntimeException('third_column_before');
        $db->exec('INSERT INTO auxiliar_sala (id_voluntario) VALUES ('.(int)$before[0]['id_voluntario'].')');
        $aux = (int)$db->lastInsertId();
        $insertAviso = $db->prepare("INSERT INTO aviso_inasistencia (id_auxiliar, fecha_ausencia, turno, motivo, fecha_hora_aviso) VALUES (?, '2020-01-02', 'Manana', 'Synthetic', '2020-01-01 12:00:00')");
        $insertAviso->execute([$aux]); $insertAviso->execute([$aux]);
        $avisos = static fn(): array => $db->query('SELECT * FROM aviso_inasistencia ORDER BY id_aviso')->fetchAll(PDO::FETCH_ASSOC);
        $legacy = $avisos();
        if (count($legacy) !== 2) throw new RuntimeException('third_fixture');
        $db->exec($migration003);
        $afterColumns = $columns();
        if (array_slice($afterColumns, 0, count($beforeColumns)) !== $beforeColumns || $keys() !== $beforeKeys || $foreignKeys() !== $beforeFks) throw new RuntimeException('third_existing_ddl');
        $added = array_slice($afterColumns, count($beforeColumns));
        $expectedColumns = [
            ['tipo_novedad', "enum('Inasistencia Total','Llegada Tardía')", 'YES', null, ''],
            ['observacion', 'varchar(255)', 'YES', null, ''],
            ['estado', "enum('Vigente','Cancelación Pendiente de Revisión','Cancelado Confirmado')", 'NO', 'Vigente', ''],
            ['id_asignacion_original', 'int', 'YES', null, ''],
            ['id_auxiliar_original', 'int', 'YES', null, ''],
            ['id_alerta_cobertura', 'int', 'YES', null, ''],
            ['actualizado_en', 'datetime', 'NO', 'CURRENT_TIMESTAMP', 'DEFAULT_GENERATED on update CURRENT_TIMESTAMP'],
        ];
        foreach ($added as &$column) {
            if ($column['COLUMN_NAME'] === 'actualizado_en') {
                $column['COLUMN_DEFAULT'] = strtoupper((string)$column['COLUMN_DEFAULT']);
                $column['EXTRA'] = str_ireplace('current_timestamp()', 'CURRENT_TIMESTAMP', $column['EXTRA']);
                $column['COLUMN_DEFAULT'] = str_replace('()', '', $column['COLUMN_DEFAULT']);
            }
            $column = array_values($column);
        }
        unset($column);
        if ($added !== $expectedColumns) throw new RuntimeException('third_added_ddl');
        $migrated = $avisos();
        foreach ($legacy as $i => $row) {
            if (array_intersect_key($migrated[$i], $row) !== $row || $migrated[$i]['tipo_novedad'] !== null || $migrated[$i]['observacion'] !== null || $migrated[$i]['estado'] !== 'Vigente' || $migrated[$i]['id_asignacion_original'] !== null || $migrated[$i]['id_auxiliar_original'] !== null || $migrated[$i]['id_alerta_cobertura'] !== null || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $migrated[$i]['actualizado_en'])) throw new RuntimeException('third_legacy');
        }
        $db->exec("INSERT INTO aviso_inasistencia (id_auxiliar, fecha_ausencia, turno, motivo, tipo_novedad, estado) VALUES ($aux, '2020-01-03', 'Tarde', 'Synthetic', 'Llegada Tardía', 'Cancelado Confirmado')");
        $valid = $avisos();
        if (count($valid) !== 3 || array_slice($valid, 0, 2) !== $migrated || $valid[2]['tipo_novedad'] !== 'Llegada Tardía' || $valid[2]['estado'] !== 'Cancelado Confirmado') throw new RuntimeException('third_valid');
        foreach (["tipo_novedad='invalid'", "estado='invalid'"] as $assignment) {
            $rejected = false;
            try { $db->exec('UPDATE aviso_inasistencia SET '.$assignment.' WHERE id_aviso='.(int)$valid[2]['id_aviso']); }
            catch (PDOException $e) { if (($e->errorInfo[0] ?? null) !== '01000' || ($e->errorInfo[1] ?? null) !== 1265) throw $e; $rejected = true; }
            if (!$rejected || $avisos() !== $valid) throw new RuntimeException('third_invalid');
        }
        $rejected = false;
        try { $db->exec($migration003); }
        catch (PDOException $e) { if (($e->errorInfo[0] ?? null) !== '42S21' || ($e->errorInfo[1] ?? null) !== 1060) throw $e; $rejected = true; }
        if (!$rejected || $avisos() !== $valid || $columns() !== $afterColumns || $keys() !== $beforeKeys || $foreignKeys() !== $beforeFks || $personnel() !== $withHash || $rows() !== $initial) throw new RuntimeException('third_repeat');
        echo "HISTORICAL_THIRD_STEP_CONTRACTS ok\n";

        // Synthetic dependencies are created before taking the group baseline.
        $db->exec("INSERT INTO rol (nombre_rol, descripcion) VALUES ('Synthetic', 'Fixture')");
        $role = (int)$db->lastInsertId();
        $db->exec("INSERT INTO usuario (id_rol, username, email, password_hash) VALUES ($role, 'synthetic', 'synthetic@example.invalid', 'synthetic')");
        $user = (int)$db->lastInsertId();
        $db->exec("INSERT INTO tutor_responsable (dni, nombre, apellido, parentesco, telefono_whatsapp, domicilio_barrio) VALUES ('synthetic', 'Synthetic', 'Fixture', 'Tutor', '000', 'Synthetic')");
        $tutor = (int)$db->lastInsertId();
        $db->exec("INSERT INTO infante (id_tutor, dni, nombre, apellido, fecha_nacimiento) VALUES ($tutor, 'synthetic', 'Synthetic', 'Fixture', '2020-01-01')");
        $child = (int)$db->lastInsertId();
        $snapshot = static function () use ($db): array {
            $result = [];
            foreach (['parametro_sistema'=>'id', 'personal_voluntario'=>'id_voluntario', 'auxiliar_sala'=>'id_auxiliar', 'aviso_inasistencia'=>'id_aviso', 'rol'=>'id_rol', 'tutor_responsable'=>'id_tutor', 'infante'=>'id_infante'] as $name => $id) {
                $result[$name] = $db->query("SELECT * FROM `$name` ORDER BY `$id`")->fetchAll(PDO::FETCH_ASSOC);
            }
            return $result;
        };
        $users = static fn(): array => $db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC);
        $baseline = $snapshot(); $legacyUsers = $users();
        $meta = static function (string $name) use ($db): array {
            $q = $db->prepare('SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? ORDER BY ORDINAL_POSITION');
            $q->execute([$name]); $columns = $q->fetchAll(PDO::FETCH_ASSOC);
            $q = $db->prepare('SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? ORDER BY INDEX_NAME, SEQ_IN_INDEX');
            $q->execute([$name]); $indexes = $q->fetchAll(PDO::FETCH_ASSOC);
            $q = $db->prepare('SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.key_column_usage WHERE table_schema=DATABASE() AND table_name=? AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY CONSTRAINT_NAME, ORDINAL_POSITION');
            $q->execute([$name]);
            return [$columns, $indexes, $q->fetchAll(PDO::FETCH_ASSOC)];
        };
        $userMeta = $meta('usuario');
        if ($meta('observacion_pedagogica')[0] !== [] || $meta('dispositivo_fichaje')[0] !== [] || in_array('debe_cambiar_password', array_column($userMeta[0], 'COLUMN_NAME'), true)) throw new RuntimeException('group_baseline');
        $reject = static function (callable $action, string $state, int $code, string $label): void {
            try { $action(); } catch (PDOException $e) {
                if (($e->errorInfo[0] ?? null) === $state && ($e->errorInfo[1] ?? null) === $code) return;
                throw new RuntimeException($label.' unexpected '.($e->errorInfo[0] ?? '?').'/'.($e->errorInfo[1] ?? '?'));
            }
            throw new RuntimeException($label.' accepted');
        };
        $db->exec($group[0]); $db->exec($group[1]); $db->exec($group[2]);
        $obsMeta = $meta('observacion_pedagogica'); $deviceMeta = $meta('dispositivo_fichaje'); $newUserMeta = $meta('usuario');
        if (array_column($obsMeta[0], 'COLUMN_NAME') !== ['id_observacion','id_infante','id_usuario','observacion','fecha_hora'] || array_column($deviceMeta[0], 'COLUMN_NAME') !== ['id_dispositivo','id_usuario','token_hash','vence_en','revocado_en'] || count($obsMeta[2]) !== 2 || count($deviceMeta[2]) !== 1) throw new RuntimeException('group_metadata');
        // Normalize MySQL's timestamp spelling while checking the audited column contracts.
        $columnShape = static function (array $columns): array {
            return array_map(static function (array $column): array {
                $default = $column['COLUMN_DEFAULT'];
                if ($default !== null && strtoupper(str_replace('()', '', (string)$default)) === 'CURRENT_TIMESTAMP') $default = 'CURRENT_TIMESTAMP';
                return [$column['COLUMN_NAME'], strtolower($column['COLUMN_TYPE']), $column['IS_NULLABLE'], $default, strtolower($column['EXTRA'])];
            }, $columns);
        };
        if ($columnShape($obsMeta[0]) !== [
            ['id_observacion','int','NO',null,'auto_increment'], ['id_infante','int','NO',null,''],
            ['id_usuario','int','NO',null,''], ['observacion','text','NO',null,''],
            ['fecha_hora','datetime','NO','CURRENT_TIMESTAMP','default_generated'],
        ] || $columnShape($deviceMeta[0]) !== [
            ['id_dispositivo','int','NO',null,'auto_increment'], ['id_usuario','int','NO',null,''],
            ['token_hash','char(64)','NO',null,''], ['vence_en','bigint','NO',null,''],
            ['revocado_en','bigint','YES',null,''],
        ]) throw new RuntimeException('group_column_contract');
        $fkShape = static fn(array $fks): array => array_map(static fn(array $fk): array => array_values($fk), $fks);
        if ($fkShape($obsMeta[2]) !== [['fk_observacion_autor','id_usuario','usuario','id_usuario'], ['fk_observacion_infante','id_infante','infante','id_infante']]
            || $fkShape($deviceMeta[2]) !== [['fk_dispositivo_usuario','id_usuario','usuario','id_usuario']]) throw new RuntimeException('group_fk_metadata');
        $indexShape = static function (array $indexes, string $name): array {
            return array_map(static fn(array $index): array => [(int)$index['NON_UNIQUE'], (int)$index['SEQ_IN_INDEX'], $index['COLUMN_NAME']], array_values(array_filter($indexes, static fn(array $index): bool => $index['INDEX_NAME'] === $name)));
        };
        if ($indexShape($obsMeta[1], 'idx_observacion_historia') !== [[1,1,'id_infante'],[1,2,'fecha_hora'],[1,3,'id_observacion']]) throw new RuntimeException('group_history_index');
        $q = $db->query("SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='dispositivo_fichaje' ORDER BY INDEX_NAME, SEQ_IN_INDEX");
        $unique = [];
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $index) $unique[$index['INDEX_NAME']][] = [(int)$index['NON_UNIQUE'], (int)$index['SEQ_IN_INDEX'], $index['COLUMN_NAME'], $index['SUB_PART']];
        if (!in_array([[0,1,'token_hash',null]], array_values($unique), true)) throw new RuntimeException('group_token_unique_metadata');
        $q = $db->query("SELECT CHARACTER_SET_NAME, COLLATION_NAME FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='dispositivo_fichaje' AND column_name='token_hash'");
        if ($q->fetch(PDO::FETCH_ASSOC) !== ['CHARACTER_SET_NAME'=>'ascii', 'COLLATION_NAME'=>'ascii_bin']) throw new RuntimeException('group_token_collation');
        $q = $db->query("SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('observacion_pedagogica','dispositivo_fichaje') ORDER BY TABLE_NAME");
        $tables = $q->fetchAll(PDO::FETCH_ASSOC);
        if (count($tables) !== 2 || $tables[0]['TABLE_NAME'] !== 'dispositivo_fichaje' || $tables[0]['ENGINE'] !== 'InnoDB' || $tables[1]['TABLE_NAME'] !== 'observacion_pedagogica' || $tables[1]['ENGINE'] !== 'InnoDB' || !str_starts_with($tables[1]['TABLE_COLLATION'], 'utf8mb4_')) throw new RuntimeException('group_table_metadata');
        $addedUser = array_slice($newUserMeta[0], count($userMeta[0]));
        if (array_slice($newUserMeta[0], 0, count($userMeta[0])) !== $userMeta[0] || $newUserMeta[1] !== $userMeta[1] || $newUserMeta[2] !== $userMeta[2] || count($addedUser) !== 1 || $addedUser[0]['COLUMN_NAME'] !== 'debe_cambiar_password' || $addedUser[0]['COLUMN_TYPE'] !== 'tinyint(1)' || $addedUser[0]['IS_NULLABLE'] !== 'NO' || (string)$addedUser[0]['COLUMN_DEFAULT'] !== '0') throw new RuntimeException('group_user_metadata');
        $migratedUsers = $users();
        foreach ($legacyUsers as $i => $row) {
            if (array_intersect_key($migratedUsers[$i], $row) !== $row || (string)$migratedUsers[$i]['debe_cambiar_password'] !== '0') throw new RuntimeException('group_user_legacy');
        }
        $token = str_repeat('a', 64);
        $db->exec("INSERT INTO observacion_pedagogica (id_infante, id_usuario, observacion) VALUES ($child, $user, 'Synthetic')");
        $db->exec("INSERT INTO dispositivo_fichaje (id_usuario, token_hash, vence_en) VALUES ($user, '$token', 2000000000)");
        $groupRows = static fn(): array => [$db->query('SELECT * FROM observacion_pedagogica ORDER BY id_observacion')->fetchAll(PDO::FETCH_ASSOC), $db->query('SELECT * FROM dispositivo_fichaje ORDER BY id_dispositivo')->fetchAll(PDO::FETCH_ASSOC)];
        $validRows = $groupRows();
        if (count($validRows[0]) !== 1 || count($validRows[1]) !== 1 || (int)$validRows[0][0]['id_infante'] !== $child || (int)$validRows[0][0]['id_usuario'] !== $user || (int)$validRows[1][0]['id_usuario'] !== $user || $validRows[1][0]['token_hash'] !== $token) throw new RuntimeException('group_valid');
        foreach (["INSERT INTO observacion_pedagogica (id_infante, id_usuario, observacion) VALUES (2147483647, $user, 'Synthetic')", "INSERT INTO observacion_pedagogica (id_infante, id_usuario, observacion) VALUES ($child, 2147483647, 'Synthetic')", "INSERT INTO dispositivo_fichaje (id_usuario, token_hash, vence_en) VALUES (2147483647, '".str_repeat('b', 64)."', 2000000000)"] as $invalidSql) {
            $reject(static fn() => $db->exec($invalidSql), '23000', 1452, 'group_fk');
            if ($groupRows() !== $validRows) throw new RuntimeException('group_fk_changed');
        }
        $reject(static fn() => $db->exec("INSERT INTO dispositivo_fichaje (id_usuario, token_hash, vence_en) VALUES ($user, '$token', 2000000000)"), '23000', 1062, 'group_unique');
        if ($groupRows() !== $validRows) throw new RuntimeException('group_unique_changed');
        foreach ($group as $i => $sql) {
            $reject(static fn() => $db->exec($sql), $i === 2 ? '42S21' : '42S01', $i === 2 ? 1060 : 1050, 'group_repeat_'.($i + 4));
            if ($groupRows() !== $validRows || $meta('observacion_pedagogica') !== $obsMeta || $meta('dispositivo_fichaje') !== $deviceMeta || $meta('usuario') !== $newUserMeta || $users() !== $migratedUsers || $snapshot() !== $baseline) throw new RuntimeException('group_repeat_changed');
        }
        echo "HISTORICAL_004_006_CONTRACTS ok\n";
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
