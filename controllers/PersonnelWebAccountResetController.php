<?php
declare(strict_types=1);

final class PersonnelWebAccountResetController
{
    public function __construct(private PersonnelWebAccountReset $reset, private DirectorPolicy $directors) {}

    public function handle(array $user, bool $save = false): void
    {
        header('Cache-Control: no-store');
        if (!$this->directors->isDirector((int)$user['id_usuario'])) { http_response_code(403); echo 'Solo la Directora activa puede restablecer cuentas.'; return; }
        if ($save && !validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $id = ($save ? $_POST : $_GET)['id'] ?? null;
        if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,9}$/D', $id)) { http_response_code(400); echo 'Identificador inválido.'; return; }
        $row = $this->reset->find((int)$id);
        if (!$row) { http_response_code(404); echo 'Personal no encontrado.'; return; }
        require_once dirname(__DIR__) . '/models/PersonnelWebCredentials.php';
        if ((int)$row['activo'] !== 1 || !PersonnelWebCredentials::eligible($row['funcion_operativa']) || ($row['id_usuario'] && (int)$row['usuario_activo'] !== 1)) { http_response_code(409); echo 'Cuenta activa no disponible.'; return; }
        $temporary = null;
        if ($save) {
            if (($_POST['confirmar'] ?? null) !== '1') { http_response_code(422); echo 'Confirmación requerida.'; return; }
            // random_int uses a CSPRNG with unbiased range sampling; padding preserves leading zeroes.
            $temporary = str_pad((string)random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
            $email = $_POST['email'] ?? null;
            try { $target = $this->reset->reset((int)$id, (int)$user['id_usuario'], password_hash($temporary, PASSWORD_DEFAULT), is_string($email) ? $email : null, $temporary); }
            catch (InvalidArgumentException) { http_response_code(422); echo 'Correo electrónico inválido o ya registrado.'; return; }
            catch (DomainException) { http_response_code(409); echo 'Cuenta activa no disponible.'; return; }
            $row = $this->reset->find((int)$id);
            if ($target === (int)$user['id_usuario']) destroyWebSession();
        }
        renderView('personnel/reset_web', ['row' => $row, 'temporary' => $temporary]);
    }
}
