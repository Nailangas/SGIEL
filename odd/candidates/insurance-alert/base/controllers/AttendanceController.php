<?php
declare(strict_types=1);

final class AttendanceController
{
    public function __construct(private InfantAttendance $model, private PDO $db, private ?Closure $clock = null) {}

    public function form(array $user): void
    {
        $role = $user['role'];
        $spaceId = filter_input(INPUT_GET, 'id_espacio', FILTER_VALIDATE_INT) ?: null;
        $shift = $_GET['turno'] ?? null;

        $custody = $this->model->getActiveCustody((int)$user['id_usuario'], $role, $spaceId, is_string($shift) ? $shift : null);

        if (!$custody) {
            http_response_code(403);
            echo 'Usted no posee una salita asignada por la Dirección en el turno actual (CU-12).';
            return;
        }

        $infants = $this->model->rollCall((int)$custodiaSpace = $custody['id_espacio']);

        $error = $_SESSION['att_error'] ?? '';
        $success = $_SESSION['att_success'] ?? '';
        unset($_SESSION['att_error'], $_SESSION['att_success']);

        renderView('attendance/index', [
            'custody' => $custody,
            'infants' => $infants,
            'userRole' => $role,
            'error' => $error,
            'success' => $success,
        ]);
    }

    public function submit(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403); echo 'Solicitud inválida.'; return;
        }

        $idCustodia = filter_input(INPUT_POST, 'id_asignacion', FILTER_VALIDATE_INT);
        $asistencias = $_POST['asistencia'] ?? [];

        if (!$idCustodia || !is_array($asistencias)) {
            http_response_code(400); echo 'Datos incompletos.'; return;
        }

        try {
            $orden = $this->model->saveAttendance($idCustodia, $asistencias, (int)$user['id_usuario']);
            $_SESSION['att_success'] = "¡Asistencia guardada exitosamente! Se notificó a cocina: {$orden['total_presentes']} presentes ({$orden['raciones_estandar']} menús comunes, {$orden['raciones_especiales']} menús especiales).";
            redirectTo('/asistencia');
        } catch (DomainException $e) {
            http_response_code(409);
            echo escape($e->getMessage());
            return;
        }
    }

    public function kitchen(array $user): void
    {
        $now = $this->clock ? ($this->clock)() : new DateTimeImmutable();
        $date = $_GET['fecha'] ?? $now->format('Y-m-d');
        $shift = $_GET['turno'] ?? null;
        if ($shift === null) {
            $cutoff = (new ParametroSistema($this->db))->current()['comedor_corte_turno_hora'];
            $shift = $now->format('H:i') < $cutoff ? 'Manana' : 'Tarde';
        }

        if (!is_string($date) || !in_array($shift, ['Manana', 'Tarde'], true)) {
            http_response_code(400); echo 'Parámetros inválidos.'; return;
        }

        $orden = $this->model->computeKitchenOrder($date, $shift);

        renderView('kitchen/index', [
            'orden' => $orden,
            'date' => $date,
            'shift' => $shift,
        ]);
    }
}
