<?php
declare(strict_types=1);

final class SpaceRegistry
{
    public const INACTIVATION_REASON = 'Sala inactivada - Falta asignar sala';

    public function __construct(private PDO $db) {}

    public function db(): PDO
    {
        return $this->db;
    }

    /**
     * Collects operational details per room (habitual/temporal custody, active infants, waitlist)
     * and active auxiliaries. Fails closed per section if optional tables are absent in minimal fixtures.
     */
    public function operationalDetails(): array
    {
        $auxiliares = $this->safeFetchAll(
            "SELECT a.id_auxiliar, p.nombre, p.apellido, p.funcion_operativa
             FROM auxiliar_sala a
             JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
             WHERE p.activo = 1
             ORDER BY p.apellido, p.nombre"
        );

        $habitualBySpace = [];
        foreach ($this->safeFetchAll(
            "SELECT h.id_espacio, h.turno, h.id_auxiliar, p.nombre, p.apellido
             FROM asignacion_habitual_sala h
             JOIN auxiliar_sala a ON a.id_auxiliar = h.id_auxiliar
             JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario"
        ) as $r) {
            $habitualBySpace[(int)$r['id_espacio']] = [
                'id_auxiliar' => (int)$r['id_auxiliar'],
                'nombre' => (string)$r['nombre'],
                'apellido' => (string)$r['apellido'],
                'turno' => (string)$r['turno'],
            ];
        }

        $todayBySpace = [];
        foreach ($this->safeFetchAll(
            "SELECT s.id_asignacion, s.id_espacio, s.id_auxiliar, s.turno, p.nombre, p.apellido
             FROM asignacion_sala_turno s
             JOIN auxiliar_sala a ON a.id_auxiliar = s.id_auxiliar
             JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
             WHERE s.fecha_asignacion = ? AND s.estado_cobertura = 'Activa'
             ORDER BY s.id_asignacion DESC",
            [date('Y-m-d')]
        ) as $r) {
            $sid = (int)$r['id_espacio'];
            if (!isset($todayBySpace[$sid])) {
                $todayBySpace[$sid] = [
                    'id_asignacion' => (int)$r['id_asignacion'],
                    'id_auxiliar' => (int)$r['id_auxiliar'],
                    'nombre' => (string)$r['nombre'],
                    'apellido' => (string)$r['apellido'],
                    'turno' => (string)$r['turno'],
                ];
            }
        }

        $infantsBySpace = [];
        $tz = new DateTimeZone('America/Argentina/Buenos_Aires');
        $now = new DateTimeImmutable('now', $tz);
        foreach ($this->safeFetchAll(
            "SELECT m.id_espacio, i.id_infante, i.nombre, i.apellido, i.dni, i.fecha_nacimiento, i.observaciones_pedagogicas
             FROM matricula m
             JOIN infante i ON i.id_infante = m.id_infante
             WHERE m.estado_matricula = 'Vigente' AND i.estado_expediente <> 'Baja Logica'
             ORDER BY i.apellido, i.nombre"
        ) as $r) {
            $edad = null;
            if (!empty($r['fecha_nacimiento']) && $r['fecha_nacimiento'] !== '0000-00-00') {
                try {
                    $edad = $now->diff(new DateTimeImmutable((string)$r['fecha_nacimiento'], $tz))->y;
                } catch (Throwable) {
                    $edad = null;
                }
            }
            $infantsBySpace[(int)$r['id_espacio']][] = [
                'id_infante' => (int)$r['id_infante'],
                'nombre' => (string)$r['nombre'],
                'apellido' => (string)$r['apellido'],
                'dni' => (string)$r['dni'],
                'edad' => $edad,
                'observacion' => mb_substr(trim((string)($r['observaciones_pedagogicas'] ?? '')), 0, 90),
            ];
        }

        $waitlistBySpace = [];
        foreach ($this->safeFetchAll(
            "SELECT le.id_espera, le.id_espacio_solicitado, le.id_infante, le.estado_espera, le.fecha_hora_inscripcion,
                    i.nombre, i.apellido, i.dni
             FROM lista_espera le
             JOIN infante i ON i.id_infante = le.id_infante
             WHERE le.estado_espera IN ('En Cola FIFO', 'Vacante Notificada')
             ORDER BY le.fecha_hora_inscripcion ASC, le.id_espera ASC"
        ) as $r) {
            $waitlistBySpace[(int)$r['id_espacio_solicitado']][] = [
                'id_espera' => (int)$r['id_espera'],
                'id_infante' => (int)$r['id_infante'],
                'nombre' => (string)$r['nombre'],
                'apellido' => (string)$r['apellido'],
                'dni' => (string)$r['dni'],
                'estado' => (string)$r['estado_espera'],
            ];
        }

        return [
            'auxiliares' => $auxiliares,
            'habitual' => $habitualBySpace,
            'today' => $todayBySpace,
            'infants' => $infantsBySpace,
            'waitlist' => $waitlistBySpace,
        ];
    }

