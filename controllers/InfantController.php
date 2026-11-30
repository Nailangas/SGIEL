<?php
declare(strict_types=1);

final class InfantController
{
    public function __construct(private InfantRegistry $model, private PDO $db) {}

    public function search(array $user): void
    {
        $filters = [
            'dni' => array_key_exists('dni', $_GET) ? $_GET['dni'] : '',
            'nombre' => $_GET['nombre'] ?? '',
            'dni_tutor' => array_key_exists('dni_tutor', $_GET) ? $_GET['dni_tutor'] : '',
            'apellido_tutor' => $_GET['apellido_tutor'] ?? '',
            'id_espacio' => $_GET['id_espacio'] ?? '',
            'turno' => $_GET['turno'] ?? '',
            'estado' => $_GET['estado'] ?? '',
        ];
        $page = max(1, (int)($_GET['pagina'] ?? 1));

        try {
            $result = $this->model->search($filters, $page);
        } catch (InvalidArgumentException $e) {
            http_response_code(422); echo escape($e->getMessage()); return;
        }

        // Fetch spaces for selector
        $spaces = $this->db->query('SELECT id_espacio, nombre_espacio FROM espacio_formativo ORDER BY id_espacio')->fetchAll(PDO::FETCH_ASSOC);

        $success = $_SESSION['mat_success'] ?? '';
        unset($_SESSION['mat_success']);
        $canManageInfants = ($user['role'] ?? '') === 'SuperAdmin'
            && (new DirectorPolicy($this->db))->isDirector((int)$user['id_usuario']);

        renderView('infants/index', [
            'filters' => $filters,
            'result' => $result,
            'spaces' => $spaces,
            'page' => $page,
            'user' => $user,
            'success' => $success,
            'canManageInfants' => $canManageInfants,
        ]);
    }

    public function waitlist(array $user): void
    {
        if (!(new DirectorPolicy($this->db))->isDirector((int)$user['id_usuario'])) {
            http_response_code(403); echo 'Acceso denegado.'; return;
        }
        $aspirant = null;
        if (array_key_exists('aspirant_dni', $_GET)) {
            try {
                $aspirant = $this->model->findAspirant($_GET['aspirant_dni']);
                if ($aspirant === null) { http_response_code(404); echo 'Aspirante no encontrado.'; return; }
            } catch (InvalidArgumentException $e) {
                http_response_code(422); echo escape($e->getMessage()); return;
            }
        }
        $idEspacio = filter_input(INPUT_GET, 'id_espacio', FILTER_VALIDATE_INT) ?: null;
        $waitlist = $this->model->listWaitlist($idEspacio);
        $spaces = $this->db->query('SELECT id_espacio, nombre_espacio, cupo_disponible FROM espacio_formativo ORDER BY id_espacio')->fetchAll(PDO::FETCH_ASSOC);

        $error = $_SESSION['waitlist_error'] ?? '';
        $success = $_SESSION['waitlist_success'] ?? '';
        unset($_SESSION['waitlist_error'], $_SESSION['waitlist_success']);

        renderView('infants/waitlist', [
            'waitlist' => $waitlist,
            'aspirant' => $aspirant,
            'offers' => (new VacancyReservations($this->db))->listPending($idEspacio),
            'spaces' => $spaces,
            'idEspacio' => $idEspacio,
            'error' => $error,
            'success' => $success,
        ]);
    }

