<?php
declare(strict_types=1);

/** Offline proposal only; no occupancy, eligibility or operational approval is inferred. */
final class PhysicalSpacePlan
{
    /** Returns the supplied records unchanged alongside deterministic diagnostic gaps. */
    public static function plan(array $logicalInventory, array $physicalCatalog, array $allocations): array
    {
        $diagnostics=[];
        $logicalIds=[];
        foreach ($logicalInventory as $record) $logicalIds[]=$record['id'] ?? null;
        $physicalIds=[];
        foreach ($physicalCatalog as $index=>$room) {
            $id=$room['id'] ?? null;
            if (in_array($id,$physicalIds,true)) $diagnostics[]=['code'=>'duplicate_physical_id','physical_index'=>$index];
            $physicalIds[]=$id;
        }
        $valid=[];
        $mapped=[];
        foreach ($allocations as $index=>$allocation) {
            $logical=$allocation['logical_id'] ?? null;
            $physical=$allocation['physical_id'] ?? null;
            $knownLogical=in_array($logical,$logicalIds,true);
            $knownPhysical=in_array($physical,$physicalIds,true);
            if (!$knownLogical) $diagnostics[]=['code'=>'unknown_logical_id','allocation'=>$index];
            if (!$knownPhysical) $diagnostics[]=['code'=>'unknown_physical_id','allocation'=>$index];
            if ($knownLogical && $knownPhysical) $mapped[]=$logical;
            if (!isset($allocation['date'],$allocation['start'],$allocation['end'])) {
                $diagnostics[]=['code'=>'missing_interval','allocation'=>$index];
                continue;
            }
            $date=$allocation['date']; $start=$allocation['start']; $end=$allocation['end'];
            $dateValid=is_string($date) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$date,$m)===1 && checkdate((int)$m[2],(int)$m[3],(int)$m[1]);
            $timesValid=is_string($start) && is_string($end) && preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$start)===1 && preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$end)===1;
            if (!$dateValid) $diagnostics[]=['code'=>'invalid_date','allocation'=>$index];
            if (!$timesValid) $diagnostics[]=['code'=>'invalid_time','allocation'=>$index];
            if ($timesValid && $start >= $end) $diagnostics[]=['code'=>'invalid_interval','allocation'=>$index];
            if ($dateValid && $timesValid && $start < $end && $knownPhysical) $valid[]=['index'=>$index,'physical'=>$physical,'date'=>$date,'start'=>$start,'end'=>$end];
        }
        foreach ($valid as $i=>$a) foreach ($valid as $j=>$b) {
            if ($j>$i && $a['physical']===$b['physical'] && $a['date']===$b['date'] && $a['start']<$b['end'] && $b['start']<$a['end']) {
                $diagnostics[]=['code'=>'overlap','allocations'=>[$a['index'],$b['index']]];
            }
        }
        foreach ($logicalInventory as $index=>$record) {
            if (!in_array($record['id'] ?? null,$mapped,true)) $diagnostics[]=['code'=>'unmapped_logical','logical_index'=>$index];
        }
        $diagnostics[]=['code'=>'unknown_physical_occupancy'];
        $diagnostics[]=['code'=>'unknown_physical_capacity'];
        return ['proposal'=>true,'ready_to_apply'=>false,'logical_inventory'=>$logicalInventory,'physical_catalog'=>$physicalCatalog,'allocations'=>$allocations,'diagnostics'=>$diagnostics];
    }
}
