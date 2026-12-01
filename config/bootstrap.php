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
if (is_file(dirname(__DIR__) . '/models/PersonnelWebAccountReset.php')) require_once dirname(__DIR__) . '/models/PersonnelWebAccountReset.php';
if (is_file(dirname(__DIR__) . '/controllers/PersonnelWebAccountResetController.php')) require_once dirname(__DIR__) . '/controllers/PersonnelWebAccountResetController.php';
require_once dirname(__DIR__) . '/controllers/PersonnelPinResetController.php';
require_once dirname(__DIR__) . '/models/PersonnelDeactivation.php';
require_once dirname(__DIR__) . '/models/PersonnelReactivation.php';
require_once dirname(__DIR__) . '/models/AuxiliaryAvailability.php';
require_once dirname(__DIR__) . '/models/NoticeOfAbsence.php';
require_once dirname(__DIR__) . '/controllers/NoticeOfAbsenceController.php';
require_once dirname(__DIR__) . '/controllers/AvailabilityController.php';
require_once dirname(__DIR__) . '/models/RoomShiftAssignment.php';
require_once dirname(__DIR__) . '/controllers/AssignmentController.php';
require_once dirname(__DIR__) . '/models/KioskAttendance.php';
require_once dirname(__DIR__) . '/models/KioskTerminal.php';
require_once dirname(__DIR__) . '/controllers/KioskController.php';
require_once dirname(__DIR__) . '/controllers/JornadaController.php';
require_once dirname(__DIR__) . '/models/WeeklyLiquidation.php';
require_once dirname(__DIR__) . '/controllers/LiquidationController.php';
require_once dirname(__DIR__) . '/models/InfantCustody.php';
require_once dirname(__DIR__) . '/controllers/InfantCustodyController.php';
require_once dirname(__DIR__) . '/models/DirectorPolicy.php';
require_once dirname(__DIR__) . '/models/SpaceRegistry.php';
require_once dirname(__DIR__) . '/controllers/SpaceController.php';
require_once dirname(__DIR__) . '/models/TutorRegistry.php';
require_once dirname(__DIR__) . '/models/TutorEditing.php';
require_once dirname(__DIR__) . '/models/TutorNotification.php';
require_once dirname(__DIR__) . '/controllers/TutorEditingController.php';
require_once dirname(__DIR__) . '/controllers/TutorController.php';
require_once dirname(__DIR__) . '/controllers/TutorNotificationController.php';
require_once dirname(__DIR__) . '/models/PedagogicalObservation.php';
require_once dirname(__DIR__) . '/controllers/PedagogicalObservationController.php';
require_once dirname(__DIR__) . '/models/InfantEditing.php';
require_once dirname(__DIR__) . '/controllers/InfantEditingController.php';
require_once dirname(__DIR__) . '/models/InfantRegistry.php';
require_once dirname(__DIR__) . '/controllers/InfantController.php';
if (is_file(dirname(__DIR__) . '/models/VacancyReservations.php')) require_once dirname(__DIR__) . '/models/VacancyReservations.php';
require_once dirname(__DIR__) . '/models/InfantMatriculation.php';
if (is_file(dirname(__DIR__) . '/models/InfantArchival.php')) require_once dirname(__DIR__) . '/models/InfantArchival.php';
if (is_file(dirname(__DIR__) . '/controllers/InfantArchivalController.php')) require_once dirname(__DIR__) . '/controllers/InfantArchivalController.php';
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
require_once dirname(__DIR__) . '/controllers/PersonnelReactivationController.php';
require_once dirname(__DIR__) . '/controllers/PersonnelEditingController.php';
require_once dirname(__DIR__) . '/controllers/PersonnelRegistrationController.php';
if (is_file(dirname(__DIR__) . '/models/SystemAlert.php')) require_once dirname(__DIR__) . '/models/SystemAlert.php';
if (is_file(dirname(__DIR__) . '/controllers/AlertController.php')) require_once dirname(__DIR__) . '/controllers/AlertController.php';

if (is_file(dirname(__DIR__) . '/models/Dni.php')) require_once dirname(__DIR__) . '/models/Dni.php';
if (is_file(dirname(__DIR__) . '/models/PasswordRecovery.php')) require_once dirname(__DIR__) . '/models/PasswordRecovery.php';
if (is_file(dirname(__DIR__) . '/services/MailTransport.php')) require_once dirname(__DIR__) . '/services/MailTransport.php';
if (is_file(dirname(__DIR__) . '/controllers/PasswordRecoveryController.php')) require_once dirname(__DIR__) . '/controllers/PasswordRecoveryController.php';

