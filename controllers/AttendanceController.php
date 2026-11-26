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
        $today = date('Y-m-d');

        $spacesOverview = [];
        $selectedSpace = null;
        $custody = null;
        if ($role === 'SuperAdmin') {
            if ($shift !== null && !in_array($shift, ['Manana', 'Tarde'], true)) {
                http_response_code(400);
                echo 'Turno inválido.';
                return;
            }

            $spacesOverview = $this->model->allSpacesOverview($today);
            foreach ($spacesOverview as $space) {
                if ($spaceId !== null && (int)$space['id_espacio'] !== $spaceId) {
                    continue;
                }
                if ($shift !== null && $space['turno'] !== $shift) {
                    continue;
                }
                $selectedSpace = $space;
                break;
            }
            if ($spaceId !== null && $selectedSpace === null) {
                http_response_code(400);
                echo 'La salita no está disponible en el turno seleccionado.';
                return;
            }
            if ($selectedSpace !== null) {
                $spaceId = (int)$selectedSpace['id_espacio'];
                $shift = $selectedSpace['turno'];
                // Reading the roster must never create auxiliary or custody records.
                $custody = $this->model->getActiveCustody((int)$user['id_usuario'], $role, $spaceId, $shift);
            }
        } else {
            $custody = $this->model->getActiveCustody((int)$user['id_usuario'], $role, $spaceId, is_string($shift) ? $shift : null);
            if ($custody && (($spaceId !== null && (int)$custody['id_espacio'] !== $spaceId) || ($shift !== null && $custody['turno'] !== $shift))) $custody = null;
        }

        if (!$custody && $role !== 'SuperAdmin') {
            http_response_code(403);
            echo 'Usted no posee una salita asignada por la Dirección en el turno actual (CU-12).';
            return;
        }

        $rosterSpace = $selectedSpace ?? $custody;
        $infants = $rosterSpace ? $this->model->rollCall((int)$rosterSpace['id_espacio']) : [];

        $error = $_SESSION['att_error'] ?? '';
        $success = $_SESSION['att_success'] ?? '';
        unset($_SESSION['att_error'], $_SESSION['att_success']);

        renderView('attendance/index', [
            'custody' => $custody,
            'infants' => $infants,
            'spacesOverview' => $spacesOverview,
            'selectedSpaceId' => $spaceId,
            'selectedShift' => $shift,
            'rosterSpace' => $rosterSpace,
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
            $orden = $this->model->saveAttendance($idCustodia, $asistencias, (int)$user['id_usuario'], (string)$user['role']);
            $_SESSION['att_success'] = ($user['role'] ?? '') === 'SuperAdmin'
                ? "¡Asistencia guardada exitosamente! Se notificó a cocina: {$orden['total_presentes']} presentes ({$orden['raciones_estandar']} menús comunes, {$orden['raciones_especiales']} menús especiales)."
                : 'Asistencia de la sala registrada.';
            redirectTo('/asistencia');
        } catch (DomainException $e) {
            http_response_code(409);
            echo escape($e->getMessage());
            return;
        }
    }

    public function kitchen(array $user): void
    {
        if (!$this->canAccessKitchen($user)) { http_response_code(403); echo 'Acceso denegado.'; return; }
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

        $orden = $this->model->previewKitchenOrder($date, $shift);

        if (isset($_GET['pdf']) && $_GET['pdf'] === '1') {
            $this->renderKitchenPdf($orden, $date, $shift);
            return;
        }

        $error = $_SESSION['kitchen_error'] ?? '';
        $success = $_SESSION['kitchen_success'] ?? '';
        unset($_SESSION['kitchen_error'], $_SESSION['kitchen_success']);

        renderView('kitchen/index', [
            'orden' => $orden,
            'date' => $date,
            'shift' => $shift,
            'error' => $error,
            'success' => $success,
        ]);
    }

    public function kitchenPdf(array $user): void
    {
        if (!$this->canAccessKitchen($user)) { http_response_code(403); echo 'Acceso denegado.'; return; }
        $now = $this->clock ? ($this->clock)() : new DateTimeImmutable();
        $date = $_GET['fecha'] ?? $now->format('Y-m-d');
        $shift = $_GET['turno'] ?? null;
        if ($shift === null) {
            $cutoff = (new ParametroSistema($this->db))->current()['comedor_corte_turno_hora'];
            $shift = $now->format('H:i') < $cutoff ? 'Manana' : 'Tarde';
        }
        if (!is_string($date) || preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date) !== 1 || !in_array($shift, ['Manana', 'Tarde'], true)) {
            http_response_code(400); echo 'Parámetros inválidos.'; return;
        }
        $orden = $this->model->previewKitchenOrder($date, $shift);
        $this->renderKitchenPdf($orden, $date, $shift);
    }

    private function renderKitchenPdf(array $orden, string $date, string $shift): void
    {
        $breakdown = $this->model->kitchenBreakdownByRoom($date, $shift);
        $attachment = ($_GET['inline'] ?? '') !== '1';
        $filename = sprintf('instructivo_cocina_%s_%s.pdf', $date, strtolower($shift));
        renderPdf('kitchen/pdf', [
            'orden' => $orden,
            'breakdown' => $breakdown,
            'date' => $date,
            'shift' => $shift,
        ], $filename, 'portrait', $attachment, true);
    }

    private function canAccessKitchen(array $user): bool
    {
        return ($user['role'] ?? '') === 'SuperAdmin' && (int)($user['activo'] ?? 0) === 1
            && (new DirectorPolicy($this->db))->isDirector((int)($user['id_usuario'] ?? 0));
    }

    public function emit(array $user): void
    {
        if (!$this->canAccessKitchen($user)) { http_response_code(403); echo 'Acceso denegado.'; return; }
        if (!validCsrf()) {
            http_response_code(403);
            echo 'Solicitud inválida.';
            return;
        }

        $userId = (int)($user['id_usuario'] ?? 0);
        $qActor = $this->db->prepare(
            "SELECT id_voluntario FROM personal_voluntario
             WHERE id_usuario = ? AND activo = 1 AND funcion_operativa IN ('Directora', 'Auxiliar de Sala')"
        );
        $qActor->execute([$userId]);
        if (!$qActor->fetchColumn()) {
            http_response_code(403);
            echo 'Acceso denegado: solo personal activo con rol Directora o Auxiliar de Sala puede emitir la orden.';
            return;
        }

        $date = $_POST['fecha'] ?? null;
        $shift = $_POST['turno'] ?? null;

        if (!is_string($date) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date)) {
            http_response_code(400);
            echo 'Fecha inválida.';
            return;
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            http_response_code(400);
            echo 'Fecha calendario inválida.';
            return;
        }

        if (!is_string($shift) || !in_array($shift, ['Manana', 'Tarde'], true)) {
            http_response_code(400);
            echo 'Turno inválido.';
            return;
        }

        try {
            $orden = $this->model->emitKitchenOrder($date, $shift, $userId);
            $_SESSION['kitchen_success'] = "¡Orden de comedor emitida exitosamente! Total presentes: {$orden['total_presentes']} ({$orden['raciones_estandar']} menús comunes, {$orden['raciones_especiales']} menús especiales).";
            redirectTo('/comedor?' . http_build_query(['fecha' => $date, 'turno' => $shift]));
        } catch (DomainException $e) {
            http_response_code(403);
            echo escape($e->getMessage());
            return;
        } catch (Throwable $e) {
            http_response_code(500);
            echo 'Error interno al emitir la orden de comedor.';
            return;
        }
    }
}
