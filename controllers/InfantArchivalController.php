<?php
declare(strict_types=1);

final class InfantArchivalController
{
    public function __construct(private InfantArchival $model, private AdminAccessPolicy $policy) {}

    public function handle(array $user, bool $save = false): void
    {
        $actor = (int)$user['id_usuario'];
        if (!$this->policy->actorCanAdmin($actor)) { require_once __DIR__ . '/../middleware/AuthMiddleware.php'; AuthMiddleware::renderAccessDenied('Solo la Directora activa puede dar de baja.'); return; }
        if ($save && !validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $input = $save ? $_POST : $_GET;
        if ($save && ($input['individual'] ?? null) === '1') {
            if (($user['role'] ?? '') !== 'SuperAdmin') { http_response_code(403); echo 'Acceso denegado.'; return; }
            $id = $input['id_infante'] ?? null; $mat = $input['id_matricula'] ?? null; $reason = $input['motivo'] ?? null;
            $validId = static fn($v) => is_string($v) && preg_match('/^[1-9][0-9]{0,9}$/D', $v) && (float)$v <= 2147483647;
            if (!$validId($id) || !$validId($mat) || ($input['confirmar'] ?? null) !== '1' || !is_string($reason) || !mb_check_encoding($reason, 'UTF-8') || trim($reason) === '' || mb_strlen($reason) > 255 || preg_match('/[\x00-\x1f\x7f]/', $reason)) { http_response_code(400); echo 'Datos incompletos.'; return; }
            try {
                $action = $input['accion'] ?? null;
                if ($action === 'baja') {
                    if (count($this->model->activeEnrollments((int)$id)) !== 1) throw new DomainException('Se requiere una única matrícula vigente.');
                    $this->model->archive((int)$id, (int)$mat, $actor, trim($reason));
                } elseif ($action === 'reactivar') {
                    require_once __DIR__ . '/../models/InfantBatch.php';
                    $this->model->reactivate($input, $actor);
                } else { throw new InvalidArgumentException(); }
                $_SESSION['flash_success'] = 'Se actualizó el estado del expediente.';
                redirectTo('/infantes');
            } catch (InvalidArgumentException $e) { http_response_code(400); echo 'Datos incompletos.'; return; }
            catch (DomainException $e) { http_response_code(409); echo escape($e->getMessage()); return; }
            catch (OutOfBoundsException $e) { http_response_code(404); echo escape($e->getMessage()); return; }
        }
        $id = $input[$save ? 'id_infante' : 'id'] ?? null;
        $mat = $input['id_matricula'] ?? null;
        $valid = static fn($v) => is_string($v) && preg_match('/^[1-9][0-9]{0,9}$/D', $v) && (float)$v <= 2147483647;
        if (!$valid($id) || ($save && (!$valid($mat) || ($input['confirmar'] ?? null) !== '1'))) { http_response_code(400); echo 'Datos incompletos.'; return; }
        if ($save) {
            try {
                $this->model->archive((int)$id, (int)$mat, $actor);
                redirectTo('/infantes/legajo?id=' . (int)$id);
            } catch (DomainException $e) { http_response_code(409); echo escape($e->getMessage()); return; }
            catch (OutOfBoundsException $e) { http_response_code(404); echo escape($e->getMessage()); return; }
        }
        $enrollments = $this->model->activeEnrollments((int)$id);
        renderView('infants/archive', ['id' => (int)$id, 'enrollments' => $enrollments]);
    }
}
