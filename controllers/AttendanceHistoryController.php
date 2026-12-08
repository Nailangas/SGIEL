<?php
declare(strict_types=1);
final class AttendanceHistoryController
{
    public function __construct(private AttendanceHistory $model, private AdminAccessPolicy $policy) {}
    public function presence(array $user): void
    {
        if (!AdminAccessPolicy::isAdministrativeRole($user['role'] ?? null) || (int)($user['activo'] ?? 0) !== 1 || !$this->policy->actorCanAdmin((int)($user['id_usuario'] ?? 0))) {
            AuthMiddleware::renderAccessDenied(); return;
        }
        $date = $_GET['fecha'] ?? date('Y-m-d');
        $valid = is_string($date) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
        $children = $staff = [];
        $error = '';
        if (!$valid) { http_response_code(400); $error = 'Indicá una fecha válida.'; }
        else { $children = $this->model->childrenOn($date); $staff = $this->model->staffOn($date); }
        renderView('attendance-history/presence', ['date' => is_string($date) ? $date : '', 'error' => $error, 'children' => $children, 'staff' => $staff, 'user' => $user]);
    }
    public function show(array $user): void
    {
        if (!AdminAccessPolicy::isAdministrativeRole($user['role'] ?? null) || (int)($user['activo'] ?? 0) !== 1 || !$this->policy->actorCanAdmin((int)($user['id_usuario'] ?? 0))) {
            AuthMiddleware::renderAccessDenied(); return;
        }
        $default = !array_key_exists('desde', $_GET) && !array_key_exists('hasta', $_GET);
        $from = $default ? date('Y-m-d') : ($_GET['desde'] ?? '');
        $to = $default ? date('Y-m-d') : ($_GET['hasta'] ?? '');
        $valid = static function ($date): bool {
            if (!is_string($date) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $m)) return false;
            return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
        };
        $error = '';
        $rows = [];
        if (!$valid($from) || !$valid($to) || $from > $to) {
            http_response_code(422); $error = 'Indicá ambas fechas válidas; desde no puede ser posterior a hasta.';
        } else {
            $rows = $this->model->between($from, $to);
        }
        renderView('attendance-history/index', ['from' => is_string($from) ? $from : '', 'to' => is_string($to) ? $to : '', 'error' => $error, 'rows' => $rows, 'user' => $user]);
    }
}
