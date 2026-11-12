<?php
declare(strict_types=1);

final class InfantEditing
{
    private const FIELDS = ['dni', 'nombre', 'apellido', 'fecha_nacimiento', 'escuela_contra_turno', 'id_tutor'];
    public function __construct(private PDO $db) {}

    public function find(int $id): ?array
    {
        $query = $this->db->prepare('SELECT id_infante, dni, nombre, apellido, fecha_nacimiento, escuela_contra_turno, id_tutor FROM infante WHERE id_infante = ?');
        $query->execute([$id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function tutors(): array
    {
        return $this->db->query('SELECT id_tutor, dni, nombre, apellido FROM tutor_responsable ORDER BY apellido, nombre, id_tutor')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function save(int $id, array $input, int $userId): void
    {
        $values = [];
        foreach (self::FIELDS as $field) {
            if (!isset($input[$field]) || !is_string($input[$field]) || preg_match('/[\x00-\x1F\x7F]/', $input[$field])) throw new InvalidArgumentException();
            $values[$field] = trim($input[$field]);
        }
        if (!preg_match('/^[0-9]{1,15}$/D', $values['dni']) || !preg_match('/^[1-9][0-9]{0,9}$/D', $values['id_tutor'])) throw new InvalidArgumentException();
        foreach (['nombre' => 80, 'apellido' => 80] as $field => $max) {
            if ($values[$field] === '' || mb_strlen($values[$field]) > $max) throw new InvalidArgumentException();
        }
        if (mb_strlen($values['escuela_contra_turno']) > 100) throw new InvalidArgumentException();
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $values['fecha_nacimiento']);
        $today = new DateTimeImmutable('today', new DateTimeZone('America/Argentina/Buenos_Aires'));
        if (!$date || $date->format('Y-m-d') !== $values['fecha_nacimiento'] || $date > $today) throw new InvalidArgumentException();
        $values['escuela_contra_turno'] = $values['escuela_contra_turno'] === '' ? null : $values['escuela_contra_turno'];
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('UPDATE infante SET dni = dni WHERE id_infante = ?');
            $lock->execute([$id]);
            $before = $this->find($id);
            if (!$before) throw new OutOfBoundsException();
            $tutor = $this->db->prepare('SELECT id_tutor FROM tutor_responsable WHERE id_tutor = ?');
            $tutor->execute([$values['id_tutor']]);
            if (!$tutor->fetchColumn()) throw new InvalidArgumentException();
            $changes = [];
            foreach (self::FIELDS as $field) {
                if ((string) $before[$field] !== (string) $values[$field]) $changes[$field] = ['before' => $before[$field], 'after' => $values[$field]];
            }
            if ($changes) {
                $update = $this->db->prepare('UPDATE infante SET dni=?, nombre=?, apellido=?, fecha_nacimiento=?, escuela_contra_turno=?, id_tutor=? WHERE id_infante=?');
                $update->execute([...array_values($values), $id]);
                $audit = $this->db->prepare('INSERT INTO log_auditoria(id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES(?,?,?,?,?,?)');
                $audit->execute([$userId, 'Modificar Infante', 'infante', $id, json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($error instanceof PDOException && (($error->errorInfo[1] ?? null) === 1062 || str_contains($error->getMessage(), 'UNIQUE constraint failed: infante.dni'))) throw new DomainException();
            throw $error;
        }
    }
}
