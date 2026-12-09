<?php
declare(strict_types=1);

require_once __DIR__ . '/AssignmentHistory.php';
require_once __DIR__ . '/DirectorPolicy.php';
require_once __DIR__ . '/AdminAccessPolicy.php';

final class RoomShiftAssignment
{
    public const SHIFTS = ['Manana', 'Tarde'];

    public function __construct(private PDO $db) {}

    public function board(string $date, string $shift): array
    {
        $this->validateParams($date, $shift);

        // Fetch all rooms
        $roomsStmt = $this->db->query('SELECT id_espacio, nombre_espacio, cupo_maximo FROM espacio_formativo ORDER BY id_espacio');
        $rooms = $roomsStmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch assignments for date and shift
        $asigStmt = $this->db->prepare(
            'SELECT s.id_asignacion, s.id_espacio, s.id_auxiliar, s.estado_cobertura,
                    p.id_voluntario, p.nombre, p.apellido, p.telefono_whatsapp
             FROM asignacion_sala_turno s
             JOIN auxiliar_sala a ON a.id_auxiliar = s.id_auxiliar
             JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
             WHERE s.fecha_asignacion = ? AND s.turno = ?'
        );
        $asigStmt->execute([$date, $shift]);
        $assignments = [];
        foreach ($asigStmt->fetchAll(PDO::FETCH_ASSOC) as $a) {
            $assignments[(int)$a['id_espacio']] = $a;
        }

        // Fetch active auxiliaries
        $auxStmt = $this->db->query(
            "SELECT a.id_auxiliar, p.id_voluntario, p.nombre, p.apellido, p.dni
             FROM auxiliar_sala a
             JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
             WHERE p.activo = 1 AND p.funcion_operativa = 'Auxiliar de Sala'
             ORDER BY p.apellido, p.nombre"
        );
        $auxiliaries = $auxStmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate weekday in Spanish for availability check
        $dayOfWeek = (int)(new DateTimeImmutable($date))->format('N');
        $daysMap = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miercoles', 4 => 'Jueves', 5 => 'Viernes'];
        $diaSemana = $daysMap[$dayOfWeek] ?? null;

        // Check availability for each auxiliary on this day & shift
        $availableMap = [];
        if ($diaSemana !== null) {
            $availStmt = $this->db->prepare(
                'SELECT id_auxiliar, disponible FROM disponibilidad_auxiliar WHERE dia_semana = ? AND turno = ?'
            );
            $availStmt->execute([$diaSemana, $shift]);
            foreach ($availStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $availableMap[(int)$row['id_auxiliar']] = (int)$row['disponible'];
            }
        }

        foreach ($auxiliaries as &$aux) {
            $auxId = (int)$aux['id_auxiliar'];
            $aux['disponible'] = $availableMap[$auxId] ?? 0;
        }
        unset($aux);

        // Optional habitual assignments per room+shift
        $habitualMap = [];
        try {
            $habStmt = $this->db->prepare(
                'SELECT h.id_habitual, h.id_espacio, h.id_auxiliar, p.id_voluntario, p.nombre, p.apellido, p.activo
                 FROM asignacion_habitual_sala h
                 JOIN auxiliar_sala a ON a.id_auxiliar = h.id_auxiliar
                 JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
                 WHERE h.turno = ? AND p.activo = 1'
            );
            $habStmt->execute([$shift]);
            foreach ($habStmt->fetchAll(PDO::FETCH_ASSOC) as $h) {
                $habitualMap[(int)$h['id_espacio']] = $h;
            }
        } catch (Throwable) {
            $habitualMap = [];
        }

        // Optional absence notices for date+shift
        $absenceMap = [];
        try {
            $absStmt = $this->db->prepare(
                "SELECT id_auxiliar, tipo_novedad, motivo, estado
                 FROM aviso_inasistencia
                 WHERE fecha_ausencia = ? AND turno = ? AND estado IN ('Vigente', 'Cancelación Pendiente de Revisión', 'Aprobada')"
            );
            $absStmt->execute([$date, $shift]);
            foreach ($absStmt->fetchAll(PDO::FETCH_ASSOC) as $ab) {
                $absenceMap[(int)$ab['id_auxiliar']] = $ab;
            }
        } catch (Throwable) {
            $absenceMap = [];
        }

        foreach ($auxiliaries as &$aux) {
            $auxId = (int)$aux['id_auxiliar'];
            $aux['aviso_ausencia'] = $absenceMap[$auxId] ?? null;
        }
        unset($aux);

        return [
            'fecha' => $date,
            'turno' => $shift,
            'dia_semana' => $diaSemana,
            'salitas' => array_map(function($r) use ($assignments, $habitualMap, $availableMap, $absenceMap, $diaSemana) {
                $id = (int)$r['id_espacio'];
                $explicit = $assignments[$id] ?? null;
                $habitual = $habitualMap[$id] ?? null;
                $r['asignacion'] = $explicit;
                $r['habitual'] = $habitual;

                $effective = null;
                $isTemporal = false;
                $uncoveredReason = '';
                $statusKind = 'uncovered'; // 'habitual' | 'temporal' | 'uncovered'

                if ($explicit) {
                    if ($explicit['estado_cobertura'] === 'Activa') {
                        $effective = $explicit;
                        $isTemporal = ($habitual === null || (int)$habitual['id_auxiliar'] !== (int)$explicit['id_auxiliar']);
                        $statusKind = $isTemporal ? 'temporal' : 'habitual';
                    } else {
                        $uncoveredReason = 'Cobertura del día marcada como ' . (string)$explicit['estado_cobertura'];
                    }
                } elseif ($habitual) {
                    $habAuxId = (int)$habitual['id_auxiliar'];
                    $abs = $absenceMap[$habAuxId] ?? null;
                    $isAvail = ($diaSemana === null) || (($availableMap[$habAuxId] ?? 0) === 1);
                    if ($abs && $abs['tipo_novedad'] === 'Inasistencia Total') {
                        $uncoveredReason = 'Ausencia avisada de ' . $habitual['apellido'] . ', ' . $habitual['nombre'] . ' (' . $abs['motivo'] . ')';
                    } elseif (!$isAvail) {
                        $uncoveredReason = $habitual['apellido'] . ', ' . $habitual['nombre'] . ' (habitual) sin disponibilidad declarada hoy';
                    } else {
                        $effective = [
                            'id_asignacion' => 0,
                            'id_espacio' => $id,
                            'id_auxiliar' => $habAuxId,
                            'estado_cobertura' => 'Activa',
                            'id_voluntario' => $habitual['id_voluntario'],
                            'nombre' => $habitual['nombre'],
                            'apellido' => $habitual['apellido'],
                        ];
                        $statusKind = 'habitual';
                    }
                } else {
                    $uncoveredReason = 'Sin asignación habitual ni cobertura para este turno';
                }

                $r['cobertura_efectiva'] = $effective;
                $r['es_temporal'] = $isTemporal;
                $r['estado_tablero'] = $statusKind;
                $r['motivo_descubierta'] = $uncoveredReason;
                return $r;
            }, $rooms),
            'auxiliares' => $auxiliaries,
        ];
    }

