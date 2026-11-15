<?php
declare(strict_types=1);

/** Caller owns locking, authorization and transaction; never commits or backfills. */
final class AssignmentHistory
{
    public function __construct(private PDO $db) {}

    public function versions(int $assignmentId): array
    {
        $q = $this->db->prepare('SELECT * FROM asignacion_custodia_version WHERE id_asignacion = ? ORDER BY version');
        $q->execute([$assignmentId]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function append(?array $before, array $after, int $actor): void
    {
        if (!$this->db->inTransaction()) throw new LogicException('Assignment history requires caller transaction.');
        $before = $before === null ? null : $this->snapshot($before);
        $after = $this->snapshot($after);
        if ($before === $after) return;
        $q = $this->db->prepare('SELECT MAX(version) FROM asignacion_custodia_version WHERE id_asignacion = ?');
        $q->execute([$after['id_asignacion']]);
        $previous = (int)$q->fetchColumn();
        $q = $this->db->prepare('INSERT INTO asignacion_custodia_version (id_asignacion, version, id_usuario, origen_anterior, anterior, posterior, capturado_en) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $q->execute([
            $after['id_asignacion'], $previous + 1, $actor,
            $before === null ? 'Inexistente' : ($previous ? 'Observado' : 'Desconocido'),
            $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            json_encode($after, JSON_THROW_ON_ERROR), date('Y-m-d H:i:s'),
        ]);
    }

    private function snapshot(array $row): array
    {
        // Explicit allowlist: no names, contact information or historical actor inference.
        return [
            'id_asignacion'=>(int)$row['id_asignacion'],
            'id_auxiliar'=>(int)$row['id_auxiliar'],
            'id_espacio'=>(int)$row['id_espacio'],
            'fecha_asignacion'=>(string)$row['fecha_asignacion'],
            'turno'=>(string)$row['turno'],
            'estado_cobertura'=>(string)$row['estado_cobertura'],
            'asignado_por_directora'=>(int)$row['asignado_por_directora'],
        ];
    }
}
