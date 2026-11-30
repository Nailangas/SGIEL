<?php
declare(strict_types=1);
// Parent-run only. The nullable legacy-date guard case is a synthetic variant.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
function vaccineCheckMatches(string $clause): bool {
    foreach (['Aplicada','Pendiente'] as $value) {
        $clause = str_replace(["_utf8mb4\\'$value\\'", "_utf8mb4'$value'"], "'$value'", $clause);
    }
    $clause = preg_replace_callback("/'[^']*'|[\\s`]+/", static fn($m) => $m[0][0] === "'" ? $m[0] : '', $clause);
    $atom = static fn(string $s): string => '(?:'.preg_quote($s, '/').'|\\('.preg_quote($s, '/').'\\))';
    $left = $atom("estado_vacunacion='Aplicada'").'and'.$atom('fecha_aplicacionisnotnull');
    $right = $atom("estado_vacunacion='Pendiente'").'and'.$atom('fecha_aplicacionisnull');
    return (bool)preg_match('/\\A(?:\\(\\('.$left.'\\)or\\('.$right.'\\)\\)|\\('.$left.'\\)or\\('.$right.'\\))\\z/', $clause);
}
if (array_slice($argv, 1) === ['--metadata-self-test']) {
    $native = "(((`estado_vacunacion` = _utf8mb4\\'Aplicada\\') and (`fecha_aplicacion` is not null)) or ((`estado_vacunacion` = _utf8mb4\\'Pendiente\\') and (`fecha_aplicacion` is null)))";
    $plain = "(`estado_vacunacion` = 'Aplicada' and `fecha_aplicacion` is not null) or (`estado_vacunacion` = 'Pendiente' and `fecha_aplicacion` is null)";
    $cases = [$native => true, $plain => true,
        str_replace(' and ', ' or ', $native) => false,
        str_replace(' or ', ' and ', $native) => false,
        str_replace(' not null', ' null', $native) => false,
        str_replace(['Aplicada','Pendiente'], ['Pendiente','Aplicada'], $native) => false,
        str_replace('Aplicada', 'aplicada', $native) => false,
        str_replace(') or (', ' or ', $native) => false];
    foreach ($cases as $input => $expected) if (vaccineCheckMatches($input) !== $expected) { fwrite(STDERR, "metadata case failed\n"); exit(1); }
    echo 'metadata cases '.count($cases)." passed\n"; exit(0);
}
if (array_slice($argv, 1) !== ['--isolated-only', '--mysqld='.MYSQLD]) {
    fwrite(STDERR, "Usage: php tests/migration-015-vaccine-disposable.php --isolated-only --mysqld=".MYSQLD."\n"); exit(1);
}
$repo = dirname(__DIR__); $mirror = null; $failed = false; $phase = 'pre_factory';
$report = static function (PDOException $e, string $phase): void {
    $state = $e->errorInfo[0] ?? $e->getCode(); $errno = $e->errorInfo[1] ?? null;
    $state = is_string($state) && preg_match('/\A[A-Z0-9]{5}\z/D', $state) ? $state : 'unknown';
    $errno = (is_int($errno) || (is_string($errno) && ctype_digit($errno))) ? (string)$errno : 'unknown';
    fwrite(STDERR, "PDO_DIAGNOSTIC phase=$phase sqlstate=$state errno=$errno\n");
};
try {
    $show = static function (string $object, string $hash) use ($repo): string {
        $p = proc_open(['git','show',$object], [['pipe','r'],['pipe','w'],['pipe','w']], $pipes, $repo, null, ['bypass_shell'=>true]);
        if (!is_resource($p)) throw new RuntimeException('git_spawn');
        fclose($pipes[0]); $out = stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        if (proc_close($p) !== 0 || !is_string($out) || !hash_equals($hash, sha1('blob '.strlen($out)."\0".$out))) throw new RuntimeException('git_blob');
        return $out;
    };
    $schema = $show('22a1043d7281983843132ffa452fbb9f5a25d3c1:database/schema.sql','3e596158f33ccd5e3615d0313f88589cc24b47d2');
    $sql = $show('c11fe351f499f728b8b953e595ff2bcac0170c30:database/migrations/015_vacuna_contract.sql','0ddf91dffe6b3c10d4e74697ec6a8d95282c0372');
    $path = $repo.'/database/migrations/015_vacuna_contract.sql';
    if (is_link($path) || !is_file($path) || file_get_contents($path) !== $sql) throw new RuntimeException('working_migration_mismatch');
    if (!preg_match('/\A.*?DELIMITER \$\$\s+(CREATE PROCEDURE sgiel_migrate_015\(\).*?END)\$\$\s+DELIMITER ;\s+(CALL sgiel_migrate_015\(\));\s+(?:--[^\r\n]*(?:\r?\n|\z)\s*)+\z/s', $sql, $match)) throw new RuntimeException('migration_shape');
    $create = $match[1]; $call = $match[2];
    $temp = realpath(sys_get_temp_dir());
    if ($temp === false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $mirror = $temp.'/migration-015-'.bin2hex(random_bytes(16));
    if (!mkdir($mirror,0700)) throw new RuntimeException('mirror_create');
    foreach (['lib','lib/Seed','database','storage'] as $dir) if (!mkdir($mirror.'/'.$dir,0700)) throw new RuntimeException('mirror_create');
    $factory = 'lib/Seed/NativeMysqlFactory.php';
    if (is_link($repo.'/'.$factory) || !is_file($repo.'/'.$factory) || !copy($repo.'/'.$factory,$mirror.'/'.$factory)) throw new RuntimeException('mirror_copy');
    if (file_put_contents($mirror.'/database/schema.sql',$schema) !== strlen($schema)) throw new RuntimeException('mirror_schema');
    require $mirror.'/'.$factory;
    $phase = 'factory_setup';
    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($create,$call,&$phase,$report): void {
      try {
        $phase = 'callback_connection'; $db = $owner->connection();
        $phase = 'seed';
        $db->exec("INSERT INTO tutor_responsable (id_tutor,dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio) VALUES (1,'synthetic-t','Tutor','Ejemplo','Tutor','000','Ejemplo')");
        $db->exec("INSERT INTO infante (id_infante,id_tutor,dni,nombre,apellido,fecha_nacimiento) VALUES (1,1,'synthetic-i','Infante','Ejemplo','2020-01-01')");
        $db->exec("INSERT INTO ficha_medica (id_ficha,id_infante,grupo_sanguineo,factor_rh,peso_kg,talla_cm,ultima_actualizacion) VALUES (1,1,'O','+',20,110,'2024-01-01')");
        $db->exec("INSERT INTO vacuna_infante (id_vacuna,id_ficha,nombre_vacuna,dosis,fecha_aplicacion) VALUES (1,1,'Vacuna A','Primera','2021-01-02'),(2,1,'Vacuna B','Segunda','2022-03-04')");
        $rows = static fn(): array => $db->query('SELECT * FROM vacuna_infante ORDER BY id_vacuna')->fetchAll(PDO::FETCH_ASSOC);
        $ddl = static fn(): string => $db->query('SHOW CREATE TABLE vacuna_infante')->fetch(PDO::FETCH_NUM)[1];
        $columns = static fn(): array => $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='vacuna_infante' ORDER BY ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
        $keys = static fn(): array => $db->query("SELECT CONSTRAINT_NAME,ORDINAL_POSITION,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.key_column_usage WHERE table_schema=DATABASE() AND table_name='vacuna_infante' ORDER BY CONSTRAINT_NAME,ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
        $routine = static fn(): int => (int)$db->query("SELECT COUNT(*) FROM information_schema.routines WHERE routine_schema=DATABASE() AND routine_name='sgiel_migrate_015' AND routine_type='PROCEDURE'")->fetchColumn();
        $run = static function (string $sql) use ($db): void {
            $s = $db->query($sql); if ($s === false) throw new RuntimeException('migration_query');
            do { if ($s->columnCount() > 0) $s->fetchAll(PDO::FETCH_ASSOC); } while ($s->nextRowset());
            $s->closeCursor();
        };
        $reject = static function (callable $action, string $state, int $errno) use ($report, &$phase): void {
            try { $action(); } catch (PDOException $e) {
                if (($e->errorInfo[0] ?? null) === $state && (int)($e->errorInfo[1] ?? 0) === $errno) return;
                $report($e,$phase); throw new RuntimeException('unexpected_error');
            }
            throw new RuntimeException('expected_rejection');
        };
        $phase = 'baseline'; $oldRows = $rows(); $oldDdl = $ddl(); $oldColumns = $columns(); $oldKeys = $keys();
        $expectedColumns = [
            ['id_vacuna','int','NO',null],['id_ficha','int','NO',null],['nombre_vacuna','varchar(100)','NO',null],
            ['dosis','varchar(50)','NO',null],['fecha_aplicacion','date','NO',null],
        ];
        $expectedKeys = [
            ['fk_vacuna_ficha',1,'id_ficha','ficha_medica','id_ficha'],['PRIMARY',1,'id_vacuna',null,null],
            ['uk_ficha_vacuna_dosis',1,'id_ficha',null,null],['uk_ficha_vacuna_dosis',2,'nombre_vacuna',null,null],['uk_ficha_vacuna_dosis',3,'dosis',null,null],
        ];
        $normalizedKeys = array_map(static function ($row) { $row['ORDINAL_POSITION'] = (int)$row['ORDINAL_POSITION']; return array_values($row); },$oldKeys);
        $indexes = $db->query("SELECT INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART,EXPRESSION FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='vacuna_infante' AND NON_UNIQUE=0 ORDER BY INDEX_NAME,SEQ_IN_INDEX")->fetchAll(PDO::FETCH_ASSOC);
        $expectedIndexes = [['PRIMARY',0,1,'id_vacuna',null,null],['uk_ficha_vacuna_dosis',0,1,'id_ficha',null,null],['uk_ficha_vacuna_dosis',0,2,'nombre_vacuna',null,null],['uk_ficha_vacuna_dosis',0,3,'dosis',null,null]];
        $normalizedIndexes = array_map(static function ($row) { $row['NON_UNIQUE']=(int)$row['NON_UNIQUE']; $row['SEQ_IN_INDEX']=(int)$row['SEQ_IN_INDEX']; return array_values($row); },$indexes);
        if (array_map('array_values',$oldColumns) !== $expectedColumns || $normalizedKeys!==$expectedKeys || $normalizedIndexes!==$expectedIndexes || count($oldRows)!==2 || $routine()!==0) throw new RuntimeException('baseline');
        $phase = 'synthetic_nullable_variant';
        $db->exec('ALTER TABLE vacuna_infante MODIFY COLUMN fecha_aplicacion date NULL');
        $db->exec('UPDATE vacuna_infante SET fecha_aplicacion=NULL WHERE id_vacuna=1');
        $variantDdl = $ddl(); $variantRows = $rows();
        $run($create);
        try {
            $phase = 'guard_call'; $reject(static fn() => $run($call),'45000',1644);
            if ($rows() !== $variantRows || $ddl() !== $variantDdl || $routine()!==1) throw new RuntimeException('guard_changed');
            echo "SYNTHETIC_NULL_GUARD ok\n";
        } finally { $phase = 'guard_routine_cleanup'; $db->exec('DROP PROCEDURE sgiel_migrate_015'); }
        $phase = 'restore_authentic_fixture';
        $db->exec("UPDATE vacuna_infante SET fecha_aplicacion='2021-01-02' WHERE id_vacuna=1");
        $db->exec('ALTER TABLE vacuna_infante MODIFY COLUMN fecha_aplicacion date NOT NULL');
        if ($ddl() !== $oldDdl || $rows() !== $oldRows || $columns() !== $oldColumns || $keys() !== $oldKeys || $routine()!==0) throw new RuntimeException('baseline_not_restored');
        echo "BASELINE_RESTORED ok\n";
        $phase = 'create_original'; $run($create);
        try {
            $phase = 'first_call'; $run($call);
            $phase = 'first_metadata'; $newColumns = $columns(); $newKeys = $keys(); $newDdl = $ddl();
            $expectedNew = [
                ['id_vacuna','int','NO',null],['id_ficha','int','NO',null],['nombre_vacuna','varchar(100)','NO',null],['dosis','varchar(50)','NO',null],
                ['estado_vacunacion',"enum('Aplicada','Pendiente')",'NO','Aplicada'],['fecha_aplicacion','date','YES',null],
                ['lote','varchar(40)','YES',null],['centro_salud_efector','varchar(100)','YES',null],
            ];
            $preserved = $rows(); foreach ($preserved as &$row) { if ($row['estado_vacunacion'] !== 'Aplicada' || $row['lote'] !== null || $row['centro_salud_efector'] !== null) throw new RuntimeException('legacy_defaults'); unset($row['estado_vacunacion'],$row['lote'],$row['centro_salud_efector']); } unset($row);
            $check = $db->query("SELECT tc.ENFORCED,cc.CHECK_CLAUSE FROM information_schema.table_constraints tc JOIN information_schema.check_constraints cc ON tc.CONSTRAINT_SCHEMA=cc.CONSTRAINT_SCHEMA AND tc.CONSTRAINT_NAME=cc.CONSTRAINT_NAME WHERE tc.TABLE_SCHEMA=DATABASE() AND tc.TABLE_NAME='vacuna_infante' AND tc.CONSTRAINT_NAME='chk_vacuna_estado_fecha' AND tc.CONSTRAINT_TYPE='CHECK'")->fetchAll(PDO::FETCH_ASSOC);
            $clause = count($check)===1 ? $check[0]['CHECK_CLAUSE'] : '';
            $actualNew = array_map('array_values',$newColumns);
            if ($actualNew !== $expectedNew) {
                fwrite(STDERR, 'COLUMN_COUNTS actual='.count($actualNew).' expected='.count($expectedNew)."\n");
                foreach ($expectedNew as $i => $expectedColumn) {
                    foreach (['name','type','nullable','default'] as $j => $label) {
                        if (!isset($actualNew[$i]) || !array_key_exists($j,$actualNew[$i]) || $actualNew[$i][$j] !== $expectedColumn[$j]) {
                            fwrite(STDERR, 'COLUMN_MISMATCH position='.($i+1).' field='.$label."\n");
                        }
                    }
                }
                throw new RuntimeException('first_columns');
            }
            if ($newKeys !== $oldKeys) throw new RuntimeException('first_keys');
            if ($preserved !== $oldRows) throw new RuntimeException('first_rows');
            if (count($check)!==1) throw new RuntimeException('first_check_count');
            if ($check[0]['ENFORCED']!=='YES') throw new RuntimeException('first_check_enforced');
            if (!vaccineCheckMatches($clause)) {
                fwrite(STDERR, 'CHECK_CLAUSE_COMPARISON '.json_encode(['actual'=>$clause,'expected'=>"(estado_vacunacion='Aplicada' and fecha_aplicacion is not null) or (estado_vacunacion='Pendiente' and fecha_aplicacion is null)"], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
                throw new RuntimeException('first_check_clause');
            }
            if ($routine()!==1) throw new RuntimeException('first_routine');
            echo "AUTHENTIC_FIRST_APPLICATION ok\n";
            $phase = 'valid_values';
            $db->exec("INSERT INTO vacuna_infante (id_vacuna,id_ficha,nombre_vacuna,dosis,estado_vacunacion,fecha_aplicacion) VALUES (3,1,'Vacuna C','Primera','Pendiente',NULL),(4,1,'Vacuna D','Primera','Aplicada','2023-05-06')");
            $stable = $rows();
            if (count($stable)!==4 || $stable[2]['estado_vacunacion']!=='Pendiente' || $stable[2]['fecha_aplicacion']!==null || $stable[3]['estado_vacunacion']!=='Aplicada' || $stable[3]['fecha_aplicacion']!=='2023-05-06') throw new RuntimeException('valid_values');
            $stableDdl = $ddl();
            foreach (['aplicada_null' => "UPDATE vacuna_infante SET fecha_aplicacion=NULL WHERE id_vacuna=4", 'pendiente_date' => "UPDATE vacuna_infante SET fecha_aplicacion='2024-01-01' WHERE id_vacuna=3"] as $label => $invalid) {
                $phase = 'invalid_pair_'.$label; $reject(static fn() => $db->exec($invalid),'HY000',3819);
                $actualRows = $rows(); $actualDdl = $ddl();
                if ($actualRows !== $stable) throw new RuntimeException('rows_changed_'.$label);
                if ($actualDdl !== $stableDdl) {
                    $pattern = '/ AUTO_INCREMENT=([0-9]+)/';
                    $expectedCount = preg_match_all($pattern, $stableDdl, $expectedCounter);
                    $actualCount = preg_match_all($pattern, $actualDdl, $actualCounter);
                    $counterOnly = $expectedCount === 1 && $actualCount === 1 &&
                        preg_replace($pattern, ' AUTO_INCREMENT=<counter>', $stableDdl) === preg_replace($pattern, ' AUTO_INCREMENT=<counter>', $actualDdl);
                    fwrite(STDERR, 'DDL_DIAGNOSTIC case='.$label.' counter_only='.($counterOnly ? 'yes' : 'no').
                        ' expected_auto_increment='.($expectedCount === 1 ? $expectedCounter[1][0] : 'unknown').
                        ' actual_auto_increment='.($actualCount === 1 ? $actualCounter[1][0] : 'unknown')."\n");
                    throw new RuntimeException('DDL_changed_'.$label);
                }
            }
            echo "BOUNDARIES_AND_REJECTIONS ok\n";
            $phase = 'repeat_create'; $reject(static fn() => $run($create),'42000',1304);
            if ($rows()!==$stable || $ddl()!==$stableDdl || $routine()!==1) throw new RuntimeException('repeat_changed');
            echo "WHOLE_REPEAT_REJECTION ok\n";
        } finally { $phase = 'routine_cleanup'; $db->exec('DROP PROCEDURE sgiel_migrate_015'); }
      } catch (PDOException $e) { $report($e,$phase); throw $e; }
    });
} catch (Throwable $e) { if ($e instanceof PDOException && $phase === 'factory_setup') $report($e,$phase); fwrite(STDERR,'FAILED '.get_class($e).' '.($e instanceof PDOException ? 'database_error' : $e->getMessage())."\n"); $failed = true; }
finally {
    if ($mirror !== null && is_dir($mirror) && !is_link($mirror)) {
        foreach (['lib/Seed/NativeMysqlFactory.php','database/schema.sql'] as $file) {
            $p = $mirror.'/'.$file; if (is_file($p) && !is_link($p) && !unlink($p)) $failed = true;
        }
        foreach (['lib/Seed','lib','database','storage',''] as $dir) {
            $p = $mirror.($dir === '' ? '' : '/'.$dir);
            if (is_dir($p) && !is_link($p) && !@rmdir($p)) { fwrite(STDERR,"MIRROR_RETAINED $mirror\n"); $failed = true; break; }
        }
    }
}
exit($failed ? 1 : 0);
