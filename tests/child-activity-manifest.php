<?php
declare(strict_types=1);
$cli=dirname(__DIR__).'/bin/plan-child-activity.php';
$fixture=__DIR__.'/fixtures/child-activity-manifest.json';
$n=0;
function runCli(array $args): array {
    global $cli;
    $p=proc_open([PHP_BINARY,$cli,...$args],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
    $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
    return [proc_close($p),$out,$err];
}
function checkResult(array $actual,array $expected,string $name): void { global $n; ++$n; if($actual!==$expected) throw new RuntimeException($name); }
$help="Usage: php bin/plan-child-activity.php --dry-run --manifest=PATH\n       php bin/plan-child-activity.php --help\nOffline planning only; no data is applied.\n";
checkResult(runCli(['--help']),[0,$help,''],'help');
$plan=['status'=>'BLOCKED','apply'=>'not_applied','families'=>['tutor_responsable'=>1,'infante'=>1,'espacio_formativo'=>1,'matricula'=>1,'asignacion_sala_turno'=>1,'asignacion_custodia_version'=>1,'asistencia_infante'=>1], 'date_bounds'=>['first'=>'2026-09-01','last'=>'2026-09-01'],'hours'=>['start'=>'08:00','end'=>'12:00'],'unresolved_references'=>['existing_staff'=>1,'authenticated_actor'=>1]];
checkResult(runCli(['--dry-run','--manifest='.$fixture]),[0,json_encode($plan,JSON_UNESCAPED_SLASHES)."\n",''],'valid unresolved');
$base=json_decode(file_get_contents($fixture),true,512,JSON_THROW_ON_ERROR);
$bad=['malformed'=>'{','duplicate JSON key'=>str_replace('"version": 1','"version": 0, "version": 1',file_get_contents($fixture)), 'escaped duplicate JSON key'=>str_replace('"version": 1','"vers\\u0069on": 0, "version": 1',file_get_contents($fixture))];
foreach(['unknown','usuario','users','author','password','PIN','payroll','jornada','calendar','calendarwrite'] as $name){$x=$base;$x['families'][$name]=[];$bad['family '.$name]=json_encode($x);}
foreach(['author','user','password','PIN','payroll','calendarwrite','dni'] as $name){$x=$base;$x['families']['infante'][0][$name]='PRIVATE';$bad['field '.$name]=json_encode($x);}
foreach(array_keys($base['families']) as $family){$x=$base;$x['families'][$family][]=$x['families'][$family][0];$bad['duplicate '.$family]=json_encode($x);}
foreach([['infante','tutor'],['matricula','infant'],['matricula','room'],['asignacion_sala_turno','room'],['asignacion_custodia_version','assignment'],['asistencia_infante','enrollment'],['asistencia_infante','assignment']] as [$family,$field]) { foreach(['missing',null] as $value) { $x=$base;$x['families'][$family][0][$field]=$value;$bad["reference $family $field ".($value??'null')]=json_encode($x); } }
foreach(['staff','actor'] as $field){foreach([null,'missing','PRIVATE'] as $value){$x=$base;if($value===null)unset($x['families']['asignacion_sala_turno'][0][$field]);else $x['families']['asignacion_sala_turno'][0][$field]=$value;$bad["assignment $field ".($value??'absent')]=json_encode($x);}}
foreach(['2026-08-31','2027-04-01','2026-02-30','2026-09-05','2026-10-12','2026-12-07','2027-03-25','2027-01-04','2026-12-21','2026-12-31','2027-02-26'] as $date){$x=$base;$x['families']['asignacion_sala_turno'][0]['date']=$date;$x['families']['asistencia_infante'][0]['date']=$date;$bad['date '.$date]=json_encode($x);}
foreach(['07:59','12:00','08:00:00','PRIVATE'] as $time){$x=$base;$x['families']['asistencia_infante'][0]['time']=$time;$bad['time '.$time]=json_encode($x);}
foreach(['Baja','presente','PRIVATE'] as $status){$x=$base;$x['families']['asistencia_infante'][0]['status']=$status;$bad['status '.$status]=json_encode($x);}
$x=$base;$x['families']['asignacion_custodia_version']=[];$bad['missing custody']=json_encode($x);
$x=$base;$x['families']['asignacion_custodia_version'][]=['key'=>'other','assignment'=>'assignment1','actor'=>'FUTURE_AUTHENTICATED_ACTOR'];$bad['duplicate custody reference']=json_encode($x);
$x=$base;$x['families']['asignacion_sala_turno'][]=['key'=>'other','room'=>'room1','date'=>'2026-09-01','staff'=>'EXTERNAL_EXISTING_STAFF','actor'=>'FUTURE_AUTHENTICATED_ACTOR'];$bad['duplicate room date']=json_encode($x);
$x=$base;$x['families']['asistencia_infante'][]=['key'=>'other','enrollment'=>'enrollment1','assignment'=>'assignment1','date'=>'2026-09-01','status'=>'Presente','time'=>'08:00'];$bad['duplicate enrollment date']=json_encode($x);
$tmp=tempnam(sys_get_temp_dir(),'child-plan-');
try {
    foreach($bad as $name=>$json) { file_put_contents($tmp,$json); $hash=hash_file('sha256',$tmp); checkResult(runCli(['--dry-run','--manifest='.$tmp]),[2,'',"invalid_manifest\n"],$name); checkResult([hash_file('sha256',$tmp)],[$hash],$name.' unchanged'); }
    foreach([['--apply'],['--dry-run','--apply'],['--help','--dry-run'],['--dry-run','--bogus']] as $args){$hash=hash_file('sha256',$tmp);checkResult(runCli([...$args,'--manifest='.$tmp]),[2,'',"invalid_options\n"],'options');checkResult([hash_file('sha256',$tmp)],[$hash],'options unchanged');}
    checkResult(runCli(['--dry-run','--bogus','--manifest='.$tmp.'.nonexistent']),[2,'',"invalid_options\n"],'options before missing input');
    foreach(['2026-09-01','2026-12-18','2027-03-01','2027-03-31'] as $date){$x=$base;$x['families']['asignacion_sala_turno'][0]['date']=$date;$x['families']['asistencia_infante'][0]['date']=$date;file_put_contents($tmp,json_encode($x));$expected=$plan;$expected['date_bounds']=['first'=>$date,'last'=>$date];checkResult(runCli(['--dry-run','--manifest='.$tmp]),[0,json_encode($expected,JSON_UNESCAPED_SLASHES)."\n",''],'valid date '.$date);}
} finally { unlink($tmp); }
echo "OK $n assertions\n";
