<?php
declare(strict_types=1);
final class AttendanceHistory
{
    public function __construct(private PDO $db) {}
    public function childrenOn(string $date): array
    {
        $q = $this->db->prepare("SELECT i.nombre, i.apellido, s.turno, e.nombre_espacio FROM asistencia_infante a JOIN matricula m ON m.id_matricula = a.id_matricula JOIN infante i ON i.id_infante = m.id_infante JOIN asignacion_sala_turno s ON s.id_asignacion = a.id_asignacion_custodia JOIN espacio_formativo e ON e.id_espacio = s.id_espacio WHERE a.fecha = ? AND a.estado_presentismo = 'Presente' ORDER BY e.nombre_espacio, i.apellido, i.nombre, a.id_asistencia");
        $q->execute([$date]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function staffOn(string $date): array { return $this->between($date, $date); }
    public function between(string $from, string $to): array
    {
        $q = $this->db->prepare('SELECT p.nombre, p.apellido, j.fecha, j.hora_entrada, j.hora_salida, j.horas_trabajadas, j.estado_jornada FROM jornada j JOIN personal_voluntario p ON p.id_voluntario = j.id_voluntario WHERE j.fecha BETWEEN ? AND ? ORDER BY j.fecha, p.apellido, p.nombre, j.hora_entrada, j.id_jornada');
        $q->execute([$from, $to]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }
}
