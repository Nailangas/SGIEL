<?php
declare(strict_types=1);

final class InfantAttendance
{
    public const CONDITIONS = ['Presente', 'Ausente', 'Justificado'];

    public function __construct(private PDO $db) {}

    public function getActiveCustody(int $userId, string $role, ?int $forceSpaceId = null, ?string $forceShift = null): ?array
    {
        $today = date('Y-m-d');
        if ($role === 'SuperAdmin' && $forceSpaceId && $forceShift) {
            $q = $this->db->prepare(
                'SELECT s.id_asignacion, s.id_espacio, s.id_auxiliar, s.fecha_asignacion, s.turno, s.estado_cobertura,
                        e.nombre_espacio
                 FROM asignacion_sala_turno s
                 JOIN espacio_formativo e ON e.id_espacio = s.id_espacio
                 WHERE s.id_espacio = ? AND s.fecha_asignacion = ? AND s.turno = ? AND s.estado_cobertura = "Activa"'
            );
            $q->execute([$forceSpaceId, $today, $forceShift]);
            return $q->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        // For Pedagogical auxiliary, check active assignment under their id_voluntario
        $q = $this->db->prepare(
            'SELECT s.id_asignacion, s.id_espacio, s.id_auxiliar, s.fecha_asignacion, s.turno, s.estado_cobertura,
                    e.nombre_espacio
             FROM asignacion_sala_turno s
             JOIN auxiliar_sala a ON a.id_auxiliar = s.id_auxiliar
             JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
             JOIN espacio_formativo e ON e.id_espacio = s.id_espacio
             WHERE p.id_usuario = ? AND p.activo = 1 AND s.fecha_asignacion = ? AND s.estado_cobertura = "Activa"
             ORDER BY s.id_asignacion DESC LIMIT 1'
        );
        $q->execute([$userId, $today]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function rollCall(int $idEspacio): array
    {
        $today = date('Y-m-d');

        // Fetch enrolled infants with active matricula in this space
        $q = $this->db->prepare(
            "SELECT m.id_matricula, i.id_infante, i.dni, i.nombre, i.apellido,
                    a.id_asistencia, a.estado_presentismo, a.hora_registro
             FROM matricula m
             JOIN infante i ON i.id_infante = m.id_infante
             LEFT JOIN asistencia_infante a ON a.id_matricula = m.id_matricula AND a.fecha = ?
             WHERE m.id_espacio = ? AND m.estado_matricula = 'Vigente' AND i.estado_expediente = 'Activo'
             ORDER BY i.apellido ASC, i.nombre ASC"
        );
        $q->execute([$today, $idEspacio]);
        $infants = $q->fetchAll(PDO::FETCH_ASSOC);

        // Fetch allergy warnings for children in this room
        $qAlergias = $this->db->prepare(
            "SELECT f.id_infante, al.alergeno_prohibido, al.dieta_sustituta, al.nivel_gravedad
             FROM matricula m
             JOIN ficha_medica f ON f.id_infante = m.id_infante
             JOIN alergia_infante al ON al.id_ficha = f.id_ficha AND al.activa = 1
             WHERE m.id_espacio = ? AND m.estado_matricula = 'Vigente'"
        );
        $qAlergias->execute([$idEspacio]);
        $alergiasMap = [];
        foreach ($qAlergias->fetchAll(PDO::FETCH_ASSOC) as $al) {
            $alergiasMap[(int)$al['id_infante']][] = $al;
        }

        foreach ($infants as &$inf) {
            $id = (int)$inf['id_infante'];
            $inf['alergias'] = $alergiasMap[$id] ?? [];
        }
        unset($inf);

        return $infants;
    }

    public function saveAttendance(int $idAsignacionCustodia, array $presentismoData, int $userId): array
    {
        $today = date('Y-m-d');
        $nowTime = date('H:i:s');

        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';

            // Verify custody assignment exists
            $qCust = $this->db->prepare(
                'SELECT s.id_asignacion, s.id_espacio, s.turno, e.nombre_espacio
                 FROM asignacion_sala_turno s
                 JOIN espacio_formativo e ON e.id_espacio = s.id_espacio
                 WHERE s.id_asignacion = ? AND s.estado_cobertura = "Activa"' . ($mysql ? ' FOR UPDATE' : '')
            );
            $qCust->execute([$idAsignacionCustodia]);
            $custodia = $qCust->fetch(PDO::FETCH_ASSOC);

            if (!$custodia) {
                throw new DomainException('No posee una salita asignada por la Dirección en el turno actual (CU-12).');
            }

            $countGuardados = 0;
            foreach ($presentismoData as $idMatriculaRaw => $estado) {
                $idMatricula = (int)$idMatriculaRaw;
                if (!$idMatricula || !in_array($estado, self::CONDITIONS, true)) {
                    continue;
                }

                // Check if attendance already recorded today for this matricula
                $qExist = $this->db->prepare(
                    'SELECT id_asistencia FROM asistencia_infante WHERE id_matricula = ? AND fecha = ?' . ($mysql ? ' FOR UPDATE' : '')
                );
                $qExist->execute([$idMatricula, $today]);
                $asistId = $qExist->fetchColumn();

                if ($asistId) {
                    $upd = $this->db->prepare(
                        'UPDATE asistencia_infante
                         SET estado_presentismo = ?, hora_registro = ?, id_asignacion_custodia = ?
                         WHERE id_asistencia = ?'
                    );
                    $upd->execute([$estado, $nowTime, $idAsignacionCustodia, $asistId]);
                } else {
                    $ins = $this->db->prepare(
                        'INSERT INTO asistencia_infante (id_matricula, id_asignacion_custodia, fecha, estado_presentismo, hora_registro)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $ins->execute([$idMatricula, $idAsignacionCustodia, $today, $estado, $nowTime]);
                }
                $countGuardados++;
            }

            // Trigger CU-36: Update OrdenComedor in real-time
            $orden = $this->computeKitchenOrder($today, $custodia['turno']);

            // Audit
            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $detail = json_encode([
                'salita' => $custodia['nombre_espacio'],
                'turno' => $custodia['turno'],
                'asistencias_cargadas' => $countGuardados,
                'orden_comedor' => $orden,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            $audit->execute([
                $userId,
                'Tomar Asistencia',
                'asistencia_infante',
                $idAsignacionCustodia,
                $detail,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $this->db->commit();
            return $orden;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function computeKitchenOrder(string $date, string $turno): array
    {
        // Count total Presentes for today across all rooms that have recorded attendance in this turno
        $qPres = $this->db->prepare(
            "SELECT a.id_matricula, m.id_infante, i.nombre, i.apellido, e.nombre_espacio
             FROM asistencia_infante a
             JOIN matricula m ON m.id_matricula = a.id_matricula
             JOIN infante i ON i.id_infante = m.id_infante
             JOIN asignacion_sala_turno s ON s.id_asignacion = a.id_asignacion_custodia
             JOIN espacio_formativo e ON e.id_espacio = s.id_espacio
             WHERE a.fecha = ? AND s.turno = ? AND a.estado_presentismo = 'Presente'"
        );
        $qPres->execute([$date, $turno]);
        $presentes = $qPres->fetchAll(PDO::FETCH_ASSOC);

        $totalPresentes = count($presentes);
        $especiales = [];

        if ($totalPresentes > 0) {
            $idsInfantes = array_column($presentes, 'id_infante');
            $inClause = implode(',', array_map('intval', $idsInfantes));

            $qAlergias = $this->db->query(
                "SELECT f.id_infante, al.alergeno_prohibido, al.dieta_sustituta, al.nivel_gravedad
                 FROM ficha_medica f
                 JOIN alergia_infante al ON al.id_ficha = f.id_ficha AND al.activa = 1
                 WHERE f.id_infante IN ($inClause)"
            );
            $alergiasMap = [];
            foreach ($qAlergias->fetchAll(PDO::FETCH_ASSOC) as $al) {
                $alergiasMap[(int)$al['id_infante']][] = $al;
            }

            foreach ($presentes as $p) {
                $id = (int)$p['id_infante'];
                if (!empty($alergiasMap[$id])) {
                    foreach ($alergiasMap[$id] as $al) {
                        $especiales[] = [
                            'infante' => "{$p['apellido']}, {$p['nombre']}",
                            'salita' => $p['nombre_espacio'],
                            'alergeno' => $al['alergeno_prohibido'],
                            'dieta_sustituta' => $al['dieta_sustituta'],
                            'gravedad' => $al['nivel_gravedad'],
                        ];
                    }
                }
            }
        }

        $totalEspeciales = count($especiales);
        $totalEstandar = max(0, $totalPresentes - $totalEspeciales);

        // Upsert into orden_comedor
        $qCheck = $this->db->prepare('SELECT id_orden FROM orden_comedor WHERE fecha = ? AND turno = ?');
        $qCheck->execute([$date, $turno]);
        $idOrden = $qCheck->fetchColumn();

        $detalleJson = json_encode($especiales, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if ($idOrden) {
            $upd = $this->db->prepare(
                'UPDATE orden_comedor
                 SET total_presentes = ?, raciones_estandar = ?, raciones_especiales_alergia = ?, detalle_alertas_nominales = ?, generado_en = CURRENT_TIMESTAMP
                 WHERE id_orden = ?'
            );
            $upd->execute([$totalPresentes, $totalEstandar, $totalEspeciales, $detalleJson, $idOrden]);
        } else {
            $ins = $this->db->prepare(
                'INSERT INTO orden_comedor (fecha, turno, total_presentes, raciones_estandar, raciones_especiales_alergia, detalle_alertas_nominales)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$date, $turno, $totalPresentes, $totalEstandar, $totalEspeciales, $detalleJson]);
        }

        return [
            'fecha' => $date,
            'turno' => $turno,
            'total_presentes' => $totalPresentes,
            'raciones_estandar' => $totalEstandar,
            'raciones_especiales' => $totalEspeciales,
            'alertas_dieta' => $especiales,
        ];
    }
}
