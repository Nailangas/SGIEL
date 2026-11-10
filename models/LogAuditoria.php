<?php
declare(strict_types=1);

final class LogAuditoria
{
    public function __construct(private PDO $db) {}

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
