<?php
declare(strict_types=1);

final class MedicalController
{
    public function __construct(private MedicalRecord $model) {}

    public function show(array $user): void
    {
        $idInfante = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : null;
        if (!$idInfante) {
            http_response_code(400); echo 'Identificador inválido.'; return;
        }

        $record = $this->model->getFullRecord($idInfante);
        if (!$record) {
            http_response_code(404); echo 'Infante no encontrado.'; return;
        }

        $error = $_SESSION['med_error'] ?? '';
        $success = $_SESSION['med_success'] ?? '';
        unset($_SESSION['med_error'], $_SESSION['med_success']);

        $canAddApto = $this->model->canRegisterApto((int)($user['id_usuario'] ?? 0));

        renderView('medical/index', [
            'r' => $record,
            'userRole' => $user['role'],
            'error' => $error,
            'success' => $success,
            'canAddApto' => $canAddApto,
        ]);
    }

    public function saveBasic(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $idInfante = filter_input(INPUT_POST, 'id_infante', FILTER_VALIDATE_INT);
        if (!$idInfante) { http_response_code(400); echo 'Datos incompletos.'; return; }

        try {
            $this->model->saveBasic($idInfante, $_POST, (int)$user['id_usuario']);
            $_SESSION['med_success'] = 'Datos clínicos básicos actualizados.';
        } catch (Exception $e) {
            $_SESSION['med_error'] = $e->getMessage();
        }
        redirectTo('/infantes/medica?id=' . $idInfante);
    }

    public function addComponent(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $idFicha = filter_input(INPUT_POST, 'id_ficha', FILTER_VALIDATE_INT);
        $idInfante = filter_input(INPUT_POST, 'id_infante', FILTER_VALIDATE_INT);
        $type = $_POST['component_type'] ?? '';

        if (!$idFicha || !$idInfante) { http_response_code(400); echo 'Ficha no inicializada.'; return; }

        if (!is_scalar($_POST['component_type'] ?? '')) {
            http_response_code(400);
            echo 'Datos de apto físico inválidos.';
            return;
        }

        $type = (string)($_POST['component_type'] ?? '');

        if ($type === 'apto') {
            $this->handleAddApto($idInfante, $idFicha, $user);
            return;
        }

        if ($type === 'cardio') {
            $this->handleAddCardio($idInfante, $idFicha, $user);
            return;
        }

        if ($type === 'alergia') {
            $this->handleAddAllergy($idInfante, $idFicha, $user);
            return;
        }

        try {
            if ($type === 'vacuna') {
                $this->model->addVaccine($idFicha, $_POST['nombre_vacuna'] ?? '', $_POST['dosis'] ?? '', $_POST['estado_vacunacion'] ?? 'Aplicada', $_POST['fecha_aplicacion'] ?? null, (int)$user['id_usuario']);
                $_SESSION['med_success'] = 'Vacuna registrada en carnet digital.';
            }
        } catch (Exception $e) {
            http_response_code(409);
            echo escape($e->getMessage());
            return;
        }

        redirectTo('/infantes/medica?id=' . $idInfante);
    }

    private function handleAddApto(int $idInfante, int $idFicha, array $user): void
    {
        foreach (['profesional_firmante', 'matricula_profesional', 'fecha_emision', 'fecha_vencimiento', 'observaciones'] as $f) {
            if (isset($_POST[$f]) && is_array($_POST[$f])) {
                http_response_code(400);
                echo 'Datos de apto físico inválidos.';
                return;
            }
        }

        try {
            $this->model->addApto($idInfante, $idFicha, $_POST, (int)($user['id_usuario'] ?? 0));
            $_SESSION['med_success'] = 'Certificado de apto físico registrado correctamente.';
            redirectTo('/infantes/medica?id=' . $idInfante);
        } catch (DomainException $e) {
            http_response_code(403);
            echo escape($e->getMessage());
        } catch (InvalidArgumentException $e) {
            http_response_code(409);
            echo escape($e->getMessage());
        } catch (PDOException) {
            http_response_code(500);
            echo 'Error interno al registrar el apto físico.';
        } catch (Throwable) {
            http_response_code(500);
            echo 'Error inesperado.';
        }
    }

    private function handleAddCardio(int $idInfante, int $idFicha, array $user): void
    {
        foreach (['fecha_estudio', 'cardiologo_firmante', 'matricula_profesional', 'resultado_diagnostico', 'indicaciones_cuidado'] as $f) {
            if (isset($_POST[$f]) && !is_scalar($_POST[$f])) {
                http_response_code(400);
                echo 'Datos de estudio cardiológico inválidos.';
                return;
            }
        }

        try {
            $this->model->addCardio(
                $idFicha,
                (string)($_POST['fecha_estudio'] ?? date('Y-m-d')),
                (string)($_POST['cardiologo_firmante'] ?? ''),
                (string)($_POST['matricula_profesional'] ?? ''),
                (string)($_POST['resultado_diagnostico'] ?? 'Normal'),
                (string)($_POST['indicaciones_cuidado'] ?? ''),
                (int)($user['id_usuario'] ?? 0),
                $idInfante
            );
            $_SESSION['med_success'] = 'Estudio de cardiograma registrado.';
            redirectTo('/infantes/medica?id=' . $idInfante);
        } catch (DomainException $e) {
            http_response_code(403);
            echo escape($e->getMessage());
        } catch (InvalidArgumentException $e) {
            http_response_code(409);
            echo escape($e->getMessage());
        } catch (PDOException) {
            http_response_code(500);
            echo 'Error interno al registrar el estudio cardiológico.';
        } catch (Throwable) {
            http_response_code(500);
            echo 'Error inesperado.';
        }
    }

    private function handleAddAllergy(int $idInfante, int $idFicha, array $user): void
    {
        foreach (['alergeno_prohibido', 'dieta_sustituta', 'nivel_gravedad'] as $f) {
            if (isset($_POST[$f]) && !is_scalar($_POST[$f])) {
                http_response_code(400);
                echo 'Datos de alergia alimentaria inválidos.';
                return;
            }
        }

        try {
            $this->model->addAllergy(
                $idFicha,
                (string)($_POST['alergeno_prohibido'] ?? ''),
                (string)($_POST['dieta_sustituta'] ?? ''),
                (string)($_POST['nivel_gravedad'] ?? 'Moderada'),
                (int)($user['id_usuario'] ?? 0),
                $idInfante
            );
            $_SESSION['med_success'] = 'Alergia alimentaria registrada y sincronizada con comedor.';
            redirectTo('/infantes/medica?id=' . $idInfante);
        } catch (DomainException $e) {
            http_response_code(403);
            echo escape($e->getMessage());
        } catch (InvalidArgumentException $e) {
            http_response_code(409);
            echo escape($e->getMessage());
        } catch (PDOException) {
            http_response_code(500);
            echo 'Error interno al registrar la alergia alimentaria.';
        } catch (Throwable) {
            http_response_code(500);
            echo 'Error inesperado.';
        }
    }
}
