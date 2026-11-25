<?php
declare(strict_types=1);

final class JornadaController
{
    public function __construct(private KioskAttendance $model) {}

    public function list(array $user): void
    {
        $search = $_GET['q'] ?? '';
        if (!is_string($search)) {
            http_response_code(400); echo 'Búsqueda inválida.'; return;
        }
        $search = trim($search);
        $inconclusas = $this->model->listInconclusive($search);
        $error = $_SESSION['jornada_error'] ?? '';
        $success = $_SESSION['jornada_success'] ?? '';
        unset($_SESSION['jornada_error'], $_SESSION['jornada_success']);

        renderView('jornadas/inconclusas', [
            'inconclusas' => $inconclusas,
            'search' => $search,
            'error' => $error,
            'success' => $success,
        ]);
    }

    public function regularize(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403); echo 'Solicitud inválida.'; return;
        }

        $idJornada = filter_input(INPUT_POST, 'id_jornada', FILTER_VALIDATE_INT);
        $accionResolucion = $_POST['accion_resolucion'] ?? null;
        $horaSalida = $_POST['hora_salida'] ?? null;
        $justificacion = array_key_exists('motivo', $_POST) ? $_POST['motivo'] : ($_POST['justificacion'] ?? '');

        if (!$idJornada || !is_string($justificacion)) {
            http_response_code(400); echo 'Datos incompletos.'; return;
        }
        if ($accionResolucion === 'anular') {
            $horaSalida = null;
        } elseif ($accionResolucion === 'regularizar' && (!is_string($horaSalida) || trim($horaSalida) === '')) {
            http_response_code(422);
            $_SESSION['jornada_error'] = 'Debe indicar la hora de salida real para regularizar la jornada.';
            redirectTo('/jornadas/inconclusas');
            return;
        }

        try {
            $horaFinal = is_string($horaSalida) && trim($horaSalida) !== '' ? $horaSalida : null;
            $this->model->regularize($idJornada, $horaFinal, $justificacion, (int)$user['id_usuario']);
            $_SESSION['jornada_success'] = 'Jornada regularizada correctamente.';
        } catch (UnexpectedValueException $e) {
            http_response_code(403); echo $e->getMessage(); return;
        } catch (DomainException $e) {
            http_response_code(409);
            $_SESSION['jornada_error'] = $e->getMessage();
        } catch (OutOfBoundsException $e) {
            http_response_code(404);
            $_SESSION['jornada_error'] = $e->getMessage();
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            $_SESSION['jornada_error'] = $e->getMessage();
        }

        redirectTo('/jornadas/inconclusas');
    }
}
