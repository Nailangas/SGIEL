<?php
declare(strict_types=1);

final class TutorNotificationController
{
    public function __construct(private TutorNotification $model) {}

    public function sendEmail(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403);
            echo 'Solicitud inválida.';
            return;
        }

        $returnTo = $this->sanitizeReturnTo($_POST['return_to'] ?? null);

        try {
            $sent = $this->model->sendEmail($_POST, (int)$user['id_usuario']);
            $msg = 'Correo enviado correctamente al tutor (' . $sent['destinatario'] . ').';
            if (str_starts_with($returnTo, '/infantes/espera')) {
                $_SESSION['waitlist_success'] = $msg;
            } else {
                $_SESSION['mat_success'] = $msg;
            }
            redirectTo($returnTo);
        } catch (UnexpectedValueException $e) {
            http_response_code(403);
            echo escape($e->getMessage());
        } catch (OutOfBoundsException $e) {
            http_response_code(404);
            echo escape($e->getMessage());
        } catch (InvalidArgumentException $e) {
            if ($returnTo !== '') {
                if (str_starts_with($returnTo, '/infantes/espera')) {
                    $_SESSION['waitlist_error'] = $e->getMessage();
                    redirectTo($returnTo);
                }
            }
            http_response_code(422);
            echo escape($e->getMessage());
        } catch (Throwable) {
            $errMsg = 'No se pudo enviar el correo al tutor. Verificá la configuración SMTP o el destinatario.';
            if (str_starts_with($returnTo, '/infantes/espera')) {
                $_SESSION['waitlist_error'] = $errMsg;
                redirectTo($returnTo);
            }
            http_response_code(502);
            echo $errMsg;
        }
    }

    private function sanitizeReturnTo(mixed $raw): string
    {
        if (!is_string($raw)) {
            return '/infantes/espera';
        }
        $raw = trim($raw);
        if (
            $raw === ''
            || !str_starts_with($raw, '/')
            || str_starts_with($raw, '//')
            || preg_match('/[\r\n\x00-\x1F\x7F]/', $raw) === 1
        ) {
            return '/infantes/espera';
        }
        foreach (['/infantes/espera', '/infantes/legajo', '/infantes', '/tutores/alta'] as $prefix) {
            if ($raw === $prefix || str_starts_with($raw, $prefix . '?')) {
                return $raw;
            }
        }
        return '/infantes/espera';
    }
}
