<?php
declare(strict_types=1);
// Presentation-only fixture: no bootstrap, configuration, database or real session store.
define('BASE_PATH', '/fixture');
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-csrf'; }
function operationalFixture(string $role = 'SuperAdmin', string $view = 'dashboard'): string {
    $user = ['username' => '<Fixture & User>', 'nombre_rol' => '<Synthetic role>', 'role' => $role];
    $_SESSION = ['user_id' => 999];
    $_SERVER['REQUEST_URI'] = '/fixture/' . ($view === 'audit' ? 'auditoria' : ($view === 'spaces' ? 'salas' : ''));
    $admin = $role === 'SuperAdmin';
    $filters = ['usuario' => '<filter>', 'accion' => '', 'desde' => '', 'hasta' => ''];
    $page = 2;
    $result = ['total' => 45, 'limit' => 20, 'rows' => [[
        'fecha_hora' => '2026-11-16 10:15:00', 'username' => '<Synthetic actor>', 'accion' => 'fixture_read',
        'tabla_afectada' => 'fixture', 'id_registro_afectado' => 1,
        'detalle_cambio' => str_repeat('SYNTHETIC_REFERENCE_', 20), 'ip_origen' => '127.0.0.1',
    ]]];
    $spaces = []; $error = ''; $success = ''; $spacesOverview = []; $infants = []; $custody = null;
    // Match AttendanceController::form's empty-roster presentation contract.
    $rosterSpace = null; $selectedSpaceId = null; $selectedShift = null;
    $userRole = $role;
    $custodiasHoy = [];
    $horariosTurno = ['Manana' => '08:00 a 12:00 hs', 'Tarde' => '13:30 a 17:30 hs'];
    $isPreview = false;
    $dashView = $role === 'Personal Pedagogico' ? 'dashboard/auxiliary' : 'dashboard/index';
    $views = ['dashboard' => $dashView, 'audit' => 'audit/index', 'spaces' => 'spaces/create', 'attendance' => 'attendance/index'];
    if (!isset($views[$view])) throw new InvalidArgumentException('Unknown fixture view');
    ob_start();
    try { require dirname(__DIR__, 2) . '/views/' . $views[$view] . '.php'; return ob_get_contents(); }
    finally { ob_end_clean(); }
}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) echo operationalFixture($argv[1] ?? 'SuperAdmin', $argv[2] ?? 'dashboard');
