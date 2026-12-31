<?php
declare(strict_types=1);

final class AuthMiddleware
{
    public function __construct(private Usuario $users, private ?RolePreview $preview = null) {}

    public function requireUser(array $roles, bool $allowPasswordChange = false): array
    {
        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id)) $this->redirectToLogin();
        $idleMinutes = 60;
        if (class_exists('ParametroSistema') && class_exists('Database')) {
            try {
                $idleMinutes = ParametroSistema::sessionIdleMinutes(Database::getConexion());
            } catch (Throwable) {
                $idleMinutes = ParametroSistema::SESSION_IDLE_DEFAULT_MINUTES;
            }
        }
        $nowTs = time();
        if (isset($_SESSION['last_activity_at']) && ($nowTs - (int)$_SESSION['last_activity_at']) > ($idleMinutes * 60)) {
            destroyWebSession();
            $this->redirectToLogin();
        }
        $_SESSION['last_activity_at'] = $nowTs;
        $user = $this->users->byId($id);
        $binding = $_SESSION['password_binding'] ?? null;
        if (!$user || (int)$user['activo'] !== 1 || $user['role'] === null || !is_string($binding)
            || !hash_equals(hash('sha256', $user['password_hash']), $binding)) {
            destroyWebSession();
            $this->redirectToLogin();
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
        $adminRoles = ['SuperAdmin', 'Directora'];
        $auxRoles = ['Personal Pedagogico', 'Auxiliar de Sala'];
        $adminAliasAllowed = in_array($user['role'], $adminRoles, true)
            && (in_array('SuperAdmin', $roles, true) || in_array('Directora', $roles, true));
        $auxAliasAllowed = in_array($user['role'], $auxRoles, true)
            && (in_array('Personal Pedagogico', $roles, true) || in_array('Auxiliar de Sala', $roles, true));
        if (!in_array($user['role'], $roles, true) && !$adminAliasAllowed && !$auxAliasAllowed) {
            $this->denyRole();
        }
        return $user;
    }

    private function redirectToLogin(): never
    {
        if (function_exists('validateProtectedGetDestination') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $routes = require __DIR__ . '/../config/routes.php';
            $intended = validateProtectedGetDestination((string)($_SERVER['REQUEST_URI'] ?? ''), $routes);
            if ($intended !== null) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['auth_intended_destination'] = $intended;
                }
                redirectTo('/login?next=' . rawurlencode($intended));
            }
        }
        redirectTo('/login');
    }

    private function denyRole(): never
    {
        self::renderAccessDenied();
        exit;
    }

    public static function renderAccessDenied(string $message = 'Acceso denegado.'): void
    {
        http_response_code(403);
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        foreach (explode(',', $accept) as $range) {
            $parts = array_map('trim', explode(';', $range));
            if (strcasecmp(array_shift($parts), 'text/html') !== 0) continue;
            $quality = 1.0;
            $seenQuality = false;
            foreach ($parts as $parameter) {
                if (!preg_match('/^q(?:\s*=|\s*$)/i', $parameter)) continue;
                if ($seenQuality || !preg_match('/^q\s*=\s*(0(?:\.\d{0,3})?|1(?:\.0{0,3})?)$/i', $parameter, $match)) {
                    $quality = 0.0;
                    break;
                }
                $seenQuality = true;
                $quality = (float)$match[1];
            }
            if ($quality > 0) {
                header('Content-Type: text/html; charset=UTF-8');
                require __DIR__ . '/../views/errors/403.php';
                return;
            }
        }
        echo $message;
    }
}
