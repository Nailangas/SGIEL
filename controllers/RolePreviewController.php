<?php
declare(strict_types=1);

final class RolePreviewController
{
    public function __construct(private RolePreview $preview) {}

    public function handle(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $real = $user;
        $real['role'] = $user['real_role'] ?? $user['role'];
        if (!$this->preview->eligible($real)) { http_response_code(403); echo 'Acceso denegado.'; return; }
        $role = $_POST['role'] ?? null;
        if (!is_string($role) || !in_array($role, ['Directora', 'Auxiliar de Sala'], true)) {
            http_response_code(422); echo 'Rol inválido.'; return;
        }
        if ($role === 'Directora') unset($_SESSION['role_preview']);
        else $_SESSION['role_preview'] = ['id' => (int)$real['id_usuario'], 'binding' => hash('sha256', $real['password_hash'])];
        redirectTo('/');
    }
}