    /**
     * @param array<int|string, mixed> $params
     * @return list<array<string, mixed>>
     */
    private function safeFetchAll(string $sql, array $params = []): array
    {
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param array<int|string> $rawIds
     * @return array{count:int, released_infants:int}
     */
    public function batchInactivate(array $rawIds, int $userId): array
    {
        return $this->batchToggleActive($rawIds, 0, $userId);
    }

    /**
     * @param array<int|string> $rawIds
     */
    public function batchReactivate(array $rawIds, int $userId): int
    {
        return $this->batchToggleActive($rawIds, 1, $userId)['count'];
    }

    /**
     * @param array<int|string> $rawIds
     * @return array{count:int, released_infants:int}
     */
    private function batchToggleActive(array $rawIds, int $targetActive, int $userId): array
    {
        $ids = self::normalizeIds($rawIds);
        $count = 0;
        $totalReleased = 0;
        $expectedCurrent = $targetActive === 0 ? 1 : 0;
        foreach ($ids as $id) {
            $q = $this->db->prepare('SELECT id_espacio, cupo_maximo, ratio_recomendado_auxiliar, activo FROM espacio_formativo WHERE id_espacio = ?');
            $q->execute([$id]);
            $room = $q->fetch(PDO::FETCH_ASSOC);
            if (!$room) {
                throw new InvalidArgumentException();
            }
            if ((int)$room['activo'] === $expectedCurrent) {
                $res = $this->update([
                    'id' => (string)$id,
                    'cupo' => (string)$room['cupo_maximo'],
                    'ratio' => (string)$room['ratio_recomendado_auxiliar'],
                    'activo' => (string)$targetActive,
                ], $userId);
                $count++;
                $totalReleased += (int)$res['released_infants'];
            }
        }
        return ['count' => $count, 'released_infants' => $totalReleased];
    }

    /**
     * @param array<int|string> $rawIds
     */
    public function batchDelete(array $rawIds, int $userId): int
    {
        $ids = self::normalizeIds($rawIds);
        if ($this->db->inTransaction()) {
            throw new LogicException('Se requiere una transacción propia.');
        }
        $this->db->beginTransaction();
        try {
            $deleted = 0;
            foreach ($ids as $id) {
                $q = $this->db->prepare('SELECT id_espacio, nombre_espacio FROM espacio_formativo WHERE id_espacio = ?');
                $q->execute([$id]);
                $room = $q->fetch(PDO::FETCH_ASSOC);
                if (!$room) {
                    throw new InvalidArgumentException();
                }
                $refs = [
                    ['matricula', 'id_espacio'],
                    ['asignacion_sala_turno', 'id_espacio'],
                    ['lista_espera', 'id_espacio_solicitado'],
                    ['asignacion_habitual_sala', 'id_espacio'],
                ];
                foreach ($refs as [$table, $col]) {
                    if ($this->hasTable($table)) {
                        $qc = $this->db->prepare("SELECT COUNT(*) FROM `$table` WHERE `$col` = ?");
                        $qc->execute([$id]);
                        if ((int)$qc->fetchColumn() > 0) {
                            throw new DomainException("No se puede eliminar físicamente \"{$room['nombre_espacio']}\" porque tiene historial de matrículas, custodia o lista de espera. Usá \"Dar de baja / Inactivar\".");
                        }
                    }
                }
                $this->db->prepare('DELETE FROM espacio_formativo WHERE id_espacio = ?')->execute([$id]);
                $this->audit($userId, $id, 'EliminarSala', "Eliminación física de sala sin historial ({$room['nombre_espacio']}).");
                $deleted++;
            }
            $this->db->commit();
            return $deleted;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<mixed> $rawIds
     * @return list<int>
     */
    private static function normalizeIds(array $rawIds): array
    {
        $ids = [];
        foreach ($rawIds as $raw) {
            $ids[] = self::positiveInteger(is_int($raw) ? (string)$raw : $raw);
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            throw new InvalidArgumentException();
        }
        return $ids;
    }

    public static function defaultProfile(string $type, string $name = ''): string
    {
        $suffix = $name !== '' ? " ({$name})" : '';
        return match ($type) {
            'Salita Maternal' => "Primera infancia y cuidado maternal integral{$suffix}.",
            'Taller Apoyo Escolar' => "Acompañamiento pedagógico y refuerzo escolar{$suffix}.",
            'Taller Comunitario' => "Integración comunitaria y actividades formativas{$suffix}.",
            default => "Espacio formativo institucional{$suffix}.",
        };
    }

    public function all(): array
    {
        $rows = $this->db->query(
            "SELECT e.*, (SELECT COUNT(*) FROM matricula m WHERE m.id_espacio=e.id_espacio AND m.estado_matricula='Vigente') AS ocupados
             FROM espacio_formativo e
             ORDER BY nombre_espacio, id_espacio"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['ocupados'] = (int) $row['ocupados'];
            $cupoMax = (int) $row['cupo_maximo'];
            $row['cupo_libre'] = max(0, $cupoMax - $row['ocupados']);
            $row['supera_cupo'] = $row['ocupados'] > $cupoMax;
            $ratio = self::positiveInteger((string) $row['ratio_recomendado_auxiliar']);
            $row['personas_recomendadas'] = intdiv($row['ocupados'], $ratio) + (int) ($row['ocupados'] % $ratio !== 0);
            $desc = trim((string) ($row['descripcion'] ?? ''));
            $row['descripcion'] = $desc;
            $row['perfil_espacio'] = $desc !== '' ? $desc : self::defaultProfile((string) $row['tipo_espacio'], (string) $row['nombre_espacio']);
            $dias = trim((string) ($row['dias_semana'] ?? ''));
            $ini = !empty($row['horario_inicio']) ? substr((string) $row['horario_inicio'], 0, 5) : '';
            $fin = !empty($row['horario_fin']) ? substr((string) $row['horario_fin'], 0, 5) : '';
            $dur = isset($row['duracion_horas']) ? (float) $row['duracion_horas'] : null;
            $row['dias_semana'] = $dias;
            $row['horario_inicio'] = $ini;
            $row['horario_fin'] = $fin;
            $row['duracion_horas'] = $dur;
            $parts = [];
            if ($dias !== '') $parts[] = $dias;
            if ($ini !== '' && $fin !== '') $parts[] = "{$ini}–{$fin} hs";
            if ($dur !== null && $dur > 0) {
                $durTxt = rtrim(rtrim(number_format($dur, 2, '.', ''), '0'), '.');
                $parts[] = "({$durTxt} hs)";
            }
            $row['horario_resumen'] = implode(' · ', $parts);
        }
        return $rows;
    }

    public static function validate(array $input): array
    {
        foreach (['nombre', 'tipo', 'turno', 'cupo'] as $key) {
            if (!is_string($input[$key] ?? null)) {
                throw new InvalidArgumentException();
            }
        }
        $name = trim($input['nombre']);
        $capacity = $input['cupo'];
        if ($name === '' || mb_strlen($name) > 80 || preg_match('/[\x00-\x1F\x7F]/', $input['nombre'])
            || !in_array($input['tipo'], ['Salita Maternal', 'Taller Apoyo Escolar', 'Taller Comunitario'], true)
            || !in_array($input['turno'], ['Manana', 'Tarde'], true)
            || !preg_match('/^[1-9][0-9]{0,9}$/D', $capacity)
            || (float) $capacity > 2147483647) {
            throw new InvalidArgumentException();
        }
        $description = self::validateDescription($input['descripcion'] ?? null);
        return [$name, $input['tipo'], $input['turno'], (int) $capacity, self::positiveInteger($input['ratio'] ?? '10'), $description];
    }

    private static function validateDescription(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value) || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            throw new InvalidArgumentException();
        }
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }
        if (mb_strlen($trimmed) > 255) {
            throw new InvalidArgumentException();
        }
        return $trimmed;
    }