    public function assign(int $espacioId, string $date, string $shift, int $auxiliarId, int $directoraUserId, bool $forzar = false): int
    {
        $this->validateParams($date, $shift);

        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';

            $actor = $this->db->prepare('SELECT id_usuario FROM usuario WHERE id_usuario = ?' . ($mysql ? ' FOR UPDATE' : ''));
            $actor->execute([$directoraUserId]);
            $actor->fetchAll(PDO::FETCH_COLUMN);
            if (!(new AdminAccessPolicy($this->db))->actorCanAdmin($directoraUserId)) {
                throw new DomainException('Solo la Directora activa puede asignar auxiliares.');
            }

            // 1. Lock space and auxiliary
            $qEspacio = $this->db->prepare('SELECT id_espacio, nombre_espacio FROM espacio_formativo WHERE id_espacio = ?' . ($mysql ? ' FOR UPDATE' : ''));
            $qEspacio->execute([$espacioId]);
            $espacio = $qEspacio->fetch(PDO::FETCH_ASSOC);
            if (!$espacio) throw new OutOfBoundsException('Salita no encontrada.');

            $qAux = $this->db->prepare(
                "SELECT a.id_auxiliar, p.id_voluntario, p.nombre, p.apellido, p.activo, p.funcion_operativa
                 FROM auxiliar_sala a
                 JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
                 WHERE a.id_auxiliar = ?" . ($mysql ? ' FOR UPDATE' : '')
            );
            $qAux->execute([$auxiliarId]);
            $aux = $qAux->fetch(PDO::FETCH_ASSOC);
            if (!$aux || !(int)$aux['activo'] || $aux['funcion_operativa'] !== 'Auxiliar de Sala') {
                throw new DomainException('La persona seleccionada no es una Auxiliar de Sala activa.');
            }

            // 2. Collision check: Is the auxiliary already actively assigned to another room on the same date and shift?
            $qCol = $this->db->prepare(
                "SELECT s.id_asignacion, e.nombre_espacio
                 FROM asignacion_sala_turno s
                 JOIN espacio_formativo e ON e.id_espacio = s.id_espacio
                 WHERE s.id_auxiliar = ? AND s.fecha_asignacion = ? AND s.turno = ? AND s.estado_cobertura = 'Activa' AND s.id_espacio != ?" . ($mysql ? ' FOR UPDATE' : '')
            );
            $qCol->execute([$auxiliarId, $date, $shift, $espacioId]);
            $colision = $qCol->fetch(PDO::FETCH_ASSOC);
            if ($colision) {
                throw new DomainException("Colisión horaria: la auxiliar ya está asignada a {$colision['nombre_espacio']} en el mismo turno.");
            }

            // 3. Availability check: Did auxiliary declare availability?
            $dayOfWeek = (int)(new DateTimeImmutable($date))->format('N');
            $daysMap = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miercoles', 4 => 'Jueves', 5 => 'Viernes'];
            $diaSemana = $daysMap[$dayOfWeek] ?? null;
            if ($diaSemana !== null && !$forzar) {
                $qAvail = $this->db->prepare('SELECT disponible FROM disponibilidad_auxiliar WHERE id_auxiliar = ? AND dia_semana = ? AND turno = ?');
                $qAvail->execute([$auxiliarId, $diaSemana, $shift]);
                $disp = $qAvail->fetchColumn();
                if ($disp === false || (int)$disp !== 1) {
                    throw new DomainException('La auxiliar no tiene disponibilidad declarada para este turno. Confirme si desea forzar la asignación excepcional.');
                }
            }

            // 4. Existing assignment on this room for this date and shift?
            $qExisting = $this->db->prepare(
                "SELECT id_asignacion, id_auxiliar, id_espacio, fecha_asignacion, turno, estado_cobertura, asignado_por_directora
                 FROM asignacion_sala_turno
                 WHERE id_espacio = ? AND fecha_asignacion = ? AND turno = ?" . ($mysql ? ' FOR UPDATE' : '')
            );
            $qExisting->execute([$espacioId, $date, $shift]);
            $existing = $qExisting->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $asigId = (int)$existing['id_asignacion'];
                $upd = $this->db->prepare(
                    "UPDATE asignacion_sala_turno
                     SET id_auxiliar = ?, estado_cobertura = 'Activa', asignado_por_directora = ?
                     WHERE id_asignacion = ?"
                );
                $upd->execute([$auxiliarId, $directoraUserId, $asigId]);
            } else {
                $ins = $this->db->prepare(
                    "INSERT INTO asignacion_sala_turno (id_auxiliar, id_espacio, fecha_asignacion, turno, estado_cobertura, asignado_por_directora)
                     VALUES (?, ?, ?, ?, 'Activa', ?)"
                );
                $ins->execute([$auxiliarId, $espacioId, $date, $shift, $directoraUserId]);
                $asigId = (int)$this->db->lastInsertId();
            }

