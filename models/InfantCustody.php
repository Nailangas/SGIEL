<?php
declare(strict_types=1);

require_once __DIR__ . '/AssignmentHistory.php';

final class InfantCustody
{
    public function __construct(private PDO $db) {}

    public function isDirector(int $userId): bool
    {
        $query = $this->db->prepare("SELECT id_voluntario FROM personal_voluntario WHERE id_usuario = ? AND funcion_operativa = 'Directora' AND activo = 1");
        $query->execute([$userId]);
        return (bool) $query->fetchColumn();
    }

    public function consult(int $infantId, string $date, string $shift, int $userId): ?array
    {
        $this->db->beginTransaction();
        try {
            $infant = $this->db->prepare('SELECT id_infante, nombre, apellido FROM infante WHERE id_infante = ?');
            $infant->execute([$infantId]);
            $person = $infant->fetch(PDO::FETCH_ASSOC);
            if (!$person) { $this->db->rollBack(); return null; }

            // An inactive enrolment may still describe the requested school year.
            // No end date exists, so these are possible rather than proven enrolments.
            $query = $this->db->prepare('SELECT m.id_matricula, e.nombre_espacio, s.id_asignacion,
                p.id_voluntario, p.nombre, p.apellido, p.dni, s.estado_cobertura,
                a.estado_presentismo, a.hora_registro
                FROM matricula m JOIN espacio_formativo e ON e.id_espacio = m.id_espacio
                LEFT JOIN asignacion_sala_turno s ON s.id_espacio = m.id_espacio AND s.fecha_asignacion = ? AND s.turno = ?
                LEFT JOIN auxiliar_sala x ON x.id_auxiliar = s.id_auxiliar
                LEFT JOIN personal_voluntario p ON p.id_voluntario = x.id_voluntario
                LEFT JOIN asistencia_infante a ON a.id_matricula = m.id_matricula AND a.fecha = ? AND a.id_asignacion_custodia = s.id_asignacion
                WHERE m.id_infante = ? AND m.ciclo_lectivo = ? AND m.fecha_alta <= ?
                ORDER BY m.id_matricula');
            $query->execute([$date, $shift, $date, $infantId, (int) substr($date, 0, 4), $date]);
            $rows = $query->fetchAll(PDO::FETCH_ASSOC);
            $punches = $this->db->prepare('SELECT hora_entrada, hora_salida, estado_jornada FROM jornada WHERE id_voluntario = ? AND fecha = ? ORDER BY hora_entrada');
            foreach ($rows as &$row) {
                $row['jornadas'] = [];
                if ($row['id_voluntario'] !== null) {
                    $punches->execute([$row['id_voluntario'], $date]);
                    $row['jornadas'] = $punches->fetchAll(PDO::FETCH_ASSOC);
                }
            }
            unset($row);
            $history = [];
            $versionsAvailable = $this->tableExists('asignacion_custodia_version');
            $eventsAvailable = $this->tableExists('asistencia_evento');
            foreach ($rows as $row) {
                if ($row['id_asignacion'] === null) continue;
                $assignment = (int)$row['id_asignacion'];
                if (isset($history[$assignment])) continue;
                $versions = [];
                if ($versionsAvailable) {
                    foreach ((new AssignmentHistory($this->db))->versions($assignment) as $version) {
                        $versions[] = [
                            'version'=>(int)$version['version'], 'id_usuario'=>(int)$version['id_usuario'],
                            'capturado_en'=>(string)$version['capturado_en'],
                            'origen_anterior'=>(string)$version['origen_anterior'],
                            'anterior'=>$this->snapshot($version['anterior']),
                            'posterior'=>$this->snapshot($version['posterior']),
                        ];
                    }
                }
                $events = [];
                if ($eventsAvailable) {
                    $query = $this->db->prepare('SELECT ev.id_evento, ev.id_usuario, ev.fecha, ev.hora_registro,
                        ev.estado_presentismo, ev.id_asignacion, ev.id_auxiliar, ev.id_espacio,
                        ev.fecha_asignacion, ev.turno, ev.estado_cobertura
                        FROM asistencia_evento ev JOIN asistencia_infante a ON a.id_asistencia = ev.id_asistencia
                        JOIN matricula m ON m.id_matricula = a.id_matricula
                        WHERE m.id_infante = ? AND ev.id_asignacion = ? AND ev.fecha = ?
                        AND ev.fecha_asignacion = ? AND ev.turno = ? ORDER BY ev.id_evento');
                    $query->execute([$infantId, $assignment, $date, $date, $shift]);
                    $events = $query->fetchAll(PDO::FETCH_ASSOC);
                }
                $history[$assignment] = ['versiones_disponibles'=>$versionsAvailable,
                    'eventos_disponibles'=>$eventsAvailable, 'versiones'=>$versions, 'eventos'=>$events];
            }
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$userId, 'Consultar Custodia', 'infante', $infantId,
                json_encode(['fecha' => $date, 'turno' => $shift], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
            return ['infante' => $person, 'rows' => $rows, 'historia' => $history];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function tableExists(string $table): bool
    {
        // Distinguish an unapplied prerequisite from an empty persisted history.
        // Other query failures propagate; never silently fabricate a timeline.
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $q = $this->db->prepare("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ?");
        } else {
            $q = $this->db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        }
        $q->execute([$table]);
        return (bool)$q->fetchColumn();
    }

    private function snapshot(?string $json): ?array
    {
        if ($json === null) return null;
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $snapshot = [];
        foreach (['id_asignacion', 'id_auxiliar', 'id_espacio', 'asignado_por_directora',
            'fecha_asignacion', 'turno', 'estado_cobertura'] as $key) {
            if (!is_array($data) || !array_key_exists($key, $data)
                || (str_starts_with($key, 'id_') || $key === 'asignado_por_directora'
                    ? !is_int($data[$key]) : !is_string($data[$key]))) {
                throw new UnexpectedValueException('Invalid persisted assignment snapshot.');
            }
            $snapshot[$key] = $data[$key];
        }
        return $snapshot;
    }
}
