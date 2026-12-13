<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/PhysicalSpacePlan.php';

function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
function codes(array $result): array { return array_column($result['diagnostics'], 'code'); }
$logical=[];
for ($i=1;$i<=17;$i++) $logical[]=['id'=>$i,'status'=>$i>15?'inactive':'active','history'=>['original'=>$i],'matriculas'=>99];
$catalog=[];
for ($i=1;$i<=6;$i++) $catalog[]=['id'=>'s'.$i,'name'=>'Sala '.$i,'kind'=>'indoor','usage'=>$i<=4?'usual':'reserve'];
$catalog[]=['id'=>'huerta','name'=>'Huerta','kind'=>'outdoor','usage'=>'proposal'];
$before=serialize([$logical,$catalog]);
$draft=PhysicalSpacePlan::plan($logical,$catalog,[]);
check($draft['logical_inventory']===$logical && $draft['physical_catalog']===$catalog && $draft['allocations']===[], 'inputs retained');
check($draft['proposal']===true && $draft['ready_to_apply']===false, 'draft not live');
check(count($draft['logical_inventory'])===17 && count($draft['physical_catalog'])===7, 'inventory not collapsed');
check(count(array_filter($draft['diagnostics'],fn($d)=>$d['code']==='unmapped_logical'))===17, 'all unmapped');
check(in_array('unknown_physical_occupancy',codes($draft),true) && in_array('unknown_physical_capacity',codes($draft),true), 'unknowns exposed');
check(serialize([$logical,$catalog])===$before, 'input immutable');
$alloc=[
 ['logical_id'=>1,'physical_id'=>'s1','date'=>'2024-02-29','start'=>'09:00','end'=>'12:00'],
 ['logical_id'=>2,'physical_id'=>'s1','date'=>'2024-02-29','start'=>'10:00','end'=>'11:00'],
 ['logical_id'=>3,'physical_id'=>'s1','date'=>'2024-02-29','start'=>'12:00','end'=>'13:00'],
 ['logical_id'=>4,'physical_id'=>'s2','date'=>'2024-02-29','start'=>'10:00','end'=>'11:00'],
 ['logical_id'=>5,'physical_id'=>'s1','date'=>'2024-03-01','start'=>'10:00','end'=>'11:00'],
 ['logical_id'=>6,'physical_id'=>'huerta','date'=>'2024-02-29','start'=>'09:00','end'=>'11:00'],
 ['logical_id'=>7,'physical_id'=>'huerta','date'=>'2024-02-29','start'=>'10:00','end'=>'12:00'],
 ['logical_id'=>999,'physical_id'=>'missing','date'=>'2023-02-29','start'=>'25:00','end'=>'12:00'],
 ['logical_id'=>8,'physical_id'=>'s5','date'=>'2024-02-29','start'=>'12:00','end'=>'12:00'],
 ['logical_id'=>9,'physical_id'=>'s6'],
];
$before=serialize([$logical,$catalog,$alloc]);
$r=PhysicalSpacePlan::plan($logical,$catalog,$alloc);
check($r===PhysicalSpacePlan::plan($logical,$catalog,$alloc), 'deterministic');
check(serialize([$logical,$catalog,$alloc])===$before && $r['allocations']===$alloc, 'allocation immutability');
$c=codes($r);
foreach (['unknown_logical_id','unknown_physical_id','invalid_date','invalid_time','invalid_interval','missing_interval'] as $code) check(in_array($code,$c,true), $code);
$overlaps=array_values(array_filter($r['diagnostics'],fn($d)=>$d['code']==='overlap'));
check(count($overlaps)===2 && $overlaps[0]['allocations']===[0,1] && $overlaps[1]['allocations']===[5,6], 'only actual overlaps');
check(!in_array('invalid_date',codes(PhysicalSpacePlan::plan($logical,$catalog,[$alloc[0]])),true), 'leap date valid');
$dup=$catalog; $dup[]=$catalog[0];
check(in_array('duplicate_physical_id',codes(PhysicalSpacePlan::plan($logical,$dup,[])),true), 'duplicate detected');
check($r['logical_inventory'][16]===$logical[16] && $r['ready_to_apply']===false, 'inactive history preserved');
$simultaneous=[];
for ($i=1;$i<=6;$i++) $simultaneous[]=['logical_id'=>$i,'physical_id'=>'s'.$i,'date'=>'2024-02-29','start'=>'09:00','end'=>'10:00'];
check(!in_array('overlap',codes(PhysicalSpacePlan::plan($logical,$catalog,$simultaneous)),true), 'six rooms including reserve usable simultaneously');
echo "OK physical space plan\n";
