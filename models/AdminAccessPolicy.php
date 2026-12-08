<?php
declare(strict_types=1);

final class AdminAccessPolicy
{
    public function __construct(private PDO $db) {}

    public static function isAdministrativeRole(?string $role): bool
    {
        return in_array($role, ['SuperAdmin', 'Directora'], true);
    }

    public function actorCanAdmin(int $id): bool
    {
        $query = $this->db->prepare('SELECT r.nombre_rol FROM usuario u JOIN rol r ON r.id_rol = u.id_rol WHERE u.id_usuario = ? AND u.activo = 1');
        $query->execute([$id]);
        $role = $query->fetchColumn();
        return is_string($role) && self::isAdministrativeRole($role);
    }
}
