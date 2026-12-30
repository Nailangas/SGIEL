<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/ChildLifecycleDateDiagnostics.php';

$n=0;
function check(bool $ok, string $label): void { global $n; ++$n; if (!$ok) throw new RuntimeException($label); }
$children=[
 ['id'=>'c1','birth_date'=>'2024-02-29','admission_date'=>'2024-03-02','family'=>'scientist'],
 ['id'=>'c2','birth_date'=>'2024-03-02','admission_date'=>'2024-03-01'],
 ['id'=>'c3','birth_date'=>'2024-02-29','admission_date'=>'2024-02-29'],
 ['id'=>'c4','birth_date'=>'2023-02-29','admission_date'=>'2024-01-01'],
 ['id'=>'c5','birth_date'=>42,'admission_date'=>'2024-1-01'],
 ['id'=>'c6','admission_date'=>null],
];
$enrollments=[['id'=>'e1','child_id'=>'c1','enrollment_date'=>'2024-03-03'],['id'=>'e2','child_id'=>'missing','enrollment_date'=>'2024-03-01']];
$attendance=[
 ['id'=>'a1','child_id'=>'c1','enrollment_id'=>'e1','attendance_date'=>'2024-03-01'],
 ['id'=>'a2','child_id'=>'c1','enrollment_id'=>'e1','attendance_date'=>'2024-03-03'],
 ['id'=>'a3','child_id'=>'c1','enrollment_id'=>'e1','attendance_date'=>'2024-03-02'],
 ['id'=>'a4','child_id'=>'c1','enrollment_id'=>'missing','attendance_date'=>'2024-03-04'],
 ['id'=>'a5','child_id'=>'missing','enrollment_id'=>'e1','attendance_date'=>false],
 ['id'=>'a6','child_id'=>'c3','enrollment_id'=>'e1','attendance_date'=>'2024-03-04'],
 ['id'=>'a7','child_id'=>'c1','enrollment_id'=>'e1'],
];
$before=[$children,$enrollments,$attendance];
$result=ChildLifecycleDateDiagnostics::diagnose($children,$enrollments,$attendance);
check([$children,$enrollments,$attendance]===$before,'inputs unchanged');
check($result===ChildLifecycleDateDiagnostics::diagnose($children,$enrollments,$attendance),'deterministic');
check(array_keys($result)===['birth_after_admission','attendance_before_admission','attendance_before_enrollment','gaps'],'independent categories');
check(count($result['birth_after_admission'])===1 && $result['birth_after_admission'][0]['child']===$children[1],'birth order and original row');
check(count($result['attendance_before_admission'])===1 && $result['attendance_before_admission'][0]['attendance']===$attendance[0] && $result['attendance_before_admission'][0]['child']===$children[0],'admission order and values');
check(count($result['attendance_before_enrollment'])===2 && $result['attendance_before_enrollment'][0]['attendance']===$attendance[0] && $result['attendance_before_enrollment'][1]['attendance']===$attendance[2],'overlap independently reported');
$gaps=$result['gaps'];
foreach ([['child','c4','birth_date'],['child','c5','birth_date'],['child','c5','admission_date'],['child','c6','birth_date'],['child','c6','admission_date'],['enrollment','e2','child_id'],['attendance','a4','enrollment_id'],['attendance','a5','child_id'],['attendance','a5','attendance_date'],['attendance','a6','enrollment_id'],['attendance','a7','attendance_date']] as [$type,$id,$field]) {
 check(count(array_filter($gaps,fn($g)=>$g['row_type']===$type && ($g['row']['id']??null)===$id && $g['field']===$field))===1,"gap $id $field");
}
check(ChildLifecycleDateDiagnostics::diagnose([['id'=>1,'birth_date'=>'2024-02-29','admission_date'=>'2024-02-29']],[['id'=>2,'child_id'=>1,'enrollment_date'=>'2024-02-29']],[['id'=>3,'child_id'=>1,'enrollment_id'=>2,'attendance_date'=>'2024-02-29']])===['birth_after_admission'=>[],'attendance_before_admission'=>[],'attendance_before_enrollment'=>[],'gaps'=>[]],'equal dates valid');
echo "OK $n assertions\n";
