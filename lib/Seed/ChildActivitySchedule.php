<?php
declare(strict_types=1);

/** Pure preview of persisted child-activity calendar entries; never creates sessions. */
final class ChildActivitySchedule
{
    private static function dateValid(mixed $value): bool
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) || $value < '1000-01-01') return false;
        $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    public static function preview(array $rows, string $from, string $to): array
    {
        if (!self::dateValid($from) || !self::dateValid($to) || $from > $to || !array_is_list($rows)) throw new InvalidArgumentException('invalid_calendar');
        $result=[]; $seen=[]; $ids=[];
        foreach ($rows as $row) {
            if (!is_array($row) || !self::dateValid($row['activity_date'] ?? null)
                || !in_array($row['activity'] ?? null,['school','daycare','workshop'],true)
                || !in_array($row['status'] ?? null,['open','closed','pending'],true)
                || !is_string($row['label'] ?? null) || trim($row['label']) === '' || strlen($row['label']) > 150
                || !is_string($row['source'] ?? null) || trim($row['source']) === '' || strlen($row['source']) > 150
                || !in_array($row['provisional'] ?? null,[0,1,'0','1'],true)) throw new InvalidArgumentException('invalid_calendar');
            foreach (['id','revision'] as $field) {
                $value=$row[$field] ?? null;
                if (!(is_int($value) && $value > 0) && !(is_string($value) && preg_match('/^[1-9][0-9]*$/D',$value) && (string)(int)$value === $value)) throw new InvalidArgumentException('invalid_calendar');
            }
            $start=$row['start_time'] ?? null; $end=$row['end_time'] ?? null;
            $validTime=static fn($time) => is_string($time) && preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::00)?$/D',$time);
            if (($start !== null && !$validTime($start)) || ($end !== null && !$validTime($end))
                || (($start === null) !== ($end === null))
                || ($row['status'] === 'open' && $start === null)) throw new InvalidArgumentException('invalid_calendar');
            if ($start !== null) {
                $start=substr($start,0,5); $end=substr($end,0,5);
                if ($start >= $end) throw new InvalidArgumentException('invalid_calendar');
            }
            $key=$row['activity_date'].'|'.$row['activity']; $id=(int)$row['id'];
            if (isset($seen[$key]) || isset($ids[$id])) throw new InvalidArgumentException('invalid_calendar');
            $seen[$key]=true; $ids[$id]=true;
            if ($row['status'] === 'open' && $row['activity_date'] >= $from && $row['activity_date'] <= $to) {
                $result[]=['date'=>$row['activity_date'],'activity'=>$row['activity'],'start'=>$start,'end'=>$end,
                    'provisional'=>(bool)$row['provisional'],'source'=>$row['source'],'source_id'=>$id,'source_revision'=>(int)$row['revision']];
            }
        }
        usort($result,static fn($a,$b) => [$a['date'],$a['activity']] <=> [$b['date'],$b['activity']]);
        return $result;
    }
}
