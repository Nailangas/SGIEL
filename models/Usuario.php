<?php
declare(strict_types=1);

final class Usuario
{
    public function __construct(private PDO $db) {}

    private function fetch(string $column, string|int $value): ?array
    {
        // Column is selected only by the two fixed methods below, never request input.
        $query = $this->db->prepare("SELECT u.*, r.nombre_rol
            FROM usuario u JOIN rol r ON r.id_rol = u.id_rol WHERE u.$column = :value LIMIT 1");
        $query->execute(['value' => $value]);
        $user = $query->fetch(PDO::FETCH_ASSOC);
        if (!$user) return null;
        $user['role'] = match ($user['nombre_rol']) {
            'Directora', 'SuperAdmin' => 'SuperAdmin',
            'Auxiliar de Sala', 'Personal Pedagogico' => 'Personal Pedagogico',
            default => null,
        };
        return $user;
    }

    public function changePassword(int $id, string $expectedHash, string $newHash): bool
    {
        $query = $this->db->prepare('UPDATE usuario SET password_hash = ?, debe_cambiar_password = 0 WHERE id_usuario = ? AND activo = 1 AND debe_cambiar_password = 1 AND password_hash = ?');
        $query->execute([$newHash, $id, $expectedHash]);
        return $query->rowCount() === 1;
    }

    public function byUsername(string $username): ?array { return $this->fetch('username', $username); }
    public function byId(int $id): ?array { return $this->fetch('id_usuario', $id); }
}
