<?php
declare(strict_types=1);
require_once __DIR__.'/Usuario.php';
require_once __DIR__.'/LogAuditoria.php';

final class ChildActivityCalendar
{
    public function __construct(private PDO $db) {}

    private static function dateValid(mixed $date): bool
    {
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) return false;
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date && $date >= '1000-01-01';
    }
    private static function validate(array $row): array
    {
        if (!self::dateValid($row['date'] ?? null) || !in_array($row['activity'] ?? null, ['school','daycare','workshop'], true)
            || !in_array($row['status'] ?? null, ['open','closed','pending'], true)
            || !is_string($row['label'] ?? null) || trim($row['label']) === '' || strlen($row['label']) > 150
            || !is_string($row['source'] ?? null) || trim($row['source']) === '' || strlen($row['source']) > 150
            || !is_bool($row['provisional'] ?? null)) throw new InvalidArgumentException('invalid_input');
        $start=$row['start'] ?? null; $end=$row['end'] ?? null;
        $validTime=static fn($t) => is_string($t) && preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $t);
        if (($start !== null && !$validTime($start)) || ($end !== null && !$validTime($end))
            || (($start === null) !== ($end === null)) || ($start !== null && $start >= $end)
            || ($row['status'] === 'open' && $start === null)) throw new InvalidArgumentException('invalid_input');
        return [$row['date'],$row['activity'],$row['status'],$row['label'],$row['source'],(int)$row['provisional'],$start,$end];
    }
    public function list(string $from, string $to): array
    {
        if (!self::dateValid($from) || !self::dateValid($to) || $from > $to) throw new InvalidArgumentException('invalid_input');
        $q=$this->db->prepare('SELECT * FROM child_activity_calendar WHERE activity_date BETWEEN ? AND ? ORDER BY activity_date,activity');
        $q->execute([$from,$to]); return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    private function write(int $actor, callable $operation): mixed
    {
        if ($this->db->inTransaction()) throw new DomainException('transaction_active');
        $this->db->beginTransaction();
        try {
            $lock=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql' ? ' FOR UPDATE' : '';
            $q=$this->db->prepare('SELECT id_usuario FROM usuario WHERE id_usuario=?'.$lock); $q->execute([$actor]); $q->fetchAll();
            $user=(new Usuario($this->db))->byId($actor);
            if (!$user || (int)$user['activo'] !== 1 || $user['role'] !== 'SuperAdmin') throw new DomainException('forbidden');
            $result=$operation(); $this->db->commit(); return $result;
        } catch (Throwable $e) {
            /** @phpstan-ignore if.alwaysFalse */
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
    public function create(int $actor, array $row): int
    {
        $values=self::validate($row);
        return $this->write($actor, function () use ($actor,$values): int {
            $q=$this->db->prepare('SELECT id FROM child_activity_calendar WHERE activity_date=? AND activity=?');
            $q->execute([$values[0],$values[1]]); if ($q->fetchColumn() !== false) throw new DomainException('already_exists');
            try {
                $q=$this->db->prepare('INSERT INTO child_activity_calendar(activity_date,activity,status,label,source,provisional,start_time,end_time,revision,created_by,updated_by) VALUES(?,?,?,?,?,?,?,?,1,?,?)');
                $q->execute([...$values,$actor,$actor]);
            } catch (PDOException $e) {
                if (in_array((string)$e->getCode(), ['23000','23505'], true)) throw new DomainException('already_exists',0,$e);
                throw $e;
            }
            $id=(int)$this->db->lastInsertId();
            (new LogAuditoria($this->db))->record($actor,'Crear','child_activity_calendar',$id,json_encode(['after'=>$values],JSON_THROW_ON_ERROR));
            return $id;
        });
    }
    public function update(int $actor, int $id, int $revision, array $row): void
    {
        $values=self::validate($row);
        $this->write($actor, function () use ($actor,$id,$revision,$values): void {
            $lock=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql' ? ' FOR UPDATE' : '';
            $q=$this->db->prepare('SELECT * FROM child_activity_calendar WHERE id=?'.$lock); $q->execute([$id]); $before=$q->fetch(PDO::FETCH_ASSOC);
            if (!$before || (int)$before['revision'] !== $revision) throw new DomainException('conflict');
            $q=$this->db->prepare('SELECT id FROM child_activity_calendar WHERE activity_date=? AND activity=? AND id<>?');
            $q->execute([$values[0],$values[1],$id]); if ($q->fetchColumn() !== false) throw new DomainException('already_exists');
            try {
                $q=$this->db->prepare('UPDATE child_activity_calendar SET activity_date=?,activity=?,status=?,label=?,source=?,provisional=?,start_time=?,end_time=?,revision=revision+1,updated_by=?,updated_at=CURRENT_TIMESTAMP WHERE id=? AND revision=?');
                $q->execute([...$values,$actor,$id,$revision]);
            } catch (PDOException $e) {
                if (in_array((string)$e->getCode(), ['23000','23505'], true)) throw new DomainException('already_exists',0,$e);
                throw $e;
            }
            if ($q->rowCount() !== 1) throw new DomainException('conflict');
            (new LogAuditoria($this->db))->record($actor,'Modificar','child_activity_calendar',$id,json_encode(['before'=>$before,'after'=>$values],JSON_THROW_ON_ERROR));
        });
    }
}
