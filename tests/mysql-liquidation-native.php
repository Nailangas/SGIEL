<?php
declare(strict_types=1);
/** Safe default: php tests/mysql-liquidation-native.php --structural-only
 * Opt-in (parent background supervision only):
 * php tests/mysql-liquidation-native.php --native --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
 * No historical suite is loaded or run. See docs/evidencias/mysql-liquidacion-022.md.
 */
require __DIR__ . '/fixtures/mysql-liquidation-native-worker.php';
const LIQ_BINARY = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
$checks = 0;
function verify(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    ++$checks; echo "PASS $label\n";
}
function phase(string $label, callable $call): void {
    echo "PHASE $label BEGIN\n"; $start = microtime(true);
    try { $call(); echo "PHASE $label PASS\n"; }
    finally { printf("TIME %s %.3fs\n", $label, microtime(true)-$start); }
}
function environment(callable $read): array {
    $env = [];
    foreach (['SystemRoot','WINDIR'] as $key) {
        $value = $read($key);
        if (!is_string($value) || !preg_match('~^[A-Za-z]:[\\\\/]~', $value) || str_contains($value, "\0")) throw new RuntimeException('Invalid Windows directory: ' . $key);
        $env[$key] = $value;
    }
    return $env;
}
function command(string $dir, array $extra): array {
    return [LIQ_BINARY,'--no-defaults','--basedir=' . dirname(dirname(LIQ_BINARY)),
        '--datadir=' . $dir,'--tmpdir=' . dirname($dir) . '/tmp', ...$extra];
}
// Same strict line/delimiter contract as the read-only historical launcher.
function sql(PDO $db, string $bytes): void {
    $delimiter = ';'; $pending = '';
    foreach (explode("\n", $bytes) as $line) {
        if (preg_match('/^DELIMITER (\S+)\r?$/', $line, $m)) {
            if (trim($pending) !== '') throw new RuntimeException('Pending SQL before delimiter.');
            $delimiter = $m[1]; continue;
        }
        if ($pending === '' && (trim($line) === '' || str_starts_with(ltrim($line), '--'))) continue;
        $pending .= $line . "\n";
        if (str_ends_with(rtrim($pending), $delimiter)) {
            $db->exec(substr(rtrim($pending), 0, -strlen($delimiter))); $pending = '';
            $warnings = $db->query('SHOW WARNINGS')->fetchAll(PDO::FETCH_ASSOC);
            if ($warnings) echo 'SQL_WARNINGS ' . json_encode($warnings, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        }
    }
    if (trim($pending) !== '') throw new RuntimeException('Unterminated SQL.');
}
function rows(PDO $db): array {
    $state = [];
    foreach (['personal_voluntario','jornada','liquidacion','liquidacion_jornada','log_auditoria'] as $table)
        $state[$table] = $db->query("SELECT * FROM `$table` ORDER BY 1,2")->fetchAll(PDO::FETCH_ASSOC);
    return $state;
}
function reject(PDO $db, callable $call, string $class, string $message, ?int $code = null): void {
    $before = rows($db); $caught = null;
    try { $call(); } catch (Throwable $e) { $caught = $e; }
    verify($caught !== null && get_class($caught) === $class, 'exact rejection class ' . $class);
    if ($caught instanceof PDOException) {
        echo 'MYSQL_ERROR ' . json_encode($caught->errorInfo, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        verify(($caught->errorInfo[1] ?? null) === $code && ($code === 1644 ? $caught->errorInfo[2] === $message : str_contains($caught->errorInfo[2], $message)), "MySQL code $code message $message");
    } else verify($caught->getMessage() === $message, 'exact domain message');
    verify(rows($db) === $before && !$db->inTransaction(), 'all stored rows/audit unchanged and transaction closed');
}
function diagnostics(string $root): void {
    foreach (['init.stdout','init.stderr','server.stdout','server.stderr','server.log'] as $name) {
        $path = $root . '/' . $name;
        if (!is_file($path) || is_link($path) || dirname((string)realpath($path)) !== realpath($root)) { echo "LOG $name MISSING_OR_REFUSED\n"; continue; }
        echo "LOG $name BEGIN\n" . file_get_contents($path) . "\nLOG $name END\n";
    }
}
function removeOwned(string $root): void {
    // Only the fresh random root created by this invocation, never a caller path.
    $real = realpath($root);
    if ($real === false || is_link($root) || !str_starts_with(basename($root), 'sgiel-liq-')) throw new RuntimeException('Cleanup ownership refused.');
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) {
        if ($item->isLink() || !str_starts_with((string)$item->getRealPath(), $real . DIRECTORY_SEPARATOR)) throw new RuntimeException('Cleanup escape refused.');
        if ($item->isDir()) rmdir($item->getPathname()); else unlink($item->getPathname());
    }
    rmdir($root);
}
function concurrent(PDO $db, int $port, string $dir, array $env): array {
    $children = []; $results = [];
    try {
        for ($i=0; $i<2; ++$i) {
            $p = proc_open([PHP_BINARY,__DIR__ . '/fixtures/mysql-liquidation-native-worker.php'], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes, __DIR__, $env, ['bypass_shell'=>true]);
            if (!is_resource($p)) throw new RuntimeException('Worker spawn failed.');
            $children[] = [$p,$pipes];
            fwrite($pipes[0], json_encode(['port'=>$port,'dir'=>$dir], JSON_THROW_ON_ERROR) . "\n"); fflush($pipes[0]);
        }
        $connections = [];
        foreach ($children as [$p,$pipes]) {
            stream_set_timeout($pipes[1], 20); $line = fgets($pipes[1]);
            echo 'WORKER_READY_STDOUT ' . json_encode($line) . "\n";
            $ready = json_decode((string)$line, true, 512, JSON_THROW_ON_ERROR);
            verify(($ready['ready'] ?? false) === true && is_int($ready['connection']), 'worker identity checked before barrier');
            $connections[] = $ready['connection'];
        }
        verify(count(array_unique($connections)) === 2, 'two real distinct worker connections');
        $db->beginTransaction(); $db->query('SELECT * FROM personal_voluntario WHERE id_voluntario=3 FOR UPDATE')->fetchAll();
        foreach ($children as [$p,$pipes]) { fwrite($pipes[0], "GO\n"); fflush($pipes[0]); }
        $deadline = microtime(true)+20;
        do {
            $waits = $db->query('SELECT DISTINCT t.PROCESSLIST_ID FROM performance_schema.data_lock_waits w JOIN performance_schema.threads t ON t.THREAD_ID=w.REQUESTING_THREAD_ID')->fetchAll(PDO::FETCH_COLUMN);
            if (count(array_intersect($connections, array_map('intval',$waits))) === 2) break;
            usleep(10000);
        } while (microtime(true)<$deadline);
        echo 'OBSERVED_BLOCKED_CONNECTIONS ' . json_encode($waits) . "\n";
        verify(count(array_intersect($connections, array_map('intval',$waits))) === 2, 'both actual emit transactions observed blocked before release');
        $db->commit();
        foreach ($children as $i=>[$p,$pipes]) {
            fclose($pipes[0]); $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]); $code = proc_close($p); unset($children[$i]);
            echo "WORKER_STDOUT BEGIN\n$out\nWORKER_STDOUT END\nWORKER_STDERR BEGIN\n$err\nWORKER_STDERR END\nWORKER_EXIT $code\n";
            verify($code === 0 && $err === '', 'worker exit0 stderr empty');
            $results[] = json_decode(trim($out), true, 512, JSON_THROW_ON_ERROR);
        }
        return $results;
    } finally {
        if ($db->inTransaction()) $db->rollBack();
        foreach ($children as [$p,$pipes]) {
            fclose($pipes[0]); $status = proc_get_status($p);
            if ($status['running']) proc_terminate($p);
            foreach ([1,2] as $n) { echo "FAILED_WORKER_STREAM_$n " . stream_get_contents($pipes[$n]) . "\n"; fclose($pipes[$n]); }
            echo 'FAILED_WORKER_EXIT ' . proc_close($p) . "\n";
        }
    }
}
$root = null; $server = null; $db = null; $identity = false; $exit = 1; $safe = true;
try {
    $args = array_slice($argv,1); $native = in_array('--native',$args,true);
    foreach ($args as $arg) if (!in_array($arg,['--native','--structural-only','--mysqld=' . LIQ_BINARY],true)) throw new RuntimeException('Unknown argument.');
    if ($native && (in_array('--structural-only',$args,true) || !in_array('--mysqld=' . LIQ_BINARY,$args,true))) throw new RuntimeException('Native requires exact binary and no structural flag.');
    if (!$native && in_array('--mysqld=' . LIQ_BINARY,$args,true)) throw new RuntimeException('Binary requires --native.');
    $repo = dirname(__DIR__); $manifest = ['tests/mysql-liquidation-native.php','tests/fixtures/mysql-liquidation-native-worker.php','models/WeeklyLiquidation.php','database/schema.sql','database/migrations/022_liquidacion_jornadas.sql'];
    foreach ($manifest as $path) {
        $full = $repo . '/' . $path;
        verify(is_file($full) && !is_link($full) && realpath($full) !== false, 'public regular manifest ' . $path);
        echo 'SHA256 ' . $path . ' ' . hash_file('sha256',$full) . "\n";
    }
    $schema = file_get_contents($repo . '/database/schema.sql'); $migration = file_get_contents($repo . '/database/migrations/022_liquidacion_jornadas.sql');
    $ddl = substr($migration, strpos($migration,'CREATE TABLE'));
    verify(substr_count($schema,$ddl) === 1 && str_ends_with($schema,$ddl), 'schema ends with exact actual022 DDL');
    $without = substr($schema,0,-strlen($ddl));
    verify(!str_contains($without,'CREATE TABLE `liquidacion_jornada`'), 'equivalent complete pre022 schema prepared by removing sole terminal022 DDL');
    $probe = command('C:/OS Temp/owned/data',['--initialize-insecure']);
    verify($probe[1] === '--no-defaults' && in_array('--tmpdir=C:/OS Temp/owned/tmp',$probe,true), 'explicit no-defaults first argv and owned temp paths');
    $keys = []; $env = environment(static function(string $key) use (&$keys): string { $keys[]=$key; return 'C:/Windows'; });
    verify($keys === ['SystemRoot','WINDIR'] && array_keys($env) === $keys, 'environment reads only authorized keys');
    liquidationIdentity(['dir'=>'C:\\owned\\data\\','port'=>43307,'version'=>'8.4.3'],43307,'C:/owned/data');
    verify(true,'canonical identity accepts own datadir port exact version');
    foreach (['dir'=>'C:/other','port'=>3306,'version'=>'8.4.30'] as $key=>$value) {
        try { liquidationIdentity(array_replace(['dir'=>'C:/owned/data','port'=>43307,'version'=>'8.4.3'],[$key=>$value]),43307,'C:/owned/data'); throw new LogicException('Bad identity accepted.'); }
        catch (RuntimeException $e) { verify($e->getMessage()==='Owned MySQL identity mismatch.','identity rejects mismatched ' . $key); }
    }
    if (!$native) { echo "NATIVE_PHASES_PENDING no process started; no DB connection; no scratch created\n"; $exit=0; }
    else {
        $env = environment(static fn(string $key): string|false => getenv($key));
        if (!extension_loaded('pdo_mysql')) throw new RuntimeException('pdo_mysql required.');
        $root = str_replace('\\','/',sys_get_temp_dir()) . '/sgiel-liq-' . bin2hex(random_bytes(12));
        if (!mkdir($root,0700)) throw new RuntimeException('Fresh owned root failed.');
        mkdir($root . '/data',0700); mkdir($root . '/tmp',0700); $dir=$root . '/data'; echo "OWNED_TEMP $root\n";
        $listener=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
        if (!$listener) throw new RuntimeException('Port reservation failed.');
        $address=stream_socket_get_name($listener,false); $port=(int)substr($address,strrpos($address,':')+1); fclose($listener);
        verify($port>=1024 && $port!==3306,'non3306 loopback ephemeral port');
        phase('initialize',function() use($dir,$root,$env): void {
            $p=proc_open(command($dir,['--initialize-insecure']),[0=>['pipe','r'],1=>['file',$root . '/init.stdout','w'],2=>['file',$root . '/init.stderr','w']],$pipes,dirname(dirname(LIQ_BINARY)),$env,['bypass_shell'=>true]);
            if (!is_resource($p)) throw new RuntimeException('Initialize spawn failed.');
            fclose($pipes[0]); $code=proc_close($p); echo "INITIALIZE_EXIT $code\n"; diagnostics($root); verify($code===0,'initialize exit0');
        });
        $server=proc_open(command($dir,['--bind-address=127.0.0.1','--port=' . $port,'--mysqlx=OFF','--pid-file=' . $root . '/owned.pid','--log-error=' . $root . '/server.log']),[0=>['pipe','r'],1=>['file',$root . '/server.stdout','w'],2=>['file',$root . '/server.stderr','w']],$pipes,dirname(dirname(LIQ_BINARY)),$env,['bypass_shell'=>true]);
        if (!is_resource($server)) throw new RuntimeException('Server spawn failed.');
        fclose($pipes[0]); echo 'OWNED_PID ' . proc_get_status($server)['pid'] . " PORT $port\n";
        phase('startup-identity',function() use(&$db,&$identity,$server,$port,$dir): void {
            $deadline=microtime(true)+90;
            do {
                if (!proc_get_status($server)['running']) throw new RuntimeException('Owned server exited during startup.');
                try { $db=liquidationConnection($port,$dir); break; }
                catch (PDOException $e) { if (microtime(true)>=$deadline) throw $e; usleep(50000); }
            } while(true);
            $identity=true; verify(true,'identity before any DDL or DML');
        });
        phase('full-schema-and-actual022',function() use($db,$schema,$without,$migration): void {
            foreach (['liq_rebuild'=>$schema,'liq_022'=>$without] as $name=>$bytes) { $db->exec("CREATE DATABASE `$name`"); $db->exec("USE `$name`"); sql($db,$bytes); }
            verify((int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='liq_022' AND table_name='liquidacion_jornada'")->fetchColumn()===0,'separate equivalent complete schema lacks022');
            sql($db,$migration);
            foreach (['liq_rebuild','liq_022'] as $name) {
                verify((int)$db->query("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema='$name' AND trigger_name IN ('liquidacion_jornada_no_update','liquidacion_jornada_no_delete')")->fetchColumn()===2,"$name both022 triggers");
                verify((int)$db->query("SELECT COUNT(*) FROM information_schema.referential_constraints WHERE constraint_schema='$name' AND table_name='liquidacion_jornada'")->fetchColumn()===2,"$name two022 FKs");
            }
            verify((int)$db->query('SELECT @@foreign_key_checks')->fetchColumn()===1,'FK enforcement restored');
            $db->exec('USE liq_rebuild');
        });
        $db->exec("INSERT INTO rol (id_rol,nombre_rol,descripcion) VALUES (1,'SuperAdmin','Synthetic'); INSERT INTO usuario (id_usuario,id_rol,username,email,password_hash) VALUES (1,1,'synthetic','synthetic@example.invalid','not-a-credential')");
        for($v=1;$v<=3;++$v) $db->exec("INSERT INTO personal_voluntario (id_voluntario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,valor_hora) VALUES ($v,'SYN$v','Synthetic','Only','000','Cocina y Comedor','not-a-pin',12.50)");
        $db->exec("INSERT INTO jornada (id_jornada,id_voluntario,fecha,hora_entrada,hora_salida,horas_trabajadas,estado_jornada) VALUES (1,1,'2030-01-01','08:00','10:00',2,'Cerrada'),(2,1,'2030-01-02','08:00','09:30',1.5,'Regularizada'),(3,2,'2030-02-01','08:00','10:00',2,'Cerrada'),(4,3,'2030-03-01','08:00','10:00',2,'Cerrada'),(5,3,'2030-03-02','08:00','09:30',1.5,'Regularizada')");
        $model=new WeeklyLiquidation($db); $id=0;
        phase('public-emit-receipt',function() use($db,$model,&$id): void {
            $before=rows($db); $id=$model->emit(1,'2030-01-01','2030-01-07',1); $receipt=$model->receipt($id);
            $expected=array_map(static fn($j)=>array_intersect_key($j,array_flip(['id_jornada','fecha','hora_entrada','hora_salida','horas_trabajadas','estado_jornada'])),array_slice($before['jornada'],0,2));
            verify($receipt['desglose']===$expected && (float)$receipt['total_horas_liquidadas']===3.5 && (float)$receipt['tarifa_hora_congelada']===12.5 && (float)$receipt['monto_total']===43.75,'public receipt exact membership snapshots aggregates');
            verify($model->preview(1,'2030-01-01','2030-01-07')['jornadas']===[],'already emitted journeys excluded');
            $db->exec("UPDATE personal_voluntario SET valor_hora=99 WHERE id_voluntario=1; UPDATE jornada SET horas_trabajadas=9 WHERE id_jornada=1");
            verify($model->receipt($id)===$receipt,'receipt snapshots and rate unchanged by source edits');
            reject($db,fn()=>$model->emit(1,'2030-01-01','2030-01-07',1),DomainException::class,LIQ_EMPTY);
        });
        phase('actual022-constraints',function() use($db,$id): void {
            // A different real parent distinguishes global journey uniqueness from the composite PK.
            $db->exec("INSERT INTO liquidacion (id_voluntario,fecha_desde,fecha_hasta,total_horas_liquidadas,tarifa_hora_congelada,monto_total) VALUES (2,'2030-04-01','2030-04-07',1,12.5,12.5)");
            $other=(int)$db->lastInsertId();
            reject($db,fn()=>$db->exec("INSERT INTO liquidacion_jornada SELECT $other,id_jornada,fecha,hora_entrada,hora_salida,horas_trabajadas,estado_jornada FROM liquidacion_jornada WHERE id_jornada=1"),PDOException::class,'uq_liquidacion_jornada',1062);
            $insert="INSERT INTO liquidacion_jornada VALUES ($id,3,'2030-02-01','08:00','10:00',2,'Cerrada')";
            reject($db,fn()=>$db->exec(str_replace("2,'Cerrada'","2,'Abierta'",$insert)),PDOException::class,"estado_jornada",1265);
            reject($db,fn()=>$db->exec(str_replace("'2030-02-01'","NULL",$insert)),PDOException::class,"fecha",1048);
            reject($db,fn()=>$db->exec(str_replace("($id,3,","(999999,3,",$insert)),PDOException::class,'fk_lj_liquidacion',1452);
            reject($db,fn()=>$db->exec(str_replace("($id,3,","($id,999999,",$insert)),PDOException::class,'fk_lj_jornada',1452);
            reject($db,fn()=>$db->exec("INSERT INTO liquidacion_jornada SELECT * FROM liquidacion_jornada WHERE id_jornada=1"),PDOException::class,'Duplicate entry',1062);
            foreach (['UPDATE liquidacion_jornada SET horas_trabajadas=horas_trabajadas','DELETE FROM liquidacion_jornada'] as $query)
                reject($db,fn()=>$db->exec($query),PDOException::class,'Liquidation journey snapshots are immutable',1644);
        });
        phase('public-rollback',function() use($db,$model): void {
            $db->exec("UPDATE jornada SET estado_jornada='Inconclusa' WHERE id_jornada=3");
            reject($db,fn()=>$model->emit(2,'2030-02-01','2030-02-07',1),DomainException::class,'No es posible liquidar el período porque existen fichajes inconclusos sin resolver. Diríjase primero a la sección de Regularización de Jornadas (CU-15).');
            reject($db,fn()=>$db->exec("INSERT INTO liquidacion (id_voluntario,fecha_desde,fecha_hasta,total_horas_liquidadas,tarifa_hora_congelada,monto_total) VALUES (2,'2030-02-01','2030-02-07',2,12.5,25)"),PDOException::class,'Precondición CU-16 incumplida: El voluntario posee jornadas inconclusas sin resolver en el período (CU-15).',1644);
            $db->exec("UPDATE jornada SET estado_jornada='Cerrada' WHERE id_jornada=3");
            foreach (['liquidacion_jornada','log_auditoria'] as $table) {
                $db->exec("CREATE TRIGGER synthetic_failure BEFORE INSERT ON $table FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic $table failure'");
                reject($db,fn()=>$model->emit(2,'2030-02-01','2030-02-07',1),PDOException::class,"synthetic $table failure",1644);
                $db->exec('DROP TRIGGER synthetic_failure');
            }
        });
        phase('public-real-concurrency',function() use($db,$port,$dir,$env,$model): void {
            $before=rows($db); $results=concurrent($db,$port,$dir,$env); $kinds=array_column($results,'result'); sort($kinds);
            verify($kinds===['emitted','rejected'],'one public emit and one exact existing domain rejection');
            $after=rows($db); verify($after['jornada']===$before['jornada'] && $after['personal_voluntario']===$before['personal_voluntario'],'race leaves source rows unchanged');
            verify(count($after['liquidacion'])===count($before['liquidacion'])+1 && count($after['liquidacion_jornada'])===count($before['liquidacion_jornada'])+2 && count($after['log_auditoria'])===count($before['log_auditoria'])+1,'race exactly one liquidation two memberships one audit');
            foreach (['liquidacion','liquidacion_jornada','log_auditoria'] as $table)
                verify(array_slice($after[$table],0,count($before[$table]))===$before[$table], 'race preserves every previous full row ' . $table);
            $winner=array_values(array_filter($results,fn($r)=>$r['result']==='emitted'))[0]['id']; $r=$model->receipt($winner);
            $expected=array_map(static fn($j)=>array_intersect_key($j,array_flip(['id_jornada','fecha','hora_entrada','hora_salida','horas_trabajadas','estado_jornada'])),array_slice($before['jornada'],3,2));
            verify($r['desglose']===$expected && $r['fecha_desde']==='2030-03-01' && $r['fecha_hasta']==='2030-03-07' && (int)$r['id_voluntario']===3,'race full public snapshots period volunteer exact');
            verify(array_map('intval',array_column($r['desglose'],'id_jornada'))===[4,5] && (float)$r['total_horas_liquidadas']===3.5 && (float)$r['monto_total']===43.75 && (float)$r['tarifa_hora_congelada']===12.5,'race exact membership and frozen aggregates');
            $audit=end($after['log_auditoria']); $detail=json_decode($audit['detalle_cambio'],true,512,JSON_THROW_ON_ERROR);
            verify((int)$audit['id_usuario']===1 && $audit['accion']==='Emitir Liquidacion' && $audit['tabla_afectada']==='liquidacion' && (int)$audit['id_registro_afectado']===$winner && $audit['ip_origen']==='127.0.0.1' && $detail===['id_voluntario'=>3,'periodo'=>'2030-03-01 al 2030-03-07','total_horas'=>3.5,'tarifa_congelada'=>12.5,'monto_total'=>43.75],'race exact audit payload and winner reference');
        });
        $exit=0;
    }
} catch(Throwable $e) { fwrite(STDERR,get_class($e) . ': ' . $e->getMessage() . "\n"); }
finally {
    if (is_resource($server)) {
        if ($identity && $db instanceof PDO) { try { $db->exec('SHUTDOWN'); } catch(Throwable $e) { echo 'SHUTDOWN_ERROR ' . $e->getMessage() . "\n"; } }
        $db=null; $deadline=microtime(true)+20;
        do { $status=proc_get_status($server); if (!$status['running']) break; usleep(50000); } while(microtime(true)<$deadline);
        if ($status['running']) { proc_terminate($server); usleep(100000); $status=proc_get_status($server); }
        echo 'OWNED_SERVER_FINAL ' . json_encode($status,JSON_THROW_ON_ERROR) . "\n";
        if ($status['running']) { $safe=false; $exit=1; } else echo 'OWNED_SERVER_CLOSE_EXIT ' . proc_close($server) . "\n";
    }
    if ($root!==null) {
        diagnostics($root);
        if ($safe) { try { removeOwned($root); echo "CLEANUP owned temp removed\n"; } catch(Throwable $e) { $exit=1; fwrite(STDERR,"RESIDUAL $root: {$e->getMessage()}\n"); } }
        else fwrite(STDERR,"RESIDUAL live owned process/temp $root\n");
    }
}
echo "LIMIT InnoDB AUTO_INCREMENT reservations may leave gaps after rollback; row comparisons do not assert gap-free counters.\nCHECKS: $checks\nFAILURES: " . ($exit===0?'0':'1') . "\n";
exit($exit);
