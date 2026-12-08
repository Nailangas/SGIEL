<?php
declare(strict_types=1);

require_once __DIR__ . '/AdminAccessPolicy.php';

final class InsurancePolicy
{
    public const COVERAGES = ['Edilicio EBY', 'Responsabilidad Civil', 'Accidentes Personales Voluntariado'];

    public function __construct(private PDO $db) {}

    public function list(): array
    {
        $q = $this->db->query('SELECT * FROM poliza_seguro ORDER BY fecha_vencimiento ASC');
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Opaque optimistic token includes every current field and the event sequence. */
    public function revision(int $id): string
    {
        $q = $this->db->prepare('SELECT * FROM poliza_seguro WHERE id_poliza = ?');
        $q->execute([$id]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new OutOfBoundsException('Póliza no encontrada.');
        $versions = $this->versions($id);
        return hash('sha256', json_encode([$row, array_column($versions, 'id_version')], JSON_THROW_ON_ERROR));
    }

    public function versions(int $id): array
    {
        $q = $this->db->prepare('SELECT * FROM poliza_seguro_version WHERE id_poliza = ? ORDER BY version');
        $q->execute([$id]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Load immutable contract versions grouped by policy ID, joining the actor username when available.
     *
     * @return array<int, list<array<string, mixed>>>
     */
    public function allVersionsGrouped(): array
    {
        try {
            $sql = 'SELECT v.*, u.username AS usuario_nombre
                    FROM poliza_seguro_version v
                    LEFT JOIN usuario u ON u.id_usuario = v.id_usuario
                    ORDER BY v.id_poliza ASC, v.version DESC';
            $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable) {
            try {
                $rows = $this->db->query('SELECT * FROM poliza_seguro_version ORDER BY id_poliza ASC, version DESC')->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable) {
                return [];
            }
        }
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int)$row['id_poliza']][] = $row;
        }
        return $grouped;
    }

    /** Read configured advance alert window (days) from parametro_sistema, defaulting safely. */
    public function alertDays(): int
    {
        try {
            $val = $this->db->query('SELECT alerta_seguro_dias FROM parametro_sistema WHERE id = 1')->fetchColumn();
            if ($val !== false && preg_match('/^[1-9][0-9]{0,2}$/D', (string)$val) && (int)$val <= 365) {
                return (int)$val;
            }
        } catch (Throwable) {
            // Isolated fixtures may omit parametro_sistema.
        }
        return 15;
    }

    /** Load unread EBY insurance expiry alerts when alerta_sistema exists. */
    public function pendingAlerts(): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT id_alerta, prioridad, mensaje, fecha_creacion
                 FROM alerta_sistema
                 WHERE tipo_alerta = 'Vencimiento Seguro EBY' AND leida = 0
                 ORDER BY fecha_creacion DESC, id_alerta DESC"
            );
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable) {
            return [];
        }
    }

    public function update(int $id, array $data, int $actor, string $expectedRevision): int
    {
        return $this->change($id, $data, $actor, $expectedRevision, false);
    }

    public function renew(int $id, array $data, int $actor, string $expectedRevision): int
    {
        return $this->change($id, $data, $actor, $expectedRevision, true);
    }

    private function change(int $id, array $data, int $actor, string $expectedRevision, bool $renew): int
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $q = $this->db->prepare('SELECT u.activo, r.nombre_rol FROM usuario u JOIN rol r ON r.id_rol=u.id_rol WHERE u.id_usuario=?' . $lock);
            $q->execute([$actor]);
            $user = $q->fetch(PDO::FETCH_ASSOC);
            if (!$user || (int)$user['activo'] !== 1 || !AdminAccessPolicy::isAdministrativeRole($user['nombre_rol'])) throw new UnexpectedValueException('Acceso denegado.');
            $q = $this->db->prepare('SELECT * FROM poliza_seguro WHERE id_poliza=?' . $lock);
            $q->execute([$id]);
            $before = $q->fetch(PDO::FETCH_ASSOC);
            if (!$before) throw new OutOfBoundsException('Póliza no encontrada.');
            if (!hash_equals($this->revision($id), $expectedRevision)) throw new DomainException('La póliza cambió. Recargue e intente nuevamente.');
            [$num, $cia, $tipo, $desde, $hasta] = self::validated($data);
            if ($num !== $before['numero_poliza']) throw new InvalidArgumentException('El número de póliza no puede cambiar.');
            foreach ([$desde, $hasta] as $date) {
                [$y, $m, $d] = array_map('intval', explode('-', $date));
                if (!checkdate($m, $d, $y)) throw new InvalidArgumentException('Rango de fechas de vigencia inválido.');
            }
            if ($renew && $hasta <= $before['fecha_vencimiento']) throw new InvalidArgumentException('La renovación debe extender el vencimiento actual.');
            $after = $before;
            $after['compania_aseguradora'] = $cia;
            $after['tipo_cobertura'] = $tipo;
            $after['fecha_vigencia_desde'] = $desde;
            $after['fecha_vencimiento'] = $hasta;
            // Metadata edits preserve cron's status; a renewed contract becomes Vigente.
            if ($renew) $after['estado_poliza'] = 'Vigente';
            $q = $this->db->prepare('UPDATE poliza_seguro SET compania_aseguradora=?, tipo_cobertura=?, fecha_vigencia_desde=?, fecha_vencimiento=?, estado_poliza=? WHERE id_poliza=?');
            $q->execute([$cia, $tipo, $desde, $hasta, $after['estado_poliza'], $id]);
            $history = $this->versions($id);
            $version = count($history) + 1;
            $q = $this->db->prepare('INSERT INTO poliza_seguro_version (id_poliza, version, id_usuario, operacion, origen_anterior, anterior, posterior, capturado_en) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $q->execute([$id, $version, $actor, $renew ? 'Renovar' : 'Actualizar', $history ? 'Observado' : 'Baseline', json_encode($before, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), json_encode($after, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), date('Y-m-d H:i:s')]);
            $event = (int)$this->db->lastInsertId();
            $q = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $q->execute([$actor, $renew ? 'Renovar Poliza Seguro' : 'Actualizar Poliza Seguro', 'poliza_seguro', $id, json_encode(['version'=>$version, 'id_version'=>$event], JSON_THROW_ON_ERROR), $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
            return $version;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function save(array $data, int $userId): int
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $q = $this->db->prepare('SELECT u.activo, r.nombre_rol FROM usuario u JOIN rol r ON r.id_rol=u.id_rol WHERE u.id_usuario=?' . $lock);
            $q->execute([$userId]);
            $user = $q->fetch(PDO::FETCH_ASSOC);
            if (!$user || (int)$user['activo'] !== 1 || !AdminAccessPolicy::isAdministrativeRole($user['nombre_rol'])) throw new UnexpectedValueException('Acceso denegado.');
            [$num, $cia, $tipo, $desde, $hasta] = self::validated($data);
            $id = $this->insert($num, $cia, $tipo, $desde, $hasta, $userId);
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private static function validated(array $data): array
    {
        $num = trim($data['numero_poliza'] ?? '');
        $cia = trim($data['compania_aseguradora'] ?? '');
        $tipo = trim($data['tipo_cobertura'] ?? '');
        $desde = trim($data['fecha_vigencia_desde'] ?? '');
        $hasta = trim($data['fecha_vencimiento'] ?? '');

        if ($num === '' || $cia === '' || !in_array($tipo, self::COVERAGES, true)) {
            throw new InvalidArgumentException('Datos de póliza incompletos o tipo inválido.');
        }
        if (!preg_match('/^[0-9]{4}-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12][0-9]|3[01])$/D', $desde) ||
            !preg_match('/^[0-9]{4}-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12][0-9]|3[01])$/D', $hasta) ||
            $desde > $hasta) {
            throw new InvalidArgumentException('Rango de fechas de vigencia inválido.');
        }

        return [$num, $cia, $tipo, $desde, $hasta];
    }

    private function insert(string $num, string $cia, string $tipo, string $desde, string $hasta, int $userId): int
    {
        $ins = $this->db->prepare(
            'INSERT INTO poliza_seguro (numero_poliza, compania_aseguradora, tipo_cobertura, fecha_vigencia_desde, fecha_vencimiento, estado_poliza)
             VALUES (?, ?, ?, ?, ?, "Vigente")'
        );
        $ins->execute([$num, $cia, $tipo, $desde, $hasta]);
        $id = (int)$this->db->lastInsertId();

        $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
        $audit->execute([$userId, 'Registrar Poliza Seguro', 'poliza_seguro', $id, "Póliza $num ($tipo) - $cia", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

        return $id;
    }
}