    private static function positiveInteger(mixed $value): int
    {
        if (!is_string($value) || !preg_match('/^[1-9][0-9]{0,9}$/D', $value) || (float) $value > 2147483647) {
            throw new InvalidArgumentException();
        }
        return (int) $value;
    }

    private function hasColumn(string $table, string $column): bool
    {
        try {
            $driver = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'mysql') {
                $q = $this->db->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
                $q->execute([$column]);
                return (bool) $q->fetch(PDO::FETCH_ASSOC);
            }
            $cols = $this->db->query("PRAGMA table_info(`$table`)")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($cols as $col) {
                if (($col['name'] ?? '') === $column) {
                    return true;
                }
            }
        } catch (Throwable) {
            return false;
        }
        return false;
    }

    private function hasTable(string $table): bool
    {
        /** @phpstan-ignore function.alreadyNarrowedType */
        if (class_exists('Database') && method_exists('Database', 'hasTable')) {
            return Database::hasTable($this->db, $table);
        }
        try {
            $this->db->query("SELECT 1 FROM `$table` WHERE 1 = 0");
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return array{inactivated:bool, released_infants:int, room_name:string}
     */
    public function update(array $input, int $userId): array
    {
        $id = self::positiveInteger($input['id'] ?? null);
        $capacity = self::positiveInteger($input['cupo'] ?? null);
        $ratio = self::positiveInteger($input['ratio'] ?? null);
        if (!in_array($input['activo'] ?? null, ['0', '1'], true)) {
            throw new InvalidArgumentException();
        }
        $active = (int) $input['activo'];
        $hasDescInput = array_key_exists('descripcion', $input);
        $description = $hasDescInput ? self::validateDescription($input['descripcion']) : null;

        // Own a fresh transaction; never change the isolation of a caller's transaction.
        if ($this->db->inTransaction()) {
            throw new LogicException('Se requiere una transacción propia.');
        }
        $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        // Next transaction ONLY, not SESSION: nonlocking COUNT even under a SERIALIZABLE session.
        if ($mysql) {
            $this->db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        }
        $this->db->beginTransaction();
        try {
            $lock = $mysql ? ' FOR UPDATE' : '';
            // Enrollment/archive/batch hold this room mutex through their capacity commit.
            // Never lock matricula here: archive/batch can already hold it while waiting for room.
            $q = $this->db->prepare('SELECT * FROM espacio_formativo WHERE id_espacio=?' . $lock);
            $q->execute([$id]);
            $room = $q->fetch(PDO::FETCH_ASSOC);
            if (!$room) {
                throw new InvalidArgumentException();
            }
            // First consistent read AFTER acquiring room. RC sees commits preceding the lock;
            // an archive still waiting for room remains Vigente until it can release its vacancy.
            $q = $this->db->prepare("SELECT COUNT(*) FROM matricula WHERE id_espacio=? AND estado_matricula='Vigente'");
            $q->execute([$id]);
            $occupied = (int) $q->fetchColumn();
            if ($capacity < $occupied) {
                throw new DomainException('El cupo máximo no puede ser menor que las matrículas vigentes.');
            }

            $wasActive = (int) $room['activo'];
            $inactivating = ($wasActive === 1 && $active === 0);
            $releasedInfants = 0;

            if ($inactivating) {
                if ($occupied > 0) {
                    if ($this->hasColumn('matricula', 'motivo_baja')) {
                        $updMat = $this->db->prepare("UPDATE matricula SET estado_matricula='Inactiva', motivo_baja=? WHERE id_espacio=? AND estado_matricula='Vigente'");
                        $updMat->execute([self::INACTIVATION_REASON, $id]);
                    } else {
                        $updMat = $this->db->prepare("UPDATE matricula SET estado_matricula='Inactiva' WHERE id_espacio=? AND estado_matricula='Vigente'");
                        $updMat->execute([$id]);
                    }
                    $releasedInfants = $updMat->rowCount();
                }
                if ($this->hasTable('asignacion_sala_turno')) {
                    $this->db->prepare("UPDATE asignacion_sala_turno SET estado_cobertura='Finalizada' WHERE id_espacio=? AND estado_cobertura IN ('Activa','Requiere Suplente')")
                        ->execute([$id]);
                }
                $available = $capacity;
            } else {
                $available = $capacity - $occupied;
            }

            $supportsDesc = array_key_exists('descripcion', $room);
            $supportsSchedule = array_key_exists('dias_semana', $room);
            $currentDesc = $supportsDesc ? ($room['descripcion'] ?? null) : null;
            $nextDesc = $hasDescInput ? $description : $currentDesc;

            $nextDias = $supportsSchedule && array_key_exists('dias_semana', $input)
                ? (trim((string)$input['dias_semana']) === '' ? null : mb_substr(trim((string)$input['dias_semana']), 0, 80))
                : ($room['dias_semana'] ?? null);
            $nextIni = $supportsSchedule && array_key_exists('horario_inicio', $input)
                ? (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', trim((string)$input['horario_inicio'])) ? trim((string)$input['horario_inicio']) : null)
                : ($room['horario_inicio'] ?? null);
            $nextFin = $supportsSchedule && array_key_exists('horario_fin', $input)
                ? (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', trim((string)$input['horario_fin'])) ? trim((string)$input['horario_fin']) : null)
                : ($room['horario_fin'] ?? null);
            $nextDur = $supportsSchedule && array_key_exists('duracion_horas', $input)
                ? (is_numeric($input['duracion_horas']) && (float)$input['duracion_horas'] > 0 ? round((float)$input['duracion_horas'], 2) : null)
                : ($room['duracion_horas'] ?? null);

            $scheduleChanged = $supportsSchedule && (
                ($room['dias_semana'] ?? null) !== $nextDias
                || ($room['horario_inicio'] ?? null) !== $nextIni
                || ($room['horario_fin'] ?? null) !== $nextFin
                || (string)($room['duracion_horas'] ?? '') !== (string)($nextDur ?? '')
            );

            $changed = [(int) $room['cupo_maximo'], (int) $room['cupo_disponible'], (int) $room['ratio_recomendado_auxiliar'], (int) $room['activo']] !== [$capacity, $available, $ratio, $active]
                || ($supportsDesc && $hasDescInput && $currentDesc !== $nextDesc)
                || $scheduleChanged;

            if ($changed) {
                if ($supportsSchedule) {
                    $this->db->prepare('UPDATE espacio_formativo SET cupo_maximo=?,cupo_disponible=?,ratio_recomendado_auxiliar=?,activo=?,descripcion=?,dias_semana=?,horario_inicio=?,horario_fin=?,duracion_horas=? WHERE id_espacio=?')
                        ->execute([$capacity, $available, $ratio, $active, $nextDesc, $nextDias, $nextIni, $nextFin, $nextDur, $id]);
                } elseif ($supportsDesc && $hasDescInput) {
                    $this->db->prepare('UPDATE espacio_formativo SET cupo_maximo=?,cupo_disponible=?,ratio_recomendado_auxiliar=?,activo=?,descripcion=? WHERE id_espacio=?')
                        ->execute([$capacity, $available, $ratio, $active, $nextDesc, $id]);
                } else {
                    $this->db->prepare('UPDATE espacio_formativo SET cupo_maximo=?,cupo_disponible=?,ratio_recomendado_auxiliar=?,activo=? WHERE id_espacio=?')
                        ->execute([$capacity, $available, $ratio, $active, $id]);
                }
                $auditAction = $inactivating ? 'InactivarSala' : 'ActualizarSala';
                $auditDetail = $inactivating
                    ? "Sala inactivada. Infantes pendientes de reasignación (Falta asignar sala): {$releasedInfants}."
                    : 'Actualización de cupo, ratio, descripción o estado.';
                $this->audit($userId, $id, $auditAction, $auditDetail);
            }
            $this->db->commit();
            return [
                'inactivated' => $inactivating,
                'released_infants' => $releasedInfants,
                'room_name' => (string) $room['nombre_espacio'],
            ];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private function audit(int $userId, int $id, string $action, string $detail): void
    {
        $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES (?,?,?,?,?,?)');
        $audit->execute([$userId, $action, 'espacio_formativo', $id, $detail, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
    }

    public function create(array $values, int $userId): void
    {
        $supportsDesc = $this->hasColumn('espacio_formativo', 'descripcion');
        $this->db->beginTransaction();
        try {
            [$name, $type, $shift, $capacity] = $values;
            $ratio = self::positiveInteger((string) ($values[4] ?? 10));
            $description = $values[5] ?? null;
            if ($supportsDesc) {
                $insert = $this->db->prepare('INSERT INTO espacio_formativo (nombre_espacio,descripcion,tipo_espacio,turno,cupo_maximo,cupo_disponible,ratio_recomendado_auxiliar) VALUES (?,?,?,?,?,?,?)');
                $insert->execute([$name, $description, $type, $shift, $capacity, $capacity, $ratio]);
            } else {
                $insert = $this->db->prepare('INSERT INTO espacio_formativo (nombre_espacio,tipo_espacio,turno,cupo_maximo,cupo_disponible,ratio_recomendado_auxiliar) VALUES (?,?,?,?,?,?)');
                $insert->execute([$name, $type, $shift, $capacity, $capacity, $ratio]);
            }
            $id = (int) $this->db->lastInsertId();
            $this->audit($userId, $id, 'RegistrarSala', 'Alta de sala o taller.');
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
