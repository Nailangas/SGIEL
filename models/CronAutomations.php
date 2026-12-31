<?php
declare(strict_types=1);

require_once __DIR__ . '/ExpiredMedicalAlert.php';
require_once __DIR__ . '/RoomAttendanceOmissionAlert.php';

final class CronAutomations
{
    public function __construct(private PDO $db) {}

    public function runAll(): array
    {
        $this->db->beginTransaction();
        try {
            $r40 = $this->closeOrphanJornadas();
            $r38 = $this->checkExpiringPoliciesAndMedicals();
            $r50 = $this->checkExpiredMedicals();
            $r51 = $this->checkRoomAttendanceOmissions();
            $r39 = $this->checkRepeatedAbsences();
            $r41 = $this->expireWaitlistVacancies();
            $r42 = $this->processAnnualReportQueue();

            // Record execution audit
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $payload = [
                'cu40_inconclusas' => $r40,
                'cu38_seguros_alertas' => $r38,
                'cu50_aptos_vencidos_alertas' => $r50,
                'cu51_omisiones_asistencia_alertas' => $r51,
                'cu39_inasistencias_alertas' => $r39,
                'cu41_vacantes_expiradas' => $r41,
            ];
            if ($r42 > 0) {
                $payload['cu42_cola_ia_procesados'] = $r42;
            }
            $detail = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $actorId = 1;
            try {
                $foundActor = $this->db->query(
                    'SELECT u.id_usuario FROM usuario u JOIN rol r ON r.id_rol = u.id_rol WHERE u.activo = 1 ORDER BY r.id_rol ASC, u.id_usuario ASC LIMIT 1'
                )->fetchColumn();
                if ($foundActor !== false) {
                    $actorId = (int)$foundActor;
                }
            } catch (Throwable) {
                $actorId = 1;
            }
            $audit->execute([
                $actorId,
                'Ejecutar Cronjob Nocturno',
                'sistema',
                0,
                $detail,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]);

            $this->db->commit();
            return [
                'inconclusas_marcadas' => $r40,
                'alertas_seguros' => $r38,
                'alertas_aptos_vencidos' => $r50,
                'alertas_asistencia_incompleta' => $r51,
                'alertas_inasistencias' => $r39,
                'vacantes_expiradas' => $r41,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** CU-40: A las 23:59 hs, toda jornada que siga en estado 'Abierta' pasa a 'Inconclusa' */
    public function closeOrphanJornadas(): int
    {
        $today = date('Y-m-d');
        $orphans = [];
        if ($this->hasJornadaIdentity()) {
            $select = $this->db->prepare(
                "SELECT id_jornada, id_voluntario, fecha, hora_entrada
                 FROM jornada
                 WHERE estado_jornada = 'Abierta' AND fecha <= ?"
            );
            $select->execute([$today]);
            $orphans = $select->fetchAll(PDO::FETCH_ASSOC);
        }
        $upd = $this->db->prepare(
            "UPDATE jornada
             SET estado_jornada = 'Inconclusa'
             WHERE estado_jornada = 'Abierta' AND fecha <= ?"
        );
        $upd->execute([$today]);
        $updated = $upd->rowCount();

        if ($updated > 0 && $this->hasJornadaAlertLink()) {
            foreach ($orphans as $jornada) {
                $check = $this->db->prepare(
                    "SELECT COUNT(*) FROM alerta_sistema
                     WHERE tipo_alerta = 'Jornada Inconclusa' AND id_jornada = ?"
                );
                $check->execute([(int)$jornada['id_jornada']]);
                if ((int)$check->fetchColumn() === 0) {
                    $message = sprintf(
                        'Jornada inconclusa: colaborador %d, %s, entrada %s.',
                        (int)$jornada['id_voluntario'],
                        (string)$jornada['fecha'],
                        (string)$jornada['hora_entrada']
                    );
                    $insert = $this->db->prepare(
                        "INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, id_jornada)
                         VALUES ('Jornada Inconclusa', 'Media', ?, ?)"
                    );
                    $insert->execute([$message, (int)$jornada['id_jornada']]);
                }
            }
        }
        return $updated;
    }

    /** CU-38: Alertas preventivas por vencimiento de seguros EBY. */
    public function checkExpiringPoliciesAndMedicals(): int
    {
        $today = date('Y-m-d');
        $settings = $this->db->query('SELECT * FROM parametro_sistema WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        if (!$settings) throw new RuntimeException('System settings missing.');
        $days = $settings['alerta_seguro_dias'] ?? 7;
        if (!preg_match('/^[1-9][0-9]{0,2}$/D', (string)$days) || (int)$days > 365) throw new RuntimeException('Invalid insurance alert setting.');
        $limit = date('Y-m-d', strtotime('+' . (int)$days . ' days'));

        // Policies within the configured window still marked Vigente, or already past due while Proxima a Vencer
        $qPol = $this->db->prepare(
            "SELECT id_poliza, numero_poliza, compania_aseguradora, tipo_cobertura, fecha_vencimiento
             FROM poliza_seguro
             WHERE (fecha_vencimiento <= ? AND estado_poliza = 'Vigente')
                OR (fecha_vencimiento < ? AND estado_poliza = 'Proxima a Vencer')"
        );
        $qPol->execute([$limit, $today]);
        $policies = $qPol->fetchAll(PDO::FETCH_ASSOC);

        $created = 0;
        foreach ($policies as $p) {
            $isExpired = $p['fecha_vencimiento'] < $today;
            $newStatus = $isExpired ? 'Vencida' : 'Proxima a Vencer';
            $upd = $this->db->prepare('UPDATE poliza_seguro SET estado_poliza = ? WHERE id_poliza = ?');
            $upd->execute([$newStatus, $p['id_poliza']]);

            $msg = "Vencimiento Seguro EBY: Póliza {$p['numero_poliza']} ({$p['tipo_cobertura']}) vence el {$p['fecha_vencimiento']}.";
            $qCheck = $this->db->prepare('SELECT COUNT(*) FROM alerta_sistema WHERE tipo_alerta = "Vencimiento Seguro EBY" AND mensaje = ? AND leida = 0');
            $qCheck->execute([$msg]);
            if ((int)$qCheck->fetchColumn() === 0) {
                $ins = $this->db->prepare('INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje) VALUES ("Vencimiento Seguro EBY", "Critica", ?)');
                $ins->execute([$msg]);
                $created++;
            }
        }
        return $created;
    }

    /** CU50 is separate from the existing insurance window and shared cron clock. */
    public function checkExpiredMedicals(?string $date = null): int
    {
        try {
            return (new ExpiredMedicalAlert($this->db))->createPending($date);
        } catch (PDOException $e) {
            if ($this->isMissingTableOrColumn($e)) return 0;
            throw $e;
        }
    }

    public function checkRoomAttendanceOmissions(?string $date = null, ?string $time = null): int
    {
        try {
            return (new RoomAttendanceOmissionAlert($this->db))->createPending($date, $time);
        } catch (PDOException $e) {
            if ($this->isMissingTableOrColumn($e)) return 0;
            throw $e;
        }
    }

    /** CU-39: Detección de inasistencias reiteradas según límite configurado */
    public function checkRepeatedAbsences(): int
    {
        $qParam = $this->db->query('SELECT faltas_limite FROM parametro_sistema WHERE id=1');
        $limite = (int)($qParam->fetchColumn() ?: 3);
        $hasTutor = $this->hasTutorTable();

        // Find infants with consecutive unexcused absences
        if ($hasTutor) {
            $qInf = $this->db->prepare(
                "SELECT i.id_infante, i.nombre, i.apellido, t.telefono_whatsapp, t.nombre AS tutor_nombre, COUNT(a.id_asistencia) AS total_faltas
                 FROM asistencia_infante a
                 JOIN matricula m ON m.id_matricula = a.id_matricula
                 JOIN infante i ON i.id_infante = m.id_infante
                 LEFT JOIN tutor_responsable t ON t.id_tutor = i.id_tutor
                 WHERE a.estado_presentismo = 'Ausente'
                 GROUP BY i.id_infante, i.nombre, i.apellido, t.telefono_whatsapp, t.nombre
                 HAVING total_faltas >= :limite"
            );
        } else {
            $qInf = $this->db->prepare(
                "SELECT i.id_infante, i.nombre, i.apellido, COUNT(a.id_asistencia) AS total_faltas
                 FROM asistencia_infante a
                 JOIN matricula m ON m.id_matricula = a.id_matricula
                 JOIN infante i ON i.id_infante = m.id_infante
                 WHERE a.estado_presentismo = 'Ausente'
                 GROUP BY i.id_infante, i.nombre, i.apellido
                 HAVING total_faltas >= :limite"
            );
        }
        $qInf->bindValue(':limite', $limite, PDO::PARAM_INT);
        $qInf->execute();
        $infants = $qInf->fetchAll(PDO::FETCH_ASSOC);

        $alerts = 0;
        foreach ($infants as $inf) {
            $msg = "Inasistencia Reiterada Infante: {$inf['apellido']}, {$inf['nombre']} registra {$inf['total_faltas']} faltas injustificadas (límite: {$limite}).";
            $qCheck = $this->db->prepare('SELECT COUNT(*) FROM alerta_sistema WHERE tipo_alerta = "Inasistencia Reiterada Infante" AND mensaje = ? AND leida = 0');
            $qCheck->execute([$msg]);
            if ((int)$qCheck->fetchColumn() === 0) {
                $whatsappUri = null;
                if (!empty($inf['telefono_whatsapp']) && class_exists('WhatsAppContact')) {
                    $waBase = WhatsAppContact::url((string)$inf['telefono_whatsapp']);
                    if ($waBase !== null) {
                        $tutorNombre = !empty($inf['tutor_nombre']) ? ' ' . trim($inf['tutor_nombre']) : '';
                        $waMsg = "Hola{$tutorNombre}, te escribimos desde la Fundación Esperanza de Luz por las inasistencias recientes de {$inf['nombre']}. Queremos recordarte que su vacante y el servicio de comedor continúan 100% garantizados. ¿Podemos ayudarte en algo?";
                        $whatsappUri = $waBase . '?text=' . rawurlencode($waMsg);
                    }
                }
                $ins = $this->db->prepare('INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, enlace_whatsapp_uri) VALUES ("Inasistencia Reiterada Infante", "Media", ?, ?)');
                $ins->execute([$msg, $whatsappUri]);
                $alerts++;
            }
        }
        return $alerts;
    }

    /** CU-41: Expiración de vacantes no confirmadas y efecto dominó FIFO. */
    public function expireWaitlistVacancies(): int
    {
        if (!$this->db->inTransaction()) throw new LogicException('Se requiere una transacción activa.');
        $reservations = new VacancyReservations($this->db);
        $reservations->hours();
        $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        $spaces = $this->db->query("SELECT DISTINCT id_espacio_solicitado FROM lista_espera WHERE estado_espera = 'Vacante Notificada' ORDER BY id_espacio_solicitado")->fetchAll(PDO::FETCH_COLUMN);
        $count = 0;
        foreach ($spaces as $space) {
            $lock = $this->db->prepare('SELECT cupo_disponible FROM espacio_formativo WHERE id_espacio = ?' . ($mysql ? ' FOR UPDATE' : ''));
            $lock->execute([$space]);
            $physical = $lock->fetchColumn();
            if ($physical === false) throw new RuntimeException('Salita no encontrada.');
            $active = $reservations->offers((int)$space);
            $activeIds = array_column($active, 'id_espera');
            $query = $this->db->prepare("SELECT le.id_espera FROM lista_espera le WHERE le.id_espacio_solicitado = ? AND le.estado_espera = 'Vacante Notificada' AND NOT EXISTS (SELECT 1 FROM matricula m WHERE m.id_infante = le.id_infante AND m.id_espacio = le.id_espacio_solicitado AND m.estado_matricula = 'Vigente')" . ($mysql ? ' FOR UPDATE' : ''));
            $query->execute([$space]);
            foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $id) {
                if (in_array($id, $activeIds)) continue;
                $update = $this->db->prepare("UPDATE lista_espera SET estado_espera = 'Expirada' WHERE id_espera = ?");
                $update->execute([$id]);
                $count++;
                $reservations->promoteAvailable((int)$space, 1);
            }
        }
        return $count;
    }

    private function hasJornadaAlertLink(): bool
    {
        try {
            $this->db->query('SELECT id_jornada FROM alerta_sistema WHERE 1 = 0');
            return true;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1054) return false;
            if (($e->errorInfo[1] ?? null) === 1146) return false;
            if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
                && (str_contains($e->getMessage(), 'no such column:')
                    || str_contains($e->getMessage(), 'no such table: alerta_sistema'))) return false;
            throw $e;
        }
    }

    private function isMissingTableOrColumn(PDOException $e): bool
    {
        $code = (int)($e->errorInfo[1] ?? 0);
        if ($code === 1054 || $code === 1146) return true;
        $msg = $e->getMessage();
        return str_contains($msg, 'no such table:') || str_contains($msg, 'no such column:');
    }

    private function hasJornadaIdentity(): bool
    {
        try {
            $this->db->query('SELECT id_jornada, id_voluntario, hora_entrada FROM jornada WHERE 1 = 0');
            return true;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1054) return false;
            if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
                && str_contains($e->getMessage(), 'no such column:')) return false;
            throw $e;
        }
    }

    private function hasTutorTable(): bool
    {
        try {
            $this->db->query('SELECT telefono_whatsapp FROM tutor_responsable WHERE 1 = 0');
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /** CU-42: Procesa borradores pendientes en estado 'En Cola Asincrona'. */
    public function processAnnualReportQueue(int $limit = 5): int
    {
        try {
            $queued = (int)$this->db->query(
                "SELECT COUNT(*) FROM memoria_anual_ia WHERE estado_documento = 'En Cola Asincrona'"
            )->fetchColumn();
        } catch (Throwable) {
            return 0;
        }
        if ($queued === 0) {
            return 0;
        }
        require_once __DIR__ . '/AnnualReportAI.php';
        $result = (new AnnualReportAI($this->db))->processAsyncQueue($limit);
        return $result['processed'];
    }
}
