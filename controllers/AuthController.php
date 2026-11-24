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
        $_SESSION = ['user_id' => (int)$user['id_usuario'], 'csrf' => bin2hex(random_bytes(32)),
            'password_binding' => hash('sha256', $user['password_hash'])];
        redirectTo((int)($user['debe_cambiar_password'] ?? 0) === 1 ? '/cambiar-contrasena' : '/');
    }

    public function changePassword(array $user, bool $save = false): void
    {
        $forced = (int)($user['debe_cambiar_password'] ?? 0) === 1;
        $error = '';
        if ($save) {
            if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
            $current = $_POST['actual'] ?? null; $new = $_POST['nueva'] ?? null; $confirm = $_POST['confirmar'] ?? null;
            if (!is_string($current) || strlen($current) > 4096 || !password_verify($current, $user['password_hash'])
                || !is_string($new) || $new === '' || strlen($new) > 72 || $new !== $confirm || $new === $current) {
                http_response_code(422); $error = 'Contraseña inválida o confirmación incorrecta.';
            } else {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                if (!$this->users->changePassword((int)$user['id_usuario'], $user['password_hash'], $hash)) {
                    destroyWebSession(); redirectTo('/login');
                }
                session_regenerate_id(true);
                $_SESSION = ['user_id' => (int)$user['id_usuario'], 'csrf' => bin2hex(random_bytes(32)), 'password_binding' => hash('sha256', $hash)];
                redirectTo('/');
            }
        }
        renderView('auth/change_password', ['error' => $error, 'forced' => $forced]);
    }

    public function logout(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        try {
            $this->audit->record((int)$user['id_usuario'], 'Cierre de Sesion');
        } catch (Throwable $e) {
            error_log('SGIEL logout audit warning: ' . $e->getMessage());
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        destroyWebSession();
        $location = (defined('BASE_PATH') ? BASE_PATH : '') . '/login';
        header('Location: ' . $location, true, 302);
        header('Content-Length: 0');
        exit;
    }
}
