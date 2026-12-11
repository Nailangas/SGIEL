<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/ChildCalendarInstaller.php';
require_once __DIR__.'/../lib/Seed/IdempotentSeeder.php';
require_once __DIR__.'/../models/ChildActivityCalendar.php';
$root=sys_get_temp_dir().'/child-failures-'.bin2hex(random_bytes(12)); $created=false; $error=null; $checks=0;
function failureCheck(bool $ok,string $label):void { global $checks; ++$checks; if(!$ok) throw new RuntimeException($label); }
final class FailingJournal {
    public $context;
    public function stream_open($path,$mode,$options,&$opened_path):bool { return true; }
    public function stream_write($data):int { return 0; }
    public function stream_flush():bool { return false; }
    public function stream_close():void {}
}
function failureSnapshot(ChildActivityCalendar $calendar,LogAuditoria $audit):array { return [$calendar->list('1000-01-01','9999-12-31'),$audit->history(['entidad'=>'child_activity_calendar'],1,100)]; }
function failureExpect(callable $action,string $expected):void {
    $actual=null; try {$action();} catch (Throwable $e) {$actual=$e->getMessage();}
    failureCheck($actual===$expected,'expected '.$expected.'; actual '.var_export($actual,true));
}
try {
    failureCheck($argc===1,'no options');
    $plan=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-plan.json'),true,512,JSON_THROW_ON_ERROR);
    $evidence=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-calendar.json'),true,512,JSON_THROW_ON_ERROR);
    failureCheck(mkdir($root,0700),'temp root'); $created=true;
    foreach(['lib/Seed','database','storage'] as $dir) failureCheck(mkdir($root.'/'.$dir,0700,true),'temp directory');
    foreach(['lib/Seed/NativeMysqlFactory.php','database/schema.sql'] as $file) failureCheck(!is_link(__DIR__.'/../'.$file)&&copy(__DIR__.'/../'.$file,$root.'/'.$file),'public dependency');
    require_once $root.'/lib/Seed/NativeMysqlFactory.php';
    NativeMysqlFactory::run(static function(NativeMysqlFactory $owner) use($root,$plan,$evidence):void {
        IdempotentSeeder::native($owner); $db=$owner->connection();
        $q=$db->prepare('INSERT INTO usuario(id_rol,username,email,activo,creado_en,debe_cambiar_password,password_hash) VALUES(1,?,?,1,?,0,?)');
        $q->execute(['andrea.motte','synthetic-failures@example.invalid','2026-01-01 00:00:00',password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT)]);
        $installer=new ChildCalendarInstaller($db,'andrea.motte'); $calendar=new ChildActivityCalendar($db); $audit=new LogAuditoria($db);
        $before=failureSnapshot($calendar,$audit);
        foreach(['ADD UNIQUE KEY test_extra_unique (status)','ADD CONSTRAINT test_extra_check CHECK (revision > 0)'] as $i=>$alter) {
            $db->exec('ALTER TABLE child_activity_calendar '.$alter);
            $backup=$root.'/schema'.$i.'.json'; $journal=$root.'/schema'.$i.'.jsonl';
            failureExpect(fn()=>$installer->apply($plan,$evidence,$backup,$journal),'incompatible_schema');
            failureCheck(!file_exists($backup)&&!file_exists($journal),'schema refusal before files');
            failureCheck(failureSnapshot($calendar,$audit)===$before,'schema refusal preserves public state');
            $db->exec('ALTER TABLE child_activity_calendar '.($i===0?'DROP INDEX test_extra_unique':'DROP CHECK test_extra_check'));
        }
        $backup=$root.'/existing-backup'; $journal=$root.'/unused-journal'; file_put_contents($backup,"owned backup bytes\n");
        failureExpect(fn()=>$installer->apply($plan,$evidence,$backup,$journal),'backup_create_failed');
        failureCheck(file_get_contents($backup)==="owned backup bytes\n"&&!file_exists($journal),'backup exclusive bytes');
        failureCheck(failureSnapshot($calendar,$audit)===$before,'backup refusal preserves state');
        $backup=$root.'/new-backup'; $journal=$root.'/existing-journal'; file_put_contents($journal,"owned journal bytes\n");
        failureExpect(fn()=>$installer->apply($plan,$evidence,$backup,$journal),'journal_create_failed');
        failureCheck(file_get_contents($journal)==="owned journal bytes\n"&&is_file($backup),'journal exclusive bytes and backup');
        failureCheck(failureSnapshot($calendar,$audit)===$before,'journal refusal preserves state');
        $db->exec("CREATE TRIGGER test_calendar_failure BEFORE INSERT ON child_activity_calendar FOR EACH ROW BEGIN IF @test_calendar_count = 3 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'injected calendar failure'; END IF; SET @test_calendar_count = @test_calendar_count + 1; END");
        $db->exec('SET @test_calendar_count = 0');
        $caught=null; try {$installer->apply($plan,$evidence,$root.'/partial-backup',$root.'/partial-journal');} catch(Throwable $e) {$caught=$e;}
        failureCheck($caught instanceof RuntimeException && $caught->getPrevious() instanceof PDOException,'partial error has database cause');
        $previous=$caught->getPrevious(); failureCheck((string)$previous->getCode()==='45000' && str_contains($previous->getMessage(),'injected calendar failure'),'injected error code and message');
        failureCheck(failureSnapshot($calendar,$audit)===$before,'failed batch rolls back rows and audits');
        $lines=file($root.'/partial-journal',FILE_IGNORE_NEW_LINES); failureCheck(is_array($lines)&&count($lines)===3,'three journal entries');
        $entries=array_map(static fn($line)=>json_decode($line,true,512,JSON_THROW_ON_ERROR),$lines); $ids=array_column($entries,'id');
        failureCheck($entries===[['prepared'=>1,'id'=>$ids[0]],['prepared'=>2,'id'=>$ids[1]],['prepared'=>3,'id'=>$ids[2]]],'journal prepared sequence');
        failureCheck($caught->getMessage()==='apply_aborted reason='.$previous->getMessage(),'exact aborted result');
        $db->exec('DROP TRIGGER test_calendar_failure');
        failureCheck(stream_wrapper_register('failjournal',FailingJournal::class),'register failing journal');
        $caught=null; try {$installer->apply($plan,$evidence,$root.'/failed-journal-backup','failjournal://journal');} catch(Throwable $e) {$caught=$e;}
        failureCheck($caught instanceof RuntimeException && $caught->getMessage()==='apply_aborted reason=journal_write_failed','journal failure reported');
        failureCheck(failureSnapshot($calendar,$audit)===$before,'journal failure rolls back rows and audits');
        stream_wrapper_unregister('failjournal');
        // Factory-owned disposable table only; exercises the target 049 path, not the migration chain.
        $db->exec('DROP TABLE child_activity_calendar');
        $result=$installer->apply($plan,$evidence,$root.'/absent-backup',$root.'/absent-journal');
        failureCheck($result['status']==='success' && $result['committed']===636 && count($result['ids'])===636,'absent apply result');
        $after=failureSnapshot($calendar,$audit);
        failureCheck(count($after[0])===636 && $after[1]['total']===636,'absent apply rows and audit baseline');
        failureCheck((new ChildCalendarBackup($db))->readValidated($root.'/absent-backup')['table']==='absent','absent backup');
        failureCheck(count(file($root.'/absent-journal',FILE_IGNORE_NEW_LINES))===636,'absent journal entries');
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
if($error!==null) {fwrite(STDERR,'FAIL '.$error."\n"); exit(1);} echo 'PASS '.$checks." checks; isolated native failure paths\n";
