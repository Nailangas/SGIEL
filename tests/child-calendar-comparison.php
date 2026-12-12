<?php
declare(strict_types=1);
require_once __DIR__.'/../bin/child-calendar-compare.php';
if (($argv[1] ?? '') === 'child') {
    $connection=static function (): PDO {
        $db=new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        return $db;
    };
    exit(childCalendarCompareMain(array_slice($argv, 2), $connection));
}
$checks=0;
function check(bool $ok, string $message): void { global $checks; ++$checks; if (!$ok) throw new RuntimeException($message); }
function invoke(array $args): array {
    $cmd=[PHP_BINARY,__FILE__,'child',...$args];
    $p=proc_open($cmd,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
    fclose($pipes[0]); $out=stream_get_contents($pipes[1]); fclose($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[2]);
    return [proc_close($p),$out,$err];
}
$help="Usage: php bin/child-calendar-compare.php --read-only [--details] | --help\n  --read-only  Compare the child calendar without writing.\n  --details    Include bounded aggregate difference categories.\n  --help       Show this help offline.\n";
check(invoke(['--help'])===[0,$help,''],'help');
check(invoke([])===[2,$help,''],'no arguments');
foreach ([['--bad'],['--details'],['--read-only','--help'],['--read-only','--read-only'],['--read-only','--details','--details']] as $args) check(invoke($args)===[2,'',"Invalid option; use --help.\n"],'invalid flags');
check(invoke(['--read-only'])===[1,'',"{\"status\":\"failure\",\"stage\":\"comparison\",\"code\":\"database_error\"}\n"],'sanitized sql failure');
ob_start(); $called=false; $exit=childCalendarCompareMain(['--help'],static function () use (&$called): PDO { $called=true; throw new RuntimeException('unexpected'); }); $output=ob_get_clean();
check($exit===0 && $output===$help && !$called,'help does not connect');
$plan=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-plan.json'),true,512,JSON_THROW_ON_ERROR);
$evidence=json_decode(file_get_contents(__DIR__.'/fixtures/garden-period-calendar.json'),true,512,JSON_THROW_ON_ERROR);
$rows=ProvisionalChildCalendar::build($plan,$evidence);
$invalidResults=[];
foreach (['identical'=>$rows[0],'conflicting'=>array_replace($rows[0],['status'=>'conflicting'])] as $case=>$duplicate) {
    $spy=new class extends PDO {
        public int $queries=0;
        public function __construct() {}
        public function query(string $query, ?int $fetchMode=null, mixed ...$fetchModeArgs): PDOStatement|false { ++$this->queries; throw new RuntimeException('unexpected query'); }
    };
    try { (new ChildCalendarComparison($spy))->compare([$rows[0],$duplicate]); $error=null; }
    catch (Throwable $exception) { $error=$exception; }
    $invalidResults[$case]=$error instanceof InvalidArgumentException && $error->getMessage()==='invalid_expected_calendar' && $spy->queries===0;
}
foreach ($invalidResults as $case=>$valid) check($valid,'duplicate expected '.$case.' rejected before query');
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE child_activity_calendar(activity_date TEXT,activity TEXT,status TEXT,label TEXT,source TEXT,provisional INTEGER,start_time TEXT,end_time TEXT)');
$insert=$db->prepare('INSERT INTO child_activity_calendar VALUES(?,?,?,?,?,?,?,?)');
foreach ($rows as $r) $insert->execute([$r['date'],$r['activity'],$r['status'],$r['label'],$r['source'],(int)$r['provisional'],$r['start']===null?null:$r['start'].':00',$r['end']===null?null:$r['end'].':00']);
function counts(PDO $db,array $rows): array { return (new ChildCalendarComparison($db))->compare($rows); }
$exact=['matched'=>636,'differing'=>0,'missing'=>0,'extra'=>0,'duplicate'=>0];
check(counts($db,$rows)===$exact,'exact match and normalized time');
foreach (['status'=>"'different'",'label'=>"'different'",'source'=>"'different'",'provisional'=>'0','start_time'=>"'08:01:00'",'end_time'=>"'12:01:00'"] as $field=>$value) {
    $db->beginTransaction(); $db->exec("UPDATE child_activity_calendar SET $field=$value WHERE activity_date='2026-12-21' AND activity='daycare'");
    check(counts($db,$rows)===array_replace($exact,['matched'=>635,'differing'=>1]),'mismatch '.$field); $db->rollBack();
}
$db->beginTransaction();
$db->exec("DELETE FROM child_activity_calendar WHERE activity_date='2026-12-21' AND activity='daycare'; INSERT INTO child_activity_calendar VALUES('2030-01-01','school','closed','extra','extra',1,NULL,NULL); INSERT INTO child_activity_calendar SELECT * FROM child_activity_calendar WHERE activity_date='2026-12-22' AND activity='daycare'");
check(counts($db,$rows)===['matched'=>634,'differing'=>0,'missing'=>1,'extra'=>1,'duplicate'=>1],'missing extra duplicate');
$db->rollBack();
$fields=['status'=>0,'label'=>0,'source'=>0,'provisional'=>0,'start_time'=>0,'end_time'=>0];
foreach (['status'=>"'closed'",'label'=>"'different'",'source'=>"'different'",'provisional'=>'0','start_time'=>"'08:01:00'",'end_time'=>"'12:01:00'"] as $field=>$value) {
    $db->beginTransaction(); $db->exec("UPDATE child_activity_calendar SET $field=$value WHERE activity_date='2026-12-21' AND activity='daycare'");
    $detail=(new ChildCalendarComparison($db))->compare($rows,true);
    $expectedFields=$fields; $expectedFields[$field]=1;
    check($detail['differing']===1 && $detail['details']['fields']===$expectedFields && $detail['details']['categories']===['label_source_only'=>in_array($field,['label','source'],true)?1:0,'operational'=>in_array($field,['label','source'],true)?0:1], 'detail field '.$field);
    $db->rollBack();
}
$db->beginTransaction();
$db->exec("UPDATE child_activity_calendar SET status='closed',label='private value',source='private value',provisional=0,start_time='08:01:00',end_time='12:01:00' WHERE activity_date='2026-12-21' AND activity='daycare'");
$detail=(new ChildCalendarComparison($db))->compare($rows,true);
check($detail['differing']===1 && $detail['details']['fields']===array_fill_keys(array_keys($fields),1) && $detail['details']['categories']===['label_source_only'=>0,'operational'=>1], 'combined field counts overlap');
check($detail['details']['activities']===['school'=>0,'daycare'=>1,'workshop'=>0,'other'=>0] && $detail['details']['status_transitions']['open']['closed']===1,'activity and transition');
ob_start(); $exit=childCalendarCompareMain(['--read-only','--details'],static fn(): PDO=>$db); $json=ob_get_clean();
check($exit===0 && json_decode($json,true,512,JSON_THROW_ON_ERROR)===['status'=>'success','comparison'=>$detail] && !str_contains($json,'private value'),'public detail output');
$db->rollBack();
foreach ([['2026-09-01','school','open','pending','open'],['2026-09-01','school','closed','pending','closed'],['2026-12-21','daycare','pending','open','pending'],['2026-12-21','daycare','unknown private','open','other']] as [$date,$activity,$actual,$from,$to]) {
    $db->beginTransaction(); $q=$db->prepare('UPDATE child_activity_calendar SET status=? WHERE activity_date=? AND activity=?'); $q->execute([$actual,$date,$activity]);
    $detail=(new ChildCalendarComparison($db))->compare($rows,true);
    check($detail['details']['status_transitions'][$from][$to]===1 && !str_contains(json_encode($detail),'unknown private'),'bounded transition '.$from.' '.$to); $db->rollBack();
}
ob_start(); $called=false; $exit=childCalendarCompareMain(['--details'],static function () use (&$called): PDO { $called=true; throw new RuntimeException(); }); $out=ob_get_clean();
check($exit===2 && $out==='' && !$called,'details without read-only does not connect');
echo "PASS $checks checks\n";
