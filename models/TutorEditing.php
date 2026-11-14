<?php
declare(strict_types=1);

final class TutorEditing
{
    private const FIELDS = ['dni', 'nombre', 'apellido', 'parentesco', 'telefono_whatsapp', 'domicilio_barrio'];

    public function __construct(private PDO $db) {}

    public function find(int $id): ?array
    {
        $query = $this->db->prepare('SELECT id_tutor, dni, nombre, apellido, parentesco, telefono_whatsapp, domicilio_barrio FROM tutor_responsable WHERE id_tutor = ?');
        $query->execute([$id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function save(int $id, array $input, int $userId): void
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('UPDATE tutor_responsable SET dni = dni WHERE id_tutor = ?');
            $lock->execute([$id]);
            $before = $this->find($id);
            if (!$before) throw new OutOfBoundsException();
            $values = TutorRegistry::validate($input);
            $changes = [];
            foreach (self::FIELDS as $field) {
                if ($before[$field] !== $values[$field]) $changes[$field] = ['before' => $before[$field], 'after' => $values[$field]];
            }
            if ($changes) {
                $update = $this->db->prepare('UPDATE tutor_responsable SET dni=?, nombre=?, apellido=?, parentesco=?, telefono_whatsapp=?, domicilio_barrio=? WHERE id_tutor=?');
                $update->execute([...array_map(static fn($field) => $values[$field], self::FIELDS), $id]);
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