            $qSnapshot = $this->db->prepare('SELECT id_asignacion, id_auxiliar, id_espacio, fecha_asignacion, turno, estado_cobertura, asignado_por_directora FROM asignacion_sala_turno WHERE id_asignacion = ?');
            $qSnapshot->execute([$asigId]);
            (new AssignmentHistory($this->db))->append($existing ?: null, $qSnapshot->fetch(PDO::FETCH_ASSOC), $directoraUserId);

            // 5. Resolve any pending 'Sala Descubierta' alerts for this room, date, and shift
            $msgPattern = "%{$espacio['nombre_espacio']}%{$date}%{$shift}%";
            $updAlert = $this->db->prepare(
                "UPDATE alerta_sistema SET leida = 1 WHERE tipo_alerta = 'Sala Descubierta' AND leida = 0 AND mensaje LIKE ?"
            );
            $updAlert->execute([$msgPattern]);

            // 6. Audit log
            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $detail = json_encode([
                'salita' => $espacio['nombre_espacio'],
                'fecha' => $date,
                'turno' => $shift,
                'auxiliar' => "{$aux['apellido']}, {$aux['nombre']}",
                'forzada' => $forzar,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            $audit->execute([
                $directoraUserId,
                'Asignar Auxiliar Sala',
                'asignacion_sala_turno',
                $asigId,
                $detail,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $this->db->commit();
            return $asigId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function setHabitual(int $espacioId, string $shift, int $auxiliarId, int $directoraUserId): void
    {
        if (!in_array($shift, self::SHIFTS, true)) {
            throw new InvalidArgumentException('Turno inválido.');
        }
        if (!(new AdminAccessPolicy($this->db))->actorCanAdmin($directoraUserId)) {
            throw new DomainException('Solo la Directora activa puede modificar asignaciones habituales.');
        }
        $habReady = false;
        try {
            $this->db->query('SELECT 1 FROM asignacion_habitual_sala LIMIT 1');
            $habReady = true;
        } catch (Throwable) {
        }
        if (!$habReady) {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
            $pk = $mysql ? 'INTEGER PRIMARY KEY AUTO_INCREMENT' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
            try {
                $this->db->exec(
                    "CREATE TABLE IF NOT EXISTS asignacion_habitual_sala (
                        id_habitual {$pk},
                        id_espacio INTEGER NOT NULL,
                        turno VARCHAR(20) NOT NULL,
                        id_auxiliar INTEGER NOT NULL,
                        actualizado_por INTEGER NOT NULL,
                        actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        UNIQUE (id_espacio, turno)
                    )"
                );
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? null) === 1142) {
                    throw new DomainException('Falta crear la tabla asignacion_habitual_sala en MySQL (migración 037).');
                }
                throw $e;
            }
        }

        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
            $actor = $this->db->prepare('SELECT id_usuario FROM usuario WHERE id_usuario = ?' . ($mysql ? ' FOR UPDATE' : ''));
            $actor->execute([$directoraUserId]);
            $actor->fetchAll(PDO::FETCH_COLUMN);
            /** @phpstan-ignore booleanNot.alwaysFalse */
            if (!(new AdminAccessPolicy($this->db))->actorCanAdmin($directoraUserId)) {
                throw new DomainException('Solo la Directora activa puede modificar asignaciones habituales.');
            }
            $qEsp = $this->db->prepare('SELECT id_espacio, nombre_espacio FROM espacio_formativo WHERE id_espacio = ?');
            $qEsp->execute([$espacioId]);
            $espacio = $qEsp->fetch(PDO::FETCH_ASSOC);
            if (!$espacio) throw new OutOfBoundsException('Salita no encontrada.');

            $qAux = $this->db->prepare(
                "SELECT a.id_auxiliar, p.nombre, p.apellido, p.activo, p.funcion_operativa
                 FROM auxiliar_sala a
                 JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
                 WHERE a.id_auxiliar = ?"
            );
            $qAux->execute([$auxiliarId]);
            $aux = $qAux->fetch(PDO::FETCH_ASSOC);
            if (!$aux || !(int)$aux['activo'] || $aux['funcion_operativa'] !== 'Auxiliar de Sala') {
                throw new DomainException('La persona seleccionada no es una Auxiliar de Sala activa.');
            }

            $qEx = $this->db->prepare('SELECT id_habitual FROM asignacion_habitual_sala WHERE id_espacio = ? AND turno = ?');
            $qEx->execute([$espacioId, $shift]);
            $habId = $qEx->fetchColumn();
            if ($habId !== false) {
                $this->db->prepare('UPDATE asignacion_habitual_sala SET id_auxiliar = ?, actualizado_por = ?, actualizado_en = CURRENT_TIMESTAMP WHERE id_habitual = ?')
                    ->execute([$auxiliarId, $directoraUserId, (int)$habId]);
            } else {
                $this->db->prepare('INSERT INTO asignacion_habitual_sala (id_espacio, turno, id_auxiliar, actualizado_por) VALUES (?, ?, ?, ?)')
                    ->execute([$espacioId, $shift, $auxiliarId, $directoraUserId]);
                $habId = (int)$this->db->lastInsertId();
            }

            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([
                $directoraUserId,
                'Asignar Habitual Sala',
                'asignacion_habitual_sala',
                (int)$habId,
                json_encode([
                    'salita' => $espacio['nombre_espacio'],
                    'turno' => $shift,
                    'auxiliar' => "{$aux['apellido']}, {$aux['nombre']}",
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function validateParams(string $date, string $shift): void
    {
        if (!preg_match('/^[0-9]{4}-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12][0-9]|3[01])$/D', $date)) {
            throw new InvalidArgumentException('Fecha inválida. Debe ser YYYY-MM-DD.');
        }
        if (!in_array($shift, self::SHIFTS, true)) {
            throw new InvalidArgumentException('Turno inválido.');
        }
    }
}
