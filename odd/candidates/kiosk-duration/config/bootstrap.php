<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/models/WhatsAppContact.php';
require_once __DIR__ . '/Database.php';
require_once dirname(__DIR__) . '/models/Usuario.php';
require_once dirname(__DIR__) . '/models/LogAuditoria.php';
require_once dirname(__DIR__) . '/middleware/AuthMiddleware.php';
require_once dirname(__DIR__) . '/controllers/AuthController.php';
require_once dirname(__DIR__) . '/controllers/DashboardController.php';
require_once dirname(__DIR__) . '/controllers/AuditController.php';
require_once dirname(__DIR__) . '/models/ParametroSistema.php';
require_once dirname(__DIR__) . '/controllers/SettingsController.php';
require_once dirname(__DIR__) . '/models/PersonalVoluntario.php';
require_once dirname(__DIR__) . '/controllers/PersonnelController.php';
require_once dirname(__DIR__) . '/models/PersonnelRegistration.php';
require_once dirname(__DIR__) . '/models/PersonnelEditing.php';
require_once dirname(__DIR__) . '/models/PersonnelPinReset.php';
require_once dirname(__DIR__) . '/controllers/PersonnelPinResetController.php';
require_once dirname(__DIR__) . '/models/PersonnelDeactivation.php';
require_once dirname(__DIR__) . '/models/AuxiliaryAvailability.php';
require_once dirname(__DIR__) . '/controllers/AvailabilityController.php';
require_once dirname(__DIR__) . '/models/RoomShiftAssignment.php';
require_once dirname(__DIR__) . '/controllers/AssignmentController.php';
require_once dirname(__DIR__) . '/models/KioskAttendance.php';
require_once dirname(__DIR__) . '/models/KioskTerminal.php';
require_once dirname(__DIR__) . '/controllers/KioskController.php';
require_once dirname(__DIR__) . '/controllers/JornadaController.php';
require_once dirname(__DIR__) . '/models/WeeklyLiquidation.php';
require_once dirname(__DIR__) . '/controllers/LiquidationController.php';
require_once dirname(__DIR__) . '/models/DirectorPolicy.php';
require_once dirname(__DIR__) . '/models/SpaceRegistry.php';
require_once dirname(__DIR__) . '/controllers/SpaceController.php';
require_once dirname(__DIR__) . '/models/TutorRegistry.php';
require_once dirname(__DIR__) . '/controllers/TutorController.php';
require_once dirname(__DIR__) . '/models/InfantEditing.php';
require_once dirname(__DIR__) . '/controllers/InfantEditingController.php';
require_once dirname(__DIR__) . '/models/InfantRegistry.php';
require_once dirname(__DIR__) . '/controllers/InfantController.php';
require_once dirname(__DIR__) . '/models/InfantMatriculation.php';
require_once dirname(__DIR__) . '/controllers/MatriculationController.php';
require_once dirname(__DIR__) . '/models/MedicalRecord.php';
require_once dirname(__DIR__) . '/controllers/MedicalController.php';
require_once dirname(__DIR__) . '/models/InsurancePolicy.php';
require_once dirname(__DIR__) . '/controllers/InsuranceController.php';
require_once dirname(__DIR__) . '/services/PdfService.php';
require_once dirname(__DIR__) . '/models/CronAutomations.php';
require_once dirname(__DIR__) . '/models/AnnualReportAI.php';
require_once dirname(__DIR__) . '/controllers/AnnualReportController.php';
require_once dirname(__DIR__) . '/models/InfantAttendance.php';
require_once dirname(__DIR__) . '/controllers/AttendanceController.php';
require_once dirname(__DIR__) . '/controllers/PersonnelDeactivationController.php';
require_once dirname(__DIR__) . '/controllers/PersonnelEditingController.php';
require_once dirname(__DIR__) . '/controllers/PersonnelRegistrationController.php';

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function validCsrf(): bool
{
    return isset($_SESSION['csrf']) && is_string($_POST['csrf'] ?? null)
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function redirectTo(string $path): never
{
    header('Location: ' . BASE_PATH . $path, true, 303);
    exit;
}

function destroyWebSession(): void
{
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600, 'path' => $params['path'],
        'secure' => $params['secure'], 'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_destroy();
}

function renderView(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require dirname(__DIR__) . '/views/' . $view . '.php';
}
