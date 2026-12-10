<?php
declare(strict_types=1);

final class SystemAlert
{
    public const TYPES = [
        'Sala Descubierta',
        'Alergia Comedor',
        'Vencimiento Seguro EBY',
        'Inasistencia Reiterada Infante',
        'Vacante FIFO Expirada',
        'Jornada Inconclusa',
        'Dosis Pendiente',
        'Apto Fisico Vencido',
        'Carga de asistencia incompleta',
    ];

    public function __construct(private PDO $db) {}

    public function list(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['tipo'])) {
            $where[] = 'tipo_alerta = ?';
            $params[] = $filters['tipo'];
        }

        if (isset($filters['estado']) && $filters['estado'] !== '') {
            if ($filters['estado'] === 'pendiente' || $filters['estado'] === '0') {
                $where[] = 'leida = 0';
            } elseif ($filters['estado'] === 'resuelta' || $filters['estado'] === '1') {
                $where[] = 'leida = 1';
            }
        }

        if (!empty($filters['prioridad'])) {
            $where[] = 'prioridad = ?';
            $params[] = $filters['prioridad'];
        }

        $sql = 'SELECT * FROM alerta_sistema';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $isMysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        if ($isMysql) {
            $sql .= ' ORDER BY leida ASC, FIELD(prioridad, "Critica", "Media", "Baja"), fecha_creacion DESC, id_alerta DESC';
        } else {
            $sql .= ' ORDER BY leida ASC, CASE prioridad WHEN "Critica" THEN 1 WHEN "Media" THEN 2 ELSE 3 END, fecha_creacion DESC, id_alerta DESC';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function resolve(int $alertId, int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE alerta_sistema SET leida = 1 WHERE id_alerta = ?');
            $stmt->execute([$alertId]);
            $updated = $stmt->rowCount() > 0;

            if ($updated) {
                $audit = $this->db->prepare(
                    'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $audit->execute([
                    $userId,
                    'Resolver Alerta Preventiva',
                    'alerta_sistema',
                    $alertId,
                    'Alerta marcada como resuelta por Dirección.',
                    $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
                ]);
            }

            $this->db->commit();
            return $updated;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Marca múltiples alertas pendientes como leídas en una transacción auditada.
     *
     * @param array<int|string> $alertIds
     */
    public function resolveBatch(array $alertIds, int $userId): int
    {
        $ids = [];
        foreach ($alertIds as $id) {
            if ((!is_int($id) && !is_string($id)) || filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                throw new InvalidArgumentException('Identificador de alerta inválido.');
            }
            $ids[] = (int)$id;
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return 0;
        }
        $this->db->beginTransaction();
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->db->prepare("UPDATE alerta_sistema SET leida = 1 WHERE leida = 0 AND id_alerta IN ($placeholders)");
            $stmt->execute($ids);
            $count = $stmt->rowCount();
            if ($count > 0) {
                $audit = $this->db->prepare(
                    'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $audit->execute([
                    $userId,
                    'Resolver Alertas en Lote',
                    'alerta_sistema',
                    $ids[0],
                    sprintf('Se marcaron %d alerta(s) como resueltas en lote (IDs: %s).', $count, implode(',', $ids)),
                    $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                ]);
            }
            $this->db->commit();
            return $count;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function pendingCount(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM alerta_sistema WHERE leida = 0')->fetchColumn();
    }
}
