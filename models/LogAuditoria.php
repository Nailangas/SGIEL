<?php
declare(strict_types=1);

final class LogAuditoria
{
    public function __construct(private PDO $db) {}

    public const PAGE_SIZES = [10, 20, 25, 50, 100];
    public const EXPORT_CAP = 1000;
    public const CATEGORIES = [
        'forense' => ['custodia', 'consulta'],
        'batch' => ['cronjob', 'lote', 'batch', 'alerta', 'importar', 'generar borrador'],
        'seguridad' => ['baja', 'descartar', 'regenerar', 'recuperar', 'restablecer', 'cambiar contraseña', 'anular'],
        'modificacion' => ['modificar', 'actualizar', 'regularizar', 'regularizacion', 'renovar', 'guardar', 'salida', 'cancelar'],
        'sesion' => ['sesion', 'sesión'],
    ];

    public function defaultPageSize(): int
    {
        try {
            $size = (int)(new ParametroSistema($this->db))->current()['paginacion_filas'];
            return in_array($size, self::PAGE_SIZES, true) ? $size : 20;
        } catch (Throwable) {
            return 20;
        }
    }

    private function hasRolTable(): bool
    {
        try {
            $this->db->query('SELECT 1 FROM rol LIMIT 1');
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function history(array $filters, int $page, ?int $limit = null): array
    {
        $limit ??= $this->defaultPageSize();
        $where = []; $params = [];
        foreach (['usuario' => 'u.username', 'accion' => 'l.accion', 'entidad' => 'l.tabla_afectada'] as $key => $column) {
            if (($filters[$key] ?? '') !== '') { $where[] = "$column = :$key"; $params[$key] = $filters[$key]; }
        }
        if (($filters['desde'] ?? '') !== '') { $where[] = 'l.fecha_hora >= :desde'; $params['desde'] = $filters['desde'] . ' 00:00:00'; }
        if (($filters['hasta'] ?? '') !== '') {
            $where[] = 'l.fecha_hora < :hasta';
            $params['hasta'] = (new DateTimeImmutable($filters['hasta']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
        }
        $cat = (string)($filters['categoria'] ?? '');
        if ($cat !== '') {
            if (isset(self::CATEGORIES[$cat])) {
                $likes = [];
                foreach (self::CATEGORIES[$cat] as $idx => $kw) {
                    $pKey = "cat_{$cat}_{$idx}";
                    $likes[] = "LOWER(l.accion) LIKE :{$pKey}";
                    $params[$pKey] = '%' . $kw . '%';
                }
                $where[] = '(' . implode(' OR ', $likes) . ')';
            } elseif ($cat === 'alta') {
                $likes = [];
                foreach (self::CATEGORIES as $cKey => $kws) {
                    foreach ($kws as $idx => $kw) {
                        $pKey = "cat_alta_{$cKey}_{$idx}";
                        $likes[] = "LOWER(l.accion) LIKE :{$pKey}";
                        $params[$pKey] = '%' . $kw . '%';
                    }
                }
                $where[] = 'NOT (' . implode(' OR ', $likes) . ')';
            }
        }
        $withRole = $this->hasRolTable();
        $from = ' FROM log_auditoria l LEFT JOIN usuario u ON u.id_usuario = l.id_usuario'
            . ($withRole ? ' LEFT JOIN rol r ON r.id_rol = u.id_rol' : '');
        if ($where) $from .= ' WHERE ' . implode(' AND ', $where);
        $count = $this->db->prepare('SELECT COUNT(*)' . $from);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $offset = ($page - 1) * $limit;
        $select = 'SELECT l.*, u.username' . ($withRole ? ', r.nombre_rol' : ', NULL AS nombre_rol');
        $query = $this->db->prepare($select . $from . ' ORDER BY l.fecha_hora DESC, l.id_log DESC LIMIT ' . $limit . ' OFFSET ' . $offset);
        $query->execute($params);
        return ['total' => $total, 'limit' => $limit, 'rows' => $query->fetchAll(PDO::FETCH_ASSOC)];
    }

    public function filterOptions(): array
    {
        $users = $this->db->query("SELECT DISTINCT u.username FROM log_auditoria l JOIN usuario u ON u.id_usuario = l.id_usuario WHERE u.username IS NOT NULL AND u.username <> '' ORDER BY u.username ASC")->fetchAll(PDO::FETCH_COLUMN);
        $actions = $this->db->query("SELECT DISTINCT accion FROM log_auditoria WHERE accion <> '' ORDER BY accion ASC")->fetchAll(PDO::FETCH_COLUMN);
        $entities = $this->db->query("SELECT DISTINCT tabla_afectada FROM log_auditoria WHERE tabla_afectada <> '' ORDER BY tabla_afectada ASC")->fetchAll(PDO::FETCH_COLUMN);
        return [
            'usuarios' => $users ?: [],
            'acciones' => $actions ?: [],
            'entidades' => $entities ?: [],
        ];
    }

    public function record(?int $userId, string $action, string $entity = 'usuario', ?int $recordId = null, ?string $detail = null): void
    {
        $query = $this->db->prepare('INSERT INTO log_auditoria
            (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
            VALUES (:user, :action, :entity, :record, :detail, :ip)');
        $query->execute([
            'user' => $userId,
            'action' => $action,
            'entity' => $entity,
            'record' => $recordId ?? ($entity === 'usuario' ? $userId : null),
            'detail' => $detail ?? 'Evento de sesión web.',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);
    }
}
