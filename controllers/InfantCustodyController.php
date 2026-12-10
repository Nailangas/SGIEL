<?php
declare(strict_types=1);

final class InfantCustodyController
{
    public function __construct(private InfantCustody $model) {}

    public function show(array $user): void
    {
        if ((int)($user['activo'] ?? 0) !== 1 || !in_array($user['role'] ?? null, ['SuperAdmin', 'Personal Pedagogico'], true)) {
            http_response_code(403); echo 'Acceso denegado.'; return;
        }
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $date = $_GET['fecha'] ?? '';
        $shift = $_GET['turno'] ?? '';
        if (!$id || !is_string($date) || !is_string($shift)) { $this->invalid(); return; }
        $result = null;
        if ($date !== '' || $shift !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date || !in_array($shift, ['Manana', 'Tarde'], true)) { $this->invalid(); return; }
            $result = $this->model->consult($id, $date, $shift, (int) $user['id_usuario']);
            if ($result === null) { http_response_code(404); echo 'Infante no encontrado.'; return; }
        }
        renderView('infants/custody', ['id' => $id, 'date' => $date, 'shift' => $shift, 'result' => $result]);
    }

    private function invalid(): void
    {
        http_response_code(422); echo 'Datos de consulta inválidos.';
    }
}
