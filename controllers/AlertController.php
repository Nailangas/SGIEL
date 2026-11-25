<?php
declare(strict_types=1);

final class AlertController
{
    public function __construct(private SystemAlert $model) {}

    public function index(array $user): void
    {
        $filters = [
            'tipo' => trim((string)($_GET['tipo'] ?? '')),
            'estado' => trim((string)($_GET['estado'] ?? 'pendiente')),
            'prioridad' => trim((string)($_GET['prioridad'] ?? '')),
        ];

        $alerts = $this->model->list($filters);
        $pendingCount = $this->model->pendingCount();

        $error = $_SESSION['alert_error'] ?? '';
        $success = $_SESSION['alert_success'] ?? '';
        unset($_SESSION['alert_error'], $_SESSION['alert_success']);

        renderView('alerts/index', [
            'user' => $user,
            'alerts' => $alerts,
            'filters' => $filters,
            'types' => SystemAlert::TYPES,
            'pendingCount' => $pendingCount,
            'error' => $error,
            'success' => $success,
        ]);
    }

    public function resolve(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403);
            echo 'Solicitud inválida.';
            return;
        }

        $id = filter_input(INPUT_POST, 'id_alerta', FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(400);
            echo 'Identificador de alerta inválido.';
            return;
        }

        try {
            $this->model->resolve($id, (int)$user['id_usuario']);
            $_SESSION['alert_success'] = 'Alerta marcada como resuelta.';
        } catch (Throwable $e) {
            $_SESSION['alert_error'] = 'No se pudo actualizar el estado de la alerta.';
        }

        redirectTo('/alertas');
    }
}
