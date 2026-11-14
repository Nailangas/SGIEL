<?php
declare(strict_types=1);

final class AuthController
{
    public function __construct(private Usuario $users, private LogAuditoria $audit) {}

    public function showLogin(string $error = ''): void
    {
        renderView('auth/login', ['error' => $error]);
    }

    public function login(): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $user = is_string($username) && strlen($username) <= 50 ? $this->users->byUsername(trim($username)) : null;
        // A fixed valid bcrypt hash keeps nonexistent-user verification on the same code path.
        $hash = $user['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $verified = is_string($password) && strlen($password) <= 4096 && password_verify($password, $hash);
        if (!$user || !$verified || (int)$user['activo'] !== 1 || $user['role'] === null) {
            http_response_code(422);
            $this->showLogin('Credenciales inválidas.');
            return;
        }
        $this->audit->record((int)$user['id_usuario'], 'Inicio de Sesion');
        session_regenerate_id(true);
        $_SESSION = ['user_id' => (int)$user['id_usuario'], 'csrf' => bin2hex(random_bytes(32))];
        redirectTo('/');
    }

    public function logout(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        try {
            $this->audit->record((int)$user['id_usuario'], 'Cierre de Sesion');
        } finally {
            destroyWebSession();
        }
        redirectTo('/login');
    }
}
