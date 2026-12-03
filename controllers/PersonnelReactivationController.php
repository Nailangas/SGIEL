<?php
declare(strict_types=1);

final class PersonnelReactivationController
{
    public function __construct(private PersonnelReactivation $model) {}

    public function handle(array $user, bool $save = false): void
    {
        if ($save && !validCsrf()) {
            http_response_code(403);
            echo 'Solicitud inválida.';
            return;
        }
        $raw = ($save ? $_POST : $_GET)['id'] ?? null;
        if (!is_string($raw) || !preg_match('/^[1-9][0-9]{0,9}$/D', $raw)) {
            http_response_code(400);
            echo 'Identificador inválido.';
            return;
        }
        $id = (int)$raw;
        $row = $this->model->preview($id);
        if (!$row) {
            http_response_code(404);
            echo 'Personal no encontrado.';
            return;
        }
        if ((int)$row['activo'] !== 0) {
            http_response_code(409);
            echo 'El colaborador ya está activo.';
            return;
        }
        $error = '';
        $formReason = '';
        if ($save) {
            try {
                $this->model->reactivate($id, $_POST, (int)$user['id_usuario']);
                $_SESSION['personnel_reactivated'] = $id;
                redirectTo('/personal/ficha?id=' . $id);
            } catch (InvalidArgumentException) {
                http_response_code(422);
                $error = 'Ingresá un motivo válido y confirmá la reactivación.';
                $formReason = is_string($_POST['motivo'] ?? null) ? $_POST['motivo'] : '';
            } catch (UnexpectedValueException) {
                http_response_code(409);
                $error = 'La reactivación no es posible porque el registro cambió. Recargá la ficha.';
            } catch (OutOfBoundsException) {
                http_response_code(404);
                echo 'Personal no encontrado.';
                return;
            }
        }
        renderView('personnel/reactivate', ['row' => $row, 'error' => $error, 'formReason' => $formReason]);
    }

    public function handleBatch(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403);
            echo 'Solicitud inválida.';
            return;
        }
        $allInactive = ($_POST['todos'] ?? null) === '1';
        $ids = [];
        if (!$allInactive) {
            $rawIds = $_POST['ids'] ?? null;
            if (!is_array($rawIds) || $rawIds === []) {
                http_response_code(400);
                echo 'Seleccioná al menos un colaborador inactivo.';
                return;
            }
            foreach ($rawIds as $raw) {
                if (!is_string($raw) || !preg_match('/^[1-9][0-9]{0,9}$/D', $raw)) {
                    http_response_code(400);
                    echo 'Identificador inválido.';
                    return;
                }
                $ids[] = (int)$raw;
            }
        }
        try {
            $count = $allInactive
                ? $this->model->reactivateAllInactive($_POST, (int)$user['id_usuario'])
                : $this->model->reactivateBatch($ids, $_POST, (int)$user['id_usuario']);
            $_SESSION['personnel_batch_reactivated'] = $count;
            redirectTo('/personal?estado=1');
        } catch (InvalidArgumentException) {
            http_response_code(422);
            renderView('personnel/reactivate-batch', [
                'error' => 'Ingresá un motivo válido y confirmá la reactivación.',
                'formReason' => is_string($_POST['motivo'] ?? null) ? $_POST['motivo'] : '',
                'allInactive' => $allInactive,
                'ids' => $ids,
            ]);
        } catch (UnexpectedValueException) {
            http_response_code(409);
            echo $allInactive
                ? 'No hay colaboradores inactivos para reactivar.'
                : 'Al menos uno de los colaboradores seleccionados ya está activo o cambió de estado.';
        } catch (OutOfBoundsException) {
            http_response_code(404);
            echo 'Personal no encontrado.';
        }
    }
}
