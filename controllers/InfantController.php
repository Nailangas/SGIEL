<?php
declare(strict_types=1);

final class InfantController
{
    public function __construct(private InfantRegistry $model, private PDO $db) {}

    public function search(array $user): void
    {
        $filters = [
            'dni' => $_GET['dni'] ?? '',
            'nombre' => $_GET['nombre'] ?? '',
            'dni_tutor' => $_GET['dni_tutor'] ?? '',
            'id_espacio' => $_GET['id_espacio'] ?? '',
            'turno' => $_GET['turno'] ?? '',
            'estado' => $_GET['estado'] ?? '',
        ];
        $page = max(1, (int)($_GET['pagina'] ?? 1));

        $result = $this->model->search($filters, $page);

        // Fetch spaces for selector
        $spaces = $this->db->query('SELECT id_espacio, nombre_espacio FROM espacio_formativo ORDER BY id_espacio')->fetchAll(PDO::FETCH_ASSOC);

        renderView('infants/index', [
            'filters' => $filters,
            'result' => $result,
            'spaces' => $spaces,
            'page' => $page,
            'user' => $user,
        ]);
    }

    public function waitlist(array $user): void
    {
        $idEspacio = filter_input(INPUT_GET, 'id_espacio', FILTER_VALIDATE_INT) ?: null;
        $waitlist = $this->model->listWaitlist($idEspacio);
        $spaces = $this->db->query('SELECT id_espacio, nombre_espacio, cupo_disponible FROM espacio_formativo ORDER BY id_espacio')->fetchAll(PDO::FETCH_ASSOC);

        $error = $_SESSION['waitlist_error'] ?? '';
        $success = $_SESSION['waitlist_success'] ?? '';
        unset($_SESSION['waitlist_error'], $_SESSION['waitlist_success']);

        renderView('infants/waitlist', [
            'waitlist' => $waitlist,
            'spaces' => $spaces,
            'idEspacio' => $idEspacio,
            'error' => $error,
            'success' => $success,
        ]);
    }

    public function enqueue(array $user): void
    {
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
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo escape($e->getMessage());
            return;
        }
    }
}
