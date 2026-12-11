<?php
declare(strict_types=1);
require_once __DIR__.'/../models/ChildActivityCalendar.php';
require_once __DIR__.'/../lib/Seed/IdempotentSeeder.php';

$root=sys_get_temp_dir().'/child-calendar-'.bin2hex(random_bytes(12));
$created=false; $error=null; $checks=0;
function nativeCheck(bool $ok,string $label):void {
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    ++$checks;
}
function calendarSnapshot(ChildActivityCalendar $calendar,LogAuditoria $audit):array {
    return [$calendar->list('2026-01-01','2028-12-31'),$audit->history([],1,100)];
}
function calendarReject(callable $action,string $message,ChildActivityCalendar $calendar,LogAuditoria $audit):void {
    $before=calendarSnapshot($calendar,$audit); $caught=null;
    try { $action(); } catch (DomainException|InvalidArgumentException $e) { $caught=$e->getMessage(); }
    nativeCheck($caught===$message,'expected '.$message);
    nativeCheck(calendarSnapshot($calendar,$audit)===$before,'unchanged '.$message);
}
try {
    nativeCheck($argc===1,'no options supported');
    $schema=file_get_contents(__DIR__.'/../database/schema.sql');
    $migration=file_get_contents(__DIR__.'/../database/migrations/049_child_activity_calendar.sql');
    nativeCheck(is_string($schema)&&is_string($migration),'DDL readable');
    nativeCheck(preg_match('/CREATE TABLE `child_activity_calendar`\s*\([\s\S]*?;/', $schema,$canonical)===1,'canonical table found');
    nativeCheck(preg_match('/CREATE TABLE IF NOT EXISTS `child_activity_calendar`\s*\([\s\S]*?;/', $migration,$target)===1,'migration table found');
    nativeCheck(str_replace('CREATE TABLE IF NOT EXISTS','CREATE TABLE',$target[0])===$canonical[0],'offline DDL parity');
    nativeCheck(mkdir($root,0700),'temp root'); $created=true;
    foreach (['lib/Seed','database','storage'] as $dir) nativeCheck(mkdir($root.'/'.$dir,0700,true),'temp directory');
    foreach (['lib/Seed/NativeMysqlFactory.php','database/schema.sql'] as $file) {
        nativeCheck(!is_link(__DIR__.'/../'.$file)&&copy(__DIR__.'/../'.$file,$root.'/'.$file),'public dependency');
    }
    require_once $root.'/lib/Seed/NativeMysqlFactory.php';
    NativeMysqlFactory::run(static function(NativeMysqlFactory $owner) use($target):void {
        IdempotentSeeder::native($owner);
        $db=$owner->connection(); $calendar=new ChildActivityCalendar($db); $audit=new LogAuditoria($db);
        $actor=2; $user=(new Usuario($db))->byId($actor);
        nativeCheck($user!==null&&(int)$user['activo']===1&&$user['role']==='SuperAdmin','synthetic active director');
        $row=['date'=>'2026-12-21','activity'=>'daycare','status'=>'open','label'=>'Provisional daycare','source'=>'proposal','provisional'=>true,'start'=>'08:00','end'=>'12:00'];
        $first=$calendar->create($actor,$row);
        $before=calendarSnapshot($calendar,$audit);
        $db->exec($target[0]);
        nativeCheck(calendarSnapshot($calendar,$audit)===$before,'targeted migration preserves public records');
        calendarReject(fn()=>$calendar->create($actor,array_replace($row,['date'=>'2027-02-29'])),'invalid_input',$calendar,$audit);
        calendarReject(fn()=>$calendar->create(999999,array_replace($row,['date'=>'2026-12-22'])),'forbidden',$calendar,$audit);
        calendarReject(fn()=>$calendar->create($actor,$row),'already_exists',$calendar,$audit);
        calendarReject(fn()=>$calendar->update($actor,$first,9,$row),'conflict',$calendar,$audit);
        $second=$calendar->create($actor,array_replace($row,['date'=>'2026-12-22']));
        nativeCheck($second===$first+1,'sequential prevalidation allocated no calendar IDs');
        $calendar->update($actor,$first,1,array_replace($row,['status'=>'closed','start'=>null,'end'=>null]));
        $public=calendarSnapshot($calendar,$audit);
        nativeCheck(count($public[0])===2&&(int)$public[0][0]['revision']===2&&$public[0][0]['status']==='closed'&&$public[1]['total']===3,'create update audit public state');
        $db->exec("CREATE TRIGGER calendar_test_audit_failure BEFORE INSERT ON log_auditoria FOR EACH ROW BEGIN IF @calendar_test_fail = 1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'calendar test audit failure'; END IF; END");
        $db->exec('SET @calendar_test_fail = 1');
        $before=calendarSnapshot($calendar,$audit); $failed=false;
        try { $calendar->create($actor,array_replace($row,['date'=>'2026-12-23'])); }
        catch (PDOException $e) { $failed=str_contains($e->getMessage(),'calendar test audit failure'); }
        nativeCheck($failed&&calendarSnapshot($calendar,$audit)===$before,'create audit failure rollback public state');
        $failed=false;
        try { $calendar->update($actor,$first,2,$row); }
        catch (PDOException $e) { $failed=str_contains($e->getMessage(),'calendar test audit failure'); }
        nativeCheck($failed&&calendarSnapshot($calendar,$audit)===$before,'update audit failure rollback public state');
        $db->exec('SET @calendar_test_fail = 0');
        $third=$calendar->create($actor,array_replace($row,['date'=>'2026-12-24']));
        nativeCheck($third>$second,'post rollback create');
        $after=calendarSnapshot($calendar,$audit);
        nativeCheck(count($after[0])===3&&$after[1]['total']===4,'post rollback business counts');
        echo 'PUBLIC_IDS first='.$first.' prevalidation_next='.$second.' post_audit_rollback='.$third."\n";
        echo "ROLLBACK_ID_GAP allowed; public calendar and audit counts unchanged on failure\n";
    });
} catch (Throwable $e) { $error=$e->getMessage(); }
finally {
    if ($created) {
        try {
            if (is_link($root)||!is_dir($root)||(glob($root.'/storage/seed-native-*')?:[])) throw new RuntimeException('owned factory residual; temp root retained: '.$root);
            $base=realpath($root);
            $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $item) {
                if ($item->isLink()||!str_starts_with((string)$item->getRealPath(),$base.DIRECTORY_SEPARATOR)) throw new RuntimeException('temp identity');
                if (!($item->isDir()?rmdir($item->getPathname()):unlink($item->getPathname()))) throw new RuntimeException('temp cleanup');
            }
            if (!rmdir($root)) throw new RuntimeException('temp cleanup');
            echo "TEMP_CLEANUP yes\n";
        } catch (Throwable $e) { $error=($error??'').' cleanup: '.$e->getMessage(); }
    }
}
if ($error!==null) { fwrite(STDERR,'FAIL '.$error."\n"); exit(1); }
echo 'PASS '.$checks." checks; isolated native model proof, not concurrency or live application\n";
