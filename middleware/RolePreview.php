<?php
declare(strict_types=1);

final class RolePreview
{
    public function __construct(private DirectorPolicy $director) {}

    public function eligible(array $user): bool
    {
        return ($user['role'] ?? null) === 'SuperAdmin'
            && $this->director->isDirector((int)$user['id_usuario']);
    }

    public function active(array $user): bool
    {
        $token = $_SESSION['role_preview'] ?? null;
        if ($token === null) return false;
        $valid = is_array($token) && ($token['id'] ?? null) === (int)$user['id_usuario']
            && is_string($token['binding'] ?? null)
            && hash_equals(hash('sha256', $user['password_hash']), $token['binding'])
            && $this->eligible($user);
        if (!$valid) unset($_SESSION['role_preview']);
        return $valid;
    }

    public function effectiveUser(array $user): array
    {
        if (!$this->active($user)) return $user;
        $user['real_role'] = $user['role'];
        $user['role'] = 'Personal Pedagogico';
        $user['preview_role'] = 'Auxiliar de Sala';
        return $user;
    }

    public function permits(string $path, string $method): bool
    {
        $allowed = [
            '/' => ['GET'], '/disponibilidad' => ['GET', 'POST'],
            '/ausencias' => ['GET', 'POST'], '/ausencias/anular' => ['POST'],
            '/cambiar-contrasena' => ['GET', 'POST'], '/logout' => ['POST'],
            '/vista-rol' => ['POST'], '/asistencia' => ['GET'],
            '/asistencia/guardar' => ['POST'], '/salud-preventiva' => ['GET'],
            '/infantes' => ['GET'], '/infantes/legajo' => ['GET'],
            '/infantes/observaciones' => ['GET', 'POST'],
        ];
        return in_array($method, $allowed[$path] ?? [], true);
    }
}
