<?php
declare(strict_types=1);

final class AssignmentController
{
    public function __construct(private RoomShiftAssignment $model) {}

    public function board(array $user): void
    {
        $date = $_GET['fecha'] ?? date('Y-m-d');
        $shift = $_GET['turno'] ?? 'Manana';
        if (!is_string($date) || !is_string($shift)) {
            http_response_code(400); echo 'Parámetros inválidos.'; return;
        }

        try {
            $data = $this->model->board($date, $shift);
        } catch (InvalidArgumentException $e) {
            http_response_code(400); echo escape($e->getMessage()); return;
        }

        $error = $_SESSION['assignment_error'] ?? '';
        $success = $_SESSION['assignment_success'] ?? '';
        unset($_SESSION['assignment_error'], $_SESSION['assignment_success']);

        $historyByAssignment = [];
        if (class_exists('Database') && class_exists('AssignmentHistory') && !empty($data['salitas'])) {
            try {
                $histModel = new AssignmentHistory(Database::getConexion());
                foreach ($data['salitas'] as $s) {
                    $aid = (int)($s['asignacion']['id_asignacion'] ?? 0);
                    if ($aid > 0) {
                        $historyByAssignment[$aid] = $histModel->versions($aid);
                    }
                }
            } catch (Throwable) {
                $historyByAssignment = [];
            }
        }

        renderView('assignments/index', array_merge($data, [
            'historyByAssignment' => $historyByAssignment,
            'error' => $error,
            'success' => $success,
        ]));
    }

    public function assign(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403); echo 'Solicitud inválida.'; return;
        }

        $espacioId = filter_input(INPUT_POST, 'id_espacio', FILTER_VALIDATE_INT);
        $auxiliarId = filter_input(INPUT_POST, 'id_auxiliar', FILTER_VALIDATE_INT);
        $date = $_POST['fecha'] ?? '';
        $shift = $_POST['turno'] ?? '';
        $forzar = isset($_POST['forzar']) && $_POST['forzar'] === '1';

        if (!$espacioId || !$auxiliarId || !is_string($date) || !is_string($shift)) {
            http_response_code(400); echo 'Datos incompletos.'; return;
        }

        try {
            $this->model->assign($espacioId, $date, $shift, $auxiliarId, (int)$user['id_usuario'], $forzar);
            $_SESSION['assignment_success'] = 'Cobertura "Solo por hoy" guardada correctamente.';
            redirectTo('/asignaciones?' . http_build_query(['fecha' => $date, 'turno' => $shift]));
        } catch (DomainException $e) {
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) {
                $_SESSION['assignment_error'] = $e->getMessage();
                redirectTo('/asignaciones?' . http_build_query(['fecha' => $date, 'turno' => $shift]));
            }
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

    public function assignHabitual(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403); echo 'Solicitud inválida.'; return;
        }
        $espacioId = filter_input(INPUT_POST, 'id_espacio', FILTER_VALIDATE_INT);
        $auxiliarId = filter_input(INPUT_POST, 'id_auxiliar', FILTER_VALIDATE_INT);
        $date = is_string($_POST['fecha'] ?? null) ? $_POST['fecha'] : date('Y-m-d');
        $shift = $_POST['turno'] ?? '';

        if (!$espacioId || !$auxiliarId || !is_string($shift)) {
            http_response_code(400); echo 'Datos incompletos.'; return;
        }

        try {
            $this->model->setHabitual($espacioId, $shift, $auxiliarId, (int)$user['id_usuario']);
            $_SESSION['assignment_success'] = 'Asignación habitual actualizada para este turno.';
            redirectTo('/asignaciones?' . http_build_query(['fecha' => $date, 'turno' => $shift]));
        } catch (DomainException|InvalidArgumentException|OutOfBoundsException $e) {
            $_SESSION['assignment_error'] = $e->getMessage();
            redirectTo('/asignaciones?' . http_build_query(['fecha' => $date, 'turno' => $shift]));
        }
    }
}
