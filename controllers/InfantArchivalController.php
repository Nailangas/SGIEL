<?php
declare(strict_types=1);

final class InfantArchivalController
{
    public function __construct(private InfantArchival $model, private DirectorPolicy $policy) {}

    public function handle(array $user, bool $save = false): void
    {
        $actor = (int)$user['id_usuario'];
        if (!$this->policy->isDirector($actor)) { http_response_code(403); echo 'Solo la Directora activa puede dar de baja.'; return; }
        if ($save && !validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $input = $save ? $_POST : $_GET;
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
