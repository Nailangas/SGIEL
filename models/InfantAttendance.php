<?php
declare(strict_types=1);

require_once __DIR__ . '/AssignmentHistory.php';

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
                        e.nombre_espacio, p.nombre AS auxiliar_nombre, p.apellido AS auxiliar_apellido
                 FROM asignacion_sala_turno s
                 JOIN espacio_formativo e ON e.id_espacio = s.id_espacio
                 LEFT JOIN auxiliar_sala a ON a.id_auxiliar = s.id_auxiliar
                 LEFT JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
                 WHERE s.id_espacio = ? AND s.fecha_asignacion = ? AND s.turno = ? AND s.estado_cobertura = "Activa"'
            );
            $q->execute([$forceSpaceId, $today, $forceShift]);
            return $q->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        // For Pedagogical auxiliary, check active assignment under their id_voluntario
        $q = $this->db->prepare(
            'SELECT s.id_asignacion, s.id_espacio, s.id_auxiliar, s.fecha_asignacion, s.turno, s.estado_cobertura,
                    e.nombre_espacio, p.nombre AS auxiliar_nombre, p.apellido AS auxiliar_apellido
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

    public function ensureDirectoraCustody(int $userId, int $spaceId, string $shift): ?array
    {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) $this->db->beginTransaction();
        try {
            // Serialize creation for the same room before checking its assignment.
            $lock = $this->db->prepare('SELECT id_espacio FROM espacio_formativo WHERE id_espacio = ?' . ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : ''));
            $lock->execute([$spaceId]);
            $lock->fetchAll();
            $result = $this->findOrCreateDirectoraCustody($userId, $spaceId, $shift);
            if ($ownsTransaction) $this->db->commit();
            return $result;
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function findOrCreateDirectoraCustody(int $userId, int $spaceId, string $shift): ?array
    {
        $today = date('Y-m-d');
        $q = $this->db->prepare(
            'SELECT s.id_asignacion, s.id_espacio, s.id_auxiliar, s.fecha_asignacion, s.turno, s.estado_cobertura,
                    e.nombre_espacio
             FROM asignacion_sala_turno s
             JOIN espacio_formativo e ON e.id_espacio = s.id_espacio
             WHERE s.id_espacio = ? AND s.fecha_asignacion = ? AND s.turno = ? AND s.estado_cobertura = "Activa"
             ORDER BY s.id_asignacion DESC LIMIT 1'
        );
        $q->execute([$spaceId, $today, $shift]);
        $found = $q->fetch(PDO::FETCH_ASSOC);
        if ($found) return $found;

        $qSp = $this->db->prepare('SELECT id_espacio, nombre_espacio, turno FROM espacio_formativo WHERE id_espacio = ?');
        $qSp->execute([$spaceId]);
        $sp = $qSp->fetch(PDO::FETCH_ASSOC);
        if (!$sp) return null;

        $qAux = $this->db->query('SELECT id_auxiliar FROM auxiliar_sala LIMIT 1')->fetchColumn();
        if (!$qAux) {
            $qVol = $this->db->query('SELECT id_voluntario FROM personal_voluntario LIMIT 1')->fetchColumn();
            if ($qVol) {
                $this->db->prepare('INSERT INTO auxiliar_sala (id_voluntario) VALUES (?)')->execute([(int)$qVol]);
                $qAux = (int)$this->db->lastInsertId();
            }
        }

        if ($qAux) {
            $ins = $this->db->prepare(
                'INSERT INTO asignacion_sala_turno (id_auxiliar, id_espacio, fecha_asignacion, turno, estado_cobertura, asignado_por_directora)
                 VALUES (?, ?, ?, ?, "Activa", ?)'
            );
            $ins->execute([(int)$qAux, $spaceId, $today, $shift, $userId]);
            $newId = (int)$this->db->lastInsertId();
            $snapshot = $this->db->prepare('SELECT * FROM asignacion_sala_turno WHERE id_asignacion = ?');
            $snapshot->execute([$newId]);
            (new AssignmentHistory($this->db))->append(null, $snapshot->fetch(PDO::FETCH_ASSOC), $userId);
            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $audit->execute([
                $userId,
                'Asignacion Automatica Custodia',
                'asignacion_sala_turno',
                $newId,
                json_encode([
                    'id_espacio' => (int)$sp['id_espacio'],
                    'nombre_espacio' => $sp['nombre_espacio'],
                    'id_auxiliar' => (int)$qAux,
                    'fecha' => $today,
                    'turno' => $shift,
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]);
            return [
                'id_asignacion' => $newId,
                'id_espacio' => (int)$sp['id_espacio'],
                'id_auxiliar' => (int)$qAux,
                'fecha_asignacion' => $today,
                'turno' => $shift,
                'estado_cobertura' => 'Activa',
                'nombre_espacio' => $sp['nombre_espacio'],
            ];
        }
        return null;
    }

    public function allSpacesOverview(string $date): array
    {
        $q = $this->db->query("SELECT id_espacio, nombre_espacio, tipo_espacio, turno, cupo_maximo, cupo_disponible FROM espacio_formativo WHERE activo = 1 ORDER BY id_espacio ASC");
        $spaces = $q ? $q->fetchAll(PDO::FETCH_ASSOC) : [];
        foreach ($spaces as &$s) {
            $spaceId = (int)$s['id_espacio'];

            // Custodia activa
            $qCust = $this->db->prepare(
                "SELECT s.id_asignacion, s.estado_cobertura, p.nombre, p.apellido, p.telefono_whatsapp
                 FROM asignacion_sala_turno s
                 JOIN auxiliar_sala a ON a.id_auxiliar = s.id_auxiliar
                 JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
                 WHERE s.id_espacio = ? AND s.fecha_asignacion = ? AND s.estado_cobertura = 'Activa'
                 ORDER BY s.id_asignacion DESC LIMIT 1"
            );
            $qCust->execute([$spaceId, $date]);
            $s['asignacion'] = $qCust->fetch(PDO::FETCH_ASSOC) ?: null;

            // Matriculados
            $qMat = $this->db->prepare(
                "SELECT COUNT(*) FROM matricula m JOIN infante i ON i.id_infante = m.id_infante WHERE m.id_espacio = ? AND m.estado_matricula = 'Vigente' AND i.estado_expediente = 'Activo'"
            );
            $qMat->execute([$spaceId]);
            $s['total_matriculados'] = (int)$qMat->fetchColumn();

            // Asistencias tomadas hoy
            $qAtt = $this->db->prepare(
                "SELECT a.estado_presentismo, COUNT(*) as cnt
                 FROM matricula m
                 JOIN asistencia_infante a ON a.id_matricula = m.id_matricula AND a.fecha = ?
                 WHERE m.id_espacio = ? AND m.estado_matricula = 'Vigente'
                 GROUP BY a.estado_presentismo"
            );
            $qAtt->execute([$date, $spaceId]);
            $attCounts = $qAtt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
            $s['presentes'] = (int)($attCounts['Presente'] ?? 0);
            $s['ausentes'] = (int)($attCounts['Ausente'] ?? 0);
            $s['justificados'] = (int)($attCounts['Justificado'] ?? 0);

            // Alergias en esta salita
            $qAlg = $this->db->prepare(
                "SELECT COUNT(DISTINCT f.id_infante)
                 FROM matricula m
                 JOIN ficha_medica f ON f.id_infante = m.id_infante
                 JOIN alergia_infante al ON al.id_ficha = f.id_ficha
                 WHERE m.id_espacio = ? AND m.estado_matricula = 'Vigente' AND (al.activa IS NULL OR al.activa = 1)"
            );
            $qAlg->execute([$spaceId]);
            $s['alergicos'] = (int)$qAlg->fetchColumn();
        }
        unset($s);
        return $spaces;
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
            "SELECT f.id_infante,
                    al.alergeno AS alergeno_prohibido,
                    al.menu_sustituto_indicado AS dieta_sustituta,
                    al.severidad AS nivel_gravedad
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

    public function saveAttendance(int $idAsignacionCustodia, array $presentismoData, int $userId, string $effectiveRole = 'SuperAdmin'): array
    {
        $today = date('Y-m-d');
        $nowTime = date('H:i:s');

        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';

            // Verify custody assignment exists
            $qCust = $this->db->prepare(
                'SELECT s.id_asignacion, s.id_espacio, s.id_auxiliar, s.fecha_asignacion,
                        s.turno, s.estado_cobertura, e.nombre_espacio
                 FROM asignacion_sala_turno s
                 JOIN espacio_formativo e ON e.id_espacio = s.id_espacio
                 WHERE s.id_asignacion = ? AND s.estado_cobertura = "Activa"' . ($mysql ? ' FOR UPDATE' : '')
            );
            $qCust->execute([$idAsignacionCustodia]);
            $custodia = $qCust->fetch(PDO::FETCH_ASSOC);

            if (!$custodia) {
                throw new DomainException('No posee una salita asignada por la Dirección en el turno actual (CU-12).');
            }

            if ($effectiveRole !== 'SuperAdmin') {
                $lock = $mysql ? ' FOR UPDATE' : '';
                $owner = $this->db->prepare("SELECT p.id_voluntario FROM auxiliar_sala a JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario WHERE a.id_auxiliar = ? AND p.id_usuario = ? AND p.activo = 1" . $lock);
                $owner->execute([(int)$custodia['id_auxiliar'], $userId]);
                if (!$owner->fetchColumn() || $custodia['fecha_asignacion'] !== $today || !in_array($custodia['turno'], ['Manana', 'Tarde'], true)) {
                    throw new DomainException('No posee una salita asignada por la Dirección en el turno actual (CU-12).');
                }
                $enrollment = $this->db->prepare("SELECT m.id_matricula FROM matricula m JOIN infante i ON i.id_infante = m.id_infante WHERE m.id_matricula = ? AND m.id_espacio = ? AND m.estado_matricula = 'Vigente' AND i.estado_expediente = 'Activo'" . $lock);
                foreach ($presentismoData as $id => $state) {
                    if (!ctype_digit((string)$id) || (int)$id <= 0) throw new DomainException('Matrícula fuera de la sala asignada.');
                    $enrollment->execute([(int)$id, (int)$custodia['id_espacio']]);
                    if (!$enrollment->fetchColumn()) throw new DomainException('Matrícula fuera de la sala asignada.');
                }
            }

            $countGuardados = 0;
            $eventos = [];
            $appendEvent = $this->db->prepare(
                'INSERT INTO asistencia_evento
                 (id_asistencia, id_usuario, fecha, hora_registro, estado_presentismo,
                  id_asignacion, id_auxiliar, id_espacio, fecha_asignacion, turno, estado_cobertura)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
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
                    $asistId = (int)$this->db->lastInsertId();
                }
                // Snapshot the locked assignment and the state actually persisted in this operation.
                // Never infer a recorder or a past version for legacy attendance rows.
                $appendEvent->execute([
                    (int)$asistId, $userId, $today, $nowTime, $estado,
                    $custodia['id_asignacion'], $custodia['id_auxiliar'], $custodia['id_espacio'],
                    $custodia['fecha_asignacion'], $custodia['turno'], $custodia['estado_cobertura'],
                ]);
                $eventos[] = ['id_asistencia' => (int)$asistId, 'id_evento' => (int)$this->db->lastInsertId()];
                $countGuardados++;
            }

            // Trigger CU-36: Update OrdenComedor in real-time atomically with emission audit
            $orden = $this->emitKitchenOrder($today, $custodia['turno'], $userId);

            $qOrd = $this->db->prepare('SELECT id_orden FROM orden_comedor WHERE fecha = ? AND turno = ?');
            $qOrd->execute([$today, $custodia['turno']]);
            $idOrden = (int)$qOrd->fetchColumn();

            // Audit
            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $detail = json_encode([
                'salita' => $custodia['nombre_espacio'],
                'turno' => $custodia['turno'],
                'asistencias_cargadas' => $countGuardados,
                'eventos' => $eventos,
                'orden_comedor' => [
                    'id_orden' => $idOrden,
                    'fecha' => $today,
                    'turno' => $custodia['turno'],
                    'total_presentes' => $orden['total_presentes'],
                    'raciones_estandar' => $orden['raciones_estandar'],
                    'raciones_especiales' => $orden['raciones_especiales'],
                ],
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

    public function previewKitchenOrder(string $date, string $turno): array
    {
        return $this->computeReport($date, $turno);
    }

    public function kitchenPresentRoster(string $date, string $turno): array
    {
        $q = $this->db->prepare(
            "SELECT a.id_asistencia, i.nombre, i.apellido, e.nombre_espacio,
                    EXISTS (SELECT 1 FROM ficha_medica f
                            JOIN alergia_infante al ON al.id_ficha = f.id_ficha AND al.activa = 1
                            WHERE f.id_infante = m.id_infante) AS especial
             FROM asistencia_infante a
             JOIN matricula m ON m.id_matricula = a.id_matricula
             JOIN infante i ON i.id_infante = m.id_infante
             JOIN asignacion_sala_turno s ON s.id_asignacion = a.id_asignacion_custodia
             JOIN espacio_formativo e ON e.id_espacio = s.id_espacio
             WHERE a.fecha = ? AND s.turno = ? AND a.estado_presentismo = 'Presente'
             ORDER BY e.nombre_espacio, i.apellido, i.nombre, a.id_asistencia"
        );
        $q->execute([$date, $turno]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function kitchenBreakdownByRoom(string $date, string $turno): array
    {
        $qPres = $this->db->prepare(
            "SELECT e.id_espacio, e.nombre_espacio, s.turno, m.id_infante
             FROM asistencia_infante a
             JOIN matricula m ON m.id_matricula = a.id_matricula
             JOIN asignacion_sala_turno s ON s.id_asignacion = a.id_asignacion_custodia
             JOIN espacio_formativo e ON e.id_espacio = s.id_espacio
             WHERE a.fecha = ? AND s.turno = ? AND a.estado_presentismo = 'Presente'
             ORDER BY e.nombre_espacio ASC"
        );
        $qPres->execute([$date, $turno]);
        $rows = $qPres->fetchAll(PDO::FETCH_ASSOC);

        $allergicIds = [];
        if ($rows !== []) {
            $ids = array_values(array_unique(array_map('intval', array_column($rows, 'id_infante'))));
            $in = implode(',', $ids);
            $qAlg = $this->db->query(
                "SELECT DISTINCT f.id_infante
                 FROM ficha_medica f
                 JOIN alergia_infante al ON al.id_ficha = f.id_ficha AND al.activa = 1
                 WHERE f.id_infante IN ($in)"
            );
            foreach ($qAlg->fetchAll(PDO::FETCH_COLUMN) as $aid) {
                $allergicIds[(int)$aid] = true;
            }
        }

        $rooms = [];
        foreach ($rows as $r) {
            $eid = (int)$r['id_espacio'];
            if (!isset($rooms[$eid])) {
                $rooms[$eid] = [
                    'nombre_espacio' => (string)$r['nombre_espacio'],
                    'turno' => (string)$r['turno'],
                    'presentes' => 0,
                    'estandar' => 0,
                    'especiales' => 0,
                ];
            }
            $rooms[$eid]['presentes']++;
            if (isset($allergicIds[(int)$r['id_infante']])) {
                $rooms[$eid]['especiales']++;
            } else {
                $rooms[$eid]['estandar']++;
            }
        }
        return array_values($rooms);
    }

    public function emitKitchenOrder(string $date, string $turno, int $userId): array
    {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
            $lock = $mysql ? ' FOR UPDATE' : '';
            require_once __DIR__ . '/AdminAccessPolicy.php';
            // Lock the account before the policy lookup when the database supports row locks.
            $account = $this->db->prepare('SELECT id_usuario FROM usuario WHERE id_usuario = ?' . $lock);
            $account->execute([$userId]);
            $account->fetchColumn();
            $admin = (new AdminAccessPolicy($this->db))->actorCanAdmin($userId);
            $qAct = $this->db->prepare("SELECT id_voluntario FROM personal_voluntario WHERE id_usuario = ? AND activo = 1 AND funcion_operativa = 'Auxiliar de Sala'" . $lock);
            $qAct->execute([$userId]);
            if (!$admin && !$qAct->fetchColumn()) {
                throw new DomainException('Acceso denegado: se requiere una cuenta administrativa o personal auxiliar activo.');
            }

            $report = $this->computeReport($date, $turno);
            $idOrden = $this->persistOrder($date, $turno, $report);

            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $detail = json_encode([
                'id_orden' => $idOrden,
                'fecha' => $date,
                'turno' => $turno,
                'total_presentes' => $report['total_presentes'],
                'raciones_estandar' => $report['raciones_estandar'],
                'raciones_especiales' => $report['raciones_especiales'],
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            $audit->execute([
                $userId,
                'Emitir Orden Comedor',
                'orden_comedor',
                $idOrden,
                $detail,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            if ($ownsTransaction) {
                $this->db->commit();
            }

            return $report;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function computeKitchenOrder(string $date, string $turno): array
    {
        $report = $this->computeReport($date, $turno);
        $this->persistOrder($date, $turno, $report);
        return $report;
    }

    private function computeReport(string $date, string $turno): array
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
        $infantesEspeciales = [];

        if ($totalPresentes > 0) {
            $idsInfantes = array_column($presentes, 'id_infante');
            $inClause = implode(',', array_map('intval', $idsInfantes));

            $qAlergias = $this->db->query(
                "SELECT f.id_infante,
                        al.alergeno AS alergeno_prohibido,
                        al.menu_sustituto_indicado AS dieta_sustituta,
                        al.severidad AS nivel_gravedad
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
                    $infantesEspeciales[$id] = true;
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

        // Each child receives one ration; retain every allergy in the warning list.
        $totalEspeciales = count($infantesEspeciales);
        $totalEstandar = max(0, $totalPresentes - $totalEspeciales);

        return [
            'fecha' => $date,
            'turno' => $turno,
            'total_presentes' => $totalPresentes,
            'raciones_estandar' => $totalEstandar,
            'raciones_especiales' => $totalEspeciales,
            'alertas_dieta' => $especiales,
        ];
    }

    private function persistOrder(string $date, string $turno, array $report): int
    {
        $qCheck = $this->db->prepare('SELECT id_orden FROM orden_comedor WHERE fecha = ? AND turno = ?');
        $qCheck->execute([$date, $turno]);
        $idOrden = $qCheck->fetchColumn();

        $detalleJson = json_encode($report['alertas_dieta'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if ($idOrden) {
            $upd = $this->db->prepare(
                'UPDATE orden_comedor
                 SET total_presentes = ?, raciones_estandar = ?, raciones_especiales_alergia = ?, detalle_alertas_nominales = ?, generado_en = CURRENT_TIMESTAMP
                 WHERE id_orden = ?'
            );
            $upd->execute([
                $report['total_presentes'],
                $report['raciones_estandar'],
                $report['raciones_especiales'],
                $detalleJson,
                (int)$idOrden
            ]);
            return (int)$idOrden;
        }

        $ins = $this->db->prepare(
            'INSERT INTO orden_comedor (fecha, turno, total_presentes, raciones_estandar, raciones_especiales_alergia, detalle_alertas_nominales)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $date,
            $turno,
            $report['total_presentes'],
            $report['raciones_estandar'],
            $report['raciones_especiales'],
            $detalleJson
        ]);
        return (int)$this->db->lastInsertId();
    }
}
