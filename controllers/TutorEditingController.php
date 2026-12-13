<?php
declare(strict_types=1);

final class TutorEditingController
{
    public function __construct(private TutorEditing $editing, private DirectorPolicy $directors) {}

    public function handle(array $user, bool $save = false): void
    {
        if (!$this->directors->isDirector((int) $user['id_usuario'])) {
            http_response_code(403); echo 'Solo la Directora activa puede modificar tutores.'; return;
        }
        if ($save && !validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $raw = ($save ? $_POST : $_GET)['id'] ?? null;
        if (!is_string($raw) || !preg_match('/^[1-9][0-9]{0,9}$/D', $raw)) {
            http_response_code(400); echo 'Identificador inválido.'; return;
        }
        $id = (int) $raw;
        $row = $this->editing->find($id);
        if (!$row) { http_response_code(404); echo 'Tutor no encontrado.'; return; }
        if ($save) {
            try {
                $this->editing->save($id, $_POST, (int) $user['id_usuario']);
                redirectTo('/tutores/alta?dni=' . rawurlencode(trim($_POST['dni'])));
            } catch (InvalidArgumentException | DomainException) {
                http_response_code(422);
                $formData = [];
                foreach (['dni', 'nombre', 'apellido', 'parentesco', 'telefono_whatsapp', 'telefono_region', 'domicilio_barrio', 'email'] as $field) {
                    $formData[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
                }
                renderView('tutors/edit', ['row' => $row, 'formData' => $formData, 'error' => 'Datos inválidos o DNI ya registrado. Revisá los campos.']);
                return;
            } catch (OutOfBoundsException) {
                http_response_code(404); echo 'Tutor no encontrado.'; return;
            }
        }
        renderView('tutors/edit', ['row' => $row]);
    }
}
