<?php
declare(strict_types=1);

final class NoticeOfAbsenceController
{
    public function __construct(private NoticeOfAbsence $model) {}

    public function handle(array $user, bool $save = false): void
    {
        $auxiliary = $this->model->auxiliary((int) $user['id_usuario']);
        if (!$auxiliary) {
            http_response_code(403);
            echo 'Se requiere un legajo activo de Auxiliar de Sala vinculado a tu cuenta.';
            return;
        }

        $error = $_SESSION['absence_error'] ?? '';
        $success = $_SESSION['absence_success'] ?? '';
        unset($_SESSION['absence_error'], $_SESSION['absence_success']);

        $old = [];
        if ($save) {
            if (!validCsrf()) {
                http_response_code(403);
                echo 'Solicitud inválida.';
                return;
            }
            try {
                $created = $this->model->save((int) $user['id_usuario'], $_POST);
                $_SESSION['absence_success'] = $created
                    ? 'Aviso registrado correctamente.'
                    : 'Ya existe una notificación cargada para este turno';
                redirectTo('/ausencias');
            } catch (InvalidArgumentException) {
                http_response_code(422);
                $error = 'Completá los campos obligatorios con una fecha actual o futura.';
                foreach (['fecha', 'turno', 'tipo_novedad', 'motivo', 'observacion'] as $field) {
                    if (is_string($_POST[$field] ?? null)) $old[$field] = $_POST[$field];
                }
            } catch (OutOfBoundsException) {
                http_response_code(403);
                echo 'El legajo ya no está habilitado.';
                return;
            }
        }

        renderView('absences/form', [
            'aux' => $auxiliary,
            'notices' => $this->model->noticesFor((int) $user['id_usuario']),
            'error' => $error,
            'success' => $success,
            'old' => $old,
        ]);
    }

    public function cancel(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $noticeId = filter_input(INPUT_POST, 'id_aviso', FILTER_VALIDATE_INT);
        if (!$noticeId) { http_response_code(400); echo 'Aviso inválido.'; return; }
        try {
            $this->model->requestCancellation((int) $user['id_usuario'], $noticeId);
            $_SESSION['absence_success'] = 'La cancelación quedó pendiente de revisión por Dirección.';
            redirectTo('/ausencias');
        } catch (OutOfBoundsException) { http_response_code(404); echo 'Aviso no encontrado.'; }
        catch (DomainException $error) { http_response_code(409); echo escape($error->getMessage()); }
    }

    public function review(array $user): void
    {
        if (!$this->model->isActualDirector((int) $user['id_usuario'])) { AuthMiddleware::renderAccessDenied('Solo la Directora activa puede revisar cancelaciones.'); return; }
        renderView('absences/review', ['notices' => $this->model->pendingReviews()]);
    }

    public function confirmReview(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $noticeId = filter_input(INPUT_POST, 'id_aviso', FILTER_VALIDATE_INT);
        $decision = $_POST['decision'] ?? '';
        if (!$noticeId || !is_string($decision)) { http_response_code(400); echo 'Datos inválidos.'; return; }
        try {
            $this->model->confirmCancellation((int) $user['id_usuario'], $noticeId, $decision);
            redirectTo('/ausencias/revision');
        } catch (InvalidArgumentException) { http_response_code(422); echo 'Decisión inválida.'; }
        catch (DomainException $error) { http_response_code(409); echo escape($error->getMessage()); }
        catch (LogicException) { http_response_code(403); echo 'Solo la Directora activa puede confirmar cancelaciones.'; }
    }
}
