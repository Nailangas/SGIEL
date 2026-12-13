<?php
declare(strict_types=1);

final class TutorController
{
    public function __construct(private TutorRegistry $registry, private DirectorPolicy $directors) {}

    public function handle(array $user, bool $save = false): void
    {
        if (!$this->directors->isDirector((int) $user['id_usuario'])) {
            require_once __DIR__ . '/../middleware/AuthMiddleware.php'; AuthMiddleware::renderAccessDenied('Solo la Directora activa puede registrar tutores.');
            return;
        }

        $createError = '';
        $createValues = [];
        if ($save) {
            if (!validCsrf()) {
                http_response_code(403);
                echo 'Solicitud inválida.';
                return;
            }

            try {
                $values = TutorRegistry::validate($_POST);
                $this->registry->create($values, (int) $user['id_usuario']);
                redirectTo('/tutores/alta?dni=' . rawurlencode($values['dni']));
            } catch (InvalidArgumentException | DomainException) {
                http_response_code(422);
                $createError = 'Datos inválidos o DNI ya registrado. Revisá los campos.';
                foreach (['dni', 'nombre', 'apellido', 'parentesco', 'telefono_whatsapp', 'telefono_region', 'email', 'domicilio_barrio'] as $field) {
                    $createValues[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
                }
            }
        }

        $dni = array_key_exists('dni', $_GET) ? $_GET['dni'] : '';
        if ($dni !== '' && !Dni::valid($dni)) {
            http_response_code(422); echo 'El DNI debe contener exactamente 8 dígitos.'; return;
        }
        $orden = is_string($_GET['orden'] ?? null) && in_array($_GET['orden'], ['nombre', 'dni'], true) ? $_GET['orden'] : 'nombre';
        $dir = is_string($_GET['dir'] ?? null) && in_array(strtolower($_GET['dir']), ['asc', 'desc'], true) ? strtolower($_GET['dir']) : 'asc';
        $success = '';
        if (!empty($_SESSION['mat_success'])) {
            $success = (string) $_SESSION['mat_success'];
            unset($_SESSION['mat_success']);
        }
        renderView('tutors/create', [
            'dni' => $dni,
            'orden' => $orden,
            'dir' => $dir,
            'tutors' => $this->registry->search($dni, $orden, $dir),
            'success' => $success,
            'createError' => $createError,
            'createValues' => $createValues,
        ]);
    }
}
