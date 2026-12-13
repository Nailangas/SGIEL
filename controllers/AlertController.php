<?php
declare(strict_types=1);

final class AlertController
{
    public function __construct(private SystemAlert $model, private ?PDO $db = null) {}

    public function index(array $user): void
    {
        $filters = [
            'tipo' => trim((string)($_GET['tipo'] ?? '')),
            'estado' => trim((string)($_GET['estado'] ?? 'pendiente')),
            'prioridad' => trim((string)($_GET['prioridad'] ?? '')),
        ];
        $page = max(1, (int)($_GET['pagina'] ?? 1));

        $pagination = $this->model->paginate($filters, $page, 20);
        $priorityCounts = $this->model->countsByPriority($filters);
        $pendingCount = $this->model->pendingCount();

        $error = $_SESSION['alert_error'] ?? '';
        $success = $_SESSION['alert_success'] ?? '';
        unset($_SESSION['alert_error'], $_SESSION['alert_success']);

        renderView('alerts/index', [
            'user' => $user,
            'alerts' => $pagination['rows'],
            'pagination' => $pagination,
            'priorityCounts' => $priorityCounts,
            'filters' => $filters,
            'types' => SystemAlert::TYPES,
            'pendingCount' => $pendingCount,
            'error' => $error,
            'success' => $success,
        ]);
    }

    public function resolve(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403);
            echo 'Solicitud inválida.';
            return;
        }

        $id = filter_input(INPUT_POST, 'id_alerta', FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(400);
            echo 'Identificador de alerta inválido.';
            return;
        }

        try {
            $this->model->resolve($id, (int)$user['id_usuario']);
            $_SESSION['alert_success'] = 'Alerta marcada como resuelta.';
        } catch (Throwable $e) {
            $_SESSION['alert_error'] = 'No se pudo actualizar el estado de la alerta.';
        }

        redirectTo('/alertas');
    }

    public function resolveBatch(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403);
            echo 'Solicitud inválida.';
            return;
        }
        $rawIds = $_POST['alert_ids'] ?? [];
        if (!is_array($rawIds) || $rawIds === []) {
            $_SESSION['alert_error'] = 'Seleccioná al menos una alerta pendiente para resolver en lote.';
            redirectTo('/alertas');
        }
        try {
            $count = $this->model->resolveBatch($rawIds, (int)$user['id_usuario']);
            $_SESSION['alert_success'] = $count > 0
                ? "Se marcaron {$count} alerta(s) como resueltas."
                : 'Las alertas seleccionadas ya estaban resueltas.';
        } catch (Throwable $e) {
            $_SESSION['alert_error'] = 'No se pudieron resolver las alertas seleccionadas.';
        }
        redirectTo('/alertas');
    }

    public function runControls(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403);
            echo 'Solicitud inválida.';
            return;
        }
        $pdo = $this->db ?? (class_exists('Database') ? Database::getConexion() : null);
        if (!$pdo || !class_exists('CronAutomations')) {
            $_SESSION['alert_error'] = 'El motor de controles preventivos no está disponible en este entorno.';
            redirectTo('/alertas');
        }
        try {
            $res = (new CronAutomations($pdo))->runAll();
            $totalNew = (int)($res['jornadas_inconclusas'] ?? 0)
                + (int)($res['alertas_seguros'] ?? 0)
                + (int)($res['alertas_aptos_vencidos'] ?? 0)
                + (int)($res['alertas_asistencia_incompleta'] ?? 0)
                + (int)($res['alertas_inasistencias'] ?? 0)
                + (int)($res['vacantes_expiradas'] ?? 0);
            $_SESSION['alert_success'] = sprintf(
                'Controles preventivos ejecutados (%d novedad/es): Jornadas inconclusas=%d, Seguros=%d, Aptos vencidos=%d, Asistencia incompleta=%d, Inasistencias reiteradas=%d, Vacantes FIFO expiradas=%d.',
                $totalNew,
                (int)($res['jornadas_inconclusas'] ?? 0),
                (int)($res['alertas_seguros'] ?? 0),
                (int)($res['alertas_aptos_vencidos'] ?? 0),
                (int)($res['alertas_asistencia_incompleta'] ?? 0),
                (int)($res['alertas_inasistencias'] ?? 0),
                (int)($res['vacantes_expiradas'] ?? 0)
            );
        } catch (Throwable) {
            $_SESSION['alert_error'] = 'No se pudieron completar los controles preventivos automáticos.';
        }
        redirectTo('/alertas');
    }
}
