<?php
declare(strict_types=1);

final class LogAuditoria
{
    public function __construct(private PDO $db) {}

    public const PAGE_SIZES = [10, 20, 25, 50, 100];
    public const EXPORT_CAP = 1000;

    public function defaultPageSize(): int
    {
        try {
            $size = (int)(new ParametroSistema($this->db))->current()['paginacion_filas'];
            return in_array($size, self::PAGE_SIZES, true) ? $size : 20;
        } catch (Throwable) {
            return 20;
        }
    }

    public function history(array $filters, int $page, ?int $limit = null): array
    {
        $limit ??= $this->defaultPageSize();
        $where = []; $params = [];
        foreach (['usuario' => 'u.username', 'accion' => 'l.accion'] as $key => $column) {
            if ($filters[$key] !== '') { $where[] = "$column = :$key"; $params[$key] = $filters[$key]; }
        }
        if ($filters['desde'] !== '') { $where[] = 'l.fecha_hora >= :desde'; $params['desde'] = $filters['desde'] . ' 00:00:00'; }
        if ($filters['hasta'] !== '') {
            $where[] = 'l.fecha_hora < :hasta';
            $params['hasta'] = (new DateTimeImmutable($filters['hasta']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
        }
        $from = ' FROM log_auditoria l LEFT JOIN usuario u ON u.id_usuario = l.id_usuario';
        if ($where) $from .= ' WHERE ' . implode(' AND ', $where);
        $count = $this->db->prepare('SELECT COUNT(*)' . $from);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $offset = ($page - 1) * $limit;
        $query = $this->db->prepare('SELECT l.*, u.username' . $from . ' ORDER BY l.fecha_hora DESC, l.id_log DESC LIMIT ' . $limit . ' OFFSET ' . $offset);
        $query->execute($params);
        return ['total' => $total, 'limit' => $limit, 'rows' => $query->fetchAll(PDO::FETCH_ASSOC)];
    }

    public function record(int $userId, string $action): void
    {
        $query = $this->db->prepare('INSERT INTO log_auditoria
            (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
            VALUES (:user, :action, :entity, :record, :detail, :ip)');
        $query->execute([
            'user' => $userId, 'action' => $action, 'entity' => 'usuario', 'record' => $userId,
            'detail' => 'Evento de sesión web.', 'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);
    }
}
