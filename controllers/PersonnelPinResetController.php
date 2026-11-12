<?php
declare(strict_types=1);

final class PersonnelPinResetController
{
    public function __construct(private PersonnelPinReset $reset, private DirectorPolicy $directors) {}

    public function handle(array $user, bool $save = false): void
    {
        if (!$this->directors->isDirector((int) $user['id_usuario'])) {
            http_response_code(403); echo 'Solo la Directora activa puede regenerar PIN.'; return;
        }
        if ($save && !validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $id = ($save ? $_POST : $_GET)['id'] ?? null;
        if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,9}$/D', $id)) {
            http_response_code(400); echo 'Identificador inválido.'; return;
        }
        $row = $this->reset->find((int) $id);
        if (!$row) { http_response_code(404); echo 'Personal no encontrado.'; return; }
        if (!(int) $row['activo']) { http_response_code(409); echo 'Personal inactivo.'; return; }
        $pin = null;
        if ($save) {
            $mode = $_POST['modo'] ?? null;
            $entered = $_POST['pin'] ?? null;
            if (($_POST['confirmar'] ?? null) !== '1' || !in_array($mode, ['ingresar', 'generar'], true)
                || ($mode === 'ingresar' && (!is_string($entered) || !preg_match('/^[0-9]{4}$/D', $entered)))) {
                http_response_code(422); echo 'PIN o modalidad inválidos.'; return;
            }
            $pin = $mode === 'generar' ? sprintf('%04d', random_int(0, 9999)) : $entered;
            try { $this->reset->reset((int) $id, (int) $user['id_usuario'], $pin); }
            catch (UnexpectedValueException) { http_response_code(409); echo 'Personal inactivo.'; return; }
        }
        renderView('personnel/pin', ['row' => $row, 'pin' => $pin]);
    }
}
