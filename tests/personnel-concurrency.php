<?php
declare(strict_types=1);
/** PREPARED ONLY. Review before running. No application bootstrap or ambient database.
 * Help (default): php tests/personnel-concurrency.php --help
 * Explicit native opt-in:
 * php tests/personnel-concurrency.php --native --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
 * Requires Windows, PHP pdo_mysql/proc_open, installed Composer dependencies, and
 * performance_schema.data_lock_waits on the newly initialized private server.
 * No live DB, credentials, environment configuration, installers or old tests.
 */
const PC_BINARY = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
const PC_TABLES = ['rol','usuario','personal_voluntario','auxiliar_sala','log_auditoria'];
$checks = 0;
function pcCheck(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    ++$GLOBALS['checks']; echo "PASS $label\n";
}
function pcPath(string $path): string { return strtolower(rtrim(str_replace('\\','/',$path),'/')); }
function pcRegular(string $path, string $base): string {
    $real = realpath($path); $root = realpath($base);
    if ($real === false || $root === false || !is_file($path) || is_link($path)
        || !str_starts_with(pcPath($real), pcPath($root).'/')) throw new RuntimeException('Public/owned file boundary refused.');
    // Reject junctions/symlink ancestors, not only the leaf.
    for ($dir=dirname($path); pcPath($dir)!==pcPath($base); $dir=dirname($dir)) {
        if (is_link($dir) || realpath($dir)===false || pcPath((string)realpath($dir))!==pcPath($dir)
            || dirname($dir)===$dir) throw new RuntimeException('Noncanonical file ancestor refused.');
    }
    return $real;
}
function pcOwned(string $root, string $nonce): void {
    if (!preg_match('/^[a-f0-9]{32}$/D',$nonce) || basename($root)!=='sgiel-personnel-'.$nonce
        || is_link($root) || realpath($root)===false || pcPath((string)realpath($root))!==pcPath($root)
        || pcPath(dirname($root))!==pcPath((string)realpath(sys_get_temp_dir()))
        || str_starts_with(pcPath($root).'/',pcPath(dirname(__DIR__)).'/')) throw new RuntimeException('Owned root refused.');
    pcRegular($root.'/owner',$root);
    if (!hash_equals($nonce,(string)file_get_contents($root.'/owner'))) throw new RuntimeException('Ownership nonce refused.');
}
function pcLoad(): void {
    $repo=(string)realpath(dirname(__DIR__));
    // Use Composer's real loader, but only the two required namespaces. Do not
    // execute vendor/autoload.php, generated autoload_files, plugins or app config.
    require_once pcRegular($repo.'/vendor/composer/ClassLoader.php',$repo);
    $loader=new Composer\Autoload\ClassLoader();
    $loader->addPsr4('libphonenumber\\',$repo.'/vendor/giggsey/libphonenumber-for-php-lite/src');
    $loader->addPsr4('Symfony\\Polyfill\\Mbstring\\',$repo.'/vendor/symfony/polyfill-mbstring');
    // Guard all dynamically requested vendor files before Composer includes them.
    spl_autoload_register(static function(string $class) use($loader,$repo): void {
        if (!str_starts_with($class,'libphonenumber\\') && !str_starts_with($class,'Symfony\\Polyfill\\Mbstring\\')) return;
        $file=$loader->findFile($class);
        if ($file===false) throw new RuntimeException('Required installed dependency missing.');
        require_once pcRegular($file,$repo.'/vendor');
    });
    require_once pcRegular($repo.'/vendor/symfony/polyfill-mbstring/bootstrap.php',$repo);
    foreach (['Dni','WhatsAppContact','PersonalVoluntario','PersonnelRegistration','PersonnelEditing'] as $model)
        require_once pcRegular($repo.'/models/'.$model.'.php',$repo);
}
function pcConnection(array $cfg, bool $useDatabase=true): PDO {
    pcOwned($cfg['root'],$cfg['nonce']);
    $port=$cfg['port'];
    if (!is_int($port) || $port<1024 || $port>65535 || $port===3306) throw new RuntimeException('Forbidden endpoint.');
    $db=new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4",'root','',[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>2,
    ]);
    $id=$db->query('SELECT @@datadir AS dir, @@port AS port, VERSION() AS version, @@performance_schema AS ps')->fetch(PDO::FETCH_ASSOC);
    if (pcPath($id['dir'])!==pcPath($cfg['root'].'/data') || (int)$id['port']!==$port
        || $id['version']!=='8.4.3' || (int)$id['ps']!==1) throw new RuntimeException('Owned MySQL identity mismatch.');
    if ($useDatabase) {
        $db->exec('USE personnel_fixture');
        $nonce=$db->query('SELECT nonce FROM harness_owner')->fetchColumn();
        if (!is_string($nonce) || !hash_equals($cfg['nonce'],$nonce)) throw new RuntimeException('Database nonce mismatch.');
    }
    $db->exec('SET SESSION innodb_lock_wait_timeout=20');
    return $db;
}
function pcState(PDO $db): array {
    $rows=[];
    foreach (PC_TABLES as $t) $rows[$t]=$db->query("SELECT * FROM `$t` ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
    $counters=$db->query("SELECT TABLE_NAME,AUTO_INCREMENT FROM information_schema.tables WHERE TABLE_SCHEMA='personnel_fixture' AND TABLE_NAME IN ('rol','usuario','personal_voluntario','auxiliar_sala','log_auditoria') ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
    return ['rows'=>$rows,'counters'=>$counters];
}
function pcInput(array $row, string $name): array {
    return ['dni'=>$row['dni'],'nombre'=>$name,'apellido'=>$row['apellido'],
        'telefono_whatsapp'=>$row['telefono_whatsapp'],'funcion_operativa'=>$row['funcion_operativa'],
        'valor_hora'=>(string)$row['valor_hora'],'snapshot'=>PersonnelEditing::fingerprint($row)];
}
function pcWrite(string $path, array $data): void {
    $bytes=json_encode($data,JSON_THROW_ON_ERROR);
    if (file_put_contents($path,$bytes,LOCK_EX)!==strlen($bytes)) throw new RuntimeException('Owned protocol write failed.');
}
function pcRead(string $path, string $root): ?array {
    if (!is_file($path)) return null;
    pcRegular($path,$root);
    if (filesize($path)>16384) throw new RuntimeException('Protocol size limit.');
    $bytes=file_get_contents($path);
    try { $value=json_decode($bytes,true,32,JSON_THROW_ON_ERROR); }
    catch (JsonException) { return null; } // Writer may not have closed the file yet.
    return is_array($value)?$value:null;
}
function pcWorker(): int {
    $db=null; $phase='input'; $ownership=[];
    try {
        $line=fgets(STDIN,16385);
        if ($line===false || strlen($line)>16384) throw new RuntimeException('Worker input refused.');
        $cfg=json_decode($line,true,32,JSON_THROW_ON_ERROR);
        if (!in_array($cfg['worker']??null,[0,1],true)) throw new RuntimeException('Worker identity refused.');
        $phase='ownership';
        // Diagnostic booleans only; pcOwned remains the authoritative guard.
        // Never log paths, nonce, fixture values or raw exception messages.
        $ownership=[
            'root_canonical_ok'=>realpath($cfg['root'])!==false
                && pcPath((string)realpath($cfg['root']))===pcPath($cfg['root']),
            'root_parent_matches_process_temp'=>pcPath(dirname($cfg['root']))===pcPath((string)realpath(sys_get_temp_dir())),
            'nonce_format_ok'=>preg_match('/^[a-f0-9]{32}$/D',$cfg['nonce'])===1,
        ];
        pcOwned($cfg['root'],$cfg['nonce']);
        $ownership['ownership_guard_passed']=true;
        $phase='dependencies'; pcLoad();
        $phase='connection'; $db=pcConnection($cfg);
        $phase='snapshot'; $model=new PersonnelEditing($db); $row=$model->find(1);
        if (!$row) throw new RuntimeException('Fixture missing.');
        $input=pcInput($row,'Winner'.$cfg['worker']);
        $phase='ready';
        pcWrite($cfg['root'].'/ready'.$cfg['worker'].'.json',[
            'connection'=>(int)$db->query('SELECT CONNECTION_ID()')->fetchColumn(),
            'snapshot'=>$input['snapshot'],'nonce'=>$cfg['nonce'],
        ]);
        $phase='barrier'; $deadline=microtime(true)+30;
        do {
            $go=pcRead($cfg['root'].'/go.json',$cfg['root']);
            if ($go!==null) {
                if (($go['nonce']??null)!==$cfg['nonce']) throw new RuntimeException('Barrier nonce mismatch.');
                break;
            }
            if (microtime(true)>$deadline) throw new RuntimeException('Barrier timeout.');
            usleep(10000);
        } while (true);
        $phase='save'; ob_start();
        try { $model->save(1,$input,1); $result='saved'; }
        catch (UnexpectedValueException $e) {
            if ($e->getMessage()!=='') throw new RuntimeException('Unexpected stale message.');
            $result='stale';
        } finally { $output=ob_get_clean(); }
        $phase='result';
        if ($output!=='' || $db->inTransaction()) throw new RuntimeException('Public output/transaction invariant.');
        echo json_encode(['worker'=>$cfg['worker'],'result'=>$result,'class'=>$result==='stale'?UnexpectedValueException::class:null,
            'message'=>'','output'=>'','transaction'=>false],JSON_THROW_ON_ERROR)."\n";
        return 0;
    } catch (Throwable $e) {
        if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
        // Never expose PDO messages, fixture PINs, hashes, credentials or nonce.
        $class=get_class($e);
        if (!in_array($class,['RuntimeException','PDOException','TypeError','Error','JsonException','InvalidArgumentException','UnexpectedValueException'],true)) $class='Throwable';
        fwrite(STDERR,'Worker failure: '.json_encode([
            'phase'=>$phase,'class'=>$class,'ownership'=>$ownership,
        ],JSON_THROW_ON_ERROR)."\n"); return 1;
    }
}
function pcSpawn(array $argv, string $root, string $label, array $env): array {
    $p=proc_open($argv,[0=>['pipe','r'],1=>['file',$root.'/'.$label.'.out','w'],2=>['file',$root.'/'.$label.'.err','w']],
        $pipes,$root,$env,['bypass_shell'=>true]);
    if (!is_resource($p)) throw new RuntimeException('Owned process spawn failed.');
    return ['process'=>$p,'stdin'=>$pipes[0],'exit'=>null];
}
function pcPoll(array &$child): bool {
    $s=proc_get_status($child['process']);
    if (!$s['running'] && $child['exit']===null) $child['exit']=$s['exitcode'];
    return $s['running'];
}
function pcWait(array &$child, float $seconds): int {
    $deadline=microtime(true)+$seconds;
    while (pcPoll($child)) {
        if (microtime(true)>$deadline) throw new RuntimeException('Owned process deadline exceeded.');
        usleep(20000);
    }
    return (int)$child['exit'];
}
function pcStop(array &$child): bool {
    if (isset($child['stdin']) && is_resource($child['stdin'])) fclose($child['stdin']);
    if (!is_resource($child['process'])) return true;
    if (pcPoll($child)) proc_terminate($child['process']); // Direct handle only; no PID lookup or shell tree kill.
    try { pcWait($child,10); } catch (Throwable) { return false; }
    proc_close($child['process']); return true;
}
function pcDiagnostics(string $root): void {
    foreach (['init.out','init.err','server.out','server.err','server.log','worker0.err','worker1.err'] as $name) {
        if (!is_file($root.'/'.$name)) continue;
        pcRegular($root.'/'.$name,$root);
        // Logs are untrusted even for our own processes: never echo their text,
        // paths, generated credentials, nonce, PDO messages or arbitrary tokens.
        $size=filesize($root.'/'.$name);
        echo "LOG $name BYTES $size\n";
        if ($size>1048576) { echo "LOG exceeds diagnostic bound; residual required\n"; throw new RuntimeException('Diagnostic size limit.'); }
        $bytes=file_get_contents($root.'/'.$name);
        if (str_starts_with($name,'worker')) {
            $prefix='Worker failure: ';
            if (!str_starts_with($bytes,$prefix)) continue;
            $diagnostic=json_decode(substr($bytes,strlen($prefix)),true);
            if (!is_array($diagnostic)) continue;
            $safe=[];
            if (in_array($diagnostic['phase']??null,['input','ownership','dependencies','connection','snapshot','ready','barrier','save','result'],true)) $safe['phase']=$diagnostic['phase'];
            if (in_array($diagnostic['class']??null,['RuntimeException','PDOException','TypeError','Error','JsonException','InvalidArgumentException','UnexpectedValueException'],true)) $safe['class']=$diagnostic['class'];
            foreach (['root_canonical_ok','root_parent_matches_process_temp','nonce_format_ok','ownership_guard_passed'] as $key) {
                $value=$diagnostic['ownership'][$key]??null;
                if (is_bool($value)) $safe[$key]=$value;
            }
            echo 'WORKER_DIAGNOSTIC '.json_encode($safe,JSON_THROW_ON_ERROR)."\n";
        } else {
            // Only these known MySQL event identifiers may leave the log.
            preg_match_all('/\\[MY-([0-9]{6})\\]/',$bytes,$matches);
            $allowed=['015015','010116','013576','013577','013829','010068','013602','010931','013172','013105','010910','015016'];
            foreach (array_unique($matches[1]) as $code) if (in_array($code,$allowed,true)) echo "MYSQL_EVENT MY-$code\n";
        }
    }
}
function pcCleanup(string $root, string $nonce): void {
    pcOwned($root,$nonce);
    // Preflight the ENTIRE tree before deleting anything. Reject all symlinks,
    // junction escapes and noncanonical ancestors; never follow them.
    $paths=[]; $pending=[$root];
    while ($pending!==[]) {
        $directory=array_pop($pending);
        // Validate each entry BEFORE opening a child directory, not after
        // recursive traversal has already followed a junction.
        foreach (new DirectoryIterator($directory) as $entry) {
            if ($entry->isDot()) continue;
            $path=$entry->getPathname(); $real=$entry->getRealPath();
            if ($entry->isLink() || $real===false || pcPath($real)!==pcPath($path)
                || !str_starts_with(pcPath($real),pcPath($root).'/')) throw new RuntimeException('Cleanup escape refused.');
            $paths[]=[$path,$entry->isDir()];
            if ($entry->isDir()) $pending[]=$path;
            if (count($paths)>10000) throw new RuntimeException('Cleanup entry bound exceeded.');
        }
    }
    foreach (array_reverse($paths) as [$path,$dir]) {
        if (pcPath($path)===pcPath($root.'/owner')) continue;
        if (!($dir?rmdir($path):unlink($path))) throw new RuntimeException('Owned cleanup failed.');
    }
    unlink($root.'/owner');
    if (!rmdir($root)) throw new RuntimeException('Owned root cleanup failed.');
}
function pcCommand(string $root, array $extra): array {
    return [PC_BINARY,'--no-defaults','--basedir='.dirname(dirname(PC_BINARY)),
        '--datadir='.$root.'/data','--tmpdir='.$root.'/tmp',...$extra];
}
function pcNative(): int {
    $root=null; $nonce=bin2hex(random_bytes(16)); $children=[]; $server=null; $db=null; $identity=false; $exit=1; $phase='preflight';
    try {
        if (PHP_OS_FAMILY!=='Windows' || !extension_loaded('pdo_mysql') || !function_exists('proc_open')) throw new RuntimeException('Required Windows/PHP capabilities missing.');
        if (!is_file(PC_BINARY) || is_link(PC_BINARY)) throw new RuntimeException('Exact confirmed binary missing.');
        // No getenv(), .env or ambient credentials. Explicit minimal Windows
        // process environment, no PATH/TEMP/USERPROFILE inheritance.
        $env=['SystemRoot'=>'C:\\Windows','WINDIR'=>'C:\\Windows'];
        if (!is_dir('C:/Windows/System32')) throw new RuntimeException('Explicit Windows directory unavailable.');
        pcLoad();
        $temp=realpath(sys_get_temp_dir());
        if ($temp===false || is_link(sys_get_temp_dir()) || str_starts_with(pcPath($temp).'/',pcPath(dirname(__DIR__)).'/')) throw new RuntimeException('OS temporary boundary refused.');
        // Derive the approved canonical base once; workers must use this same
        // process temp despite the deliberately minimal inherited environment.
        $temp=str_replace('\\','/',$temp);
        $root=$temp.'/sgiel-personnel-'.$nonce;
        if (file_exists($root) || !mkdir($root,0700)) throw new RuntimeException('Fresh root creation failed.');
        if (file_put_contents($root.'/owner',$nonce,LOCK_EX)!==strlen($nonce)) throw new RuntimeException('Owner creation failed.');
        pcOwned($root,$nonce);
        if (!mkdir($root.'/data',0700) || !mkdir($root.'/tmp',0700)) throw new RuntimeException('Owned directories failed.');
        echo "OWNED_TEMP created\n";
        $listener=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
        if ($listener===false) throw new RuntimeException('Ephemeral loopback reservation failed.');
        $address=stream_socket_get_name($listener,false); $port=(int)substr($address,strrpos($address,':')+1);
        // Keep reservation during initialize; release immediately before own spawn.
        try {
            if ($port<1024 || $port===3306) throw new RuntimeException('Ephemeral endpoint refused.');
            $phase='initialize';
            $children['init']=pcSpawn(pcCommand($root,['--initialize-insecure']),$root,'init',$env);
            fclose($children['init']['stdin']);
            pcCheck(pcWait($children['init'],90)===0,'private initialize exit0');
            proc_close($children['init']['process']); unset($children['init']);
        } finally { fclose($listener); }
        $phase='startup_identity';
        $server=pcSpawn(pcCommand($root,['--bind-address=127.0.0.1','--port='.$port,'--mysqlx=OFF',
            '--performance-schema=ON','--pid-file='.$root.'/server.pid','--log-error='.$root.'/server.log',
            '--secure-file-priv='.$root.'/tmp','--local-infile=OFF']),$root,'server',$env);
        fclose($server['stdin']); $cfg=['root'=>$root,'nonce'=>$nonce,'port'=>$port];
        $deadline=microtime(true)+90;
        do {
            if (!pcPoll($server)) throw new RuntimeException('Owned server exited before identity.');
            try { $db=pcConnection($cfg,false); break; }
            catch (PDOException) {
                if (microtime(true)>$deadline) throw new RuntimeException('Owned startup deadline.');
                usleep(50000);
            }
        } while (true);
        $identity=true; pcCheck(true,'exact owned datadir port version and performance_schema before DDL');
        $phase='fixture';
        // Coordinator only: all pcState metadata reads, including the initial
        // baseline, must bypass cached information_schema table statistics.
        // Never change the global setting or worker/product connection policy.
        $db->exec('SET SESSION information_schema_stats_expiry=0');
        $db->exec('CREATE DATABASE personnel_fixture'); $db->exec('USE personnel_fixture');
        $db->exec('CREATE TABLE harness_owner (nonce CHAR(32) NOT NULL)');
        $q=$db->prepare('INSERT INTO harness_owner VALUES (?)'); $q->execute([$nonce]);
        $repo=(string)realpath(dirname(__DIR__)); $schema=file_get_contents(pcRegular($repo.'/database/schema.sql',$repo));
        // Minimal original table DDL, parent tables first; no migration rewrite,
        // disabled FK checks, app seed, application config or live schema import.
        foreach (PC_TABLES as $table) {
            if (preg_match_all('/^CREATE TABLE `'.$table.'` \(.*?^\) ENGINE=InnoDB[^;]*;/ms',$schema,$matches)!==1) throw new RuntimeException('Unique public fixture DDL missing.');
            $db->exec($matches[0][0]);
        }
        $db->exec("INSERT INTO rol(id_rol,nombre_rol,descripcion) VALUES(1,'Directora','Synthetic only')");
        $db->exec("INSERT INTO usuario(id_usuario,id_rol,username,email,password_hash) VALUES(1,1,'synthetic','synthetic@example.invalid','not-a-login')");
        $pin=password_hash('0456',PASSWORD_DEFAULT);
        $q=$db->prepare('INSERT INTO personal_voluntario(id_voluntario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,valor_hora) VALUES(?,?,?,?,?,?,?,?)');
        $q->execute([1,'30000001','Original','Fixture','+54 9 11 2345-6789','Auxiliar de Sala',$pin,'12.50']);
        $q->execute([2,'30000002','Untouched','Fixture','+54 9 11 2345-6789','Cocina y Comedor',$pin,'0.00']);
        $db->exec('INSERT INTO auxiliar_sala(id_auxiliar,id_voluntario) VALUES(1,1)');
        $_SERVER['REMOTE_ADDR']='127.0.0.1';
        $model=new PersonnelEditing($db); $initial=$model->find(1); $before=pcState($db);
        // Coordinator owns the fixture lock ONLY; save() owns worker transactions.
        $db->beginTransaction(); $db->query('SELECT id_voluntario FROM personal_voluntario WHERE id_voluntario=1 FOR UPDATE')->fetchAll();
        $phase='worker_barrier';
        for ($i=0;$i<2;++$i) {
            $children['worker'.$i]=pcSpawn([PHP_BINARY,'-d','sys_temp_dir='.$temp,'-d','auto_prepend_file=','-d','auto_append_file=','-d','opcache.enable_cli=0',__FILE__,'--worker'],$root,'worker'.$i,$env);
            $pipe=$children['worker'.$i]['stdin'];
            $bytes=json_encode($cfg+['worker'=>$i],JSON_THROW_ON_ERROR)."\n";
            if (fwrite($pipe,$bytes)!==strlen($bytes)) throw new RuntimeException('Worker input write failed.');
            fclose($pipe);
        }
        $ready=[]; $deadline=microtime(true)+30;
        do {
            for ($i=0;$i<2;++$i) {
                if (!pcPoll($children['worker'.$i])) throw new RuntimeException('Worker exited before barrier.');
                $value=pcRead($root.'/ready'.$i.'.json',$root);
                if ($value!==null) $ready[$i]=$value;
            }
            if (count($ready)===2) break;
            if (microtime(true)>$deadline) throw new RuntimeException('Snapshot barrier deadline.');
            usleep(10000);
        } while (true);
        $ids=[];
        foreach ($ready as $r) {
            pcCheck(($r['nonce']??null)===$nonce && ($r['snapshot']??null)===PersonnelEditing::fingerprint($initial)
                && is_int($r['connection']??null),'worker captured original public snapshot');
            $ids[]=$r['connection'];
        }
        pcCheck(count(array_unique($ids))===2,'two distinct actual worker connections');
        $phase='lock_observation';
        pcWrite($root.'/go.json',['nonce'=>$nonce]);
        $deadline=microtime(true)+12; $waiting=[];
        do {
            $waiting=array_map('intval',$db->query('SELECT DISTINCT t.PROCESSLIST_ID FROM performance_schema.data_lock_waits w JOIN performance_schema.threads t ON t.THREAD_ID=w.REQUESTING_THREAD_ID')->fetchAll(PDO::FETCH_COLUMN));
            if (count(array_intersect($ids,$waiting))===2) break;
            foreach (['worker0','worker1'] as $key) if (!pcPoll($children[$key])) throw new RuntimeException('Worker exited without lock observation.');
            if (microtime(true)>$deadline) throw new RuntimeException('Actual dual lock wait not observed.');
            usleep(10000); // Polling cadence, never evidence of concurrency.
        } while (true);
        pcCheck(true,'both concrete worker IDs observed waiting on actual InnoDB locks');
        $db->commit();
        $phase='worker_results'; $results=[];
        for ($i=0;$i<2;++$i) {
            pcCheck(pcWait($children['worker'.$i],30)===0,'worker exit0');
            proc_close($children['worker'.$i]['process']); unset($children['worker'.$i]);
            pcCheck(file_get_contents(pcRegular($root.'/worker'.$i.'.err',$root))==='','worker stderr empty');
            $outPath=pcRegular($root.'/worker'.$i.'.out',$root);
            if (filesize($outPath)>16384) throw new RuntimeException('Worker output size limit.');
            $out=file_get_contents($outPath);
            $r=json_decode($out,true,32,JSON_THROW_ON_ERROR);
            pcCheck($out===json_encode($r,JSON_THROW_ON_ERROR)."\n" && $r['worker']===$i
                && $r['message']==='' && $r['output']==='' && $r['transaction']===false,'exact worker protocol no public output and closed transaction');
            $results[]=$r;
        }
        $kinds=array_column($results,'result'); sort($kinds);
        pcCheck($kinds===['saved','stale'],'one public save and one stale rejection');
        $winner=null;
        foreach ($results as $r) {
            pcCheck($r['class']===($r['result']==='stale'?UnexpectedValueException::class:null),'exact rejection class');
            if ($r['result']==='saved') $winner=$r['worker'];
        }
        $phase='invariants';
        $after=pcState($db); $expected=$before['rows'];
        $expected['personal_voluntario'][0]['nombre']='Winner'.$winner;
        $audit=$after['rows']['log_auditoria'];
        pcCheck(count($audit)===1,'exactly one audit row, no spurious audit');
        $a=$audit[0];
        pcCheck((int)$a['id_usuario']===1 && $a['accion']==='Modificar Personal' && $a['tabla_afectada']==='personal_voluntario'
            && (int)$a['id_registro_afectado']===1 && $a['ip_origen']==='127.0.0.1'
            && $a['detalle_cambio']===json_encode(['nombre'=>['before'=>'Original','after'=>'Winner'.$winner]],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)
            && (int)$a['id_log']===1 && is_string($a['fecha_hora']) && $a['fecha_hora']!=='','exact single winning audit without PIN or snapshot');
        $expected['log_auditoria']=$audit;
        pcCheck($after['rows']===$expected,'all full rows exact; PIN auxiliary and unrelated rows preserved');
        $expectedCounters=$before['counters'];
        foreach ($expectedCounters as &$counter) if ($counter['TABLE_NAME']==='log_auditoria') $counter['AUTO_INCREMENT']=(int)$counter['AUTO_INCREMENT']+1;
        unset($counter);
        // PDO may represent metadata integers as strings. Compare numeric values.
        foreach ($after['counters'] as $i=>$counter) {
            $matches=$counter['TABLE_NAME']===$expectedCounters[$i]['TABLE_NAME']
                && (int)$counter['AUTO_INCREMENT']===(int)$expectedCounters[$i]['AUTO_INCREMENT'];
            if (!$matches && in_array($counter['TABLE_NAME'],PC_TABLES,true)) {
                // Only allowlisted fixture table names and numeric metadata;
                // no rows, paths, nonce, credentials or raw error messages.
                echo 'COUNTER_MISMATCH '.json_encode([
                    'table'=>$counter['TABLE_NAME'],
                    'before'=>(int)$before['counters'][$i]['AUTO_INCREMENT'],
                    'expected'=>(int)$expectedCounters[$i]['AUTO_INCREMENT'],
                    'actual'=>(int)$counter['AUTO_INCREMENT'],
                ],JSON_THROW_ON_ERROR)."\n";
            }
            pcCheck($matches,'race counter invariant '.$counter['TABLE_NAME']);
        }
        // A stable post-race stale call proves rejection alone changes no rows or
        // counters; no broad promise about unrelated InnoDB rollback reservations.
        $stable=pcState($db); $caught=null; ob_start();
        try { $model->save(1,pcInput($initial,'StaleAttempt'),1); } catch (Throwable $e) { $caught=$e; }
        finally { $output=ob_get_clean(); }
        pcCheck($caught!==null && get_class($caught)===UnexpectedValueException::class && $caught->getMessage()===''
            && $output==='' && !$db->inTransaction() && pcState($db)===$stable,'stale rejection exact with all rows counters unchanged');
        $current=$model->find(1); $input=pcInput($current,$current['nombre']); ob_start();
        try { $model->save(1,$input,1); } finally { $output=ob_get_clean(); }
        pcCheck($output==='' && !$db->inTransaction() && pcState($db)===$stable,'preserve public no-op without extra audit or counter changes');
        $exit=0;
    } catch (Throwable $e) {
        // No exception message is trusted, including RuntimeException messages
        // from dependencies. Only fixed phase/class identifiers leave this catch.
        $class=get_class($e);
        if (!in_array($class,['RuntimeException','PDOException','TypeError','Error','JsonException','InvalidArgumentException','UnexpectedValueException'],true)) $class='Throwable';
        fwrite(STDERR,"Harness failure: phase=$phase class=$class checks=".$GLOBALS['checks']."\n");
    } finally {
        $safe=true;
        // Release fixture lock before waiting for workers or shutting down.
        if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
        foreach ($children as &$child) if (!pcStop($child)) $safe=false;
        unset($child);
        if ($server!==null) {
            if ($identity && $db instanceof PDO) { try { $db->exec('SHUTDOWN'); } catch (Throwable) { /* direct owned handle fallback below */ } }
            try { pcWait($server,10); } catch (Throwable) { /* bounded termination of direct handle */ }
            if (!pcStop($server)) $safe=false;
        }
        $db=null;
        if ($root!==null) {
            try { pcOwned($root,$nonce); pcDiagnostics($root); }
            catch (Throwable) { $safe=false; $exit=1; }
            if ($safe) {
                try { pcCleanup($root,$nonce); echo "CLEANUP owned root removed\n"; }
                catch (Throwable) { $exit=1; fwrite(STDERR,"RESIDUAL owned root cleanup refused/failed; path withheld\n"); }
            } else { $exit=1; fwrite(STDERR,"RESIDUAL owned root process or boundary unresolved; path withheld\n"); }
        }
    }
    echo "LIMIT No live DB, HTTP, authentication or browser integration tested. InnoDB does not generally promise gap-free AUTO_INCREMENT.\n";
    echo 'CHECKS: '.$GLOBALS['checks']."\nFAILURES: ".($exit===0?'0':'1')."\n";
    return $exit;
}
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$args=array_slice($argv,1);
if ($args===['--worker']) exit(pcWorker());
if ($args===[] || $args===['--help']) {
    echo "Preparation harness; native mode starts a NEW private MySQL server, never the application DB.\n";
    echo 'Usage: php tests/personnel-concurrency.php --native --mysqld='.PC_BINARY."\n";
    echo "Requires parent source review and separate execution authorization. Default/help starts no process, reads no config and creates no scratch.\n";
    exit(0);
}
if ($args!==['--native','--mysqld='.PC_BINARY]) { fwrite(STDERR,"Refused arguments; use --help.\n"); exit(1); }
exit(pcNative());
