<?php
declare(strict_types=1);

final class PersonnelReactivation
{
    public function __construct(private PDO $db) {}

    public function preview(int $id): ?array
    {
        $q = $this->db->prepare(
            'SELECT p.id_voluntario, p.id_usuario, p.dni, p.nombre, p.apellido, p.funcion_operativa, p.activo, '
            . 'u.username, u.activo AS usuario_activo '
            . 'FROM personal_voluntario p '
            . 'LEFT JOIN usuario u ON u.id_usuario = p.id_usuario '
            . 'WHERE p.id_voluntario = ?'
        );
        $q->execute([$id]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function snapshot(array $row): string
    {
        return hash('sha256', json_encode($row, JSON_THROW_ON_ERROR));
    }

    public function reactivate(int $id, array $input, int $actor): void
    {
        $reason = $this->validateConfirmation($input);
        $this->db->beginTransaction();
        try {
            $this->lockRecord($id);
            $row = $this->preview($id);
            if (!$row) {
                throw new OutOfBoundsException();
            }
            if ((int)$row['activo'] !== 0 || !is_string($input['snapshot'] ?? null) || !hash_equals(self::snapshot($row), $input['snapshot'])) {
                throw new UnexpectedValueException();
            }
            $this->applyActivation($row, $reason, $actor);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function countInactive(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM personal_voluntario WHERE activo = 0')->fetchColumn();
    }

    /**
     * @param list<int> $ids
     */
    public function reactivateBatch(array $ids, array $input, int $actor): int
    {
        $reason = $this->validateConfirmation($input);
        $uniqueIds = array_values(array_unique(array_filter($ids, static fn($v): bool => is_int($v) && $v > 0)));
        if ($uniqueIds === [] || count($uniqueIds) !== count($ids)) {
            throw new InvalidArgumentException();
        }
        sort($uniqueIds);

        $this->db->beginTransaction();
        try {
            $rows = [];
            foreach ($uniqueIds as $id) {
                $this->lockRecord($id);
                $row = $this->preview($id);
                if (!$row) {
                    throw new OutOfBoundsException();
                }
                if ((int)$row['activo'] !== 0) {
                    throw new UnexpectedValueException();
                }
                $rows[] = $row;
            }
            foreach ($rows as $row) {
                $this->applyActivation($row, $reason, $actor);
            }
            $this->db->commit();
            return count($rows);
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function reactivateAllInactive(array $input, int $actor): int
    {
        $reason = $this->validateConfirmation($input);
        $this->db->beginTransaction();
        try {
            $sql = 'SELECT id_voluntario FROM personal_voluntario WHERE activo = 0 ORDER BY id_voluntario';
            if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
                $sql .= ' FOR UPDATE';
            } else {
                $this->db->exec('UPDATE personal_voluntario SET activo = activo WHERE activo = 0');
            }
            $ids = array_map('intval', $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN));
            if ($ids === []) {
                throw new UnexpectedValueException();
            }
            foreach ($ids as $id) {
                $this->lockRecord($id);
                $row = $this->preview($id);
                if (!$row || (int)$row['activo'] !== 0) {
                    throw new UnexpectedValueException();
                }
                $this->applyActivation($row, $reason, $actor);
            }
            $this->db->commit();
            return count($ids);
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function validateConfirmation(array $input): string
    {
        $reason = $input['motivo'] ?? null;
        if (
            !is_string($reason)
            || trim($reason) === ''
            || mb_strlen(trim($reason)) > 500
            || preg_match('/[\x00-\x1F\x7F]/', $reason)
            || ($input['confirmar'] ?? null) !== '1'
        ) {
            throw new InvalidArgumentException();
        }
        return trim($reason);
    }

    private function lockRecord(int $id): void
    {
        $q = $this->db->prepare('UPDATE personal_voluntario SET activo = activo WHERE id_voluntario = ?');
        $q->execute([$id]);
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $q = $this->db->prepare('SELECT u.id_usuario FROM personal_voluntario p JOIN usuario u ON u.id_usuario = p.id_usuario WHERE p.id_voluntario = ? FOR UPDATE');
            $q->execute([$id]);
            $q->fetchAll();
        }
    }

    private function applyActivation(array $row, string $reason, int $actor): void
    {
        $id = (int)$row['id_voluntario'];
        $q = $this->db->prepare('UPDATE personal_voluntario SET activo = 1 WHERE id_voluntario = ? AND activo = 0');
        $q->execute([$id]);
        if ($q->rowCount() !== 1) {
            throw new UnexpectedValueException();
        }

        $linked = (int)($row['id_usuario'] ?? 0);
        if ($linked > 0) {
            $q = $this->db->prepare('UPDATE usuario SET activo = 1 WHERE id_usuario = ?');
            $q->execute([$linked]);
        }

        $detail = 'Reactivación lógica. Motivo: ' . $reason;
        if ($linked > 0) {
            $detail .= ' (incluye cuenta web)';
        }
        $q = $this->db->prepare('INSERT INTO log_auditoria(id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES(?,?,?,?,?,?)');
        $q->execute([$actor, 'Reactivar Personal', 'personal_voluntario', $id, $detail, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
    }
}
