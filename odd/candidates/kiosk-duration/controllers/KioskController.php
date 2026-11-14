<?php
declare(strict_types=1);

final class KioskController
{
    public function __construct(private KioskAttendance $model, private KioskTerminal $terminal, private DirectorPolicy $directors) {}

    public function manage(array $user, bool $post = false): void
    {
        if (!$this->directors->isDirector((int) $user['id_usuario'])) {
            http_response_code(403); echo 'Solo la Directora activa puede habilitar la terminal.'; return;
        }
        if (!$post) { renderView('kiosk/terminal'); return; }
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        if (!$this->terminal->transportAllowed()) {
            http_response_code(403); echo 'Se requiere HTTPS para habilitar la terminal.'; return;
        }
        $this->terminal->enable((int) $user['id_usuario']);
        destroyWebSession();
        redirectTo('/fichaje');
    }

    private function authorized(): bool
    {
        if ($this->terminal->valid()) return true;
        http_response_code(403); echo 'Terminal no habilitada.'; return false;
    }

    public function show(): void
    {
        if (!$this->authorized()) return;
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
        if (!$this->authorized()) return;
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