    public function respondOffer(array $user, bool $accept): void
    {
        if (!(new DirectorPolicy($this->db))->isDirector((int)$user['id_usuario'])) {
            http_response_code(403); echo 'Acceso denegado.'; return;
        }
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $id = $_POST['id_espera'] ?? null; $space = $_POST['id_espacio'] ?? null;
        if (!is_scalar($id) || !is_scalar($space) || !filter_var($id, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) || !filter_var($space, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]])) {
            http_response_code(422); echo 'Oferta inválida.'; return;
        }
        try {
            (new VacancyReservations($this->db))->respond((int)$id,(int)$space,(int)$user['id_usuario'],$accept);
            echo $accept ? 'Vacante aceptada. Pendiente de matrícula.' : 'Vacante rechazada.';
        } catch (UnexpectedValueException $e) {
            http_response_code(403); echo 'Acceso denegado.';
        } catch (OutOfBoundsException $e) {
            http_response_code(404); echo escape($e->getMessage());
        } catch (DomainException $e) {
            http_response_code(409); echo escape($e->getMessage());
        } catch (Throwable $e) {
            http_response_code(500); echo 'No se pudo registrar la respuesta.';
        }
    }

    public function enqueue(array $user): void
    {
        if (!(new DirectorPolicy($this->db))->isDirector((int)$user['id_usuario'])) {
            http_response_code(403); echo 'Acceso denegado.'; return;
        }
        if (!validCsrf()) {
            http_response_code(403); echo 'Solicitud inválida.'; return;
        }

        try {
            $res = $this->model->enqueue($_POST, (int)$user['id_usuario']);
            $_SESSION['waitlist_success'] = "¡Aspirante {$res['infante']} encolado en {$res['salita']}! Posición de orden FIFO: #{$res['posicion']}.";
            redirectTo('/infantes/espera' . (!empty($_POST['id_espacio']) ? '?id_espacio=' . (int)$_POST['id_espacio'] : ''));
        } catch (DomainException $e) {
            http_response_code(409);
            echo escape($e->getMessage());
            return;
        } catch (OutOfBoundsException $e) {
            http_response_code(404);
            echo escape($e->getMessage());
            return;
        } catch (UnexpectedValueException $e) {
            http_response_code(403); echo 'Acceso denegado.'; return;
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo escape($e->getMessage());
            return;
        }
    }

    public function vacancyTokenForm(): void
    {
        $token = is_string($_GET['token'] ?? null) ? trim($_GET['token']) : '';
        $preDecision = is_string($_GET['decision'] ?? null) ? trim($_GET['decision']) : '';
        if (!in_array($preDecision, ['aceptar', 'rechazar'], true)) {
            $preDecision = '';
        }
        $offer = $token !== '' ? (new VacancyReservations($this->db))->findByToken($token) : null;
        if (!$offer) {
            http_response_code(404);
        }
        renderView('infants/vacancy_response', [
            'token' => $token,
            'offer' => $offer,
            'preDecision' => $preDecision,
            'error' => '',
            'result' => null,
        ]);
    }

    public function vacancyTokenSubmit(): void
    {
        if (!validCsrf()) {
            http_response_code(403);
            echo 'Solicitud inválida.';
            return;
        }
        $token = is_string($_POST['token'] ?? null) ? trim($_POST['token']) : '';
        $decision = is_string($_POST['decision'] ?? null) ? trim($_POST['decision']) : '';
        $reservations = new VacancyReservations($this->db);
        $offer = $token !== '' ? $reservations->findByToken($token) : null;

        if (!$offer || !in_array($decision, ['aceptar', 'rechazar'], true)) {
            http_response_code(400);
            renderView('infants/vacancy_response', [
                'token' => $token,
                'offer' => $offer,
                'preDecision' => '',
                'error' => 'La solicitud de respuesta es inválida.',
                'result' => null,
            ]);
            return;
        }

        try {
            $res = $reservations->respondByToken($token, $decision === 'aceptar');
            $updated = $reservations->findByToken($token);
            renderView('infants/vacancy_response', [
                'token' => $token,
                'offer' => $updated ?? $offer,
                'preDecision' => $decision,
                'error' => '',
                'result' => $res,
            ]);
        } catch (DomainException|OutOfBoundsException $e) {
            http_response_code($e instanceof OutOfBoundsException ? 404 : 409);
            renderView('infants/vacancy_response', [
                'token' => $token,
                'offer' => $offer,
                'preDecision' => $decision,
                'error' => $e->getMessage(),
                'result' => null,
            ]);
        } catch (Throwable) {
            http_response_code(503);
            renderView('infants/vacancy_response', [
                'token' => $token,
                'offer' => $offer,
                'preDecision' => $decision,
                'error' => 'No se pudo procesar tu respuesta. Intentá nuevamente más tarde.',
                'result' => null,
            ]);
        }
    }
}
