<?php
declare(strict_types=1);

final class AuthMiddleware
{
    public function __construct(private Usuario $users, private ?RolePreview $preview = null) {}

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
        if ($this->preview && $this->preview->active($user)) {
            $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
            if (defined('BASE_PATH') && BASE_PATH !== '' && str_starts_with($path, BASE_PATH . '/')) $path = substr($path, strlen(BASE_PATH));
            if ($path === '/index.php') $path = '/';
            if (!$this->preview->permits($path, $_SERVER['REQUEST_METHOD'] ?? 'GET')) {
                $this->denyRole();
            }
            $user = $this->preview->effectiveUser($user);
        }
        if (!in_array($user['role'], $roles, true)) {
            $this->denyRole();
        }
        return $user;
    }

    private function denyRole(): never
    {
        http_response_code(403);
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (preg_match('~(?:^|,)\s*text/html\s*(?:;[^,]*)?(?:,|$)~i', $accept)) {
            header('Content-Type: text/html; charset=UTF-8');
            require __DIR__ . '/../views/errors/403.php';
            exit;
        }
        exit('Acceso denegado.');
    }
}
