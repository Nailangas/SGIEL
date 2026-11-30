<?php
declare(strict_types=1);

final class InsuranceController
{
    public function __construct(private InsurancePolicy $model) {}

    public function list(array $user): void
    {
        $allPolicies = $this->model->list();
        $filters = [
            'q' => is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '',
            'cobertura' => is_string($_GET['cobertura'] ?? null) ? trim($_GET['cobertura']) : '',
            'estado' => is_string($_GET['estado'] ?? null) ? trim($_GET['estado']) : '',
        ];
        if (!in_array($filters['cobertura'], array_merge([''], InsurancePolicy::COVERAGES), true)) {
            $filters['cobertura'] = '';
        }
        if (!in_array($filters['estado'], ['', 'Vigente', 'Proxima a Vencer', 'Vencida'], true)) {
            $filters['estado'] = '';
        }

        $policies = array_values(array_filter($allPolicies, static function (array $p) use ($filters): bool {
            if ($filters['q'] !== '') {
                $needle = mb_strtolower($filters['q'], 'UTF-8');
                $haystack = mb_strtolower(($p['numero_poliza'] ?? '') . ' ' . ($p['compania_aseguradora'] ?? ''), 'UTF-8');
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }
            if ($filters['cobertura'] !== '' && ($p['tipo_cobertura'] ?? '') !== $filters['cobertura']) {
                return false;
            }
            if ($filters['estado'] !== '' && ($p['estado_poliza'] ?? '') !== $filters['estado']) {
                return false;
            }
            return true;
        }));

        $versionsByPolicy = $this->model->allVersionsGrouped();
        $revisionsByPolicy = [];
        foreach ($allPolicies as $row) {
            $id = (int)$row['id_poliza'];
            try {
                $revisionsByPolicy[$id] = $this->model->revision($id);
            } catch (Throwable) {
                $revisionsByPolicy[$id] = '';
            }
        }
        $alertDays = $this->model->alertDays();
        $pendingAlerts = $this->model->pendingAlerts();
        $error = $_SESSION['ins_error'] ?? '';
        $success = $_SESSION['ins_success'] ?? '';
        unset($_SESSION['ins_error'], $_SESSION['ins_success']);

        renderView('insurance/index', [
            'policies' => $policies,
            'allPolicies' => $allPolicies,
            'filters' => $filters,
            'versionsByPolicy' => $versionsByPolicy,
            'revisionsByPolicy' => $revisionsByPolicy,
            'alertDays' => $alertDays,
            'pendingAlerts' => $pendingAlerts,
            'coverages' => InsurancePolicy::COVERAGES,
            'error' => $error,
            'success' => $success,
        ]);
    }

    public function edit(array $user): void
    {
        try {
            [$id, $action] = $this->selection($_GET);
            // Read token first: a concurrent change can then only cause a safe rejection.
            $revision = $this->model->revision($id);
            $policy = null;
            foreach ($this->model->list() as $row) if ((int)$row['id_poliza'] === $id) $policy = $row;
            if (!$policy) throw new OutOfBoundsException('Póliza no encontrada.');
            renderView('insurance/edit', ['policy'=>$policy, 'action'=>$action, 'revision'=>$revision,
                'versions'=>$this->model->versions($id), 'coverages'=>InsurancePolicy::COVERAGES]);
        } catch (Throwable $e) { $this->failure($e); }
    }

    public function change(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        try {
            [$id, $action] = $this->selection($_POST);
            foreach (['revision','numero_poliza','compania_aseguradora','tipo_cobertura','fecha_vigencia_desde','fecha_vencimiento'] as $key) {
                if (!is_string($_POST[$key] ?? null)) throw new LengthException('Datos incompletos.');
            }
            if (!preg_match('/^[a-f0-9]{64}$/D', $_POST['revision'])) throw new LengthException('Datos incompletos.');
            if ($action === 'renovar') $this->model->renew($id, $_POST, (int)$user['id_usuario'], $_POST['revision']);
            else $this->model->update($id, $_POST, (int)$user['id_usuario'], $_POST['revision']);
            $_SESSION['ins_success'] = $action === 'renovar' ? 'Póliza de seguro renovada exitosamente.' : 'Póliza de seguro actualizada exitosamente.';
            redirectTo('/seguros');
        } catch (Throwable $e) { $this->failure($e); }
    }

    private function selection(array $input): array
    {
        $id = $input['id'] ?? null;
        $action = $input['accion'] ?? null;
        if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,9}$/D', $id) || (int)$id > 2147483647 || !in_array($action, ['actualizar','renovar'], true)) throw new LengthException('Datos incompletos.');
        return [(int)$id, $action];
    }

    private function failure(Throwable $e): void
    {
        $status = match (true) {
            $e instanceof LengthException => 400,
            $e instanceof OutOfBoundsException => 404,
            $e instanceof UnexpectedValueException => 403,
            $e instanceof DomainException => 409,
            $e instanceof InvalidArgumentException => 422,
            default => 503,
        };
        http_response_code($status);
        echo $status === 503 ? 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.' : escape($e->getMessage());
    }

    public function save(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }

        try {
            $this->model->save($_POST, (int)$user['id_usuario']);
            $_SESSION['ins_success'] = 'Póliza de seguro registrada exitosamente.';
            redirectTo('/seguros');
        } catch (Exception $e) {
            http_response_code(422);
            echo escape($e->getMessage());
            return;
        }
    }
}
