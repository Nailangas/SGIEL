<?php
declare(strict_types=1);

final class KioskController
{
    public function __construct(private KioskAttendance $model) {}

    public function show(): void
    {
        $message = $_SESSION['kiosk_message'] ?? null;
        $error = $_SESSION['kiosk_error'] ?? null;
        unset($_SESSION['kiosk_message'], $_SESSION['kiosk_error']);

        renderView('kiosk/index', [
            'message' => $message,
            'error' => $error,
        ]);
    }

    public function punch(): void
    {
        $dni = $_POST['dni'] ?? '';
        $pin = $_POST['pin'] ?? '';

        if (!is_string($dni) || !is_string($pin)) {
            http_response_code(400); echo 'Parámetros inválidos.'; return;
        }

        try {
            $res = $this->model->recordPunch($dni, $pin);
            $_SESSION['kiosk_message'] = $res;
            redirectTo('/fichaje');
        } catch (DomainException $e) {
            http_response_code(409);
            echo escape($e->getMessage());
            return;
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo escape($e->getMessage());
            return;
        }
    }
}
