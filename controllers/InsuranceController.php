<?php
declare(strict_types=1);

final class InsuranceController
{
    public function __construct(private InsurancePolicy $model) {}

    public function list(array $user): void
    {
        $policies = $this->model->list();
        $error = $_SESSION['ins_error'] ?? '';
        $success = $_SESSION['ins_success'] ?? '';
        unset($_SESSION['ins_error'], $_SESSION['ins_success']);

        renderView('insurance/index', [
            'policies' => $policies,
            'coverages' => InsurancePolicy::COVERAGES,
            'error' => $error,
            'success' => $success,
        ]);
    }

    public function save(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }

        try {
            $this->model->save($_POST, (int)$user['id_usuario']);
            $_SESSION['ins_success'] = 'Póliza de seguro registrada exitosamente.';
            redirectTo('/seguros');
        } catch (Exception $e) {
            http_response_code(422);
            echo escape($e->getMessage());
            return;
        }
    }
}
