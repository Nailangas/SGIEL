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

    private function buildWhere(array $filters, array &$params, bool $includePriority = true): string
    {
        $where = [];
        $params = [];

        if (!empty($filters['tipo'])) {
            $where[] = 'a.tipo_alerta = ?';
            $params[] = $filters['tipo'];
        }

        if (isset($filters['estado']) && $filters['estado'] !== '') {
            if ($filters['estado'] === 'pendiente' || $filters['estado'] === '0') {
                $where[] = 'a.leida = 0';
            } elseif ($filters['estado'] === 'resuelta' || $filters['estado'] === '1') {
                $where[] = 'a.leida = 1';
            }
        }

        if ($includePriority && !empty($filters['prioridad'])) {
            $where[] = 'a.prioridad = ?';
            $params[] = $filters['prioridad'];
        }

        return $where ? (' WHERE ' . implode(' AND ', $where)) : '';
    }

    private function baseSelectSql(): string
    {
        return 'SELECT a.*,
                       i.nombre AS infante_nombre, i.apellido AS infante_apellido,
                       t.nombre AS tutor_nombre, t.telefono_whatsapp AS tutor_telefono,
                       e.nombre_espacio AS espacio_nombre,
                       pv.nombre AS colaborador_nombre, pv.apellido AS colaborador_apellido
                FROM alerta_sistema a
                LEFT JOIN infante i ON i.id_infante = a.id_infante_apto
                LEFT JOIN tutor_responsable t ON t.id_tutor = i.id_tutor
                LEFT JOIN espacio_formativo e ON e.id_espacio = a.id_espacio_alerta
                LEFT JOIN jornada j ON j.id_jornada = a.id_jornada
                LEFT JOIN personal_voluntario pv ON pv.id_voluntario = j.id_voluntario';
    }

    private function orderBySql(): string
    {
        $isMysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        if ($isMysql) {
            return ' ORDER BY a.leida ASC, FIELD(a.prioridad, "Critica", "Media", "Baja"), a.fecha_creacion DESC, a.id_alerta DESC';
        }
        return ' ORDER BY a.leida ASC, CASE a.prioridad WHEN "Critica" THEN 1 WHEN "Media" THEN 2 ELSE 3 END, a.fecha_creacion DESC, a.id_alerta DESC';
    }

    public function list(array $filters = []): array
    {
        $params = [];
        $sql = $this->baseSelectSql() . $this->buildWhere($filters, $params, true) . $this->orderBySql();
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $perPage = max(1, min(100, $perPage));
        $params = [];
        $whereSql = $this->buildWhere($filters, $params, true);

        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM alerta_sistema a' . $whereSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = $this->baseSelectSql() . $whereSql . $this->orderBySql() . ' LIMIT ' . $perPage . ' OFFSET ' . $offset;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return [
            'rows' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    public function countsByPriority(array $filters = []): array
    {
        $params = [];
        $whereSql = $this->buildWhere($filters, $params, false);
        $stmt = $this->db->prepare('SELECT a.prioridad, COUNT(*) AS cnt FROM alerta_sistema a' . $whereSql . ' GROUP BY a.prioridad');
        $stmt->execute($params);
        $counts = ['all' => 0, 'Critica' => 0, 'Media' => 0, 'Baja' => 0];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $p = (string)($row['prioridad'] ?? '');
            $c = (int)($row['cnt'] ?? 0);
            if (isset($counts[$p])) {
                $counts[$p] = $c;
            }
            $counts['all'] += $c;
        }
        return $counts;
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

    /** @return array{absences: int, alerts: int} */
    public static function navPendingCounts(PDO $db): array
    {
        $absences = 0;
        $alerts = 0;
        $hasTable = static fn (string $table): bool => !class_exists('Database') || Database::hasTable($db, $table);
        if ($hasTable('aviso_inasistencia')) {
            try {
                $absences = (int)$db->query("SELECT COUNT(*) FROM aviso_inasistencia WHERE estado = 'Cancelación Pendiente de Revisión'")->fetchColumn();
            } catch (Throwable $e) {
                error_log('SGIEL navPendingCounts absences: ' . $e->getMessage());
            }
        }
        if ($hasTable('alerta_sistema')) {
            try {
                $alerts = (int)$db->query('SELECT COUNT(*) FROM alerta_sistema WHERE leida = 0')->fetchColumn();
            } catch (Throwable $e) {
                error_log('SGIEL navPendingCounts alerts: ' . $e->getMessage());
            }
        }
        return ['absences' => $absences, 'alerts' => $alerts];
    }
}
