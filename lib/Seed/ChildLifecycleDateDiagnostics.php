<?php
declare(strict_types=1);

/**
 * Offline diagnostics for synthetic rows; never reads or writes external state.
 * diagnose($children, $enrollments, $attendance) accepts lists of associative rows:
 * child: id, birth_date, admission_date; enrollment: id, child_id, enrollment_date;
 * attendance: id, child_id, enrollment_id, attendance_date. IDs must be nonempty
 * strings or integers, unique within each list; references match strictly.
 * Dates must be real YYYY-MM-DD strings. Findings contain the original related
 * rows in three independent named categories, with no distinct-record total.
 * gaps contain row_type, original row, field and reason (missing, invalid,
 * unmatched, ambiguous or mismatched). Input order determines output order.
 * Missing/invalid dates or references prevent only the affected comparisons.
 */
final class ChildLifecycleDateDiagnostics
{
    public static function diagnose(array $children, array $enrollments, array $attendance): array
    {
        $out=['birth_after_admission'=>[], 'attendance_before_admission'=>[], 'attendance_before_enrollment'=>[], 'gaps'=>[]];
        $validId=static fn($v): bool => is_int($v) || (is_string($v) && $v!=='');
        $gap=static function (string $type, array $row, string $field, string $reason) use (&$out): void {
            $out['gaps'][]=['row_type'=>$type,'row'=>$row,'field'=>$field,'reason'=>$reason];
        };
        $date=static function (string $type, array $row, string $field) use ($gap): ?string {
            if (!array_key_exists($field,$row)) { $gap($type,$row,$field,'missing'); return null; }
            $v=$row[$field];
            if (!is_string($v) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$v)
                || !checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4))) {
                $gap($type,$row,$field,'invalid'); return null;
            }
            return $v;
        };
        $reference=static function (string $type, array $row, string $field, array $targets) use ($gap,$validId): ?array {
            if (!array_key_exists($field,$row)) { $gap($type,$row,$field,'missing'); return null; }
            if (!$validId($row[$field])) { $gap($type,$row,$field,'invalid'); return null; }
            $matches=array_values(array_filter($targets,static fn($target): bool => isset($target['id']) && $target['id']===$row[$field]));
            if (count($matches)!==1) { $gap($type,$row,$field,$matches ? 'ambiguous' : 'unmatched'); return null; }
            return $matches[0];
        };
        foreach (['child'=>$children,'enrollment'=>$enrollments,'attendance'=>$attendance] as $type=>$rows) {
            foreach ($rows as $row) {
                if (!array_key_exists('id',$row)) $gap($type,$row,'id','missing');
                elseif (!$validId($row['id'])) $gap($type,$row,'id','invalid');
                elseif (count(array_filter($rows,static fn($r): bool => isset($r['id']) && $r['id']===$row['id']))>1) $gap($type,$row,'id','ambiguous');
            }
        }
        foreach ($children as $child) {
            $birth=$date('child',$child,'birth_date'); $admission=$date('child',$child,'admission_date');
            if ($birth!==null && $admission!==null && $birth>$admission) $out['birth_after_admission'][]=['child'=>$child];
        }
        foreach ($enrollments as $enrollment) {
            $date('enrollment',$enrollment,'enrollment_date');
            $reference('enrollment',$enrollment,'child_id',$children);
        }
        foreach ($attendance as $row) {
            $day=$date('attendance',$row,'attendance_date');
            $child=$reference('attendance',$row,'child_id',$children);
            $enrollment=$reference('attendance',$row,'enrollment_id',$enrollments);
            // Related dates have already been diagnosed on their own rows.
            if ($day!==null && $child!==null && self::validDate($child['admission_date']??null) && $day<$child['admission_date']) {
                $out['attendance_before_admission'][]=['attendance'=>$row,'child'=>$child];
            }
            if ($enrollment!==null && (!isset($enrollment['child_id']) || !isset($row['child_id']) || $enrollment['child_id']!==$row['child_id'])) {
                $gap('attendance',$row,'enrollment_id','mismatched'); $enrollment=null;
            }
            if ($day!==null && $child!==null && $enrollment!==null && self::validDate($enrollment['enrollment_date']??null) && $day<$enrollment['enrollment_date']) {
                $out['attendance_before_enrollment'][]=['attendance'=>$row,'enrollment'=>$enrollment];
            }
        }
        return $out;
    }

    private static function validDate(mixed $value): bool
    {
        return is_string($value) && (bool)preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$value)
            && checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4));
    }
}
