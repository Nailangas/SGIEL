<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/ChildCalendarBackup.php';
require_once __DIR__.'/../lib/Seed/IdempotentSeeder.php';
require_once __DIR__.'/../models/ChildActivityCalendar.php';
$root=sys_get_temp_dir().'/child-backup-'.bin2hex(random_bytes(12)); $created=false; $error=null; $checks=0;
function backupCheck(bool $ok,string $label):void { global $checks; ++$checks; if(!$ok) throw new RuntimeException($label); }
final class BackupErrorPDO extends PDO {
    public function __construct() {}
    public function getAttribute(int $attribute):mixed { return 'mysql'; }
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs):PDOStatement|false { throw new PDOException('synthetic failure',42000); }
}
try {
    backupCheck($argc===1,'no options');
    backupCheck(mkdir($root,0700),'temp root'); $created=true;
    foreach(['lib/Seed','database','storage'] as $dir) backupCheck(mkdir($root.'/'.$dir,0700,true),'temp directory');
    foreach(['lib/Seed/NativeMysqlFactory.php','database/schema.sql'] as $file) backupCheck(!is_link(__DIR__.'/../'.$file)&&copy(__DIR__.'/../'.$file,$root.'/'.$file),'public dependency');
    require_once $root.'/lib/Seed/NativeMysqlFactory.php';
    NativeMysqlFactory::run(static function(NativeMysqlFactory $owner) use($root):void {
        IdempotentSeeder::native($owner); $db=$owner->connection();
        $q=$db->prepare('INSERT INTO usuario(id_rol,username,email,activo,creado_en,debe_cambiar_password,password_hash) VALUES(1,?,?,1,?,0,?)');
        $q->execute(['andrea.motte','synthetic-backup@example.invalid','2026-01-01 00:00:00',password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT)]);
        $actor=(int)$db->lastInsertId(); $calendar=new ChildActivityCalendar($db); $audit=new LogAuditoria($db); $backup=new ChildCalendarBackup($db);
        $row=['date'=>'2026-12-21','activity'=>'daycare','status'=>'open','label'=>'Provisional','source'=>"untrusted ' SQL; --",'provisional'=>true,'start'=>'08:00','end'=>'12:00'];
        $id=$calendar->create($actor,$row); $calendar->update($actor,$id,1,array_replace($row,['label'=>'Updated']));
        $before=$calendar->list('1000-01-01','9999-12-31'); $auditBefore=$audit->history([],1,100);
        $path=$root.'/backup.json'; $backup->exportCalendarBackup($path); $original=file_get_contents($path); $payload=$backup->readValidated($path);
        backupCheck($payload['table']==='present' && count($payload['rows'])===1,'present export');
        $backup->exportCalendarBackup($root.'/second.json'); backupCheck(file_get_contents($root.'/second.json')===$original,'deterministic bytes');
        $failed=false; try {(new ChildCalendarBackup(new BackupErrorPDO()))->exportCalendarBackup($root.'/error.json');} catch(PDOException $e) {$failed=(string)$e->getCode()==='42000';} backupCheck($failed && !file_exists($root.'/error.json'),'unknown SQLSTATE propagated');
        backupCheck($calendar->list('1000-01-01','9999-12-31')===$before && $audit->history([],1,100)===$auditBefore,'export preserves public state');
        $failed=false; try {$backup->exportCalendarBackup($path);} catch(Throwable $e) {$failed=true;}
        backupCheck($failed && file_get_contents($path)===$original,'exclusive preserves bytes');
        $bad=json_decode($original,true,512,JSON_THROW_ON_ERROR); $bad['payload']['rows'][0]['label']='tampered'; file_put_contents($root.'/tampered.json',json_encode($bad));
        $failed=false; try {$backup->readValidated($root.'/tampered.json');} catch(Throwable $e) {$failed=true;} backupCheck($failed,'tamper rejected');
        file_put_contents($root.'/malformed.json',json_encode(['payload'=>[],'sha256'=>hash('sha256','[]')]));
        $failed=false; try {$backup->readValidated($root.'/malformed.json');} catch(Throwable $e) {$failed=true;} backupCheck($failed,'malformed rejected');
        $ddl=file_get_contents(__DIR__.'/../database/migrations/049_child_activity_calendar.sql');
        $db->exec('DROP TABLE child_activity_calendar'); $db->exec($ddl);
        $columns=array_keys($payload['rows'][0]); $q=$db->prepare('INSERT INTO child_activity_calendar (`'.implode('`,`',$columns).'`) VALUES ('.implode(',',array_fill(0,count($columns),'?')).')');
        foreach($payload['rows'] as $saved) $q->execute(array_values($saved));
        backupCheck($calendar->list('1000-01-01','9999-12-31')===$before,'logical restore exact public rows');
        backupCheck($audit->history([],1,100)===$auditBefore,'audit unchanged by rehearsal');
        $db->exec('DROP TABLE child_activity_calendar'); $backup->exportCalendarBackup($root.'/absent.json');
        backupCheck($backup->readValidated($root.'/absent.json')['table']==='absent','absence recorded');
        backupCheck($db->query("SHOW TABLES LIKE 'child_activity_calendar'")->fetchColumn()===false,'absence remains absent');
        echo 'BACKUP_SHA256 '.hash('sha256',$original)."\n";
    });
} catch(Throwable $e) {$error=$e->getMessage();}
finally {
    if($created) try {
        if(is_link($root)||!is_dir($root)||(glob($root.'/storage/seed-native-*')?:[])) throw new RuntimeException('owned factory residual; temp root retained: '.$root);
        $base=realpath($root); $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
        foreach($it as $item) { if($item->isLink()||!str_starts_with((string)$item->getRealPath(),$base.DIRECTORY_SEPARATOR)) throw new RuntimeException('temp identity'); if(!($item->isDir()?rmdir($item->getPathname()):unlink($item->getPathname()))) throw new RuntimeException('temp cleanup'); }
        if(!rmdir($root)) throw new RuntimeException('temp cleanup'); echo "TEMP_CLEANUP yes\n";
    } catch(Throwable $e) {$error=($error??'').' cleanup: '.$e->getMessage();}
}
if($error!==null) {fwrite(STDERR,'FAIL '.$error."\n"); exit(1);} echo 'PASS '.$checks." checks; isolated logical rehearsal only\n";
