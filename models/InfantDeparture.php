<?php
declare(strict_types=1);
require_once __DIR__ . '/LogAuditoria.php';

final class InfantDeparture
{
    public function __construct(private PDO $db) {}

    public function register(int $attendanceId, int $assignmentId, int $userId): array
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $now = date('Y-m-d H:i:s');
            $today = substr($now, 0, 10);
            $actor = $this->db->prepare("SELECT p.id_voluntario,p.funcion_operativa FROM personal_voluntario p JOIN usuario u ON u.id_usuario=p.id_usuario WHERE p.id_usuario=? AND p.activo=1 AND u.activo=1" . $lock);
            $actor->execute([$userId]);
            $person = $actor->fetch(PDO::FETCH_ASSOC);
            if (!$person || !in_array($person['funcion_operativa'], ['Directora','Auxiliar de Sala'], true)) throw new DomainException('Acceso denegado.');
            $query = $this->db->prepare("SELECT a.id_asistencia,s.id_auxiliar FROM asistencia_infante a
                JOIN matricula m ON m.id_matricula=a.id_matricula JOIN infante i ON i.id_infante=m.id_infante
                JOIN espacio_formativo e ON e.id_espacio=m.id_espacio
                JOIN asignacion_sala_turno s ON s.id_espacio=m.id_espacio AND s.id_asignacion=a.id_asignacion_custodia
                WHERE a.id_asistencia=? AND s.id_asignacion=? AND a.fecha=? AND a.estado_presentismo='Presente'
                AND m.estado_matricula='Vigente' AND i.estado_expediente='Activo' AND e.activo=1
                AND s.fecha_asignacion=? AND s.estado_cobertura='Activa' AND s.turno IN ('Manana','Tarde')" . $lock);
            $query->execute([$attendanceId,$assignmentId,$today,$today]);
            $row=$query->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new DomainException('Asistencia o custodia no vigente.');
            if ($person['funcion_operativa'] !== 'Directora') {
                $owner=$this->db->prepare('SELECT id_auxiliar FROM auxiliar_sala WHERE id_auxiliar=? AND id_voluntario=?' . $lock);
                $owner->execute([$row['id_auxiliar'],$person['id_voluntario']]);
                if (!$owner->fetchColumn()) throw new DomainException('Acceso denegado.');
            }
            $existing=$this->db->prepare('SELECT id_retiro,id_asistencia,id_asignacion,id_usuario,registrado_en FROM retiro_infante WHERE id_asistencia=? AND activo=1' . $lock);
            $existing->execute([$attendanceId]);
            if ($saved=$existing->fetch(PDO::FETCH_ASSOC)) { $this->db->commit(); return $saved; }
            $insert=$this->db->prepare('INSERT INTO retiro_infante (id_asistencia,id_asignacion,id_usuario,registrado_en,activo) VALUES (?,?,?,?,1)');
            $insert->execute([$attendanceId,$assignmentId,$userId,$now]);
            $id=(int)$this->db->lastInsertId();
            $event=$this->db->prepare("INSERT INTO retiro_evento (id_retiro,id_usuario,tipo,registrado_en,motivo) VALUES (?,?,'Registro',?,NULL)");
            $event->execute([$id,$userId,$now]);
            (new LogAuditoria($this->db))->record($userId,'Registrar Retiro','retiro_infante',$id,json_encode(['id_asistencia'=>$attendanceId,'id_asignacion'=>$assignmentId],JSON_THROW_ON_ERROR));
            $existing->execute([$attendanceId]); $saved=$existing->fetch(PDO::FETCH_ASSOC);
            $this->db->commit(); return $saved;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function annul(int $departureId, int $userId, string $reason): array
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $actor = $this->db->prepare("SELECT p.id_voluntario FROM personal_voluntario p JOIN usuario u ON u.id_usuario=p.id_usuario WHERE p.id_usuario=? AND p.activo=1 AND u.activo=1 AND p.funcion_operativa='Directora'" . $lock);
            $actor->execute([$userId]);
            if (!$actor->fetchColumn()) throw new DomainException('Acceso denegado.');
            $reason=trim($reason);
            if ($reason==='') throw new DomainException('Motivo requerido.');
            $query=$this->db->prepare('SELECT id_retiro,activo FROM retiro_infante WHERE id_retiro=?' . $lock);
            $query->execute([$departureId]); $departure=$query->fetch(PDO::FETCH_ASSOC);
            if (!$departure) throw new DomainException('Retiro inexistente.');
            $event=$this->db->prepare("SELECT id_evento,id_retiro,id_usuario,tipo,registrado_en,motivo FROM retiro_evento WHERE id_retiro=? AND tipo='Anulacion'" . $lock);
            if ($departure['activo']===null) {
                $event->execute([$departureId]); $saved=$event->fetch(PDO::FETCH_ASSOC);
                if (!$saved) throw new UnexpectedValueException('Anulación sin historial.');
                $this->db->commit(); return $saved;
            }
            $now=date('Y-m-d H:i:s');
            $update=$this->db->prepare('UPDATE retiro_infante SET activo=NULL WHERE id_retiro=? AND activo=1');
            $update->execute([$departureId]);
            $insert=$this->db->prepare("INSERT INTO retiro_evento (id_retiro,id_usuario,tipo,registrado_en,motivo) VALUES (?,?,'Anulacion',?,?)");
            $insert->execute([$departureId,$userId,$now,$reason]);
            (new LogAuditoria($this->db))->record($userId,'Anular Retiro','retiro_infante',$departureId,json_encode(['motivo'=>$reason],JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            $event->execute([$departureId]); $saved=$event->fetch(PDO::FETCH_ASSOC);
            $this->db->commit(); return $saved;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function presentNow(int $spaceId): array
    {
        $query=$this->db->prepare("SELECT a.id_asistencia FROM asistencia_infante a JOIN matricula m ON m.id_matricula=a.id_matricula
            JOIN infante i ON i.id_infante=m.id_infante JOIN espacio_formativo e ON e.id_espacio=m.id_espacio
            WHERE m.id_espacio=? AND m.estado_matricula='Vigente' AND i.estado_expediente='Activo' AND e.activo=1
            AND a.fecha=? AND a.estado_presentismo='Presente'
            AND NOT EXISTS (SELECT 1 FROM retiro_infante r WHERE r.id_asistencia=a.id_asistencia AND r.activo=1) ORDER BY a.id_asistencia");
        $query->execute([$spaceId,date('Y-m-d')]);
        return array_map('intval',$query->fetchAll(PDO::FETCH_COLUMN));
    }
}