function mailTransport(): MailTransport
{
    $envHost = getenv('SGIEL_MAIL_HOST');
    $envEnabled = getenv('SGIEL_MAIL_ENABLED');
    if (($envHost !== false && $envHost !== '') || $envEnabled !== false) {
        $portRaw = getenv('SGIEL_MAIL_PORT');
        $config = [
            'enabled' => in_array(strtolower((string)$envEnabled), ['1', 'true', 'yes', 'on'], true),
            'local' => in_array(strtolower((string)getenv('SGIEL_MAIL_LOCAL')), ['1', 'true', 'yes', 'on'], true),
            'host' => $envHost !== false ? $envHost : '',
            'port' => $portRaw !== false && ctype_digit($portRaw) ? (int)$portRaw : 587,
            'encryption' => (string)(getenv('SGIEL_MAIL_ENCRYPTION') ?: 'starttls'),
            'username' => (string)(getenv('SGIEL_MAIL_USERNAME') ?: ''),
            'password' => (string)(getenv('SGIEL_MAIL_PASSWORD') ?: ''),
            'from_address' => (string)(getenv('SGIEL_MAIL_FROM_ADDRESS') ?: ''),
            'from_name' => (string)(getenv('SGIEL_MAIL_FROM_NAME') ?: 'SGIEL'),
        ];
        return new MailTransport($config);
    }

    $prodPath = __DIR__ . '/mail.php';
    $localPath = __DIR__ . '/mail.local.php';
    $path = is_file($prodPath) ? $prodPath : $localPath;
    $config = is_file($path) ? require $path : [];
    return new MailTransport(is_array($config) ? $config : []);
}

/** Explicit offline injection; production dependencies remain lazy and private config is runtime-only. */
function passwordRecoveryController(?PDO $db = null, ?MailTransport $mail = null, ?callable $clock = null): PasswordRecoveryController
{
    $transport = static fn(): MailTransport => $mail ?? mailTransport();
    return new PasswordRecoveryController(static function () use ($db, $transport, $clock): PasswordRecovery {
        $mail = $transport();
        return new PasswordRecovery($db ?? Database::getConexion(), $clock,
            static fn(string $recipient, string $code) => $mail->sendRecoveryCode($recipient, $code));
    }, static function () use ($transport): bool {
        try { return $transport()->localEnabled(); } catch (Throwable) { return false; }
    });
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_date_ar(?string $date): string
{
    if ($date === null || trim($date) === '' || $date === '0000-00-00') {
        return '-';
    }
    $t = trim($date);
    if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $t)) {
        return $t;
    }
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $t, $m)) {
        return $m[3] . '/' . $m[2] . '/' . $m[1];
    }
    $ts = strtotime($t);
    return $ts !== false ? date('d/m/Y', $ts) : $t;
}

function format_datetime_ar(?string $datetime): string
{
    if ($datetime === null || trim($datetime) === '' || $datetime === '0000-00-00 00:00:00') {
        return '-';
    }
    $t = trim($datetime);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}:\d{2}(?::\d{2})?)/', $t, $m)) {
        return $m[3] . '/' . $m[2] . '/' . $m[1] . ' ' . $m[4];
    }
    $ts = strtotime($t);
    return $ts !== false ? date('d/m/Y H:i:s', $ts) : $t;
}

function isHttpsRequest(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    $proto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if ($proto === 'https' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)) {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        if (preg_match('/^(?:localhost|127\.0\.0\.1|\[::1\]|sgiel\.test|[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.ngrok(?:-free)?\.(?:app|io|dev))(?::[0-9]{1,5})?$/D', $host) === 1) {
            return true;
        }
    }
    return false;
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
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . BASE_PATH . $path, true, 303);
    header('Content-Length: 0');
    exit;
}

function destroyWebSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies') || isset($_COOKIE[session_name()])) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'] ?: '/',
            'domain' => $params['domain'] ?: '',
            'secure' => isHttpsRequest(),
            'httponly' => (bool)($params['httponly'] ?? true),
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function currentUser(): ?array
{
    if (array_key_exists('sgiel_effective_user', $GLOBALS)) return $GLOBALS['sgiel_effective_user'];
    static $cached = null;
    if ($cached !== null) return $cached;
    if (!isset($_SESSION['user_id'])) return null;
    try {
        $db = Database::getConexion();
        $cached = (new Usuario($db))->byId((int)$_SESSION['user_id']);
        return $cached;
    } catch (Throwable) {
        return null;
    }
}

function renderView(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require dirname(__DIR__) . '/views/' . $view . '.php';
}

function renderPdf(string $view, array $data = [], string $filename = 'documento.pdf', string $orientation = 'portrait', bool $attachment = true, bool $pageNumbers = true): void
{
    ob_start();
    renderView($view, $data);
    $html = ob_get_clean();
    if ($html === false || trim($html) === '') {
        http_response_code(500);
        exit('Error generando el documento PDF.');
    }
    PdfService::renderHtml($html, $filename, $orientation, $attachment, $pageNumbers);
}
