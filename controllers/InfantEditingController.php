<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/AdminAccessPolicy.php';

final class InfantEditingController
{
    public function __construct(private InfantEditing $editing, private AdminAccessPolicy $admins) {}

    public function handle(array $user, bool $save = false): void
    {
        if (!$this->admins->actorCanAdmin((int) $user['id_usuario'])) {
            http_response_code(403); echo 'Solo la Directora activa puede modificar infantes.'; return;
        }
        if ($save && !validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $raw = ($save ? $_POST : $_GET)['id'] ?? null;
        if (!is_string($raw) || !preg_match('/^[1-9][0-9]{0,9}$/D', $raw)) {
            http_response_code(400); echo 'Identificador inválido.'; return;
        }
        $id = (int) $raw;
        $row = $this->editing->find($id);
        if (!$row) { http_response_code(404); echo 'Infante no encontrado.'; return; }
        if ($save) {
            try {
                $this->editing->save($id, $_POST, (int) $user['id_usuario']);
                redirectTo('/infantes/legajo?id=' . $id);
            } catch (InvalidArgumentException | DomainException) {
                http_response_code(422); echo 'Datos inválidos o DNI ya registrado. Revisá los campos.'; return;
            } catch (OutOfBoundsException) {
                http_response_code(404); echo 'Infante no encontrado.'; return;
            }
        }
        renderView('infants/edit', ['row' => $row, 'tutors' => $this->editing->tutors()]);
    }
}
