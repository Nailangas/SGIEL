<?php
declare(strict_types=1);

final class PersonnelPinReset
{
    public function __construct(private PDO $db) {}

    public function find(int $id): ?array
    {
        $query = $this->db->prepare('SELECT id_voluntario, nombre, apellido, activo FROM personal_voluntario WHERE id_voluntario = ?');
        $query->execute([$id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function reset(int $id, int $actor, string $pin): void
    {
        $hash = password_hash($pin, PASSWORD_DEFAULT);
        $this->db->beginTransaction();
        try {
            $update = $this->db->prepare('UPDATE personal_voluntario SET pin_fichaje = ? WHERE id_voluntario = ? AND activo = 1');
            $update->execute([$hash, $id]);
            if ($update->rowCount() !== 1) throw new UnexpectedValueException();
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$actor, 'Regenerar PIN', 'personal_voluntario', $id, 'PIN de fichaje actualizado.', $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
