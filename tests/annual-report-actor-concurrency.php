<?php
declare(strict_types=1);
// The worker receives a one-use server identity over its private pipe, never a DSN argument.
if (PHP_SAPI !== 'cli' || PHP_OS_FAMILY !== 'Windows' || !extension_loaded('pdo_mysql') || !is_file('C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe') || is_link('C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe') || !($argc === 1 || ($argc === 2 && $argv[1] === '--worker'))) { fwrite(STDERR, "FAIL prerequisite\n"); exit(1); }
function check(bool $ok,string $label):void { if (!$ok) throw new RuntimeException($label); echo "PASS $label\n"; }
function identity(PDO $db,array $cap):void {
    $id=$db->query('SELECT @@datadir AS dir,@@port AS port,VERSION() AS version,@@pid_file AS pid,@@server_id AS server')->fetch(PDO::FETCH_ASSOC);
    $norm=static fn($s)=>strtolower(rtrim(str_replace('\\','/',(string)$s),'/'));
    if (!is_int($cap['port']??null) || $cap['port']<1024 || $cap['port']>65535 || $cap['port']===3306 || !is_int($cap['server']??null) || !is_string($cap['dir']??null) || !is_string($cap['pid']??null) || $norm($id['dir'])!==$norm($cap['dir']) || $norm($id['pid'])!==$norm($cap['pid']) || (int)$id['port']!==$cap['port'] || (int)$id['server']!==$cap['server'] || $id['version']!=='8.4.3') throw new RuntimeException('identity_mismatch');
    $db->exec('USE seed_fixture'); if ($db->query('SELECT DATABASE()')->fetchColumn()!=='seed_fixture') throw new RuntimeException('database_mismatch');
}
if ($argc===2) {
    try {
        stream_set_timeout(STDIN,20); $cap=json_decode((string)fgets(STDIN),true,512,JSON_THROW_ON_ERROR);
        if (!is_array($cap) || !is_int($cap['port']??null) || $cap['port']<1024 || $cap['port']>65535 || $cap['port']===3306) throw new RuntimeException('capability');
        $db=new PDO('mysql:host=127.0.0.1;port='.$cap['port'].';charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_TIMEOUT=>2]); identity($db,$cap);
        echo json_encode(['ready'=>(int)$db->query('SELECT CONNECTION_ID()')->fetchColumn()],JSON_THROW_ON_ERROR)."\n"; flush();
        if (rtrim((string)fgets(STDIN),"\r\n")!=='GO') throw new RuntimeException('barrier_timeout');
        $db->exec('UPDATE usuario SET activo=0 WHERE id_usuario=1'); echo "COMMITTED\n"; flush(); exit(0);
    } catch (Throwable $e) { fwrite(STDERR,'FAIL worker '.get_class($e).' '.$e->getMessage()."\n"); exit(1); }
}
final class BarrierStatement extends PDOStatement {
    protected function __construct(private BarrierPDO $owner) {}
    public function fetchColumn(int $column=0):mixed {
        $value=parent::fetchColumn($column);
        if (str_contains($this->queryString,'SELECT r.nombre_rol FROM usuario u JOIN rol r')) $this->owner->barrier();
        return $value;
    }
}
final class BarrierPDO extends PDO {
    public ?Closure $hook=null;
    public function barrier():void { if ($this->hook!==null) { $hook=$this->hook; $this->hook=null; $hook(); } }
}
function state(PDO $db):array {
    $out=[]; foreach (['memoria_anual_ia','log_auditoria'] as $table) $out[$table]=$db->query('SELECT * FROM '.$table.' ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC);
    $db->exec('SET SESSION information_schema_stats_expiry=0');
    $out['counters']=$db->query("SELECT TABLE_NAME,AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('memoria_anual_ia','log_auditoria') ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC); return $out;
}
$root=null; $owner=bin2hex(random_bytes(24)); $exit=1;
try {
    $base=realpath(sys_get_temp_dir()); $repo=realpath(dirname(__DIR__));
    if (!$base || !$repo || str_starts_with(strtolower(str_replace('\\','/',$base).'/'),strtolower(str_replace('\\','/',$repo).'/'))) throw new RuntimeException('temp_location');
    $root=$base.'/annual-actor-'.bin2hex(random_bytes(12)); if (!mkdir($root,0700) || file_put_contents($root.'/owner',$owner)!==strlen($owner)) throw new RuntimeException('mirror_create');
    foreach (['lib','lib/Seed','database','storage'] as $dir) if (!mkdir($root.'/'.$dir,0700)) throw new RuntimeException('mirror_directory');
    foreach (['lib/Seed/NativeMysqlFactory.php','database/schema.sql'] as $file) { $source=dirname(__DIR__).'/'.$file; if (is_link($source) || !is_file($source) || !copy($source,$root.'/'.$file) || hash_file('sha256',$source)!==hash_file('sha256',$root.'/'.$file)) throw new RuntimeException('mirror_copy'); }
    require $root.'/lib/Seed/NativeMysqlFactory.php'; require dirname(__DIR__).'/models/AnnualReportAI.php';
    NativeMysqlFactory::run(function(NativeMysqlFactory $factory):void {
        $db=$factory->connection();
        $db->exec("INSERT INTO rol(id_rol,nombre_rol,descripcion) VALUES(1,'SuperAdmin','synthetic')");
        $db->exec("INSERT INTO usuario(id_usuario,id_rol,username,email,password_hash,activo) VALUES(1,1,'synthetic','synthetic@example.invalid','unused',1)");
        $db->exec("INSERT INTO memoria_anual_ia(id_memoria,anio_ejercicio,prompt_metricas_anonimas,borrador_generado_ollama,estado_documento) VALUES(1,2025,'synthetic','synthetic','Borrador Preliminar')");
        $cap=$db->query('SELECT @@datadir AS dir,@@port AS port,@@pid_file AS pid,@@server_id AS server')->fetch(PDO::FETCH_ASSOC); $cap['port']=(int)$cap['port']; $cap['server']=(int)$cap['server'];
        $actor=new BarrierPDO('mysql:host=127.0.0.1;port='.$cap['port'].';charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>2]); identity($actor,$cap);
        $actor->setAttribute(PDO::ATTR_STATEMENT_CLASS,[BarrierStatement::class,[$actor]]);
        $annual=new AnnualReportAI($actor); $snapshot=AnnualReportAI::discardSnapshot($annual->getDocumentById(1)); $before=state($db);
        $pipes=[]; $child=null; $waited=false; $committedEarly=false;
        try {
            $child=proc_open([PHP_BINARY,__FILE__,'--worker'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,__DIR__,NativeMysqlFactory::environment(static fn($k)=>getenv($k)),['bypass_shell'=>true]);
            if (!is_resource($child)) throw new RuntimeException('worker_spawn');
            fwrite($pipes[0],json_encode($cap,JSON_THROW_ON_ERROR)."\n"); fflush($pipes[0]); stream_set_timeout($pipes[1],20); $ready=json_decode((string)fgets($pipes[1]),true,512,JSON_THROW_ON_ERROR);
            check(is_int($ready['ready']??null) && $ready['ready']>0,'worker identity');
            $actor->hook=function() use ($db,$pipes,$ready,&$waited,&$committedEarly):void {
                fwrite($pipes[0],"GO\n"); fflush($pipes[0]); $deadline=microtime(true)+10;
                do {
                    if ((int)$db->query('SELECT activo FROM usuario WHERE id_usuario=1')->fetchColumn()===0) { $committedEarly=true; break; }
                    $waits=$db->query('SELECT DISTINCT t.PROCESSLIST_ID FROM performance_schema.data_lock_waits w JOIN performance_schema.threads t ON t.THREAD_ID=w.REQUESTING_THREAD_ID')->fetchAll(PDO::FETCH_COLUMN);
                    if (in_array($ready['ready'],array_map('intval',$waits),true)) { $waited=true; break; } usleep(10000);
                } while (microtime(true)<$deadline);
                if (!$waited && !$committedEarly) throw new RuntimeException('barrier_timeout');
            };
            $annual->saveDraft(1,2025,'changed synthetic',$snapshot,1);
            check($actor->hook===null,'authorization barrier reached');
            check($waited && !$committedEarly,'revocation serialized before report commit');
            stream_set_timeout($pipes[1],20); check(trim((string)fgets($pipes[1]))==='COMMITTED','revocation completes after report');
            check((int)$db->query('SELECT activo FROM usuario WHERE id_usuario=1')->fetchColumn()===0,'revocation persisted');
            $after=state($db); check($after['memoria_anual_ia']!==$before['memoria_anual_ia'],'active draft committed');
            $newSnapshot=AnnualReportAI::discardSnapshot($annual->getDocumentById(1)); $rejected=null;
            try { $annual->saveDraft(1,2025,'rejected synthetic',$newSnapshot,1); } catch (Throwable $e) { $rejected=$e; }
            check($rejected instanceof DomainException && $rejected->getMessage()==='Solo Dirección activa puede guardar borradores.' && state($db)===$after,'inactive rejection preserves rows and counters');
            fclose($pipes[0]); fclose($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[2]); $pipes=[]; $code=proc_close($child); $child=null; check($code===0 && $err==='','worker exit');
        } finally {
            if ($actor->inTransaction()) $actor->rollBack();
            if (is_resource($child)) { foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); $s=proc_get_status($child); if ($s['running']) proc_terminate($child); proc_close($child); }
        }
    }); $exit=0;
} catch (Throwable $e) { fwrite(STDERR,'FAIL '.get_class($e).' '.$e->getMessage()."\n"); }
finally {
    if ($root!==null && is_dir($root)) try {
        if (is_link($root) || is_link($root.'/owner') || !is_file($root.'/owner') || !hash_equals($owner,(string)file_get_contents($root.'/owner'))) throw new RuntimeException('mirror_identity');
        if (!is_dir($root.'/storage') || count(scandir($root.'/storage'))!==2) throw new RuntimeException('native_residual');
        $items=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) if ($item->isLink() || !str_starts_with((string)$item->getRealPath(),(string)realpath($root).DIRECTORY_SEPARATOR)) throw new RuntimeException('mirror_guard');
        foreach ($items as $item) { if ($item->getPathname()===$root.DIRECTORY_SEPARATOR.'owner') continue; if (!($item->isDir()?rmdir($item->getPathname()):unlink($item->getPathname()))) throw new RuntimeException('mirror_remove'); }
        if (!unlink($root.'/owner') || !rmdir($root)) throw new RuntimeException('mirror_remove'); echo "MIRROR_CLEANUP yes\n";
    } catch (Throwable $e) { fwrite(STDERR,'FAIL mirror_residual '.$root.' '.$e->getMessage()."\n"); $exit=1; }
}
exit($exit);
