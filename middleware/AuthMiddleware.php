<?php
declare(strict_types=1);

final class AuthMiddleware
{
    public function __construct(private Usuario $users) {}

    public function requireUser(array $roles): array
    {
        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id)) redirectTo('/login');
        $user = $this->users->byId($id);
        if (!$user || (int)$user['activo'] !== 1 || $user['role'] === null) {
            destroyWebSession();
            redirectTo('/login');
        }
        if (!in_array($user['role'], $roles, true)) {
            http_response_code(403);
            exit('Acceso denegado.');
        }
        return $user;
    }
}
