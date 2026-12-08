<?php
declare(strict_types=1);

require_once __DIR__ . '/AdminAccessPolicy.php';

final class RoomAttendanceOmissionAlert
{
    public function __construct(private PDO $db) {}

    private function date(string $date): string
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) throw new InvalidArgumentException('Fecha de control inválida.');
        return $date;
    }

    /** Creates one neutral alert per room/date/shift; this method never inserts attendance. */
    public function createPending(?string $date = null, ?string $time = null): int
    {
        $date = $this->date($date ?? (new DateTimeImmutable('now', new DateTimeZone('America/Argentina/Buenos_Aires')))->format('Y-m-d'));
        $time ??= (new DateTimeImmutable('now', new DateTimeZone('America/Argentina/Buenos_Aires')))->format('H:i:s');
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D', $time)) throw new InvalidArgumentException('Hora de control inválida.');
        $time = strlen($time) === 5 ? $time . ':00' : $time;
        $settings = $this->db->query('SELECT manana_fin, tarde_fin FROM parametro_sistema WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        if (!$settings) throw new RuntimeException('System settings missing.');
        $rooms = $this->db->prepare("SELECT a.id_espacio, a.turno,
            CASE WHEN a.turno='Manana' THEN ? ELSE ? END AS fin
            FROM asignacion_sala_turno a JOIN espacio_formativo e ON e.id_espacio=a.id_espacio
            WHERE a.fecha_asignacion=? AND e.activo=1 GROUP BY a.id_espacio,a.turno");
        $rooms->execute([$settings['manana_fin'], $settings['tarde_fin'], $date]);
        $insert = $this->db->prepare("INSERT INTO alerta_sistema (tipo_alerta,prioridad,mensaje,id_espacio_alerta,fecha_alerta,turno_alerta)
            SELECT 'Carga de asistencia incompleta','Media','Carga de asistencia incompleta',?,?,?
            WHERE NOT EXISTS (SELECT 1 FROM alerta_sistema WHERE tipo_alerta='Carga de asistencia incompleta' AND leida=0 AND id_espacio_alerta=? AND fecha_alerta=? AND turno_alerta=?)");
        $created = 0;
        foreach ($rooms->fetchAll(PDO::FETCH_ASSOC) as $room) {
            if (!$room['fin'] || $time < $room['fin']) continue;
            $missing = $this->db->prepare("SELECT 1 FROM matricula m JOIN infante i ON i.id_infante=m.id_infante
                WHERE m.id_espacio=? AND m.estado_matricula='Vigente' AND i.estado_expediente='Activo'
                AND NOT EXISTS (SELECT 1 FROM asistencia_infante aa WHERE aa.id_matricula=m.id_matricula AND aa.fecha=? LIMIT 1) LIMIT 1");
            $missing->execute([$room['id_espacio'], $date]);
            if (!$missing->fetchColumn()) continue;
            $insert->execute([$room['id_espacio'], $date, $room['turno'], $room['id_espacio'], $date, $room['turno']]);
            $created += $insert->rowCount();
        }
        return $created;
    }

    public function pendingForDirector(int $actor): array
    {
        if ($actor <= 0 || !(new AdminAccessPolicy($this->db))->actorCanAdmin($actor)) throw new DomainException('Solo la Directora activa puede consultar omisiones de asistencia.');
        return $this->db->query("SELECT a.id_espacio_alerta, e.nombre_espacio, a.fecha_alerta, a.turno_alerta, a.mensaje
            FROM alerta_sistema a
            LEFT JOIN espacio_formativo e ON e.id_espacio = a.id_espacio_alerta
            WHERE a.tipo_alerta='Carga de asistencia incompleta' AND a.leida=0
            ORDER BY a.fecha_alerta,a.id_espacio_alerta,a.turno_alerta")->fetchAll(PDO::FETCH_ASSOC);
    }
}
