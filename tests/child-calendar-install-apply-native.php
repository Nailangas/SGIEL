<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/ChildCalendarInstaller.php';
require_once __DIR__.'/../lib/Seed/IdempotentSeeder.php';
require_once __DIR__.'/../models/ChildActivityCalendar.php';
$root=sys_get_temp_dir().'/child-apply-'.bin2hex(random_bytes(12)); $created=false; $error=null; $checks=0;
function applyCheck(bool $ok,string $label):void { global $checks; ++$checks; if(!$ok) throw new RuntimeException($label); }
try {
    applyCheck($argc===1,'no options');
    $cmd=[PHP_BINARY,__DIR__.'/../bin/install-child-calendar.php'];
    $p=proc_open($cmd,[['pipe','r'],['pipe','w'],['pipe','w']],$pipes); fclose($pipes[0]); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $exit=proc_close($p);
    applyCheck($exit===2 && str_contains($out.$err,'--dry-run'),'no arguments offline instruction');
    applyCheck(method_exists(ChildCalendarInstaller::class,'apply'),'apply service available');
    $plan=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-plan.json'),true,512,JSON_THROW_ON_ERROR);
    $evidence=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-calendar.json'),true,512,JSON_THROW_ON_ERROR);
    applyCheck(mkdir($root,0700),'temp root'); $created=true;
    foreach(['lib/Seed','database','storage'] as $dir) applyCheck(mkdir($root.'/'.$dir,0700,true),'temp directory');
    foreach(['lib/Seed/NativeMysqlFactory.php','database/schema.sql'] as $file) applyCheck(!is_link(__DIR__.'/../'.$file)&&copy(__DIR__.'/../'.$file,$root.'/'.$file),'public dependency');
    require_once $root.'/lib/Seed/NativeMysqlFactory.php';
    NativeMysqlFactory::run(static function(NativeMysqlFactory $owner) use($root,$plan,$evidence):void {
        IdempotentSeeder::native($owner); $db=$owner->connection();
        $q=$db->prepare('INSERT INTO usuario(id_rol,username,email,activo,creado_en,debe_cambiar_password,password_hash) VALUES(1,?,?,1,?,0,?)');
        $q->execute(['andrea.motte','synthetic-apply@example.invalid','2026-01-01 00:00:00',password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT)]);
        $q->execute(['synthetic.operator','synthetic-operator@example.invalid','2026-01-01 00:00:00',password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT)]);
        $installer=new ChildCalendarInstaller($db,'synthetic.operator'); $calendar=new ChildActivityCalendar($db); $audit=new LogAuditoria($db);
        $result=$installer->apply($plan,$evidence,$root.'/backup.json',$root.'/journal.jsonl');
        applyCheck(($result['status']??null)==='success' && ($result['committed']??null)===636,'apply all');
        $before=$calendar->list('1000-01-01','9999-12-31'); $logs=$audit->history(['entidad'=>'child_activity_calendar'],1,100);
        applyCheck(count($before)===636 && $logs['total']===636,'public rows and audits');
        applyCheck(count(array_filter($logs['rows'],static fn($row)=>$row['username']==='synthetic.operator'))===count($logs['rows']),'audit actual operator');
        $backup=(new ChildCalendarBackup($db))->readValidated($root.'/backup.json');
        applyCheck($backup['table']==='present' && $backup['rows']===[],'backup before changes');
        $failed=false; try {$installer->apply($plan,$evidence,$root.'/second.json',$root.'/second.jsonl');} catch(Throwable $e) {$failed=true;}
        applyCheck($failed && !file_exists($root.'/second.json'),'repeat conflict before backup');
        applyCheck($calendar->list('1000-01-01','9999-12-31')===$before && $audit->history(['entidad'=>'child_activity_calendar'],1,100)===$logs,'repeat preserves state');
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
if($error!==null) {fwrite(STDERR,'FAIL '.$error."\n"); exit(1);} echo 'PASS '.$checks." checks; isolated native apply\n";
