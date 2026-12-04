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
            AuthMiddleware::renderAccessDenied('Usted no posee una salita asignada por la Dirección en el turno actual.');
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
            'departure' => $this->departureView($user, $custody, $rosterSpace, $infants),
        ]);
    }

    private function departureView(array $user, ?array $custody, ?array $space, array $infants): array
    {
        $result=['available'=>false,'rows'=>[]];
        if (!$space || !$custody || !empty($user['preview_role']) || (int)($user['activo'] ?? 0)!==1) return $result;
        $actor=$this->db->prepare("SELECT p.id_voluntario,p.funcion_operativa FROM personal_voluntario p JOIN usuario u ON u.id_usuario=p.id_usuario WHERE p.id_usuario=? AND p.activo=1 AND u.activo=1");
        $actor->execute([(int)$user['id_usuario']]); $person=$actor->fetch(PDO::FETCH_ASSOC);
        if (!$person || !in_array($person['funcion_operativa'],['Directora','Auxiliar de Sala'],true)) return $result;
        if ($person['funcion_operativa']==='Auxiliar de Sala') {
            $owner=$this->db->prepare('SELECT 1 FROM auxiliar_sala WHERE id_auxiliar=? AND id_voluntario=?');
            $owner->execute([(int)$custody['id_auxiliar'],(int)$person['id_voluntario']]);
            if (!$owner->fetchColumn()) return $result;
        }
        try {
            require_once __DIR__ . '/../models/InfantDeparture.php';
            $present=(new InfantDeparture($this->db))->presentNow((int)$space['id_espacio']);
            $q=$this->db->prepare("SELECT a.id_asistencia,a.id_asignacion_custodia FROM asistencia_infante a WHERE a.id_asistencia=? AND a.fecha=? AND a.estado_presentismo='Presente'");
            $history=$this->db->prepare('SELECT id_retiro,activo,registrado_en FROM retiro_infante WHERE id_asistencia=? ORDER BY id_retiro');
            $events=$this->db->prepare('SELECT tipo,id_usuario,registrado_en,motivo FROM retiro_evento WHERE id_retiro=? ORDER BY id_evento');
            $rows=[];
            foreach ($infants as $infant) {
                $id=(int)($infant['id_asistencia'] ?? 0); if (!$id) continue;
                $q->execute([$id,date('Y-m-d')]); $attendance=$q->fetch(PDO::FETCH_ASSOC); if (!$attendance) continue;
                if ($person['funcion_operativa']!=='Directora' && (int)$attendance['id_asignacion_custodia']!==(int)$custody['id_asignacion']) continue;
                $history->execute([$id]); $items=$history->fetchAll(PDO::FETCH_ASSOC); $active=false;
                foreach ($items as &$item) { $events->execute([(int)$item['id_retiro']]); $item['eventos']=$events->fetchAll(PDO::FETCH_ASSOC); if ($item['activo']!==null) $active=true; } unset($item);
                $rows[$id]=['present'=>in_array($id,$present,true),'can_register'=>!$active && (int)$attendance['id_asignacion_custodia']===(int)$custody['id_asignacion'],'history'=>$items];
            }
            return ['available'=>true,'count'=>count(array_filter($rows,fn($r)=>$r['present'])),'director'=>$person['funcion_operativa']==='Directora','rows'=>$rows];
        } catch (PDOException $error) {
            return $result;
        }
    }

    public function submit(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403); echo 'Solicitud inválida.'; return;
        }

        $idCustodia = filter_var($_POST['id_asignacion'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $asistencias = $_POST['asistencia'] ?? [];

        if (!is_array($asistencias)) {
            http_response_code(400); echo 'Datos incompletos.'; return;
        }

        if (!$idCustodia) {
            if (($user['role'] ?? '') !== 'SuperAdmin' || !empty($user['preview_role']) || (int)($user['activo'] ?? 0) !== 1) {
                http_response_code(400); echo 'Datos incompletos.'; return;
            }
            $spaceId = filter_var($_POST['id_espacio'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $shift = $_POST['turno'] ?? null;
            if (!$spaceId || !is_string($shift) || !in_array($shift, ['Manana', 'Tarde'], true)) {
                http_response_code(400); echo 'Datos incompletos.'; return;
            }
            try {
                $custody = $this->model->ensureDirectoraCustody((int)$user['id_usuario'], $spaceId, $shift);
            } catch (Throwable) {
                http_response_code(503); echo 'No se pudo habilitar la asistencia para la sala seleccionada.'; return;
            }
            if (!$custody) {
                http_response_code(409); echo 'No se pudo habilitar la custodia de la sala seleccionada.'; return;
            }
            $idCustodia = (int)$custody['id_asignacion'];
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

    public function departure(array $user): void
    {
        $this->departureAction($user, false);
    }

    public function departureAnnul(array $user): void
    {
        $this->departureAction($user, true);
    }

    private function departureAction(array $user, bool $annul): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        if ((int)($user['activo'] ?? 0) !== 1 || (int)($user['id_usuario'] ?? 0) <= 0) {
            http_response_code(403); echo 'Acceso denegado.'; return;
        }
        $id = filter_var($_POST[$annul ? 'id_retiro' : 'id_asistencia'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $assignment = $annul ? null : filter_var($_POST['id_asignacion'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $reason = $_POST['motivo'] ?? '';
        if (!$id || (!$annul && !$assignment) || !is_string($reason)) { http_response_code(400); echo 'Datos incompletos.'; return; }
        require_once __DIR__ . '/../models/InfantDeparture.php';
        try {
            $departure = new InfantDeparture($this->db);
            if ($annul) $departure->annul($id, (int)$user['id_usuario'], $reason);
            else $departure->register($id, $assignment, (int)$user['id_usuario']);
            $_SESSION['att_success'] = $annul ? 'Retiro anulado.' : 'Retiro registrado.';
            redirectTo('/asistencia');
        } catch (DomainException $error) {
            http_response_code(409); echo escape($error->getMessage());
        } catch (Throwable $error) {
            http_response_code(503); echo 'Servicio de retiros no disponible.';
        }
    }

    public function kitchen(array $user): void
    {
        if (!$this->canAccessKitchen($user)) { AuthMiddleware::renderAccessDenied(); return; }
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

        $recentOrders = [];
        try {
            $recentOrders = $this->db->query(
                'SELECT id_orden, fecha, turno, total_presentes, raciones_estandar, raciones_especiales_alergia, generado_en
                 FROM orden_comedor
                 ORDER BY fecha DESC, id_orden DESC
                 LIMIT 15'
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable) {
            $recentOrders = [];
        }

        renderView('kitchen/index', [
            'orden' => $orden,
            'roster' => $this->model->kitchenPresentRoster($date, $shift),
            'date' => $date,
            'shift' => $shift,
            'recentOrders' => $recentOrders,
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
