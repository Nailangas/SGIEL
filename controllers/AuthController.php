<?php
declare(strict_types=1);

final class AuthController
{
    public function __construct(private Usuario $users, private LogAuditoria $audit) {}

    public function showLogin(string $error = '', string $next = ''): void
    {
        renderView('auth/login', ['error' => $error, 'next' => $next]);
    }

    public function login(): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $routes = require __DIR__ . '/../config/routes.php';
        $rawNext = $_POST['next'] ?? $_SESSION['auth_intended_destination'] ?? '';
        $dest = (function_exists('validateProtectedGetDestination') && is_string($rawNext))
            ? validateProtectedGetDestination($rawNext, $routes)
            : null;
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $user = is_string($username) && strlen($username) <= 50 ? $this->users->byUsername(trim($username)) : null;
        // A fixed valid bcrypt hash keeps nonexistent-user verification on the same code path.
        $hash = $user['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $verified = is_string($password) && strlen($password) <= 4096 && password_verify($password, $hash);
        if (!$user || !$verified || (int)$user['activo'] !== 1 || $user['role'] === null) {
            http_response_code(422);
            $this->showLogin('Credenciales inválidas.', $dest ?? '');
            return;
        }
        $this->audit->record((int)$user['id_usuario'], 'Inicio de Sesion');
        session_regenerate_id(true);
        $_SESSION = ['user_id' => (int)$user['id_usuario'], 'csrf' => bin2hex(random_bytes(32)),
            'password_binding' => hash('sha256', $user['password_hash'])];
        if ((int)($user['debe_cambiar_password'] ?? 0) === 1) {
            if ($dest !== null) {
                $_SESSION['auth_intended_destination'] = $dest;
            }
            redirectTo('/cambiar-contrasena');
        }
        redirectTo($dest ?? '/');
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
                if (is_string($new) && $new !== '' && (mb_strlen($new, 'UTF-8') < 8 || strlen($new) > 72)) {
                    $error = 'La nueva contraseña debe tener al menos 8 caracteres y no superar los 72 bytes.';
                }
            } elseif (mb_strlen($new, 'UTF-8') < 8) {
                http_response_code(422); $error = 'La nueva contraseña debe tener al menos 8 caracteres y no superar los 72 bytes.';
            } else {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                if (!$this->users->changePassword((int)$user['id_usuario'], $user['password_hash'], $hash)) {
                    destroyWebSession(); redirectTo('/login');
                }
                $this->audit->record(
                    (int)$user['id_usuario'],
                    'Cambiar Contraseña',
                    'usuario',
                    (int)$user['id_usuario'],
                    json_encode(['forzado' => $forced], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                );
                $routes = require __DIR__ . '/../config/routes.php';
                $rawNext = $_SESSION['auth_intended_destination'] ?? '';
                $dest = (function_exists('validateProtectedGetDestination') && is_string($rawNext))
                    ? validateProtectedGetDestination($rawNext, $routes)
                    : null;
                session_regenerate_id(true);
                $_SESSION = ['user_id' => (int)$user['id_usuario'], 'csrf' => bin2hex(random_bytes(32)), 'password_binding' => hash('sha256', $hash)];
                redirectTo($dest ?? '/');
            }
        }
        renderView('auth/change_password', ['error' => $error, 'forced' => $forced]);
    }

    public function logout(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        destroyWebSession();
        $this->audit->record((int)$user['id_usuario'], 'Cierre de Sesion');
        redirectTo('/login');
    }
}
