<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/ChildCalendarInstaller.php';
require_once __DIR__.'/../lib/Seed/IdempotentSeeder.php';
require_once __DIR__.'/../models/ChildActivityCalendar.php';
$root=sys_get_temp_dir().'/child-installer-'.bin2hex(random_bytes(12)); $created=false; $error=null; $checks=0;
function installerCheck(bool $ok,string $label):void { global $checks; ++$checks; if(!$ok) throw new RuntimeException($label); }
function installerSnapshot(ChildActivityCalendar $calendar,LogAuditoria $audit):array { return [$calendar->list('2026-01-01','2028-12-31'),$audit->history([],1,100)]; }
final class MalformedColumns extends PDOStatement {
    public function __construct() {}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array { return [['Field'=>'id']]; }
}
final class MalformedMetadataPDO extends PDO {
    public function __construct(private PDO $inner) {}
    public function getAttribute(int $attribute):mixed { return $this->inner->getAttribute($attribute); }
    public function prepare(string $query,array $options=[]):PDOStatement|false { return $this->inner->prepare($query,$options); }
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs):PDOStatement|false {
        if ($query==='SHOW COLUMNS FROM `child_activity_calendar`') return new MalformedColumns();
        return $this->inner->query($query);
    }
}
try {
    installerCheck($argc===1,'no options');
    $plan=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-plan.json'),true,512,JSON_THROW_ON_ERROR);
    $evidence=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-calendar.json'),true,512,JSON_THROW_ON_ERROR);
    installerCheck(mkdir($root,0700),'temp root'); $created=true;
    foreach(['lib/Seed','database','storage'] as $dir) installerCheck(mkdir($root.'/'.$dir,0700,true),'temp directory');
    foreach(['lib/Seed/NativeMysqlFactory.php','database/schema.sql'] as $file) installerCheck(!is_link(__DIR__.'/../'.$file)&&copy(__DIR__.'/../'.$file,$root.'/'.$file),'public dependency');
    require_once $root.'/lib/Seed/NativeMysqlFactory.php';
    NativeMysqlFactory::run(static function(NativeMysqlFactory $owner) use($plan,$evidence):void {
        IdempotentSeeder::native($owner); $db=$owner->connection();
        $q=$db->prepare('INSERT INTO usuario(id_rol,username,email,activo,creado_en,debe_cambiar_password,password_hash) VALUES(1,?,?,1,?,0,?)');
        $q->execute(['andrea.motte','synthetic-installer@example.invalid','2026-01-01 00:00:00',password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT)]);
        $actor=(int)$db->lastInsertId(); $calendar=new ChildActivityCalendar($db); $audit=new LogAuditoria($db); $installer=new ChildCalendarInstaller($db,'andrea.motte');
        $before=installerSnapshot($calendar,$audit);
        installerCheck($installer->preflight($plan,$evidence)===['table'=>'present','schema'=>'verified','manifest_rows'=>636,'conflicts'=>0],'canonical preflight verified');
        installerCheck(installerSnapshot($calendar,$audit)===$before,'empty preflight unchanged');
        $row=ProvisionalChildCalendar::build($plan,$evidence)[0]; $calendar->create($actor,$row); $before=installerSnapshot($calendar,$audit);
        installerCheck($installer->preflight($plan,$evidence)===['table'=>'present','schema'=>'verified','manifest_rows'=>636,'conflicts'=>1],'conflict preflight');
        installerCheck(installerSnapshot($calendar,$audit)===$before,'conflict preflight unchanged');
        $failed=false; try {(new ChildCalendarInstaller(new MalformedMetadataPDO($db),'andrea.motte'))->preflight($plan,$evidence);} catch(RuntimeException $e) {$failed=$e->getMessage()==='metadata_unavailable';}
        installerCheck($failed,'malformed metadata rejected'); installerCheck(installerSnapshot($calendar,$audit)===$before,'malformed preflight unchanged');
        foreach ([
            ['ADD UNIQUE KEY test_extra_unique (status)', 'DROP INDEX test_extra_unique', 'extra unique'],
            ['ADD KEY test_extra_index (status)', 'DROP INDEX test_extra_index', 'extra index'],
            ['DROP CHECK chk_child_calendar_revision', 'ADD CONSTRAINT chk_child_calendar_revision CHECK (revision > 0)', 'missing check'],
            ['DROP CHECK chk_child_calendar_provisional, ADD CONSTRAINT chk_child_calendar_provisional CHECK (provisional IN (0,1,2))', 'DROP CHECK chk_child_calendar_provisional, ADD CONSTRAINT chk_child_calendar_provisional CHECK (provisional IN (0,1))', 'changed check'],
            ['ADD CONSTRAINT test_extra_check CHECK (revision > 0)', 'DROP CHECK test_extra_check', 'extra check'],
        ] as [$alter,$restore,$label]) {
            $db->exec('ALTER TABLE child_activity_calendar '.$alter);
            $failed=false; try {$installer->preflight($plan,$evidence);} catch(RuntimeException $e) {$failed=$e->getMessage()==='incompatible_schema';}
            $db->exec('ALTER TABLE child_activity_calendar '.$restore);
            installerCheck($failed,$label.' rejected');
            installerCheck(installerSnapshot($calendar,$audit)===$before,$label.' preflight unchanged');
            installerCheck($installer->preflight($plan,$evidence)['schema']==='verified',$label.' canonical restored');
        }
        $db->exec('ALTER TABLE child_activity_calendar MODIFY label varchar(149) NOT NULL');
        $failed=false; try {$installer->preflight($plan,$evidence);} catch(RuntimeException $e) {$failed=true;}
        installerCheck($failed,'incompatible schema rejected'); installerCheck(installerSnapshot($calendar,$audit)===$before,'incompatible preflight unchanged');
        $db->exec('RENAME TABLE child_activity_calendar TO child_activity_calendar_test_owned');
        installerCheck($installer->preflight($plan,$evidence)===['table'=>'absent','schema'=>'not_applicable','manifest_rows'=>636,'conflicts'=>0],'absent table');
        installerCheck($db->query("SHOW TABLES LIKE 'child_activity_calendar'")->fetchColumn()===false,'absent preflight no DDL');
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
if($error!==null) {fwrite(STDERR,'FAIL '.$error."\n"); exit(1);} echo 'PASS '.$checks." checks; isolated native preflight only\n";
