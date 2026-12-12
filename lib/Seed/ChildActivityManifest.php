<?php
declare(strict_types=1);
require_once __DIR__.'/ChildActivityDatePolicy.php';

/** Offline planning representation, deliberately not a database row or import contract. */
final class ChildActivityManifest
{
    private const SHAPES=[
        'tutor_responsable'=>['key','label'], 'infante'=>['key','label','tutor'],
        'espacio_formativo'=>['key','label'], 'matricula'=>['key','infant','room'],
        'asignacion_sala_turno'=>['key','room','date','staff','actor'],
        'asignacion_custodia_version'=>['key','assignment','actor'],
        'asistencia_infante'=>['key','enrollment','assignment','date','status','time'],
    ];
    private static function requireRule(bool $ok): void { if (!$ok) throw new InvalidArgumentException('invalid_manifest'); }
    private static function exact(array $value,array $keys): void { $actual=array_keys($value); sort($actual); sort($keys); self::requireRule($actual===$keys); }
    private static function date(mixed $value): bool {
        if (!is_string($value)) return false;
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
        if (!$d || $d->format('Y-m-d')!==$value || $value<'2026-09-01' || $value>'2027-03-31' || !ChildActivityDatePolicy::schoolWindow($value,'2026-12-21','2027-03-01') || (int)$d->format('N')>5) return false;
        // Known holiday and explicitly pending dates from the bounded scenario; official validation remains open.
        return !ChildActivityDatePolicy::localPending($value) && !in_array($value,['2026-10-12','2026-11-23','2026-12-07','2026-12-08','2026-12-25','2027-01-01','2027-02-08','2027-02-09','2027-03-24','2027-03-25','2027-03-26'],true);
    }
    /** json_decode silently overwrites duplicate object members, including escaped names. */
    private static function rejectDuplicateMembers(string $json): void {
        $offset=0; $length=strlen($json);
        $whitespace=static function() use ($json,$length,&$offset): void { while ($offset<$length && str_contains(" \t\r\n",$json[$offset])) ++$offset; };
        $string=static function() use ($json,$length,&$offset): string {
            $start=$offset++;
            while ($offset<$length) {
                if ($json[$offset]==='\\') { $offset+=2; continue; }
                if ($json[$offset++]==='"') return json_decode(substr($json,$start,$offset-$start),true,64,JSON_THROW_ON_ERROR);
            }
            throw new InvalidArgumentException('invalid_manifest');
        };
        $value=null;
        $value=static function() use ($json,$length,&$offset,$whitespace,$string,&$value): void {
            $whitespace(); $char=$json[$offset];
            if ($char==='"') { $string(); return; }
            if ($char==='{' || $char==='[') {
                $object=$char==='{'; $end=$object?'}':']'; ++$offset; $whitespace(); $seen=[];
                if ($json[$offset]===$end) { ++$offset; return; }
                while (true) {
                    if ($object) { $whitespace(); $key=$string(); self::requireRule(!isset($seen[$key])); $seen[$key]=true; $whitespace(); ++$offset; }
                    $value(); $whitespace();
                    if ($json[$offset++]===$end) return;
                }
            }
            while ($offset<$length && !str_contains(" \t\r\n,}]",$json[$offset])) ++$offset;
        };
        $value();
    }
    public static function plan(string $json): array {
        try {
            $data=json_decode($json,true,64,JSON_THROW_ON_ERROR); self::rejectDuplicateMembers($json); self::requireRule(is_array($data));
            self::exact($data,['version','families']); self::requireRule($data['version']===1 && is_array($data['families']));
            self::exact($data['families'],array_keys(self::SHAPES)); $index=[]; $counts=[];
            foreach(self::SHAPES as $family=>$fields) {
                $rows=$data['families'][$family]; self::requireRule(is_array($rows) && array_is_list($rows) && count($rows)<=1000);
                $index[$family]=[]; $counts[$family]=count($rows);
                foreach($rows as $row) {
                    self::requireRule(is_array($row)); self::exact($row,$fields);
                    self::requireRule(is_string($row['key']) && preg_match('/^[a-z][a-z0-9_]{0,39}$/D',$row['key'])===1 && !isset($index[$family][$row['key']]));
                    if (isset($row['label'])) self::requireRule(is_string($row['label']) && preg_match('/^FICTICIO [A-Z0-9 ]{1,60}$/D',$row['label'])===1);
                    $index[$family][$row['key']]=$row;
                }
            }
            $ref=static function(array $r,string $field,string $family) use (&$index): void { self::requireRule(is_string($r[$field]) && isset($index[$family][$r[$field]])); };
            foreach($index['infante'] as $r) $ref($r,'tutor','tutor_responsable');
            foreach($index['matricula'] as $r) { $ref($r,'infant','infante'); $ref($r,'room','espacio_formativo'); }
            $dates=[]; $seen=[];
            foreach($index['asignacion_sala_turno'] as $r) {
                $ref($r,'room','espacio_formativo'); self::requireRule(self::date($r['date']) && $r['staff']==='EXTERNAL_EXISTING_STAFF' && $r['actor']==='FUTURE_AUTHENTICATED_ACTOR');
                $key=$r['room'].'/'.$r['date']; self::requireRule(!isset($seen[$key])); $seen[$key]=true; $dates[]=$r['date'];
            }
            $custody=[];
            foreach($index['asignacion_custodia_version'] as $r) { $ref($r,'assignment','asignacion_sala_turno'); self::requireRule($r['actor']==='FUTURE_AUTHENTICATED_ACTOR' && !isset($custody[$r['assignment']])); $custody[$r['assignment']]=true; }
            self::requireRule(count($custody)===count($index['asignacion_sala_turno']));
            $seen=[];
            foreach($index['asistencia_infante'] as $r) {
                $ref($r,'enrollment','matricula'); $ref($r,'assignment','asignacion_sala_turno');
                $assignment=$index['asignacion_sala_turno'][$r['assignment']]; $enrollment=$index['matricula'][$r['enrollment']];
                self::requireRule(self::date($r['date']) && $r['date']===$assignment['date'] && $assignment['room']===$enrollment['room'] && in_array($r['status'],['Presente','Ausente','Justificado'],true) && $r['time']==='08:00');
                $key=$r['enrollment'].'/'.$r['date']; self::requireRule(!isset($seen[$key])); $seen[$key]=true;
            }
            sort($dates); return ['status'=>'BLOCKED','apply'=>'not_applied','families'=>$counts,'date_bounds'=>['first'=>$dates[0]??null,'last'=>$dates[count($dates)-1]??null], 'hours'=>['start'=>'08:00','end'=>'12:00'],'unresolved_references'=>['existing_staff'=>$counts['asignacion_sala_turno'],'authenticated_actor'=>$counts['asignacion_sala_turno']]];
        } catch (Throwable $e) { throw new InvalidArgumentException('invalid_manifest',0,$e); }
    }
}
