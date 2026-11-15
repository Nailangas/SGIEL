<?php
declare(strict_types=1);

require_once __DIR__ . '/AssignmentHistory.php';

final class NoticeOfAbsence
{
    public const TYPES = ['Inasistencia Total', 'Llegada Tardía'];
    public const SHIFTS = ['Manana', 'Tarde'];
    public const REASONS = ['Salud', 'Estudio', 'Trámite personal', 'Fuerza mayor'];

    public function __construct(private PDO $db) {}

    public function auxiliary(int $userId): ?array
    {
        $query = $this->db->prepare(
            "SELECT a.id_auxiliar, p.nombre, p.apellido
             FROM auxiliar_sala a
             JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
             WHERE p.id_usuario = ? AND p.activo = 1 AND p.funcion_operativa = 'Auxiliar de Sala'"
        );
        $query->execute([$userId]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function noticesFor(int $userId): array
    {
        $auxiliary = $this->auxiliary($userId);
        if (!$auxiliary) return [];
        $query = $this->db->prepare(
            'SELECT n.id_aviso, n.fecha_ausencia, n.turno, n.tipo_novedad, n.motivo, n.observacion,
                    n.estado, n.id_asignacion_original, n.id_alerta_cobertura,
                    s.estado_cobertura, a.prioridad AS alerta_prioridad
             FROM aviso_inasistencia n
             LEFT JOIN asignacion_sala_turno s ON s.id_asignacion = n.id_asignacion_original
             LEFT JOIN alerta_sistema a ON a.id_alerta = n.id_alerta_cobertura
             WHERE n.id_auxiliar = ? ORDER BY n.fecha_ausencia DESC, n.id_aviso DESC'
        );
        $query->execute([$auxiliary['id_auxiliar']]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function validate(array $input): array
    {
        $values = [];
        foreach (['tipo_novedad', 'fecha', 'turno', 'motivo'] as $field) {
            if (!is_string($input[$field] ?? null)) throw new InvalidArgumentException();
            $values[$field] = trim($input[$field]);
        }
        $observation = $input['observacion'] ?? '';
        if (!is_string($observation)) throw new InvalidArgumentException();
        $values['observacion'] = trim($observation);

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $values['fecha']);
        if (!$date || $date->format('Y-m-d') !== $values['fecha'] || $values['fecha'] < date('Y-m-d')
            || !in_array($values['tipo_novedad'], self::TYPES, true)
            || !in_array($values['turno'], self::SHIFTS, true)
            || !in_array($values['motivo'], self::REASONS, true)
            || mb_strlen($values['observacion']) > 255) {
            throw new InvalidArgumentException();
        }
        return $values;
    }

    public function save(int $userId, array $input): bool
    {
        $values = self::validate($input);
        $auxiliary = $this->auxiliary($userId);
        if (!$auxiliary) throw new OutOfBoundsException();

        $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        $this->db->beginTransaction();
        try {
            // Serializes notices from the same auxiliary before checking or inserting a duplicate.
            $lock = $this->db->prepare('SELECT id_auxiliar FROM auxiliar_sala WHERE id_auxiliar = ?' . ($mysql ? ' FOR UPDATE' : ''));
            $lock->execute([$auxiliary['id_auxiliar']]);

            $existing = $this->db->prepare(
                'SELECT id_aviso FROM aviso_inasistencia
                 WHERE id_auxiliar = ? AND fecha_ausencia = ? AND turno = ?
                 ORDER BY id_aviso DESC LIMIT 1' . ($mysql ? ' FOR UPDATE' : '')
            );
            $existing->execute([$auxiliary['id_auxiliar'], $values['fecha'], $values['turno']]);
            $notice = $existing->fetch(PDO::FETCH_ASSOC);
            if ($notice) {
                $update = $this->db->prepare('UPDATE aviso_inasistencia SET motivo = ?, observacion = ?, actualizado_en = CURRENT_TIMESTAMP WHERE id_aviso = ?');
                $update->execute([$values['motivo'], $values['observacion'], $notice['id_aviso']]);
                $this->audit($userId, 'Actualizar Aviso de Inasistencia', 'aviso_inasistencia', (int) $notice['id_aviso'], ['motivo' => $values['motivo']]);
                $this->db->commit();
                return false;
            }

            $assignment = $this->activeAssignment($auxiliary['id_auxiliar'], $values, $mysql);
            $insert = $this->db->prepare(
                "INSERT INTO aviso_inasistencia
                 (id_auxiliar, fecha_ausencia, turno, motivo, tipo_novedad, observacion, estado, id_asignacion_original, id_auxiliar_original)
                 VALUES (?, ?, ?, ?, ?, ?, 'Vigente', ?, ?)"
            );
            $insert->execute([$auxiliary['id_auxiliar'], $values['fecha'], $values['turno'], $values['motivo'], $values['tipo_novedad'], $values['observacion'], $assignment['id_asignacion'] ?? null, $auxiliary['id_auxiliar']]);
            $noticeId = (int) $this->db->lastInsertId();
            $this->audit($userId, 'Registrar Aviso de Inasistencia', 'aviso_inasistencia', $noticeId, ['tipo' => $values['tipo_novedad']]);

            if ($assignment) $this->requestCoverage($userId, $noticeId, $assignment, $values);
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function requestCancellation(int $userId, int $noticeId): void
    {
        $auxiliary = $this->auxiliary($userId);
        if (!$auxiliary) throw new OutOfBoundsException();
        $this->db->beginTransaction();
        try {
            $notice = $this->lockedNotice($noticeId);
            if (!$notice || (int) $notice['id_auxiliar'] !== (int) $auxiliary['id_auxiliar']) throw new OutOfBoundsException();
            if ($notice['estado'] !== 'Vigente') throw new DomainException('El aviso ya no puede anularse.');
            $update = $this->db->prepare("UPDATE aviso_inasistencia SET estado = 'Cancelación Pendiente de Revisión', actualizado_en = CURRENT_TIMESTAMP WHERE id_aviso = ? AND estado = 'Vigente'");
            $update->execute([$noticeId]);
            if ($update->rowCount() !== 1) throw new DomainException('El aviso cambió durante la solicitud.');
            $this->audit($userId, 'Solicitar cancelación de aviso', 'aviso_inasistencia', $noticeId, ['estado' => 'Cancelación Pendiente de Revisión']);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function isActualDirector(int $userId): bool
    {
        $query = $this->db->prepare("SELECT 1 FROM personal_voluntario WHERE id_usuario = ? AND activo = 1 AND funcion_operativa = 'Directora'");
        $query->execute([$userId]);
        return (bool) $query->fetchColumn();
    }

    public function pendingReviews(): array
    {
        $query = $this->db->query("SELECT n.id_aviso, n.fecha_ausencia, n.turno, n.motivo, n.estado, n.id_asignacion_original,
                s.estado_cobertura, p.nombre, p.apellido
            FROM aviso_inasistencia n
            JOIN auxiliar_sala a ON a.id_auxiliar = n.id_auxiliar
            JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
            LEFT JOIN asignacion_sala_turno s ON s.id_asignacion = n.id_asignacion_original
            WHERE n.estado = 'Cancelación Pendiente de Revisión'
            ORDER BY n.fecha_ausencia, n.id_aviso");
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function confirmCancellation(int $userId, int $noticeId, string $decision): void
    {
        if (!in_array($decision, ['restaurar', 'continuar'], true)) throw new InvalidArgumentException();
        if (!$this->isActualDirector($userId)) throw new LogicException('Solo la Directora activa puede confirmar la cancelación.');
        $this->db->beginTransaction();
        try {
            $notice = $this->lockedNotice($noticeId);
            if (!$notice || $notice['estado'] !== 'Cancelación Pendiente de Revisión') throw new DomainException('El aviso no está pendiente de revisión.');
            $restored = false;
            if ($decision === 'restaurar' && $notice['id_asignacion_original'] !== null) {
                $assignment = $this->lockedAssignment((int) $notice['id_asignacion_original']);
                if ($assignment && (int) $assignment['id_auxiliar'] === (int) $notice['id_auxiliar_original'] && $assignment['estado_cobertura'] === 'Requiere Suplente') {
                    $restore = $this->db->prepare("UPDATE asignacion_sala_turno SET estado_cobertura = 'Activa' WHERE id_asignacion = ? AND id_auxiliar = ? AND estado_cobertura = 'Requiere Suplente'");
                    $restore->execute([$assignment['id_asignacion'], $notice['id_auxiliar_original']]);
                    if ($restore->rowCount() !== 1) throw new DomainException('La cobertura cambió durante la confirmación.');
                    (new AssignmentHistory($this->db))->append($assignment, $this->lockedAssignment((int)$assignment['id_asignacion']), $userId);
                    $this->audit($userId, 'Restaurar cobertura original', 'asignacion_sala_turno', (int) $assignment['id_asignacion'], ['aviso' => $noticeId]);
                    $restored = true;
                }
            }
            $close = $this->db->prepare("UPDATE aviso_inasistencia SET estado = 'Cancelado Confirmado', actualizado_en = CURRENT_TIMESTAMP WHERE id_aviso = ? AND estado = 'Cancelación Pendiente de Revisión'");
            $close->execute([$noticeId]);
            if ($close->rowCount() !== 1) throw new DomainException('El aviso cambió durante la confirmación.');
            $this->audit($userId, 'Confirmar cancelación de aviso', 'aviso_inasistencia', $noticeId, ['decision' => $decision, 'cobertura_restaurada' => $restored]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function lockedNotice(int $noticeId): ?array
    {
        $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        $query = $this->db->prepare('SELECT * FROM aviso_inasistencia WHERE id_aviso = ?' . ($mysql ? ' FOR UPDATE' : ''));
        $query->execute([$noticeId]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function lockedAssignment(int $assignmentId): ?array
    {
        $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        $query = $this->db->prepare('SELECT * FROM asignacion_sala_turno WHERE id_asignacion = ?' . ($mysql ? ' FOR UPDATE' : ''));
        $query->execute([$assignmentId]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function activeAssignment(int $auxiliaryId, array $values, bool $mysql): ?array
    {
        $query = $this->db->prepare(
            "SELECT * FROM asignacion_sala_turno
             WHERE id_auxiliar = ? AND fecha_asignacion = ? AND turno = ? AND estado_cobertura = 'Activa'" . ($mysql ? ' FOR UPDATE' : '')
        );
        $query->execute([$auxiliaryId, $values['fecha'], $values['turno']]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function requestCoverage(int $userId, int $noticeId, array $assignment, array $values): void
    {
        $update = $this->db->prepare("UPDATE asignacion_sala_turno SET estado_cobertura = 'Requiere Suplente' WHERE id_asignacion = ? AND estado_cobertura = 'Activa'");
        $update->execute([$assignment['id_asignacion']]);
        if ($update->rowCount() !== 1) throw new UnexpectedValueException('La asignación cambió durante el aviso.');
        (new AssignmentHistory($this->db))->append($assignment, $this->lockedAssignment((int)$assignment['id_asignacion']), $userId);

        $alert = $this->db->prepare("INSERT INTO alerta_sistema(tipo_alerta, prioridad, mensaje) VALUES('Sala Descubierta', 'Critica', ?)");
        $alert->execute(['Aviso de inasistencia: ' . $values['fecha'] . '; ' . $values['turno'] . '; asignación ' . $assignment['id_asignacion']]);
        $alertId = (int) $this->db->lastInsertId();
        $link = $this->db->prepare('UPDATE aviso_inasistencia SET id_alerta_cobertura = ? WHERE id_aviso = ?');
        $link->execute([$alertId, $noticeId]);
        $this->audit($userId, 'Requiere Suplente', 'asignacion_sala_turno', (int) $assignment['id_asignacion'], ['aviso' => $noticeId, 'alerta' => $alertId]);
    }

    private function audit(int $userId, string $action, string $table, int $recordId, array $detail): void
    {
        $query = $this->db->prepare('INSERT INTO log_auditoria(id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES(?,?,?,?,?,?)');
        $query->execute([$userId, $action, $table, $recordId, json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
    }
}
