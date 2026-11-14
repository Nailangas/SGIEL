<?php
declare(strict_types=1);

final class PedagogicalObservation
{
    public function __construct(private PDO $db, private DirectorPolicy $directors) {}

    public function canAccess(int $userId): bool
    {
        if ($this->directors->isDirector($userId)) return true;
        $query = $this->db->prepare("SELECT p.id_voluntario FROM personal_voluntario p JOIN auxiliar_sala a ON a.id_voluntario = p.id_voluntario WHERE p.id_usuario = ? AND p.activo = 1 AND p.funcion_operativa = 'Auxiliar de Sala'");
        $query->execute([$userId]);
        return (bool) $query->fetchColumn();
    }

    public function infant(int $id): ?array
    {
        $query = $this->db->prepare('SELECT id_infante, nombre, apellido FROM infante WHERE id_infante = ?');
        $query->execute([$id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function pageSize(): int
    {
        return (int)(new ParametroSistema($this->db))->current()['paginacion_filas'];
    }

    public function history(int $id, int $page, ?int $limit = null): array
    {
        $limit ??= $this->pageSize();
        $offset = ($page - 1) * $limit;
        $query = $this->db->prepare('SELECT o.observacion, o.fecha_hora, u.username FROM observacion_pedagogica o JOIN usuario u ON u.id_usuario = o.id_usuario WHERE o.id_infante = ? ORDER BY o.fecha_hora, o.id_observacion LIMIT ' . ($limit + 1) . ' OFFSET ' . $offset);
        $query->execute([$id]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(int $infantId, int $authorId, mixed $text): void
    {
        if (!is_string($text) || !mb_check_encoding($text, 'UTF-8') || trim($text) === '' || mb_strlen($text, 'UTF-8') > 2000 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $text)) throw new InvalidArgumentException();
        $this->db->beginTransaction();
        try {
            $insert = $this->db->prepare('INSERT INTO observacion_pedagogica (id_infante, id_usuario, observacion) VALUES (?, ?, ?)');
            $insert->execute([$infantId, $authorId, $text]);
            $id = (int) $this->db->lastInsertId();
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$authorId, 'Registrar Observación Pedagógica', 'observacion_pedagogica', $id, 'Infante: ' . $infantId, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
