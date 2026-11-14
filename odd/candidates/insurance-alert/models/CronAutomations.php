<?php
declare(strict_types=1);

final class CronAutomations
{
    public function __construct(private PDO $db) {}

    public function runAll(): array
    {
        $this->db->beginTransaction();
        try {
            $r40 = $this->closeOrphanJornadas();
            $r38 = $this->checkExpiringPoliciesAndMedicals();
            $r39 = $this->checkRepeatedAbsences();
            $r41 = $this->expireWaitlistVacancies();

            // Record execution audit
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $detail = json_encode([
                'cu40_inconclusas' => $r40,
                'cu38_seguros_alertas' => $r38,
                'cu39_inasistencias_alertas' => $r39,
                'cu41_vacantes_expiradas' => $r41,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $audit->execute([1, 'Ejecutar Cronjob Nocturno', 'sistema', 0, $detail, '127.0.0.1']);

            $this->db->commit();
            return [
                'inconclusas_marcadas' => $r40,
                'alertas_seguros' => $r38,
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
        $upd = $this->db->prepare(
            "UPDATE jornada
             SET estado_jornada = 'Inconclusa'
             WHERE estado_jornada = 'Abierta' AND fecha <= ?"
        );
        $upd->execute([$today]);
        return $upd->rowCount();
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

        // Policies within the configured window that are still marked Vigente
        $qPol = $this->db->prepare(
            "SELECT id_poliza, numero_poliza, compania_aseguradora, tipo_cobertura, fecha_vencimiento
             FROM poliza_seguro
             WHERE fecha_vencimiento <= ? AND estado_poliza = 'Vigente'"
        );
        $qPol->execute([$limit]);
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

    /** CU-39: Detección de inasistencias reiteradas según límite configurado */
    public function checkRepeatedAbsences(): int
    {
        $qParam = $this->db->query('SELECT faltas_limite FROM parametro_sistema WHERE id=1');
        $limite = (int)($qParam->fetchColumn() ?: 3);

        // Find infants with consecutive unexcused absences
        $qInf = $this->db->query(
            "SELECT i.id_infante, i.nombre, i.apellido, COUNT(a.id_asistencia) AS total_faltas
             FROM asistencia_infante a
             JOIN matricula m ON m.id_matricula = a.id_matricula
             JOIN infante i ON i.id_infante = m.id_infante
             WHERE a.estado_presentismo = 'Ausente'
             GROUP BY i.id_infante, i.nombre, i.apellido
             HAVING total_faltas >= $limite"
        );
        $infants = $qInf->fetchAll(PDO::FETCH_ASSOC);

        $alerts = 0;
        foreach ($infants as $inf) {
            $msg = "Inasistencia Reiterada Infante: {$inf['apellido']}, {$inf['nombre']} registra {$inf['total_faltas']} faltas injustificadas (límite: {$limite}).";
            $qCheck = $this->db->prepare('SELECT COUNT(*) FROM alerta_sistema WHERE tipo_alerta = "Inasistencia Reiterada Infante" AND mensaje = ? AND leida = 0');
            $qCheck->execute([$msg]);
            if ((int)$qCheck->fetchColumn() === 0) {
                $ins = $this->db->prepare('INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje) VALUES ("Inasistencia Reiterada Infante", "Media", ?)');
                $ins->execute([$msg]);
                $alerts++;
            }
        }
        return $alerts;
    }

    /** CU-41: Expiración de vacantes no confirmadas en 72hs y efecto dominó FIFO */
    public function expireWaitlistVacancies(): int
    {
        $qParam = $this->db->query('SELECT vacante_horas FROM parametro_sistema WHERE id=1');
        $horas = (int)($qParam->fetchColumn() ?: 72);
        $thresholdTime = date('Y-m-d H:i:s', strtotime("-{$horas} hours"));

        // Vacantes notificadas que superaron las horas de plazo
        $qExp = $this->db->prepare(
            "SELECT id_espera, id_infante, id_espacio_solicitado
             FROM lista_espera
             WHERE estado_espera = 'Vacante Notificada' AND fecha_hora_notificacion <= ?"
        );
        $qExp->execute([$thresholdTime]);
        $expired = $qExp->fetchAll(PDO::FETCH_ASSOC);

        $count = 0;
        foreach ($expired as $ex) {
            $upd = $this->db->prepare("UPDATE lista_espera SET estado_espera = 'Expirada 120hs' WHERE id_espera = ?");
            $upd->execute([$ex['id_espera']]);

            // Promote next in FIFO queue
            $qNext = $this->db->prepare(
                "SELECT id_espera, id_infante FROM lista_espera
                 WHERE id_espacio_solicitado = ? AND estado_espera = 'En Cola FIFO'
                 ORDER BY fecha_hora_inscripcion ASC LIMIT 1"
            );
            $qNext->execute([$ex['id_espacio_solicitado']]);
            $next = $qNext->fetch(PDO::FETCH_ASSOC);

            if ($next) {
                $now = date('Y-m-d H:i:s');
                $token = bin2hex(random_bytes(16));
                $updNext = $this->db->prepare(
                    "UPDATE lista_espera
                     SET estado_espera = 'Vacante Notificada', fecha_hora_notificacion = ?, token_confirmacion_tutor = ?
                     WHERE id_espera = ?"
                );
                $updNext->execute([$now, $token, $next['id_espera']]);
            }
            $count++;
        }
        return $count;
    }
}
