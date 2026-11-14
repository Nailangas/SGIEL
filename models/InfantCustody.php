<?php
declare(strict_types=1);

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
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$userId, 'Consultar Custodia', 'infante', $infantId,
                json_encode(['fecha' => $date, 'turno' => $shift], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
            return ['infante' => $person, 'rows' => $rows];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
