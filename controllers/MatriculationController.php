<?php
declare(strict_types=1);

final class MatriculationController
{
    public function __construct(private InfantMatriculation $model, private PDO $db) {}

    public function form(array $user): void
    {
        $idInfante = filter_input(INPUT_GET, 'id_infante', FILTER_VALIDATE_INT);
        $selectedSpaceId = filter_input(INPUT_GET, 'id_espacio', FILTER_VALIDATE_INT) ?: null;
        $infante = null;
        if ($idInfante) {
            $q = $this->db->prepare('SELECT id_infante, dni, nombre, apellido FROM infante WHERE id_infante = ?');
            $q->execute([$idInfante]);
            $infante = $q->fetch(PDO::FETCH_ASSOC);
        }

        $spaces = $this->db->query('SELECT id_espacio, nombre_espacio, turno, cupo_maximo, cupo_disponible FROM espacio_formativo ORDER BY id_espacio')->fetchAll(PDO::FETCH_ASSOC);

        $error = $_SESSION['mat_error'] ?? '';
        $success = $_SESSION['mat_success'] ?? '';
        unset($_SESSION['mat_error'], $_SESSION['mat_success']);

        renderView('infants/matriculate', [
            'infante' => $infante,
            'spaces' => $spaces,
            'selectedSpaceId' => $selectedSpaceId,
            'currentYear' => (int)date('Y'),
            'error' => $error,
            'success' => $success,
        ]);
    }

    public function createForm(array $user): void
    {
        $spaces = $this->db->query('SELECT id_espacio, nombre_espacio, turno, cupo_maximo, cupo_disponible FROM espacio_formativo WHERE activo = 1 ORDER BY id_espacio')->fetchAll(PDO::FETCH_ASSOC);
        $tutors = $this->db->query('SELECT id_tutor, dni, nombre, apellido, parentesco FROM tutor_responsable ORDER BY apellido, nombre')->fetchAll(PDO::FETCH_ASSOC);

        $error = $_SESSION['mat_create_error'] ?? '';
        $old = $_SESSION['mat_create_old'] ?? [];
        unset($_SESSION['mat_create_error'], $_SESSION['mat_create_old']);

        renderView('infants/create', [
            'spaces' => $spaces,
            'tutors' => $tutors,
            'currentYear' => (int)date('Y'),
            'error' => $error,
            'old' => $old,
        ]);
    }

    public function createSubmit(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403); echo 'Solicitud inválida.'; return;
        }

        // Retain only scalar form fields, never the CSRF token, for validation redirects.
        $_SESSION['mat_create_old'] = [];
        foreach (['dni', 'nombre', 'apellido', 'fecha_nacimiento', 'escuela_contra_turno', 'id_tutor', 'tutor_dni', 'tutor_nombre', 'tutor_apellido', 'tutor_parentesco', 'tutor_telefono', 'tutor_email', 'tutor_domicilio', 'id_espacio', 'ciclo_lectivo'] as $field) {
            if (is_string($_POST[$field] ?? null)) $_SESSION['mat_create_old'][$field] = $_POST[$field];
        }

        $infant = [
            'dni' => $_POST['dni'] ?? '',
            'nombre' => trim((string)($_POST['nombre'] ?? '')),
            'apellido' => trim((string)($_POST['apellido'] ?? '')),
            'fecha_nacimiento' => trim((string)($_POST['fecha_nacimiento'] ?? '')),
            'escuela_contra_turno' => trim((string)($_POST['escuela_contra_turno'] ?? '')),
        ];

        $tutor = [
            'id_tutor' => filter_input(INPUT_POST, 'id_tutor', FILTER_VALIDATE_INT) ?: null,
            'dni' => $_POST['tutor_dni'] ?? '',
            'nombre' => trim((string)($_POST['tutor_nombre'] ?? '')),
            'apellido' => trim((string)($_POST['tutor_apellido'] ?? '')),
            'parentesco' => trim((string)($_POST['tutor_parentesco'] ?? 'Madre')),
            'telefono_whatsapp' => trim((string)($_POST['tutor_telefono'] ?? '')),
            'email' => trim((string)($_POST['tutor_email'] ?? '')),
            'domicilio_barrio' => trim((string)($_POST['tutor_domicilio'] ?? 'Barrio A-4')),
        ];

        $idEspacio = filter_input(INPUT_POST, 'id_espacio', FILTER_VALIDATE_INT) ?: null;
        $cicloLectivo = filter_input(INPUT_POST, 'ciclo_lectivo', FILTER_VALIDATE_INT) ?: (int)date('Y');

        if ($infant['dni'] === '' || $infant['nombre'] === '' || $infant['apellido'] === '' || $infant['fecha_nacimiento'] === '') {
            $_SESSION['mat_create_error'] = 'Por favor complete todos los datos requeridos del infante.';
            redirectTo('/infantes/alta');
        }

        try {
            $this->model->registerAndEnroll($infant, $tutor, $idEspacio, $cicloLectivo, (int)$user['id_usuario']);
            unset($_SESSION['mat_create_old'], $_SESSION['mat_create_error']);
            $_SESSION['mat_success'] = '¡Alta confirmada! ' . $infant['nombre'] . ' ' . $infant['apellido'] . ' (DNI ' . $infant['dni'] . ') fue registrado/a correctamente.';
            redirectTo('/infantes?dni=' . rawurlencode($infant['dni']));
        } catch (DomainException|InvalidArgumentException|OutOfBoundsException $e) {
            $_SESSION['mat_create_error'] = $e->getMessage();
            redirectTo('/infantes/alta');
        }
    }

    public function matriculate(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403); echo 'Solicitud inválida.'; return;
        }

        $idInfante = filter_input(INPUT_POST, 'id_infante', FILTER_VALIDATE_INT);
        $idEspacio = filter_input(INPUT_POST, 'id_espacio', FILTER_VALIDATE_INT);
        $cicloLectivo = filter_input(INPUT_POST, 'ciclo_lectivo', FILTER_VALIDATE_INT) ?: (int)date('Y');

        if (!$idInfante || !$idEspacio) {
            http_response_code(400); echo 'Datos incompletos.'; return;
        }

        try {
            $idMatricula = $this->model->matriculate($idInfante, $idEspacio, $cicloLectivo, (int)$user['id_usuario']);
            $_SESSION['mat_success'] = '¡Matriculación confirmada exitosamente!';
            redirectTo('/infantes/legajo?id=' . $idInfante);
        } catch (DomainException $e) {
            http_response_code(409);
            echo escape($e->getMessage());
            return;
        } catch (OutOfBoundsException $e) {
            http_response_code(404);
            echo escape($e->getMessage());
            return;
        }
    }

    public function dossier(array $user): void
    {
        $idInfante = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$idInfante) {
            http_response_code(400); echo 'Identificador inválido.'; return;
        }

        $dossier = $this->model->dossier($idInfante, (int)$user['id_usuario'], (string)$user['role']);
        if (!$dossier) {
            http_response_code(404); echo 'Infante no encontrado.'; return;
        }

        $success = $_SESSION['mat_success'] ?? '';
        unset($_SESSION['mat_success']);

        renderView('infants/dossier', [
            'd' => $dossier,
            'userRole' => $user['role'],
            'canArchive' => empty($user['preview_role'])
                && (new DirectorPolicy($this->db))->isDirector((int)$user['id_usuario']),
            'success' => $success,
        ]);
    }
}
