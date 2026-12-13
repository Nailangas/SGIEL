<?php
declare(strict_types=1);
$cli=__DIR__.'/../bin/diagnose-child-lifecycle.php';
$dir=sys_get_temp_dir().'/lifecycle-'.bin2hex(random_bytes(8)); mkdir($dir);
$files=[]; $count=0;
try {
    $run=static function(array $args) use ($cli): array {
        $p=proc_open(array_merge([PHP_BINARY,$cli],$args),[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        fclose($pipes[0]); $out=stream_get_contents($pipes[1]); fclose($pipes[1]);
        $err=stream_get_contents($pipes[2]); fclose($pipes[2]); return [proc_close($p),$out,$err];
    };
    $check=static function(array $args,array $expected,string $name) use ($run,&$count): void {
        $actual=$run($args); ++$count; if ($actual!==$expected) throw new RuntimeException($name.' '.var_export($actual,true));
    };
    $help="Child lifecycle date diagnostics only; no mutation, database access or inferred corrections.\nUsage: php bin/diagnose-child-lifecycle.php --input=PATH | --help\nInput: local regular JSON file, at most 1048576 bytes; exactly children, enrollments, attendance arrays of objects.\nChild: id, birth_date, admission_date; enrollment: id, child_id, enrollment_date; attendance: id, child_id, enrollment_id, attendance_date.\nExample: {\"children\":[],\"enrollments\":[],\"attendance\":[]}\nDates: YYYY-MM-DD; IDs: nonempty strings or integers. Missing or invalid values are diagnostic gaps.\nExit: 0 diagnostic completed (including findings); 2 invalid invocation or input.\n";
    $check(['--help'],[0,$help,''],'help');
    $invalid=[2,'',"Invalid invocation. Use --help.\n"];
    foreach ([[],['--dry-run'],['--apply'],['--help','--input=x'],['--input=x','--input=y'],['--input=']] as $a) $check($a,$invalid,'invocation');
    $bad=[2,'',"Invalid input file or JSON structure.\n"];
    $check(['--input=php://stdin'],$bad,'wrapper'); $check(['--input='.$dir.'/missing'],$bad,'missing');
    $file=$dir.'/input.json'; $files[]=$file;
    $try=static function(string $data,array $expected,string $name) use ($file,$check): void {
        file_put_contents($file,$data); $hash=hash_file('sha256',$file);
        $check(['--input='.$file],$expected,$name);
        if (hash_file('sha256',$file)!==$hash) throw new RuntimeException('input mutated');
    };
    foreach (['{','{}','{"children":[],"enrollments":[],"attendance":[],"x":[]}','{"children":{},"enrollments":[],"attendance":[]}','{"children":[[]],"enrollments":[],"attendance":[]}','{"children":[1],"enrollments":[],"attendance":[]}',str_repeat(' ',1048577)] as $json) $try($json,$bad,'invalid structure');
    $empty=['birth_after_admission'=>[],'attendance_before_admission'=>[],'attendance_before_enrollment'=>[],'gaps'=>[]];
    $child=['id'=>1,'birth_date'=>'2024-01-01','admission_date'=>'2024-01-01'];
    $enrollment=['id'=>2,'child_id'=>1,'enrollment_date'=>'2024-01-01'];
    $attendance=['id'=>3,'child_id'=>1,'enrollment_id'=>2,'attendance_date'=>'2024-01-01'];
    $input=['children'=>[$child],'enrollments'=>[$enrollment],'attendance'=>[$attendance]];
    $encode=static fn($v)=>json_encode($v,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)."\n";
    $try($encode($input),[0,$encode($empty),''],'equal');
    $child['birth_date']='2024-01-03'; $child['admission_date']='2024-01-02'; $enrollment['enrollment_date']='2024-01-03';
    $missing=['id'=>4]; $input=['children'=>[$child,$missing],'enrollments'=>[$enrollment],'attendance'=>[$attendance]];
    $expected=['birth_after_admission'=>[['child'=>$child]],'attendance_before_admission'=>[['attendance'=>$attendance,'child'=>$child]],'attendance_before_enrollment'=>[['attendance'=>$attendance,'enrollment'=>$enrollment]],'gaps'=>[['row_type'=>'child','row'=>$missing,'field'=>'birth_date','reason'=>'missing'],['row_type'=>'child','row'=>$missing,'field'=>'admission_date','reason'=>'missing']]];
    $try($encode($input),[0,$encode($expected),''],'findings and gaps');
    $attendance['child_id']='unknown'; $attendance['enrollment_id']='unknown';
    $input=['children'=>[],'enrollments'=>[],'attendance'=>[$attendance]];
    $expected=$empty; $expected['gaps']=[['row_type'=>'attendance','row'=>$attendance,'field'=>'child_id','reason'=>'unmatched'],['row_type'=>'attendance','row'=>$attendance,'field'=>'enrollment_id','reason'=>'unmatched']];
    $try($encode($input),[0,$encode($expected),''],'unmatched references');
    $hash=hash_file('sha256',$file); $check(['--input='.$file,'--apply'],$invalid,'rejected existing input');
    if (hash_file('sha256',$file)!==$hash) throw new RuntimeException('rejected input mutated');
    echo "OK $count assertions\n";
} finally { foreach ($files as $f) if (is_file($f)) unlink($f); rmdir($dir); }
