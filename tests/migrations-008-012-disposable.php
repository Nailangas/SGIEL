<?php
declare(strict_types=1);
// Parent-run only: minimal historical dependency fixture, not the 001–012 chain.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
if (array_slice($argv, 1) !== ['--isolated-only', '--mysqld='.MYSQLD]) {
    fwrite(STDERR, "Usage: php tests/migrations-008-012-disposable.php --isolated-only --mysqld=".MYSQLD."\n"); exit(1);
}
$repo = dirname(__DIR__); $mirror = null; $failed = false;
try {
    $show = static function (string $object, string $hash) use ($repo): string {
        $p = proc_open(['git','show',$object], [['pipe','r'],['pipe','w'],['pipe','w']], $pipes, $repo, null, ['bypass_shell'=>true]);
        if (!is_resource($p)) throw new RuntimeException('git_spawn');
        fclose($pipes[0]); $out = stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        if (proc_close($p) !== 0 || !is_string($out) || !hash_equals($hash, sha1('blob '.strlen($out)."\0".$out))) throw new RuntimeException('git_blob');
        return $out;
    };
    $schema = $show('22a1043d7281983843132ffa452fbb9f5a25d3c1:database/schema.sql','3e596158f33ccd5e3615d0313f88589cc24b47d2');
    $one = $show('b3f3864137e9e0b1fbee706c35e741317f3ab769:database/migrations/001_system_settings.sql','c16c02b40f97a83036c7b1b2e47f44fab79d6701');
    $files = [
        ['008_alerta_seguro_dias.sql','c11fe351f499f728b8b953e595ff2bcac0170c30','0fc270299d6b257161f863888dd189ec1e3469dc'],
        ['009_comedor_corte_turno.sql','c28ef12e3812bd6fe84cc1974523b3cd398c971e','08e245da631b4cffc8c011ea128e7724c4370dd8'],
        ['010_kiosco_token_dias.sql','c11fe351f499f728b8b953e595ff2bcac0170c30','2c0449cfa22d3519ecb4aa35a63ef5327a80d691'],
        ['011_ia_parametros.sql','c11fe351f499f728b8b953e595ff2bcac0170c30','cf2f8f4cec987fa964277566be4d7e8a896a93aa'],
        ['012_paginacion_filas.sql','c11fe351f499f728b8b953e595ff2bcac0170c30','b71f04d54664e95f759d723d2b238749ba75b1c3'],
    ];
    $group = [];
    foreach ($files as [$file,$commit,$hash]) {
        $sql = $show($commit.':database/migrations/'.$file,$hash);
        $path = $repo.'/database/migrations/'.$file;
        if (is_link($path) || !is_file($path) || file_get_contents($path) !== $sql) throw new RuntimeException('working_migration_mismatch '.$file);
        $group[] = $sql;
    }
    $statements = array_map('trim', explode(';', trim($one)));
    if (count($statements) !== 3 || $statements[2] !== '' || !str_starts_with($statements[0], 'CREATE TABLE IF NOT EXISTS parametro_sistema') || !str_starts_with($statements[1], 'INSERT INTO parametro_sistema')) throw new RuntimeException('001_shape');
    $temp = realpath(sys_get_temp_dir());
    if ($temp === false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $mirror = $temp.'/migration-008-012-'.bin2hex(random_bytes(16));
    if (!mkdir($mirror,0700)) throw new RuntimeException('mirror_create');
    foreach (['lib','lib/Seed','database','storage'] as $dir) if (!mkdir($mirror.'/'.$dir,0700)) throw new RuntimeException('mirror_create');
    $factory = 'lib/Seed/NativeMysqlFactory.php';
    if (is_link($repo.'/'.$factory) || !is_file($repo.'/'.$factory) || !copy($repo.'/'.$factory,$mirror.'/'.$factory)) throw new RuntimeException('mirror_copy');
    if (file_put_contents($mirror.'/database/schema.sql',$schema) !== strlen($schema)) throw new RuntimeException('mirror_schema');
    require $mirror.'/'.$factory;
    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($statements,$group,$files): void {
        $db = $owner->connection();
        $count = (int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='parametro_sistema'")->fetchColumn();
        if ($count !== 0) throw new RuntimeException('baseline_table');
        foreach ([$statements[0],$statements[1]] as $sql) $db->exec($sql);
        $rows = static fn(): array => $db->query('SELECT * FROM parametro_sistema ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $columns = static fn(): array => $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='parametro_sistema' ORDER BY ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
        $ddl = static fn(): array => $db->query('SHOW CREATE TABLE parametro_sistema')->fetch(PDO::FETCH_NUM);
        $expected = [
            'alerta_seguro_dias'=>['int','NO','7'], 'comedor_corte_turno_hora'=>['varchar(5)','NO','13:00'],
            'kiosco_token_dias'=>['int','NO','30'], 'ia_modelo'=>['varchar(100)','NO','llama3'],
            'ia_timeout_segundos'=>['int','NO','45'], 'paginacion_filas'=>['int','NO','20'],
        ];
        $beforeColumns = $columns(); $names = array_column($beforeColumns,'COLUMN_NAME');
        foreach (array_keys($expected) as $name) if (in_array($name,$names,true)) throw new RuntimeException('baseline_column '.$name);
        $db->exec('UPDATE parametro_sistema SET vacante_horas=96, disponibilidad_horas=24 WHERE id=1');
        $before = $rows();
        if (count($before) !== 1 || (string)$before[0]['id'] !== '1' || (string)$before[0]['vacante_horas'] !== '96' || (string)$before[0]['disponibilidad_horas'] !== '24') throw new RuntimeException('baseline_row');
        foreach ($group as $sql) $db->exec($sql);
        $afterColumns = $columns();
        if (array_slice($afterColumns,0,count($beforeColumns)) !== $beforeColumns || count($afterColumns) !== count($beforeColumns)+count($expected)) throw new RuntimeException('column_preservation');
        foreach (array_slice($afterColumns,count($beforeColumns)) as $column) {
            $name = $column['COLUMN_NAME'];
            if (!isset($expected[$name]) || [$column['COLUMN_TYPE'],$column['IS_NULLABLE'],(string)$column['COLUMN_DEFAULT']] !== $expected[$name]) throw new RuntimeException('column_metadata '.$name);
        }
        $expectedRow = $before[0]; foreach ($expected as $name=>$meta) $expectedRow[$name] = $meta[2];
        $normalize = static fn(array $row): array => array_map(static fn($value) => $value === null ? null : (string)$value,$row);
        $initial = $rows();
        if (count($initial) !== 1 || $normalize($initial[0]) !== $normalize($expectedRow)) throw new RuntimeException('row_preservation');
        $create = $ddl();
        $checks = $db->query("SELECT tc.CONSTRAINT_NAME,cc.CHECK_CLAUSE,tc.ENFORCED FROM information_schema.table_constraints tc JOIN information_schema.check_constraints cc ON cc.CONSTRAINT_SCHEMA=tc.CONSTRAINT_SCHEMA AND cc.CONSTRAINT_NAME=tc.CONSTRAINT_NAME WHERE tc.TABLE_SCHEMA=DATABASE() AND tc.TABLE_NAME='parametro_sistema' AND tc.CONSTRAINT_TYPE='CHECK'")->fetchAll(PDO::FETCH_ASSOC);
        foreach (['alerta_seguro_dias','comedor_corte_turno_hora','kiosco_token_dias','ia_timeout_segundos','paginacion_filas'] as $name) {
            $matching = array_values(array_filter($checks, static fn($check) => str_contains($check['CHECK_CLAUSE'],'`'.$name.'`')));
            if (count($matching) !== 1 || $matching[0]['ENFORCED'] !== 'YES') throw new RuntimeException('constraint_metadata '.$name);
            if (in_array($name,['ia_timeout_segundos','paginacion_filas'],true) && $matching[0]['CONSTRAINT_NAME'] !== 'chk_'.$name) throw new RuntimeException('constraint_name '.$name);
        }
        echo "FIRST_APPLICATION ok\n";
        $valid = ["alerta_seguro_dias=1","alerta_seguro_dias=365","comedor_corte_turno_hora='00:00'","comedor_corte_turno_hora='23:59'","kiosco_token_dias=1","kiosco_token_dias=365","ia_timeout_segundos=1","ia_timeout_segundos=300","paginacion_filas=5","paginacion_filas=100","ia_modelo=''","ia_modelo='synthetic'"];
        foreach ($valid as $assignment) {
            [$name,$value] = explode('=', $assignment, 2);
            $prior = $rows(); $db->exec('UPDATE parametro_sistema SET '.$assignment.' WHERE id=1');
            $wanted = $prior[0]; $wanted[$name] = trim($value, "'"); $observed = $rows();
            if (count($observed) !== 1 || $normalize($observed[0]) !== $normalize($wanted)) throw new RuntimeException('valid_boundary '.$assignment);
        }
        $stable = $rows();
        $invalid = [
            ['alerta_seguro_dias=0','HY000',3819],['alerta_seguro_dias=366','HY000',3819],['alerta_seguro_dias=NULL','23000',1048],
            ["comedor_corte_turno_hora='24:00'",'HY000',3819],["comedor_corte_turno_hora='12:60'",'HY000',3819],["comedor_corte_turno_hora='1:00'",'HY000',3819],['comedor_corte_turno_hora=NULL','23000',1048],
            ['kiosco_token_dias=0','HY000',3819],['kiosco_token_dias=366','HY000',3819],['kiosco_token_dias=NULL','23000',1048],
            ['ia_modelo=NULL','23000',1048],['ia_timeout_segundos=0','HY000',3819],['ia_timeout_segundos=301','HY000',3819],['ia_timeout_segundos=NULL','23000',1048],
            ['paginacion_filas=4','HY000',3819],['paginacion_filas=101','HY000',3819],['paginacion_filas=NULL','23000',1048],
        ];
        $reject = static function (callable $action,string $state,int $code,string $label): void {
            try { $action(); } catch (PDOException $e) {
                $actualState = $e->errorInfo[0] ?? null; $actualCode = $e->errorInfo[1] ?? null;
                if ($actualState === $state && $actualCode === $code) return;
                $safeState = is_string($actualState) && preg_match('/\A[A-Z0-9]{5}\z/', $actualState) ? $actualState : 'unknown';
                $safeCode = is_int($actualCode) ? (string)$actualCode : 'unknown';
                throw new RuntimeException("unexpected_error $label expected=$state/$code actual=$safeState/$safeCode");
            }
            throw new RuntimeException("expected_error $label expected=$state/$code actual=none");
        };
        foreach ($invalid as [$assignment,$state,$code]) {
            $reject(static fn() => $db->exec('UPDATE parametro_sistema SET '.$assignment.' WHERE id=1'),$state,$code,'boundary:'.explode('=',$assignment,2)[0]);
            if ($rows() !== $stable || $columns() !== $afterColumns || $ddl() !== $create) throw new RuntimeException('rejection_changed '.$assignment);
        }
        echo "BOUNDARIES_AND_REJECTIONS ok\n";
        foreach ($group as $index=>$sql) {
            [$state,$code] = in_array($files[$index][0],['011_ia_parametros.sql','012_paginacion_filas.sql'],true) ? ['HY000',3822] : ['42S21',1060];
            $reject(static fn() => $db->exec($sql),$state,$code,'repeat:'.$files[$index][0]);
            if ($rows() !== $stable || $columns() !== $afterColumns || $ddl() !== $create) throw new RuntimeException('repeat_changed');
        }
        echo "NON_REENTRANT_REJECTIONS ok\n";
    });
} catch (Throwable $e) { fwrite(STDERR,'FAILED '.get_class($e).' '.$e->getMessage()."\n"); $failed = true; }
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
