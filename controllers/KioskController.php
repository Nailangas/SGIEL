<?php
declare(strict_types=1);

final class KioskController
{
    public function __construct(private KioskAttendance $model, private KioskTerminal $terminal, private DirectorPolicy $directors) {}

    public function manage(array $user, bool $post = false): void
    {
        if (!$this->directors->isDirector((int) $user['id_usuario'])) {
            $this->manageError('Solo la Directora activa puede habilitar la terminal.'); return;
        }
        if (!$post) {
            renderView('kiosk/terminal', [
                'terminals' => $this->terminal->recentTerminals(10),
                'currentValid' => $this->terminal->valid(),
            ]);
            return;
        }
        if (!validCsrf()) { $this->manageError('Solicitud inválida.'); return; }
        if (!$this->terminal->transportAllowed()) {
            http_response_code(403);
            if ($this->wantsHtml()) {
                renderView('kiosk/status', [
                    'statusHeading' => 'Conexión Segura Requerida (CU-13)',
                    'statusMessage' => 'Se requiere HTTPS para habilitar la terminal.',
                    'statusDetail' => 'Para resguardar el token criptográfico de la terminal única, la habilitación solo se permite sobre HTTPS o en entorno local autorizado (localhost / 127.0.0.1).',
                    'statusIcon' => 'fa-solid fa-lock',
                ]);
                return;
            }
            echo 'Se requiere HTTPS para habilitar la terminal.';
            return;
        }
        $this->terminal->enable((int) $user['id_usuario']);
        destroyWebSession();
        redirectTo('/fichaje?terminal_habilitada=1');
    }

    private function manageError(string $message): void
    {
        http_response_code(403);
        if ($this->wantsHtml()) {
            renderView('kiosk/status', ['statusMessage' => $message, 'statusDetail' => 'Volvé al inicio e ingresá nuevamente para continuar.']);
            return;
        }
        echo $message;
    }

    private function wantsHtml(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')
            && is_file(dirname(__DIR__) . '/views/kiosk/status.php');
    }

    private function authorized(): bool
    {
        if ($this->terminal->valid()) return true;
        http_response_code(403);
        if ($this->wantsHtml()) {
            renderView('kiosk/status', [
                'statusHeading' => 'Terminal Quiosco No Habilitada',
                'statusMessage' => 'Terminal no habilitada.',
                'statusDetail' => 'Este navegador aún no posee una credencial institucional activa para fichaje. Ingresá como Dirección en /terminal para autorizar el equipo.',
                'statusIcon' => 'fa-solid fa-desktop',
            ]);
            return false;
        }
        echo 'Terminal no habilitada.';
        return false;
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
            'terminalEnabled' => ($_GET['terminal_habilitada'] ?? '') === '1',
        ]);
    }

    public function punch(): void
    {
        if (!$this->authorized()) return;
        $dni = $_POST['dni'] ?? '';
        $pin = $_POST['pin'] ?? '';

        if (!is_string($dni) || !is_string($pin)) {
            $this->punchError(400, 'Parámetros inválidos.'); return;
        }

        try {
            $res = $this->model->recordPunch($dni, $pin);
            $_SESSION['kiosk_message'] = $res;
            redirectTo('/fichaje');
        } catch (DomainException $e) {
            $this->punchError(409, $e->getMessage());
        } catch (InvalidArgumentException $e) {
            $this->punchError(422, $e->getMessage());
        }
    }

    private function punchError(int $code, string $message): void
    {
        http_response_code($code);
        if ($this->wantsHtml()) {
            renderView('kiosk/status', [
                'statusHeading' => 'Estado del fichaje',
                'statusMessage' => $message,
                'statusDetail' => $message === 'Su jornada ya está cerrada.'
                    ? 'Ya existe una jornada finalizada para hoy. No se permite una segunda entrada el mismo día. Si necesitás ayuda, consultá a Dirección.'
                    : 'No se pudo registrar el fichaje. Revisá los datos o consultá a Dirección si necesitás ayuda.',
                'statusPunchReturn' => true,
            ]);
            return;
        }
        echo escape($message);
    }
}
