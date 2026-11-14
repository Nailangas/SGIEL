<?php
declare(strict_types=1);

final class AuthMiddleware
{
    public function __construct(private Usuario $users) {}

    public function requireUser(array $roles, bool $allowPasswordChange = false): array
    {
        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id)) redirectTo('/login');
        $user = $this->users->byId($id);
        $binding = $_SESSION['password_binding'] ?? null;
        if (!$user || (int)$user['activo'] !== 1 || $user['role'] === null || !is_string($binding)
            || !hash_equals(hash('sha256', $user['password_hash']), $binding)) {
            destroyWebSession();
            redirectTo('/login');
        }
        if ((int)($user['debe_cambiar_password'] ?? 0) === 1 && !$allowPasswordChange) redirectTo('/cambiar-contrasena');
        if (!in_array($user['role'], $roles, true)) {
            http_response_code(403);
            exit('Acceso denegado.');
        }
        return $user;
    }
}
