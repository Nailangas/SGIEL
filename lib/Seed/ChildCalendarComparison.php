<?php
declare(strict_types=1);

require_once __DIR__.'/ProvisionalChildCalendar.php';

/** Aggregate comparison only; duplicate keys are counted separately and not classified as matches. */
final class ChildCalendarComparison
{
    public function __construct(private PDO $db) {}

    public function compare(array $expected, bool $details=false): array
    {
        $wanted=[];
        foreach ($expected as $row) {
            $key=json_encode([$row['date'],$row['activity']], JSON_THROW_ON_ERROR);
            if (isset($wanted[$key])) throw new InvalidArgumentException('invalid_expected_calendar');
            $wanted[$key]=$row;
        }
        $actual=[];
        $query=$this->db->query('SELECT activity_date, activity, status, label, source, provisional, start_time, end_time FROM child_activity_calendar');
        if ($query===false) throw new RuntimeException('comparison_failed');
        while ($row=$query->fetch(PDO::FETCH_ASSOC)) {
            $key=json_encode([$row['activity_date'],$row['activity']], JSON_THROW_ON_ERROR);
            $actual[$key][]=$row;
        }
        $counts=['matched'=>0,'differing'=>0,'missing'=>0,'extra'=>0,'duplicate'=>0];
        $fields=array_fill_keys(['status','label','source','provisional','start_time','end_time'],0);
        $categories=['label_source_only'=>0,'operational'=>0];
        $activities=array_fill_keys(['school','daycare','workshop','other'],0);
        $statuses=['open','closed','pending','other'];
        $transitions=array_fill_keys($statuses,array_fill_keys($statuses,0));
        foreach ($actual as $key=>$group) {
            $counts['duplicate']+=count($group)-1;
            if (!isset($wanted[$key])) { ++$counts['extra']; continue; }
            if (count($group)>1) continue;
            $row=$group[0]; $expectedRow=$wanted[$key];
            $differences=[
                'status'=>$row['status']!==$expectedRow['status'],
                'label'=>$row['label']!==$expectedRow['label'],
                'source'=>$row['source']!==$expectedRow['source'],
                'provisional'=>self::boolean($row['provisional'])!==self::boolean($expectedRow['provisional']),
                'start_time'=>self::time($row['start_time'])!==self::time($expectedRow['start']),
                'end_time'=>self::time($row['end_time'])!==self::time($expectedRow['end']),
            ];
            $different=in_array(true,$differences,true);
            ++$counts[$different?'differing':'matched'];
            if ($details && $different) {
                foreach ($differences as $field=>$changed) if ($changed) ++$fields[$field];
                $operational=$differences['status'] || $differences['provisional'] || $differences['start_time'] || $differences['end_time'];
                ++$categories[$operational?'operational':'label_source_only'];
                $activity=in_array($expectedRow['activity'],['school','daycare','workshop'],true)?$expectedRow['activity']:'other';
                ++$activities[$activity];
                if ($differences['status']) {
                    $from=in_array($expectedRow['status'],$statuses,true)?$expectedRow['status']:'other';
                    $to=in_array($row['status'],$statuses,true)?$row['status']:'other';
                    ++$transitions[$from][$to];
                }
            }
        }
        foreach ($wanted as $key=>$_) if (!isset($actual[$key])) ++$counts['missing'];
        if ($details) $counts['details']=['fields'=>$fields,'categories'=>$categories,'activities'=>$activities,'status_transitions'=>$transitions];
        return $counts;
    }

    private static function boolean(mixed $value): mixed
    {
        if ($value===true || $value===1 || $value==='1') return true;
        if ($value===false || $value===0 || $value==='0') return false;
        return $value;
    }

    private static function time(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/\A([0-9]{2}:[0-9]{2}):00\z/D', $value, $match)) return $match[1];
        return $value;
    }
}
