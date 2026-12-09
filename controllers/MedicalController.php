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

        try {
            $record = $this->model->getPublicRecord($idInfante, (int)($user['id_usuario'] ?? 0), (string)($user['role'] ?? ''));
        } catch (DomainException) {
            http_response_code(403); echo 'Acceso denegado.'; return;
        }
        if (!$record) {
            http_response_code(404); echo 'Infante no encontrado.'; return;
        }

        if (!empty($record['preventivo'])) {
            renderView('medical/index', ['r' => $record]);
            return;
        }

        $error = $_SESSION['med_error'] ?? '';
        $success = $_SESSION['med_success'] ?? '';
        unset($_SESSION['med_error'], $_SESSION['med_success']);

        $canAddApto = $this->model->canRegisterApto((int)($user['id_usuario'] ?? 0));
        $canAddVaccine = $this->model->canRegisterVaccine((int)($user['id_usuario'] ?? 0));

        renderView('medical/index', [
            'r' => $record,
            'userRole' => $user['role'],
            'error' => $error,
            'success' => $success,
            'canAddApto' => $canAddApto,
            'canAddVaccine' => $canAddVaccine,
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
        } catch (InvalidArgumentException $e) {
            http_response_code(400); echo $e->getMessage(); return;
        } catch (DomainException $e) {
            http_response_code(403); echo $e->getMessage(); return;
        } catch (Throwable) {
            http_response_code(500); echo 'No se pudo actualizar la ficha médica.'; return;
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

        if ($type === 'vacuna') {
            $this->handleAddVaccine($idInfante, $idFicha, $user);
            return;
        }

        redirectTo('/infantes/medica?id=' . $idInfante);
    }

    private function handleAddVaccine(int $idInfante, int $idFicha, array $user): void
    {
        foreach (['nombre_vacuna', 'dosis', 'estado_vacunacion', 'fecha_aplicacion', 'lote', 'centro_salud', 'centro_salud_efector'] as $f) {
            if (isset($_POST[$f]) && !is_scalar($_POST[$f])) {
                http_response_code(400);
                echo 'Datos de vacuna inválidos.';
                return;
            }
        }

        $lote = isset($_POST['lote']) && trim((string)$_POST['lote']) !== '' ? trim((string)$_POST['lote']) : null;
        $centro = isset($_POST['centro_salud_efector']) && trim((string)$_POST['centro_salud_efector']) !== ''
            ? trim((string)$_POST['centro_salud_efector'])
            : (isset($_POST['centro_salud']) && trim((string)$_POST['centro_salud']) !== '' ? trim((string)$_POST['centro_salud']) : null);
        $fecha = isset($_POST['fecha_aplicacion']) && trim((string)$_POST['fecha_aplicacion']) !== ''
            ? trim((string)$_POST['fecha_aplicacion'])
            : null;

        try {
            $this->model->addVaccine(
                $idFicha,
                (string)($_POST['nombre_vacuna'] ?? ''),
                (string)($_POST['dosis'] ?? ''),
                (string)($_POST['estado_vacunacion'] ?? 'Aplicada'),
                $fecha,
                (int)($user['id_usuario'] ?? 0),
                $idInfante,
                $lote,
                $centro
            );
            $_SESSION['med_success'] = 'Dosis de vacuna registrada en carnet digital.';
            redirectTo('/infantes/medica?id=' . $idInfante);
        } catch (DomainException $e) {
            http_response_code(403);
            echo escape($e->getMessage());
        } catch (InvalidArgumentException $e) {
            http_response_code(409);
            echo escape($e->getMessage());
        } catch (PDOException) {
            http_response_code(500);
            echo 'Error interno al registrar la dosis de vacuna.';
        } catch (Throwable) {
            http_response_code(500);
            echo 'Error inesperado.';
        }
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
            $path = '/infantes/medica?id=' . $idInfante;
            if (trim((string)($_SERVER['HTTP_ACCEPT'] ?? '')) === 'application/json') {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['redirect' => BASE_PATH . $path]);
                return;
            }
            redirectTo($path);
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
