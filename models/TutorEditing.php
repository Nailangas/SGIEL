<?php
declare(strict_types=1);

final class TutorEditing
{
    private const FIELDS = ['dni', 'nombre', 'apellido', 'parentesco', 'telefono_whatsapp', 'domicilio_barrio'];

    public function __construct(private PDO $db) {}

    public function find(int $id): ?array
    {
        $cols = 'id_tutor, dni, nombre, apellido, parentesco, telefono_whatsapp, domicilio_barrio'
            . (TutorRegistry::hasEmailColumn($this->db) ? ', email' : '');
        $query = $this->db->prepare("SELECT $cols FROM tutor_responsable WHERE id_tutor = ?");
        $query->execute([$id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function save(int $id, array $input, int $userId): void
    {
        $values = TutorRegistry::validate($input);
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('UPDATE tutor_responsable SET dni = dni WHERE id_tutor = ?');
            $lock->execute([$id]);
            $before = $this->find($id);
            if (!$before) throw new OutOfBoundsException();
            $hasEmail = array_key_exists('email', $before);
            $fields = self::FIELDS;
            if ($hasEmail && array_key_exists('email', $values)) {
                $fields[] = 'email';
            }
            $changes = [];
            foreach ($fields as $field) {
                $beforeVal = $before[$field] ?? null;
                $afterVal = $values[$field] ?? null;
                if ($beforeVal !== $afterVal) $changes[$field] = ['before' => $beforeVal, 'after' => $afterVal];
            }
            if ($changes) {
                $set = implode(', ', array_map(static fn(string $f): string => "$f=?", $fields));
                $update = $this->db->prepare("UPDATE tutor_responsable SET $set WHERE id_tutor=?");
                $update->execute([...array_map(static fn($field) => $values[$field] ?? null, $fields), $id]);
                $audit = $this->db->prepare('INSERT INTO log_auditoria(id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES(?,?,?,?,?,?)');
                $audit->execute([$userId, 'Modificar Tutor', 'tutor_responsable', $id, json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($error instanceof PDOException && (($error->errorInfo[1] ?? null) === 1062
                || str_contains($error->getMessage(), 'UNIQUE constraint failed: tutor_responsable.dni'))) {
                throw new DomainException('Duplicate DNI');
            }
            throw $error;
        }
    }
}
